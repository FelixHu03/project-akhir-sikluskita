@extends('layouts.admin')
@section('title', 'Payments | SIKLUSKITA')
@section('page-title', 'Payments')
@section('main')
    <section data-payment-manager data-private-channel data-channel="admin.payments" data-event=".payments.updated">
        <h1 class="text-2xl font-bold text-[#005322]">Pembayaran &amp; approval</h1>
        <p class="mt-2 text-sm text-gray-500">Cocokkan bukti dengan mutasi rekening/merchant sebelum menyetujui. Upload bukti bukan konfirmasi dana masuk.</p>
        @include('components.realtime-feedback')
        <div class="my-6 rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="mb-4 text-lg font-bold text-[#005322]">Buat tagihan khusus / bisnis</h2>
            <form action="{{ route('admin.payments.store') }}" method="POST" data-async-form data-reset-on-success class="space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="invoice-email" class="mb-2 block text-sm font-semibold">Email user yang disetujui</label><input type="email" id="invoice-email" name="email" value="{{ old('email') }}" required maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                    <div><label for="invoice-amount" class="mb-2 block text-sm font-semibold">Nominal rupiah (tanpa titik)</label><input type="number" id="invoice-amount" name="amount" value="{{ old('amount') }}" required min="1000" max="1000000000" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                </div>
                <div><label for="invoice-service" class="mb-2 block text-sm font-semibold">Layanan &amp; periode</label><input id="invoice-service" name="service_name" value="{{ old('service_name') }}" placeholder="Contoh: Kontrak PT Lestari — Januari 2027 / 1 tahun" required maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                <div><label for="invoice-notes" class="mb-2 block text-sm font-semibold">Rincian kesepakatan (wajib untuk perusahaan)</label><textarea id="invoice-notes" name="notes" rows="3" maxlength="2000" class="w-full rounded-lg border border-gray-200 px-4 py-3">{{ old('notes') }}</textarea></div>
                <p class="text-xs leading-6 text-gray-500">Untuk perusahaan, rincian/referensi kesepakatan wajib diisi. Nama admin, ID akun, role, perusahaan tujuan, dan waktu penerbitan otomatis direkam dari server.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="invoice-provider" class="mb-2 block text-sm font-semibold">Penyedia pembayaran</label><select id="invoice-provider" name="provider" class="w-full rounded-lg border border-gray-200 p-3"><option value="manual">Transfer / QRIS manual</option value="midtrans">Midtrans</option></select></div>
                    <div><label for="invoice-duration" class="mb-2 block text-sm font-semibold">Masa layanan (bulan)</label><input type="number" id="invoice-duration" name="duration_months" value="{{ old('duration_months', 1) }}" min="1" max="12" required class="w-full rounded-lg border border-gray-200 p-3"></div>
                </div>
                <p data-form-feedback role="status" class="text-sm"></p>
                <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Kirim tagihan ke user</button>
            </form>
        </div>
        <form method="GET" action="{{ route('admin.payments.index') }}" class="mb-5 flex flex-wrap gap-3">
            <label for="payment-filter" class="sr-only">Filter status pembayaran</label>
            <select id="payment-filter" name="status" class="rounded-lg border border-gray-200 bg-white px-4 py-3">
                <option value="">Semua status</option>
                @foreach (['unpaid' => 'Belum dibayar', 'pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'refunded' => 'Dana dikembalikan', 'disputed' => 'Perlu ditinjau'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white">Filter</button>
        </form>
        <div id="admin-payments-content" data-manager-fragment>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500"><tr><th class="px-5 py-4">Tagihan / User</th><th class="px-5 py-4">Nominal</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Tindakan</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="px-5 py-4"><p class="text-xs text-gray-500">{{ $payment->reference }}</p><p class="mt-1 font-semibold">{{ $payment->service_name }}</p><p class="mt-1 text-xs text-gray-500">{{ $payment->user->name }} · {{ $payment->user->email }}</p>@if ($payment->user->company_name)<p class="mt-1 text-xs text-green-800">{{ $payment->user->company_name }}</p>@endif</td>
                                <td class="whitespace-nowrap px-5 py-4">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">@include('payments.badge')<p class="mt-2 text-xs text-gray-500">{{ $payment->provider === 'midtrans' ? 'Midtrans · '.$payment->midtrans_environment : 'Manual' }}</p></td>
                                <td class="px-5 py-4"><button type="button" onclick="document.getElementById('review-payment-{{ $payment->id }}').showModal()" class="rounded-lg bg-green-50 px-3 py-2 font-semibold text-green-800">Periksa</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">Tidak ada pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $payments->links() }}</div>
            </div>
            @foreach ($payments as $payment)
                <dialog id="review-payment-{{ $payment->id }}" aria-label="Periksa pembayaran"
                    class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50">
                    <div class="mb-4 flex items-center justify-between gap-4"><h2 class="text-lg font-bold text-[#005322]">{{ $payment->service_name }}</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup dialog" class="text-2xl">&times;</button></div>
                    <p class="text-sm">{{ $payment->user->email }} · Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                    @include('payments.issuer')
                    @include('payments.product-order')
                    @if ($payment->notes)<p class="mt-3 whitespace-pre-line text-sm text-gray-500">{{ $payment->notes }}</p>@endif
                    @if ($payment->provider === 'midtrans')
                        <p class="mt-5 rounded-lg bg-green-50 p-4 text-sm text-green-800">Pembayaran Midtrans dikonfirmasi otomatis lewat webhook/API, bukan approval manual. Status: {{ $payment->gateway_status ?? 'Belum dimulai' }}.</p>
                        <form action="{{ route('payments.midtrans.sync', $payment) }}" method="POST" data-async-form class="mt-4">
                            @csrf
                            <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                            <button class="rounded-lg border border-green-200 px-4 py-2 text-sm font-semibold text-green-800">Sinkronkan status Midtrans</button>
                        </form>
                    @else
                        @include('payments.instructions')
                        @include('payments.submissions')
                    @endif
                    @if ($payment->status === 'pending')
                        @can('review', $payment)
                            @php($latestProof = $payment->submissions->first())
                            <p class="mt-5 rounded-lg bg-yellow-50 p-4 text-sm text-yellow-800">Pastikan dana benar-benar masuk dengan nominal dan tujuan yang sesuai. Keputusan ini dicatat untuk audit.</p>
                            <form action="{{ route('admin.payments.approve', $payment) }}" method="POST" data-async-form data-confirm="Sudah memeriksa bukti dan memastikan dana masuk?" class="mt-5">
                                @csrf @method('PATCH')
                                <input type="hidden" name="submission_id" value="{{ $latestProof?->id }}">
                                <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                                <button class="w-full rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Approve pembayaran</button>
                            </form>
                            <form action="{{ route('admin.payments.reject', $payment) }}" method="POST" data-async-form data-confirm="Tolak bukti pembayaran ini?" class="mt-5 space-y-3 border-t pt-5">
                                @csrf @method('PATCH')
                                <input type="hidden" name="submission_id" value="{{ $latestProof?->id }}">
                                <label for="reject-{{ $payment->id }}" class="block text-sm font-semibold">Alasan penolakan</label>
                                <textarea id="reject-{{ $payment->id }}" name="rejection_reason" required maxlength="2000" rows="3" class="w-full rounded-lg border border-gray-200 p-3"></textarea>
                                <p data-form-feedback role="status" class="text-sm"></p>
                                <button class="w-full rounded-lg bg-red-50 px-5 py-3 text-sm font-semibold text-red-700 disabled:opacity-50">Tolak bukti</button>
                            </form>
                        @endcan
                    @endif
                    <p class="mt-5 text-xs text-gray-500">Riwayat tagihan dan bukti tidak dihapus agar keputusan tetap dapat ditelusuri.</p>
                </dialog>
            @endforeach
        </div>
    </section>
@endsection
