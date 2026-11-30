@extends('layouts.admin')
@section('title', 'Penjualan Produk | SIKLUSKITA')
@section('page-title', 'Penjualan Produk')
@section('main')
    <section data-payment-manager data-private-channel data-channel="admin.payments" data-event=".payments.updated">
        <h1 class="text-2xl font-bold text-[#005322]">Penjualan produk &amp; pembukuan</h1>
        <p class="mt-3 text-sm leading-6 text-gray-500">Khusus pembelian barang melalui Midtrans, terpisah dari langganan. Harga, jumlah, satuan, dan identitas pembeli disimpan sesuai waktu checkout.</p>
        @include('components.realtime-feedback')
        <form action="{{ route('admin.product-orders.index') }}" method="GET" class="my-5 flex flex-wrap gap-3">
            <label for="sales-search" class="sr-only">Cari pesanan</label>
            <input id="sales-search" name="search" maxlength="255" value="{{ request('search') }}" placeholder="Produk, pembeli, email, referensi" class="w-full max-w-md rounded-lg border border-gray-200 px-4 py-3">
            <label for="sales-status" class="sr-only">Status pembayaran</label>
            <select id="sales-status" name="status" class="rounded-lg border border-gray-200 px-4 py-3">
                <option value="">Semua status</option>
                @foreach (['unpaid' => 'Belum dibayar', 'pending' => 'Pending', 'approved' => 'Lunas', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'refunded' => 'Refund', 'disputed' => 'Dispute'] as $status => $label)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-green-800 px-5 py-3 text-sm font-semibold text-white">Filter</button>
        </form>
        <div id="product-sales-content" data-manager-fragment>
            <div class="mb-6 grid gap-4 sm:grid-cols-3">
                @foreach (['approved' => 'Total barang lunas', 'pending' => 'Tagihan pending', 'refunded' => 'Nilai tagihan berstatus refund'] as $status => $label)
                    <div class="rounded-xl border border-green-100 bg-green-50 p-5">
                        <p class="text-xs text-gray-500">{{ $label }}</p>
                        <p class="mt-2 text-xl font-bold text-green-900">Rp {{ number_format($totals->get($status)?->total ?? 0, 0, ',', '.') }}</p>
                        <p class="mt-2 text-xs text-gray-500">{{ $totals->get($status)?->count ?? 0 }} transaksi · keseluruhan, tidak mengikuti filter</p>
                    </div>
                @endforeach
            </div>
            <p class="mb-5 text-xs leading-6 text-gray-500">Angka adalah nilai barang bruto, bukan hasil pencairan bersih setelah biaya Midtrans. Nilai tagihan berstatus refund bukan nominal refund parsial. Pengiriman dan retur barang belum diotomatisasi.</p>
            <div class="space-y-4">
                @forelse ($orders as $order)
                    @php($payment = $order->payment)
                    <article class="rounded-xl border border-gray-200 bg-white p-5 text-sm">
                        <div class="flex flex-wrap justify-between gap-3">
                            <div><p class="break-all text-xs text-gray-500">{{ $payment->reference }} · Pesanan #{{ $order->id }}</p><h2 class="mt-2 font-bold text-green-900">{{ $order->product_name }}</h2></div>
                            @include('payments.badge')
                        </div>
                        <p class="mt-3">{{ $order->quantity }} {{ $order->unit }} = {{ $order->pieces }} pcs · Rp {{ number_format($order->unit_price, 0, ',', '.') }} / {{ $order->unit }}</p>
                        <p class="mt-2 font-semibold">Total: Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                        <p class="mt-2 break-words">{{ $order->buyer_name }} · {{ $order->buyer_email }}</p>
                        <p class="mt-2 {{ $order->inventory_status === 'review' ? 'font-semibold text-red-700' : 'text-gray-500' }}">{{ $order->inventoryLabel() }}</p>
                        <p class="mt-2 text-xs text-gray-500">Checkout {{ $order->created_at->format('d M Y H:i:s') }} · Lunas {{ $payment->approved_at?->format('d M Y H:i:s') ?? '—' }}</p>
                        <a href="{{ route('payments.show', $payment) }}" class="mt-4 inline-block font-semibold text-green-800 underline">Detail penerima &amp; pembayaran</a>
                    </article>
                @empty
                    <p class="rounded-xl bg-white p-5 text-sm text-gray-500">Belum ada pesanan yang sesuai.</p>
                @endforelse
            </div>
            <div class="mt-5">{{ $orders->links() }}</div>
        </div>
    </section>
@endsection
