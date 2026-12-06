<?php
// ---- LOGO: cari otomatis file di public/assets/images/logo/ (sama seperti navbar) ----
if (empty($logoUrl)) {
    $dir      = FCPATH . 'assets/images/logo/';
    $kandidat = [
        'Logo Grosir Bu Dewi Berwarna-warni.png',
        'Logo Grosir Bu Dewi Berwarna-warni.jpg',
        'Logo Grosir Bu Dewi Berwarna-warni.webp',
        'logo.png', 'logo.webp', 'logo.jpg', 'logo.jpeg', 'logo.svg', 'Logo.png', 'Logo.jpg',
    ];

    $fileLogo = '';
    foreach ($kandidat as $f) {
        if (is_file($dir . $f)) { $fileLogo = $f; break; }
    }

    // Cadangan: ambil gambar pertama yang ada di folder logo/
    if ($fileLogo === '' && is_dir($dir)) {
        foreach ((array) scandir($dir) as $f) {
            if (preg_match('/\.(png|jpe?g|webp|svg)$/i', $f) && is_file($dir . $f)) { $fileLogo = $f; break; }
        }
    }

    // rawurlencode supaya spasi & karakter khusus di nama file aman di URL
    $logoUrl = rtrim(base_url(), '/') . '/assets/images/logo/' . rawurlencode($fileLogo !== '' ? $fileLogo : 'logo.png');
}
?>
<footer class="footer">
    <div class="footer__inner">
        <div class="footer__brand">
            <a href="<?= base_url('pelanggan/dashboard') ?>" class="brand"><img src="<?= $logoUrl ?>" alt="Logo Grosir Bu Dewi"><strong>GROSIR BU DEWI</strong></a>
            <p>Pusat Grosir &amp; Eceran Kebutuhan Harian Terpercaya. Menghubungkan pasokan sembako dan bahan kuliner berkualitas untuk kebutuhan rumah tangga maupun mitra usaha warung.</p>
            <span class="chip chip--outline"><span class="material-symbols-outlined">verified</span>Pilihan Grosir Murah &amp; Teruji</span>
        </div>
        <div>
            <h4>Navigasi</h4>
            <ul class="links">
                <li><a href="#">Tentang Kami</a></li>
                <li><a href="<?= base_url('pelanggan/katalog') ?>">Katalog Sembako</a></li>
                <li><a href="#">Kategori Produk</a></li>
                <li><a href="#">Cara Belanja</a></li>
                <li><a href="#">FAQ &amp; Bantuan</a></li>
            </ul>
        </div>
        <div>
            <h4>Kontak &amp; Lokasi</h4>
            <ul class="contact">
                <li><span class="material-symbols-outlined">storefront</span>Jl. Karya Gang Cimacan Ujung No. 14.</li>
                <li><span class="material-symbols-outlined">chat</span>WhatsApp: 0838-5173-0071</li>
                <li><span class="material-symbols-outlined">schedule</span>Setiap Hari 05.00 - 20.00 WIB</li>
            </ul>
        </div>
        <div>
            <h4>Metode Belanja</h4>
            <div class="method">
                <b><span class="material-symbols-outlined">shopping_bag</span>Sistem Ambil Mandiri</b>
                <p>Sistem Ambil Mandiri di Toko (Self Pick-up) &amp; Bayar Kasir Tunai/QRIS secara cepat tanpa antre.</p>
                <small><span class="material-symbols-outlined">payments</span>Bayar Kasir: Tunai &amp; QRIS</small>
            </div>
        </div>
    </div>
    <div class="footer__copy">© <?= date('Y') ?>. Hak Cipta Dilindungi Undang-Undang.</div>
</footer>