<?php

helper('karyawan');

$aktif = $aktif ?? 'dashboard';
$h = kry_hitungan();

$menu = [
    ['dashboard', 'Dashboard', 'dashboard', null, null, null],
    ['penjualan', 'Penjualan', 'shopping_cart', null, null, null],
    ['barang', 'Data Barang', 'inventory_2', null, null, null],
    ['persediaan', 'Persediaan', 'inventory', 'menipis', 'Menipis', 'merah'],
    ['pembelian', 'Pembelian', 'shopping_bag', null, null, null],
    ['pesanan-online', 'Pesanan Online', 'local_mall', 'online', 'Baru', 'kuning'],
    ['verifikasi-pembayaran', 'Verifikasi Pembayaran', 'fact_check', null, null, null],
    ['pesanan-whatsapp', 'Pesanan WhatsApp', 'chat', 'wa', 'Chat', 'kuning'],
    ['pelanggan', 'Data Pelanggan', 'group', null, null, null],
    ['utang', 'Utang Pelanggan', 'account_balance_wallet', null, null, null],
    ['barang-rusak', 'Barang Rusak', 'delete_sweep', 'rusak', 'Exp', 'merah'],
    ['riwayat-transaksi', 'Riwayat Transaksi', 'receipt_long', null, null, null],
    ['pengaturan-akun', 'Pengaturan Akun', 'manage_accounts', null, null, null],
];

$nama = session('nama') ?? 'Karyawan';
$idPengguna = session('id_pengguna') ?? 0;
$kode = 'KRY-' . str_pad((string) $idPengguna, 3, '0', STR_PAD_LEFT);
$inisial = strtoupper(substr(trim($nama), 0, 1));

/*
|--------------------------------------------------------------------------
| FOTO PROFIL KARYAWAN
|--------------------------------------------------------------------------
| File foto yang digunakan:
| public/assets/images/landing/karyawan.jpg
|
| Alamat URL melalui browser:
| http://localhost:8080/assets/images/landing/karyawan.jpg
|
| Tidak bergantung pada session foto_profil atau foto.
*/
$fotoProfilUrl = base_url('assets/images/landing/karyawan.jpg');

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= esc($title ?? 'Dashboard') ?> | Karyawan Grosir Bu Dewi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Serif+Display&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0" rel="stylesheet">

    <link rel="stylesheet" href="<?= base_url('assets/css/karyawan.css') ?>">

    <!-- Style khusus foto profil agar gambar pasti memenuhi lingkaran avatar -->
    <style>
        .sidebar-avatar,
        .avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .sidebar-avatar img,
        .avatar img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            border-radius: 50%;
        }
    </style>
</head>

