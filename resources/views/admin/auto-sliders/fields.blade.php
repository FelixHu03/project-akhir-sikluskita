@php
    $recordId = $slider?->id ?? 'create';
    $useOld = (string) old('record_id', 'create') === (string) $recordId;
    $prefix = 'slider-'.$recordId;
@endphp
<input type="hidden" name="record_id" value="{{ $recordId }}">
<div>
    <label for="{{ $prefix }}-title" class="mb-2 block text-sm font-semibold">Judul / teks alternatif gambar</label>
    <input id="{{ $prefix }}-title" name="title" value="{{ $useOld ? old('title', $slider?->title) : $slider?->title }}"
        required maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
</div>
<div>
    <label for="{{ $prefix }}-image" class="mb-2 block text-sm font-semibold">Gambar {{ $slider ? '(opsional jika tidak diganti)' : '' }}</label>
    <input type="file" id="{{ $prefix }}-image" name="image" accept="image/jpeg,image/png,image/webp,image/gif,image/bmp"
        @required(! $slider) class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
    <p class="mt-2 text-xs leading-6 text-gray-500">
        JPG, PNG, WebP, GIF, BMP. Maksimal 5 MB dan 4096 &times; 4096 piksel.
        Otomatis dikonversi ke WebP, maksimal 1920 piksel. Gunakan rasio 16:6 untuk hasil terbaik.
    </p>
</div>
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="{{ $prefix }}-link" class="mb-2 block text-sm font-semibold">Tautan tujuan (opsional)</label>
        <input type="url" id="{{ $prefix }}-link" name="link" maxlength="255" placeholder="https://contoh.com"
            value="{{ $useOld ? old('link', $slider?->link) : $slider?->link }}"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
    </div>
    <div>
        <label for="{{ $prefix }}-order" class="mb-2 block text-sm font-semibold">Urutan tampil</label>
        <input type="number" id="{{ $prefix }}-order" name="sort_order" min="0" max="100000" required
            value="{{ $useOld ? old('sort_order', $slider?->sort_order ?? 0) : $slider?->sort_order }}"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
    </div>
</div>
<input type="hidden" name="is_active" value="0">
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" class="accent-green-700"
        @checked($useOld ? old('is_active', $slider?->is_active ?? true) : $slider?->is_active)>
    Aktifkan slider
</label>
<p data-form-feedback role="status" class="text-sm"></p>
