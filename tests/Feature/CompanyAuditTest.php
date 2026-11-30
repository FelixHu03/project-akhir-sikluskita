<?php

use App\Events\CompanyRequestUpdated;
use App\Events\PaymentUpdated;
use App\Models\CompanyActivity;
use App\Models\CompanyOffer;
use App\Models\CompanyRequest;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Event::fake([CompanyRequestUpdated::class, PaymentUpdated::class]);
    $this->admin = User::factory()->create(['name' => 'Admin Historis', 'role' => 'admin', 'status' => 'approved']);
    $this->company = User::factory()->business()->create(['company_name' => 'PT Tujuan Historis', 'status' => 'approved']);
    $this->invoiceData = [
        'email' => $this->company->email, 'service_name' => 'Kontrak khusus perusahaan',
        'amount' => 5000000, 'duration_months' => 12, 'provider' => 'manual', 'notes' => 'Kesepakatan nomor SK-2026-100 via pertemuan.',
    ];
});

test('direct invoices snapshot the logged in admin and recipient instead of submitted names', function (): void {
    PaymentSetting::factory()->create();
    $this->actingAs($this->admin)->postJson(route('admin.payments.store'), [
        ...$this->invoiceData, 'created_by' => $this->company->id, 'created_by_name' => 'Fake',
        'company_name' => 'Fake recipient', 'actor_name' => 'Fake', 'created_by_role' => 'super_admin',
    ])->assertOk();
    $payment = Payment::query()->sole();
    $log = CompanyActivity::query()->sole();
    expect($payment->created_by_name)->toBe('Admin Historis')->and($payment->company_name)->toBe('PT Tujuan Historis')
        ->and($payment->created_by)->toBe($this->admin->id)->and($payment->created_by_email)->toBe($this->admin->email)
        ->and($payment->created_by_role)->toBe('admin')->and($log->actor_name)->toBe('Admin Historis')
        ->and($log->company_user_id)->toBe($this->company->id)->and($log->payment_id)->toBe($payment->id)
        ->and($log->details['agreement_reference'])->toBe($this->invoiceData['notes']);
    $this->admin->update(['name' => 'Admin Baru']);
    $this->company->update(['company_name' => 'PT Nama Baru']);
    expect($payment->refresh()->created_by_name)->toBe('Admin Historis')
        ->and($log->refresh()->actor_name)->toBe('Admin Historis')->and($log->company_name)->toBe('PT Tujuan Historis');
    $this->get(route('admin.payments.index'))->assertOk()->assertSee('Admin Historis')->assertSee('PT Tujuan Historis');
});

test('company direct invoices require agreement details', function (): void {
    PaymentSetting::factory()->create();
    $this->actingAs($this->admin)->postJson(route('admin.payments.store'), [...$this->invoiceData, 'notes' => ''])
        ->assertUnprocessable()->assertJsonValidationErrors('notes');
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseCount('company_activities', 0);
});

test('offer issuer snapshots survive account changes before company acceptance', function (): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id, 'company_name' => $this->company->company_name]);
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), [
        'expected_offer_id' => null, 'service_name' => 'Kontrak uji', 'amount' => 2000000,
        'provider' => 'manual', 'terms' => 'Rincian asli.',
    ])->assertOk();
    $offer = $record->refresh()->currentOffer;
    $this->admin->update(['name' => 'Nama Admin Berubah']);
    $this->company->update(['company_name' => 'Nama Perusahaan Berubah']);
    $this->actingAs($this->company)->post(route('company-requests.accept', $record), ['offer_id' => $offer->id, 'agree' => 1])->assertRedirect();
    $payment = Payment::query()->sole();
    expect($payment->created_by_name)->toBe('Admin Historis')->and($payment->company_name)->toBe('PT Tujuan Historis');
    $this->get(route('payments.show', $payment))->assertOk()->assertSee('Admin Historis')->assertSee('PT Tujuan Historis');
});

test('only an approved super admin can inspect the complete searchable audit trail', function (string $role, string $status, int $code): void {
    CompanyActivity::factory()->create(['actor_name' => 'Audited Admin', 'company_name' => 'PT Audit Tujuan']);
    CompanyActivity::factory()->create(['actor_name' => 'Other Admin', 'company_name' => 'Unrelated Company']);
    $actor = User::factory()->create(['role' => $role, 'status' => $status]);
    $response = $this->actingAs($actor)->get(route('admin.company-activities.index', ['search' => 'PT Audit']));
    $response->assertStatus($code);
    if ($code === 200) {
        $response->assertSee('Audited Admin')->assertDontSee('Unrelated Company')->assertHeader('Cache-Control', 'no-store, private');
    }
})->with([
    ['user', 'approved', 403], ['admin', 'approved', 403],
    ['super_admin', 'pending', 403], ['super_admin', 'approved', 200],
]);

