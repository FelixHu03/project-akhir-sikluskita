<?php

use App\Actions\ActivateSubscription;
use App\Events\PaymentUpdated;
use App\Events\SubscriptionUpdated;
use App\Models\Payment;
use App\Models\PaymentSubmission;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
    Event::fake([SubscriptionUpdated::class, PaymentUpdated::class]);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->customer = User::factory()->create(['status' => 'approved']);
});

test('the admin subscription page is active and includes its sidebar link', function (): void {
    $this->actingAs($this->admin)->get(route('admin.subscriptions.index'))->assertOk()
        ->assertSee('Subscription Management')
        ->assertSee(route('admin.subscriptions.index'), false)
        ->assertSee('Kelola masa layanan');
});

test('customers and pending administrators cannot manage subscriptions', function (string $role, string $status): void {
    $user = User::factory()->create(['role' => $role, 'status' => $status]);
    $this->actingAs($user)->get(route('admin.subscriptions.index'))->assertForbidden();
    $payment = Payment::factory()->create(['status' => 'approved']);
    $this->postJson(route('admin.subscriptions.activate', $payment))->assertForbidden();
})->with(['customer' => ['user', 'approved'], 'pending admin' => ['admin', 'pending']]);

test('manual payment approval activates the corresponding subscription atomically', function (): void {
    $payment = Payment::factory()->create(['user_id' => $this->customer->id, 'status' => 'pending', 'duration_months' => 12]);
    $submission = PaymentSubmission::factory()->create(['payment_id' => $payment->id]);
    Storage::disk('local')->put($submission->proof_path, 'proof');
    $this->actingAs($this->admin)->patchJson(route('admin.payments.approve', $payment), ['submission_id' => $submission->id])->assertOk();
    $subscription = Subscription::query()->sole();
    expect($subscription->user_id)->toBe($this->customer->id)
        ->and($subscription->payment_id)->toBe($payment->id)
        ->and($subscription->status())->toBe('active')
        ->and($subscription->ends_at->toDateString())->toBe(now()->addMonthsNoOverflow(12)->toDateString());
    Event::assertDispatchedTimes(SubscriptionUpdated::class, 1);
});

test('unpaid pending and rejected payments cannot create a subscription', function (string $status): void {
    $payment = Payment::factory()->create(['status' => $status]);
    $this->actingAs($this->admin)->postJson(route('admin.subscriptions.activate', $payment))->assertUnprocessable();
    $this->assertDatabaseCount('subscriptions', 0);
})->with(['unpaid', 'pending', 'rejected', 'failed', 'refunded']);

test('approved historical invoices can be deliberately activated without duplication', function (): void {
    $payment = Payment::factory()->create(['status' => 'approved', 'approved_at' => now()->subMonths(3)]);
    $this->actingAs($this->admin)->get(route('admin.subscriptions.index'))->assertSee($payment->reference);
    $this->postJson(route('admin.subscriptions.activate', $payment))->assertOk();
    $firstEnd = Subscription::query()->sole()->ends_at->toISOString();
    $this->postJson(route('admin.subscriptions.activate', $payment))->assertOk();
    $this->assertDatabaseCount('subscriptions', 1);
    expect(Subscription::query()->sole()->ends_at->toISOString())->toBe($firstEnd);
});

test('renewals are queued after an existing paid period rather than overlapping it', function (): void {
    $first = Payment::factory()->create(['user_id' => $this->customer->id, 'status' => 'approved']);
    $second = Payment::factory()->create(['user_id' => $this->customer->id, 'status' => 'approved']);
    $activate = app(ActivateSubscription::class);
    $one = $activate->handle($first);
    $two = $activate->handle($second);
    expect($two->starts_at->toISOString())->toBe($one->ends_at->toISOString())
        ->and($two->status())->toBe('scheduled');
});

test('month end activation never overflows into the following month', function (): void {
    $this->travelTo(now()->setDate(2027, 1, 31)->startOfDay());
    $payment = Payment::factory()->create(['status' => 'approved']);
    $subscription = app(ActivateSubscription::class)->handle($payment);
    expect($subscription->ends_at->toDateString())->toBe('2027-02-28');
});

