<?php

use App\Events\PaymentUpdated;
use App\Events\SiteContentUpdated;
use App\Events\SubscriptionUpdated;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    config([
        'midtrans.enabled' => true, 'midtrans.is_production' => false,
        'midtrans.server_key' => 'SB-Mid-server-test', 'midtrans.client_key' => 'SB-Mid-client-test',
    ]);
    Http::preventStrayRequests();
    Event::fake([PaymentUpdated::class, SiteContentUpdated::class, SubscriptionUpdated::class]);
    $this->buyer = User::factory()->create(['status' => 'approved']);
    $this->product = Product::factory()->create(['name' => 'Pot Daur Ulang', 'price' => 15000, 'stock' => 100]);
    $this->checkoutData = [
        'request_key' => (string) Str::uuid(), 'unit' => 'pcs', 'quantity' => 2, 'expected_price' => 15000, 'expected_unit' => 'pcs',
        'recipient_name' => 'Penerima Uji', 'recipient_phone' => '081234567890', 'recipient_address' => 'Jalan Hijau 10',
    ];
});

test('catalog shows available stock and checkout requires authentication', function (): void {
    $this->get(route('products.index'))->assertOk()->assertSee('Stok tersedia: 100 pcs')
        ->assertSee(route('product-orders.checkout', $this->product), false);
    $this->get(route('product-orders.checkout', $this->product))->assertRedirect(route('login'));
    $this->actingAs($this->buyer)->get(route('product-orders.checkout', $this->product))->assertOk()
        ->assertSee('Checkout Pot Daur Ulang')->assertSee('Pcs (eceran)')->assertSee('Lusin (12 pcs)')
        ->assertSee('Rp 180.000')->assertSee('name="quantity"', false);
});

test('pcs and dozen purchases use server prices and reserve their equivalent pieces', function (string $unit, int $quantity, int $pieces, int $amount): void {
    $this->actingAs($this->buyer)->post(route('product-orders.store', $this->product), [
        ...$this->checkoutData, 'unit' => $unit, 'quantity' => $quantity,
        'amount' => 1, 'status' => 'approved', 'user_id' => 999, 'provider' => 'manual', 'pieces' => 1, 'unit_price' => 1,
    ])->assertRedirect();
    $payment = Payment::query()->sole();
    $order = ProductOrder::query()->sole();
    expect($payment->kind)->toBe('product')->and($payment->provider)->toBe('midtrans')
        ->and($payment->status)->toBe('unpaid')->and($payment->amount)->toBe($amount)
        ->and($payment->user_id)->toBe($this->buyer->id)->and($payment->duration_months)->toBe(0)
        ->and($order->pieces)->toBe($pieces)->and($order->quantity)->toBe($quantity)
        ->and($order->total)->toBe($amount)->and($order->inventory_status)->toBe('reserved')
        ->and($this->product->refresh()->stock)->toBe(100)->and($this->product->reserved_stock)->toBe($pieces)
        ->and($this->product->availableStock())->toBe(100 - $pieces);
    $this->assertDatabaseCount('subscriptions', 0);
    Http::assertNothingSent();
    $this->get(route('payments.show', $payment))->assertOk()->assertSee('Rincian pembelian produk')->assertSee('Penerima Uji');
})->with([['pcs', 3, 3, 45000], ['lusin', 2, 24, 360000]]);

test('a product priced per dozen is not silently sold as an individual piece', function (): void {
    $this->product->update(['unit' => 'lusin', 'price' => 120000]);
    $this->actingAs($this->buyer)->postJson(route('product-orders.store', $this->product), [
        ...$this->checkoutData, 'unit' => 'pcs', 'expected_unit' => 'lusin', 'expected_price' => 120000,
    ])->assertUnprocessable();
    $this->post(route('product-orders.store', $this->product), [
        ...$this->checkoutData, 'unit' => 'lusin', 'quantity' => 2, 'expected_unit' => 'lusin', 'expected_price' => 120000,
    ])->assertRedirect();
    expect(Payment::query()->sole()->amount)->toBe(240000)
        ->and(ProductOrder::query()->sole()->pieces)->toBe(24);
});

