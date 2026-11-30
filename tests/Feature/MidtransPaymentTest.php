<?php

use App\Events\PaymentUpdated;
use App\Events\SubscriptionUpdated;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    config([
        'midtrans.enabled' => true, 'midtrans.is_production' => false,
        'midtrans.server_key' => 'SB-Mid-server-testing-only',
        'midtrans.client_key' => 'SB-Mid-client-testing-only',
    ]);
    Http::preventStrayRequests();
    Event::fake([PaymentUpdated::class, SubscriptionUpdated::class]);
    $this->customer = User::factory()->create(['status' => 'approved']);
    $this->payment = Payment::factory()->create([
        'user_id' => $this->customer->id, 'provider' => 'midtrans',
        'midtrans_environment' => 'sandbox', 'instructions' => [],
    ]);
    $this->payload = static fn (Payment $payment, array $overrides = []): array => [
        ...[
            'order_id' => $payment->reference, 'gross_amount' => number_format($payment->amount, 2, '.', ''),
            'transaction_status' => 'settlement', 'transaction_id' => 'transaction-test-1',
            'status_code' => '200', 'payment_type' => 'qris', 'currency' => 'IDR',
        ], ...$overrides,
    ];
    $this->notification = function (array $overrides = []): array {
        $data = ($this->payload)($this->payment, $overrides);
        $data['signature_key'] = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].config('midtrans.server_key'));

        return $data;
    };
});

test('subscribe links lead directly to the selected package checkout', function (): void {
    $this->get('/service')->assertOk()
        ->assertSee(route('subscriptions.checkout', 'basic'), false)
        ->assertSee(route('subscriptions.checkout', 'standard'), false)
        ->assertSee(route('subscriptions.checkout', 'premium'), false);
    $this->actingAs($this->customer)->get(route('subscriptions.checkout', 'standard'))
        ->assertOk()->assertSee('Pembayaran paket Standard')->assertSee('25.000')
        ->assertSee('name="plan" value="standard"', false)->assertSee('Midtrans Sandbox');
});

test('checkout requires login preserves the chosen plan and rejects unknown packages', function (): void {
    $this->get(route('subscriptions.checkout', 'premium'))->assertRedirect(route('login'));
    $this->assertEquals(route('subscriptions.checkout', 'premium'), session('url.intended'));
    $this->actingAs($this->customer)->get('/subscribe/nonexistent')->assertNotFound();
});

test('an unapproved user can see the chosen package but cannot buy it', function (): void {
    $pending = User::factory()->create();
    $this->actingAs($pending)->get(route('subscriptions.checkout', 'basic'))->assertOk()->assertDontSee('Lanjutkan pembayaran');
    $this->postJson(route('payments.store'), ['plan' => 'basic', 'provider' => 'midtrans'])->assertForbidden();
});

test('midtrans invoices can be created without manual bank settings and retain server prices', function (): void {
    $this->actingAs($this->customer)->post(route('payments.store'), [
        'plan' => 'premium', 'provider' => 'midtrans', 'amount' => 1, 'status' => 'approved',
    ])->assertRedirect();
    $payment = Payment::query()->latest('id')->firstOrFail();
    expect($payment->amount)->toBe(35000)->and($payment->provider)->toBe('midtrans')
        ->and($payment->midtrans_environment)->toBe('sandbox')->and($payment->status)->toBe('unpaid');
    $this->assertDatabaseCount('subscriptions', 0);
    Http::assertNothingSent();
});

test('a new subscription checkout redirects to its invoice without a false request key error', function (string $plan): void {
    $checkout = $this->actingAs($this->customer)->get(route('subscriptions.checkout', $plan))->assertOk();
    preg_match('/name="request_key" value="([^"]+)"/', $checkout->getContent(), $matches);
    expect($matches)->toHaveCount(2);

    $payload = ['plan' => $plan, 'provider' => 'midtrans', 'request_key' => $matches[1]];
    $response = $this->post(route('payments.store'), $payload);
    $payment = Payment::query()->where('request_key', $matches[1])->sole();
    $destination = route('payments.show', ['payment' => $payment, 'pay' => 1]);

    $response->assertSessionHasNoErrors()->assertRedirect($destination);
    expect($payment->kind)->toBe('subscription')
        ->and($payment->plan)->toBe($plan)
        ->and($payment->amount)->toBe(config('payments.plans.'.$plan.'.amount'));
    $this->post(route('payments.store'), $payload)->assertSessionHasNoErrors()->assertRedirect($destination);
    $this->assertDatabaseCount('payments', 2);
    Http::assertNothingSent();
})->with(['basic', 'standard', 'premium']);

