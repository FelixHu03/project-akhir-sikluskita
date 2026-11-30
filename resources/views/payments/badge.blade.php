<span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ match ($payment->status) {
    'approved' => 'bg-green-100 text-green-800',
    'pending' => 'bg-yellow-100 text-yellow-800',
    'rejected' => 'bg-red-100 text-red-800',
    default => 'bg-gray-100 text-gray-700',
} }}">{{ $payment->statusLabel() }}</span>
