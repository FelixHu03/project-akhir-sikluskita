@extends('layouts.app')

@section('title', 'Masuk | SIKLUSKITA')

@section('main')
    <section class="bg-[#f3f7f4] px-4 py-10 md:py-16">
        <div class="mx-auto grid w-full max-w-5xl overflow-hidden rounded-3xl border border-green-100 bg-white shadow-lg lg:grid-cols-2">
            <aside class="flex flex-col justify-between bg-[#005322] p-7 text-white sm:p-10">
                <div>
                    <span class="inline-flex rounded-full border border-white/25 px-3 py-1 text-xs font-medium tracking-wide">
                        UNTUK PRIBADI &amp; BISNIS
                    </span>
                    <h1 class="mt-7 text-3xl font-bold leading-tight sm:text-4xl">
                        Langkah kecilmu,<br>masa depan lebih hijau.
                    </h1>
                    <p class="mt-5 max-w-sm text-sm leading-7 text-green-100">
                        Mulai kelola sampah dari rumah atau bangun kebiasaan berkelanjutan di perusahaan bersama SiklusKita.
                    </p>
                </div>

                <div class="mt-10 space-y-4">
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-5">
                        <h2 class="font-semibold">Untuk rumah tangga</h2>
                        <p class="mt-2 text-sm leading-6 text-green-100">
                            Mulai perjalanan memilah sampah dan kenali layanan penjemputan untuk rumahmu.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-5">
                        <h2 class="font-semibold">Untuk bisnis &amp; perusahaan</h2>
                        <p class="mt-2 text-sm leading-6 text-green-100">
                            Daftarkan perusahaan untuk mendiskusikan kebutuhan pengelolaan sampah dan penawaran khusus.
                        </p>
                    </div>
                </div>
            </aside>

            <div class="p-7 sm:p-10">
                <img src="{{ asset('assets/image/logo.webp') }}" alt="SIKLUSKITA"
                    class="mb-6 h-16 w-16 object-contain">
                <h2 class="text-2xl font-bold text-[#14532d]">Selamat datang kembali</h2>
                <p class="mt-3 text-sm leading-6 text-gray-500">
                    Satu pintu masuk untuk akun pribadi dan bisnis. Gunakan email yang sudah terdaftar.
                </p>

                @if (session('status'))
                    <p role="status" class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-800">
                        {{ session('status') }}
                    </p>
                @endif

                <form action="{{ route('login.store') }}" method="POST" class="mt-7 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-gray-700">Alamat email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            placeholder="nama@email.com" autocomplete="username" required autofocus
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                        @error('email')
                            <p id="email-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-gray-700">Kata sandi</label>
                        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi"
                            autocomplete="current-password" required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100">
                        @error('password')
                            <p id="password-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-gray-600">
                        <input type="checkbox" id="remember" name="remember" value="1"
                            class="h-4 w-4 accent-green-700" @checked(old('remember'))>
                        Ingat saya
                    </label>

                    <button type="submit"
                        class="w-full cursor-pointer rounded-xl bg-[#005322] px-5 py-3 text-sm font-semibold text-white transition hover:bg-green-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700">
                        Masuk ke akun
                    </button>
                </form>

                <div class="mt-8 border-t border-gray-100 pt-6">
                    <p class="mb-4 text-center text-sm text-gray-500">Belum punya akun? Mulai dari sini.</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <a href="{{ route('register') }}"
                            class="rounded-xl border border-gray-200 px-4 py-3 text-center text-sm font-semibold text-gray-700 transition hover:border-green-600 hover:bg-green-50">
                            Daftar pribadi
                        </a>
                        <a href="{{ route('register', ['account_type' => 'business']) }}"
                            class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-center text-sm font-semibold text-green-800 transition hover:bg-green-100">
                            Daftar bisnis
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