test('legacy sale units are not silently reinterpreted as pcs', function (): void {
    $this->product->update(['unit' => 'set']);
    $this->actingAs($this->buyer)->get(route('product-orders.checkout', $this->product))->assertOk()->assertSee('Checkout belum tersedia');
    $this->postJson(route('product-orders.store', $this->product), $this->checkoutData)->assertUnprocessable();
    $this->assertDatabaseCount('payments', 0);
});

test('only approved customers may create product purchases', function (string $role, string $status): void {
    $actor = User::factory()->create(['role' => $role, 'status' => $status]);
    $this->actingAs($actor)->postJson(route('product-orders.store', $this->product), $this->checkoutData)->assertForbidden();
    $this->assertDatabaseCount('product_orders', 0);
})->with([['user', 'pending'], ['user', 'rejected'], ['admin', 'approved'], ['super_admin', 'approved']]);

test('approved business customers can buy goods without creating a subscription', function (): void {
    $company = User::factory()->business()->create(['status' => 'approved']);
    $this->actingAs($company)->post(route('product-orders.store', $this->product), $this->checkoutData)->assertRedirect();
    expect(ProductOrder::query()->sole()->company_name)->toBe($company->company_name);
    $this->assertDatabaseCount('subscriptions', 0);
});

test('invalid checkout data cannot reserve stock or create invoices', function (array $override, string $field): void {
    $this->actingAs($this->buyer)->postJson(route('product-orders.store', $this->product), [...$this->checkoutData, ...$override])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('payments', 0);
    expect($this->product->refresh()->reserved_stock)->toBe(0);
})->with([
    [['quantity' => 0], 'quantity'], [['quantity' => -1], 'quantity'], [['quantity' => 1.5], 'quantity'],
    [['quantity' => 10001], 'quantity'], [['unit' => 'kg'], 'unit'], [['quantity' => 101], 'quantity'],
    [['unit' => 'lusin', 'quantity' => 9], 'quantity'], [['request_key' => 'not-a-uuid'], 'request_key'],
    [['expected_price' => 1], 'price'], [['recipient_phone' => 'invalid'], 'recipient_phone'],
    [['recipient_address' => ''], 'recipient_address'],
]);

test('changed prices cannot be accepted by a stale checkout form', function (): void {
    $this->product->update(['price' => 20000]);
    $this->actingAs($this->buyer)->postJson(route('product-orders.store', $this->product), $this->checkoutData)
        ->assertUnprocessable()->assertJsonValidationErrors('price');
    $this->assertDatabaseCount('payments', 0);
});

test('unavailable products or gateways never create reservations', function (string $reason): void {
    match ($reason) {
        'inactive' => $this->product->update(['is_active' => false]),
        'stock' => $this->product->update(['stock' => 0]),
        'price' => $this->product->update(['price' => null]),
        'zero' => $this->product->update(['price' => 0]),
        default => config(['midtrans.server_key' => '']),
    };
    $this->actingAs($this->buyer)->postJson(route('product-orders.store', $this->product), $this->checkoutData)->assertUnprocessable();
    $this->assertDatabaseCount('payments', 0);
    expect($this->product->refresh()->reserved_stock)->toBe(0);
})->with(['inactive', 'stock', 'price', 'zero', 'gateway']);

