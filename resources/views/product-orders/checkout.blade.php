@extends('layouts.app')
@section('title', 'Checkout Produk | SIKLUSKITA')
@section('main')
    <section class="bg-[#f3f7f4] px-4 py-10 md:px-8">
        <div class="mx-auto max-w-3xl">
            <a href="{{ route('products.index') }}" class="text-sm font-semibold text-green-800">&larr; Kembali ke katalog</a>
            <h1 class="mt-5 text-3xl font-bold text-[#005322]">Checkout {{ $product->name }}</h1>
            <div class="my-6 flex gap-5 rounded-2xl border border-green-100 bg-white p-5">
                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="h-28 w-28 rounded-xl object-cover">
                <div>
                    <p class="text-sm text-gray-600">Stok tersedia: <strong>{{ $product->availableStock() }} pcs</strong></p>
                    @foreach ($prices as $unit => $price)<p class="mt-2 font-semibold text-green-900">Rp {{ number_format($price, 0, ',', '.') }} / {{ $unit }}</p>@endforeach
                    <p class="mt-2 text-xs text-gray-500">1 lusin = 12 pcs. Total dan stok diperiksa ulang oleh server.</p>
                </div>
            </div>
            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl bg-red-50 p-4 text-sm text-red-700">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    <a href="{{ route('product-orders.checkout', $product) }}" class="mt-2 inline-block font-semibold underline">Muat ulang harga dan stok terbaru</a>
                </div>
            @endif
            @if (auth()->user()->cannot('create', \App\Models\ProductOrder::class))
                <p class="rounded-xl bg-amber-50 p-5 text-sm text-amber-900">Pembelian hanya untuk akun pelanggan yang sudah disetujui.</p>
            @elseif (!$midtransAvailable || $prices === [] || $product->availableStock() < ($product->unit === 'lusin' ? 12 : 1))
                <p class="rounded-xl bg-amber-50 p-5 text-sm text-amber-900">Checkout belum tersedia. Pastikan harga, stok, dan Midtrans sudah siap, atau hubungi admin.</p>
            @else
                <form action="{{ route('product-orders.store', $product) }}" method="POST" data-product-checkout data-stock="{{ $product->availableStock() }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6">
                    @csrf
                    <input type="hidden" name="request_key" value="{{ old('request_key', $requestKey) }}">
                    <input type="hidden" name="expected_price" value="{{ $product->price }}">
                    <input type="hidden" name="expected_unit" value="{{ $product->unit }}">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="order-unit" class="mb-2 block text-sm font-semibold">Satuan pembelian</label>
                            <select id="order-unit" name="unit" required class="w-full rounded-lg border border-gray-200 px-4 py-3">
                                @foreach ($prices as $unit => $price)
                                    <option value="{{ $unit }}" data-price="{{ $price }}" @selected(old('unit') === $unit)>{{ $unit === 'lusin' ? 'Lusin (12 pcs)' : 'Pcs (eceran)' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="order-quantity" class="mb-2 block text-sm font-semibold">Jumlah satuan</label>
                            <input id="order-quantity" type="number" name="quantity" required min="1" max="10000" step="1" value="{{ old('quantity', 1) }}" class="w-full rounded-lg border border-gray-200 px-4 py-3">
                        </div>
                    </div>
                    <p data-order-total aria-live="polite" class="rounded-xl bg-green-50 p-4 font-bold text-green-900">Pilih jumlah; total akhir tercantum pada tagihan sebelum pembayaran Midtrans.</p>
                    <div><label for="recipient-name" class="mb-2 block text-sm font-semibold">Nama penerima</label><input id="recipient-name" name="recipient_name" required maxlength="255" value="{{ old('recipient_name', auth()->user()->name) }}" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                    <div><label for="recipient-phone" class="mb-2 block text-sm font-semibold">Nomor telepon penerima</label><input id="recipient-phone" name="recipient_phone" type="tel" required maxlength="30" value="{{ old('recipient_phone', auth()->user()->phone) }}" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                    <div><label for="recipient-address" class="mb-2 block text-sm font-semibold">Alamat penerima / koordinasi penyerahan</label><textarea id="recipient-address" name="recipient_address" required rows="3" maxlength="500" class="w-full rounded-lg border border-gray-200 px-4 py-3">{{ old('recipient_address', auth()->user()->address) }}</textarea></div>
                    <p class="text-xs leading-6 text-gray-500">Total ini hanya harga barang, belum termasuk biaya pengiriman. Penyerahan dikoordinasikan dengan SiklusKita. Stok ditahan selama proses pembayaran; batas checkout 30 menit. Menutup popup Midtrans tidak membatalkan pesanan.</p>
                    <button type="submit" class="rounded-lg bg-[#005322] px-6 py-3 text-sm font-semibold text-white">Buat pesanan &amp; bayar melalui Midtrans</button>
                </form>
            @endif
        </div>
    </section>
@endsection
