
@auth

    @php
        $notification = auth()->user()
            ->unreadNotifications()
            ->where(
                'type',
                \App\Notifications\AccountStatusNotification::class
            )
            ->latest()
            ->first();
    @endphp

    @if ($notification)

        @php
            $approved = $notification->data['status'] === 'approved';
        @endphp

        <div class="fixed bottom-4 left-4 right-4 z-[100]
            rounded-2xl border border-gray-100 bg-white p-6 shadow-2xl
            sm:left-auto sm:w-[380px]">

            {{-- Status Icon --}}
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full
                {{ $approved
                    ? 'bg-green-100 text-green-600'
                    : 'bg-red-100 text-red-600' }}">

                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="h-9 w-9">

                    @if ($approved)

                        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
                        <path d="m9 12 2 2 4-4"/>

                    @else

                        <circle cx="12" cy="12" r="10"/>
                        <path d="m9 9 6 6m0-6-6 6"/>

                    @endif

                </svg>

            </div>

            {{-- Notification Title --}}
            <h2 class="mt-5 text-center text-xl font-bold
                {{ $approved ? 'text-[#005322]' : 'text-red-700' }}">

                {{ $notification->data['title'] }}

            </h2>

            {{-- Notification Message --}}
            <p role="status"
                class="mt-3 text-center text-sm leading-relaxed text-gray-500">

                {{ $notification->data['message'] }}

            </p>

            {{-- Rejection Reason --}}
            @if (!$approved && !empty($notification->data['reason']))

                <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">

                    <p class="font-semibold">Rejection Reason:</p>

                    <p class="mt-1 break-words">
                        {{ $notification->data['reason'] }}
                    </p>

                </div>

            @endif

            {{-- Buttons --}}
            <form method="POST"
                action="{{ route('account.notifications.read', $notification->id) }}"
                class="mt-6 space-y-2">

                @csrf

                @if ($approved)

                    <button type="submit"
                        name="continue"
                        value="1"
                        class="w-full rounded-lg bg-[#005322] px-4 py-3
                        text-sm font-semibold text-white hover:bg-green-800">

                        Continue to Services

                    </button>

                @endif

                <button type="submit"
                    class="w-full rounded-lg px-4 py-2 text-sm font-medium
                    text-gray-500 hover:bg-gray-50">

                    Dismiss Notification

                </button>

            </form>

        </div>

    @endif

@endauth
