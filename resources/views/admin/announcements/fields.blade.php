
@php
    $recordId = $announcement?->id ?? 'create';
    $useOld = (string) old('record_id', 'create') === (string) $recordId;
    $prefix = 'announcement-'.$recordId;
@endphp

<input type="hidden" name="record_id" value="{{ $recordId }}">

{{-- Judul --}}
<div>
    <label for="{{ $prefix }}-title"
        class="mb-2 block text-sm font-semibold">
        Judul
    </label>

    <input
        id="{{ $prefix }}-title"
        name="title"
        value="{{ $useOld ? old('title', $announcement?->title) : $announcement?->title }}"
        required
        maxlength="255"
        class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">
</div>

{{-- Isi Pengumuman --}}
<div>
    <label for="{{ $prefix }}-content"
        class="mb-2 block text-sm font-semibold">
        Isi pengumuman
    </label>

    <textarea
        id="{{ $prefix }}-content"
        name="content"
        rows="4"
        required
        maxlength="10000"
        class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">{{ $useOld ? old('content', $announcement?->content) : $announcement?->content }}</textarea>
</div>

{{-- Media Pengumuman --}}
<div class="rounded-xl border border-gray-200 bg-gray-50 p-4">

    <h3 class="mb-1 text-sm font-bold text-[#005322]">
        Media Pengumuman
    </h3>

    <p class="mb-4 text-xs text-gray-500">
        Tambahkan gambar, video, atau link YouTube agar pengumuman lebih menarik.
    </p>

    <div class="grid gap-4 sm:grid-cols-2">

        {{-- Upload Gambar --}}
        <div>

            <label for="{{ $prefix }}-image"
                class="mb-2 block text-sm font-semibold">

                Gambar
                <span class="font-normal text-gray-400">
                    (opsional)
                </span>

            </label>

            {{-- Preview Image --}}
            <div
                id="{{ $prefix }}-image-container"
                class="{{ $announcement?->image ? '' : 'hidden' }}
                    mb-3 overflow-hidden rounded-lg border
                    border-gray-200 bg-white">

                <img
                    id="{{ $prefix }}-image-preview"
                    @if ($announcement?->image)
                        src="{{ asset('storage/'.$announcement->image) }}"
                    @endif
                    alt="Preview gambar pengumuman"
                    class="aspect-video w-full object-contain">

            </div>

            {{-- Upload Area --}}
            <label for="{{ $prefix }}-image"
                class="flex min-h-36 cursor-pointer flex-col
                    items-center justify-center gap-2 rounded-xl
                    border-2 border-dashed border-gray-300
                    bg-white p-4 text-center transition
                    hover:border-green-600 hover:bg-green-50">

                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="h-9 w-9 text-green-700">

                    <rect x="3" y="3"
                        width="18" height="18" rx="2"/>

                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <path d="m21 15-5-5L5 21"/>

                </svg>

                <span class="text-sm font-semibold text-[#005322]">

                    {{ $announcement?->image
                        ? 'Ganti gambar'
                        : 'Pilih gambar' }}

                </span>

                <span class="text-xs text-gray-500">
                    JPG, JPEG, PNG, WEBP
                </span>

                <span class="text-xs text-gray-400">
                    Maksimal 5 MB
                </span>

            </label>

            <input
                type="file"
                id="{{ $prefix }}-image"
                name="image"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                data-announcement-media="image"
                data-preview="{{ $prefix }}-image-preview"
                data-container="{{ $prefix }}-image-container"
                data-filename="{{ $prefix }}-image-filename">

            <p id="{{ $prefix }}-image-filename"
                class="mt-2 break-all text-xs text-gray-500">
            </p>

            @if ($announcement?->image)
                <p class="mt-1 text-xs text-gray-500">
                    Kosongkan jika tidak ingin mengganti gambar.
                </p>
            @endif

            @if ($useOld)
                @error('image')
                    <p class="mt-1 text-xs text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            @endif

        </div>

        {{-- Upload Video --}}
        <div>

            <label for="{{ $prefix }}-video"
                class="mb-2 block text-sm font-semibold">

                Video
                <span class="font-normal text-gray-400">
                    (opsional)
                </span>

            </label>

            {{-- Preview Video --}}
            <div
                id="{{ $prefix }}-video-container"
                class="{{ $announcement?->video ? '' : 'hidden' }}
                    mb-3 overflow-hidden rounded-lg bg-black">

                <video
                    id="{{ $prefix }}-video-preview"
                    @if ($announcement?->video)
                        src="{{ asset('storage/'.$announcement->video) }}"
                    @endif
                    controls
                    playsinline
                    preload="none"
                    class="aspect-video w-full object-contain">

                </video>

            </div>

            {{-- Upload Area --}}
            <label for="{{ $prefix }}-video"
                class="flex min-h-36 cursor-pointer flex-col
                    items-center justify-center gap-2 rounded-xl
                    border-2 border-dashed border-gray-300
                    bg-white p-4 text-center transition
                    hover:border-green-600 hover:bg-green-50">

                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="h-9 w-9 text-green-700">

                    <rect x="3" y="4"
                        width="13" height="16" rx="2"/>

                    <path d="m16 10 5-3v10l-5-3"/>

                </svg>

                <span class="text-sm font-semibold text-[#005322]">

                    {{ $announcement?->video
                        ? 'Ganti video'
                        : 'Pilih video' }}

                </span>

                <span class="text-xs text-gray-500">
                    MP4, WEBM
                </span>

                <span class="text-xs text-gray-400">
                    Maksimal 20 MB
                </span>

            </label>

            <input
                type="file"
                id="{{ $prefix }}-video"
                name="video"
                accept="video/mp4,video/webm"
                class="sr-only"
                data-announcement-media="video"
                data-preview="{{ $prefix }}-video-preview"
                data-container="{{ $prefix }}-video-container"
                data-filename="{{ $prefix }}-video-filename">

            <p id="{{ $prefix }}-video-filename"
                class="mt-2 break-all text-xs text-gray-500">
            </p>

            @if ($announcement?->video)
                <p class="mt-1 text-xs text-gray-500">
                    Kosongkan jika tidak ingin mengganti video.
                </p>
            @endif

            @if ($useOld)
                @error('video')
                    <p class="mt-1 text-xs text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            @endif

        </div>

    </div>

    {{-- Link Video YouTube --}}
    <div class="mt-4">

        <label for="{{ $prefix }}-youtube-url"
            class="mb-2 block text-sm font-semibold">

            Link video YouTube
            <span class="font-normal text-gray-400">
                (opsional)
            </span>

        </label>

        <input
            type="url"
            id="{{ $prefix }}-youtube-url"
            name="youtube_url"
            maxlength="255"
            inputmode="url"
            placeholder="https://www.youtube.com/watch?v=..."
            value="{{ $useOld ? old('youtube_url', $announcement?->youtube_url) : $announcement?->youtube_url }}"
            class="w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm">

        <p class="mt-1 text-xs text-gray-500">
            Mendukung link youtube.com/watch, youtu.be, Shorts, dan Live.
            Kosongkan untuk menghapus video YouTube.
        </p>

        @if ($useOld)
            @error('youtube_url')
                <p class="mt-1 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        @endif

    </div>

