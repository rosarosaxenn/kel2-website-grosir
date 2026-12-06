<?php
/**
 * GROSIR BU DEWI - LANDING PAGE (View CodeIgniter 4)
 * Disesuaikan dengan desain Figma "Grosir Bu Dewi - Landing Page"
 */

$paths = [
    'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    'cart'    => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 11.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 7H6"/>',
    'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'grid'    => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14a5 5 0 0 1 4.5 5"/>',
    'zap'     => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
    'badge'   => '<path d="M12 2l2.4 1.8 3-.2 1 2.8 2.5 1.7-.9 2.9.9 2.9-2.5 1.7-1 2.8-3-.2L12 22l-2.4-1.8-3 .2-1-2.8L3.1 16l.9-2.9L3.1 10l2.5-1.7 1-2.8 3 .2z"/><path d="m9 12 2 2 4-4"/>',
    'leaf'    => '<path d="M11 20A7 7 0 0 1 4 13c0-6 7-9 16-9 0 9-3 16-9 16z"/><path d="M4 21c3-6 7-9 12-11"/>',
    'truck'   => '<path d="M2 6h11v10H2zM13 9h4l4 4v3h-8"/><circle cx="6.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/>',
    'chat'    => '<path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12z"/>',
    'store'   => '<path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 20v-6h6v6"/>',
    'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'shield'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    'left'    => '<path d="m15 6-6 6 6 6"/>',
    'right'   => '<path d="m9 6 6 6-6 6"/>',
    'plus'    => '<path d="M12 5v14M5 12h14"/>',
    'basket'  => '<path d="M5 11l3-7M19 11l-3-7M2 11h20l-2 9H4zM9 15v2M12 15v2M15 15v2"/>',
    'tag'     => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1"/>',
    'bag'     => '<path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 0 1 6 0v2"/>',
    'heart'   => '<path d="M12 8c-1.5-3-6-2-6 1.5C6 12 12 16 12 16s6-4 6-6.5C18 6 13.5 5 12 8z"/><path d="M2 20h5l4 1.5 6-2"/>',
    'pin'     => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    'external'=> '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'send'    => '<path d="M4 4l16 8-16 8 3-8z"/><path d="M7 12h8"/>',
];

$ic = static function (string $name) use ($paths): string {
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
};

$whatsappNumber  = '6283851730071';
$whatsappDisplay = '+62 838-5173-0071';
$address         = 'Jl. Karya Gang Cimacan Ujung No. 14.';

$benefits = [
    ['basket', 'yellow', 'Pilihan Produk Lengkap',
        'Berbagai kebutuhan sembako, bumbu, hingga sayur segar tersedia lengkap dalam satu tempat.'],
    ['tag', 'yellow', 'Harga Produk Jelas',
        'Informasi harga transparan, baik per satuan maupun per karton atau karung'],
    ['bag', 'lilac', 'Belanja Lebih Praktis',
        'Temukan dan pesan produk sembako langsung lewat WhatsApp dan website dengan konfirmasi cepat.'],
    ['heart', 'pink', 'Pelayanan Pelanggan',
        'Pelayanan ramah dan sigap yang selalu mengutamakan kepuasan belanja keluarga serta mitra usaha Anda.'],
];

$categories = [
    ['Sembako',      'sembako.jpg', '120+ PRODUK',     'Beras, Minyak Goreng, Gula & Terigu'],
    ['Buah Buahan',  'buah.jpg',    '80+ PILIHAN',     'Pisang, Jeruk Medan, Pepaya, Semangka'],
    ['Sayuran',      'sayur.jpg', '65+ SAYUR SEGAR', 'Bayam, Cabai Rawit, Tomat, Bawang'],
    ['Jajanan',      'jajanan.jpg', '50+ PILIHAN',     'Keripik, Biskuit & Kue Tradisional'],
    ['Minuman',      'minuman.jpg', '40+ PILIHAN',     'Teh, Kopi, Sirup & Air Mineral'],
    ['Lainnya',      'lainnya.jpg', '90+ PRODUK',      'Sabun, Deterjen & Kebutuhan Rumah'],
];

