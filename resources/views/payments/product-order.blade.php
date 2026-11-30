@if ($payment->productOrder)
    @php($order = $payment->productOrder)
    <section class="mt-5 rounded-xl border border-green-100 bg-green-50 p-5 text-sm">
        <h2 class="font-bold text-green-900">Rincian pembelian produk #{{ $order->id }}</h2>
        <p class="mt-3 break-words font-semibold">{{ $order->product_name }}</p>
        <p class="mt-2">{{ $order->quantity }} {{ $order->unit }} ({{ $order->pieces }} pcs) × Rp {{ number_format($order->unit_price, 0, ',', '.') }} / {{ $order->unit }}</p>
        <p class="mt-2 font-semibold">Total barang: Rp {{ number_format($order->total, 0, ',', '.') }}</p>
        <p class="mt-3 break-words">Pembeli: {{ $order->buyer_name }} · {{ $order->buyer_email }} @if($order->company_name) · {{ $order->company_name }} @endif</p>
        <p class="mt-2 break-words">Penerima: {{ $order->recipient_name }} · {{ $order->recipient_phone }}</p>
        <p class="mt-2 whitespace-pre-line break-words">{{ $order->recipient_address }}</p>
        <p class="mt-3 font-semibold {{ $order->inventory_status === 'review' ? 'text-red-700' : 'text-green-800' }}">{{ $order->inventoryLabel() }}</p>
        @if ($order->inventory_status === 'review')
            <p class="mt-2 text-red-700">Dana telah terverifikasi, tetapi stok tidak mencukupi setelah pembayaran terlambat. Hubungi admin untuk penyediaan barang atau penanganan dana. Jangan bayar ulang.</p>
        @endif
        <p class="mt-2 text-xs text-gray-600">Batas checkout: {{ $order->expires_at->format('d M Y H:i:s') }} ({{ config('app.timezone') }}). Menutup popup bukan pembatalan. Refund tidak otomatis berarti barang dikembalikan ke stok fisik.</p>
        @if ($payment->status === 'unpaid' && !$payment->snap_token && $payment->user_id === auth()->id())
            <form action="{{ route('product-orders.cancel', $order) }}" method="POST" class="mt-4">
                @csrf
                <button class="text-sm font-semibold text-red-700 underline">Batalkan sebelum pembayaran dimulai</button>
            </form>
        @endif
        <a href="{{ route('products.index') }}" class="mt-4 inline-block text-sm font-semibold text-green-800 underline">Kembali ke katalog</a>
    </section>
@endif
