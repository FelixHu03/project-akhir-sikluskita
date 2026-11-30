<?php

use App\Actions\ActivateSubscription;
use App\Actions\CreateProductOrder;
use App\Actions\SyncMidtransPayment;
use App\Events\PaymentUpdated;
use App\Events\SiteContentUpdated;
use App\Events\SubscriptionUpdated;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Event::fake([PaymentUpdated::class, SiteContentUpdated::class, SubscriptionUpdated::class]);
    config([
        'midtrans.enabled' => true, 'midtrans.is_production' => false,
        'midtrans.server_key' => 'SB-Mid-server-test', 'midtrans.client_key' => 'SB-Mid-client-test',
    ]);
    Http::preventStrayRequests();
    $this->buyer = User::factory()->create(['status' => 'approved']);
    $this->admin = User::factory()->create(['role' => 'super_admin', 'status' => 'approved']);
    $this->product = Product::factory()->create(['stock' => 24, 'price' => 15000]);
    $this->orderData = [
        'request_key' => (string) Str::uuid(), 'unit' => 'lusin', 'quantity' => 1, 'expected_price' => 15000, 'expected_unit' => 'pcs',
        'recipient_name' => 'Penerima', 'recipient_phone' => '081234567890', 'recipient_address' => 'Jalan Uji 10',
    ];
    $this->payment = app(CreateProductOrder::class)->handle($this->buyer, $this->product, $this->orderData);
    $this->gatewayData = static fn (Payment $payment, string $status = 'settlement'): array => [
        'order_id' => $payment->reference, 'gross_amount' => (string) $payment->amount,
        'transaction_status' => $status, 'transaction_id' => 'transaction-'.$payment->id,
        'status_code' => '200', 'payment_type' => 'qris', 'currency' => 'IDR',
    ];
    $this->adminData = [
        'name' => $this->product->name, 'category' => $this->product->category, 'unit' => 'pcs',
        'price' => 15000, 'stock' => 24, 'stock_version' => 1, 'is_active' => true,
        'sort_order' => 0, 'featured_position' => null, 'description' => 'Produk uji',
    ];
});

test('verified settlement commits reserved stock exactly once without activating subscriptions', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->gatewayData)($this->payment))]);
    app(SyncMidtransPayment::class)->handle($this->payment);
    app(SyncMidtransPayment::class)->handle($this->payment);
    expect($this->product->refresh()->stock)->toBe(12)->and($this->product->reserved_stock)->toBe(0)
        ->and($this->payment->refresh()->status)->toBe('approved')->and($this->payment->productOrder->inventory_status)->toBe('committed');
    $this->assertDatabaseCount('subscriptions', 0);
    expect(fn () => app(ActivateSubscription::class)->handle($this->payment))->toThrow(ValidationException::class);
    $this->actingAs($this->admin)->get(route('admin.subscriptions.index'))->assertOk()
        ->assertViewHas('unactivatedPayments', fn ($payments): bool => ! $payments->contains('id', $this->payment->id));
});

test('a signed webhook still verifies the gateway and cannot commit product stock twice', function (): void {
    $data = ($this->gatewayData)($this->payment);
    $data['signature_key'] = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].config('midtrans.server_key'));
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response($data)]);
    $this->postJson(route('midtrans.webhook'), $data)->assertOk();
    $this->postJson(route('midtrans.webhook'), $data)->assertOk();
    expect($this->product->refresh()->stock)->toBe(12)->and($this->product->reserved_stock)->toBe(0);
    $this->assertDatabaseCount('subscriptions', 0);
});

test('terminal failures release reservations exactly once without adding physical stock', function (string $status): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->gatewayData)($this->payment, $status))]);
    app(SyncMidtransPayment::class)->handle($this->payment);
    app(SyncMidtransPayment::class)->handle($this->payment);
    expect($this->product->refresh()->stock)->toBe(24)->and($this->product->reserved_stock)->toBe(0)
        ->and($this->payment->productOrder->inventory_status)->toBe('released');
})->with(['deny', 'expire', 'cancel', 'failure']);