test('audit logs cannot be modified or deleted through model operations', function (): void {
    $log = CompanyActivity::factory()->create();
    expect(fn () => $log->update(['actor_name' => 'Cover up']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
    expect($log->refresh()->actor_name)->not->toBe('Cover up');
});

test('offers and submitted requirements cannot be rewritten or deleted', function (): void {
    $record = CompanyRequest::factory()->create();
    $offer = CompanyOffer::factory()->create(['company_request_id' => $record->id]);
    expect(fn () => $offer->update(['amount' => 1]))->toThrow(LogicException::class);
    expect(fn () => $offer->delete())->toThrow(LogicException::class);
    expect(fn () => $record->update(['company_name' => 'Cover up']))->toThrow(LogicException::class);
    expect(fn () => $record->delete())->toThrow(LogicException::class);
});

test('admin invoice issuer recipient amount and terms are immutable while payment status can change', function (): void {
    PaymentSetting::factory()->create();
    $this->actingAs($this->admin)->postJson(route('admin.payments.store'), $this->invoiceData)->assertOk();
    $payment = Payment::query()->sole();
    foreach (['created_by_name' => 'Fake', 'company_name' => 'Fake', 'amount' => 1, 'duration_months' => 1, 'notes' => 'Changed'] as $field => $value) {
        $payment->refresh();
        expect(fn () => $payment->update([$field => $value]))->toThrow(LogicException::class);
    }
    $payment->refresh()->update(['status' => 'pending']);
    expect($payment->refresh()->status)->toBe('pending');
});

test('an audit failure rolls back a direct invoice rather than leaving untracked charges', function (): void {
    PaymentSetting::factory()->create();
    CompanyActivity::creating(function (): never {
        throw new RuntimeException('Audit storage unavailable');
    });
    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs($this->admin)->postJson(route('admin.payments.store'), $this->invoiceData))
        ->toThrow(RuntimeException::class, 'Audit storage unavailable');
    $this->assertDatabaseCount('payments', 0);
    Event::assertNotDispatched(PaymentUpdated::class);
});

test('failed audit writes roll back offer acceptance and its invoice', function (): void {
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id, 'status' => 'quoted']);
    $offer = CompanyOffer::factory()->create(['company_request_id' => $record->id]);
    $record->update(['current_offer_id' => $offer->id]);
    CompanyActivity::creating(function (): never {
        throw new RuntimeException('Audit storage unavailable');
    });
    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs($this->company)->post(route('company-requests.accept', $record), ['offer_id' => $offer->id, 'agree' => 1]))
        ->toThrow(RuntimeException::class, 'Audit storage unavailable');
    expect($record->refresh()->status)->toBe('quoted')->and($record->payment_id)->toBeNull();
    $this->assertDatabaseCount('payments', 0);
});

test('an audit failure rolls back a new offer and its request status', function (): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create();
    CompanyActivity::creating(function (): never {
        throw new RuntimeException('Audit storage unavailable');
    });
    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), [
        'expected_offer_id' => null, 'service_name' => 'Kontrak uji', 'amount' => 2000000, 'provider' => 'manual', 'terms' => 'Ketentuan uji.',
    ]))->toThrow(RuntimeException::class, 'Audit storage unavailable');
    expect($record->refresh()->status)->toBe('submitted')->and($record->current_offer_id)->toBeNull();
    $this->assertDatabaseCount('company_offers', 0);
});

test('historical invoices are not backfilled with potentially incorrect current admin names', function (): void {
    $payment = Payment::factory()->create(['created_by' => $this->admin->id, 'user_id' => $this->company->id]);
    $this->actingAs($this->admin)->get(route('payments.show', $payment))->assertOk()
        ->assertSee('nama historis belum direkam')->assertDontSee('Admin penerbit: <strong>Admin Historis', false);
});

test('database constraints prevent removal of identities used in a company audit', function (): void {
    CompanyActivity::factory()->create(['actor_id' => $this->admin->id]);
    expect(fn () => DB::table('users')->where('id', $this->admin->id)->delete())
        ->toThrow(QueryException::class);
});
