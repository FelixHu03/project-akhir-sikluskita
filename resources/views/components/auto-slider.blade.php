@php

    $autoSliders = \App\Models\AutoSlider::query()
        ->where('is_active', true)
        ->orderBy('sort_order', 'asc')
        ->orderBy('id', 'asc')
        ->get();

@endphp

{{-- auto slider --}}
<div id="site-sliders" data-public-content data-resource="sliders"
    data-url="{{ route('content.show', ['section' => 'sliders']) }}">
@if ($autoSliders->isNotEmpty())

    <section class="bg-[#f3f7f4] px-5 py-8 md:px-10">

        <div id="homeCarousel"
            class="relative mx-auto aspect-[16/6] w-full max-w-[850px] overflow-hidden bg-gray-200"
            aria-label="SIKLUSKITA Auto Slider">

            {{-- Dynamic Slides --}}
            @foreach ($autoSliders as $slider)
                <div
                    class="carousel-slide absolute inset-0 transition-opacity duration-700 {{ $loop->first ? 'opacity-100' : 'opacity-0 pointer-events-none' }}"
                    aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                    @if (!$loop->first) inert @endif>

                    @php
                        $hasLink = filled($slider->link)
                            && filter_var($slider->link, FILTER_VALIDATE_URL)
                            && in_array(strtolower(parse_url($slider->link, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true);
                    @endphp

                    @if ($hasLink)
                        <a href="{{ $slider->link }}" class="block h-full w-full">
                    @endif

                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($slider->image) }}"
                        alt="{{ $slider->title }}"
                        class="h-full w-full object-cover">

                    @if ($hasLink)
                        </a>
                    @endif

                </div>
            @endforeach

            {{-- Controls are only needed when there are multiple slides --}}
            @if ($autoSliders->count() > 1)

                {{-- Previous Button --}}
                <button type="button" id="carouselPrev" aria-label="Previous slide"
                    class="absolute left-3 top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-xl text-white transition hover:bg-black/70 md:h-11 md:w-11">
                    &#10094;
                </button>

                {{-- Next Button --}}
                <button type="button" id="carouselNext" aria-label="Next slide"
                    class="absolute right-3 top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-xl text-white transition hover:bg-black/70 md:h-11 md:w-11">
                    &#10095;
                </button>

                {{-- Dynamic Indicators --}}
                <div class="absolute bottom-3 left-1/2 z-10 flex -translate-x-1/2 gap-2">

                    @foreach ($autoSliders as $slider)
                        <button type="button"
                            class="carousel-indicator h-2.5 rounded-full transition-all duration-300 {{ $loop->first ? 'w-7 bg-white' : 'w-2.5 bg-white/50' }}"
                            data-slide="{{ $loop->index }}"
                            aria-label="Go to slide {{ $loop->iteration }}"
                            aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>
                    @endforeach

                </div>

            @endif

        </div>

    </section>

@endif
</div>
