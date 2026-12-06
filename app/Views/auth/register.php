<?= $this->extend('layouts/auth') ?>

<?= $this->section('bodyClass') ?>auth-register<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
if (! function_exists('icon')) {
    function icon(string $name, string $class = 'ic'): string
    {
        static $paths = [
            'user'         => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'phone'        => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
            'mail'         => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'lock'         => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
            'shield'       => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
            'shield-check' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
            'eye'          => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'sparkle'      => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 3v4M17 5h4M5 17v4M3 19h4"/>',
            'arrow-right'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'check'        => '<path d="m5 12 5 5 9-10"/>',
        ];

        return '<svg class="' . esc($class, 'attr') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
            . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . ($paths[$name] ?? '') . '</svg>';
    }
}
$errors = session('errors') ?? [];
?>

<div class="auth-split">

    <section class="auth-panel">
        <div class="panel-copy">
            <h1>Mulai Belanja<br><em>Lebih Praktis!</em></h1>
            <p>Bergabunglah bersama Grosir Bu Dewi dan nikmati kemudahan menemukan berbagai kebutuhan harian dengan harga jelas dan pengiriman cepat.</p>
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

    <section class="auth-card">
        <header class="card-head">
            <div>
                <span class="eyebrow">BUAT AKUN BARU</span>
                <h2>Daftar sebagai Pelanggan</h2>
            </div>
        </header>

        <p class="lead">Buat akun untuk mulai menikmati pengalaman belanja yang lebih mudah dan hemat bersama Grosir Bu Dewi.</p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (! empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('register') ?>" method="post" id="registerForm" novalidate>
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="field">
                    <label for="nama">Nama Lengkap <i class="req">*</i></label>
                    <div class="input-wrap">
                        <span class="input-icon"><?= icon('user') ?></span>
                        <input type="text" id="nama" name="nama" value="<?= esc(old('nama')) ?>"
                               placeholder="Masukkan nama lengkap" autocomplete="name" required>
                    </div>
                </div>

                <div class="field">
                    <label for="nomor_whatsapp">Nomor WhatsApp <i class="req">*</i></label>
                    <div class="input-wrap">
                        <span class="input-icon"><?= icon('phone') ?></span>
                        <input type="tel" id="nomor_whatsapp" name="nomor_whatsapp" value="<?= esc(old('nomor_whatsapp')) ?>"
                               placeholder="Contoh: 081234567890" inputmode="tel" autocomplete="tel" required>
                    </div>
                </div>
            </div>

            <div class="field">
                <label for="email">Email <i class="req">*</i></label>
                <div class="input-wrap">
                    <span class="input-icon"><?= icon('mail') ?></span>
                    <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>"
                           placeholder="Masukkan alamat email" autocomplete="email" required>
                </div>
            </div>

            <div class="field">
                <label for="password">Kata Sandi <i class="req">*</i></label>
                <div class="input-wrap">
                    <span class="input-icon"><?= icon('lock') ?></span>
                    <input type="password" id="password" name="password"
                           placeholder="Buat kata sandi minimal 8 karakter" autocomplete="new-password" minlength="8" required>
                    <button type="button" class="eye" data-toggle-password="#password" aria-label="Tampilkan kata sandi">
                        <?= icon('eye') ?>
                    </button>
                </div>

                <div class="strength" id="strength" data-level="0">
                    <div class="strength-row">
                        <span>Kekuatan Kata Sandi:</span>
                        <b id="strengthLabel">Belum diisi</b>
                    </div>
                    <div class="strength-bar" aria-hidden="true"><i></i><i></i><i></i></div>
                    <p class="hint">Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.</p>
                </div>
            </div>

            <div class="field">
                <label for="password_confirm">Konfirmasi Kata Sandi <i class="req">*</i></label>
                <div class="input-wrap">
                    <span class="input-icon"><?= icon('shield') ?></span>
                    <input type="password" id="password_confirm" name="password_confirm"
                           placeholder="Masukkan kembali kata sandi" autocomplete="new-password" required>
                    <button type="button" class="eye" data-toggle-password="#password_confirm" aria-label="Tampilkan konfirmasi kata sandi">
                        <?= icon('eye') ?>
                    </button>
                </div>
                <p class="field-msg" id="matchMsg" aria-live="polite"></p>
            </div>

            <label class="check">
                <input type="checkbox" name="terms" value="1" id="terms" required>
                <span class="check-box"><?= icon('check') ?></span>
                <span class="check-text">
                    Saya menyetujui <a href="<?= base_url('syarat-ketentuan') ?>" class="link-strong">Syarat dan Ketentuan</a>
                    serta <a href="<?= base_url('kebijakan-privasi') ?>" class="link-strong">Kebijakan Privasi</a> Grosir Bu Dewi.
                </span>
            </label>

            <p class="field-msg is-error" id="formError" role="alert" hidden></p>

            <button type="submit" class="btn-submit">
                <span>Daftar Sekarang</span> <?= icon('arrow-right') ?>
            </button>
        </form>

        <p class="switch">Sudah punya akun? <a href="<?= base_url('login') ?>" class="link-underline">Masuk di sini</a></p>
    </section>

</div>
<?= $this->endSection() ?>