// [nama, gambar, kategori(data), label kategori, deskripsi, harga, badge]
$products = [
    ['Beras Pandan Wangi 5kg',     'beras.jpg',   'sembako', 'SEMBAKO',        'Pulen, wangi, dan cocok untuk konsumsi harian keluarga.', 'Rp74.500', 'TERLARIS'],
    ['Minyak Kelapa Bumi 2L',      'minyak.jpg',  'sembako', 'SEMBAKO',        'Minyak goreng jernih, hemat, dan tidak mudah berbau.',   'Rp48.000', ''],
    ['Gula Pasir Kristal Putih',   'gula.jpg',    'sembako', 'SEMBAKO',        'Gula kristal putih bersih untuk dapur dan usaha.',       'Rp17.500', ''],
    ['Pisang Cavendish 1 Sisir',   'pisang.jpg',  'buah',    'BUAH-BUAHAN',    'Manis, matang alami, dan dipilih dari kualitas terbaik.', 'Rp20.000', ''],
    ['Jeruk Medan Manis 1kg',      'jeruk.jpg',   'buah',    'BUAH-BUAHAN',    'Jeruk segar dengan rasa manis dan kaya vitamin C.',      'Rp22.000', ''],
    ['Tomat Merah Segar 1kg',      'tomat.jpg',   'sayur',   'SAYURAN',        'Tomat merah segar, cocok untuk masakan dan sambal.',     'Rp14.000', ''],
    ['Sayur Segar Ikat',           'sayur.jpg',   'sayur',   'SAYURAN',        'Sayur hijau segar yang dipetik setiap hari.',            'Rp8.600',  ''],
    ['Paket Jajanan Tradisional',  'jajanan.jpg', 'jajanan', 'JAJANAN',        'Aneka jajanan tradisional siap untuk acara keluarga.',   'Rp25.000', ''],
];

$tabs = [
    'semua'   => 'Semua',
    'sembako' => 'Sembako',
    'buah'    => 'Buah-Buahan',
    'sayur'   => 'Sayur-Sayuran',
    'jajanan' => 'Jajanan',
];

// [nama, gambar, label, deskripsi, harga]
$bestSellers = [
    ['Beras Rajalele Super 25kg',          'beras.jpg',  'TERLARIS',      'Beras pulen pilihan untuk warung dan rumah tangga.',   'Rp325.000'],
    ['Minyak Goreng Sania Karton (6x2L)',  'minyak.jpg', 'PALING DICARI', 'Satu karton hemat untuk stok warung Anda.',            'Rp290.000'],
    ['Gula Pasir Kristal 50kg (Karung)',   'gula.jpg',   'PARTAI BESAR',  'Harga karung lebih hemat untuk kebutuhan partai besar.', 'Rp620.000'],
    ['Telur Ayam Ras 1 Peti',              'telur.jpg',  'STOK SIAP',     'Telur segar siap kirim setiap hari.',                  'Rp480.000'],
];

$aboutFeatures = [
    ['basket', 'Pilihan Kebutuhan Harian', 'Ratusan produk sembako, bumbu, buah, dan sayur tersedia lengkap.'],
    ['bag',    'Produk Beragam & Stok Siap', 'Stok selalu terjaga sehingga pesanan Anda cepat diproses.'],
    ['heart',  'Pelayanan Ramah & Amanah', 'Kehangatan khas pasar tradisional berpadu sistem pemesanan modern yang cepat dan teratur.'],
];