test('pending and fraud challenged payments retain reserved inventory', function (): void {
    $data = [...($this->gatewayData)($this->payment, 'capture'), 'fraud_status' => 'challenge'];
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response($data)]);
    app(SyncMidtransPayment::class)->handle($this->payment);
    expect($this->product->refresh()->stock)->toBe(24)->and($this->product->reserved_stock)->toBe(12)
        ->and($this->payment->refresh()->status)->toBe('pending');
});

test('a second buyer cannot purchase stock held by a pending checkout', function (): void {
    $other = User::factory()->create(['status' => 'approved']);
    $this->actingAs($other)->postJson(route('product-orders.store', $this->product), [
        ...$this->orderData, 'request_key' => (string) Str::uuid(), 'quantity' => 2,
    ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    expect($this->product->refresh()->reserved_stock)->toBe(12);
    $this->assertDatabaseCount('payments', 1);
});

test('the owner may cancel before snap starts but other accounts cannot release their stock', function (): void {
    $order = $this->payment->productOrder;
    $other = User::factory()->create(['status' => 'approved']);
    $this->actingAs($other)->post(route('product-orders.cancel', $order))->assertForbidden();
    $this->actingAs($this->buyer)->post(route('product-orders.cancel', $order))->assertRedirect();
    expect($this->payment->refresh()->status)->toBe('cancelled')->and($this->product->refresh()->reserved_stock)->toBe(0);
    $this->postJson(route('product-orders.cancel', $order))->assertUnprocessable();
    $this->postJson(route('payments.midtrans.token', $this->payment))->assertForbidden();
});

test('closing snap is not a safe cancellation and local stock remains held until verified', function (): void {
    $this->payment->update(['snap_token' => 'existing-token']);
    $this->actingAs($this->buyer)->postJson(route('product-orders.cancel', $this->payment->productOrder))->assertUnprocessable();
    expect($this->product->refresh()->reserved_stock)->toBe(12);
});

test('an expired snap session confirmed absent by midtrans releases its reservation', function (): void {
    $this->travel(32)->minutes();
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404)]);
    $this->artisan('products:reconcile-payments')->assertSuccessful();
    expect($this->payment->refresh()->status)->toBe('expired')
        ->and($this->product->refresh()->reserved_stock)->toBe(0)->and($this->product->stock)->toBe(24);
    $this->actingAs($this->buyer)->postJson(route('payments.midtrans.token', $this->payment))->assertForbidden();
});

test('a not yet expired absent transaction keeps inventory reserved', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404)]);
    $this->artisan('products:reconcile-payments')->assertSuccessful();
    expect($this->payment->refresh()->status)->toBe('unpaid')->and($this->product->refresh()->reserved_stock)->toBe(12);
});

test('gateway errors never release stock merely because a local timer elapsed', function (): void {
    $this->travel(40)->minutes();
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response([], 503)]);
    $this->artisan('products:reconcile-payments')->assertFailed();
    expect($this->product->refresh()->reserved_stock)->toBe(12)->and($this->payment->refresh()->status)->toBe('unpaid');
});

test('mismatched gateway amounts roll back before changing inventory or declaring payment paid', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response([...($this->gatewayData)($this->payment), 'gross_amount' => '1.00'])]);
    $this->actingAs($this->buyer)->postJson(route('payments.midtrans.sync', $this->payment))->assertUnprocessable();
    expect($this->product->refresh()->stock)->toBe(24)->and($this->product->reserved_stock)->toBe(12)
        ->and($this->payment->refresh()->status)->toBe('unpaid');
});

test('paid refunds do not automatically restock goods that may already have been delivered', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::sequence()
        ->push(($this->gatewayData)($this->payment))
        ->push(($this->gatewayData)($this->payment, 'partial_refund'))]);
    app(SyncMidtransPayment::class)->handle($this->payment);
    app(SyncMidtransPayment::class)->handle($this->payment);
    expect($this->payment->refresh()->status)->toBe('refunded')->and($this->product->refresh()->stock)->toBe(12)
        ->and($this->payment->productOrder->inventory_status)->toBe('committed');
});

