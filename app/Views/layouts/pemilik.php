<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($title ?? 'Grosir Bu Dewi') ?></title>

    <link rel="stylesheet"
          href="<?= base_url('assets/css/pelanggan-dashboard.css') ?>">
</head>
<body>

<header class="site-header">
    <div class="header-inner">

        <a href="<?= site_url('pelanggan/dashboard') ?>" class="brand">
            <span class="brand-icon">🛒</span>
            <span>
                <b>GROSIR BU DEWI</b>
                <small>SEMBAKO & KEBUTUHAN HARIAN</small>
            </span>
        </a>

        <nav class="main-nav">
            <a class="active" href="<?= site_url('pelanggan/dashboard') ?>">
                Beranda
            </a>

            <a href="<?= site_url('pelanggan/katalog') ?>">
                Katalog
            </a>

            <a href="<?= site_url('pelanggan/pesanan') ?>">
                Pesanan Saya
            </a>

            <a href="<?= site_url('pelanggan/profil') ?>">
                Profil
            </a>
        </nav>

        <div class="header-user">

            <a href="<?= site_url('pelanggan/keranjang') ?>"
               class="cart-icon">
                🛍️
                <span>0</span>
            </a>

            <div class="user-detail">
                <b><?= esc($namaPelanggan ?? 'Pelanggan') ?></b>
                <small>Member Silver</small>
            </div>

            <div class="user-avatar">👤</div>

        </div>
    </div>
</header>

<?= $this->renderSection('content') ?>

<footer class="footer">

    <div class="footer-container">

        <div class="footer-about">

            <div class="brand">
                <span class="brand-icon">🛒</span>
                <span>
                    <b>GROSIR BU DEWI</b>
                    <small>SEMBAKO & KEBUTUHAN HARIAN</small>
                </span>
            </div>

            <p>
                Pusat grosir dan kebutuhan harian terpercaya.
                Menyediakan berbagai sembako dan barang kebutuhan
                keluarga untuk rumah tangga maupun warung.
            </p>

            <span class="footer-label">
                🌾 Pilihan Grosir Murah & Terpercaya
            </span>

        </div>

        <div class="footer-menu">
            <h4>Navigasi</h4>
            <a href="#">Tentang Kami</a>
            <a href="<?= site_url('pelanggan/katalog') ?>">Katalog Sembako</a>
            <a href="<?= site_url('pelanggan/pesanan') ?>">Riwayat Pesanan</a>
            <a href="#">Cara Belanja</a>
            <a href="#">FAQ & Bantuan</a>
        </div>

        <div class="footer-contact">
            <h4>Kontak & Lokasi</h4>
            <p>▣ Alamat toko Grosir Bu Dewi</p>
            <p>▣ Medan, Sumatera Utara</p>
            <p>◉ Jam Operasional: 06.00–20.00 WIB</p>
        </div>

        <div class="footer-payment">
            <h4>Metode Belanja</h4>

            <div class="payment-card">
                <b>▣ Sistem Ambil Mandiri</b>

                <p>
                    Barang disiapkan terlebih dahulu
                    dan pelanggan mengambilnya langsung
                    di toko.
                </p>

                <small>💳 Bayar Tunai & QRIS</small>
            </div>
        </div>

    </div>

    <div class="footer-bottom">
        © <?= date('Y') ?> Hak Cipta Dilindungi Grosir Bu Dewi.
    </div>

</footer>

<?= $this->renderSection('scripts') ?>

</body>
</html>
