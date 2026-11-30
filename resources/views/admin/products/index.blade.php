@extends('layouts.admin')
@section('title', 'Products | SIKLUSKITA')
@section('page-title', 'Products')
@section('main')
    <section data-content-manager data-resource="products">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div><h1 class="text-2xl font-bold text-[#005322]">Produk hasil daur ulang</h1><p class="mt-2 text-sm text-gray-500">Kelola katalog, harga, kategori, dan tiga produk yang ditampilkan paling awal.</p></div>
            <a href="{{ route('products.index') }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-green-200 bg-white px-4 py-3 text-sm font-semibold text-green-800">Lihat halaman /product</a>
        </div>
        @include('components.realtime-feedback')
        <div class="my-6 rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="mb-5 text-lg font-bold text-[#005322]">Tambah produk</h2>
            <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" data-async-form data-reset-on-success class="space-y-4">
                @csrf
                @include('admin.products.fields', ['product' => null])
                <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Simpan produk</button>
            </form>
        </div>
        <div id="admin-products-content" data-manager-fragment>
            <div class="mb-6 grid gap-3 sm:grid-cols-3">
                @foreach ([1, 2, 3] as $position)
                    @php($featured = $featuredProducts->firstWhere('featured_position', $position))
                    <div class="rounded-xl border border-green-100 bg-green-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-green-700">Unggulan {{ $position }}</p>
                        <p class="mt-2 font-semibold text-green-900">{{ $featured?->name ?? 'Slot belum diisi' }}</p>
                    </div>
                @endforeach
            </div>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500"><tr><th class="px-5 py-4">Produk</th><th class="px-5 py-4">Harga / Stok</th><th class="px-5 py-4">Posisi / Urutan</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Tindakan</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-5 py-4"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" class="mb-2 aspect-[4/3] w-24 rounded-lg object-cover"><p class="font-semibold">{{ $product->name }}</p><p class="mt-1 text-xs text-gray-500">{{ $product->category }}</p></td>
                                <td class="whitespace-nowrap px-5 py-4">{{ $product->price === null ? 'Harga menyusul' : 'Rp '.number_format($product->price, 0, ',', '.') }}<p class="mt-1 text-xs text-gray-500">/ {{ $product->unit }}</p><p class="mt-2 text-xs font-semibold text-green-800">Tersedia: {{ $product->availableStock() }} pcs</p><p class="mt-1 text-xs text-gray-500">Fisik: {{ $product->stock }} · Ditahan: {{ $product->reserved_stock }} pcs</p></td>
                                <td class="px-5 py-4">{{ $product->featured_position ? 'Unggulan '.$product->featured_position : 'Katalog biasa' }}<p class="mt-1 text-xs text-gray-500">Urutan {{ $product->sort_order }}</p></td>
                                <td class="px-5 py-4">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-5 py-4"><button type="button" onclick="document.getElementById('product-{{ $product->id }}').showModal()" class="rounded-lg bg-green-50 px-3 py-2 font-semibold text-green-800">Kelola</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">Belum ada produk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $products->links() }}</div>
            </div>
            @foreach ($products as $product)
                <dialog id="product-{{ $product->id }}" aria-label="Edit produk"
                    @if ($errors->any() && (string) old('record_id') === (string) $product->id) data-open-on-load @endif
                    class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50">
                    <div class="mb-5 flex items-center justify-between gap-4"><h2 class="text-lg font-bold text-[#005322]">Edit {{ $product->name }}</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup dialog" class="text-2xl">&times;</button></div>
                    <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data" data-async-form class="space-y-4">
                        @csrf @method('PUT')
                        @include('admin.products.fields', ['product' => $product])
                        <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Simpan perubahan</button>
                    </form>
                    @can('delete', $product)
                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" data-async-form data-confirm="Hapus produk beserta gambar upload-nya?" class="mt-5 border-t pt-5">
                            @csrf @method('DELETE')
                            <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                            <button class="rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-700">Hapus produk</button>
                        </form>
                    @endcan
                </dialog>
            @endforeach
        </div>
    </section>
@endsection
