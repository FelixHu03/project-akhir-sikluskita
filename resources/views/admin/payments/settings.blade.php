@extends('layouts.admin')
@section('title', 'Rekening & QRIS | SIKLUSKITA')
@section('page-title', 'Rekening & QRIS')
@section('main')
    <div class="max-w-3xl">
        <h1 class="text-2xl font-bold text-[#005322]">Rekening &amp; QRIS</h1>
        <p class="mt-3 text-sm leading-6 text-gray-500">Hanya super admin yang dapat mengubah tujuan pembayaran. Perubahan berlaku untuk tagihan baru. Tujuan pada tagihan lama tetap tersimpan; gambar QRIS lama dipertahankan untuk audit.</p>
        <div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-5 text-sm">
            <h2 class="font-bold text-green-900">Midtrans {{ config('midtrans.is_production') ? 'Production' : 'Sandbox — pembelajaran' }}</h2>
            <p class="mt-2">{{ app(\App\Actions\MidtransGateway::class)->available() ? 'Client Key dan Server Key sudah dikonfigurasi.' : 'Midtrans belum siap. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY pada .env server, lalu jalankan php artisan config:clear.' }}</p>
            <p class="mt-2">Untuk pembelajaran gunakan <code>MIDTRANS_IS_PRODUCTION=false</code>. Jangan membagikan Server Key atau memasukkannya ke JavaScript.</p>
            <p class="mt-3 break-all">Payment Notification URL: <code>{{ route('midtrans.webhook') }}</code></p>
            <p class="mt-2 text-xs leading-6">Atur URL tersebut di dashboard Midtrans Sandbox. Midtrans tidak dapat menghubungi localhost; gunakan URL HTTPS publik/tunnel untuk webhook. Tombol periksa status juga tersedia untuk pengujian lokal.</p>
        </div>
        @if ($errors->any())
            <div role="alert" class="my-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <form action="{{ route('admin.payments.settings.update') }}" method="POST" enctype="multipart/form-data" class="mt-6 space-y-6">
            @csrf @method('PUT')
            <fieldset class="space-y-4 rounded-xl border border-gray-200 bg-white p-6">
                <legend class="px-2 font-bold text-[#005322]">Transfer bank</legend>
                <input type="hidden" name="bank_enabled" value="0">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="bank_enabled" value="1" @checked(old('bank_enabled', $setting->bank_enabled)) class="accent-green-700">Aktifkan transfer bank</label>
                <div><label for="bank_name" class="mb-2 block text-sm font-semibold">Nama bank</label><input id="bank_name" name="bank_name" value="{{ old('bank_name', $setting->bank_name) }}" maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                <div><label for="account_number" class="mb-2 block text-sm font-semibold">Nomor rekening penerima</label><input id="account_number" name="account_number" inputmode="numeric" value="{{ old('account_number', $setting->account_number) }}" maxlength="50" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                <div><label for="account_holder" class="mb-2 block text-sm font-semibold">Nama pemilik rekening</label><input id="account_holder" name="account_holder" value="{{ old('account_holder', $setting->account_holder) }}" maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
            </fieldset>
            <fieldset class="space-y-4 rounded-xl border border-gray-200 bg-white p-6">
                <legend class="px-2 font-bold text-[#005322]">QRIS merchant</legend>
                <input type="hidden" name="qris_enabled" value="0">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="qris_enabled" value="1" @checked(old('qris_enabled', $setting->qris_enabled)) class="accent-green-700">Aktifkan QRIS</label>
                <div><label for="qris_merchant" class="mb-2 block text-sm font-semibold">Nama merchant</label><input id="qris_merchant" name="qris_merchant" value="{{ old('qris_merchant', $setting->qris_merchant) }}" maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3"></div>
                @if ($setting->qris_image)<img src="{{ Storage::disk('public')->url($setting->qris_image) }}" alt="QRIS merchant saat ini" class="max-h-64 w-full object-contain">@endif
                <div><label for="qris_file" class="mb-2 block text-sm font-semibold">Upload QRIS resmi (opsional jika tidak diganti)</label><input type="file" id="qris_file" name="qris_file" accept="image/png,image/jpeg,image/webp" class="w-full rounded-lg border border-gray-200 p-3"></div>
                <p class="text-xs leading-6 text-gray-500">Gunakan QRIS merchant asli dari penyedia resmi, bukan QR buatan atau gambar contoh. PNG/JPG/WebP maksimal 5 MB / 4096 × 4096 piksel. Gambar dipertahankan tanpa kompresi ulang agar kode tetap terbaca. Website tidak membuat QRIS atau mengonfirmasi pembayaran secara otomatis.</p>
            </fieldset>
            <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white">Simpan tujuan pembayaran</button>
        </form>
    </div>
@endsection