test('missing gateway credentials cannot silently fall back or create a payment', function (): void {
    config(['midtrans.server_key' => '']);
    $this->actingAs($this->customer)->postJson(route('payments.store'), ['plan' => 'basic', 'provider' => 'midtrans'])
        ->assertUnprocessable()->assertJsonValidationErrors('provider');
    $this->assertDatabaseCount('payments', 1);
});

test('snap tokens are created server side once encrypted at rest and use the sandbox api', function (): void {
    Http::fake(['https://app.sandbox.midtrans.com/*' => Http::response(['token' => 'test-snap-token'], 201)]);
    $url = route('payments.midtrans.token', $this->payment);
    $this->actingAs($this->customer)->postJson($url, ['amount' => 1])->assertOk()->assertJson(['token' => 'test-snap-token']);
    $this->postJson($url)->assertOk()->assertJson(['token' => 'test-snap-token']);
    Http::assertSentCount(1);
    Http::assertSent(fn ($request): bool => $request['transaction_details']['gross_amount'] === 20000
        && $request['transaction_details']['order_id'] === $this->payment->reference
        && $request['credit_card']['secure'] === true
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-testing-only:')));
    expect($this->payment->refresh()->snap_token)->toBe('test-snap-token')
        ->and($this->payment->getRawOriginal('snap_token'))->not->toBe('test-snap-token')
        ->and($this->payment->toArray())->not->toHaveKey('snap_token');
});

test('snap works without javascript by redirecting only to the configured midtrans host', function (): void {
    Http::fake(['https://app.sandbox.midtrans.com/*' => Http::response([
        'token' => 'test-token', 'redirect_url' => 'https://malicious.example/',
    ], 201)]);
    $this->actingAs($this->customer)->post(route('payments.midtrans.token', $this->payment))
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/test-token');
});

test('other customers and administrators cannot obtain a customer payment token', function (): void {
    $other = User::factory()->create(['status' => 'approved']);
    $this->actingAs($other)->postJson(route('payments.midtrans.token', $this->payment))->assertForbidden();
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->actingAs($admin)->postJson(route('payments.midtrans.token', $this->payment))->assertForbidden();
    Http::assertNothingSent();
});

test('paid and expired invoices cannot start another snap transaction', function (string $status): void {
    $this->payment->update(['status' => $status]);
    $this->actingAs($this->customer)->postJson(route('payments.midtrans.token', $this->payment))->assertForbidden();
    Http::assertNothingSent();
})->with(['approved', 'expired', 'refunded']);

test('switching gateway environments cannot accidentally charge a sandbox invoice in production', function (): void {
    config(['midtrans.is_production' => true]);
    $this->actingAs($this->customer)->postJson(route('payments.midtrans.token', $this->payment))->assertStatus(409);
    Http::assertNothingSent();
});

test('production endpoints are used only when explicitly enabled for a production invoice', function (): void {
    config(['midtrans.is_production' => true]);
    $this->payment->update(['midtrans_environment' => 'production']);
    Http::fake(['https://app.midtrans.com/*' => Http::response(['token' => 'production-test-token'], 201)]);
    $this->actingAs($this->customer)->postJson(route('payments.midtrans.token', $this->payment))->assertOk();
    Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'https://app.midtrans.com/'));
});

test('rejected token requests and network failures do not create an active subscription', function (): void {
    Http::fake(['https://app.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Invalid key']], 401)]);
    $this->actingAs($this->customer)->postJson(route('payments.midtrans.token', $this->payment))->assertUnprocessable();
    expect($this->payment->refresh()->snap_token)->toBeNull();
    $this->assertDatabaseCount('subscriptions', 0);
});

test('webhook signatures are checked before any outbound api call', function (): void {
    $data = ($this->notification)();
    $data['signature_key'] = str_repeat('0', 128);
    $this->postJson(route('midtrans.webhook'), $data)->assertForbidden();
    Http::assertNothingSent();
    expect($this->payment->refresh()->status)->toBe('unpaid');
});

test('webhooks use authoritative api status rather than trusting their request payload', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->payload)($this->payment, ['transaction_status' => 'pending']))]);
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertOk();
    expect($this->payment->refresh()->status)->toBe('pending');
    $this->assertDatabaseCount('subscriptions', 0);
});

