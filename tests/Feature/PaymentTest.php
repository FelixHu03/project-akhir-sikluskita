<?php

use App\Events\PaymentUpdated;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
    Storage::fake('public');
    Event::fake([PaymentUpdated::class]);
    $this->customer = User::factory()->create(['status' => 'approved']);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'approved']);
    $this->proofData = ['payment_method' => 'bank_transfer', 'payer_name' => 'Pengirim Uji', 'transaction_reference' => 'REF-100'];
    $this->settingData = [
        'bank_enabled' => true, 'bank_name' => 'Bank Uji', 'account_number' => '1234567890',
        'account_holder' => 'SiklusKita Uji', 'qris_enabled' => false, 'qris_merchant' => null,
    ];
});

test('payment pages require authentication', function (): void {
    $this->get(route('payments.index'))->assertRedirect(route('login'));
});

test('only approved personal customers can create fixed price package invoices', function (string $role, string $status, string $type): void {
    PaymentSetting::factory()->create();
    $user = User::factory()->create(['role' => $role, 'status' => $status, 'account_type' => $type]);
    $this->actingAs($user)->postJson(route('payments.store'), ['plan' => 'basic'])->assertForbidden();
    $this->assertDatabaseCount('payments', 0);
})->with([
    'pending customer' => ['user', 'pending', 'personal'],
    'business requires quote' => ['user', 'approved', 'business'],
    'admin' => ['admin', 'approved', 'personal'],
]);

test('invoice amounts ownership and status come from the server not from user input', function (): void {
    PaymentSetting::factory()->create();
    $this->actingAs($this->customer)->post(route('payments.store'), [
        'plan' => 'standard', 'amount' => 1, 'user_id' => $this->admin->id, 'status' => 'approved',
    ])->assertSessionHasNoErrors()->assertRedirect();
    $payment = Payment::query()->sole();
    expect($payment->amount)->toBe(25000)->and($payment->user_id)->toBe($this->customer->id)
        ->and($payment->status)->toBe('unpaid')->and($payment->approved_at)->toBeNull();
    Event::assertDispatched(PaymentUpdated::class);
});

test('creating an invoice without configured payment instructions is blocked', function (): void {
    $this->actingAs($this->customer)->postJson(route('payments.store'), ['plan' => 'basic'])
        ->assertUnprocessable()->assertJsonValidationErrors('plan');
    $this->assertDatabaseCount('payments', 0);
});

test('repeating a checkout request does not create duplicate invoices', function (): void {
    PaymentSetting::factory()->create();
    $payload = ['plan' => 'basic', 'request_key' => (string) Str::uuid()];
    $this->actingAs($this->customer)->post(route('payments.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
    $payment = Payment::query()->sole();
    $this->post(route('payments.store'), $payload)->assertRedirect(route('payments.show', $payment));
    $this->assertDatabaseCount('payments', 1);
});

test('a checkout key cannot be reused to access another customers invoice', function (): void {
    $payment = Payment::factory()->create(['request_key' => (string) Str::uuid()]);
    $this->actingAs($this->customer)->postJson(route('payments.store'), [
        'plan' => 'basic', 'request_key' => $payment->request_key,
    ])->assertUnprocessable()->assertJsonValidationErrors('request_key');
});

test('unknown plans cannot create invoices', function (): void {
    PaymentSetting::factory()->create();
    $this->actingAs($this->customer)->postJson(route('payments.store'), ['plan' => 'free'])->assertUnprocessable();
});

test('users see only their own invoice list and cannot access another customers invoice', function (): void {
    $own = Payment::factory()->create(['user_id' => $this->customer->id, 'service_name' => 'My private invoice']);
    $other = Payment::factory()->create(['service_name' => 'Other private invoice']);
    $this->actingAs($this->customer)->get(route('payments.index'))->assertOk()
        ->assertSee('My private invoice')->assertDontSee('Other private invoice');
    $this->get(route('payments.show', $own))->assertOk();
    $this->get(route('payments.show', $other))->assertForbidden();
});

test('administrators can issue custom business invoices at an agreed amount', function (): void {
    PaymentSetting::factory()->create();
    $business = User::factory()->business()->create(['status' => 'approved']);
    $this->actingAs($this->admin)->postJson(route('admin.payments.store'), [
        'email' => $business->email, 'service_name' => 'Kontrak tahunan bisnis', 'amount' => 12000000, 'notes' => 'Sesuai penawaran.',
    ])->assertOk();
    $this->assertDatabaseHas('payments', ['user_id' => $business->id, 'amount' => 12000000, 'status' => 'unpaid', 'created_by' => $this->admin->id]);
    $this->actingAs($business)->get(route('payments.index'))->assertOk()->assertSee('Kontrak tahunan bisnis');
});

test('a customer cannot issue custom invoices or set their own quote', function (): void {
    $this->actingAs($this->customer)->postJson(route('admin.payments.store'), [
        'email' => $this->customer->email, 'service_name' => 'Custom', 'amount' => 1,
    ])->assertForbidden();
});

test('unapproved invoice recipients and invalid amounts are rejected', function (): void {
    PaymentSetting::factory()->create();
    $pending = User::factory()->create();
    $this->actingAs($this->admin)->postJson(route('admin.payments.store'), [
        'email' => $pending->email, 'service_name' => 'Custom', 'amount' => 20000,
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson(route('admin.payments.store'), [
        'email' => $this->customer->email, 'service_name' => 'Custom', 'amount' => -1,
    ])->assertUnprocessable()->assertJsonValidationErrors('amount');
});

test('uploaded payment evidence is stored privately and never marks an invoice approved', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id]);
    Event::fake([PaymentUpdated::class]);
    $this->actingAs($this->customer)->post(route('payments.proof.store', $payment), [
        ...$this->proofData, 'proof' => UploadedFile::fake()->image('bukti.png'), 'status' => 'approved', 'amount' => 1,
    ], ['Accept' => 'application/json'])->assertOk();
    $submission = $payment->submissions()->sole();
    expect($payment->refresh()->status)->toBe('pending')->and($payment->amount)->toBe(20000)
        ->and($submission->status)->toBe('pending')->and($submission->reviewed_by)->toBeNull();
    Storage::disk('local')->assertExists($submission->proof_path);
    Storage::disk('public')->assertMissing($submission->proof_path);
    Event::assertDispatchedTimes(PaymentUpdated::class, 1);
});

test('pending and approved invoices cannot receive duplicate evidence', function (string $status): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id, 'status' => $status]);
    $this->actingAs($this->customer)->post(route('payments.proof.store', $payment), [
        ...$this->proofData, 'proof' => UploadedFile::fake()->image('bukti.png'),
    ], ['Accept' => 'application/json'])->assertForbidden();
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['pending', 'approved']);

