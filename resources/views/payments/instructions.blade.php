<div class="mt-5 grid gap-4 sm:grid-cols-2">
    @foreach ($payment->instructions as $key => $instruction)
        <div class="rounded-xl border border-green-100 bg-green-50 p-5 text-sm">
            <h3 class="font-bold text-[#005322]">{{ $instruction['label'] }}</h3>
            @if ($key === 'bank_transfer')
                <p class="mt-3">{{ $instruction['bank_name'] }}</p>
                <p class="mt-2 break-all text-xl font-bold tracking-wide">{{ $instruction['account_number'] }}</p>
                <p class="mt-2">Atas nama {{ $instruction['account_holder'] }}</p>
            @else
                <img src="{{ Storage::disk('public')->url($instruction['image']) }}" alt="QRIS {{ $instruction['merchant'] }}" class="mt-4 max-h-72 w-full bg-white object-contain">
                <p class="mt-3">Merchant: {{ $instruction['merchant'] }}</p>
                <p class="mt-2 text-xs text-gray-600">Pastikan nama merchant cocok di aplikasi bank/e-wallet sebelum membayar.</p>
            @endif
        </div>
    @endforeach
</div>