</div>

{{-- Jadwal Terbit (pengumuman selalu tampil di halaman Home) --}}
<div class="grid gap-4 sm:grid-cols-2">

    <div>

        <label for="{{ $prefix }}-published-at"
            class="mb-2 block text-sm font-semibold">

            Jadwal terbit (opsional)

        </label>

        <input
            type="datetime-local"
            id="{{ $prefix }}-published-at"
            name="published_at"
            value="{{ $useOld
                ? old('published_at', $announcement?->published_at?->format('Y-m-d\TH:i'))
                : $announcement?->published_at?->format('Y-m-d\TH:i') }}"
            class="w-full rounded-lg border border-gray-200 px-4 py-3 text-sm">

        <p class="mt-1 text-xs text-gray-500">
            Zona waktu {{ config('app.timezone') }}.
            Kosongkan untuk terbit sekarang.
        </p>

    </div>

</div>

{{-- Status Pengumuman --}}
<input type="hidden" name="is_active" value="0">

<label class="flex items-center gap-2 text-sm">

    <input
        type="checkbox"
        name="is_active"
        value="1"
        class="accent-green-700"
        @checked(
            $useOld
                ? old('is_active', $announcement?->is_active ?? true)
                : $announcement?->is_active
        )>

    Aktifkan pengumuman

</label>

<p data-form-feedback role="status" class="text-sm"></p>
