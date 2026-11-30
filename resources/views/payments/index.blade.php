@extends('layouts.app')
@section('title', 'Pembayaran & Tagihan | SIKLUSKITA')
@section('main')
    <section class="bg-[#f3f7f4] px-4 py-10 md:px-8" data-payment-manager data-private-channel data-channel="payments.{{ auth()->id() }}" data-event=".payments.updated">
        <div class="mx-auto max-w-5xl">
            <h1 class="text-3xl font-bold text-[#005322]">Pembayaran &amp; tagihan</h1>
            <p class="mt-3 text-sm text-gray-500">Bayar melalui Midtrans atau metode manual yang tersedia. Tidak ada pemotongan saldo otomatis.</p>
            @include('components.realtime-feedback')
            @can('create', \App\Models\Payment::class)
                <div class="my-7 rounded-2xl border border-green-100 bg-white p-6">
                    <h2 class="mb-4 text-lg font-bold text-[#005322]">Pilih paket bulanan</h2>
                    @if (! $hasMethods)
                        <p class="text-sm text-amber-700">Metode pembayaran belum tersedia. Hubungi admin untuk informasi pembayaran.</p>
                    @else
                        <div class="grid gap-3 sm:grid-cols-3">
                            @foreach ($plans as $key => $plan)
                                <a href="{{ route('subscriptions.checkout', $key) }}" class="rounded-xl border border-green-100 bg-green-50 p-4 text-sm hover:border-green-600">
                                    <span class="block font-semibold">{{ $plan['name'] }}</span><span class="mt-2 block text-green-800">Rp {{ number_format($plan['amount'], 0, ',', '.') }} / bulan</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <p class="my-6 rounded-xl bg-white p-5 text-sm text-gray-600">
                    {{ auth()->user()->status !== 'approved' ? 'Tunggu persetujuan akun sebelum melakukan pembayaran.' : 'Untuk bisnis, admin akan membuat tagihan sesuai penawaran bulanan atau tahunan yang disepakati.' }}
                </p>
                @if (auth()->user()->account_type === 'business')
                    <a href="{{ route('company-requests.index') }}" class="mb-5 inline-block text-sm font-semibold text-green-800 underline">Ajukan kebutuhan &amp; lihat penawaran perusahaan</a>
                @endif
            @endcan
            <div id="user-payments-content" data-manager-fragment class="mt-6">
                <div class="space-y-4">
                    @forelse ($payments as $payment)
                        <a href="{{ route('payments.show', $payment) }}" class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-5 transition hover:border-green-600">
                            <div><p class="text-xs text-gray-500">{{ $payment->reference }}</p><h2 class="mt-1 font-semibold">{{ $payment->service_name }}</h2><p class="mt-2 text-sm text-green-800">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p></div>
                            @include('payments.badge')
                        </a>
                    @empty
                        <p class="rounded-xl bg-white p-7 text-center text-gray-500">Belum ada tagihan pembayaran.</p>
                    @endforelse
                </div>
                <div class="mt-5">{{ $payments->links() }}</div>
            </div>
        </div>
    </section>
@endsection
