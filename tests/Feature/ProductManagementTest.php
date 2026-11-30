<?php

use App\Events\SiteContentUpdated;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('public');
    Event::fake([SiteContentUpdated::class]);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->productData = [
        'name' => 'Celengan Daur Ulang', 'category' => 'Kerajinan',
        'price' => 25000, 'unit' => 'pcs', 'description' => 'Celengan dari plastik daur ulang.',
        'detail' => 'Dapat digunakan kembali untuk menyimpan uang.',
        'sort_order' => 5, 'featured_position' => null, 'is_active' => true,
        'stock' => 100, 'stock_version' => 0,
    ];
});

test('approved administrators can access the product manager and three priority slots', function (): void {
    $this->actingAs($this->admin)->get(route('admin.products.index'))->assertOk()
        ->assertSee('Tambah produk')->assertSee('Unggulan 1')->assertSee('Unggulan 2')->assertSee('Unggulan 3');
});

test('guests must sign in before managing products', function (): void {
    $this->get(route('admin.products.index'))->assertRedirect(route('login'));
});

test('customers and unapproved administrators cannot modify products', function (string $role, string $status): void {
    $actor = User::factory()->create(['role' => $role, 'status' => $status]);
    $product = Product::factory()->create();
    $this->actingAs($actor)->get(route('admin.products.index'))->assertForbidden();
    $this->postJson(route('admin.products.store'), $this->productData)->assertForbidden();
    $this->putJson(route('admin.products.update', $product), $this->productData)->assertForbidden();
})->with([
    'customer' => ['user', 'approved'],
    'pending admin' => ['admin', 'pending'],
    'rejected super admin' => ['super_admin', 'rejected'],
]);

test('uploaded product photos are converted to real webp and published', function (string $extension): void {
    $this->actingAs($this->admin)->post(route('admin.products.store'), [
        ...$this->productData, 'image' => UploadedFile::fake()->image('photo.'.$extension, 1800, 900),
    ], ['Accept' => 'application/json'])->assertOk()->assertJsonStructure(['message']);
    $product = Product::query()->sole();
    Storage::disk('public')->assertExists($product->image);
    $image = getimagesizefromstring(Storage::disk('public')->get($product->image));
    expect($product->image)->toStartWith('products/')->toEndWith('.webp')
        ->and($image['mime'])->toBe('image/webp')->and($image[0])->toBe(1600)->and($image[1])->toBe(800)
        ->and($product->price)->toBe(25000);
    Event::assertDispatched(SiteContentUpdated::class, fn (SiteContentUpdated $event): bool => $event->resource === 'products');
    $this->get(route('products.index'))->assertOk()->assertSee('Celengan Daur Ulang')->assertSee('Rp25.000');
})->with(['png', 'jpg', 'jpeg', 'webp']);

test('existing products can be edited without uploading another photo', function (): void {
    $product = Product::factory()->create();
    $this->actingAs($this->admin)->putJson(route('admin.products.update', $product), [
        ...$this->productData, 'price' => null, 'featured_position' => 2,
    ])->assertOk();
    expect($product->refresh()->image)->toBe('products/example.webp')
        ->and($product->name)->toBe('Celengan Daur Ulang')->and($product->price)->toBeNull()
        ->and($product->featured_position)->toBe(2);
});

test('assigning an occupied featured slot moves the previous product to the regular catalog', function (): void {
    $old = Product::factory()->create(['featured_position' => 1]);
    Product::factory()->create(['featured_position' => 2]);
    Product::factory()->create(['featured_position' => 3]);
    $new = Product::factory()->create();
    $this->actingAs($this->admin)->putJson(route('admin.products.update', $new), [
        ...$this->productData, 'featured_position' => 1,
    ])->assertOk();
    expect($old->refresh()->featured_position)->toBeNull()
        ->and($new->refresh()->featured_position)->toBe(1)
        ->and(Product::query()->whereNotNull('featured_position')->count())->toBe(3);
    $this->assertModelExists($old);
});

test('deactivating a product also frees its featured slot', function (): void {
    $product = Product::factory()->create(['featured_position' => 1]);
    $this->actingAs($this->admin)->putJson(route('admin.products.update', $product), [
        ...$this->productData, 'is_active' => false, 'featured_position' => 1,
    ])->assertOk();
    expect($product->refresh()->is_active)->toBeFalse()->and($product->featured_position)->toBeNull();
    $this->get(route('products.index'))->assertDontSee('Celengan Daur Ulang');
});

