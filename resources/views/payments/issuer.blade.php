@if ($payment->created_by !== null || $payment->company_name !== null)
    <div class="mt-4 rounded-xl border border-gray-100 bg-gray-50 p-4 text-xs leading-6 text-gray-600">
        @if ($payment->company_name)<p>Perusahaan tujuan saat tagihan dibuat: <strong>{{ $payment->company_name }}</strong></p>@endif
        <p>Admin penerbit: <strong>{{ $payment->created_by_name ?? 'Admin #'.$payment->created_by.' — nama historis belum direkam' }}</strong></p>
        @if (auth()->user()->can('manage', \App\Models\Payment::class))
            <p>ID admin: {{ $payment->created_by }} · Role saat penerbitan: {{ $payment->created_by_role ?? 'Belum direkam' }}</p>
        @endif
        <p>Dibuat: {{ $payment->created_at->format('d M Y H:i:s') }} ({{ config('app.timezone') }})</p>
        @if ($payment->companyRequest)
            <a href="{{ route(auth()->user()->can('manage', \App\Models\CompanyRequest::class) ? 'admin.company-requests.show' : 'company-requests.show', $payment->companyRequest) }}" class="font-semibold text-green-800 underline">Pengajuan {{ $payment->companyRequest->reference }}</a>
        @endif
    </div>
@endif
