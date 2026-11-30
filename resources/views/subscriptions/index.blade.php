@extends('layouts.app')
@section('title', 'Langganan Saya | SIKLUSKITA')
@section('main')
    <section class="bg-[#f3f7f4] px-4 py-10" data-payment-manager data-private-channel data-channel="subscriptions.{{ auth()->id() }}" data-event=".subscriptions.updated">
        <div class="mx-auto max-w-5xl">
            <h1 class="text-3xl font-bold text-[#005322]">Langganan saya</h1>
            <p class="mt-3 text-sm text-gray-500">Langganan dibuat setelah pembayaran terverifikasi. Perpanjangan dibayar ulang, bukan autodebit.</p>
            @include('components.realtime-feedback')
            <div id="user-subscriptions-content" data-manager-fragment class="mt-6 space-y-4">
                @forelse ($subscriptions as $subscription)
                    <article class="rounded-xl border border-green-100 bg-white p-6">
                        <div class="flex flex-wrap justify-between gap-4"><h2 class="text-lg font-bold text-[#005322]">{{ $subscription->service_name }}</h2><span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold">{{ $subscription->statusLabel() }}</span></div>
                        <p class="mt-3 text-sm text-gray-600">{{ $subscription->starts_at->format('d M Y H:i') }} — {{ $subscription->ends_at->format('d M Y H:i') }} ({{ config('app.timezone') }})</p>
                        @if ($subscription->cancellation_reason)<p class="mt-3 text-sm text-red-700">{{ $subscription->cancellation_reason }}</p>@endif
                        @if ($subscription->suspension_reason)<p class="mt-3 text-sm text-amber-700">{{ $subscription->suspension_reason }}</p>@endif
                        <a href="{{ route('payments.show', $subscription->payment) }}" class="mt-4 inline-block text-sm font-semibold text-green-800 underline">Lihat pembayaran</a>
                    </article>
                @empty
                    <p class="rounded-xl bg-white p-7 text-center text-gray-500">Belum ada langganan terverifikasi. Pilih paket dan selesaikan pembayaran terlebih dahulu.</p>
                @endforelse
                {{ $subscriptions->links() }}
            </div>
        </div>
    </section>
@endsection
