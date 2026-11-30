<?php

use App\Events\CompanyRequestUpdated;
use App\Events\PaymentUpdated;
use App\Events\SubscriptionUpdated;
use App\Models\CompanyOffer;
use App\Models\CompanyRequest;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
    Event::fake([CompanyRequestUpdated::class, PaymentUpdated::class, SubscriptionUpdated::class]);
    $this->company = User::factory()->business()->create(['status' => 'approved', 'company_name' => 'PT Lestari Uji']);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved', 'name' => 'Admin Penawar']);
    $this->requestData = [
        'contract_period' => 'monthly', 'service_address' => 'Jalan Hijau 10',
        'estimated_volume_kg' => 250.5, 'pickups_per_week' => 3,
        'waste_types' => 'Plastik, kertas', 'notes' => 'Penjemputan pagi.',
    ];
    $this->offerData = [
        'expected_offer_id' => null, 'service_name' => 'Kontrak Pengelolaan Sampah',
        'amount' => 2500000, 'provider' => 'manual', 'terms' => 'Tiga penjemputan per minggu.',
    ];
});

test('service quotation links lead to monthly and annual company request forms', function (): void {
    $this->get('/service')->assertOk()
        ->assertSee(route('company-requests.create', ['period' => 'monthly']), false)
        ->assertSee(route('company-requests.create', ['period' => 'annual']), false);
    $this->get(route('company-requests.create', ['period' => 'annual']))->assertRedirect(route('login'));
    $this->actingAs($this->company)->get(route('company-requests.create', ['period' => 'annual']))
        ->assertOk()->assertViewHas('period', 'annual')->assertSee('PT Lestari Uji');
});

test('only approved business customers may submit requirements', function (string $role, string $status, string $type): void {
    $actor = User::factory()->create(['role' => $role, 'status' => $status, 'account_type' => $type, 'company_name' => 'Uji']);
    $this->actingAs($actor)->postJson(route('company-requests.store'), $this->requestData)->assertForbidden();
    $this->assertDatabaseCount('company_requests', 0);
})->with([
    ['user', 'approved', 'personal'], ['user', 'pending', 'business'],
    ['user', 'rejected', 'business'], ['admin', 'approved', 'business'],
]);

test('submitted identity company ownership status and price cannot be forged', function (): void {
    $this->actingAs($this->company)->post(route('company-requests.store'), [
        ...$this->requestData, 'user_id' => $this->admin->id, 'company_name' => 'Forged company',
        'contact_email' => 'attacker@example.com', 'status' => 'accepted', 'amount' => 1,
        'current_offer_id' => 999, 'payment_id' => 999, 'created_by_name' => 'Forged admin',
    ])->assertRedirect();
    $record = CompanyRequest::query()->sole();
    expect($record->company_name)->toBe($this->company->company_name)
        ->and($record->user_id)->toBe($this->company->id)->and($record->contact_email)->toBe($this->company->email)
        ->and($record->status)->toBe('submitted')->and($record->current_offer_id)->toBeNull()
        ->and($record->payment_id)->toBeNull();
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseHas('company_activities', [
        'action' => 'request_submitted', 'actor_id' => $this->company->id, 'company_name' => $this->company->company_name,
    ]);
    $this->get(route('company-requests.index'))->assertOk()->assertSee($record->reference);
    $this->get(route('company-requests.show', $record))->assertOk()->assertSee('Jalan Hijau 10');
});

test('invalid company requirements cannot create requests', function (array $override, string $field): void {
    $this->actingAs($this->company)->postJson(route('company-requests.store'), [...$this->requestData, ...$override])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('company_requests', 0);
    $this->assertDatabaseCount('company_activities', 0);
})->with([
    [['contract_period' => 'free'], 'contract_period'],
    [['estimated_volume_kg' => 0], 'estimated_volume_kg'],
    [['estimated_volume_kg' => 1.123], 'estimated_volume_kg'],
    [['pickups_per_week' => 8], 'pickups_per_week'],
    [['service_address' => ''], 'service_address'],
    [['waste_types' => []], 'waste_types'],
    [['notes' => str_repeat('a', 2001)], 'notes'],
]);