test('midtrans total limits are enforced before stock is held', function (int $price): void {
    $this->product->update(['price' => $price]);
    $this->actingAs($this->buyer)->postJson(route('product-orders.store', $this->product), [
        ...$this->checkoutData, 'expected_price' => $price, 'unit' => 'lusin', 'quantity' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->assertDatabaseCount('payments', 0);
})->with([1, 1000000000]);

test('repeated checkout keys never duplicate invoices or stock reservations', function (): void {
    $this->actingAs($this->buyer)->post(route('product-orders.store', $this->product), $this->checkoutData)->assertRedirect();
    $this->post(route('product-orders.store', $this->product), $this->checkoutData)->assertRedirect();
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseCount('product_orders', 1);
    expect($this->product->refresh()->reserved_stock)->toBe(2);
});

test('checkout keys cannot be reused by another buyer product or subscription checkout', function (): void {
    $this->actingAs($this->buyer)->post(route('product-orders.store', $this->product), $this->checkoutData);
    $other = Product::factory()->create();
    $this->postJson(route('product-orders.store', $other), $this->checkoutData)->assertUnprocessable()->assertJsonValidationErrors('request_key');
    $this->postJson(route('payments.store'), ['plan' => 'basic', 'provider' => 'midtrans', 'request_key' => $this->checkoutData['request_key']])
        ->assertUnprocessable()->assertJsonValidationErrors('request_key');
    $actor = User::factory()->create(['status' => 'approved']);
    $this->actingAs($actor)->postJson(route('product-orders.store', $this->product), $this->checkoutData)->assertUnprocessable();
    $this->get(route('payments.show', Payment::query()->sole()))->assertForbidden();
    $this->assertDatabaseCount('payments', 1);
});

test('snap payload item quantity price and expiry match the recorded product order', function (): void {
    $this->actingAs($this->buyer)->post(route('product-orders.store', $this->product), [...$this->checkoutData, 'unit' => 'lusin', 'quantity' => 2]);
    $payment = Payment::query()->sole();
    Http::fake(['https://app.sandbox.midtrans.com/*' => Http::response(['token' => 'product-snap-token'], 201)]);
    $this->postJson(route('payments.midtrans.token', $payment))->assertOk()->assertJson(['token' => 'product-snap-token']);
    Http::assertSent(fn ($request): bool => $request['transaction_details']['gross_amount'] === 360000
        && $request['item_details'][0]['quantity'] === 2 && $request['item_details'][0]['price'] === 180000
        && $request['expiry']['duration'] === 30 && $request['expiry']['unit'] === 'minutes');
    expect($payment->refresh()->status)->toBe('unpaid')->and($this->product->refresh()->reserved_stock)->toBe(24);
    $this->assertDatabaseCount('subscriptions', 0);
});

test('failed order persistence rolls back its invoice and leaves stock unchanged', function (): void {
    ProductOrder::creating(function (): never {
        throw new RuntimeException('Simulated order failure');
    });
    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs($this->buyer)->post(route('product-orders.store', $this->product), $this->checkoutData))
        ->toThrow(RuntimeException::class, 'Simulated order failure');
    $this->assertDatabaseCount('payments', 0);
    expect($this->product->refresh()->reserved_stock)->toBe(0);
    Event::assertNotDispatched(PaymentUpdated::class);
});

test('order snapshots retain original names amounts and recipients after catalog changes', function (): void {
    $this->actingAs($this->buyer)->post(route('product-orders.store', $this->product), $this->checkoutData);
    $this->product->update(['name' => 'New name', 'price' => 70000]);
    $this->buyer->update(['name' => 'New buyer name']);
    $order = ProductOrder::query()->sole();
    expect($order->product_name)->toBe('Pot Daur Ulang')->and($order->unit_price)->toBe(15000)
        ->and($order->recipient_name)->toBe('Penerima Uji')->and($order->buyer_name)->not->toBe('New buyer name');
    expect(fn () => $order->update(['total' => 1]))->toThrow(LogicException::class);
    expect(fn () => $order->delete())->toThrow(LogicException::class);
});

test('sales reporting excludes subscriptions and shows only matching private orders', function (): void {
    $this->actingAs($this->buyer)->post(route('product-orders.store', $this->product), $this->checkoutData);
    $payment = Payment::query()->sole();
    $payment->update(['status' => 'approved', 'approved_at' => now()]);
    Payment::factory()->create(['status' => 'approved', 'amount' => 999999999]);
    $this->get(route('admin.product-orders.index'))->assertForbidden();
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->actingAs($admin)->get(route('admin.product-orders.index', ['status' => 'approved', 'search' => 'Pot Daur']))
        ->assertOk()->assertSee('Pot Daur Ulang')->assertSee('Rp 30.000')->assertDontSee('999.999.999')
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('admin.payments.index'))->assertOk()->assertSee('Rincian pembelian produk');
});
