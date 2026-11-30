<dialog id="confirm-account-modal" aria-labelledby="confirm-account-title"
    class="fixed inset-0 z-[110] m-auto w-[92%] max-w-md
    overflow-hidden rounded-2xl bg-white p-6 shadow-2xl
    backdrop:bg-black/50">

    {{-- Close Button --}}
    <button type="button" id="confirm-account-close" aria-label="Close confirmation"
        class="absolute right-4 top-3 text-2xl
        text-gray-400 transition hover:text-gray-700">

        &times;

    </button>

    {{-- Status Icon --}}
    <div id="confirm-account-icon"
        class="mx-auto flex h-20 w-20 items-center
        justify-center rounded-full bg-green-100 text-green-600">

        <svg id="confirm-approve-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10">

            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" />
            <path d="m9 12 2 2 4-4" />

        </svg>

        <svg id="confirm-reject-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
            class="hidden h-10 w-10">

            <circle cx="12" cy="12" r="10" />
            <path d="m9 9 6 6m0-6-6 6" />

        </svg>

    </div>

    {{-- Title --}}
    <h2 id="confirm-account-title" class="mt-5 text-center text-2xl font-bold text-gray-800">

        Approve Account?

    </h2>

    {{-- Description --}}
    <p id="confirm-account-description" class="mt-3 text-center text-sm leading-relaxed text-gray-500">

        Are you sure you want to approve this account?

    </p>

    {{-- User Information --}}
    <div class="mt-5 rounded-xl border border-gray-100 bg-gray-50 p-4">

        <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
            User Account
        </p>

        <p id="confirm-account-name" class="mt-1 break-words font-semibold text-gray-800">
        </p>

        <div
            class="mt-2 inline-flex rounded-full
            bg-yellow-100 px-3 py-1 text-xs font-medium text-yellow-700">

            Pending

        </div>

    </div>

    {{-- Notification Information --}}
    <div class="mt-4 flex items-start gap-2 text-xs
        leading-relaxed text-gray-500">

        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="1.8" class="h-4 w-4 shrink-0">

            <circle cx="12" cy="12" r="10" />
            <path d="M12 11v5M12 7h.01" />

        </svg>

        <p>
            The user will receive a notification regarding
            this decision.
        </p>

    </div>

    {{-- Action Buttons --}}
    <div class="mt-6 grid grid-cols-2 gap-3">

        <button type="button" id="confirm-account-cancel" autofocus
            class="rounded-xl border border-gray-200 px-4 py-3
            text-sm font-semibold text-gray-600
            transition hover:bg-gray-100">

            Cancel

        </button>

        <button type="button" id="confirm-account-submit"
            class="rounded-xl bg-[#005322] px-4 py-3
            text-sm font-semibold text-white transition
            hover:bg-green-800">

            Yes, Approve

        </button>

    </div>

</dialog>