test('verified midtrans statuses are mapped safely', function (string $gatewayStatus, ?string $fraud, string $expected): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->payload)($this->payment, [
        'transaction_status' => $gatewayStatus, 'fraud_status' => $fraud,
    ]))]);
    $this->actingAs($this->customer)->postJson(route('payments.midtrans.sync', $this->payment))->assertOk();
    expect($this->payment->refresh()->status)->toBe($expected);
    $this->assertDatabaseCount('subscriptions', $expected === 'approved' ? 1 : 0);
})->with([
    'qris settled' => ['settlement', null, 'approved'],
    'card accepted' => ['capture', 'accept', 'approved'],
    'challenged card' => ['capture', 'challenge', 'pending'],
    'unconfirmed card' => ['capture', null, 'pending'],
    'challenged settlement' => ['settlement', 'deny', 'pending'],
    'waiting' => ['pending', null, 'pending'],
    'preauthorization' => ['authorize', null, 'pending'],
    'denied' => ['deny', null, 'failed'],
    'failed' => ['failure', null, 'failed'],
    'expired' => ['expire', null, 'expired'],
    'cancelled' => ['cancel', null, 'cancelled'],
    'refunded' => ['refund', null, 'refunded'],
    'partially refunded' => ['partial_refund', null, 'refunded'],
    'chargeback' => ['chargeback', null, 'disputed'],
]);

test('duplicate notifications activate a subscription only once without extending service', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->payload)($this->payment))]);
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertOk();
    $subscription = Subscription::query()->sole();
    $end = $subscription->ends_at->toISOString();
    $this->travel(1)->hours();
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertOk();
    $this->assertDatabaseCount('subscriptions', 1);
    expect($subscription->refresh()->ends_at->toISOString())->toBe($end);
});

test('old pending results cannot downgrade an approved payment', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::sequence()
        ->push(($this->payload)($this->payment))
        ->push(($this->payload)($this->payment, ['transaction_status' => 'pending']))]);
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertOk();
    $this->postJson(route('midtrans.webhook'), ($this->notification)(['transaction_status' => 'pending']))->assertOk();
    expect($this->payment->refresh()->status)->toBe('approved');
    $this->assertDatabaseCount('subscriptions', 1);
});

test('refunds suspend service and stale success cannot reactivate refunded payments', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::sequence()
        ->push(($this->payload)($this->payment))
        ->push(($this->payload)($this->payment, ['transaction_status' => 'refund']))
        ->push(($this->payload)($this->payment))]);
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertOk();
    $this->postJson(route('midtrans.webhook'), ($this->notification)(['transaction_status' => 'refund']))->assertOk();
    expect(Subscription::query()->sole()->status())->toBe('suspended')->and($this->payment->refresh()->status)->toBe('refunded');
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertOk();
    expect($this->payment->refresh()->status)->toBe('refunded')->and(Subscription::query()->sole()->status())->toBe('suspended');
});

test('amount currency order and transaction mismatches never approve service', function (array $override): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->payload)($this->payment, $override))]);
    $this->actingAs($this->customer)->postJson(route('payments.midtrans.sync', $this->payment))->assertUnprocessable();
    expect($this->payment->refresh()->status)->toBe('unpaid');
    $this->assertDatabaseCount('subscriptions', 0);
})->with([
    'amount' => [['gross_amount' => '1.00']],
    'fraction' => [['gross_amount' => '20000.01']],
    'currency' => [['currency' => 'USD']],
    'order' => [['order_id' => 'another-order']],
    'transaction missing' => [['transaction_id' => null]],
    'unknown status' => [['transaction_status' => 'unknown']],
]);

test('api timeouts keep status unchanged and return a retryable response', function (): void {
    Http::fake(fn () => throw new ConnectionException('test timeout'));
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertStatus(503);
    expect($this->payment->refresh()->status)->toBe('unpaid');
});

test('not yet charged snap sessions can be checked locally but webhooks require a retry', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404)]);
    $this->actingAs($this->customer)->postJson(route('payments.midtrans.sync', $this->payment))->assertOk();
    $this->postJson(route('midtrans.webhook'), ($this->notification)())->assertStatus(503);
    expect($this->payment->refresh()->status)->toBe('unpaid');
});

test('midtrans payments cannot be manually approved or supplied with uploaded evidence', function (): void {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->actingAs($admin)->patchJson(route('admin.payments.approve', $this->payment), ['submission_id' => 1])->assertForbidden();
    $this->actingAs($this->customer)->postJson(route('payments.proof.store', $this->payment), [])->assertForbidden();
    Http::assertNothingSent();
});

test('gateway secrets are never rendered in payment or checkout html', function (): void {
    $this->actingAs($this->customer)->get(route('payments.show', $this->payment))->assertOk()
        ->assertDontSee('SB-Mid-server-testing-only')->assertSee('SB-Mid-client-testing-only');
    $this->get(route('subscriptions.checkout', 'basic'))->assertDontSee('SB-Mid-server-testing-only');
});
