{{-- Pemutar YouTube ringan: iframe baru dibuat setelah pratinjau diklik (resources/js/youtube-video.js) --}}
<div class="sk-video-frame h-full" data-youtube-video="{{ $announcement->youtube_video_id }}"
    data-video-title="{{ $announcement->title }}">
    <a href="{{ $announcement->youtube_url }}" target="_blank" rel="noopener noreferrer" data-video-trigger
        class="sk-video-preview" aria-label="Putar video YouTube: {{ $announcement->title }}">
        <img src="https://i.ytimg.com/vi/{{ $announcement->youtube_video_id }}/hqdefault.jpg" alt="" loading="lazy"
            width="480" height="360" referrerpolicy="no-referrer">
        <span class="sk-video-play" aria-hidden="true">
            <svg width="25" height="25" viewBox="0 0 24 24" fill="currentColor">
                <path d="m8 4 12 8-12 8V4Z" />
            </svg>
        </span>
    </a>
</div>
