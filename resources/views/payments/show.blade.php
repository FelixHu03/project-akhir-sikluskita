@extends('layouts.app')
@section('title', 'Detail Pembayaran | SIKLUSKITA')
@section('main')
    <section class="bg-[#f3f7f4] px-4 py-10 md:px-8" data-payment-manager data-private-channel
        data-channel="{{ auth()->user()->can('manage', \App\Models\Payment::class) ? 'admin.payments' : 'payments.'.$payment->user_id }}" data-event=".payments.updated">
        <div class="mx-auto max-w-4xl">
            <a href="{{ route('payments.index') }}" class="text-sm font-semibold text-green-800">&larr; Semua tagihan</a>
            @include('components.realtime-feedback')
            <div id="payment-detail-content" data-manager-fragment class="mt-6">
                <div class="rounded-2xl border border-gray-200 bg-white p-6">
                    <div class="flex flex-wrap justify-between gap-4">
                        <div><p class="break-all text-xs text-gray-500">{{ $payment->reference }}</p><h1 class="mt-2 text-2xl font-bold text-[#005322]">{{ $payment->service_name }}</h1></div>
                        <div>@include('payments.badge')</div>
                    </div>
                    <p class="mt-5 text-3xl font-bold text-[#005322]">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                    @include('payments.issuer')
                    @include('payments.product-order')
                    @if ($payment->notes)<p class="mt-4 whitespace-pre-line text-sm text-gray-600">{{ $payment->notes }}</p>@endif
                    @if ($payment->status === 'approved')
                        <p class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-800">Pembayaran telah diverifikasi pada {{ $payment->approved_at?->format('d M Y H:i') }}.</p>
                        @if ($payment->subscription)<a href="{{ route('subscriptions.index') }}" class="mt-3 inline-block text-sm font-semibold text-green-800 underline">Lihat masa langganan</a>@endif
                    @elseif ($payment->status === 'pending' && $payment->provider === 'manual')
                        <p class="mt-5 rounded-xl bg-yellow-50 p-4 text-sm text-yellow-800">Bukti sedang diperiksa. Jangan melakukan pembayaran ulang.</p>
                    @elseif ($payment->provider === 'manual')
                        <p class="mt-5 text-sm leading-6 text-gray-600">Bayar sesuai nominal tagihan melalui salah satu tujuan berikut, lalu unggah bukti. Ini bukan formulir kartu debit/kredit; jangan kirim nomor kartu, PIN, OTP, atau CVV.</p>
                        @include('payments.instructions')
                    @endif
                    @if ($payment->provider === 'midtrans')
                        @include('payments.midtrans')
                    @endif
                    @can('submitProof', $payment)
                        <button type="button" onclick="document.getElementById('submit-payment-proof').showModal()" class="mt-6 rounded-xl bg-[#005322] px-5 py-3 text-sm font-semibold text-white">Kirim bukti pembayaran</button>
                        <dialog id="submit-payment-proof" aria-label="Kirim bukti pembayaran"
                            @if ($errors->any()) data-open-on-load @endif
                            class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-lg overflow-y-auto rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50">
                            <div class="mb-5 flex justify-between"><h2 class="text-lg font-bold text-[#005322]">Kirim bukti pembayaran</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup dialog" class="text-2xl">&times;</button></div>
                            <form action="{{ route('payments.proof.store', $payment) }}" method="POST" enctype="multipart/form-data" data-async-form class="space-y-4">
                                @csrf
                                <div><label for="payment_method" class="mb-2 block text-sm font-semibold">Metode yang digunakan</label>
                                    <select id="payment_method" name="payment_method" required class="w-full rounded-lg border border-gray-200 px-4 py-3">
                                        @foreach ($payment->instructions as $key => $instruction)<option value="{{ $key }}" @selected(old('payment_method') === $key)>{{ $instruction['label'] }}</option>@endforeach
                                    </select>
                                </div>
                                <div><label for="payer_name" class="mb-2 block text-sm font-semibold">Nama pengirim</label><input id="payer_name" name="payer_name" value="{{ old('payer_name', auth()->user()->name) }}" required maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                                <div><label for="transaction_reference" class="mb-2 block text-sm font-semibold">Referensi transaksi (opsional)</label><input id="transaction_reference" name="transaction_reference" value="{{ old('transaction_reference') }}" maxlength="100" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                                <div><label for="proof" class="mb-2 block text-sm font-semibold">Bukti pembayaran</label><input type="file" id="proof" name="proof" accept="image/png,image/jpeg,image/webp" required class="w-full rounded-lg border border-gray-200 p-3"><p class="mt-2 text-xs text-gray-500">PNG/JPG/JPEG/WebP, maksimal 5 MB dan 4096 × 4096 piksel. Jangan sertakan data kartu atau informasi rahasia.</p></div>
                                <p data-form-feedback role="status" class="text-sm"></p>
                                <button class="w-full rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Kirim untuk diverifikasi</button>
                            </form>
                        </dialog>
                    @endcan
                    @include('payments.submissions')
                </div>
            </div>
        </div>
    </section>
@endsection
