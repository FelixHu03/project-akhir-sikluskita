@extends('layouts.app')
@section('title', 'Pembayaran Paket '.$plan['name'].' | SIKLUSKITA')
@section('main')
    <section class="bg-[#f3f7f4] px-4 py-12">
        <div class="mx-auto max-w-3xl rounded-3xl border border-green-100 bg-white p-6 shadow-sm sm:p-10">
            <p class="text-xs font-semibold uppercase tracking-widest text-green-700">Subscribe · Pembayaran · Langganan aktif</p>
            <h1 class="mt-4 text-3xl font-bold text-[#005322]">Pembayaran paket {{ $plan['name'] }}</h1>
            <p class="mt-3 text-sm leading-6 text-gray-500">Paket yang Anda pilih sudah disiapkan. Langganan aktif setelah pembayaran terverifikasi. Perpanjangan dilakukan dengan pembayaran baru, bukan autodebit.</p>
            <div class="my-7 rounded-2xl bg-green-50 p-6">
                <div class="flex flex-wrap justify-between gap-4"><h2 class="text-lg font-semibold">Paket {{ $plan['name'] }}</h2><p class="text-2xl font-bold text-[#005322]">Rp {{ number_format($plan['amount'], 0, ',', '.') }}</p></div>
                <p class="mt-3 text-sm text-gray-600">Masa layanan 1 bulan. Jika masih ada masa langganan, pembayaran baru dijadwalkan setelah masa layanan sebelumnya.</p>
            </div>
            @if ($errors->any())<div role="alert" class="mb-5 rounded-xl bg-red-50 p-4 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
            @if (! $canPurchase)
                <p class="rounded-xl bg-yellow-50 p-5 text-sm text-yellow-800">Pembayaran paket rumah tangga hanya tersedia untuk user pribadi yang akunnya sudah disetujui. Akun bisnis menggunakan tagihan sesuai penawaran admin.</p>
            @elseif (! $midtransAvailable && ! $manualAvailable)
                <p class="rounded-xl bg-yellow-50 p-5 text-sm text-yellow-800">Metode pembayaran belum dikonfigurasi. Untuk pembelajaran Midtrans, isi Sandbox Client Key dan Server Key di konfigurasi server terlebih dahulu.</p>
            @else
                <form action="{{ route('payments.store') }}" method="POST" class="space-y-5">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $planKey }}">
                    <input type="hidden" name="request_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <fieldset class="space-y-3">
                        <legend class="mb-3 text-sm font-semibold">Metode pembayaran</legend>
                        @if ($midtransAvailable)
                            <label class="flex items-start gap-3 rounded-xl border border-green-200 p-4">
                                <input type="radio" name="provider" value="midtrans" checked class="mt-1 accent-green-700">
                                <span><span class="block font-semibold text-green-900">Midtrans {{ config('midtrans.is_production') ? '' : 'Sandbox' }}</span>
                                    <span class="mt-1 block text-xs leading-6 text-gray-500">Virtual account, QRIS, e-wallet, atau kartu sesuai metode aktif pada akun merchant.
                                        {{ config('midtrans.is_production') ? 'Pembayaran menggunakan uang sungguhan.' : 'Mode pembelajaran: gunakan simulator/data uji, bukan pembayaran sungguhan.' }}
                                    </span>
                                </span>
                            </label>
                        @endif
                        @if ($manualAvailable)
                            <label class="flex items-start gap-3 rounded-xl border border-gray-200 p-4">
                                <input type="radio" name="provider" value="manual" @checked(! $midtransAvailable) class="mt-1 accent-green-700">
                                <span><span class="block font-semibold">Transfer / QRIS manual</span><span class="mt-1 block text-xs text-gray-500">Upload bukti setelah membayar; diverifikasi admin.</span></span>
                            </label>
                        @endif
                    </fieldset>
                    <button class="w-full rounded-xl bg-[#005322] px-5 py-4 text-sm font-semibold text-white hover:bg-green-800">Lanjutkan pembayaran</button>
                </form>
            @endif
            <a href="{{ url('/service') }}" class="mt-6 inline-block text-sm font-semibold text-green-800">&larr; Kembali ke pilihan paket</a>
        </div>
    </section>
@endsection
