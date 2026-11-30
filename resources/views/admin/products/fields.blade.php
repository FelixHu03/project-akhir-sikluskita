@php
    $recordId = $product?->id ?? 'create';
    $useOld = (string) old('record_id', 'create') === (string) $recordId;
    $prefix = 'product-'.$recordId;
@endphp
<input type="hidden" name="record_id" value="{{ $recordId }}">
<div class="grid gap-4 sm:grid-cols-2">
    @foreach (['name' => ['Nama produk', 255, ''], 'category' => ['Kategori', 100, '']] as $key => [$label, $maxLength, $default])
        <div>
            <label for="{{ $prefix }}-{{ $key }}" class="mb-2 block text-sm font-semibold">{{ $label }}</label>
            <input id="{{ $prefix }}-{{ $key }}" name="{{ $key }}" required maxlength="{{ $maxLength }}"
                value="{{ $useOld ? old($key, $product?->{$key} ?? $default) : $product?->{$key} }}"
                class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
        </div>
    @endforeach
    <div>
        <label for="{{ $prefix }}-unit" class="mb-2 block text-sm font-semibold">Satuan harga / penjualan</label>
        <select id="{{ $prefix }}-unit" name="unit" required class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
            @if (!in_array($useOld ? old('unit', $product?->unit ?? 'pcs') : $product?->unit, ['pcs', 'lusin'], true))
                <option value="" disabled selected>Pilih satuan baru dan periksa kembali harga</option>
            @endif
            @foreach (['pcs' => 'Per pcs — bisa dibeli pcs atau lusin', 'lusin' => 'Per lusin — tidak dijual eceran'] as $value => $label)
                <option value="{{ $value }}" @selected(($useOld ? old('unit', $product?->unit ?? 'pcs') : $product?->unit) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($product && !in_array($product->unit, ['pcs', 'lusin'], true))
            <p class="mt-2 text-xs text-amber-700">Satuan lama: {{ $product->unit }}. Tentukan ulang harga per pcs/lusin sebelum menyimpan. Harga lama tidak dikonversi otomatis.</p>
        @endif
    </div>
    <div>
        <label for="{{ $prefix }}-price" class="mb-2 block text-sm font-semibold">Harga rupiah per satuan di atas (opsional)</label>
        <input type="number" id="{{ $prefix }}-price" name="price" min="0" max="1000000000" step="1"
            value="{{ $useOld ? old('price', $product?->price) : $product?->price }}" placeholder="Kosongkan jika harga belum tersedia"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
    </div>
    <div>
        <label for="{{ $prefix }}-stock" class="mb-2 block text-sm font-semibold">Stok fisik total (pcs)</label>
        <input id="{{ $prefix }}-stock" type="number" name="stock" required min="0" max="10000000" step="1"
            value="{{ $useOld ? old('stock', $product?->stock ?? 0) : $product?->stock }}" class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
        <input type="hidden" name="stock_version" value="{{ $product?->stock_version ?? 0 }}">
        <p class="mt-2 text-xs leading-6 text-gray-500">Selalu hitung dalam pcs: 1 lusin = 12 pcs. Termasuk {{ $product?->reserved_stock ?? 0 }} pcs yang ditahan untuk pembayaran; tersedia {{ $product?->availableStock() ?? 0 }} pcs.</p>
    </div>
</div>
<div>
    <label for="{{ $prefix }}-image" class="mb-2 block text-sm font-semibold">Foto produk {{ $product ? '(opsional jika tidak diganti)' : '' }}</label>
    <input type="file" id="{{ $prefix }}-image" name="image" accept="image/png,image/jpeg,image/webp" @required(! $product)
        class="w-full rounded-lg border border-gray-200 p-3 text-sm">
    <p class="mt-2 text-xs leading-6 text-gray-500">PNG, JPG, JPEG, WebP. Maksimal 5 MB / 4096 × 4096 piksel. Otomatis menjadi WebP maksimal 1600 piksel.</p>
</div>
<div>
    <label for="{{ $prefix }}-description" class="mb-2 block text-sm font-semibold">Deskripsi singkat</label>
    <textarea id="{{ $prefix }}-description" name="description" required rows="3" maxlength="500"
        class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">{{ $useOld ? old('description', $product?->description) : $product?->description }}</textarea>
</div>
<div>
    <label for="{{ $prefix }}-detail" class="mb-2 block text-sm font-semibold">Detail produk (opsional)</label>
    <textarea id="{{ $prefix }}-detail" name="detail" rows="4" maxlength="10000"
        class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">{{ $useOld ? old('detail', $product?->detail) : $product?->detail }}</textarea>
</div>
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="{{ $prefix }}-featured" class="mb-2 block text-sm font-semibold">Posisi produk unggulan</label>
        <select id="{{ $prefix }}-featured" name="featured_position" class="w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm">
            <option value="">Katalog biasa</option>
            @foreach ([1, 2, 3] as $position)
                <option value="{{ $position }}" @selected((int) ($useOld ? old('featured_position', $product?->featured_position) : $product?->featured_position) === $position)>Unggulan {{ $position }} — tampil di awal</option>
            @endforeach
        </select>
        <p class="mt-2 text-xs leading-6 text-gray-500">Maksimal 3 produk unggulan. Jika slot sudah terisi, produk sebelumnya dipindahkan ke katalog biasa, bukan dihapus.</p>
    </div>
    <div>
        <label for="{{ $prefix }}-order" class="mb-2 block text-sm font-semibold">Nomor urut katalog</label>
        <input type="number" id="{{ $prefix }}-order" name="sort_order" required min="0" max="100000"
            value="{{ $useOld ? old('sort_order', $product?->sort_order ?? 0) : $product?->sort_order }}"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
        <p class="mt-2 text-xs leading-6 text-gray-500">Angka lebih kecil tampil lebih dulu setelah produk unggulan.</p>
    </div>
</div>
<input type="hidden" name="is_active" value="0">
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" class="accent-green-700"
        @checked($useOld ? old('is_active', $product?->is_active ?? true) : $product?->is_active)>
    Tampilkan di /product (produk nonaktif otomatis keluar dari unggulan)
</label>
<p data-form-feedback role="status" class="text-sm"></p>