$needs = [
    'Belanja Retail Kebutuhan Rumah Tangga',
    'Pembelian Grosir / Partai Besar',
    'Kerjasama Warung & Toko',
    'Pengiriman & Kargo',
    'Lainnya',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Grosir Bu Dewi | Sembako & Kebutuhan Harian') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= base_url('assets/css/landing.css') ?>">
</head>
<body>

<!-- ================= HEADER ================= -->
<header class="header">
    <div class="container nav-wrapper">

        <a href="<?= base_url('/') ?>" class="brand" aria-label="Grosir Bu Dewi">
            <img src="<?= base_url('assets/images/logo/Logo Grosir Bu Dewi Berwarna-warni.png') ?>" alt="Grosir Bu Dewi">
        </a>

        <nav class="navigation" id="navigation" aria-label="Navigasi utama">
            <div class="nav-links">
                <a href="#beranda" class="active">Beranda</a>
                <a href="#produk">Belanja</a>
                <a href="#kategori">Kategori</a>
                <a href="#tentang">Tentang Kami</a>
                <a href="#kontak">Kontak</a>
            </div>

            <form class="nav-search" action="<?= base_url('register') ?>" method="get" role="search">
                <?= $ic('search') ?>
                <input type="search" name="q" placeholder="Cari sembako grosir..." aria-label="Cari produk">
            </form>

            <a href="<?= base_url('register') ?>" class="cart-link" aria-label="Keranjang belanja">
                <?= $ic('cart') ?>
                <span class="cart-badge" id="cartBadge">3</span>
            </a>

            <a href="<?= base_url('login') ?>" class="btn-outline">Masuk</a>
            <a href="<?= base_url('register') ?>" class="btn-primary">Daftar</a>
        </nav>

        <button class="menu-toggle" id="menuToggle" aria-label="Buka menu" aria-expanded="false">☰</button>
    </div>
</header>

<main>

<!-- ================= HERO ================= -->
<section class="hero" id="beranda">
    <div class="container hero-grid">

        <div class="hero-content">
            <span class="pill"><i></i>SELAMAT DATANG DI GROSIR BU DEWI</span>

            <h1>
                Semua Kebutuhan Harianmu,
                <em>Lebih Mudah</em> di Sini!
            </h1>

            <div class="hero-highlight">
                <span class="hero-highlight-icon"><?= $ic('bag') ?></span>
                <span>Menyediakan:</span>
                <strong id="typedText" data-words='["Semua Kebutuhan Harian","Sembako Grosir & Retail","Buah & Sayur Segar","Pengiriman Sameday"]'>Semua Kebutuhan Harian</strong><span class="caret"></span>
            </div>

            <p>
                Belanja kebutuhan harian lebih praktis dengan pilihan produk lengkap,
                harga yang jelas, dan pelayanan yang terpercaya untuk keluarga serta
                warung Anda.
            </p>

            <div class="hero-actions">
                <a href="<?= base_url('register') ?>" class="btn-primary">Belanja Sekarang <?= $ic('arrow') ?></a>
                <a href="#kategori" class="btn-light">Jelajahi Produk <?= $ic('grid') ?></a>
            </div>

            <div class="hero-stats">
                <div><?= $ic('users') ?><div><b>50+</b><small>Pelanggan Setia</small></div></div>
                <div><?= $ic('zap') ?><div><b>Sameday</b><small>Pengiriman Cepat</small></div></div>
                <div><?= $ic('badge') ?><div><b>100%</b><small>Mutu Terjamin</small></div></div>
            </div>
        </div>

        <div class="hero-image">
            <img src="<?= base_url('assets/images/landing/artisan_woven_wicker_shopping_basket_overflowing_with_vibrant_fresh_indonesian (1).png') ?>" alt="Keranjang kebutuhan harian Grosir Bu Dewi">

            <div class="floating-card card-top">
                <span class="fc-icon fc-yellow"><?= $ic('leaf') ?></span>
                <div><b>Segar Setiap Hari <?= $ic('badge') ?></b><small>Langsung dari Sumber Petani</small></div>
            </div>

            <div class="floating-card card-bottom">
                <span class="fc-icon fc-dark"><?= $ic('truck') ?></span>
                <div><b>Belanja Lebih Praktis</b><small>Harga Ramah di kantong</small></div>
            </div>
        </div>

    </div>
</section>

<!-- ================= BENEFITS ================= -->
<section class="benefits section">
    <div class="container">

        <div class="section-heading">
            <span class="eyebrow">KEUNGGULAN LAYANAN</span>
            <h2>Mengapa Berbelanja di Bu Dewi?</h2>
            <p>Komitmen kami memberikan kenyamanan dan efisiensi untuk belanja harian hingga partai besar.</p>
        </div>

        <div class="benefit-grid">
            <?php foreach ($benefits as $b): ?>
                <article class="benefit-card">
                    <div class="benefit-icon is-<?= esc($b[1]) ?>"><?= $ic($b[0]) ?></div>
                    <h3><?= esc($b[2]) ?></h3>
                    <p><?= esc($b[3]) ?></p>
                </article>
            <?php endforeach; ?>
        </div>

    </div>
</section>

<!-- ================= CATEGORY ================= -->
<section class="section category-section" id="kategori">
    <div class="container">

        <div class="section-heading heading-between">
            <div>
                <span class="eyebrow">KATALOG UTAMA</span>
                <h2>Belanja Berdasarkan Kategori</h2>
                <p>Temukan berbagai kebutuhan harian sesuai yang kamu cari dengan mudah dan cepat.</p>
            </div>
            <a href="<?= base_url('register') ?>" class="text-link">Lihat Semua Produk <?= $ic('right') ?></a>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $c): ?>
                <a href="<?= base_url('register') ?>" class="category-card">
                    <img src="<?= base_url('assets/images/landing/' . $c[1]) ?>" alt="<?= esc($c[0]) ?>" loading="lazy">
                    <div class="category-overlay">
                        <span class="category-tag"><?= esc($c[2]) ?></span>
                        <h3><?= esc($c[0]) ?></h3>
                        <p><?= esc($c[3]) ?></p>
                    </div>
                    <span class="category-arrow"><?= $ic('arrow') ?></span>
                </a>
            <?php endforeach; ?>
        </div>

    </div>
