<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#193e2d">
    <meta name="description" content="@yield('description', 'SiklusKita menghubungkan pengelolaan sampah rumah tangga, kerja sama perusahaan, dan produk hasil daur ulang.')">
    <title>@yield('title', 'SIKLUSKITA')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-shell flex min-h-screen flex-col">
    <a href="#main-content" class="sk-skip">Lewati ke konten utama</a>
    @auth
        <div id="account-notifications" data-user-id="{{ auth()->id() }}" data-url="{{ route('account.notifications.index') }}">
            @include('components.account-alert')
        </div>
    @endauth

    <header class="sk-header">
        <div class="sk-wrap sk-header-inner">
            <a href="{{ url('/') }}" class="sk-brand" aria-label="SiklusKita — beranda">
                <img src="{{ asset('assets/image/logo.webp') }}" alt="" width="43" height="43">
                <span><strong>SIKLUSKITA</strong><small>BERI NILAI. LANJUTKAN SIKLUS.</small></span>
            </a>
            <button type="button" id="menuToggle" aria-label="Buka menu navigasi" aria-controls="navbarMenu" aria-expanded="false" class="sk-menu-toggle lg:hidden">
                <span aria-hidden="true">&#9776;</span>
            </button>
            <div id="navbarMenu" class="sk-navigation hidden lg:flex">
                <nav class="sk-nav-links" aria-label="Navigasi utama">
                    @foreach (['/' => 'Home', 'about' => 'About Us', 'service' => 'Service', 'product' => 'Product'] as $path => $label)
                        <a href="{{ url($path) }}" @if(request()->is($path)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                @guest
                    <div class="sk-account-actions">
                        <a href="{{ route('login') }}" class="py-3">Masuk</a>
                        <a href="{{ route('register') }}" class="sk-button">Mulai bersama <span aria-hidden="true">↗</span></a>
                    </div>
                @endguest
                @auth
                    <div class="relative" id="profileDropdown">
                        <button type="button" id="profileToggle" aria-label="Buka menu akun" aria-controls="profileMenu" aria-expanded="false" class="sk-profile-toggle">
                            <span class="sk-avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                            <span class="max-w-32 truncate">{{ auth()->user()->name }}</span>
                            <span aria-hidden="true">⌄</span>
                        </button>
                        <div id="profileMenu" class="sk-profile-menu absolute right-0 top-full z-50 mt-3 hidden w-72 max-w-[calc(100vw-3rem)]">
                            <div class="border-b border-[#d9dfd2] px-[18px] py-4">
                                <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                                <p class="mt-1 truncate text-xs text-[#626c60]">{{ auth()->user()->email }}</p>
                            </div>
                            @can('viewAny', \App\Models\CompanyRequest::class)
                                <a class="sk-profile-link" href="{{ auth()->user()->can('manage', \App\Models\CompanyRequest::class) ? route('admin.company-requests.index') : route('company-requests.index') }}">Pengajuan perusahaan <span aria-hidden="true">↗</span></a>
                            @endcan
                            <a class="sk-profile-link" href="{{ auth()->user()->can('manage', \App\Models\Subscription::class) ? route('admin.subscriptions.index') : route('subscriptions.index') }}">Langganan saya <span aria-hidden="true">↗</span></a>
                            <a class="sk-profile-link" href="{{ auth()->user()->can('manage', \App\Models\Payment::class) ? route('admin.payments.index') : route('payments.index') }}">Pembayaran &amp; tagihan <span aria-hidden="true">↗</span></a>
                            <div class="border-t border-[#d9dfd2]">
                                <a class="sk-profile-link" href="{{ route('history') }}">History <span class="text-[10px] text-[#626c60]">Dalam pembangunan</span></a>
                                <a class="sk-profile-link" href="{{ route('redeem') }}">Redeem <span class="text-[10px] text-[#626c60]">Dalam pembangunan</span></a>
                                <a class="sk-profile-link" href="{{ route('coupons') }}">Coupons <span class="text-[10px] text-[#626c60]">Dalam pembangunan</span></a>
                            </div>
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-[#d9dfd2]">
                                @csrf
                                <button type="submit" class="sk-profile-link w-full text-left text-red-700">Keluar <span aria-hidden="true">↗</span></button>
                            </form>
                        </div>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="w-full flex-1">
        @yield('main')
    </main>

    <footer class="sk-footer">
        <div class="sk-wrap">
            <div class="sk-footer-top">
                <div>
                    <p class="sk-eyebrow text-[#dce9b6]">Langkah kecil, bersama-sama.</p>
                    <h2 class="sk-footer-title">Yang kita pilah hari ini,<br>berarti untuk <em>esok.</em></h2>
                    <a href="{{ url('/service') }}#household-plans" class="sk-button sk-button--light mt-7">Temukan layananmu <span class="sk-arrow" aria-hidden="true">↗</span></a>
                </div>
                <div class="sk-footer-links">
                    <nav aria-label="Jelajahi SiklusKita">
                        <h3>Kenali SiklusKita</h3>
                        <a href="{{ url('/about') }}">Cerita &amp; tujuan kami</a>
                        <a href="{{ url('/service') }}">Layanan rumah tangga</a>
                        <a href="{{ url('/service') }}#corporate-plans">Kerja sama perusahaan</a>
                        <a href="{{ route('products.index') }}">Produk daur ulang</a>
                    </nav>
                    <nav aria-label="Mulai menggunakan SiklusKita">
                        <h3>Ambil bagian</h3>
                        <a href="{{ auth()->check() ? route('payments.index') : route('register') }}">{{ auth()->check() ? 'Pembayaran & tagihan' : 'Buat akun' }}</a>
                        <a href="{{ route('company-requests.create') }}">Ajukan kebutuhan perusahaan</a>
                        <a href="{{ url('/service') }}#faq">Pertanyaan umum</a>
                        @guest<a href="{{ route('login') }}">Masuk ke akun</a>@endguest
                    </nav>
                </div>
            </div>
            <div class="sk-footer-bottom">
                <a href="{{ url('/') }}" class="text-sm font-semibold tracking-tight text-[#f7f6f0]">SIKLUSKITA<span class="ml-2 text-[#dce9b6]" aria-hidden="true">↻</span></a>
                <p>Rumah tangga. Tempat kerja. Siklus yang lebih baik.</p>
                <p>&copy; {{ date('Y') }} SiklusKita · By Felix</p>
            </div>
        </div>
    </footer>
</body>
</html>