test('customers cannot read or accept another companys request', function (): void {
    $other = CompanyRequest::factory()->create(['company_name' => 'Private Other Company']);
    $this->actingAs($this->company)->get(route('company-requests.index'))->assertOk()->assertDontSee('Private Other Company');
    $this->get(route('company-requests.show', $other))->assertForbidden();
    $this->post(route('company-requests.accept', $other), ['offer_id' => 1, 'agree' => 1])->assertForbidden();
    $this->get(route('admin.company-requests.index'))->assertForbidden();
});

test('administrators issue versioned offers with server derived attribution and duration', function (string $period, int $months): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id, 'contract_period' => $period]);
    $this->actingAs($this->admin)->get(route('admin.company-requests.index'))->assertOk()->assertSee($record->reference);
    $this->postJson(route('admin.company-requests.offer', $record), [
        ...$this->offerData, 'duration_months' => 7, 'created_by' => $this->company->id,
        'created_by_name' => 'Forged admin', 'company_name' => 'Wrong recipient',
    ])->assertOk();
    $offer = CompanyOffer::query()->sole();
    expect($offer->version)->toBe(1)->and($offer->created_by)->toBe($this->admin->id)
        ->and($offer->created_by_name)->toBe('Admin Penawar')->and($offer->created_by_role)->toBe('admin')
        ->and($offer->duration_months)->toBe($months)->and($offer->company_name)->toBe($record->company_name)
        ->and($record->refresh()->current_offer_id)->toBe($offer->id)->and($record->status)->toBe('quoted');
    $this->assertDatabaseCount('payments', 0);
    $this->get(route('admin.company-requests.show', $record))->assertOk()->assertSee('Admin Penawar')->assertSee('Buat revisi penawaran');
})->with([['monthly', 1], ['annual', 12]]);

test('revisions preserve old prices and stale approval cannot accept an old offer', function (): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id]);
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), $this->offerData)->assertOk();
    $old = $record->refresh()->currentOffer;
    $this->postJson(route('admin.company-requests.offer', $record), [
        ...$this->offerData, 'expected_offer_id' => $old->id, 'amount' => 3000000,
    ])->assertOk();
    expect($old->refresh()->amount)->toBe(2500000)->and($record->offers()->count())->toBe(2);
    $this->actingAs($this->company)->postJson(route('company-requests.accept', $record), ['offer_id' => $old->id, 'agree' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('offer');
    $this->assertDatabaseCount('payments', 0);
    $this->get(route('company-requests.show', $record))->assertOk()->assertSee('Versi 2')->assertSee('Versi 1');
});

test('stale admin forms cannot silently overwrite a newer offer', function (): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create();
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), $this->offerData)->assertOk();
    $this->postJson(route('admin.company-requests.offer', $record), [...$this->offerData, 'amount' => 5000000])
        ->assertUnprocessable()->assertJsonValidationErrors('offer');
    $this->patchJson(route('admin.company-requests.reject', $record), ['expected_offer_id' => null, 'rejection_reason' => 'Stale rejection'])
        ->assertUnprocessable();
    $this->assertDatabaseCount('company_offers', 1);
});

test('acceptance creates exactly one unpaid invoice from the offer and never activates service', function (): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id, 'company_name' => $this->company->company_name]);
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), $this->offerData)->assertOk();
    $offer = $record->refresh()->currentOffer;
    $payload = ['offer_id' => $offer->id, 'agree' => 1, 'amount' => 1, 'status' => 'approved', 'created_by' => 999];
    $this->actingAs($this->company)->post(route('company-requests.accept', $record), $payload)->assertRedirect();
    $payment = Payment::query()->sole();
    $this->post(route('company-requests.accept', $record), $payload)->assertRedirect(route('payments.show', $payment));
    expect($payment->amount)->toBe($offer->amount)->and($payment->status)->toBe('unpaid')
        ->and($payment->created_by_name)->toBe('Admin Penawar')->and($payment->created_by)->toBe($this->admin->id)
        ->and($payment->company_name)->toBe($record->company_name)->and($payment->user_id)->toBe($this->company->id)
        ->and($record->refresh()->accepted_offer_id)->toBe($offer->id)->and($record->accepted_at)->not->toBeNull();
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseCount('subscriptions', 0);
    $this->assertDatabaseCount('company_activities', 2);
    $this->get(route('payments.show', $payment))->assertOk()->assertSee('Admin Penawar')->assertSee($record->company_name);
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), [
        ...$this->offerData, 'expected_offer_id' => $offer->id,
    ])->assertUnprocessable();
    $this->patchJson(route('admin.company-requests.reject', $record), [
        'expected_offer_id' => $offer->id, 'rejection_reason' => 'No longer allowed',
    ])->assertUnprocessable();
});

