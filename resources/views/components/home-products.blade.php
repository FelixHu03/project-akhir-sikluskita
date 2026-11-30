@php
    $homeProducts = \App\Models\Product::query()->where('is_active', true)->catalogOrder()->limit(3)->get();
@endphp
<div id="site-home-products" data-public-content data-resource="products" data-url="{{ url('/') }}">
    <div class="sk-home-products">
        @forelse ($homeProducts as $product)
            <a href="{{ route('products.index', ['search' => $product->name]) }}#product-catalog" class="sk-collection-item">
                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
                <div>
                    <h3>{{ $product->name }} <span class="ml-2 text-sm" aria-hidden="true">↗</span></h3>
                    <p>{{ $product->category }}</p>
                    @if ($product->price !== null)<p>Rp{{ number_format($product->price, 0, ',', '.') }} / {{ $product->unit }}</p>@endif
                </div>
            </a>
        @empty
            <p class="sk-copy py-6">Koleksi sedang disiapkan. Kunjungi katalog untuk melihat produk yang tersedia.</p>
        @endforelse
    </div>
</div>
