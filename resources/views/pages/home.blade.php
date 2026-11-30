@extends('layouts.app')
@section('title', 'SiklusKita — Beri Nilai, Lanjutkan Siklus')
@section('description', 'Mulai kebiasaan memilah bersama SiklusKita. Temukan layanan pengelolaan sampah untuk rumah, perusahaan, dan produk hasil daur ulang.')
@section('main')
    <x-announcements page="home" />
    <section class="sk-wrap sk-home-hero">
        <div>
            <p class="sk-eyebrow">Bukan akhir. Awal yang lain.</p>
            <h1 class="sk-title">Sampah kita.<br>Tanggung jawab<br><em>kita juga.</em></h1>
            <p class="sk-copy sk-hero-copy">Dari sisa keseharian, ada hal baik yang bisa dimulai. Mari pilah, kelola, dan beri kesempatan kedua pada apa yang masih berguna.</p>
            <div class="sk-hero-actions">
                <a href="{{ url('/service') }}" class="sk-button">Mulai dari rumah <span class="sk-arrow" aria-hidden="true">↗</span></a>
                <a href="{{ url('/about') }}" class="sk-text-link">Kenali SiklusKita <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <div class="sk-home-visual">
            <img src="{{ asset('assets/image/hero.webp') }}" alt="Tunas hijau yang tumbuh dari tanah" class="sk-home-photo" width="2000" height="1333" fetchpriority="high">
            <div class="sk-hero-stamp" aria-hidden="true">
                <div>@include('components.cycle-mark')<span>KEBIASAAN KECIL.<br>SIKLUS YANG BAIK.</span></div>
            </div>
            <div class="sk-photo-note">
                <strong>Masih bisa<br>jadi berarti.</strong>
                <p>Karena tidak semua yang dibuang harus berakhir sia-sia.</p>
            </div>
        </div>
    </section>

    <div class="sk-wrap sk-principles">
        @foreach ([
            ['Pilah dari sumbernya', 'Pisahkan bahan yang masih bisa dimanfaatkan.'],
            ['Kelola lebih teratur', 'Pilih layanan sesuai kebutuhan rumah atau usaha.'],
            ['Beri guna yang baru', 'Temukan kembali nilai dalam material bekas.'],
        ] as [$title, $description])
            <div class="sk-principle">
                <span class="sk-number mt-1" aria-hidden="true">0{{ $loop->iteration }}</span>
                <div><h2>{{ $title }}</h2><p>{{ $description }}</p></div>
            </div>
        @endforeach
    </div>

    <section class="sk-wrap sk-section">
        <div class="sk-section-head">
            <div><p class="sk-eyebrow">Ada cara untuk setiap kebutuhan</p><h2 class="sk-heading">Mulai dari tempat<br>kita <em>beraktivitas.</em></h2></div>
            <p class="sk-copy">Di rumah, di kantor, atau lewat pilihan barang sehari-hari. Pilih langkah yang paling dekat denganmu.</p>
        </div>
        <div class="sk-services-grid">
            @foreach ([
                ['Rumah tangga', 'Jadikan memilah dan mengelola sampah bagian dari rutinitas rumah.', 'Household Subscription.webp', url('/service').'#household-plans', 'Ilustrasi petugas mengumpulkan sampah rumah tangga'],
                ['Perusahaan', 'Kebutuhan tiap tempat kerja berbeda. Mari mulai dengan membicarakannya.', 'CORPORATE PARTNERSHIP.webp', url('/service').'#corporate-plans', 'Ilustrasi pengumpulan sampah di kawasan perkotaan'],
                ['Produk daur ulang', 'Material yang pernah terpakai, kembali hadir dengan fungsi yang baru.', 'layanan-kami2.webp', route('products.index'), 'Contoh wadah tanaman dari material daur ulang'],
            ] as [$title, $description, $image, $href, $alt])
                <a href="{{ $href }}" class="sk-service-item">
                    <img src="{{ asset('assets/image/'.$image) }}" alt="{{ $alt }}" loading="lazy">
                    <div><h3>{{ $title }} <span class="sk-arrow" aria-hidden="true">↗</span></h3><p>{{ $description }}</p></div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="sk-process sk-section">
        <div class="sk-wrap sk-process-grid">
            <div>
                <p class="sk-eyebrow">Satu siklus, banyak peran</p>
                <h2 class="sk-heading">Perjalanan baik<br>dimulai dari<br><em>tempat sampah.</em></h2>
                <a href="{{ url('/service') }}#how-it-works" class="sk-text-link mt-7">Lihat cara kerjanya <span aria-hidden="true">↗</span></a>
            </div>
            <ol class="sk-process-list">
                @foreach ([
                    ['Kamu pilah.', 'Pisahkan sampah sesuai jenisnya. Langkah sederhana ini membantu material lebih mudah ditangani.'],
                    ['Kita kumpulkan.', 'Layanan pengambilan mengikuti paket, wilayah, dan jadwal yang telah disepakati.'],
                    ['Nilainya dilanjutkan.', 'Material dipilah untuk proses pengelolaan dan pemanfaatan kembali sesuai karakteristiknya.'],
                ] as [$title, $description])
                    <li><span class="sk-number mt-2">0{{ $loop->iteration }}</span><div><h3>{{ $title }}</h3><p>{{ $description }}</p></div><span class="sk-arrow mt-1" aria-hidden="true">↗</span></li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="sk-wrap sk-section">
        <div class="sk-section-head">
            <div><p class="sk-eyebrow">Dari material, menjadi manfaat</p><h2 class="sk-heading">Pernah terpakai.<br>Sekarang <em>berguna lagi.</em></h2></div>
            <a href="{{ route('products.index') }}" class="sk-text-link">Jelajahi koleksi <span aria-hidden="true">↗</span></a>
        </div>
        @include('components.home-products')
    </section>

    <section class="sk-wrap sk-section sk-rule">
        <div class="sk-story-grid">
            <figure>
                <img src="{{ asset('assets/image/campaign.webp') }}" alt="Ilustrasi aksi bersama membersihkan sampah di pesisir" loading="lazy">
                <figcaption class="sk-caption"><span>Gambaran aksi lingkungan</span><span>Mulai dengan ikut peduli.</span></figcaption>
            </figure>
            <div>
                <p class="sk-eyebrow">Tidak harus sendiri</p>
                <h2 class="sk-heading">Lingkungan yang baik<br>adalah kerja <em>bersama.</em></h2>
                <p class="sk-copy">Kebiasaan memilah tumbuh ketika ada yang mengajak. Di keluarga, di tempat kerja, dan di lingkungan sekitar kita.</p>
                <a href="{{ route('company-requests.create') }}" class="sk-text-link mt-6">Bicarakan kerja sama <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </section>
    @include('components.auto-slider')
    @include('components.sponsors')
@endsection
