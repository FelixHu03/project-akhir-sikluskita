
@if ($paginator->hasPages())

    <nav class="flex flex-col items-center gap-4"
        aria-label="Announcement Pagination">

        <div class="flex flex-wrap items-center justify-center gap-2">

            {{-- Previous Page --}}
            @if ($paginator->onFirstPage())

                <span aria-disabled="true"
                    class="flex h-9 w-9 items-center justify-center
                    rounded-lg border border-gray-200 bg-gray-100
                    text-gray-300">

                    &lsaquo;

                </span>

            @else

                <a href="{{ $paginator->previousPageUrl() }}"
                    aria-label="Previous page"
                    rel="prev"
                    class="flex h-9 w-9 items-center justify-center
                    rounded-lg border border-[#dce7dd] bg-white
                    text-[#005322] transition hover:bg-green-50">

                    &lsaquo;

                </a>

            @endif

            {{-- Page Numbers --}}
            @foreach ($elements as $element)

                @if (is_string($element))

                    <span class="px-2 text-sm text-gray-400">
                        {{ $element }}
                    </span>

                @endif

                @if (is_array($element))

                    @foreach ($element as $page => $url)

                        @if ($page == $paginator->currentPage())

                            <span aria-current="page"
                                class="flex h-9 w-9 items-center
                                justify-center rounded-lg
                                bg-[#005322] text-sm
                                font-semibold text-white shadow-sm">

                                {{ $page }}

                            </span>

                        @else

                            <a href="{{ $url }}"
                                class="flex h-9 w-9 items-center
                                justify-center rounded-lg
                                border border-[#dce7dd] bg-white
                                text-sm font-medium text-[#005322]
                                transition hover:bg-green-50">

                                {{ $page }}

                            </a>

                        @endif

                    @endforeach

                @endif

            @endforeach

            {{-- Next Page --}}
            @if ($paginator->hasMorePages())

                <a href="{{ $paginator->nextPageUrl() }}"
                    aria-label="Next page"
                    rel="next"
                    class="flex h-9 w-9 items-center justify-center
                    rounded-lg border border-[#dce7dd] bg-white
                    text-[#005322] transition hover:bg-green-50">

                    &rsaquo;

                </a>

            @else

                <span aria-disabled="true"
                    class="flex h-9 w-9 items-center justify-center
                    rounded-lg border border-gray-200 bg-gray-100
                    text-gray-300">

                    &rsaquo;

                </span>

            @endif

        </div>

        {{-- Pagination Information --}}
        <p class="text-xs text-gray-500">

            Showing
            <span class="font-semibold text-[#005322]">
                {{ $paginator->firstItem() }}
            </span>

            to
            <span class="font-semibold text-[#005322]">
                {{ $paginator->lastItem() }}
            </span>

            of
            <span class="font-semibold text-[#005322]">
                {{ $paginator->total() }}
            </span>

            announcements

        </p>

    </nav>

@endif
