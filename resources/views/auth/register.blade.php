@extends('layouts.app')

@section('title', 'Daftar | SIKLUSKITA')

@section('main')
    @php
        $isBusiness = old('account_type', request()->query('account_type')) === 'business';
    @endphp

    <section class="bg-[#f3f7f4] px-4 py-10 md:py-16">
        <div class="mx-auto w-full max-w-2xl rounded-3xl border border-green-100 bg-white p-6 shadow-lg sm:p-10">
            <div class="mb-7 text-center">
                <img src="{{ asset('assets/image/logo.webp') }}" alt="SIKLUSKITA" class="mx-auto mb-4 h-16 w-16 object-contain">
                <p class="text-xs font-semibold uppercase tracking-widest text-green-700">Bersama SiklusKita</p>
                <h1 class="mt-3 text-3xl font-bold text-[#14532d]">
                    {{ $isBusiness ? 'Daftarkan bisnis Anda' : 'Mulai dari rumah Anda' }}
                </h1>
                <p class="mt-3 text-sm leading-6 text-gray-500">
                    {{ $isBusiness
                        ? 'Lengkapi informasi perusahaan dan penanggung jawab untuk memulai.'
                        : 'Buat akun pribadi dan mulai perjalanan menuju lingkungan yang lebih hijau.' }}
                </p>
            </div>

            <nav aria-label="Jenis akun pendaftaran" class="mb-6 grid grid-cols-2 gap-2 rounded-2xl bg-gray-100 p-1.5">
                <a href="{{ route('register') }}" @if (! $isBusiness) aria-current="page" @endif
                    class="rounded-xl px-4 py-3 text-center text-sm font-semibold transition {{ ! $isBusiness ? 'bg-white text-green-800 shadow-sm' : 'text-gray-500 hover:text-green-800' }}">
                    Pribadi
                </a>
                <a href="{{ route('register', ['account_type' => 'business']) }}" @if ($isBusiness) aria-current="page" @endif
                    class="rounded-xl px-4 py-3 text-center text-sm font-semibold transition {{ $isBusiness ? 'bg-white text-green-800 shadow-sm' : 'text-gray-500 hover:text-green-800' }}">
                    Bisnis / Perusahaan
                </a>
            </nav>

            <form action="{{ route('register.store') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="account_type" value="{{ $isBusiness ? 'business' : 'personal' }}">
                @error('account_type')
                    <p role="alert" class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                @if ($isBusiness)
                    <div class="rounded-2xl border border-green-100 bg-green-50 p-4 sm:p-5">
                        <label for="company_name" class="mb-2 block text-sm font-semibold text-gray-700">Nama perusahaan / usaha</label>
                        <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}"
                            placeholder="Contoh: PT Lestari Bersama" autocomplete="organization" maxlength="255" required
                            @error('company_name') aria-invalid="true" aria-describedby="company-name-error" @enderror
                            class="w-full rounded-xl border border-green-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                        @error('company_name')
                            <p id="company-name-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-gray-700">
                        {{ $isBusiness ? 'Nama penanggung jawab (PIC)' : 'Nama lengkap' }}
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Masukkan nama lengkap"
                        autocomplete="name" maxlength="255" required
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                    @error('name')
                        <p id="name-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-gray-700">
                            {{ $isBusiness ? 'Email bisnis' : 'Alamat email' }}
                        </label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com"
                            autocomplete="email" maxlength="255" required
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                        @error('email')
                            <p id="email-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="phone" class="mb-2 block text-sm font-semibold text-gray-700">Nomor telepon / WhatsApp</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="081234567890"
                            autocomplete="tel" maxlength="20" required
                            @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                        @error('phone')
                            <p id="phone-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="address" class="mb-2 block text-sm font-semibold text-gray-700">
                        {{ $isBusiness ? 'Alamat perusahaan / lokasi usaha' : 'Alamat rumah' }}
                    </label>
                    <textarea id="address" name="address" rows="3" maxlength="255" placeholder="Jalan, nomor, kelurahan, kecamatan, kota"
                        autocomplete="street-address" required
                        @error('address') aria-invalid="true" aria-describedby="address-error" @enderror
                        class="w-full resize-none rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">{{ old('address') }}</textarea>
                    @error('address')
                        <p id="address-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-gray-700">Kata sandi</label>
                        <input type="password" id="password" name="password" placeholder="Buat kata sandi"
                            autocomplete="new-password" required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                        @error('password')
                            <p id="password-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-gray-700">Konfirmasi kata sandi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                            placeholder="Ulangi kata sandi" autocomplete="new-password" required
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                    </div>
                </div>

                <p class="rounded-xl bg-gray-50 p-4 text-xs leading-6 text-gray-500">
                    Akun baru akan ditinjau oleh admin. Pendaftaran akun tidak otomatis mengaktifkan
                    langganan atau kontrak layanan.
                </p>
                <button type="submit"
                    class="w-full cursor-pointer rounded-xl bg-[#005322] px-5 py-3 text-sm font-semibold text-white transition hover:bg-green-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700">
                    {{ $isBusiness ? 'Buat akun bisnis' : 'Buat akun pribadi' }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-green-700 hover:underline">Masuk di sini</a>
            </p>
        </div>
    </section>
@endsection