test('invalid product fields cannot alter the catalog', function (array $override, string $field): void {
    $this->actingAs($this->admin)->post(route('admin.products.store'), [
        ...$this->productData, 'image' => UploadedFile::fake()->image('photo.png'), ...$override,
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('products', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
    Event::assertNotDispatched(SiteContentUpdated::class);
})->with([
    'fourth slot' => [['featured_position' => 4], 'featured_position'],
    'negative slot' => [['featured_position' => -1], 'featured_position'],
    'negative price' => [['price' => -1], 'price'],
    'fractional price' => [['price' => 1.5], 'price'],
    'missing name' => [['name' => ''], 'name'],
    'long description' => [['description' => str_repeat('a', 501)], 'description'],
    'invalid order' => [['sort_order' => -1], 'sort_order'],
]);

test('invalid or oversized product images are rejected', function (string $type): void {
    $image = match ($type) {
        'svg' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml'),
        'oversized' => UploadedFile::fake()->image('big.png')->size(5121),
        'dimensions' => UploadedFile::fake()->image('wide.png', 4097, 1),
        default => null,
    };
    $this->actingAs($this->admin)->post(route('admin.products.store'), [
        ...$this->productData, 'image' => $image,
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');
    $this->assertDatabaseCount('products', 0);
})->with(['svg', 'oversized', 'dimensions', 'missing']);

test('a successful photo replacement removes the previous uploaded file', function (): void {
    Storage::disk('public')->put('products/old.webp', 'old');
    $product = Product::factory()->create(['image' => 'products/old.webp']);
    $this->actingAs($this->admin)->post(route('admin.products.update', $product), [
        ...$this->productData, '_method' => 'PUT', 'image' => UploadedFile::fake()->image('new.jpg'),
    ], ['Accept' => 'application/json'])->assertOk();
    Storage::disk('public')->assertMissing('products/old.webp');
    Storage::disk('public')->assertExists($product->refresh()->image);
});

test('failed updates restore featured slots and clean up only the new upload', function (): void {
    $oldFeatured = Product::factory()->create(['featured_position' => 1]);
    Storage::disk('public')->put('products/original.webp', 'original');
    $product = Product::factory()->create(['image' => 'products/original.webp']);
    Event::fake([SiteContentUpdated::class]);
    Product::updating(function (Product $record) use ($product): void {
        if ($record->id === $product->id) {
            throw new RuntimeException('Simulated product save failure');
        }
    });
    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs($this->admin)->post(route('admin.products.update', $product), [
        ...$this->productData, 'featured_position' => 1, '_method' => 'PUT',
        'image' => UploadedFile::fake()->image('replacement.png'),
    ], ['Accept' => 'application/json']))->toThrow(RuntimeException::class, 'Simulated product save failure');
    expect($oldFeatured->refresh()->featured_position)->toBe(1)
        ->and($product->refresh()->image)->toBe('products/original.webp')
        ->and(Storage::disk('public')->allFiles('products'))->toBe(['products/original.webp']);
    Event::assertNotDispatched(SiteContentUpdated::class);
});

test('only approved super administrators can delete products through direct requests', function (string $role, string $status, int $code): void {
    $actor = User::factory()->create(['role' => $role, 'status' => $status]);
    $product = Product::factory()->create(['image' => 'products/delete.webp']);
    Storage::disk('public')->put($product->image, 'image');
    Event::fake([SiteContentUpdated::class]);
    $this->actingAs($actor)->deleteJson(route('admin.products.destroy', $product))->assertStatus($code);
    if ($code === 200) {
        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($product->image);
        Event::assertDispatched(SiteContentUpdated::class);
    } else {
        $this->assertModelExists($product);
        Storage::disk('public')->assertExists($product->image);
        Event::assertNotDispatched(SiteContentUpdated::class);
    }
})->with([
    ['user', 'approved', 403], ['admin', 'approved', 403],
    ['super_admin', 'pending', 403], ['super_admin', 'approved', 200],
]);

test('regular administrators do not see the product deletion action', function (): void {
    Product::factory()->create();
    $this->actingAs($this->admin)->get(route('admin.products.index'))->assertOk()->assertDontSee('Hapus produk');
});

test('the initial import preserves the three original products and never overwrites existing catalog data', function (): void {
    $this->seed(ProductSeeder::class);
    $this->seed(ProductSeeder::class);
    $this->assertDatabaseCount('products', 3);
    $this->assertDatabaseHas('products', ['name' => 'Paving Block', 'image' => 'assets/image/paving-block.webp']);
    $product = Product::query()->firstOrFail();
    expect($product->imageUrl())->toBe(asset($product->image));
    $product->update(['name' => 'Edited by admin']);
    $this->seed(ProductSeeder::class);
    expect($product->refresh()->name)->toBe('Edited by admin');
    $this->assertDatabaseCount('products', 3);
});

test('ordinary form submissions still work without javascript', function (): void {
    $this->actingAs($this->admin)->post(route('admin.products.store'), [
        ...$this->productData, 'image' => UploadedFile::fake()->image('product.png'),
    ])->assertRedirect(route('admin.products.index'));
});
