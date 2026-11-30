@php
    $recordId = $sponsor?->id ?? 'create';
    $useOld = (string) old('record_id', 'create') === (string) $recordId;
    $prefix = 'sponsor-'.$recordId;
@endphp
<input type="hidden" name="record_id" value="{{ $recordId }}">
<div>
    <label for="{{ $prefix }}-name" class="mb-2 block text-sm font-semibold">Nama sponsor</label>
    <input id="{{ $prefix }}-name" name="name" value="{{ $useOld ? old('name', $sponsor?->name) : $sponsor?->name }}"
        required maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
</div>
<div>
    <label for="{{ $prefix }}-image" class="mb-2 block text-sm font-semibold">Logo {{ $sponsor ? '(opsional jika tidak diganti)' : '' }}</label>
    <input type="file" id="{{ $prefix }}-image" name="image" accept="image/png,image/jpeg,image/webp" @required(! $sponsor)
        class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
    <p class="mt-2 text-xs text-gray-500">PNG, JPG, JPEG, WebP. Maksimal 5 MB / 4096 × 4096 piksel. Disimpan sebagai WebP maksimal 800 piksel.</p>
</div>
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="{{ $prefix }}-website" class="mb-2 block text-sm font-semibold">Website (opsional)</label>
        <input type="url" id="{{ $prefix }}-website" name="website" maxlength="255" placeholder="https://contoh.com"
            value="{{ $useOld ? old('website', $sponsor?->website) : $sponsor?->website }}"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
    </div>
    <div>
        <label for="{{ $prefix }}-order" class="mb-2 block text-sm font-semibold">Urutan</label>
        <input type="number" id="{{ $prefix }}-order" name="sort_order" required min="0" max="100000"
            value="{{ $useOld ? old('sort_order', $sponsor?->sort_order ?? 0) : $sponsor?->sort_order }}"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
    </div>
</div>
<input type="hidden" name="is_active" value="0">
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" class="accent-green-700"
        @checked($useOld ? old('is_active', $sponsor?->is_active ?? true) : $sponsor?->is_active)> Tampilkan sponsor
</label>
<p data-form-feedback role="status" class="text-sm"></p>