test('a failed evidence save rolls back the status and cleans up its private file', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id]);
    Event::fake([PaymentUpdated::class]);
    PaymentSubmission::creating(function (PaymentSubmission $submission): void {
        throw new RuntimeException('Simulated evidence save failure');
    });
    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs($this->customer)->post(route('payments.proof.store', $payment), [
        ...$this->proofData, 'proof' => UploadedFile::fake()->image('proof.png'),
    ], ['Accept' => 'application/json']))->toThrow(RuntimeException::class, 'Simulated evidence save failure');
    expect($payment->refresh()->status)->toBe('unpaid')->and(Storage::disk('local')->allFiles())->toBeEmpty();
    $this->assertDatabaseCount('payment_submissions', 0);
    Event::assertNotDispatched(PaymentUpdated::class);
});

test('evidence submission rejects foreign invoices unsafe files and unavailable methods', function (): void {
    $other = Payment::factory()->create();
    $own = Payment::factory()->create(['user_id' => $this->customer->id]);
    $this->actingAs($this->customer)->post(route('payments.proof.store', $other), [
        ...$this->proofData, 'proof' => UploadedFile::fake()->image('proof.png'),
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->post(route('payments.proof.store', $own), [
        ...$this->proofData, 'payment_method' => 'qris', 'proof' => UploadedFile::fake()->create('proof.svg', 1, 'image/svg+xml'),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['payment_method', 'proof']);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('only owners and approved administrators can read evidence', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id]);
    $submission = PaymentSubmission::factory()->create(['payment_id' => $payment->id]);
    Storage::disk('local')->put($submission->proof_path, 'private evidence');
    $url = route('payments.proof.show', [$payment, $submission]);
    $this->actingAs($this->customer)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox")
        ->assertStreamedContent('private evidence');
    $other = User::factory()->create(['status' => 'approved']);
    $this->actingAs($other)->get($url)->assertForbidden();
    $this->actingAs($this->admin)->get($url)->assertOk();
});

test('missing payment evidence returns not found instead of starting a broken stream', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id]);
    $submission = PaymentSubmission::factory()->create(['payment_id' => $payment->id]);

    $this->actingAs($this->customer)->get(route('payments.proof.show', [$payment, $submission]))->assertNotFound();
});

test('evidence URLs cannot substitute a submission from another invoice', function (): void {
    $one = Payment::factory()->create(['user_id' => $this->customer->id]);
    $two = Payment::factory()->create(['user_id' => $this->customer->id]);
    $submission = PaymentSubmission::factory()->create(['payment_id' => $one->id]);
    $this->actingAs($this->customer)->get(route('payments.proof.show', [$two, $submission]))->assertNotFound();
});

