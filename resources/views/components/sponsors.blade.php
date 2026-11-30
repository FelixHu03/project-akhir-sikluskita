
@php
    $sponsors = \App\Models\Sponsor::query()
        ->where('is_active', true)
        ->orderBy('sort_order', 'asc')
        ->orderBy('id', 'asc')
        ->get();

    $repeatCount = $sponsors->isNotEmpty()
        ? max(1, (int) ceil(12 / $sponsors->count()))
        : 0;
@endphp

<div id="site-sponsors" data-public-content data-resource="sponsors"
    data-url="{{ route('content.show', ['section' => 'sponsors']) }}">
@if ($sponsors->isNotEmpty())

    <section class="w-full overflow-hidden bg-[#f3f7f4] py-5">

        <div class="group flex w-max animate-marquee hover:[animation-play-state:paused]">

            {{-- Duplicate sponsor group for seamless marquee --}}
            @for ($i = 0; $i < 2; $i++)

                <div class="flex shrink-0 items-center gap-5 pr-5 md:gap-14 md:pr-14"
                    @if ($i === 1) aria-hidden="true" @endif>

                    @for ($j = 0; $j < $repeatCount; $j++)

                        @foreach ($sponsors as $sponsor)

                            @php
                                $logoUrl = \Illuminate\Support\Facades\Storage::disk('public')
                                    ->url($sponsor->logo);

                                $isDuplicate = $i > 0 || $j > 0;
                                $hasWebsite = filled($sponsor->website)
                                    && filter_var($sponsor->website, FILTER_VALIDATE_URL)
                                    && in_array(strtolower(parse_url($sponsor->website, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true);
                            @endphp

                            <div class="flex h-[55px] w-[150px] shrink-0 items-center justify-center md:h-[65px] md:w-[190px]"
                                @if ($isDuplicate) aria-hidden="true" @endif>

                                @if ($hasWebsite)

                                    <a href="{{ $sponsor->website }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        @if ($isDuplicate) tabindex="-1" @endif
                                        class="flex h-full w-full items-center justify-center">

                                        <img src="{{ $logoUrl }}"
                                            alt="{{ $isDuplicate ? '' : $sponsor->name }}"
                                            class="h-full w-full object-contain p-2">

                                    </a>

                                @else

                                    <img src="{{ $logoUrl }}"
                                        alt="{{ $isDuplicate ? '' : $sponsor->name }}"
                                        class="h-full w-full object-contain p-2">

                                @endif

                            </div>

                        @endforeach

                    @endfor

                </div>

            @endfor

        </div>

    </section>

@endif
</div>
