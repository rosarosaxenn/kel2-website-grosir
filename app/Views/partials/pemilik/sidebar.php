<?php
/**
 * Sidebar bersama untuk seluruh halaman Pemilik Grosir Bu Dewi.
 *
 * Pemanggilan:
 * <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/dashboard']) ?>
 *
 * Ubah menuAktif sesuai halaman yang sedang dibuka.
 * Sidebar ini tidak menggunakan badge, angka, atau notifikasi menu.
 */

$menuAktif = $menuAktif ?? '';
$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

$menuSidebar = [
    ['Dashboard', 'fa-table-cells-large', 'pemilik/dashboard'],
    ['Data Produk', 'fa-box', 'pemilik/produk'],
    ['Kategori Barang', 'fa-tags', 'pemilik/kategori'],
    ['Persediaan', 'fa-warehouse', 'pemilik/persediaan'],
    ['Pembelian', 'fa-cart-shopping', 'pemilik/pembelian'],
    ['Penjualan', 'fa-receipt', 'pemilik/penjualan'],
    ['Data Pelanggan', 'fa-users', 'pemilik/pelanggan'],
    ['Data Supplier', 'fa-truck', 'pemilik/supplier'],
    ['Utang Pelanggan', 'fa-file-invoice-dollar', 'pemilik/utang-pelanggan'],
    ['Pesanan Online', 'fa-bag-shopping', 'pemilik/pesanan-online'],
    ['Pesanan WhatsApp', 'fa-comment-dots', 'pemilik/pesanan-whatsapp'],
    ['Barang Rusak & Kadaluwarsa', 'fa-triangle-exclamation', 'pemilik/barang-rusak'],
    ['Retur Barang', 'fa-rotate-left', 'pemilik/retur'],
    ['Stok Opname', 'fa-clipboard-check', 'pemilik/stok-opname'],
    ['Laporan Bisnis', 'fa-chart-column', 'pemilik/laporan'],
];

$menuPengaturan = [
    ['Manajemen Karyawan', 'fa-user-gear', 'pemilik/karyawan'],
    ['Pengaturan Toko', 'fa-gear', 'pemilik/pengaturan-toko'],
];
?>

