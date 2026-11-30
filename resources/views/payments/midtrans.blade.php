<div class="mt-6 rounded-xl border border-green-100 bg-green-50 p-5">
    <h2 class="font-bold text-[#005322]">Pembayaran melalui Midtrans</h2>
    <p class="mt-2 text-sm leading-6 text-gray-600">
        {{ $payment->midtrans_environment === 'sandbox' ? 'Mode Sandbox untuk pembelajaran. Gunakan simulator Midtrans; jangan transfer uang sungguhan.' : 'Mode Production. Pembayaran menggunakan uang sungguhan.' }}
        Data kartu diisi pada halaman Midtrans, bukan disimpan di SiklusKita.
    </p>
    <p class="mt-2 text-xs text-gray-500">Status gateway: {{ $payment->gateway_status ?? 'Belum memulai pembayaran' }}. Konfirmasi mengikuti webhook/API server Midtrans.</p>
    @can('payWithMidtrans', $payment)
        <form action="{{ route('payments.midtrans.token', $payment) }}" method="POST" data-midtrans-form
            data-sync-url="{{ route('payments.midtrans.sync', $payment) }}"
            data-client-key="{{ config('midtrans.client_key') }}"
            data-snap-url="{{ app(\App\Actions\MidtransGateway::class)->snapBaseUrl() }}/snap/snap.js"
            @if (request()->boolean('pay')) data-auto-pay @endif class="mt-5">
            @csrf
            <p data-midtrans-feedback role="status" class="mb-3 text-sm text-green-900"></p>
            <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Bayar dengan Midtrans</button>
        </form>
    @endcan
    <form action="{{ route('payments.midtrans.sync', $payment) }}" method="POST" data-async-form class="mt-4">
        @csrf
        <p data-form-feedback role="status" class="mb-3 text-sm"></p>
        <button class="rounded-lg border border-green-300 bg-white px-4 py-2 text-sm font-semibold text-green-800 disabled:opacity-50">Periksa status pembayaran</button>
    </form>
    @if (in_array($payment->status, ['expired', 'failed', 'cancelled'], true) && $payment->plan)
        <a href="{{ route('subscriptions.checkout', $payment->plan) }}" class="mt-4 inline-block text-sm font-semibold text-green-800 underline">Buat pembayaran baru</a>
    @endif
</div>