test('manual company payments still activate subscriptions only after admin verification', function (): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id, 'contract_period' => 'annual']);
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), $this->offerData)->assertOk();
    $offer = $record->refresh()->currentOffer;
    $this->actingAs($this->company)->post(route('company-requests.accept', $record), ['offer_id' => $offer->id, 'agree' => 1]);
    $payment = $record->refresh()->payment;
    $payment->update(['status' => 'pending']);
    $submission = PaymentSubmission::factory()->create(['payment_id' => $payment->id]);
    Storage::disk('local')->put($submission->proof_path, 'test proof');
    $this->actingAs($this->admin)->patchJson(route('admin.payments.approve', $payment), ['submission_id' => $submission->id])->assertOk();
    expect($payment->refresh()->status)->toBe('approved')->and($payment->subscription)->not->toBeNull()
        ->and($payment->subscription->ends_at->diffInMonths($payment->subscription->starts_at, true))->toBe(12.0);
    $this->assertDatabaseHas('company_activities', ['action' => 'payment_approved', 'actor_name' => 'Admin Penawar', 'payment_id' => $payment->id]);
});

test('accepting requires explicit agreement and an active current offer', function (): void {
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id]);
    $this->actingAs($this->company)->postJson(route('company-requests.accept', $record), ['offer_id' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('agree');
    $this->postJson(route('company-requests.accept', $record), ['offer_id' => 1, 'agree' => 1])->assertUnprocessable();
    $this->assertDatabaseCount('payments', 0);
});

test('admin rejection records its reason and permanently closes the request', function (): void {
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id]);
    $this->actingAs($this->admin)->patchJson(route('admin.company-requests.reject', $record), [
        'expected_offer_id' => null, 'rejection_reason' => 'Lokasi belum terjangkau.',
    ])->assertOk();
    expect($record->refresh()->status)->toBe('rejected');
    $this->assertDatabaseHas('company_activities', ['action' => 'request_rejected', 'actor_id' => $this->admin->id]);
    $this->postJson(route('admin.company-requests.offer', $record), $this->offerData)->assertUnprocessable();
    $this->actingAs($this->company)->get(route('company-requests.show', $record))->assertOk()->assertSee('Lokasi belum terjangkau.');
});

test('customers and unapproved administrators cannot issue or reject offers', function (string $role, string $status): void {
    $actor = User::factory()->create(['role' => $role, 'status' => $status]);
    $record = CompanyRequest::factory()->create();
    $this->actingAs($actor)->postJson(route('admin.company-requests.offer', $record), $this->offerData)->assertForbidden();
    $this->patchJson(route('admin.company-requests.reject', $record), ['expected_offer_id' => null, 'rejection_reason' => 'No'])
        ->assertForbidden();
    $this->assertDatabaseCount('company_offers', 0);
})->with([['user', 'approved'], ['admin', 'pending'], ['super_admin', 'rejected']]);

test('an unconfigured gateway or manual payment method cannot be offered', function (string $provider): void {
    config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);
    $record = CompanyRequest::factory()->create();
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), [
        ...$this->offerData, 'provider' => $provider,
    ])->assertUnprocessable()->assertJsonValidationErrors('provider');
    $this->assertDatabaseCount('company_offers', 0);
})->with(['manual', 'midtrans']);

test('private broadcasts contain no quotation prices names or email addresses', function (): void {
    $event = new CompanyRequestUpdated($this->company->id);
    expect($event->broadcastWith())->toBe(['updated' => true])
        ->and(array_map(fn ($channel): string => $channel->name, $event->broadcastOn()))
        ->toBe(['private-admin.company-requests', 'private-company-requests.'.$this->company->id]);
});