test('customers only see their own subscriptions', function (): void {
    Subscription::factory()->create(['user_id' => $this->customer->id, 'service_name' => 'My Basic Plan']);
    Subscription::factory()->create(['service_name' => 'Other private plan']);
    $this->actingAs($this->customer)->get(route('subscriptions.index'))->assertOk()
        ->assertSee('My Basic Plan')->assertDontSee('Other private plan');
});

test('subscription status changes to expired without a scheduled database write', function (): void {
    $subscription = Subscription::factory()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->addMinute()]);
    expect($subscription->status())->toBe('active');
    $this->travel(2)->minutes();
    expect($subscription->status())->toBe('expired');
});

test('administrators can filter subscriptions by their effective state', function (): void {
    Subscription::factory()->create(['service_name' => 'Active Subscription']);
    Subscription::factory()->create(['service_name' => 'Expired Subscription', 'starts_at' => now()->subMonths(2), 'ends_at' => now()->subMonth()]);
    Subscription::factory()->create(['service_name' => 'Cancelled Subscription', 'cancelled_at' => now()]);
    $this->actingAs($this->admin)->get(route('admin.subscriptions.index', ['status' => 'active']))->assertOk()
        ->assertSee('Active Subscription')->assertDontSee('Expired Subscription')->assertDontSee('Cancelled Subscription');
    $this->get(route('admin.subscriptions.index', ['status' => 'expired']))->assertOk()->assertSee('Expired Subscription')->assertDontSee('Active Subscription');
});

test('cancellation records the responsible administrator and does not delete or refund payment', function (): void {
    $subscription = Subscription::factory()->create();
    Event::fake([SubscriptionUpdated::class]);
    $this->actingAs($this->admin)->patchJson(route('admin.subscriptions.cancel', $subscription), [
        'cancellation_reason' => 'Permintaan pelanggan.',
    ])->assertOk();
    expect($subscription->refresh()->status())->toBe('cancelled')->and($subscription->cancelled_by)->toBe($this->admin->id)
        ->and($subscription->payment->status)->toBe('approved');
    $this->assertModelExists($subscription);
    Event::assertDispatchedTimes(SubscriptionUpdated::class, 1);
    $this->patchJson(route('admin.subscriptions.cancel', $subscription), ['cancellation_reason' => 'Again'])->assertUnprocessable();
});

test('cancellation requires a reason and is denied to customers', function (): void {
    $subscription = Subscription::factory()->create();
    $this->actingAs($this->admin)->patchJson(route('admin.subscriptions.cancel', $subscription), [])->assertUnprocessable();
    $this->actingAs($this->customer)->patchJson(route('admin.subscriptions.cancel', $subscription), ['cancellation_reason' => 'Cancel'])->assertForbidden();
});

test('rolled back subscription activation does not publish an event or retain service', function (): void {
    $payment = Payment::factory()->create(['status' => 'approved']);
    DB::beginTransaction();
    app(ActivateSubscription::class)->handle($payment);
    DB::rollBack();
    $this->assertDatabaseCount('subscriptions', 0);
    Event::assertNotDispatched(SubscriptionUpdated::class);
});

test('subscription channels are private and enforce administrator or owner permissions', function (string $actor, string $channel, int $expected): void {
    config([
        'broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test',
        'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test',
    ]);
    require base_path('routes/channels.php');
    $name = $channel === 'admin' ? 'private-admin.subscriptions' : 'private-subscriptions.'.$this->customer->id;
    $user = $actor === 'admin' ? $this->admin : ($actor === 'owner' ? $this->customer : User::factory()->create());
    $this->actingAs($user)->postJson('/broadcasting/auth', ['channel_name' => $name, 'socket_id' => '123.456'])->assertStatus($expected);
})->with([
    ['admin', 'admin', 200], ['owner', 'owner', 200], ['owner', 'admin', 403], ['other', 'owner', 403],
]);

test('subscription broadcasts contain no customer or billing data', function (): void {
    $event = new SubscriptionUpdated($this->customer->id);
    expect($event->broadcastAs())->toBe('subscriptions.updated')
        ->and($event->broadcastWith())->toBe(['updated' => true])
        ->and($event->broadcastOn()[0]->name)->toBe('private-admin.subscriptions');
});
