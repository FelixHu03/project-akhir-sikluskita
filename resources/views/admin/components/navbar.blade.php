
<header class="sticky top-0 z-30 flex min-h-[72px] items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3 md:px-8">

    {{-- Page Title --}}
    <div>

        <h2 class="text-lg font-bold text-[#005322] md:text-xl">
            @yield('page-title', 'Dashboard')
        </h2>

    </div>

    {{-- Account --}}
    <div class="flex items-center gap-3 md:gap-5">

        <div class="text-right">

            <p class="text-sm font-semibold text-gray-800">
                {{ auth()->user()->name }}
            </p>

            <p class="text-xs text-gray-500">

                {{ auth()->user()->role === 'super_admin'
                    ? 'Super Admin'
                    : 'Admin' }}

            </p>

        </div>

        {{-- Logout --}}
        <form method="POST" action="{{ route('logout') }}">

            @csrf

            <button type="submit"
                class="rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-100 md:px-4 md:text-sm">

                Logout

            </button>

        </form>

    </div>

</header>