test('administrators review evidence exactly once and record their decision', function (string $decision): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id, 'status' => 'pending']);
    $submission = PaymentSubmission::factory()->create(['payment_id' => $payment->id]);
    Storage::disk('local')->put($submission->proof_path, 'evidence');
    Event::fake([PaymentUpdated::class]);
    $payload = ['submission_id' => $submission->id, 'rejection_reason' => 'Nominal tidak sesuai.'];
    $route = route('admin.payments.'.$decision, $payment);
    $this->actingAs($this->admin)->patchJson($route, $payload)->assertOk();
    $expected = $decision === 'approve' ? 'approved' : 'rejected';
    expect($payment->refresh()->status)->toBe($expected)
        ->and($submission->refresh()->status)->toBe($expected)
        ->and($submission->reviewed_by)->toBe($this->admin->id)
        ->and($submission->reviewed_at)->not->toBeNull();
    $this->patchJson($route, $payload)->assertUnprocessable();
    Event::assertDispatchedTimes(PaymentUpdated::class, 1);
})->with(['approve', 'reject']);

test('missing evidence cannot be approved and rejected decisions need a reason', function (): void {
    $payment = Payment::factory()->create(['status' => 'pending']);
    $submission = PaymentSubmission::factory()->create(['payment_id' => $payment->id]);
    $this->actingAs($this->admin)->patchJson(route('admin.payments.approve', $payment), ['submission_id' => $submission->id])
        ->assertUnprocessable()->assertJsonValidationErrors('proof');
    $this->patchJson(route('admin.payments.reject', $payment), ['submission_id' => $submission->id])
        ->assertUnprocessable()->assertJsonValidationErrors('rejection_reason');
    expect($payment->refresh()->status)->toBe('pending');
});

test('customers and unapproved administrators cannot approve payments', function (string $role, string $status): void {
    $user = User::factory()->create(['role' => $role, 'status' => $status]);
    $payment = Payment::factory()->create(['status' => 'pending']);
    $this->actingAs($user)->patchJson(route('admin.payments.approve', $payment), ['submission_id' => 1])->assertForbidden();
})->with(['customer' => ['user', 'approved'], 'pending admin' => ['admin', 'pending']]);

test('an administrator cannot approve their own invoice after a role change', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->admin->id, 'status' => 'pending']);
    $this->actingAs($this->admin)->patchJson(route('admin.payments.approve', $payment), ['submission_id' => 1])->assertForbidden();
});

test('rejected evidence can be resubmitted without destroying the previous audit record', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id, 'status' => 'rejected']);
    $old = PaymentSubmission::factory()->create(['payment_id' => $payment->id, 'status' => 'rejected', 'rejection_reason' => 'Tidak jelas.']);
    Storage::disk('local')->put($old->proof_path, 'original');
    $this->actingAs($this->customer)->post(route('payments.proof.store', $payment), [
        ...$this->proofData, 'proof' => UploadedFile::fake()->image('new.png'),
    ], ['Accept' => 'application/json'])->assertOk();
    expect($payment->submissions()->count())->toBe(2)->and($old->refresh()->rejection_reason)->toBe('Tidak jelas.');
    Storage::disk('local')->assertExists($old->proof_path);
    $this->actingAs($this->admin)->patchJson(route('admin.payments.approve', $payment), ['submission_id' => $old->id])->assertUnprocessable();
    expect($payment->refresh()->status)->toBe('pending');
});

test('only super administrators may configure payment destinations', function (): void {
    $this->actingAs($this->admin)->get(route('admin.payments.settings'))->assertForbidden();
    $this->putJson(route('admin.payments.settings.update'), $this->settingData)->assertForbidden();
    $this->actingAs($this->superAdmin)->get(route('admin.payments.settings'))->assertOk();
    $this->put(route('admin.payments.settings.update'), $this->settingData)->assertRedirect(route('admin.payments.settings'));
    expect(PaymentSetting::instructions()['bank_transfer']['account_number'])->toBe('1234567890');
});

test('enabled bank and qris methods require complete real destination details', function (): void {
    $this->actingAs($this->superAdmin)->putJson(route('admin.payments.settings.update'), [
        ...$this->settingData, 'account_number' => '', 'qris_enabled' => true, 'qris_merchant' => '',
    ])->assertUnprocessable()->assertJsonValidationErrors(['account_number', 'qris_file', 'qris_merchant']);
});

