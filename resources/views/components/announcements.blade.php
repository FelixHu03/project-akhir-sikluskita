<div id="site-announcements" data-public-content data-resource="announcements"
    data-url="{{ route('content.show', ['section' => 'announcements', 'announcement_page' => $announcements->currentPage()]) }}" aria-live="polite">

    @if ($announcements->isNotEmpty())

        <section id="announcements" class="sk-wrap scroll-mt-24 py-8 md:py-12" aria-label="Pengumuman SiklusKita">

            {{-- Section Heading --}}
            <div class="mb-8 text-center">

                <span class="text-xs font-semibold uppercase
                tracking-[0.2em] text-[#52815d]">
                    Latest Information
                </span>

                <h2 class="mt-2 text-2xl font-bold
                text-[#005322] md:text-3xl">
                    Announcements
                </h2>

                <p class="mt-2 text-sm text-gray-500">
                    Stay updated with the latest news and
                    announcements from SiklusKita.
                </p>

            </div>

            {{-- Announcement Grid --}}
            <div class="grid grid-cols-1 gap-4
            sm:grid-cols-2 lg:grid-cols-3 md:gap-6">

                @foreach ($announcements as $announcement)
                    <article
                        class="group flex h-full min-w-0
                    flex-col overflow-hidden rounded-2xl
                    border border-[#dce7dd] bg-white shadow-sm
                    transition-all duration-300 hover:-translate-y-1
                    hover:shadow-lg">

                        {{-- Media --}}
                        <div class="relative aspect-video
                        overflow-hidden bg-[#e8f1e8]">

                            @if ($announcement->image)
                                <a href="{{ asset('storage/' . $announcement->image) }}" target="_blank"
                                    rel="noopener noreferrer" class="block h-full w-full">

                                    <img src="{{ asset('storage/' . $announcement->image) }}"
                                        alt="{{ $announcement->title }}" loading="lazy"
                                        class="h-full w-full object-cover
                                    transition-transform duration-500
                                    group-hover:scale-105">

                                </a>
                            @elseif ($announcement->video)
                                <video src="{{ asset('storage/' . $announcement->video) }}" controls playsinline
                                    preload="metadata" class="h-full w-full bg-black object-contain">

                                    Browser Anda tidak mendukung video.

                                </video>
                            @elseif ($announcement->youtube_video_id)
                                @include('components.announcement-youtube', ['announcement' => $announcement])
                            @else
                                {{-- Default Icon --}}
                                <div
                                    class="flex h-full w-full
                                items-center justify-center">

                                    <div
                                        class="flex h-16 w-16 items-center
                                    justify-center rounded-full
                                    bg-[#d7e8d9] text-[#52815d]">

                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                            stroke-linejoin="round" class="h-8 w-8">

                                            <path d="m3 11 19-5v12L3 13v-2Z" />
                                            <path d="m7 14 2 7h4l-2-6" />

                                        </svg>

                                    </div>

                                </div>
                            @endif

                        </div>

                        {{-- Card Content --}}
                        <div class="flex flex-1 flex-col p-4 md:p-5">

                            {{-- Published Date --}}
                            @if ($announcement->published_at)
                                <div
                                    class="mb-3 flex items-center
                                gap-2 text-[11px] text-gray-500">

                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round" class="h-4 w-4">

                                        <rect x="3" y="5" width="18" height="16" rx="2" />

                                        <path d="M16 3v4M8 3v4M3 10h18" />

                                    </svg>

                                    <time datetime="{{ $announcement->published_at->toDateString() }}">

                                        {{ $announcement->published_at->format('d M Y') }}

                                    </time>

                                </div>
                            @endif

                            {{-- Title --}}
                            <h3
                                class="break-words text-base
                            font-bold leading-snug text-[#005322]">

                                {{ $announcement->title }}

                            </h3>

                            {{-- Content --}}
                            <p
                                class="mt-3 whitespace-pre-line
                            break-words text-sm leading-6 text-gray-600">

                                {{ $announcement->content }}

                            </p>

                            {{-- Additional Video --}}
                            @if ($announcement->image && $announcement->video)
                                <div class="mt-4 overflow-hidden
                                rounded-lg bg-black">

                                    <video src="{{ asset('storage/' . $announcement->video) }}" controls playsinline
                                        preload="none" class="aspect-video w-full object-contain">

                                    </video>

                                </div>
                            @endif

                            {{-- YouTube tambahan jika slot atas sudah terisi gambar/video --}}
                            @if ($announcement->youtube_video_id && ($announcement->image || $announcement->video))
                                <div class="mt-4 aspect-video overflow-hidden rounded-lg">
                                    @include('components.announcement-youtube', ['announcement' => $announcement])
                                </div>
                            @endif

                        </div>

                    </article>
                @endforeach

            </div>

            {{-- Pagination --}}
            @if ($announcements->hasPages())
                <div class="mt-8">

                    {{ $announcements->links('components.announcement-pagination') }}

                </div>
            @endif

        </section>

    @endif

</div>
