
@if (session('success') || session('error'))

    @php
        $isSuccess = session()->has('success');
        $message = session('success') ?? session('error');
    @endphp

    <div id="admin-toast"
        role="{{ $isSuccess ? 'status' : 'alert' }}"
        class="fixed right-4 top-4 z-[100] w-[calc(100%-2rem)] max-w-sm
        overflow-hidden rounded-xl border border-gray-100 bg-white
        shadow-xl transition-all duration-300">

        <div class="flex items-start gap-3 p-4">

            {{-- Icon --}}
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full
                {{ $isSuccess
                    ? 'bg-green-100 text-green-600'
                    : 'bg-red-100 text-red-600' }}">

                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="h-6 w-6">

                    @if ($isSuccess)
                        <path d="m5 12 4 4L19 6"/>
                    @else
                        <path d="m6 6 12 12M18 6 6 18"/>
                    @endif

                </svg>

            </div>

            {{-- Message --}}
            <div class="min-w-0 flex-1">

                <h3 class="text-sm font-bold
                    {{ $isSuccess ? 'text-green-700' : 'text-red-700' }}">

                    {{ $isSuccess ? 'Success!' : 'Something went wrong' }}

                </h3>

                <p class="mt-1 break-words text-sm leading-relaxed text-gray-600">

                    {{ $message }}

                </p>

            </div>

            {{-- Close --}}
            <button type="button"
                aria-label="Close notification"
                onclick="document.getElementById('admin-toast').remove()"
                class="text-xl text-gray-400 hover:text-gray-700">

                &times;

            </button>

        </div>

        {{-- Progress Bar --}}
        <div class="h-1
            {{ $isSuccess ? 'bg-green-100' : 'bg-red-100' }}">

            <div id="toast-progress"
                class="h-full w-full
                {{ $isSuccess ? 'bg-green-500' : 'bg-red-500' }}">
            </div>

        </div>

    </div>

    <script>
        (() => {
            const toast = document.getElementById('admin-toast');
            const progress = document.getElementById('toast-progress');

            if (!toast || !progress) return;

            progress.animate(
                [
                    { transform: 'scaleX(1)', transformOrigin: 'left' },
                    { transform: 'scaleX(0)', transformOrigin: 'left' }
                ],
                {
                    duration: 5000,
                    easing: 'linear',
                    fill: 'forwards'
                }
            );

            setTimeout(() => {

                toast.classList.add(
                    'opacity-0',
                    'translate-x-5'
                );

                setTimeout(() => toast.remove(), 300);

            }, 5000);
        })();
    </script>

@endif
