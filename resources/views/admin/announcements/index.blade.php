@extends('layouts.admin')
@section('title', 'Announcements | SIKLUSKITA')
@section('page-title', 'Announcements')

@section('main')
    <section data-content-manager data-resource="announcements">
        <h1 class="text-2xl font-bold text-[#005322]">Announcements</h1>
        <p class="mt-2 text-sm text-gray-500">Kelola pengumuman beserta gambar dan videonya. Pengumuman aktif tampil otomatis di halaman Home, tepat di bawah bagian "Pilah dari sumbernya".</p>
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
            <h2 class="mb-5 text-lg font-bold text-[#005322]">Buat pengumuman</h2>
            <form action="{{ route('admin.announcements.store') }}" method="POST" data-async-form data-reset-on-success class="space-y-4" enctype="multipart/form-data">
                @csrf
                @include('admin.announcements.fields', ['announcement' => null])
                <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Simpan pengumuman</button>
            </form>
        </div>

        <div id="admin-announcements-content" data-manager-fragment>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-4">Pengumuman</th>
                            <th class="px-5 py-4">Media</th>
                            <th class="px-5 py-4">Status / Jadwal</th>
                            <th class="px-5 py-4">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($announcements as $announcement)
                            <tr>
                                <td class="max-w-sm px-5 py-4">
                                    <p class="font-semibold">{{ $announcement->title }}</p>
                                    <p class="mt-1 line-clamp-2 break-words text-gray-500">{{ $announcement->content }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        @if ($announcement->image)
                                            <img src="{{ asset('storage/'.$announcement->image) }}" alt="" loading="lazy"
                                                class="h-12 w-20 rounded-md border border-gray-200 object-cover">
                                        @endif
                                        @if ($announcement->video)
                                            <span class="rounded-md bg-gray-900 px-2 py-1 text-xs font-semibold text-white">Video</span>
                                        @endif
                                        @if ($announcement->youtube_video_id)
                                            <a href="{{ $announcement->youtube_url }}" target="_blank" rel="noopener noreferrer"
                                                class="rounded-md bg-red-600 px-2 py-1 text-xs font-semibold text-white">YouTube</a>
                                        @endif
                                        @unless ($announcement->image || $announcement->video || $announcement->youtube_video_id)
                                            <span class="text-xs text-gray-400">Tanpa media</span>
                                        @endunless
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="{{ $announcement->is_active ? 'text-green-700' : 'text-gray-500' }}">
                                        {{ ! $announcement->is_active ? 'Nonaktif' : ($announcement->published_at?->isFuture() ? 'Terjadwal' : 'Aktif') }}
                                    </span>
                                    <p class="mt-1 text-xs text-gray-500">{{ $announcement->published_at?->format('d M Y H:i') ?? 'Belum diterbitkan' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <button type="button" onclick="document.getElementById('announcement-{{ $announcement->id }}').showModal()"
                                        class="rounded-lg bg-green-50 px-3 py-2 font-semibold text-green-800">Kelola</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">Belum ada pengumuman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="border-t border-gray-100 p-4">{{ $announcements->links() }}</div>
            </div>

            @foreach ($announcements as $announcement)
                <dialog id="announcement-{{ $announcement->id }}" aria-labelledby="announcement-heading-{{ $announcement->id }}"
                    @if ($errors->any() && (string) old('record_id') === (string) $announcement->id) data-open-on-load @endif
                    class="fixed inset-0 m-auto max-h-[90vh] w-[92%] max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl backdrop:bg-black/50">
                    <div class="mb-5 flex items-center justify-between gap-4">
                        <h2 id="announcement-heading-{{ $announcement->id }}" class="text-lg font-bold text-[#005322]">Edit pengumuman</h2>
                        <button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup dialog" class="text-2xl">&times;</button>
                    </div>
                    <form action="{{ route('admin.announcements.update', $announcement) }}" method="POST" data-async-form class="space-y-4" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @include('admin.announcements.fields', ['announcement' => $announcement])
                        <button class="rounded-lg bg-[#005322] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">Simpan perubahan</button>
                    </form>
                    @can('delete', $announcement)
                        <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST" data-async-form
                            data-confirm="Hapus pengumuman ini?" class="mt-5 border-t border-gray-100 pt-5">
                            @csrf
                            @method('DELETE')
                            <p data-form-feedback role="status" class="mb-3 text-sm"></p>
                            <button class="rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-50">Hapus pengumuman</button>
                        </form>
                    @endcan
                </dialog>
            @endforeach
        </div>
    </section>
@endsection
