<?php

use App\Events\SiteContentUpdated;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Event::fake([SiteContentUpdated::class]);
});

test('the public product page stays live ready when no products exist', function (): void {
    $this->get(route('products.index'))->assertOk()->assertSee('Belum Ada Produk')
        ->assertSee('id="site-products"', false)->assertSee('Cari produk')->assertSee('name="search"', false);
});

test('inactive products and their exclusive categories never appear publicly', function (): void {
    Product::factory()->create(['name' => 'Published Item', 'category' => 'Published Category']);
    Product::factory()->create(['name' => 'Private Draft Item', 'category' => 'Private Draft Category', 'is_active' => false]);
    $this->get(route('products.index'))->assertOk()->assertSee('Published Item')
        ->assertDontSee('Private Draft Item')->assertDontSee('Private Draft Category');
});

test('the three featured slots precede regular products in the exact configured order', function (): void {
    Product::factory()->create(['name' => 'Regular Last', 'sort_order' => 99]);
    Product::factory()->create(['name' => 'Featured Third', 'featured_position' => 3]);
    Product::factory()->create(['name' => 'Featured First', 'featured_position' => 1]);
    Product::factory()->create(['name' => 'Regular First', 'sort_order' => 0]);
    Product::factory()->create(['name' => 'Featured Second', 'featured_position' => 2]);
    $this->get(route('products.index'))->assertOk()
        ->assertSeeInOrder(['Featured First', 'Featured Second', 'Featured Third', 'Regular First', 'Regular Last']);
});

test('catalog search matches name category description and detail', function (string $field): void {
    $product = Product::factory()->create([$field => 'unikmaterialxyz']);
    Product::factory()->create(['name' => 'Unrelated item']);
    $this->get(route('products.index', ['search' => 'unikmaterialxyz']))->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1 && $products->first()->id === $product->id);
})->with(['name', 'category', 'description', 'detail']);

test('search is case insensitive and ignores surrounding whitespace', function (): void {
    Product::factory()->create(['name' => 'Paving Daur Ulang']);
    $this->get(route('products.index', ['search' => '  pAvInG  ']))->assertOk()->assertSee('Paving Daur Ulang');
});

test('search and category filters are combined rather than overriding each other', function (): void {
    $product = Product::factory()->create(['name' => 'Celengan Hijau', 'description' => 'plastik daur ulang', 'category' => 'Kerajinan']);
    Product::factory()->create(['name' => 'Paving Plastik', 'description' => 'plastik daur ulang', 'category' => 'Bangunan']);
    $this->get(route('products.index', ['search' => 'plastik', 'category' => 'Kerajinan']))
        ->assertOk()->assertSee('Celengan Hijau')->assertDontSee('Paving Plastik')
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1 && $products->first()->id === $product->id);
});

test('search finds records beyond the first page of the original catalog', function (): void {
    Product::factory()->count(13)->create();
    $product = Product::factory()->create(['name' => 'Unique Beyond Page Product', 'sort_order' => 999]);
    $this->get(route('products.index', ['search' => 'Unique Beyond Page Product']))->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->total() === 1 && $products->first()->id === $product->id);
});

test('ajax searches return only the replaceable catalog with current categories and count', function (): void {
    Product::factory()->create(['name' => 'Latest Admin Product', 'category' => 'Kategori Baru']);
    $this->get(route('products.index', ['search' => 'Latest']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('id="site-products"', false)->assertSee('Latest Admin Product')->assertSee('Kategori Baru')
        ->assertSee('Menampilkan 1 dari 1 produk')->assertDontSee('<html', false)->assertDontSee('id="productFilterForm"', false);
});

test('products paginate twelve per page while retaining search filters', function (): void {
    Product::factory()->count(15)->create(['category' => 'plastik']);
    $this->get(route('products.index', ['search' => 'plastik', 'category' => 'plastik']))->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->count() === 12 && $products->total() === 15)
        ->assertSee('search=plastik', false)->assertSee('category=plastik', false);
});

test('no search matches show a helpful empty state instead of unrelated products', function (): void {
    Product::factory()->create(['name' => 'Existing Product']);
    $this->get(route('products.index', ['search' => 'unmatchablephrasexyz']))->assertOk()
        ->assertSee('Produk Tidak Ditemukan')->assertDontSee('Existing Product');
});

test('product names categories and detail html are escaped', function (): void {
    Product::factory()->create(['name' => '<script>alert(1)</script>', 'detail' => '<img src=x onerror=alert(1)>']);
    $this->get(route('products.index'))->assertOk()->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x onerror=alert(1)>', false);
});

test('zero and unknown prices are displayed distinctly', function (): void {
    Product::factory()->create(['price' => 0]);
    Product::factory()->create(['price' => null]);
    $this->get(route('products.index'))->assertOk()->assertSee('Rp0')->assertSee('Harga menyusul');
});

test('invalid catalog filters are rejected safely', function (array $filters, string $field): void {
    $this->getJson(route('products.index', $filters))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['search' => ['invalid']], 'search'],
    [['search' => str_repeat('a', 256)], 'search'],
    [['category' => ['invalid']], 'category'],
    [['page' => -1], 'page'],
]);
