<div id="site-announcements" data-public-content data-resource="announcements"
    data-url="{{ route('content.show', ['section' => 'announcements', 'page' => $page]) }}" aria-live="polite">
    @if ($announcements->isNotEmpty())
        <section class="sk-wrap sk-announcements" aria-label="Pengumuman SiklusKita">
            @foreach ($announcements as $announcement)
                <article class="sk-notice">
                    <span class="sk-notice-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="m3 11 19-5v12L3 13v-2Z"/><path d="m7 14 2 7h4l-2-6"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-5 gap-y-1">
                            <h2 class="break-words text-sm font-semibold">{{ $announcement->title }}</h2>
                            <time datetime="{{ $announcement->published_at->toDateString() }}" class="shrink-0 text-[10px] text-[#626c60]">{{ $announcement->published_at->format('d M Y') }}</time>
                        </div>
                        <p class="mt-1 whitespace-pre-line break-words text-xs leading-6">{{ $announcement->content }}</p>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
</div>
