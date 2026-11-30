@php
    $recordId = $announcement?->id ?? 'create';
    $useOld = (string) old('record_id', 'create') === (string) $recordId;
    $prefix = 'announcement-'.$recordId;
@endphp
<input type="hidden" name="record_id" value="{{ $recordId }}">
<div>
    <label for="{{ $prefix }}-title" class="mb-2 block text-sm font-semibold">Judul</label>
    <input id="{{ $prefix }}-title" name="title" value="{{ $useOld ? old('title', $announcement?->title) : $announcement?->title }}"
        required maxlength="255" class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
</div>
<div>
    <label for="{{ $prefix }}-content" class="mb-2 block text-sm font-semibold">Isi pengumuman</label>
    <textarea id="{{ $prefix }}-content" name="content" rows="4" required maxlength="10000"
        class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">{{ $useOld ? old('content', $announcement?->content) : $announcement?->content }}</textarea>
</div>
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="{{ $prefix }}-page" class="mb-2 block text-sm font-semibold">Tampilkan di halaman</label>
        <select id="{{ $prefix }}-page" name="page" class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
            @foreach (['all' => 'Semua halaman', 'home' => 'Home', 'about' => 'About', 'service' => 'Service', 'product' => 'Product'] as $value => $label)
                <option value="{{ $value }}" @selected(($useOld ? old('page', $announcement?->page ?? 'home') : $announcement?->page) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="{{ $prefix }}-published-at" class="mb-2 block text-sm font-semibold">Jadwal terbit (opsional)</label>
        <input type="datetime-local" id="{{ $prefix }}-published-at" name="published_at"
            value="{{ $useOld ? old('published_at', $announcement?->published_at?->format('Y-m-d\TH:i')) : $announcement?->published_at?->format('Y-m-d\TH:i') }}"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
        <p class="mt-1 text-xs text-gray-500">Zona waktu {{ config('app.timezone') }}. Kosongkan untuk terbit sekarang.</p>
    </div>
</div>
<input type="hidden" name="is_active" value="0">
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" class="accent-green-700"
        @checked($useOld ? old('is_active', $announcement?->is_active ?? true) : $announcement?->is_active)>
    Aktifkan pengumuman
</label>
<p data-form-feedback role="status" class="text-sm"></p>
