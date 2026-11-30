@extends('layouts.app')
@section('title', 'Layanan Rumah & Perusahaan | SIKLUSKITA')
@section('description', 'Bandingkan paket Basic, Standard, dan Premium untuk rumah tangga, atau ajukan kebutuhan pengelolaan sampah perusahaan kepada SiklusKita.')
@section('main')
    @php
        $householdPlans = [
            ['slug' => 'basic', 'name' => config('payments.plans.basic.name'), 'price' => config('payments.plans.basic.amount'), 'pickup' => 1, 'description' => 'Langkah awal untuk kebutuhan rumah yang sederhana.', 'features' => ['collection', 'history', 'points', 'redeem']],
            ['slug' => 'standard', 'name' => config('payments.plans.standard.name'), 'price' => config('payments.plans.standard.amount'), 'pickup' => 2, 'description' => 'Ritme pengambilan lebih sering, pemilahan lebih tertata.', 'features' => ['collection', 'history', 'points', 'redeem', 'trash_bin', 'waste_sorting', 'flexible_schedule']],
            ['slug' => 'premium', 'name' => config('payments.plans.premium.name'), 'price' => config('payments.plans.premium.amount'), 'pickup' => 3, 'description' => 'Untuk aktivitas rumah dengan kebutuhan lebih besar.', 'features' => ['collection', 'history', 'points', 'redeem', 'trash_bin', 'waste_sorting', 'flexible_schedule', 'large_capacity', 'priority_schedule', 'priority_support']],
        ];
        $householdFeatures = [
            'collection' => 'Pengambilan sampah oleh petugas',
            'history' => 'Riwayat pengambilan sampah',
            'points' => 'Poin Bank Sampah (dalam pengembangan)',
            'redeem' => 'Penukaran poin dan kupon (dalam pengembangan)',
            'trash_bin' => 'Tempat sampah di luar rumah',
            'waste_sorting' => 'Wadah organik dan anorganik',
            'flexible_schedule' => 'Jadwal pengambilan lebih fleksibel',
            'large_capacity' => 'Kapasitas tempat sampah lebih besar',
            'priority_schedule' => 'Prioritas jadwal pengambilan',
            'priority_support' => 'Dukungan pelanggan prioritas',
        ];
        $corporatePlans = [
            ['slug' => 'monthly', 'name' => 'Kontrak Bulanan', 'description' => 'Mulai dengan kebutuhan operasional saat ini. Volume, fasilitas, dan jadwal dirumuskan bersama.', 'features' => ['collection', 'flexible_schedule', 'trash_bin', 'lobby_bin', 'pantry_bin', 'waste_sorting', 'maintenance', 'monthly_report', 'employee_education']],
            ['slug' => 'annual', 'name' => 'Kontrak Tahunan', 'description' => 'Rencanakan pengelolaan untuk 12 bulan, dengan evaluasi dan bentuk kolaborasi yang lebih berkelanjutan.', 'features' => ['collection', 'flexible_schedule', 'trash_bin', 'lobby_bin', 'pantry_bin', 'waste_sorting', 'maintenance', 'monthly_report', 'employee_education', 'priority_schedule', 'facility_adjustment', 'special_pricing', 'environmental_campaign', 'annual_report', 'priority_support']],
        ];
        $corporateFeatures = [
            'collection' => 'Pengambilan sampah oleh petugas',
            'flexible_schedule' => 'Penyesuaian jadwal pengambilan',
            'trash_bin' => 'Tong sampah terpilah',
            'lobby_bin' => 'Tong sampah area lift dan lobi',
            'pantry_bin' => 'Tong sampah area pantry dan kantin',
            'waste_sorting' => 'Wadah organik, anorganik, dan residu',
            'maintenance' => 'Perawatan fasilitas tempat sampah',
            'monthly_report' => 'Laporan pengelolaan bulanan',
            'employee_education' => 'Edukasi pemilahan untuk karyawan',
            'priority_schedule' => 'Prioritas jadwal pengambilan',
            'facility_adjustment' => 'Penyesuaian fasilitas secara berkala',
            'special_pricing' => 'Penawaran harga khusus tahunan',
            'environmental_campaign' => 'Kolaborasi kampanye lingkungan',
            'annual_report' => 'Laporan evaluasi tahunan',
            'priority_support' => 'Dukungan pelanggan prioritas',
        ];
        $faqs = [
            ['Bagaimana cara mulai berlangganan?', 'Buat akun dan tunggu persetujuan. Pilih paket, periksa rincian pada checkout, lalu bayar melalui metode yang tersedia. Langganan aktif setelah pembayaran terverifikasi. Jadwal pengambilan mengikuti ketentuan layanan dan wilayah operasional.'],
            ['Apa perbedaan paket rumah tangga dan perusahaan?', 'Paket rumah tangga memiliki harga bulanan yang tercantum. Untuk perusahaan, Anda mengirimkan lokasi, perkiraan volume, dan frekuensi penjemputan. Admin menerbitkan penawaran untuk Anda tinjau dan setujui sebelum pembayaran.'],
            ['Sampah apa yang bisa ditangani?', 'Penerimaan mengikuti jenis dan ketentuan layanan yang disepakati. Pisahkan material seperti plastik, kertas, kardus, dan logam. Limbah B3, limbah medis, serta limbah berbahaya tidak termasuk layanan reguler.'],
            ['Apakah harga perusahaan bisa ditentukan sendiri?', 'Tidak. Perusahaan menyampaikan kebutuhannya, sementara harga ditetapkan SiklusKita berdasarkan volume, lokasi, fasilitas, dan periode kontrak. Anda dapat membaca seluruh versi penawaran di akun perusahaan.'],
            ['Apakah ada pemotongan pembayaran otomatis?', 'Tidak ada pemotongan saldo otomatis oleh SiklusKita. Pembayaran mengikuti tagihan dan metode yang dipilih. Jangan mengirim PIN, OTP, atau data kartu melalui formulir pengajuan.'],
            ['Bagaimana dengan poin dan penukaran kupon?', 'Fitur Poin Bank Sampah dan penukarannya masih dalam pengembangan. Informasi penggunaannya akan disampaikan ketika fitur tersedia; jangan menganggapnya sebagai saldo atau manfaat yang sudah aktif.'],
        ];
    @endphp
    <x-announcements page="service" />
    <section class="sk-service-hero">
        <div class="sk-wrap sk-service-hero-inner">
            <div>
                <p class="sk-eyebrow">Layanan SiklusKita</p>
                <h1 class="sk-title">Urus sampahnya.<br>Lanjutkan<br><em>hari baiknya.</em></h1>
                <p class="sk-copy">Rumah yang lebih tertata. Tempat kerja yang lebih peduli. Temukan layanan yang masuk akal untuk keseharianmu.</p>
                <a href="#household-plans" class="sk-button mt-7">Lihat pilihan paket <span class="sk-arrow" aria-hidden="true">↓</span></a>
            </div>
            <figure>
                <img src="{{ asset('assets/image/Household Subscription.webp') }}" alt="Ilustrasi petugas melakukan pengumpulan sampah" fetchpriority="high" width="1333" height="2000">
                <figcaption class="sk-caption"><span>Dari rutinitas, menuju kebiasaan.</span><span>Foto ilustrasi</span></figcaption>
            </figure>
        </div>
    </section>
    <nav class="sk-wrap sk-service-jump" aria-label="Bagian layanan">
        <a href="#household"><span>01</span>Rumah tangga</a>
        <a href="#corporate-plans"><span>02</span>Perusahaan</a>
        <a href="#how-it-works"><span>03</span>Cara kerja</a>
        <a href="#faq"><span>04</span>Tanya jawab</a>
    </nav>

    <section id="household" class="sk-wrap sk-section">
        <div class="sk-section-head">
            <div><p class="sk-eyebrow">01 / Untuk rumah tangga</p><h2 class="sk-heading">Rutinitas lebih rapi.<br>Mulai dari <em>rumah sendiri.</em></h2></div>
            <p class="sk-copy">Paket bulanan dengan frekuensi pengambilan berbeda. Pilih sesuai aktivitas dan kebutuhan rumahmu.</p>
        </div>
        <div id="household-plans" class="sk-plan-grid">
            @foreach ($householdPlans as $plan)
                <article class="sk-plan {{ $plan['slug'] === 'standard' ? 'sk-plan--recommended' : '' }}">
                    <div class="sk-plan-top"><h3>{{ $plan['name'] }}</h3>@if($plan['slug'] === 'standard')<span class="sk-plan-badge">Pilihan kami</span>@endif</div>
                    <p class="sk-plan-description">{{ $plan['description'] }}</p>
                    <p class="sk-plan-price">Rp{{ number_format($plan['price'], 0, ',', '.') }}<small>/ bulan</small></p>
                    <ul>
                        <li><span aria-hidden="true">✓</span><span>{{ $plan['pickup'] }} kali pengambilan per minggu</span></li>
                        <li><span aria-hidden="true">✓</span><span>Pengambilan oleh petugas</span></li>
                        @if (in_array('trash_bin', $plan['features'], true))
                            <li><span aria-hidden="true">✓</span><span>Pinjaman tempat sampah</span></li>
                            <li><span aria-hidden="true">✓</span><span>Wadah sampah terpilah</span></li>
                        @endif
                        @if (in_array('priority_schedule', $plan['features'], true))
                            <li><span aria-hidden="true">✓</span><span>Prioritas jadwal &amp; dukungan</span></li>
                        @endif
                    </ul>
                    <a href="{{ route('subscriptions.checkout', $plan['slug']) }}" class="sk-button {{ $plan['slug'] === 'standard' ? '' : 'sk-button--outline' }}">Pilih {{ $plan['name'] }} <span aria-hidden="true">↗</span></a>
                </article>
            @endforeach
        </div>
        <details class="sk-comparison">
            <summary>Bandingkan seluruh fasilitas paket <span class="sk-arrow" aria-hidden="true">↓</span></summary>
            @include('components.service-comparison', ['plans' => $householdPlans, 'features' => $householdFeatures, 'label' => 'Perbandingan paket rumah tangga'])
        </details>
        <p class="sk-service-note">Harga berlaku per bulan. Pengambilan mengikuti jadwal dan wilayah operasional. Tempat sampah adalah fasilitas pinjaman selama langganan aktif. Poin Bank Sampah dan penukaran kupon masih dalam pengembangan.</p>
    </section>

    <section id="corporate-plans" class="sk-corporate sk-section">
        <div class="sk-wrap">
            <div class="sk-corporate-head">
                <div><p class="sk-eyebrow text-[#dce9b6]">02 / Untuk perusahaan</p><h2 class="sk-heading">Kebutuhan berbeda.<br>Pendekatan yang<br><em>lebih personal.</em></h2></div>
                <p class="sk-copy">Dari volume hingga area operasional, kami mulai dengan memahami tempat kerjamu. Harga dan fasilitas ditentukan dalam penawaran, bukan paket yang dipaksakan.</p>
            </div>
            <div class="sk-contracts">
                @foreach ($corporatePlans as $plan)
                    <article class="sk-contract">
                        <span class="sk-number text-[#dce9b6]">{{ $plan['slug'] === 'monthly' ? '01 BULAN' : '12 BULAN' }} / HARGA SESUAI PENAWARAN</span>
                        <h3>{{ $plan['name'] }}</h3>
                        <p>{{ $plan['description'] }}</p>
                        <a href="{{ route('company-requests.create', ['period' => $plan['slug']]) }}" class="sk-button sk-button--light">Ajukan kebutuhan {{ $plan['slug'] === 'monthly' ? 'bulanan' : 'tahunan' }} <span aria-hidden="true">↗</span></a>
                    </article>
                @endforeach
            </div>
            <details class="sk-comparison">
                <summary>Lihat perbandingan fasilitas kerja sama <span class="sk-arrow" aria-hidden="true">↓</span></summary>
                @include('components.service-comparison', ['plans' => $corporatePlans, 'features' => $corporateFeatures, 'label' => 'Perbandingan paket perusahaan'])
            </details>
            <p class="sk-service-note">Alur pengajuan: kirim kebutuhan → tinjau penawaran admin → setujui → lakukan pembayaran. Volume, lokasi, frekuensi, fasilitas, dan ketentuan akhir dicantumkan dalam kesepakatan. Limbah B3 dan medis tidak termasuk layanan reguler.</p>
        </div>
    </section>

    <section id="how-it-works" class="sk-wrap sk-section">
        <div class="sk-process-grid">
            <div><p class="sk-eyebrow">03 / Tidak perlu rumit</p><h2 class="sk-heading">Kenali langkahnya.<br>Mulai <em>perlahan saja.</em></h2><p class="sk-copy mt-5">Ada proses yang jelas sebelum layanan dimulai. Kamu bisa memeriksa tagihan dan langganan melalui akunmu.</p></div>
            <ol class="sk-process-list">
                @foreach ([
                    ['Daftar & pilih kebutuhan', 'Buat akun personal untuk paket rumah tangga, atau akun perusahaan untuk mengajukan kebutuhan khusus. Akun perlu disetujui terlebih dahulu.'],
                    ['Periksa & bayar', 'Baca rincian paket atau penawaran yang disetujui. Pembayaran diproses melalui metode yang tersedia, dan diverifikasi sebelum layanan aktif.'],
                    ['Siapkan & pilah', 'Koordinasikan jadwal sesuai layanan dan wilayah. Siapkan sampah terpilah agar proses pengambilan serta pengelolaannya lebih tertata.'],
                ] as [$title, $description])
                    <li><span class="sk-number mt-2">0{{ $loop->iteration }}</span><div><h3>{{ $title }}</h3><p>{{ $description }}</p></div><span class="sk-arrow" aria-hidden="true">↗</span></li>
                @endforeach
            </ol>
        </div>
    </section>
    <section id="faq" class="sk-wrap sk-section sk-rule">
        <div class="sk-faq-layout">
            <div><p class="sk-eyebrow">04 / Biar lebih jelas</p><h2 class="sk-heading">Mungkin ini<br>yang ingin<br>kamu <em>tanyakan.</em></h2></div>
            <div>
                @foreach ($faqs as [$question, $answer])
                    <details class="sk-faq"><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
                @endforeach
            </div>
        </div>
    </section>
@endsection
