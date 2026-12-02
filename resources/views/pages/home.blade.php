@extends('layouts.app')
@section('title', 'SiklusKita — Beri Nilai, Lanjutkan Siklus')
@section('description', 'Mulai kebiasaan memilah bersama SiklusKita. Temukan layanan pengelolaan sampah untuk rumah,
    perusahaan, dan produk hasil daur ulang.')
@section('main')
    <section class="sk-wrap sk-home-hero">
        <div>
            <p class="sk-eyebrow">Bukan akhir. Awal yang lain.</p>
            <h1 class="sk-title">Sampah kita.<br>Tanggung jawab<br><em>kita juga.</em></h1>
            <p class="sk-copy sk-hero-copy">Dari sisa keseharian, ada hal baik yang bisa dimulai. Mari pilah, kelola, dan
                beri kesempatan kedua pada apa yang masih berguna.</p>
            <div class="sk-hero-actions">
                <a href="{{ url('/service') }}" class="sk-button">Mulai dari rumah <span class="sk-arrow"
                        aria-hidden="true">↗</span></a>
                <a href="{{ url('/about') }}" class="sk-text-link">Kenali SiklusKita <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <div class="sk-home-visual">
            <img src="{{ asset('assets/image/hero.webp') }}" alt="Tunas hijau yang tumbuh dari tanah" class="sk-home-photo"
                width="2000" height="1333" fetchpriority="high">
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
        @foreach ([['Pilah dari sumbernya', 'Pisahkan bahan yang masih bisa dimanfaatkan.'], ['Kelola lebih teratur', 'Pilih layanan sesuai kebutuhan rumah atau usaha.'], ['Beri guna yang baru', 'Temukan kembali nilai dalam material bekas.']] as [$title, $description])
            <div class="sk-principle">
                <span class="sk-number mt-1" aria-hidden="true">0{{ $loop->iteration }}</span>
                <div>
                    <h2>{{ $title }}</h2>
                    <p>{{ $description }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <x-announcements />

    <section class="sk-wrap sk-section">
        <div class="sk-section-head">
            <div>
                <p class="sk-eyebrow">Ada cara untuk setiap kebutuhan</p>
                <h2 class="sk-heading">Mulai dari tempat<br>kita <em>beraktivitas.</em></h2>
            </div>
            <p class="sk-copy">Di rumah, di kantor, atau lewat pilihan barang sehari-hari. Pilih langkah yang paling dekat
                denganmu.</p>
        </div>
        <div class="sk-services-grid">
            @foreach ([['Rumah tangga', 'Jadikan memilah dan mengelola sampah bagian dari rutinitas rumah.', 'Household Subscription.webp', url('/service') . '#household-plans', 'Ilustrasi petugas mengumpulkan sampah rumah tangga'], ['Perusahaan', 'Kebutuhan tiap tempat kerja berbeda. Mari mulai dengan membicarakannya.', 'CORPORATE PARTNERSHIP.webp', url('/service') . '#corporate-plans', 'Ilustrasi pengumpulan sampah di kawasan perkotaan'], ['Produk daur ulang', 'Material yang pernah terpakai, kembali hadir dengan fungsi yang baru.', 'layanan-kami2.webp', route('products.index'), 'Contoh wadah tanaman dari material daur ulang']] as [$title, $description, $image, $href, $alt])
                <a href="{{ $href }}" class="sk-service-item">
                    <img src="{{ asset('assets/image/' . $image) }}" alt="{{ $alt }}" loading="lazy">
                    <div>
                        <h3>{{ $title }} <span class="sk-arrow" aria-hidden="true">↗</span></h3>
                        <p>{{ $description }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="sk-process sk-section">
        <div class="sk-wrap sk-process-grid">
            <div>
                <p class="sk-eyebrow">Satu siklus, banyak peran</p>
                <h2 class="sk-heading">Perjalanan baik<br>dimulai dari<br><em>tempat sampah.</em></h2>
                <a href="{{ url('/service') }}#how-it-works" class="sk-text-link mt-7">Lihat cara kerjanya <span
                        aria-hidden="true">↗</span></a>
            </div>
            <ol class="sk-process-list">
                @foreach ([['Kamu pilah.', 'Pisahkan sampah sesuai jenisnya. Langkah sederhana ini membantu material lebih mudah ditangani.'], ['Kita kumpulkan.', 'Layanan pengambilan mengikuti paket, wilayah, dan jadwal yang telah disepakati.'], ['Nilainya dilanjutkan.', 'Material dipilah untuk proses pengelolaan dan pemanfaatan kembali sesuai karakteristiknya.']] as [$title, $description])
                    <li><span class="sk-number mt-2">0{{ $loop->iteration }}</span>
                        <div>
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                        </div><span class="sk-arrow mt-1" aria-hidden="true">↗</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="recycling-video" class="sk-wrap sk-section" aria-labelledby="recycling-video-heading">
        <div class="sk-video-grid">
            <div>
                <p class="sk-eyebrow">Luangkan sekitar 3 menit</p>
                <h2 id="recycling-video-heading" class="sk-heading mt-5">Lihat bagaimana<br>siklusnya <em>berlanjut.</em>
                </h2>
                <p class="sk-copy mt-5">Sebelum diolah kembali, sampah perlu dipilah. Kenali contoh penerapan alat pemilah
                    organik dan anorganik melalui video pilihan ini.</p>
                <a href="https://www.youtube.com/watch?v=PAjSFFkFxyQ" target="_blank" rel="noopener noreferrer"
                    class="sk-text-link mt-6">Buka di YouTube <span aria-hidden="true">↗</span></a>
            </div>
            <figure class="min-w-0">
                <div class="sk-video-frame" data-youtube-video="PAjSFFkFxyQ"
                    data-video-title="Penerapan Alat Pemilah Sampah Organik–Anorganik Berbasis Kecerdasan Buatan">
                    <a href="https://www.youtube.com/watch?v=PAjSFFkFxyQ" target="_blank" rel="noopener noreferrer"
                        data-video-trigger class="sk-video-preview"
                        aria-label="Muat pemutar video tentang pemilahan sampah, sekitar 3 menit">
                        <img src="https://i.ytimg.com/vi/PAjSFFkFxyQ/hqdefault.jpg" alt="" loading="lazy"
                            width="480" height="360" referrerpolicy="no-referrer">
                        <span class="sk-video-play" aria-hidden="true">
                            <svg width="25" height="25" viewBox="0 0 24 24" fill="currentColor">
                                <path d="m8 4 12 8-12 8V4Z" />
                            </svg>
                        </span>
                        <span class="sk-video-duration" aria-hidden="true">± 3 menit</span>
                    </a>
                </div>
                <figcaption class="sk-video-caption">
                    <p class="font-medium text-[#193e2d]">Penerapan Alat Pemilah Sampah Organik–Anorganik Berbasis
                        Kecerdasan Buatan</p>
                    <p>Sumber: MDP TV (Kampus Inovasi) · YouTube</p>
                    <p>Pemutar dimuat setelah pratinjau diklik. Tekan Play untuk memulai. Jika video tidak tersedia di sini,
                        gunakan tautan YouTube.</p>
                </figcaption>
            </figure>
        </div>
    </section>

    <section class="sk-wrap sk-section sk-rule">
        <div class="sk-section-head">
            <div>
                <p class="sk-eyebrow">Dari material, menjadi manfaat</p>
                <h2 class="sk-heading">Pernah terpakai.<br>Sekarang <em>berguna lagi.</em></h2>
            </div>
            <a href="{{ route('products.index') }}" class="sk-text-link">Jelajahi koleksi <span
                    aria-hidden="true">↗</span></a>
        </div>
        @include('components.home-products')
    </section>

    <section class="sk-wrap sk-section sk-rule">
        <div class="sk-story-grid">
            <figure>
                <img src="{{ asset('assets/image/campaign.webp') }}"
                    alt="Ilustrasi aksi bersama membersihkan sampah di pesisir" loading="lazy">
                <figcaption class="sk-caption"><span>Gambaran aksi lingkungan</span><span>Mulai dengan ikut peduli.</span>
                </figcaption>
            </figure>
            <div>
                <p class="sk-eyebrow">Tidak harus sendiri</p>
                <h2 class="sk-heading">Lingkungan yang baik<br>adalah kerja <em>bersama.</em></h2>
                <p class="sk-copy">Kebiasaan memilah tumbuh ketika ada yang mengajak. Di keluarga, di tempat kerja, dan di
                    lingkungan sekitar kita.</p>
                <a href="{{ route('company-requests.create') }}" class="sk-text-link mt-6">Bicarakan kerja sama <span
                        aria-hidden="true">↗</span></a>
            </div>
        </div>
    </section>
    @include('components.auto-slider')
    @include('components.sponsors')
@endsection
