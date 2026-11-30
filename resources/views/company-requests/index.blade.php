@extends($isAdmin ? 'layouts.admin' : 'layouts.app')
@section('title', 'Pengajuan Perusahaan | SIKLUSKITA')
@section('page-title', 'Pengajuan Perusahaan')
@section('main')
    <section class="{{ $isAdmin ? '' : 'bg-[#f3f7f4] px-4 py-10 md:px-8' }}" data-content-manager data-private-channel
        data-channel="{{ $isAdmin ? 'admin.company-requests' : 'company-requests.'.auth()->id() }}" data-event=".company-requests.updated">
        <div class="mx-auto max-w-5xl">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold text-[#005322]">{{ $isAdmin ? 'Pengajuan perusahaan' : 'Pengajuan perusahaan saya' }}</h1>
                @if (!$isAdmin)
                    <a href="{{ route('company-requests.create') }}" class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white">Pengajuan baru</a>
                @else
                    <a href="{{ route('admin.payments.index') }}" class="text-sm font-semibold text-green-800 underline">Buat tagihan langsung</a>
                @endif
            </div>
            <p class="mt-3 text-sm leading-6 text-gray-500">Penawaran harus disetujui perusahaan sebelum tagihan pengajuan dibuat. Semua versi penawaran dan identitas admin tetap tersimpan.</p>
            @include('components.realtime-feedback')
            @if ($isAdmin)
                <form method="GET" action="{{ route('admin.company-requests.index') }}" class="my-5 flex gap-3">
                    <label for="request-status" class="sr-only">Status pengajuan</label>
                    <select id="request-status" name="status" class="rounded-lg border border-gray-200 px-4 py-2">
                        <option value="">Semua status</option>
                        @foreach (['submitted' => 'Menunggu penawaran', 'quoted' => 'Penawaran tersedia', 'accepted' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-lg bg-green-800 px-4 py-2 text-sm font-semibold text-white">Filter</button>
                </form>
            @endif
            <div id="company-request-list" data-manager-fragment class="mt-6 space-y-4">
                @forelse ($companyRequests as $record)
                    <article class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="break-all text-xs text-gray-500">{{ $record->reference }}</p>
                                <h2 class="mt-2 text-lg font-bold text-[#005322]">{{ $record->company_name }}</h2>
                                <p class="mt-1 text-sm text-gray-600">{{ $record->contract_period === 'annual' ? 'Tahunan' : 'Bulanan' }} · {{ $record->created_at->format('d M Y H:i') }}</p>
                            </div>
                            <span class="rounded-full bg-green-50 px-3 py-2 text-xs font-semibold text-green-800">{{ $record->statusLabel() }}</span>
                        </div>
                        @if ($record->currentOffer)
                            <p class="mt-3 text-sm text-gray-600">Penawaran v{{ $record->currentOffer->version }} · Rp {{ number_format($record->currentOffer->amount, 0, ',', '.') }} · Admin: {{ $record->currentOffer->created_by_name }}</p>
                        @endif
                        <a href="{{ route($isAdmin ? 'admin.company-requests.show' : 'company-requests.show', $record) }}" class="mt-4 inline-block text-sm font-semibold text-green-800 underline">Lihat pengajuan &amp; penawaran</a>
                    </article>
                @empty
                    <p class="rounded-xl bg-white p-6 text-sm text-gray-500">Belum ada pengajuan perusahaan.</p>
                @endforelse
                {{ $companyRequests->links() }}
            </div>
        </div>
    </section>
@endsection
