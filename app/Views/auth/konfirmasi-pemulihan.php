<?= $this->extend('layouts/auth') ?>

<?= $this->section('bodyClass') ?>auth-confirm<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/**
 * HALAMAN KONFIRMASI PEMULIHAN (setelah email instruksi dikirim)
 * Lokasi: app/Views/auth/konfirmasi-pemulihan.php
 *
 * Teks sengaja netral ("Jika alamat email terdaftar...") supaya halaman ini
 * tidak membocorkan apakah sebuah email terdaftar atau tidak.
 * Route kirim ulang: POST lupa-password/kirim-ulang (beri throttling di server).
 */
/* Ikon SVG (tertanam, tidak perlu ui_helper.php) */
if (! function_exists('icon')) {
    function icon(string $name, string $class = 'ic'): string
    {
        static $paths = [
            'user'         => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'phone'        => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
            'mail'         => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'mail-check'   => '<path d="M21 10V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h8"/><path d="m3 8 9 6 9-6"/><path d="m16 19 2 2 4-4"/>',
            'lock'         => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
            'lock-rotate'  => '<path d="M20 12a8 8 0 1 1-3-6.2M20 4v4h-4"/><rect x="9" y="11" width="6" height="5" rx="1"/>',
            'shield'       => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
            'shield-check' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
            'eye'          => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'eye-off'      => '<path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0 1 12 5c6 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6C3.7 8.4 2 12 2 12s4 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
            'sparkle'      => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 3v4M17 5h4M5 17v4M3 19h4"/>',
            'arrow-right'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'arrow-left'   => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'check'        => '<path d="m5 12 5 5 9-10"/>',
            'store'        => '<path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 20v-6h6v6"/>',
            'sliders'      => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M6 14v6"/>',
            'headset'      => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/><path d="M19 20c0 1.5-2 2-5 2"/>',
            'key'          => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
            'zap'          => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
            'badge-check'  => '<path d="M12 2l2.4 1.8 3-.2 1 2.8 2.5 1.7-.9 2.9.9 2.9-2.5 1.7-1 2.8-3-.2L12 22l-2.4-1.8-3 .2-1-2.8L3.1 16l.9-2.9L3.1 10l2.5-1.7 1-2.8 3 .2z"/><path d="m9 12 2 2 4-4"/>',
            'clock'        => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'timer'        => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/>',
            'compass'      => '<circle cx="12" cy="12" r="9"/><path d="m15 9-2 5-5 1 2-5z"/>',
            'truck'        => '<path d="M2 6h11v10H2zM13 9h4l4 4v3h-8"/><circle cx="6.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/>',
        ];

        return '<svg class="' . esc($class, 'attr') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
            . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . ($paths[$name] ?? '') . '</svg>';
    }
}
?>

<div class="auth-split auth-split--help">

    <!-- ===== PANEL KIRI ===== -->
    <section class="auth-panel">
        <span class="pill-soft"><?= icon('shield-check') ?> BANTUAN &amp; PEMULIHAN AKUN</span>

        <div class="panel-copy">
            <h1>Jangan Khawatir,<br><em>Kami Siap Membantu!</em></h1>
            <p>Pulihkan akses akunmu dengan mudah agar kamu bisa kembali menikmati pengalaman belanja komoditas dan sembako berkualitas di Grosir Bu Dewi.</p>
        </div>

        <div class="panel-visual panel-visual--framed">
            <img src="<?= base_url('assets\images\landing\artisan_woven_wicker_shopping_basket_overflowing_with_vibrant_fresh_indonesian (1).png') ?>" alt="Keranjang anyaman berisi sembako dan sayur segar">

            <div class="chip chip-top-left">
                <span class="chip-icon is-yellow"><?= icon('zap') ?></span>
                <div><small class="chip-kicker">LAYANAN</small><b class="chip-big">Bantuan Cepat</b></div>
            </div>

            <div class="chip chip-bottom-right">
                <span class="chip-icon is-soft"><?= icon('headset') ?></span>
                <div><small class="chip-kicker">MITRA SIAGA</small><b class="chip-big">Dukungan 24/7</b></div>
            </div>
        </div>

        <div class="tiles tiles--left">
            <div class="tile">
                <b><?= icon('lock-rotate') ?> Sandi Aman</b>
                <small>Enkripsi standar industri untuk proteksi total transaksi.</small>
            </div>
            <div class="tile">
                <b><?= icon('timer') ?> Tautan 60 Mnt</b>
                <small>Validitas terbatas demi menjaga privasi tokomu.</small>
            </div>
            <div class="tile">
                <b><?= icon('truck') ?> Grosir Lancar</b>
                <small>Lanjutkan pesanan partai besar tanpa terhambat.</small>
            </div>
        </div>
    </section>

    <!-- ===== KARTU KONFIRMASI ===== -->
    <section class="auth-card auth-card--center auth-card--accent">
        <div class="seal">
            <span class="seal-outer"><span class="seal-inner"><?= icon('mail-check') ?></span></span>
            <span class="seal-badge"><?= icon('check') ?></span>
        </div>

        <span class="pill-soft pill-soft--center">INSTRUKSI TERKIRIM</span>
        <h2 class="center">Periksa Email Kamu</h2>
        <p class="lead lead--dark center">Jika alamat email terdaftar pada sistem kami, instruksi pemulihan kata sandi telah dikirimkan. Silakan periksa kotak masuk utama, serta folder <b>spam</b> atau <b>promosi</b> Anda.</p>

        <div class="info-box">
            <span class="info-icon"><?= icon('clock') ?></span>
            <div>
                <b>Masa Berlaku Terbatas</b>
                <p>Tautan pemulihan hanya berlaku selama <b>60 menit</b>. Jangan bagikan tautan ini kepada siapapun demi menjaga kerahasiaan katalog harga kemitraan tokomu.</p>
            </div>
        </div>

        <a href="<?= base_url('login') ?>" class="btn-submit btn-submit--link">
            <?= icon('arrow-left') ?> <span>Kembali ke Halaman Masuk</span>
        </a>

        <form action="<?= base_url('lupa-password/kirim-ulang') ?>" method="post" class="resend" id="resendForm" data-seconds="60">
            <?= csrf_field() ?>
            <span>Tidak menerima email instruksi?</span>
            <button type="submit" class="link-btn" id="resendBtn" disabled>Kirim Ulang</button>
            <span class="resend-timer" id="resendTimer">(60s)</span>
        </form>

        <div class="or"><span>ATAU</span></div>

        <p class="switch switch--back">
            <a href="<?= base_url('/') ?>"><?= icon('store') ?> Kembali ke Beranda Belanja Grosir Bu Dewi</a>
        </p>

        <div class="note-box">
            <?= icon('compass') ?>
            <p>Mitra tidak akan pernah meminta kata sandi Anda melalui telepon, SMS, maupun chat pribadi.</p>
        </div>
    </section>

</div>
<?= $this->endSection() ?>