</section>

<!-- ================= FEATURED PRODUCTS ================= -->
<section class="section products-section" id="produk">
    <div class="container">

        <div class="products-head">
            <div>
                <span class="eyebrow">PILIHAN KAMI</span>
                <h2>Produk Pilihan Bu Dewi</h2>
                <p>Pilih kebutuhan harianmu dengan mudah melalui katalog produk.</p>
            </div>

            <div class="tabs" id="productTabs" role="tablist">
                <?php foreach ($tabs as $key => $label): ?>
                    <button type="button" role="tab" class="tab<?= $key === 'semua' ? ' active' : '' ?>"
                            data-filter="<?= esc($key) ?>"><?= esc($label) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="product-grid" id="productGrid">
            <?php foreach ($products as $p): ?>
                <article class="product-card" data-category="<?= esc($p[2]) ?>">
                    <div class="product-image">
                        <img src="<?= base_url('assets/images/landing/' . $p[1]) ?>" alt="<?= esc($p[0]) ?>" loading="lazy">
                        <?php if ($p[6] !== ''): ?>
                            <span class="product-label"><?= esc($p[6]) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <small><?= esc($p[3]) ?></small>
                        <h3><?= esc($p[0]) ?></h3>
                        <p><?= esc($p[4]) ?></p>
                        <div class="product-bottom">
                            <div class="price">
                                <span>Harga Satuan</span>
                                <strong><?= esc($p[5]) ?></strong>
                            </div>
                            <a href="<?= base_url('register') ?>" class="btn-add"><?= $ic('plus') ?> Tambah</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </div>
</section>

