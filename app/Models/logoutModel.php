<?php
/**
 * DROPDOWN AKUN PELANGGAN + MODAL KELUAR
 * Lokasi: app/Views/pelanggan/Menu/usermenu.php
 * Dipanggil dari navbar: <?= $this->include('pelanggan/Menu/usermenu') ?>
 * Memakai $user dari controller: nama, foto, level (opsional), email (opsional)
 */
$namaUser  = $user['nama'] ?? session('nama') ?? 'Pelanggan';
$emailUser = $user['email'] ?? '';
$levelUser = $user['level'] ?? '';
$fotoUser  = $user['foto'] ?? '';
$inisial   = strtoupper(mb_substr($namaUser, 0, 1));
$svg = static function (string $paths): string {
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
};
$iconKeluar = '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>';
?>
<div class="user-menu" data-user-menu>
    <button type="button" class="user-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="userDropdown">
        <span class="user-name"><?= esc($namaUser) ?></span>
        <?= $svg('<path d="m6 9 6 6 6-6"/>') ?>
        <span class="user-avatar" aria-hidden="true">
            <?= esc($inisial) ?>
            <?php if ($fotoUser): ?><img src="<?= base_url($fotoUser) ?>" alt="" onerror="this.remove()"><?php endif; ?>
        </span>
    </button>

    <div class="user-dropdown" id="userDropdown" role="menu" hidden>
        <div class="ud-head">
            <span class="ud-avatar"><?= esc($inisial) ?></span>
            <div>
                <b><?= esc($namaUser) ?></b>
                <?php if ($emailUser): ?><small><?= esc($emailUser) ?></small><?php endif; ?>
            </div>
        </div>
        <span class="ud-badge"><?= $svg('<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>') ?> <?= esc($levelUser ?: 'Akun Pelanggan') ?></span>

        <a href="<?= base_url('pelanggan/profil') ?>" class="ud-item" role="menuitem">
            <?= $svg('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>') ?> Profil Saya
        </a>
        <a href="<?= base_url('pelanggan/pesanan') ?>" class="ud-item" role="menuitem">
            <?= $svg('<path d="M4 7h16v13H4zM4 7l2-3h12l2 3M10 12h4"/>') ?> Pesanan Saya
        </a>

        <div class="ud-sep"></div>

        <button type="button" class="ud-item ud-logout" data-open-logout role="menuitem">
            <?= $svg($iconKeluar) ?> Keluar Akun
        </button>
    </div>
</div>

<!-- Modal konfirmasi keluar (dipindah ke <body> oleh user-menu.js agar tidak terpotong navbar) -->
<div class="logout-modal" id="logoutModal" hidden>
    <div class="logout-box" role="dialog" aria-modal="true" aria-labelledby="logoutTitle">
        <span class="lo-icon"><?= $svg($iconKeluar) ?></span>
        <h3 id="logoutTitle">Keluar dari akun?</h3>
        <p>Kamu perlu masuk lagi untuk melanjutkan belanja di Grosir Bu Dewi.</p>
        <form action="<?= base_url('logout') ?>" method="post" class="lo-actions" id="logoutForm">
            <?= csrf_field() ?>
            <button type="button" class="lo-cancel" data-close-logout>Batal</button>
            <button type="submit" class="lo-confirm">Ya, Keluar</button>
        </form>
    </div>
</div>