test('company midtrans checkout uses the agreed amount and activates only after server verification', function (): void {
    config([
        'midtrans.enabled' => true, 'midtrans.is_production' => false,
        'midtrans.server_key' => 'SB-Mid-server-testing-only', 'midtrans.client_key' => 'SB-Mid-client-testing-only',
    ]);
    Http::preventStrayRequests();
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id, 'contract_period' => 'annual']);
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), [
        ...$this->offerData, 'provider' => 'midtrans',
    ])->assertOk();
    $offer = $record->refresh()->currentOffer;
    Http::assertNothingSent();
    $this->actingAs($this->company)->post(route('company-requests.accept', $record), ['offer_id' => $offer->id, 'agree' => 1])->assertRedirect();
    $payment = $record->refresh()->payment;
    $this->assertDatabaseCount('subscriptions', 0);
    Http::fake([
        'https://app.sandbox.midtrans.com/*' => Http::response(['token' => 'company-snap-token'], 201),
        'https://api.sandbox.midtrans.com/*' => Http::response([
            'order_id' => $payment->reference, 'gross_amount' => '2500000.00', 'transaction_status' => 'settlement',
            'transaction_id' => 'company-transaction-test', 'status_code' => '200', 'payment_type' => 'qris', 'currency' => 'IDR',
        ]),
    ]);
    $this->postJson(route('payments.midtrans.token', $payment), ['amount' => 1])->assertOk()->assertJson(['token' => 'company-snap-token']);
    Http::assertSent(fn ($request): bool => $request->method() === 'POST' && $request['transaction_details']['gross_amount'] === 2500000);
    expect($payment->refresh()->status)->toBe('unpaid');
    $this->postJson(route('payments.midtrans.sync', $payment))->assertOk()->assertJsonPath('status', 'approved');
    expect($payment->refresh()->subscription)->not->toBeNull()->and($payment->created_by_name)->toBe('Admin Penawar');
    $this->assertDatabaseCount('subscriptions', 1);
});

test('a changed gateway environment requires a fresh offer before company acceptance', function (): void {
    config(['midtrans.enabled' => true, 'midtrans.is_production' => false, 'midtrans.server_key' => 'test', 'midtrans.client_key' => 'test']);
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id]);
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), [...$this->offerData, 'provider' => 'midtrans'])->assertOk();
    $offer = $record->refresh()->currentOffer;
    config(['midtrans.is_production' => true]);
    $this->actingAs($this->company)->postJson(route('company-requests.accept', $record), ['offer_id' => $offer->id, 'agree' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('provider');
    $this->assertDatabaseCount('payments', 0);
});

test('invalid offer amounts terms and revision tokens do not create a quote', function (array $override, string $field): void {
    PaymentSetting::factory()->create();
    $record = CompanyRequest::factory()->create();
    $this->actingAs($this->admin)->postJson(route('admin.company-requests.offer', $record), [...$this->offerData, ...$override])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('company_offers', 0);
})->with([
    [['amount' => 999], 'amount'], [['amount' => 1.5], 'amount'],
    [['terms' => ''], 'terms'], [['provider' => 'free'], 'provider'],
    [['expected_offer_id' => 'invalid'], 'expected_offer_id'],
]);

test('company channels isolate customers and deny admin streams to nonadmins', function (string $actor, string $channel, int $code): void {
    config([
        'broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test-app',
    ]);
    require base_path('routes/channels.php');
    $user = match ($actor) {
        'owner' => $this->company,
        'admin' => $this->admin,
        default => User::factory()->business()->create(['status' => 'approved']),
    };
    $name = $channel === 'owner' ? 'private-company-requests.'.$this->company->id : 'private-admin.company-requests';
    $this->actingAs($user)->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => $name])->assertStatus($code);
})->with([
    ['owner', 'owner', 200], ['other', 'owner', 403],
    ['owner', 'admin', 403], ['admin', 'admin', 200],
]);

test('company notes and quotation terms are escaped rather than executed as html', function (): void {
    $record = CompanyRequest::factory()->create(['user_id' => $this->company->id, 'notes' => '<script>alert(1)</script>']);
    CompanyOffer::factory()->create(['company_request_id' => $record->id, 'terms' => '<img src=x onerror=alert(1)>']);
    $this->actingAs($this->company)->get(route('company-requests.show', $record))->assertOk()
        ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});
