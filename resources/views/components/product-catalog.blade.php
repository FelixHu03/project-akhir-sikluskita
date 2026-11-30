<div id="site-products" data-public-content data-resource="products" data-url="{{ request()->fullUrl() }}">
    <template data-product-categories>@include('components.product-categories')</template>
    <p id="productCount" aria-live="polite" class="mb-7 text-xs text-[#626c60]">Menampilkan {{ $products->count() }} dari {{ $products->total() }} produk</p>
    <div id="productGrid" class="sk-product-grid">
        @foreach ($products as $product)
            <article data-product-card data-product-id="{{ $product->id }}" class="sk-product-card">
                <div class="sk-product-image">
                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
                    @if ($product->featured_position)<span class="sk-featured-label">Produk unggulan {{ $product->featured_position }}</span>@endif
                </div>
                <p class="sk-product-category">{{ $product->category }}</p>
                <h3>{{ $product->name }}</h3>
                <p class="sk-product-description">{{ $product->description }}</p>
                <div class="sk-product-meta">
                    @if ($product->price !== null)
                        <p class="sk-product-price">Rp{{ number_format($product->price, 0, ',', '.') }} <small>/ {{ $product->unit }}</small></p>
                    @else
                        <p class="sk-product-price">Harga menyusul</p>
                    @endif
                    <p class="sk-stock {{ $product->availableStock() > 0 ? '' : 'sk-stock--empty' }}">{{ $product->availableStock() > 0 ? 'Stok tersedia: '.$product->availableStock().' pcs' : 'Stok habis' }}</p>
                </div>
                @if ($product->purchasePrices() !== [] && $product->availableStock() >= ($product->unit === 'lusin' ? 12 : 1))
                    <a href="{{ route('product-orders.checkout', $product) }}" class="sk-button sk-button--outline sk-product-buy">Beli produk · Midtrans <span aria-hidden="true">↗</span></a>
                @else
                    <p class="min-h-12 py-3 text-xs leading-5 text-[#626c60]">{{ $product->purchasePrices() === [] ? 'Pembelian belum tersedia; hubungi admin.' : 'Stok belum cukup untuk satuan penjualan.' }}</p>
                @endif
                @if ($product->detail)
                    <details class="sk-product-details" data-product-detail="{{ $product->id }}">
                        <summary>Detail Produk</summary>
                        <p>{{ $product->detail }}</p>
                    </details>
                @endif
            </article>
        @endforeach
    </div>
    @if ($products->isEmpty())
        <div id="productEmpty" class="sk-product-empty">
            <h3>{{ $filters['search'] !== '' || $filters['category'] !== '' ? 'Produk Tidak Ditemukan' : 'Belum Ada Produk' }}</h3>
            <p class="mt-3 text-sm leading-7 text-[#626c60]">Coba kata kunci yang lebih singkat, pilih kategori lain, atau lihat seluruh koleksi.</p>
            <a href="{{ route('products.index') }}#product-catalog" class="sk-text-link mt-5">Tampilkan semua produk <span aria-hidden="true">↗</span></a>
        </div>
    @endif
    <div data-product-pagination class="mt-10">{{ $products->links() }}</div>
</div>
