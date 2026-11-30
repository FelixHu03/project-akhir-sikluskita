@extends('layouts.app')
@section('title', 'Produk Daur Ulang | SIKLUSKITA')
@section('description', 'Jelajahi produk hasil daur ulang SiklusKita. Lihat harga dan stok, pilih pembelian pcs atau lusin, lalu bayar melalui Midtrans.')
@section('main')
    <x-announcements page="product" />
    <section class="sk-wrap sk-product-hero">
        <div>
            <p class="sk-eyebrow">Koleksi SiklusKita / Daur ulang</p>
            <h1 class="sk-title">Cerita lama.<br>Fungsi <em>yang baru.</em></h1>
            <p class="sk-copy">Barang yang berguna, dari bahan yang punya perjalanan. Temukan hasil olahan material bekas untuk kembali menjadi bagian dari keseharianmu.</p>
            <a href="#product-catalog" class="sk-text-link">Temukan pilihanmu <span aria-hidden="true">↓</span></a>
        </div>
        <figure class="sk-product-still">
            <img src="{{ asset('assets/image/layanan-kami2.webp') }}" alt="Contoh pot dan wadah dari material daur ulang" width="888" height="667" fetchpriority="high">
            <figcaption>Masih ada guna, masih ada cerita.</figcaption>
        </figure>
    </section>
    <section id="product-catalog" class="sk-wrap sk-catalog-section">
        <div class="sk-section-head mb-0">
            <div><p class="sk-eyebrow">Pilih yang bisa dipakai lagi</p><h2 class="sk-heading">Koleksi <em>kami.</em></h2></div>
            <p class="text-xs leading-6 text-[#626c60]">Pilihan pcs &amp; lusin sesuai produk.<br>Pembayaran tercatat melalui Midtrans.</p>
        </div>
        <form id="productFilterForm" method="GET" action="{{ route('products.index') }}#product-catalog" class="sk-filter">
            <div>
                <label for="productSearch">Cari produk</label>
                <input type="search" id="productSearch" name="search" value="{{ $filters['search'] }}" maxlength="255" placeholder="Nama, bahan, atau kegunaan...">
            </div>
            <div>
                <label for="productCategory">Kategori produk</label>
                <select id="productCategory" name="category">@include('components.product-categories')</select>
            </div>
            <button class="sk-button">Cari produk <span aria-hidden="true">↗</span></button>
            <a id="resetProductFilter" href="{{ route('products.index') }}#product-catalog" class="sk-button sk-button--outline">Reset filter</a>
        </form>
        <p id="productSearchStatus" role="status" class="mb-3 text-xs text-[#626c60]"></p>
        @include('components.product-catalog')
    </section>
    <section id="product-benefits" class="sk-wrap sk-shop-notes">
        <div><h3>01 / Stok yang jelas</h3><p>Stok dihitung dalam pcs. Jika membeli lusin, 1 lusin setara dengan 12 pcs. Pilihan satuan mengikuti ketentuan masing-masing produk.</p></div>
        <div><h3>02 / Pembayaran tercatat</h3><p>Harga dan jumlah pesanan diperiksa kembali saat checkout. Pembayaran hanya melalui Midtrans dan dinyatakan lunas setelah diverifikasi server.</p></div>
        <div><h3>03 / Penyerahan dikoordinasikan</h3><p>Total checkout adalah harga barang, belum termasuk ongkos kirim. Alamat penerima digunakan untuk koordinasi penyerahan bersama SiklusKita.</p></div>
    </section>
@endsection
