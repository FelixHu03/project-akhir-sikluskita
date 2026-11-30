@extends('layouts.app')
@section('title', 'Sedang dalam Pembangunan | SIKLUSKITA')
@section('description', 'Fitur History, Redeem, dan Coupons SiklusKita sedang dalam pembangunan dan belum dapat digunakan.')
@section('main')
    <section class="sk-wrap sk-section flex min-h-[65vh] items-center justify-center">
        <div class="mx-auto max-w-2xl text-center">
            <div class="mx-auto mb-8 flex h-24 w-24 items-center justify-center rounded-full border border-[#d9dfd2] bg-[#e9eddf]">
                @include('components.cycle-mark', ['class' => 'h-14 w-14 text-[#526447]'])
            </div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.13em] text-[#626c60]">Ada hal baik yang sedang disiapkan</p>
            <h1 class="sk-heading mt-5">Sedang dalam<br><em>pembangunan.</em></h1>
            <p class="sk-copy mx-auto mt-6 max-w-lg">Fitur <strong class="font-medium text-[#193e2d]">History, Redeem, dan Coupons</strong> sedang kami siapkan. Untuk sementara, ketiga fitur ini belum dapat digunakan.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ url('/') }}" class="sk-button">Kembali ke beranda <span aria-hidden="true">↗</span></a>
                <a href="{{ auth()->user()->can('manage', \App\Models\Payment::class) ? route('admin.payments.index') : route('payments.index') }}" class="sk-button sk-button--outline">Lihat pembayaran <span aria-hidden="true">↗</span></a>
            </div>
            <p class="mx-auto mt-6 max-w-md text-xs leading-6 text-[#626c60]">Riwayat transaksi yang sudah berjalan tetap tersedia melalui menu Pembayaran &amp; tagihan.</p>
        </div>
    </section>
@endsection