<!-- ================= BEST SELLING ================= -->
<section class="section best-section">
    <div class="container">

        <div class="products-head">
            <div>
                <span class="eyebrow">PALING BANYAK DICARI</span>
                <h2>Produk Terlaris</h2>
                <p>Produk kebutuhan harian yang menjadi pilihan pelanggan.</p>
            </div>
            <div class="carousel-nav">
                <button type="button" id="bestPrev" aria-label="Sebelumnya"><?= $ic('left') ?></button>
                <button type="button" id="bestNext" aria-label="Berikutnya"><?= $ic('right') ?></button>
            </div>
        </div>

        <div class="best-track" id="bestTrack">
            <?php foreach ($bestSellers as $b): ?>
                <article class="product-card best-card">
                    <div class="product-image">
                        <img src="<?= base_url('assets/images/landing/' . $b[1]) ?>" alt="<?= esc($b[0]) ?>" loading="lazy">
                        <span class="product-label"><?= esc($b[2]) ?></span>
                    </div>
                    <div class="product-info">
                        <small>PRODUK TERLARIS</small>
                        <h3><?= esc($b[0]) ?></h3>
                        <p><?= esc($b[3]) ?></p>
                        <div class="product-bottom">
                            <div class="price">
                                <span>Harga Mulai</span>
                                <strong><?= esc($b[4]) ?></strong>
                            </div>
                            <a href="<?= base_url('register') ?>" class="btn-add dark">Pesan</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </div>
</section>

<!-- ================= ABOUT ================= -->
<section class="section about-section" id="tentang">
    <div class="container about-grid">

        <div class="about-media">
            <div class="about-image">
                <img src="<?= base_url('assets/images/landing/unnamed (19).jpg') ?>" alt="Suasana Grosir Bu Dewi" loading="lazy">
            </div>
            <div class="about-badge">
                <?= $ic('badge') ?>
                <div><b>Melayani Sejak 2013</b><small>13 Tahun Dedikasi untuk Pelanggan</small></div>
            </div>
        </div>

        <div class="about-content">
            <span class="eyebrow">TENTANG KAMI</span>
            <h2>Lebih Dekat dengan <em>Grosir Bu Dewi</em></h2>

            <p>
                Grosir Bu Dewi hadir untuk membantu memenuhi kebutuhan harian melalui
                pilihan produk yang beragam, harga yang jelas, dan pengalaman belanja
                yang lebih praktis untuk keluarga maupun pelaku usaha.
            </p>

            <?php foreach ($aboutFeatures as $f): ?>
                <div class="about-feature">
                    <span><?= $ic($f[0]) ?></span>
                    <div><b><?= esc($f[1]) ?></b><p><?= esc($f[2]) ?></p></div>
                </div>
            <?php endforeach; ?>

            <a href="#kontak" class="btn-primary">Hubungi Kami <?= $ic('arrow') ?></a>
        </div>

    </div>
</section>

