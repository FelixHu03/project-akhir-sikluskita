<div class="mt-6 space-y-4">
    <h3 class="font-bold text-[#005322]">Riwayat bukti pembayaran</h3>
    @forelse ($payment->submissions as $submission)
        <article class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="font-semibold">{{ $submission->payer_name }} · {{ $submission->payment_method === 'qris' ? 'QRIS' : 'Transfer bank' }}</p>
                <a href="{{ route('payments.proof.show', [$payment, $submission]) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-green-800 underline">Lihat bukti</a>
            </div>
            <p class="mt-2 text-xs text-gray-500">{{ $submission->created_at->format('d M Y H:i') }} · {{ $submission->status }}</p>
            @if ($submission->transaction_reference)<p class="mt-2 break-words">Referensi transaksi: {{ $submission->transaction_reference }}</p>@endif
            @if ($submission->reviewed_at)<p class="mt-2 text-xs text-gray-500">Ditinjau {{ $submission->reviewed_at->format('d M Y H:i') }} oleh {{ $submission->reviewer?->name ?? 'Admin' }}.</p>@endif
            @if ($submission->rejection_reason)<p class="mt-2 whitespace-pre-line text-red-700">Alasan penolakan: {{ $submission->rejection_reason }}</p>@endif
        </article>
    @empty
        <p class="text-sm text-gray-500">Belum ada bukti yang dikirim.</p>
    @endforelse
</div>
