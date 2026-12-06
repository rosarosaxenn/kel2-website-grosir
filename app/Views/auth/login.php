<?= $this->extend('layouts/auth') ?>

<?= $this->section('bodyClass') ?>auth-login<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/**
 * HALAMAN MASUK
 * Lokasi: app/Views/auth/login.php
 * Field: role (pemilik|karyawan|pelanggan), email, password, remember
 * PENTING: server wajib memastikan role yang dipilih cocok dengan role akun di database.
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

$roles = [
    'pemilik'   => ['Pemilik',   'Toko',         'store'],
    'karyawan'  => ['Karyawan',  'Kelola Produk', 'sliders'],
    'pelanggan' => ['Pelanggan', 'Belanja & Order', 'user'],
];
$selectedRole = old('role') ?: 'pelanggan';
$errors = session('errors') ?? [];
?>

<div class="auth-split">

    <!-- ===== PANEL KIRI ===== -->
    <section class="auth-panel">
        <div class="panel-copy">
            <h1>Senang Melihatmu<br><em>Kembali!</em></h1>
            <p>Temukan kebutuhan harianmu dan nikmati pengalaman belanja yang lebih praktis bersama Grosir Bu Dewi.</p>
        </div>

        <div class="panel-visual">
            <span class="blob" aria-hidden="true"></span>
            <img src="<?= base_url('assets/images/landing/artisan_woven_wicker_shopping_basket_overflowing_with_vibrant_fresh_indonesian (1).png') ?>" alt="Keranjang kebutuhan harian Grosir Bu Dewi">

            <div class="chip chip-top">
                <span class="chip-icon is-soft"><?= icon('sparkle') ?></span>
                <div><b>Segar &amp; Lengkap</b><small>Langsung dari petani</small></div>
            </div>

            <div class="chip chip-bottom">
                <span class="chip-icon is-dark"><?= icon('shield-check') ?></span>
                <div><b>Kualitas Terjamin</b><small>100% Produk Halal &amp; Asli</small></div>
            </div>
        </div>
    </section>

    <!-- ===== KARTU FORM ===== -->
    <section class="auth-card">
        <header class="card-head">
            <div>
                <span class="eyebrow">SELAMAT DATANG KEMBALI</span>
                <h2>Masuk ke Akunmu</h2>
            </div>
            <span class="badge-verified"><?= icon('shield-check') ?> Akses Akun Terverifikasi</span>
        </header>

        <p class="lead">Masukkan informasi akun untuk melanjutkan aktivitas berbelanja dan operasional di Grosir Bu Dewi.</p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>

        <form action="<?= base_url('login') ?>" method="post" id="loginForm" novalidate>
            <?= csrf_field() ?>

            <fieldset class="field role-field">
                <div class="label-row">
                    <legend>Masuk sebagai <i class="req">*</i></legend>
                    <span class="label-note">Pilih profil akun yang sesuai</span>
                </div>

                <div class="roles">
                    <?php foreach ($roles as $value => [$label, $sub, $ico]): ?>
                        <label class="role">
                            <input type="radio" name="role" value="<?= esc($value) ?>" <?= $selectedRole === $value ? 'checked' : '' ?>>
                            <span class="role-card">
                                <span class="role-tick"><?= icon('check') ?></span>
                                <span class="role-icon"><?= icon($ico) ?></span>
                                <b><?= esc($label) ?></b>
                                <small><?= esc($sub) ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="field">
                <label for="email">Email <i class="req">*</i></label>
                <div class="input-wrap">
                    <span class="input-icon"><?= icon('mail') ?></span>
                    <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>"
                           placeholder="Masukkan alamat email" autocomplete="email" required>
                </div>
                <?php if (isset($errors['email'])): ?><p class="field-msg is-error"><?= esc($errors['email']) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="password">Kata Sandi <i class="req">*</i></label>
                <div class="input-wrap">
                    <span class="input-icon"><?= icon('lock') ?></span>
                    <input type="password" id="password" name="password"
                           placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    <button type="button" class="eye" data-toggle-password="#password" aria-label="Tampilkan kata sandi">
                        <?= icon('eye') ?>
                    </button>
                </div>
                <?php if (isset($errors['password'])): ?><p class="field-msg is-error"><?= esc($errors['password']) ?></p><?php endif; ?>
            </div>

            <div class="row-between">
                <label class="check">
                    <input type="checkbox" name="remember" value="1" <?= old('remember') ? 'checked' : '' ?>>
                    <span class="check-box"><?= icon('check') ?></span>
                    <span class="check-text">Ingat saya di perangkat ini</span>
                </label>
                <a href="<?= base_url('lupa-password') ?>" class="link-underline">Lupa Kata Sandi?</a>
            </div>

            <p class="field-msg is-error" id="formError" role="alert" hidden></p>

            <button type="submit" class="btn-submit">
                <span>Masuk Sekarang</span> <?= icon('arrow-right') ?>
            </button>
        </form>

        <p class="switch">Belum punya akun? <a href="<?= base_url('register') ?>" class="link-underline">Daftar sekarang</a></p>
    </section>

</div>
<?= $this->endSection() ?>