<!-- ================= CONTACT ================= -->
<section class="contact-section section" id="kontak">
    <div class="container">

        <div class="section-heading light-heading">
            <span class="eyebrow">PUSAT LAYANAN PELANGGAN</span>
            <h2>Ada yang Ingin Kamu Tanyakan?</h2>
            <p>Hubungi Admin untuk mendapatkan informasi lebih lanjut mengenai produk, kerjasama warung, dan layanan pengiriman kami.</p>
        </div>

        <div class="contact-grid">

            <div class="contact-list">

                <a class="contact-item" href="https://wa.me/<?= $whatsappNumber ?>" target="_blank" rel="noopener">
                    <span class="ci-icon"><?= $ic('chat') ?></span>
                    <div><small>Chat WhatsApp Resmi</small><b><?= esc($whatsappDisplay) ?></b></div>
                    <span class="ci-ext"><?= $ic('external') ?></span>
                </a>

                <div class="contact-item">
                    <span class="ci-icon"><?= $ic('store') ?></span>
                    <div><small>Alamat Toko</small><b>Grosir Bu Dewi</b><p><?= esc($address) ?></p></div>
                </div>

                <div class="contact-item">
                    <span class="ci-icon"><?= $ic('clock') ?></span>
                    <div><small>Jam Operasional Toko</small><b>05.00 – 20.00 WIB</b><p>Setiap Hari</p></div>
                </div>

                <div class="contact-item">
                    <span class="ci-icon"><?= $ic('mail') ?></span>
                    <div><small>Kemitraan &amp; Pertanyaan</small><b>layanan@grosirbudewi.id</b><p>Hotline CS: (021) 555-0001</p></div>
                </div>

            </div>

            <div class="contact-form">
                <span class="pill pill-small"><i></i>FORMULIR PERTANYAAN &amp; PESANAN KHUSUS</span>
                <h3>Form Pertanyaan</h3>
                <p class="form-note">Kami mencoba pesan Anda dalam kurun waktu maksimal 15 menit pada jam kerja.</p>

                <form id="contactForm" novalidate>
                    <div class="form-row">
                        <div class="field">
                            <label for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" placeholder="Contoh: Ibu Rina Susanti" required>
                        </div>
                        <div class="field">
                            <label for="nomor">Nomor WhatsApp / HP</label>
                            <input type="tel" id="nomor" name="nomor" placeholder="Contoh: 081234567890" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="kebutuhan">Jenis Kebutuhan</label>
                        <select id="kebutuhan" name="kebutuhan">
                            <?php foreach ($needs as $n): ?>
                                <option value="<?= esc($n) ?>"><?= esc($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="pesan">Isi Pesan atau Daftar Belanja</label>
                        <textarea id="pesan" name="pesan" rows="4" placeholder="Tuliskan daftar barang yang ingin ditanyakan beserta jumlahnya..." required></textarea>
                    </div>

                    <p class="form-error" id="formError" role="alert" hidden></p>

                    <div class="form-footer">
                        <span class="secure"><?= $ic('shield') ?> Data Anda aman &amp; terlindungi</span>
                        <button type="submit" class="btn-primary">Kirim Pesan <?= $ic('send') ?></button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</section>

</main>

<!-- ================= FOOTER ================= -->
<footer class="footer">
    <div class="container footer-grid">

        <div class="footer-brand">
            <img src="<?= base_url('assets\images\logo\Logo Grosir Bu Dewi Berwarna-warni.png') ?>" alt="Grosir Bu Dewi">
            <p>Grosir Bu Dewi menyediakan kebutuhan sembako grosir dan retail terlengkap, terjangkau, dan berkualitas terpercaya untuk keluarga dan usaha Anda.</p>
        </div>

        <div>
            <h3>Navigasi</h3>
            <a href="#beranda">Beranda</a>
            <a href="#produk">Belanja</a>
            <a href="#kategori">Kategori</a>
            <a href="#tentang">Tentang Kami</a>
            <a href="#kontak">Kontak</a>
        </div>

        <div>
            <h3>Belanja</h3>
            <a href="<?= base_url('register') ?>">Beras &amp; Biji-bijian</a>
            <a href="<?= base_url('register') ?>">Minyak &amp; Margarin</a>
            <a href="<?= base_url('register') ?>">Gula &amp; Bumbu</a>
            <a href="<?= base_url('register') ?>">Sayur &amp; Buah Segar</a>
            <a href="<?= base_url('register') ?>">Paket Grosir Sembako</a>
        </div>

        <div>
            <h3>Layanan Pelanggan</h3>
            <a href="#kontak">Cara Pemesanan</a>
            <a href="#kontak">Pengiriman Instan &amp; Kargo</a>
            <a href="#kontak">Garansi Mutu Produk</a>
            <a href="#kontak">FAQ</a>
        </div>

        <div class="footer-contact">
            <h3>Kontak &amp; Operasional</h3>
            <p><?= $ic('chat') ?> WhatsApp: <?= esc($whatsappDisplay) ?></p>
            <p><?= $ic('pin') ?> <?= esc($address) ?></p>
            <p><?= $ic('clock') ?> Setiap Hari: 05.00 – 20.00 WIB</p>
        </div>

    </div>

    <div class="container footer-bottom">
        © <?= date('Y') ?> Grosir Bu Dewi. Hak Cipta Dilindungi Undang-Undang.
    </div>
</footer>

<script src="<?= base_url('assets/js/landing.js') ?>"></script>
</body>
</html>