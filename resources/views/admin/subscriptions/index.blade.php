@extends('layouts.admin')
@section('title', 'Subscriptions | SIKLUSKITA')
@section('page-title', 'Subscriptions')
@section('main')
    <section data-payment-manager data-private-channel data-channel="admin.subscriptions" data-event=".subscriptions.updated">
        <h1 class="text-2xl font-bold text-[#005322]">Subscriptions</h1>
        <p class="mt-3 text-sm text-gray-500">Kelola masa layanan yang sudah dibayar. Pembayaran terverifikasi mengaktifkan langganan otomatis; tidak ada autodebit.</p>
        @include('components.realtime-feedback')
        <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="my-5 flex gap-3">
            <label for="subscription-status" class="sr-only">Status langganan</label>
            <select name="status" id="subscription-status" class="rounded-lg border border-gray-200 bg-white p-3">
                <option value="">Semua status</option>
                @foreach (['active' => 'Aktif', 'scheduled' => 'Terjadwal', 'expired' => 'Berakhir', 'cancelled' => 'Dibatalkan', 'suspended' => 'Ditangguhkan'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white">Filter</button>
        </form>
        <div id="admin-subscriptions-content" data-manager-fragment>
            @if ($unactivatedPayments->isNotEmpty())
                <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 p-5">
                    <h2 class="font-bold text-yellow-900">Tagihan lama yang sudah lunas</h2>
                    <p class="mt-2 text-xs leading-6 text-yellow-800">Tagihan sebelum fitur langganan belum diaktifkan otomatis. Periksa riwayat layanan sebelum mengaktifkan; masa layanan baru dimulai sekarang atau setelah masa langganan lain selesai.</p>
                    @foreach ($unactivatedPayments as $payment)
                        <form action="{{ route('admin.subscriptions.activate', $payment) }}" method="POST" data-async-form data-confirm="Sudah memeriksa bahwa tagihan lama ini belum digunakan untuk layanan?" class="mt-4 border-t border-yellow-200 pt-4">
                            @csrf
                            <p class="text-sm">{{ $payment->reference }} · {{ $payment->user->email }} · {{ $payment->service_name }}</p>
                            <p data-form-feedback role="status" class="my-2 text-sm"></p>
                            <button class="rounded-lg bg-white px-4 py-2 text-xs font-semibold text-green-800">Aktifkan dari tagihan lunas</button>
                        </form>
                    @endforeach
                </div>
            @endif
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500"><tr><th class="p-4">User / Paket</th><th class="p-4">Masa layanan</th><th class="p-4">Status</th><th class="p-4">Tindakan</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($subscriptions as $subscription)
                            <tr>
                                <td class="p-4"><p class="font-semibold">{{ $subscription->service_name }}</p><p class="mt-1 text-xs text-gray-500">{{ $subscription->user->email }}</p><p class="mt-1 text-xs text-gray-500">{{ $subscription->user->company_name }}</p></td>
                                <td class="whitespace-nowrap p-4">{{ $subscription->starts_at->format('d M Y H:i') }}<br>{{ $subscription->ends_at->format('d M Y H:i') }}</td>
                                <td class="p-4">{{ $subscription->statusLabel() }}</td>
                                <td class="p-4"><button type="button" onclick="document.getElementById('subscription-{{ $subscription->id }}').showModal()" class="rounded-lg bg-green-50 px-3 py-2 font-semibold text-green-800">Kelola</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-8 text-center text-gray-500">Belum ada langganan sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t p-4">{{ $subscriptions->links() }}</div>
            </div>
            @foreach ($subscriptions as $subscription)
                <dialog id="subscription-{{ $subscription->id }}" aria-label="Kelola langganan" class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-lg overflow-y-auto rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50">
                    <div class="mb-5 flex justify-between"><h2 class="text-lg font-bold text-[#005322]">{{ $subscription->service_name }}</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup dialog" class="text-2xl">&times;</button></div>
                    <p class="text-sm">{{ $subscription->user->email }} · {{ $subscription->statusLabel() }}</p>
                    <a href="{{ route('payments.show', $subscription->payment) }}" class="mt-4 inline-block text-sm font-semibold text-green-800 underline">Lihat pembayaran</a>
                    @if ($subscription->cancellation_reason)<p class="mt-4 text-sm text-red-700">{{ $subscription->cancellation_reason }}</p>@endif
                    @if ($subscription->suspension_reason)<p class="mt-4 text-sm text-amber-700">{{ $subscription->suspension_reason }}</p>@endif
                    @if ($subscription->cancelled_at === null)
                        @can('cancel', $subscription)
                            <form action="{{ route('admin.subscriptions.cancel', $subscription) }}" method="POST" data-async-form data-confirm="Batalkan layanan? Ini tidak melakukan refund dana." class="mt-5 space-y-3 border-t pt-5">
                                @csrf @method('PATCH')
                                <label for="subscription-reason-{{ $subscription->id }}" class="block text-sm font-semibold">Alasan pembatalan layanan</label>
                                <textarea id="subscription-reason-{{ $subscription->id }}" name="cancellation_reason" required maxlength="2000" rows="3" class="w-full rounded-lg border border-gray-200 p-3"></textarea>
                                <p data-form-feedback role="status" class="text-sm"></p>
                                <button class="rounded-lg bg-red-50 px-5 py-3 text-sm font-semibold text-red-700">Batalkan layanan</button>
                            </form>
                        @endcan
                    @endif
                    <p class="mt-5 text-xs text-gray-500">Langganan dan pembayaran tidak dihapus untuk menjaga riwayat audit.</p>
                </dialog>
            @endforeach
        </div>
    </section>
@endsection