test('late settlement after release is recorded for review rather than overselling another buyers stock', function (): void {
    $this->actingAs($this->buyer)->post(route('product-orders.cancel', $this->payment->productOrder))->assertRedirect();
    $otherPayment = app(CreateProductOrder::class)->handle($this->buyer, $this->product, [
        ...$this->orderData, 'request_key' => (string) Str::uuid(), 'quantity' => 2,
    ]);
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::sequence()
        ->push(($this->gatewayData)($otherPayment))
        ->push(($this->gatewayData)($this->payment))
        ->push(($this->gatewayData)($this->payment, 'refund'))]);
    app(SyncMidtransPayment::class)->handle($otherPayment);
    app(SyncMidtransPayment::class)->handle($this->payment);
    expect($this->product->refresh()->stock)->toBe(0)->and($this->product->reserved_stock)->toBe(0)
        ->and($this->payment->refresh()->status)->toBe('approved')
        ->and($this->payment->productOrder->inventory_status)->toBe('review');
    $this->get(route('payments.show', $this->payment))->assertOk()->assertSee('stok perlu diperiksa admin');
    app(SyncMidtransPayment::class)->handle($this->payment);
    expect($this->payment->refresh()->status)->toBe('refunded')
        ->and($this->payment->productOrder->inventory_status)->toBe('released')
        ->and($this->product->refresh()->stock)->toBe(0);
});

test('late settlement can still consume unreserved stock when enough remains', function (): void {
    $this->actingAs($this->buyer)->post(route('product-orders.cancel', $this->payment->productOrder))->assertRedirect();
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->gatewayData)($this->payment))]);
    app(SyncMidtransPayment::class)->handle($this->payment);
    expect($this->payment->refresh()->status)->toBe('approved')
        ->and($this->payment->productOrder->inventory_status)->toBe('committed')
        ->and($this->product->refresh()->stock)->toBe(12)->and($this->product->reserved_stock)->toBe(0);
});

test('stale admin forms cannot overwrite stock changed by a checkout', function (): void {
    $this->actingAs($this->admin)->putJson(route('admin.products.update', $this->product), [...$this->adminData, 'stock_version' => 0])
        ->assertUnprocessable()->assertJsonValidationErrors('stock');
    expect($this->product->refresh()->stock)->toBe(24)->and($this->product->reserved_stock)->toBe(12);
});

test('admin stock counts cannot fall below reserved pieces or accept invalid numbers', function (int|float $stock): void {
    $this->actingAs($this->admin)->putJson(route('admin.products.update', $this->product), [...$this->adminData, 'stock' => $stock])
        ->assertUnprocessable()->assertJsonValidationErrors('stock');
    expect($this->product->refresh()->stock)->toBe(24);
})->with([0, 11, -1, 1.5, 10000001]);

test('administrators can record physical stock and see the remaining available balance', function (): void {
    $this->actingAs($this->admin)->putJson(route('admin.products.update', $this->product), [...$this->adminData, 'stock' => 48])->assertOk();
    expect($this->product->refresh()->stock)->toBe(48)->and($this->product->reserved_stock)->toBe(12)->and($this->product->availableStock())->toBe(36);
    $this->get(route('admin.products.index'))->assertOk()->assertSee('Tersedia: 36 pcs');
});

test('products with a sales history cannot be deleted even by super admin', function (): void {
    $this->actingAs($this->admin)->deleteJson(route('admin.products.destroy', $this->product))
        ->assertUnprocessable()->assertJsonValidationErrors('product');
    $this->assertModelExists($this->product);
    $this->assertDatabaseCount('product_orders', 1);
});

test('stock update failures roll back payment confirmation so webhooks can retry safely', function (): void {
    Http::fake(['https://api.sandbox.midtrans.com/*' => Http::response(($this->gatewayData)($this->payment))]);
    Product::updating(function (): never {
        throw new RuntimeException('Stock storage unavailable');
    });
    expect(fn () => app(SyncMidtransPayment::class)->handle($this->payment))->toThrow(RuntimeException::class, 'Stock storage unavailable');
    expect($this->product->refresh()->stock)->toBe(24)->and($this->product->reserved_stock)->toBe(12)
        ->and($this->payment->refresh()->status)->toBe('unpaid')->and($this->payment->productOrder->inventory_status)->toBe('reserved');
});
