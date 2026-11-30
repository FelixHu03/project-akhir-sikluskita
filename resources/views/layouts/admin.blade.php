<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin | SIKLUSKITA')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="bg-[#f3f7f4] text-gray-800">
    @include('admin.components.alert')
    <div class="min-h-screen md:flex">

        {{-- Sidebar --}}
        @include('admin.components.sidebar')

        {{-- Main Content --}}
        <div class="min-w-0 flex-1">

            {{-- Navbar --}}
            @include('admin.components.navbar')

            {{-- Page Content --}}
            <main class="p-4 md:p-8">

                @if (session('success'))
                    <div class="mb-5 rounded-lg border border-green-200 bg-green-100 p-4 text-green-800">

                        {{ session('success') }}

                    </div>
                @endif

                @yield('main')

            </main>

        </div>

    </div>

    @stack('scripts')

</body>

</html>
