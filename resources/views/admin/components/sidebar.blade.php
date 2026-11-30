<aside class="w-full shrink-0 bg-[#005322] text-white md:sticky md:top-0 md:h-screen md:w-64 md:overflow-y-auto">

    {{-- Branding --}}
    <div class="border-b border-white/20 px-6 py-7">

        <h1 class="text-2xl font-bold">
            SIKLUSKITA
        </h1>

        <p class="mt-1 text-xs text-green-200">
            Management Dashboard
        </p>

    </div>

    {{-- Navigation --}}
    <nav class="space-y-2 px-4 py-6">

        <p class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-green-300">
            General
        </p>

        <a href="{{ route('admin.dashboard') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition
            {{ request()->routeIs('admin.dashboard') ? 'bg-white/20' : 'hover:bg-white/10' }}">

            Dashboard

        </a>

        {{-- User Management --}}
        <p class="px-3 pt-5 text-xs font-semibold uppercase tracking-wider text-green-300">
            User Management
        </p>

        <a href="{{ route('admin.users.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition
    {{ request()->routeIs('admin.users.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">

            Users

        </a>

        {{-- Content Management --}}
        <p class="px-3 pt-5 text-xs font-semibold uppercase tracking-wider text-green-300">
            Content Management
        </p>

        <a href="{{ route('admin.products.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.products.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Products
        </a>

        <a href="{{ route('admin.announcements.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.announcements.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Announcements
        </a>

        <a href="{{ route('admin.auto-sliders.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.auto-sliders.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Auto Slider
        </a>

        <a href="{{ route('admin.sponsors.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.sponsors.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Sponsors
        </a>

        <a href="{{ route('admin.product-orders.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.product-orders.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Penjualan Produk
        </a>

        {{-- Subscription Management --}}
        <p class="px-3 pt-5 text-xs font-semibold uppercase tracking-wider text-green-300">
            Subscription Management
        </p>

        <a href="{{ route('admin.company-requests.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.company-requests.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Pengajuan Perusahaan
        </a>
        @can('audit', \App\Models\CompanyRequest::class)
            <a href="{{ route('admin.company-activities.index') }}"
                class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.company-activities.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
                Audit Perusahaan
            </a>
        @endcan

        <a href="{{ route('admin.subscriptions.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.subscriptions.*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Subscriptions
        </a>

        <a href="{{ route('admin.payments.index') }}"
            class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.payments.index') ? 'bg-white/20' : 'hover:bg-white/10' }}">
            Payments
        </a>
        @can('manage', \App\Models\PaymentSetting::class)
            <a href="{{ route('admin.payments.settings') }}"
                class="block rounded-lg px-4 py-3 text-sm font-medium transition {{ request()->routeIs('admin.payments.settings*') ? 'bg-white/20' : 'hover:bg-white/10' }}">
                Rekening &amp; QRIS
            </a>
        @endcan

    </nav>

</aside>