<body>
    <div class="app" id="app">

        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">

            <!-- LOGO USAHA DAN NAMA APLIKASI -->
            <div class="brand">

                <span class="brand-mark">
                    <img
                        src="<?= base_url('assets/images/logo/' . rawurlencode('Logo Grosir Bu Dewi Berwarna-warni.png')) ?>"
                        alt="Logo Grosir Bu Dewi"
                        loading="eager"
                        onerror="this.onerror=null; this.alt='Logo Grosir Bu Dewi';">
                </span>

                <span class="brand-text">
                    <b>GROSIR BU DEWI</b>
                    <small>KARYAWAN CONSOLE</small>
                </span>

                <button
                    type="button"
                    class="collapse"
                    id="collapse"
                    aria-label="Ciutkan atau lebarkan menu">

                    <span class="material-symbols-outlined">keyboard_double_arrow_left</span>
                </button>
            </div>

            <!-- MENU NAVIGASI -->
            <nav class="menu">

                <?php foreach ($menu as [$slug, $label, $ikon, $kunci, $teks, $warna]): ?>

                    <a
                        href="<?= base_url('karyawan/' . $slug) ?>"
                        class="<?= $aktif === $slug ? 'aktif' : '' ?>"
                        title="<?= esc($label) ?>">

                        <span class="material-symbols-outlined"><?= esc($ikon) ?></span>

                        <span class="label"><?= esc($label) ?></span>

                        <?php if ($kunci && ($h[$kunci] ?? 0) > 0): ?>
                            <em class="badge <?= esc($warna) ?>">
                                <?= (int) $h[$kunci] ?> <?= esc($teks) ?>
                            </em>
                        <?php endif; ?>

                    </a>

                <?php endforeach; ?>

            </nav>

            <!-- PROFIL KARYAWAN DI BAGIAN BAWAH SIDEBAR -->
            <div class="sidebar-footer">

                <a
                    href="<?= base_url('karyawan/pengaturan-akun') ?>"
                    class="sidebar-profile">

                    <span class="sidebar-avatar">
                        <img
                            src="<?= esc($fotoProfilUrl) ?>"
                            alt="Foto profil karyawan"
                            loading="eager"
                            onerror="this.onerror=null; this.style.display='none'; this.parentElement.textContent='<?= esc($inisial, 'js') ?>';">
                    </span>

                    <span class="sidebar-profile-info">
                        <b><?= esc($nama) ?></b>
                        <small>Karyawan Kasir &amp; Operasional</small>
                    </span>

                </a>

                <!-- TOMBOL LOGOUT -->
                <form
                    action="<?= base_url('logout') ?>"
                    method="post"
                    class="sidebar-logout">

                    <?= csrf_field() ?>

                    <button type="submit">
                        <span class="material-symbols-outlined">logout</span>
                        <span>Keluar Akun</span>
                    </button>

                </form>

            </div>

        </aside>

        <!-- AREA UTAMA -->
        <div class="main">

            <!-- TOPBAR -->
            <header class="topbar">


                <div class="crumb">
                    <a href="<?= base_url('karyawan/dashboard') ?>" class="crumb-home">
                        <span class="material-symbols-outlined">home</span>
                        <span>Dashboard</span>
                    </a>

                    <span class="crumb-separator">/</span>

                    <span class="crumb-active">
                        <?= esc($title ?? 'Dashboard') ?>
                    </span>

                    <span class="crumb-divider"></span>
                </div>


                <!-- PENCARIAN -->
                <form
                    class="search"
                    action="<?= base_url('karyawan/barang') ?>"
                    method="get">

                    <span class="material-symbols-outlined">search</span>

                    <input
                        type="search"
                        name="q"
                        placeholder="Cari barang, transaksi, pesanan..."
                        autocomplete="off">

                </form>

                <!-- NOTIFIKASI -->
                <a
                    class="icon-btn"
                    href="<?= base_url('karyawan/pesanan-online') ?>"
                    aria-label="Notifikasi">

                    <span class="material-symbols-outlined">notifications</span>

                    <?php if (($h['online'] + $h['wa']) > 0): ?>
                        <i class="dot"></i>
                    <?php endif; ?>

                </a>

                <!-- DROPDOWN AKUN TOPBAR -->
                <details class="akun">

                    <summary>

                        <span class="avatar">
                            <img
                                src="<?= esc($fotoProfilUrl) ?>"
                                alt="Foto profil karyawan"
                                loading="eager"
                                onerror="this.onerror=null; this.style.display='none'; this.parentElement.textContent='<?= esc($inisial, 'js') ?>';">
                        </span>

                        <span>Karyawan</span>

                        <span class="material-symbols-outlined">expand_more</span>

                    </summary>

                    <div class="akun-menu">

                        <div class="akun-info">
                            <b><?= esc($nama) ?></b>
                            <small><?= esc($kode) ?></small>
                        </div>

                        <a href="<?= base_url('karyawan/pengaturan-akun') ?>">
                            <span class="material-symbols-outlined">manage_accounts</span>
                            Pengaturan Akun
                        </a>

                        <form action="<?= base_url('logout') ?>" method="post">

                            <?= csrf_field() ?>

                            <button type="submit">
                                <span class="material-symbols-outlined">logout</span>
                                Keluar Akun
                            </button>

                        </form>

                    </div>

                </details>

            </header>

            <!-- KONTEN HALAMAN -->
            <main class="content">

                <?php if (session()->getFlashdata('sukses')): ?>
                    <div class="alert ok">
                        <?= esc(session()->getFlashdata('sukses')) ?>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert err">
                        <?= esc(session()->getFlashdata('error')) ?>
                    </div>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>

            </main>

        </div>

    </div>

    <!-- JAVASCRIPT SIDEBAR -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const app = document.getElementById('app');
            const collapse = document.getElementById('collapse');

            if (app && collapse) {

                collapse.addEventListener('click', function() {
                    app.classList.toggle('ciut');
                });

            }

        });
    </script>

</body>

</html>