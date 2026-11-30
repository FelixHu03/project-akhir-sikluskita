@extends('layouts.admin')
@section('title', 'Sponsors | SIKLUSKITA')
@section('page-title', 'Sponsors')
@section('main')
    <section data-content-manager data-resource="sponsors">
        <h1 class="text-2xl font-bold text-[#005322]">Sponsors</h1>
        <p class="mt-2 text-sm text-gray-500">Logo otomatis menjadi WebP. Perubahan tampil real-time di website.</p>
        @include('components.realtime-feedback')
        <div class="my-6 rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="mb-5 text-lg font-bold text-[#005322]">Tambah sponsor</h2>
            <form action="{{ route('admin.sponsors.store') }}" method="POST" enctype="multipart/form-data"
                data-async-form data-reset-on-success class="space-y-4">
                @csrf
                @include('admin.sponsors.fields', ['sponsor' => null])
                <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Simpan sponsor</button>
            </form>
        </div>
        <div id="admin-sponsors-content" data-manager-fragment>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr><th class="px-5 py-4">Logo / Nama</th><th class="px-5 py-4">Urutan</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Tindakan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($sponsors as $sponsor)
                            <tr>
                                <td class="px-5 py-4">
                                    <img src="{{ Storage::disk('public')->url($sponsor->logo) }}" alt="{{ $sponsor->name }}" loading="lazy" class="mb-2 h-14 w-36 object-contain">
                                    {{ $sponsor->name }}
                                </td>
                                <td class="px-5 py-4">{{ $sponsor->sort_order }}</td>
                                <td class="px-5 py-4">{{ $sponsor->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-5 py-4">
                                    <button type="button" onclick="document.getElementById('sponsor-{{ $sponsor->id }}').showModal()" class="rounded-lg bg-green-50 px-3 py-2 font-semibold text-green-800">Kelola</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">Belum ada sponsor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $sponsors->links() }}</div>
            </div>
            @foreach ($sponsors as $sponsor)
                <dialog id="sponsor-{{ $sponsor->id }}" aria-label="Edit sponsor"
                    @if ($errors->any() && (string) old('record_id') === (string) $sponsor->id) data-open-on-load @endif
                    class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50">
                    <div class="mb-5 flex justify-between"><h2 class="text-lg font-bold text-[#005322]">Edit sponsor</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup dialog" class="text-2xl">&times;</button></div>
                    <form action="{{ route('admin.sponsors.update', $sponsor) }}" method="POST" enctype="multipart/form-data" data-async-form class="space-y-4">
                        @csrf @method('PUT')
                        @include('admin.sponsors.fields', ['sponsor' => $sponsor])
                        <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Simpan perubahan</button>
                    </form>
                    @can('delete', $sponsor)
                        <form action="{{ route('admin.sponsors.destroy', $sponsor) }}" method="POST" data-async-form data-confirm="Hapus sponsor beserta logonya?" class="mt-5 border-t pt-5">
                            @csrf @method('DELETE')
                            <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                            <button class="rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-700">Hapus sponsor</button>
                        </form>
                    @endcan
                </dialog>
            @endforeach
        </div>
    </section>
@endsection
