@extends('layouts.app')
@section('title', 'Tentang Kami | SIKLUSKITA')
@section('description', 'Kenali SiklusKita: pendekatan, visi, dan komitmen kami untuk pengelolaan sampah yang lebih bertanggung jawab.')
@section('main')
    <x-announcements page="about" />
    <section class="sk-wrap sk-page-intro">
        <p class="sk-eyebrow">Tentang SiklusKita</p>
        <div class="sk-intro-grid">
            <h1 class="sk-title">Kita tak bisa terus<br>membuang <em>kesempatan.</em></h1>
            <p class="sk-copy">Ada material yang masih bisa dipakai. Ada kebiasaan yang bisa diperbaiki. Di situlah SiklusKita ingin mengambil peran.</p>
        </div>
    </section>
    <div class="sk-wrap sk-about-photos">
        <figure>
            <img src="{{ asset('assets/image/CORPORATE PARTNERSHIP.webp') }}" alt="Ilustrasi petugas mengelola sampah di area publik" width="2000" height="1333" fetchpriority="high">
            <figcaption class="sk-caption"><span>01 / Mengelola dengan tanggung jawab</span><span>Foto ilustrasi</span></figcaption>
        </figure>
        <figure>
            <img src="{{ asset('assets/image/hero.webp') }}" alt="Tunas muda dengan daun hijau" loading="lazy">
            <figcaption class="sk-caption"><span>02 / Memberi ruang untuk tumbuh</span></figcaption>
        </figure>
    </div>
    <section id="about-us" class="sk-wrap sk-section sk-about-story">
        <div><p class="sk-eyebrow">Cara kami melihat sampah</p><h2 class="sk-heading">Bukan sekadar<br>ambil, lalu <em>buang.</em></h2></div>
        <div class="sk-copy">
            <p>SiklusKita menghubungkan kebutuhan pengelolaan sampah di rumah dan tempat kerja dengan upaya pemanfaatan kembali material. Kami ingin membuat proses ini lebih mudah dipahami, dan lebih dekat dengan keseharian.</p>
            <p>Itu berarti menawarkan layanan pengambilan terjadwal, membuka kerja sama sesuai kebutuhan perusahaan, dan menghadirkan produk hasil olahan material bekas.</p>
            <p>Kami tidak melihat daur ulang sebagai satu-satunya jawaban. Mengurangi pemakaian, memilah dari sumber, dan menggunakan barang lebih lama tetap menjadi bagian penting dari siklusnya.</p>
        </div>
    </section>
    <section id="our-vision" class="sk-wrap">
        <div class="sk-vision">
            @include('components.cycle-mark', ['class' => 'sk-cycle-mark'])
            <p class="sk-eyebrow text-[#dce9b6]">Visi kami</p>
            <h2 class="sk-heading">Masa depan di mana<br>sampah tak selalu berakhir<br>sebagai <em>beban lingkungan.</em></h2>
            <p>Menjadi platform pengelolaan sampah yang tepercaya, dengan menghubungkan layanan, pemanfaatan material, dan kebiasaan yang lebih bertanggung jawab.</p>
        </div>
    </section>
    <section id="our-mission" class="sk-wrap sk-section">
        <div class="sk-section-head">
            <div><p class="sk-eyebrow">Komitmen yang kami pegang</p><h2 class="sk-heading">Bekerja dari hal<br>yang <em>paling mendasar.</em></h2></div>
            <p class="sk-copy">Bukan hanya soal hasil akhir. Cara kita mengelola, melibatkan, dan belajar juga berarti.</p>
        </div>
        <div class="sk-mission-list">
            @foreach ([
                ['Layanan yang dekat.', 'Membantu rumah tangga dan perusahaan menemukan bentuk pengelolaan sampah yang sesuai dengan kebutuhan sehari-hari.'],
                ['Material yang bernilai.', 'Mendorong penggunaan kembali material yang masih bisa dimanfaatkan melalui proses pengolahan dan pengembangan produk.'],
                ['Kebiasaan yang tumbuh.', 'Mengajak masyarakat memahami pemilahan dan pengurangan sampah, tanpa menuntut semuanya berubah dalam satu hari.'],
                ['Kolaborasi yang terbuka.', 'Membangun ruang kerja sama dengan perusahaan dan komunitas untuk kegiatan edukasi serta kepedulian lingkungan.'],
            ] as [$title, $description])
                <article class="sk-mission-row"><span class="sk-number mt-2">0{{ $loop->iteration }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p></article>
            @endforeach
        </div>
    </section>
    <section id="our-impact" class="sk-process sk-section">
        <div class="sk-wrap sk-story-grid">
            <div>
                <p class="sk-eyebrow">Perubahan dimulai dari keterlibatan</p>
                <h2 class="sk-heading">Bukan tentang siapa<br>yang paling hijau.<br>Tapi siapa yang <em>mau mulai.</em></h2>
                <p class="sk-copy">Satu rumah yang mulai memilah. Satu kantor yang menata pengelolaannya. Satu barang yang dipakai lebih lama. Itulah arah perubahan yang ingin kami dorong.</p>
                <a href="{{ url('/service') }}" class="sk-text-link mt-6">Temukan langkah pertamamu <span aria-hidden="true">↗</span></a>
            </div>
            <figure>
                <img src="{{ asset('assets/image/campaign1.webp') }}" alt="Ilustrasi kegiatan menanam pohon bersama" loading="lazy">
                <figcaption class="sk-caption"><span>Gambaran kepedulian yang dikerjakan bersama.</span><span>Foto ilustrasi</span></figcaption>
            </figure>
        </div>
    </section>
@endsection
