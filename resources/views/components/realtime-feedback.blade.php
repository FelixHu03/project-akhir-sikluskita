<p data-realtime-status role="status" class="mt-3 text-xs text-gray-500">Menghubungkan pembaruan otomatis...</p>
<p data-manager-feedback role="status" class="mt-3 text-sm text-green-800"></p>
<p data-update-notice role="status" class="mt-3 hidden rounded-lg bg-green-100 p-3 text-sm text-green-800">
    Data baru tersedia. Tutup dialog untuk memperbarui daftar.
</p>
@if (session('success'))
    <p role="status" class="mt-3 rounded-lg bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</p>
@endif
@if ($errors->any())
    <div role="alert" class="my-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
