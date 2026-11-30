@extends('layouts.admin')
@section('title', 'Auto Slider | SIKLUSKITA')
@section('page-title', 'Auto Slider')

@section('main')
    <section data-content-manager data-resource="sliders">
        <h1 class="text-2xl font-bold text-[#005322]">Auto Slider</h1>
        <p class="mt-2 text-sm text-gray-500">Kelola banner Home. Gambar dikonversi ke WebP dan perubahan tampil otomatis.</p>
        <p data-realtime-status role="status" class="mt-3 text-xs text-gray-500">Menghubungkan pembaruan otomatis...</p>
        <p data-manager-feedback role="status" class="mt-3 text-sm text-green-800"></p>
        <p data-update-notice role="status" class="mt-3 hidden rounded-lg bg-green-100 p-3 text-sm text-green-800">
            Data baru tersedia. Tutup dialog untuk memperbarui daftar tanpa mengganggu perubahan Anda.
        </p>
        @if ($errors->any())
            <div role="alert" class="my-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="my-6 rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
            <h2 class="mb-5 text-lg font-bold text-[#005322]">Tambah slider</h2>
            <form action="{{ route('admin.auto-sliders.store') }}" method="POST" enctype="multipart/form-data"
                data-async-form data-reset-on-success class="space-y-4">
                @csrf
                @include('admin.auto-sliders.fields', ['slider' => null])
                <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Upload &amp; simpan</button>
            </form>
        </div>

        <div id="admin-sliders-content" data-manager-fragment>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-4">Gambar</th>
                            <th class="px-5 py-4">Judul</th>
                            <th class="px-5 py-4">Urutan / Status</th>
                            <th class="px-5 py-4">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($autoSliders as $slider)
                            <tr>
                                <td class="px-5 py-4">
                                    <img src="{{ Storage::disk('public')->url($slider->image) }}" alt="{{ $slider->title }}"
                                        loading="lazy" class="aspect-[16/6] w-40 rounded-lg object-cover">
                                </td>
                                <td class="max-w-sm break-words px-5 py-4 font-semibold">{{ $slider->title }}</td>
                                <td class="px-5 py-4">
                                    <p>{{ $slider->sort_order }}</p>
                                    <p class="mt-1 text-xs {{ $slider->is_active ? 'text-green-700' : 'text-gray-500' }}">{{ $slider->is_active ? 'Aktif' : 'Nonaktif' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <button type="button" onclick="document.getElementById('slider-{{ $slider->id }}').showModal()"
                                        class="rounded-lg bg-green-50 px-3 py-2 font-semibold text-green-800">Kelola</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">Belum ada slider.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $autoSliders->links() }}</div>
            </div>

            @foreach ($autoSliders as $slider)
                <dialog id="slider-{{ $slider->id }}" aria-labelledby="slider-heading-{{ $slider->id }}"
                    @if ($errors->any() && (string) old('record_id') === (string) $slider->id) data-open-on-load @endif
                    class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50">
                    <div class="mb-5 flex items-center justify-between gap-4">
                        <h2 id="slider-heading-{{ $slider->id }}" class="text-lg font-bold text-[#005322]">Edit slider</h2>
                        <button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup dialog" class="text-2xl">&times;</button>
                    </div>
                    <form action="{{ route('admin.auto-sliders.update', $slider) }}" method="POST" enctype="multipart/form-data"
                        data-async-form class="space-y-4">
                        @csrf
                        @method('PUT')
                        @include('admin.auto-sliders.fields', ['slider' => $slider])
                        <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Simpan perubahan</button>
                    </form>
                    @can('delete', $slider)
                        <form action="{{ route('admin.auto-sliders.destroy', $slider) }}" method="POST" data-async-form
                            data-confirm="Hapus slider dan gambarnya?" class="mt-5 border-t border-gray-100 pt-5">
                            @csrf
                            @method('DELETE')
                            <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                            <button class="rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-50">Hapus slider</button>
                        </form>
                    @endcan
                </dialog>
            @endforeach
        </div>
    </section>
@endsection