<style>
    :root {
        --gbd-sidebar-width: 260px;
        --gbd-sidebar-mini-width: 76px;
    }

    .gbd-sidebar,
    .gbd-sidebar * {
        box-sizing: border-box;
    }

    .gbd-sidebar {
        position: fixed;
        inset: 0 auto 0 0;
        z-index: 1200;
        display: flex;
        flex-direction: column;
        width: var(--gbd-sidebar-width);
        height: 100vh;
        overflow: hidden;
        background: #30216f;
        color: #fff;
        font-family: 'DM Sans', Arial, sans-serif;
        transition: width .25s ease, transform .25s ease;
    }

    .gbd-sidebar-head {
        display: flex;
        flex: 0 0 auto;
        align-items: center;
        gap: 11px;
        min-height: 92px;
        padding: 15px 16px;
    }

    .gbd-sidebar-logo {
        display: grid;
        flex: 0 0 48px;
        place-items: center;
        width: 48px;
        height: 48px;
        overflow: hidden;
        border-radius: 12px;
        background: #fff;
    }

    .gbd-sidebar-logo img {
        display: block;
        width: 90%;
        height: 90%;
        object-fit: contain;
    }

    .gbd-sidebar-brand {
        min-width: 0;
        flex: 1;
        color: #fff;
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 14px;
        font-weight: 800;
        line-height: 1.25;
        white-space: nowrap;
    }

    .gbd-sidebar-brand small {
        display: block;
        margin-top: 4px;
        color: #f4d34f;
        font-family: 'DM Sans', Arial, sans-serif;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 1.2px;
    }

    .gbd-sidebar-toggle {
        display: grid;
        flex: 0 0 28px;
        place-items: center;
        width: 28px;
        height: 32px;
        padding: 0;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: #c9c0ee;
        cursor: pointer;
        font-size: 14px;
    }

    .gbd-sidebar-toggle:hover {
        background: rgba(255, 255, 255, .12);
        color: #fff;
    }

    .gbd-sidebar-scroll {
        flex: 1 1 auto;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        padding: 7px 16px 14px;
        scrollbar-color: #8176ad #30216f;
        scrollbar-width: thin;
    }

    .gbd-sidebar-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .gbd-sidebar-scroll::-webkit-scrollbar-thumb {
        border-radius: 8px;
        background: #8176ad;
    }

    .gbd-sidebar-section {
        margin: 12px 9px 10px;
        color: #a69acb;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .gbd-sidebar-nav {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .gbd-sidebar-link {
        display: flex;
        min-height: 45px;
        align-items: center;
        gap: 11px;
        padding: 0 13px;
        border-radius: 9px;
        color: #ddd6ef;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.3;
        text-decoration: none;
        transition: background .18s ease, color .18s ease;
    }

    .gbd-sidebar-link > i {
        flex: 0 0 17px;
        width: 17px;
        text-align: center;
        font-size: 14px;
    }

    .gbd-sidebar-link > span {
        min-width: 0;
        white-space: normal;
    }

    .gbd-sidebar-link:hover {
        background: rgba(255, 255, 255, .10);
        color: #fff;
    }

    .gbd-sidebar-link.active {
        background: #f4d34f;
        color: #30216f;
        font-weight: 800;
    }

    .gbd-sidebar-profile {
        flex: 0 0 auto;
        padding: 12px 16px;
        border-top: 1px solid rgba(255, 255, 255, .14);
        background: #2b1d66;
    }

    .gbd-sidebar-profile-row {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .gbd-sidebar-profile-photo,
    .gbd-sidebar-profile-fallback {
        display: block;
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        border: 2px solid #f4d34f;
        border-radius: 50%;
        object-fit: cover;
    }

    .gbd-sidebar-profile-fallback {
        display: none;
        place-items: center;
        background: #f4d34f;
        color: #30216f;
        font-size: 11px;
        font-weight: 800;
    }

    .gbd-sidebar-profile-info {
        min-width: 0;
        flex: 1;
        line-height: 1.4;
    }

    .gbd-sidebar-profile-info strong {
        display: block;
        overflow: hidden;
        color: #fff;
        font-size: 11px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .gbd-sidebar-profile-info small {
        color: #a69acb;
        font-size: 9px;
    }

    .gbd-sidebar-logout {
        flex: 0 0 auto;
        color: #c9c0ee;
        font-size: 14px;
        text-decoration: none;
    }

    .gbd-sidebar-logout:hover {
        color: #f4d34f;
    }

    .gbd-sidebar-reopen {
        position: fixed;
        top: 14px;
        left: 14px;
        z-index: 1199;
        display: none;
        width: 38px;
        height: 38px;
        place-items: center;
        border: 0;
        border-radius: 9px;
        background: #30216f;
        color: #fff;
        cursor: pointer;
        box-shadow: 0 3px 12px rgba(0, 0, 0, .18);
    }

    .gbd-sidebar-backdrop {
        display: none;
    }

    /* Sidebar diperkecil: ikon saja */
    body.gbd-sidebar-mini .gbd-sidebar {
        width: var(--gbd-sidebar-mini-width);
    }

    body.gbd-sidebar-mini .gbd-sidebar-head {
        flex-wrap: wrap;
        justify-content: center;
        gap: 7px;
        padding: 13px 8px;
    }

    body.gbd-sidebar-mini .gbd-sidebar-logo {
        flex-basis: 42px;
        width: 42px;
        height: 42px;
    }

    body.gbd-sidebar-mini .gbd-sidebar-brand,
    body.gbd-sidebar-mini .gbd-sidebar-section,
    body.gbd-sidebar-mini .gbd-sidebar-link > span,
    body.gbd-sidebar-mini .gbd-sidebar-profile-info,
    body.gbd-sidebar-mini .gbd-sidebar-logout {
        display: none;
    }

    body.gbd-sidebar-mini .gbd-sidebar-toggle {
        flex-basis: 100%;
        width: 100%;
    }

    body.gbd-sidebar-mini .gbd-sidebar-link {
        justify-content: center;
        padding: 0;
    }

    body.gbd-sidebar-mini .gbd-sidebar-link > i {
        flex-basis: auto;
        font-size: 16px;
    }

    body.gbd-sidebar-mini .gbd-sidebar-profile-row {
        justify-content: center;
    }

    body.gbd-sidebar-mini .gbd-sidebar-profile {
        padding: 10px 5px;
    }

    /* Sidebar ditutup sepenuhnya */
    body.gbd-sidebar-hidden .gbd-sidebar {
        transform: translateX(-100%);
    }

    body.gbd-sidebar-hidden .gbd-sidebar-reopen {
        display: grid;
    }

    /* Ruang konten mengikuti ukuran sidebar */
    body.gbd-sidebar-layout .main,
    body.gbd-sidebar-layout .main-content,
    body.gbd-sidebar-layout .content-wrapper,
    body.gbd-sidebar-layout .dashboard-main,
    body.gbd-sidebar-layout .page-content {
        margin-left: var(--gbd-sidebar-width);
        transition: margin-left .25s ease;
    }

    body.gbd-sidebar-layout.gbd-sidebar-mini .main,
    body.gbd-sidebar-layout.gbd-sidebar-mini .main-content,
    body.gbd-sidebar-layout.gbd-sidebar-mini .content-wrapper,
    body.gbd-sidebar-layout.gbd-sidebar-mini .dashboard-main,
    body.gbd-sidebar-layout.gbd-sidebar-mini .page-content {
        margin-left: var(--gbd-sidebar-mini-width);
    }

    body.gbd-sidebar-layout.gbd-sidebar-hidden .main,
    body.gbd-sidebar-layout.gbd-sidebar-hidden .main-content,
    body.gbd-sidebar-layout.gbd-sidebar-hidden .content-wrapper,
    body.gbd-sidebar-layout.gbd-sidebar-hidden .dashboard-main,
    body.gbd-sidebar-layout.gbd-sidebar-hidden .page-content {
        margin-left: 0;
    }

    @media (max-width: 900px) {
        :root {
            --gbd-sidebar-width: 235px;
        }
    }

    @media (max-width: 650px) {
        .gbd-sidebar {
            width: min(280px, 86vw);
            transform: translateX(-100%);
        }

        body.gbd-sidebar-mobile-open .gbd-sidebar {
            transform: translateX(0);
        }

        body.gbd-sidebar-mobile-open .gbd-sidebar-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1198;
            display: block;
            background: rgba(20, 15, 40, .42);
        }

        body.gbd-sidebar-layout .main,
        body.gbd-sidebar-layout .main-content,
        body.gbd-sidebar-layout .content-wrapper,
        body.gbd-sidebar-layout .dashboard-main,
        body.gbd-sidebar-layout .page-content,
        body.gbd-sidebar-layout.gbd-sidebar-mini .main,
        body.gbd-sidebar-layout.gbd-sidebar-mini .main-content,
        body.gbd-sidebar-layout.gbd-sidebar-mini .content-wrapper,
        body.gbd-sidebar-layout.gbd-sidebar-mini .dashboard-main,
        body.gbd-sidebar-layout.gbd-sidebar-mini .page-content {
            margin-left: 0;
        }

        body.gbd-sidebar-layout.gbd-sidebar-hidden .main,
        body.gbd-sidebar-layout.gbd-sidebar-hidden .main-content,
        body.gbd-sidebar-layout.gbd-sidebar-hidden .content-wrapper,
        body.gbd-sidebar-layout.gbd-sidebar-hidden .dashboard-main,
        body.gbd-sidebar-layout.gbd-sidebar-hidden .page-content {
            margin-left: 0;
        }

        .gbd-sidebar-reopen {
            display: grid;
        }

        body.gbd-sidebar-mobile-open .gbd-sidebar-reopen {
            display: none;
        }
    }
</style>

<aside class="gbd-sidebar" id="gbdSidebar" aria-label="Navigasi Pemilik">
    <div class="gbd-sidebar-head">
        <div class="gbd-sidebar-logo">
            <img
                src="<?= base_url('assets/images/logo/Logo Grosir Bu Dewi Berwarna-warni.png') ?>"
                alt="Logo Grosir Bu Dewi"
            >
        </div>

        <div class="gbd-sidebar-brand">
            GROSIR BU DEWI
            <small>● OWNER CONSOLE</small>
        </div>

        <button
            type="button"
            class="gbd-sidebar-toggle"
            id="gbdSidebarToggle"
            aria-label="Perkecil sidebar"
            title="Perkecil atau perbesar sidebar"
        >
            <i class="fa-solid fa-angles-left"></i>
        </button>
    </div>

    <div class="gbd-sidebar-scroll">
        <div class="gbd-sidebar-section">Menu Utama Toko</div>

        <nav class="gbd-sidebar-nav">
            <?php foreach ($menuSidebar as $item): ?>
                <?php [$label, $icon, $url] = $item; ?>
                <a
                    href="<?= base_url($url) ?>"
                    class="gbd-sidebar-link <?= $url === $menuAktif ? 'active' : '' ?>"
                    <?= $url === $menuAktif ? 'aria-current="page"' : '' ?>
                    title="<?= esc($label) ?>"
                >
                    <i class="fa-solid <?= esc($icon) ?>"></i>
                    <span><?= esc($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="gbd-sidebar-section gbd-sidebar-settings">Hak Akses &amp; Pengaturan</div>

        <nav class="gbd-sidebar-nav">
            <?php foreach ($menuPengaturan as $item): ?>
                <?php [$label, $icon, $url] = $item; ?>
                <a
                    href="<?= base_url($url) ?>"
                    class="gbd-sidebar-link <?= (
                        $url === $menuAktif
                        || ($url === 'pemilik/karyawan' && $menuAktif === 'pemilik/manajemen-karyawan')
                    ) ? 'active' : '' ?>"

                    <?= $url === $menuAktif ? 'aria-current="page"' : '' ?>
                    title="<?= esc($label) ?>"
                >
                    <i class="fa-solid <?= esc($icon) ?>"></i>
                    <span><?= esc($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="gbd-sidebar-profile">
        <div class="gbd-sidebar-profile-row">
            <img
                src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>"
                alt="Foto profil pemilik"
                class="gbd-sidebar-profile-photo"
                onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';"
            >
            <span class="gbd-sidebar-profile-fallback">BD</span>

            <div class="gbd-sidebar-profile-info">
                <strong><?= esc($namaPemilik) ?></strong>
                <small>Pemilik</small>
            </div>

            <a href="<?= base_url('logout') ?>" class="gbd-sidebar-logout" title="Keluar">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

<button type="button" class="gbd-sidebar-reopen" id="gbdSidebarReopen" aria-label="Buka sidebar" title="Buka sidebar">
    <i class="fa-solid fa-bars"></i>
</button>
<div class="gbd-sidebar-backdrop" id="gbdSidebarBackdrop"></div>

<script>
(function () {
    const body = document.body;
    const sidebar = document.getElementById('gbdSidebar');
    const toggle = document.getElementById('gbdSidebarToggle');
    const reopen = document.getElementById('gbdSidebarReopen');
    const backdrop = document.getElementById('gbdSidebarBackdrop');

    if (!sidebar || !toggle || !reopen || !backdrop) return;

    body.classList.add('gbd-sidebar-layout');

    function isMobile() {
        return window.matchMedia('(max-width: 650px)').matches;
    }

    toggle.addEventListener('click', function () {
        if (isMobile()) {
            body.classList.remove('gbd-sidebar-mobile-open');
            body.classList.add('gbd-sidebar-hidden');
            return;
        }

        if (body.classList.contains('gbd-sidebar-mini')) {
            body.classList.remove('gbd-sidebar-mini');
            body.classList.remove('gbd-sidebar-hidden');
            toggle.innerHTML = '<i class="fa-solid fa-angles-left"></i>';
            toggle.setAttribute('aria-label', 'Perkecil sidebar');
        } else {
            body.classList.add('gbd-sidebar-mini');
            body.classList.remove('gbd-sidebar-hidden');
            toggle.innerHTML = '<i class="fa-solid fa-angles-right"></i>';
            toggle.setAttribute('aria-label', 'Perbesar sidebar');
        }
    });

    reopen.addEventListener('click', function () {
        body.classList.remove('gbd-sidebar-hidden');
        if (isMobile()) {
            body.classList.add('gbd-sidebar-mobile-open');
        } else {
            body.classList.remove('gbd-sidebar-mini');
            toggle.innerHTML = '<i class="fa-solid fa-angles-left"></i>';
            toggle.setAttribute('aria-label', 'Perkecil sidebar');
        }
    });

    backdrop.addEventListener('click', function () {
        body.classList.remove('gbd-sidebar-mobile-open');
        body.classList.add('gbd-sidebar-hidden');
    });

    window.addEventListener('resize', function () {
        if (!isMobile()) {
            body.classList.remove('gbd-sidebar-mobile-open');
            body.classList.remove('gbd-sidebar-hidden');
        }
    });
})();
</script>
