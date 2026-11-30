@extends($isAdmin ? 'layouts.admin' : 'layouts.app')
@section('title', 'Detail Pengajuan Perusahaan | SIKLUSKITA')
@section('page-title', 'Detail Pengajuan Perusahaan')
@section('main')
    <section class="{{ $isAdmin ? '' : 'bg-[#f3f7f4] px-4 py-10 md:px-8' }}" data-content-manager data-private-channel
        data-channel="{{ $isAdmin ? 'admin.company-requests' : 'company-requests.'.auth()->id() }}" data-event=".company-requests.updated">
        <div class="mx-auto max-w-5xl">
            <a href="{{ route($isAdmin ? 'admin.company-requests.index' : 'company-requests.index') }}" class="text-sm font-semibold text-green-800">&larr; Semua pengajuan</a>
            @include('components.realtime-feedback')
            <div id="company-request-detail" data-manager-fragment class="mt-6 space-y-6">
                <article class="rounded-2xl border border-gray-200 bg-white p-6">
                    <p class="break-all text-xs text-gray-500">{{ $companyRequest->reference }}</p>
                    <h1 class="mt-2 text-2xl font-bold text-[#005322]">{{ $companyRequest->company_name }}</h1>
                    <p class="mt-3 text-sm font-semibold text-green-800">{{ $companyRequest->statusLabel() }}</p>
                    <dl class="mt-5 grid gap-5 text-sm sm:grid-cols-2">
                        <div><dt class="font-semibold">Kontak saat pengajuan</dt><dd class="mt-1 break-words text-gray-600">{{ $companyRequest->contact_name }} · {{ $companyRequest->contact_email }} · {{ $companyRequest->contact_phone }}</dd></div>
                        <div><dt class="font-semibold">Periode kontrak</dt><dd class="mt-1 text-gray-600">{{ $companyRequest->contract_period === 'annual' ? 'Tahunan — 12 bulan' : 'Bulanan — 1 bulan' }}</dd></div>
                        <div><dt class="font-semibold">Lokasi penjemputan</dt><dd class="mt-1 whitespace-pre-line break-words text-gray-600">{{ $companyRequest->service_address }}</dd></div>
                        <div><dt class="font-semibold">Volume &amp; frekuensi</dt><dd class="mt-1 text-gray-600">{{ $companyRequest->estimated_volume_kg }} kg per minggu · {{ $companyRequest->pickups_per_week }} penjemputan per minggu</dd></div>
                        <div><dt class="font-semibold">Jenis sampah</dt><dd class="mt-1 break-words text-gray-600">{{ $companyRequest->waste_types }}</dd></div>
                        <div><dt class="font-semibold">Dikirim</dt><dd class="mt-1 text-gray-600">{{ $companyRequest->created_at->format('d M Y H:i:s') }} ({{ config('app.timezone') }})</dd></div>
                    </dl>
                    @if ($companyRequest->notes)<p class="mt-5 whitespace-pre-line break-words text-sm text-gray-600">{{ $companyRequest->notes }}</p>@endif
                    @if ($companyRequest->rejection_reason)<p class="mt-5 whitespace-pre-line break-words rounded-lg bg-red-50 p-4 text-sm text-red-800">Alasan penolakan: {{ $companyRequest->rejection_reason }}</p>@endif
                    @if ($companyRequest->payment)
                        <a href="{{ route('payments.show', $companyRequest->payment) }}" class="mt-5 inline-block rounded-lg bg-green-800 px-5 py-3 text-sm font-semibold text-white">Lihat tagihan &amp; pembayaran</a>
                    @endif
                </article>
                <section class="space-y-4">
                    <h2 class="text-xl font-bold text-[#005322]">Penawaran &amp; riwayat versi</h2>
                    @forelse ($companyRequest->offers as $offer)
                        <article class="rounded-2xl border border-gray-200 bg-white p-6">
                            <p class="text-xs font-semibold text-green-800">Versi {{ $offer->version }}{{ $companyRequest->accepted_offer_id === $offer->id ? ' — Disetujui perusahaan' : ($companyRequest->current_offer_id === $offer->id ? ' — Terbaru' : ' — Arsip') }}</p>
                            <h3 class="mt-2 text-lg font-bold text-[#005322]">{{ $offer->service_name }}</h3>
                            <p class="mt-3 text-2xl font-bold text-green-900">Rp {{ number_format($offer->amount, 0, ',', '.') }}</p>
                            <p class="mt-2 text-sm text-gray-600">Total untuk {{ $offer->duration_months }} bulan · {{ $offer->provider === 'midtrans' ? 'Midtrans' : 'Pembayaran manual' }}</p>
                            <p class="mt-4 whitespace-pre-line break-words text-sm leading-7 text-gray-700">{{ $offer->terms }}</p>
                            <p class="mt-4 text-xs text-gray-500">Diterbitkan oleh {{ $offer->created_by_name }} · {{ $offer->created_at->format('d M Y H:i:s') }} ({{ config('app.timezone') }})</p>
                            @if ($isAdmin)<p class="mt-1 break-words text-xs text-gray-500">ID admin {{ $offer->created_by }} · {{ $offer->created_by_email }} · {{ $offer->created_by_role }}</p>@endif
                            @if (!$isAdmin && $companyRequest->status === 'quoted' && $companyRequest->current_offer_id === $offer->id)
                                @can('accept', $companyRequest)
                                    <form action="{{ route('company-requests.accept', $companyRequest) }}" method="POST" class="mt-5 border-t border-gray-100 pt-5">
                                        @csrf
                                        <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                                        <label class="flex items-start gap-3 text-sm text-gray-700"><input type="checkbox" name="agree" value="1" required class="mt-1">Saya menyetujui harga, periode, dan rincian layanan versi {{ $offer->version }} ini. Persetujuan belum mengaktifkan layanan; pembayaran tetap harus terverifikasi.</label>
                                        <button type="submit" class="mt-4 rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white">Setujui &amp; lanjut pembayaran</button>
                                    </form>
                                @endcan
                            @endif
                        </article>
                    @empty
                        <p class="rounded-xl bg-white p-5 text-sm text-gray-500">Admin belum menerbitkan penawaran.</p>
                    @endforelse
                </section>
                @if ($isAdmin && in_array($companyRequest->status, ['submitted', 'quoted'], true))
                    <section class="rounded-2xl border border-gray-200 bg-white p-6">
                        <h2 class="text-xl font-bold text-[#005322]">Tindak lanjut admin</h2>
                        <p class="mt-2 text-sm leading-6 text-gray-500">Setiap revisi menjadi versi baru. Nama admin dan perusahaan tujuan direkam otomatis; riwayat lama tidak ditimpa.</p>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <button type="button" onclick="document.getElementById('offer-dialog').showModal()" class="rounded-lg bg-green-800 px-5 py-3 text-sm font-semibold text-white">{{ $companyRequest->current_offer_id ? 'Buat revisi penawaran' : 'Buat penawaran' }}</button>
                            <button type="button" onclick="document.getElementById('reject-dialog').showModal()" class="rounded-lg border border-red-200 px-5 py-3 text-sm font-semibold text-red-700">Tolak pengajuan</button>
                        </div>
                        <dialog id="offer-dialog" class="m-auto max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl p-6 backdrop:bg-black/40" @if($errors->any() && !old('rejection_reason')) data-open-on-load @endif>
                            <h3 class="text-xl font-bold text-green-900">Penawaran baru untuk {{ $companyRequest->company_name }}</h3>
                            <form action="{{ route('admin.company-requests.offer', $companyRequest) }}" method="POST" data-async-form class="mt-5 space-y-4">
                                @csrf
                                <input type="hidden" name="expected_offer_id" value="{{ $companyRequest->current_offer_id }}">
                                <div><label for="offer-service" class="mb-2 block text-sm font-semibold">Nama layanan</label><input id="offer-service" name="service_name" required maxlength="255" value="{{ old('service_name', $companyRequest->offers->first()?->service_name) }}" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                                <div><label for="offer-amount" class="mb-2 block text-sm font-semibold">Total harga kontrak (Rp)</label><input id="offer-amount" type="number" name="amount" min="1000" max="1000000000" required value="{{ old('amount', $companyRequest->offers->first()?->amount) }}" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                                <p class="text-xs text-gray-500">Periode dari pengajuan: {{ $companyRequest->contract_period === 'annual' ? '12 bulan' : '1 bulan' }}. Harga adalah total untuk seluruh periode.</p>
                                <div><label for="offer-provider" class="mb-2 block text-sm font-semibold">Metode pembayaran</label><select id="offer-provider" name="provider" required class="w-full rounded-lg border border-gray-200 px-4 py-3"><option value="midtrans" @selected(old('provider', $companyRequest->offers->first()?->provider) === 'midtrans')>Midtrans</option><option value="manual" @selected(old('provider', $companyRequest->offers->first()?->provider) === 'manual')>Manual</option></select></div>
                                <div><label for="offer-terms" class="mb-2 block text-sm font-semibold">Rincian layanan &amp; ketentuan kesepakatan</label><textarea id="offer-terms" name="terms" required rows="6" maxlength="10000" class="w-full rounded-lg border border-gray-200 px-4 py-3">{{ old('terms', $companyRequest->offers->first()?->terms) }}</textarea></div>
                                <p data-form-feedback role="status" class="text-sm text-red-700"></p>
                                <div class="flex gap-3"><button class="rounded-lg bg-green-800 px-5 py-3 text-sm font-semibold text-white">Terbitkan versi baru</button><button type="button" onclick="this.closest('dialog').close()" class="px-4 py-3 text-sm">Batal</button></div>
                            </form>
                        </dialog>
                        <dialog id="reject-dialog" class="m-auto w-full max-w-xl rounded-2xl p-6 backdrop:bg-black/40" @if($errors->any() && old('rejection_reason')) data-open-on-load @endif>
                            <h3 class="text-xl font-bold text-green-900">Tolak pengajuan</h3>
                            <form action="{{ route('admin.company-requests.reject', $companyRequest) }}" method="POST" data-async-form class="mt-5 space-y-4">
                                @csrf @method('PATCH')
                                <input type="hidden" name="expected_offer_id" value="{{ $companyRequest->current_offer_id }}">
                                <label for="rejection-reason" class="block text-sm font-semibold">Alasan penolakan (terlihat oleh perusahaan)</label>
                                <textarea id="rejection-reason" name="rejection_reason" required maxlength="2000" rows="4" class="w-full rounded-lg border border-gray-200 px-4 py-3">{{ old('rejection_reason') }}</textarea>
                                <p data-form-feedback role="status" class="text-sm text-red-700"></p>
                                <div class="flex gap-3"><button class="rounded-lg bg-red-700 px-5 py-3 text-sm font-semibold text-white">Tolak pengajuan</button><button type="button" onclick="this.closest('dialog').close()" class="px-4 py-3 text-sm">Batal</button></div>
                            </form>
                        </dialog>
                    </section>
                @endif
                <section class="rounded-2xl border border-gray-200 bg-white p-6">
                    <h2 class="text-xl font-bold text-[#005322]">Riwayat tindakan</h2>
                    @foreach ($companyRequest->activities as $activity)
                        <div class="mt-4 border-t border-gray-100 pt-4 text-sm">
                            <p class="font-semibold">{{ $activity->actionLabel() }}</p>
                            <p class="mt-1 text-gray-600">{{ $activity->actor_name }} · {{ $activity->actor_role }} · {{ $activity->created_at->format('d M Y H:i:s') }}</p>
                            @if ($isAdmin)<p class="mt-1 text-xs text-gray-500">ID akun {{ $activity->actor_id }} · {{ $activity->actor_email }} · Tujuan: {{ $activity->company_name }}</p>@endif
                        </div>
                    @endforeach
                </section>
            </div>
        </div>
    </section>
@endsection
