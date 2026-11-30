@extends('layouts.app')
@section('title', 'Pengajuan Perusahaan | SIKLUSKITA')
@section('main')
    <section class="bg-[#f3f7f4] px-4 py-10 md:px-8">
        <div class="mx-auto max-w-3xl">
            <a href="{{ route('company-requests.index') }}" class="text-sm font-semibold text-green-800">&larr; Pengajuan saya</a>
            <h1 class="mt-5 text-3xl font-bold text-[#005322]">Ajukan layanan perusahaan</h1>
            <p class="mt-3 text-sm leading-6 text-gray-600">Sampaikan kebutuhan perusahaan. SiklusKita akan memberikan penawaran harga untuk Anda tinjau dan setujui sebelum pembayaran.</p>
            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-700">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            @can('create', \App\Models\CompanyRequest::class)
                <form action="{{ route('company-requests.store') }}" method="POST" class="mt-6 space-y-5 rounded-2xl border border-gray-200 bg-white p-6">
                    @csrf
                    <div class="rounded-xl bg-green-50 p-4 text-sm leading-6">
                        <p class="font-bold text-green-900">{{ auth()->user()->company_name }}</p>
                        <p>{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
                        <p>{{ auth()->user()->phone }}</p>
                        <p class="mt-2 text-xs text-gray-500">Identitas perusahaan dan kontak diambil dari akun Anda.</p>
                    </div>
                    <div>
                        <label for="contract-period" class="mb-2 block text-sm font-semibold">Periode kontrak</label>
                        <select id="contract-period" name="contract_period" required class="w-full rounded-lg border border-gray-200 px-4 py-3">
                            <option value="monthly" @selected(old('contract_period', $period) === 'monthly')>Bulanan (1 bulan)</option>
                            <option value="annual" @selected(old('contract_period', $period) === 'annual')>Tahunan (12 bulan)</option>
                        </select>
                    </div>
                    <div>
                        <label for="service-address" class="mb-2 block text-sm font-semibold">Alamat lokasi penjemputan</label>
                        <textarea id="service-address" name="service_address" required maxlength="500" rows="3" class="w-full rounded-lg border border-gray-200 px-4 py-3">{{ old('service_address', auth()->user()->address) }}</textarea>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="estimated-volume" class="mb-2 block text-sm font-semibold">Perkiraan sampah (kg per minggu)</label>
                            <input id="estimated-volume" name="estimated_volume_kg" type="number" min="0.01" max="1000000" step="0.01" required value="{{ old('estimated_volume_kg') }}" class="w-full rounded-lg border border-gray-200 px-4 py-3">
                        </div>
                        <div>
                            <label for="pickups-per-week" class="mb-2 block text-sm font-semibold">Penjemputan per minggu</label>
                            <input id="pickups-per-week" name="pickups_per_week" type="number" min="1" max="7" required value="{{ old('pickups_per_week', 1) }}" class="w-full rounded-lg border border-gray-200 px-4 py-3">
                        </div>
                    </div>
                    <div>
                        <label for="waste-types" class="mb-2 block text-sm font-semibold">Jenis sampah</label>
                        <input id="waste-types" name="waste_types" required maxlength="500" value="{{ old('waste_types') }}" placeholder="Contoh: plastik, kertas, organik" class="w-full rounded-lg border border-gray-200 px-4 py-3">
                    </div>
                    <div>
                        <label for="company-notes" class="mb-2 block text-sm font-semibold">Kebutuhan tambahan (opsional)</label>
                        <textarea id="company-notes" name="notes" maxlength="2000" rows="3" class="w-full rounded-lg border border-gray-200 px-4 py-3">{{ old('notes') }}</textarea>
                    </div>
                    <button type="submit" class="rounded-lg bg-[#005322] px-6 py-3 text-sm font-semibold text-white hover:bg-green-800">Kirim pengajuan</button>
                </form>
            @else
                <p class="mt-6 rounded-xl bg-amber-50 p-5 text-sm text-amber-900">Pengajuan hanya dapat dikirim oleh akun perusahaan yang sudah disetujui dan memiliki nama perusahaan. Tunggu persetujuan akun sebelum mengirim kebutuhan Anda.</p>
            @endcan
        </div>
    </section>
@endsection