test('qris is an uploaded merchant image and remains unchanged for readability', function (): void {
    $file = UploadedFile::fake()->image('merchant.png');
    $original = file_get_contents($file->getRealPath());
    $this->actingAs($this->superAdmin)->put(route('admin.payments.settings.update'), [
        ...$this->settingData, 'qris_enabled' => true, 'qris_merchant' => 'Merchant Uji', 'qris_file' => $file,
    ])->assertRedirect();
    $setting = PaymentSetting::query()->findOrFail(1);
    expect(Storage::disk('public')->get($setting->qris_image))->toBe($original)
        ->and(PaymentSetting::instructions()['qris']['merchant'])->toBe('Merchant Uji');
});

test('existing invoices keep their payment destination when settings change', function (): void {
    PaymentSetting::factory()->create();
    $this->actingAs($this->customer)->post(route('payments.store'), ['plan' => 'basic'])->assertRedirect();
    $payment = Payment::query()->sole();
    $this->actingAs($this->superAdmin)->put(route('admin.payments.settings.update'), [
        ...$this->settingData, 'account_number' => '999999999',
    ])->assertRedirect();
    expect($payment->refresh()->instructions['bank_transfer']['account_number'])->toBe('1234567890')
        ->and(PaymentSetting::instructions()['bank_transfer']['account_number'])->toBe('999999999');
});

test('a manual qris invoice can be submitted reviewed by a super administrator and displayed as approved', function (): void {
    $image = UploadedFile::fake()->image('qris-test.png');
    $path = Storage::disk('public')->putFile('payment-methods', $image);
    PaymentSetting::factory()->create(['qris_enabled' => true, 'qris_image' => $path, 'qris_merchant' => 'Merchant Uji']);
    $this->actingAs($this->customer)->post(route('payments.store'), ['plan' => 'premium'])->assertRedirect();
    $payment = Payment::query()->sole();
    $this->get(route('payments.show', $payment))->assertOk()->assertSee('Merchant Uji');
    $this->post(route('payments.proof.store', $payment), [
        ...$this->proofData, 'payment_method' => 'qris', 'proof' => UploadedFile::fake()->image('paid.png'),
    ], ['Accept' => 'application/json'])->assertOk();
    $submission = $payment->submissions()->sole();
    $this->actingAs($this->superAdmin)->patchJson(route('admin.payments.approve', $payment), [
        'submission_id' => $submission->id,
    ])->assertOk();
    expect($payment->refresh()->amount)->toBe(35000)->and($payment->status)->toBe('approved')
        ->and($submission->refresh()->payment_method)->toBe('qris')
        ->and($submission->reviewed_by)->toBe($this->superAdmin->id);
    $this->actingAs($this->customer)->get(route('payments.show', $payment))->assertOk()->assertSee('Pembayaran telah diverifikasi');
});

test('payment events are private and contain no invoice or evidence data', function (): void {
    $event = new PaymentUpdated($this->customer->id);
    expect($event->broadcastAs())->toBe('payments.updated')->and($event->broadcastWith())->toBe(['updated' => true])
        ->and($event->broadcastOn()[0]->name)->toBe('private-admin.payments')
        ->and($event->broadcastOn()[1]->name)->toBe('private-payments.'.$this->customer->id);
});

test('private payment channels prevent access by other customers', function (string $actor, string $channel, int $status): void {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
    ]);
    require base_path('routes/channels.php');
    $channelName = $channel === 'owner' ? 'private-payments.'.$this->customer->id : 'private-admin.payments';
    $user = $actor === 'owner' ? $this->customer : ($actor === 'admin' ? $this->admin : User::factory()->create());
    $this->actingAs($user)->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => $channelName])->assertStatus($status);
})->with([
    'own payments' => ['owner', 'owner', 200],
    'other payments' => ['other', 'owner', 403],
    'admin payments denied to customer' => ['owner', 'admin', 403],
    'admin payments allowed' => ['admin', 'admin', 200],
]);

test('rolled back invoice changes never publish an event', function (): void {
    DB::beginTransaction();
    Payment::factory()->create();
    DB::rollBack();
    Event::assertNotDispatched(PaymentUpdated::class);
});

test('payment ledgers cannot be deleted through user or admin routes', function (): void {
    $payment = Payment::factory()->create();
    $this->actingAs($this->superAdmin)->deleteJson('/admin/payments/'.$payment->id)->assertNotFound();
    $this->deleteJson(route('payments.show', $payment))->assertStatus(405);
    $this->assertModelExists($payment);
});

test('user and admin payment pages render current pending submissions', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id, 'status' => 'pending']);
    PaymentSubmission::factory()->create(['payment_id' => $payment->id]);
    $this->actingAs($this->admin)->get(route('admin.payments.index'))->assertOk()->assertSee('Approve pembayaran')->assertSee('Riwayat bukti pembayaran');
    $this->actingAs($this->customer)->get(route('payments.show', $payment))->assertOk()->assertSee('Bukti sedang diperiksa.');
});
