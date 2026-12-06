<?php
// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$konfigurasi = $konfigurasi ?? [];
$toko        = $toko ?? [];

function nilaiPengaturan($data, $key, $default = '')
{
    return esc($data[$key] ?? $default);
}

$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

// ---------- nilai nyata dari DB (dengan fallback tabel toko yang sama seperti form) ----------
$namaBrand   = trim((string) ($konfigurasi['nama_brand'] ?? ($toko['nama_toko'] ?? '')));
$tagline     = trim((string) ($konfigurasi['tagline'] ?? ''));
$nib         = trim((string) ($konfigurasi['nib'] ?? ''));
$lokasiToko  = trim((string) ($konfigurasi['lokasi_toko'] ?? ($toko['alamat'] ?? '')));
$lokasiGdg   = trim((string) ($konfigurasi['lokasi_gudang'] ?? ''));
$kapasitas   = trim((string) ($konfigurasi['kapasitas_gudang'] ?? ''));
$whatsapp    = trim((string) ($konfigurasi['whatsapp'] ?? ''));
$telepon     = trim((string) ($konfigurasi['telepon'] ?? ($toko['no_telepon'] ?? '')));
$email       = trim((string) ($konfigurasi['email'] ?? ''));
$website     = trim((string) ($konfigurasi['website'] ?? ''));
$jamBuka     = (string) ($konfigurasi['jam_buka'] ?? '05:00');
$jamTutup    = (string) ($konfigurasi['jam_tutup'] ?? '20:00');
$hariOps     = (string) ($konfigurasi['hari_operasional'] ?? 'Senin - Sabtu');
$kebijakan   = trim((string) ($konfigurasi['kebijakan_pengiriman'] ?? ''));
$ongkir      = (float) ($konfigurasi['ongkos_kirim'] ?? 0);
$diperbarui  = $konfigurasi['updated_at'] ?? null; // tampil hanya jika kolomnya memang ada

$titikLokasi = count(array_filter([$lokasiToko, $lokasiGdg], fn($x) => $x !== ''));
$jmlSaluran  = count(array_filter([$whatsapp, $telepon, $email, $website], fn($x) => $x !== ''));
$jmlNomor    = count(array_filter([$whatsapp, $telepon], fn($x) => $x !== ''));

$logoSrc = !empty($konfigurasi['logo']) ? base_url($konfigurasi['logo']) : base_url('assets/images/logo/Logo Grosir Bu Dewi Berwarna-warni.png');

// ---------- menu sidebar (SAMA dengan halaman Utang Pelanggan) ----------
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Toko | Grosir Bu Dewi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --purple: #30216f;
            --purple2: #4b3693;
            --yellow: #f4d34f;
            --ink: #30284b;
            --muted: #a29589;
            --line: #eee7df;
            --border: #e9dfd4;
            --green: #16a477;
            --red: #df5148;
            --cream: #f6f3ee;
            --cream2: #f8f1e8
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--ink);
            font-size: 13px
        }

        a {
            text-decoration: none;
            color: inherit
        }

        button,
        input,
        select,
        textarea {
            font: inherit
        }

        button {
            cursor: pointer
        }

        h1,
        h2,
        h3,
        h4 {
            font-family: 'Playfair Display', serif;
            color: #35256f
        }

        /* ===== TOPBAR ===== */
        .main {
            margin-left: 260px;
            min-height: 100vh
        }

        .topbar {
            height: 62px;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 24px;
            border-bottom: 1px solid var(--line);
            font-size: 11px;
            position: sticky;
            top: 0;
            z-index: 8
        }

        .crumb {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #7a6f86
        }

        .crumb a {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .crumb a:hover {
            color: var(--purple)
        }

        .crumb b {
            color: var(--purple)
        }

        .crumb .fa-chevron-right {
            font-size: 8px;
            color: #b9aebd
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .search {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 290px;
            padding: 9px 14px;
            border: 1px solid var(--line);
            background: #faf9f7;
            border-radius: 8px;
            font-size: 10px;
            color: var(--muted)
        }

        .bell {
            width: 34px;
            height: 34px;
            border: 1px solid var(--line);
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: #7a6f86
        }

        .who {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 16px;
            border-left: 1px solid var(--line)
        }

        .who img {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--line)
        }

        .who b {
            display: block;
            color: var(--purple);
            font-size: 11px
        }

        .who small {
            color: var(--muted);
            font-size: 9px
        }

        .who .fa-chevron-down {
            font-size: 9px;
            color: #b9aebd
        }

        .content {
            padding: 24px 26px 40px;
            max-width: 1600px;
            margin: auto
        }

        /* ===== ALERT ===== */
        .toast {
            display: flex;
            align-items: center;
            gap: 14px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 20px
        }

        .toast-ico {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #fff3c4;
            color: #c99417;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            font-size: 16px
        }

        .toast.err .toast-ico {
            background: #ffe3e0;
            color: var(--red)
        }

        .toast b {
            display: block;
            font-size: 12px;
            color: #35256f
        }

        .toast span {
            font-size: 10px;
            color: var(--muted)
        }

        .toast .x {
            margin-left: auto;
            border: 0;
            background: transparent;
            color: #7a6f86;
            font-size: 14px
        }

        /* ===== HEAD ===== */
        .page-head {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 20px
        }

        h1 {
            font-size: 29px;
            margin-bottom: 6px
        }

        .subtitle {
            font-size: 11px;
            color: var(--muted);
            line-height: 1.7;
            max-width: 660px
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-start;
            align-items: center;
            width: 100%;
            max-width: none
        }

        .btn {
            border: 0;
            border-radius: 8px;
            padding: 10px 14px;
            font-weight: 800;
            font-size: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap
        }

        .btn-primary {
            background: var(--purple);
            color: #fff
        }

        .btn-primary:hover {
            background: var(--purple2)
        }

        .btn-yellow {
            background: var(--yellow);
            color: var(--purple)
        }

        .btn-light {
            background: #fff;
            color: var(--purple);
            border: 1px solid var(--border)
        }

        .btn-danger {
            background: #fff0ed;
            color: #c83232
        }

        .btn-block {
            width: 100%;
            padding: 14px
        }

        /* ===== STATISTIK ===== */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px
        }

        .stat {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            min-height: 120px
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            font-size: 9px;
            color: #927d68;
            font-weight: 800;
            letter-spacing: .5px;
            line-height: 1.5
        }

        .stat-icon {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            display: grid;
            place-items: center;
            background: #f0edfc;
            color: var(--purple);
            flex-shrink: 0
        }

        .stat:nth-child(2) .stat-icon {
            background: #e7f7f0;
            color: #159b72
        }

        .stat:nth-child(3) .stat-icon {
            background: #fff5d9;
            color: #c99417
        }

        .stat:nth-child(4) .stat-icon {
            background: #fff0ed;
            color: #d84d43
        }

        .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: #39266f;
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 8px
        }

        .dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--green);
            display: inline-block
        }

        .dot.off {
            background: var(--red)
        }

        .stat-desc {
            font-size: 9px;
            color: var(--muted);
            margin-top: 6px;
            line-height: 1.5;
            background: #fbf6ef;
            border-radius: 8px;
            padding: 8px 10px
        }

        /* ===== BANNER ===== */
        .policy {
            background: linear-gradient(110deg, #30216f, #4b3693);
            border-radius: 14px;
            padding: 22px 24px;
            color: #fff;
            margin-bottom: 18px
        }

        .policy .tag {
            display: inline-block;
            background: var(--yellow);
            color: var(--purple);
            font-size: 8px;
            font-weight: 800;
            padding: 4px 9px;
            border-radius: 5px;
            letter-spacing: .5px
        }

        .policy h2 {
            color: #fff;
            font-size: 19px;
            margin: 12px 0 8px
        }

        .policy p {
            color: #e5defa;
            font-size: 10px;
            line-height: 1.8;
            max-width: 900px
        }

        /* ===== TABS ===== */
        .tabs {
            display: flex;
            gap: 6px;
            background: #fff;
            border: 1px solid var(--border);
            padding: 8px;
            border-radius: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
            position: sticky;
            top: 70px;
            z-index: 7
        }

        .tab {
            padding: 11px 14px;
            border-radius: 8px;
            color: #6d6179;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap
        }

        .tab.active {
            background: #fff1bd;
            color: var(--purple)
        }

        /* ===== LAYOUT ===== */
        .layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
            align-items: start
        }

        .sections {
            display: grid;
            gap: 18px;
            min-width: 0
        }

        .aside {
            position: static;
            display: grid;
            gap: 14px;
            width: 100%;
            max-width: 420px;
            justify-self: start
        }

        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
            scroll-margin-top: 150px
        }

        .panel-head {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 18px
        }

        .panel-head .num {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: var(--purple);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 11px;
            font-weight: 800;
            flex-shrink: 0
        }

        .panel-head .txt {
            flex: 1;
            min-width: 0
        }

        .panel-head h2 {
            font-size: 18px
        }

        .panel-head p {
            font-size: 10px;
            color: var(--muted);
            margin-top: 3px;
            line-height: 1.5
        }

        .pill {
            background: var(--yellow);
            color: var(--purple);
            font-size: 8px;
            font-weight: 800;
            padding: 7px 11px;
            border-radius: 8px;
            letter-spacing: .4px;
            text-align: center;
            line-height: 1.4
        }

        .pill.soft {
            background: #eee8ff
        }

        /* ===== FORM ===== */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px
        }

        .fg {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 0
        }

        .fg.full {
            grid-column: 1/-1
        }

        .fg label {
            font-size: 9px;
            font-weight: 800;
            color: #35256f;
            letter-spacing: .3px;
            display: flex;
            align-items: center;
            gap: 7px
        }

        .fg label i {
            color: #7a6f86
        }

        .fg input,
        .fg select,
        .fg textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: #fcf9f6;
            padding: 12px;
            color: var(--ink);
            outline: none;
            font-size: 11px
        }

        .fg textarea {
            min-height: 84px;
            resize: vertical;
            line-height: 1.6
        }

        .fg input:focus,
        .fg select:focus,
        .fg textarea:focus {
            border-color: var(--purple2);
            box-shadow: 0 0 0 3px #49358e15
        }

        .hint {
            font-size: 9px;
            color: var(--muted);
            line-height: 1.5
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 16px;
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 18px
        }

        .logo-preview {
            width: 96px;
            height: 96px;
            border-radius: 12px;
            background: #fff;
            object-fit: contain;
            padding: 8px;
            border: 1px solid var(--border);
            flex-shrink: 0
        }

        .logo-area b {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            color: #35256f
        }

        .logo-area p {
            font-size: 10px;
            color: var(--muted);
            margin: 4px 0 10px
        }

        .logo-area input[type=file] {
            font-size: 10px;
            max-width: 100%
        }

        .note {
            background: #fff5cc;
            border-radius: 10px;
            padding: 13px 15px;
            font-size: 10px;
            line-height: 1.7;
            margin-top: 16px;
            color: #6e540c
        }

        .form-footer {
            display: flex;
            justify-content: flex-end;
            gap: 9px
        }

        /* ===== PREVIEW ===== */
        .card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px
        }

        .card-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px
        }

        .card-title h3 {
            font-size: 15px;
            line-height: 1.3
        }

        .card-title small {
            font-size: 9px;
            color: var(--muted);
            font-weight: 700
        }

        .pv-hero {
            background: #f8f1e8;
            border-radius: 12px;
            padding: 20px 14px;
            text-align: center
        }

        .pv-hero img {
            width: 84px;
            height: 84px;
            object-fit: contain
        }

        .pv-hero h3 {
            font-size: 18px;
            margin-top: 8px
        }

        .pv-hero .tg {
            font-size: 9px;
            color: #a27a1b;
            font-weight: 800;
            letter-spacing: .6px;
            text-transform: uppercase;
            margin-top: 5px;
            line-height: 1.5
        }

        .pv-status {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-top: 14px;
            flex-wrap: wrap
        }

        .pv-status span {
            font-size: 9px;
            font-weight: 800;
            border-radius: 20px;
            padding: 8px 12px;
            background: #fff;
            color: var(--purple);
            display: inline-flex;
            gap: 6px;
            align-items: center
        }

        .pv-status span.on {
            background: var(--yellow)
        }

        .pv-status span.off {
            background: #ffe0dd;
            color: #c33737
        }

        .pv-rows {
            margin-top: 12px;
            display: grid;
            gap: 6px
        }

        .pv-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            background: #fbf6ef;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 10px
        }

        .pv-row span:first-child {
            color: var(--muted)
        }

        .pv-row span:last-child {
            font-weight: 800;
            color: #35256f;
            text-align: right;
            word-break: break-word
        }

        .saved {
            margin-top: 12px;
            background: #fbf6ef;
            border-radius: 9px;
            padding: 11px 12px;
            font-size: 9px;
            color: #766957;
            line-height: 1.6
        }

        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: #160e2e99;
            z-index: 30;
            justify-content: center;
            align-items: center;
            padding: 20px
        }

        .modal.show {
            display: flex
        }

        .modal-box {
            background: #fff;
            border-radius: 14px;
            width: min(650px, 100%);
            max-height: 80vh;
            overflow: auto;
            padding: 22px
        }

        .history-item {
            padding: 13px 0;
            border-bottom: 1px solid var(--border);
            font-size: 12px
        }

        .history-item small {
            color: var(--muted)
        }

        .history-item p {
            margin: 4px 0
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .layout {
                grid-template-columns: 1fr
            }

            .aside {
                position: static
            }
        }

        @media(max-width:900px) {
            .sidebar {
                width: 210px
            }

            .main {
                margin-left: 210px
            }

            .search {
                display: none
            }

            .tabs {
                position: static
            }
        }

        @media(max-width:650px) {
            .sidebar {
                position: relative;
                width: 100%;
                max-height: 400px
            }

            .main {
                margin-left: 0
            }

            .topbar {
                height: auto;
                padding: 12px;
                flex-wrap: wrap;
                gap: 10px;
                position: static
            }

            .stats,
            .form-grid {
                grid-template-columns: 1fr
            }

            .fg.full {
                grid-column: auto
            }

            .page-head {
                display: flex;
                flex-direction: column;
                align-items: flex-start
            }

            .actions {
                width: 100%;
                margin-top: 0;
                justify-content: flex-start
            }

            .content {
                padding: 16px 11px
            }

            .logo-area {
                flex-direction: column;
                align-items: flex-start
            }
        }
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/pengaturan-toko']) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Pengaturan Toko</b>
            </div>
            <div class="topbar-right">
                <div class="search"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari produk, transaksi, pelanggan...</div>
                <div class="bell"><i class="fa-regular fa-bell"></i></div>
                <div class="who">
                    <img src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>" alt="Bu Dewi" onerror="this.style.visibility='hidden'">
                    <div><b><?= esc($namaPemilik) ?></b><small>Pemilik</small></div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
            </div>
        </header>

        <div class="content">

            <!-- ===== ALERT ===== -->
            <?php if (session()->getFlashdata('success')): ?>
                <div class="toast">
                    <div class="toast-ico"><i class="fa-solid fa-circle-check"></i></div>
                    <div>
                        <b>Pengaturan Berhasil Disimpan</b>
                        <span><?= esc(session()->getFlashdata('success')) ?></span>
                    </div>
                    <button type="button" class="x" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="toast err">
                    <div class="toast-ico"><i class="fa-solid fa-circle-exclamation"></i></div>
                    <div>
                        <b>Pengaturan Gagal Disimpan</b>
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                    </div>
                    <button type="button" class="x" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>

            <!-- ===== JUDUL ===== -->
            <div class="page-head">
                <div>
                    <h1>Pengaturan Toko</h1>
                    <div class="subtitle">
                        Pusat kendali konfigurasi identitas bisnis, legalitas NIB,
                        lokasi toko dan gudang, kanal komunikasi resmi kasir,
                        serta tata pengelolaan mandiri grosir.
                    </div>
                </div>

                <div class="actions">
                    <a class="btn btn-light" href="<?= site_url('pemilik/pengaturan-toko/pratinjau') ?>" target="_blank">
                        <i class="fa-regular fa-eye"></i> Pratinjau Publik
                    </a>
                    <button class="btn btn-light" type="button" onclick="bukaRiwayat()">
                        <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Perubahan
                    </button>
                    <button class="btn btn-primary" type="submit" form="formPengaturan">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Semua Perubahan
                    </button>
                </div>
            </div>

            <!-- ===== STATISTIK (dari konfigurasi tersimpan) ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">STATUS OPERASIONAL <span class="stat-icon"><i class="fa-solid fa-store"></i></span></div>
                    <div class="stat-value"><span class="dot" id="stDot"></span> <span id="stStatus">-</span></div>
                    <div class="stat-desc" id="stJam"><?= esc($hariOps) ?> · <?= esc($jamBuka) ?> - <?= esc($jamTutup) ?></div>
                </div>

                <div class="stat">
                    <div class="stat-top">TITIK LOKASI <span class="stat-icon"><i class="fa-solid fa-warehouse"></i></span></div>
                    <div class="stat-value"><span id="stTitik"><?= $titikLokasi ?></span> Titik</div>
                    <div class="stat-desc">Kapasitas Gudang: <b id="stKapasitas"><?= $kapasitas !== '' ? esc($kapasitas) : '-' ?></b></div>
                </div>

                <div class="stat">
                    <div class="stat-top">SALURAN KOMUNIKASI <span class="stat-icon"><i class="fa-solid fa-headset"></i></span></div>
                    <div class="stat-value"><span id="stSaluran"><?= $jmlSaluran ?></span> Kanal</div>
                    <div class="stat-desc">WhatsApp, telepon, email, website yang terisi</div>
                </div>

                <div class="stat">
                    <div class="stat-top">KEBIJAKAN LOGISTIK <span class="stat-icon"><i class="fa-solid fa-truck-ramp-box"></i></span></div>
                    <div class="stat-value" style="font-size:18px" id="stKebijakan"><?= $kebijakan !== '' ? esc($kebijakan) : '-' ?></div>
                    <div class="stat-desc">Ongkos kirim default: <b id="stOngkir"><?= 'Rp ' . number_format($ongkir, 0, ',', '.') ?></b></div>
                </div>
            </section>

            <!-- ===== BANNER ===== -->
            <section class="policy">
                <span class="tag">TATA KELOLA BISNIS</span>
                <h2>Kebijakan Konfigurasi Grosir Bu Dewi: Transparansi Harga & Ambil Mandiri</h2>
                <p>Atur identitas, lokasi, kontak, jam kerja, serta kebijakan nota dan faktur dalam satu pusat pengaturan toko.</p>
            </section>

            <!-- ===== TAB NAVIGASI ===== -->
            <nav class="tabs" id="tabs">
                <a class="tab active" href="#profil"><i class="fa-solid fa-id-card"></i> 01. Profil Toko & Brand</a>
                <a class="tab" href="#lokasi"><i class="fa-solid fa-warehouse"></i> 02. Lokasi Toko & Gudang</a>
                <a class="tab" href="#kontak"><i class="fa-regular fa-address-book"></i> 03. Kontak & Saluran Resmi</a>
                <a class="tab" href="#jam"><i class="fa-regular fa-clock"></i> 04. Jam Kerja & Ketentuan</a>
                <a class="tab" href="#nota"><i class="fa-solid fa-receipt"></i> 05. Kebijakan Nota & Faktur</a>
            </nav>

            <div class="layout">

                <!-- ===== FORM (field name & action tidak diubah) ===== -->
                <form id="formPengaturan" class="sections"
                    action="<?= site_url('pemilik/pengaturan-toko/simpan') ?>"
                    method="post" enctype="multipart/form-data">

                    <?= csrf_field() ?>

                    <!-- 01 PROFIL -->
                    <section class="panel" id="profil">
                        <div class="panel-head">
                            <span class="num">01</span>
                            <div class="txt">
                                <h2>Profil Toko & Identitas Usaha</h2>
                                <p>Informasi identitas hukum dagang, logo resmi, dan klasifikasi grosir sembako.</p>
                            </div>
                            <?php if ($nib !== ''): ?>
                                <span class="pill" id="pillNib">TERDAFTAR<br>NIB</span>
                            <?php else: ?>
                                <span class="pill soft" id="pillNib">NIB BELUM<br>DIISI</span>
                            <?php endif; ?>
                        </div>

                        <div class="logo-area">
                            <img id="logoPreview" class="logo-preview" src="<?= esc($logoSrc, 'attr') ?>" alt="Logo toko">
                            <div>
                                <b>Logo Usaha Aktif</b>
                                <p>Format PNG, JPG, JPEG, WEBP. Maksimal 2 MB.</p>
                                <input type="file" name="logo" id="logoInput" accept="image/png,image/jpeg,image/webp">
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="fg">
                                <label>NAMA TOKO / BRAND *</label>
                                <input name="nama_brand" required value="<?= nilaiPengaturan($konfigurasi, 'nama_brand', $toko['nama_toko'] ?? 'Grosir Bu Dewi') ?>">
                                <span class="hint">Ditampilkan pada header portal dan slip pesanan.</span>
                            </div>

                            <div class="fg">
                                <label>TAGLINE USAHA</label>
                                <input name="tagline" value="<?= nilaiPengaturan($konfigurasi, 'tagline') ?>">
                                <span class="hint">Motto cetak di bagian bawah struk belanja kasir.</span>
                            </div>

                            <div class="fg">
                                <label>NOMOR INDUK BERUSAHA (NIB)</label>
                                <input name="nib" value="<?= nilaiPengaturan($konfigurasi, 'nib') ?>" placeholder="Masukkan nomor NIB">
                                <span class="hint">Bukti kepatuhan hukum untuk transaksi B2B.</span>
                            </div>

                            <div class="fg">
                                <label>JENIS USAHA</label>
                                <select name="jenis_usaha">
                                    <option value="Grosir dan Eceran" <?= ($konfigurasi['jenis_usaha'] ?? '') === 'Grosir dan Eceran' ? 'selected' : '' ?>>Grosir dan Eceran</option>
                                    <option value="Grosir" <?= ($konfigurasi['jenis_usaha'] ?? '') === 'Grosir' ? 'selected' : '' ?>>Grosir</option>
                                    <option value="Eceran" <?= ($konfigurasi['jenis_usaha'] ?? '') === 'Eceran' ? 'selected' : '' ?>>Eceran</option>
                                </select>
                                <span class="hint">Klasifikasi model bisnis toko.</span>
                            </div>
                        </div>

                        <div class="note">
                            <i class="fa-solid fa-circle-info"></i>
                            Pastikan nama toko dan identitas usaha sesuai dengan dokumen legalitas usaha.
                        </div>
                    </section>

                    <!-- 02 LOKASI -->
                    <section class="panel" id="lokasi">
                        <div class="panel-head">
                            <span class="num">02</span>
                            <div class="txt">
                                <h2>Lokasi Toko & Gudang</h2>
                                <p>Atur alamat operasional dan lokasi penyimpanan persediaan.</p>
                            </div>
                            <span class="pill soft" id="pillTitik"><?= $titikLokasi ?> TITIK<br>TERISI</span>
                        </div>

                        <div class="form-grid">
                            <div class="fg full">
                                <label><i class="fa-solid fa-store"></i> ALAMAT TOKO UTAMA</label>
                                <textarea name="lokasi_toko"><?= nilaiPengaturan($konfigurasi, 'lokasi_toko', $toko['alamat'] ?? '') ?></textarea>
                            </div>

                            <div class="fg full">
                                <label><i class="fa-solid fa-warehouse"></i> ALAMAT GUDANG UTAMA</label>
                                <textarea name="lokasi_gudang"><?= nilaiPengaturan($konfigurasi, 'lokasi_gudang') ?></textarea>
                            </div>

                            <div class="fg">
                                <label>KAPASITAS MAKSIMUM GUDANG</label>
                                <input name="kapasitas_gudang" value="<?= nilaiPengaturan($konfigurasi, 'kapasitas_gudang') ?>" placeholder="Contoh: 145 Ton">
                            </div>
                        </div>

                        <div class="note">
                            <i class="fa-solid fa-warehouse"></i>
                            Alamat gudang disimpan sebagai informasi konfigurasi. Pengelolaan stok tetap mengikuti modul Persediaan.
                        </div>
                    </section>

                    <!-- 03 KONTAK -->
                    <section class="panel" id="kontak">
                        <div class="panel-head">
                            <span class="num">03</span>
                            <div class="txt">
                                <h2>Informasi Kontak & Saluran Komunikasi</h2>
                                <p>Saluran resmi yang dapat dihubungi mitra toko, supplier, dan pembeli.</p>
                            </div>
                            <span class="pill" id="pillNomor"><?= $jmlNomor ?> NOMOR<br>AKTIF</span>
                        </div>

                        <div class="form-grid">
                            <div class="fg">
                                <label><i class="fa-brands fa-whatsapp"></i> NOMOR WHATSAPP RESMI</label>
                                <input name="whatsapp" value="<?= nilaiPengaturan($konfigurasi, 'whatsapp') ?>" placeholder="08xxxxxxxxxx">
                                <span class="hint">Terkoneksi ke modul Pesanan WhatsApp.</span>
                            </div>

                            <div class="fg">
                                <label><i class="fa-solid fa-phone"></i> NOMOR TELEPON TOKO</label>
                                <input name="telepon" value="<?= nilaiPengaturan($konfigurasi, 'telepon', $toko['no_telepon'] ?? '') ?>">
                                <span class="hint">Saluran telepon untuk koordinasi darurat.</span>
                            </div>

                            <div class="fg">
                                <label><i class="fa-regular fa-envelope"></i> ALAMAT EMAIL BISNIS RESMI</label>
                                <input type="email" name="email" value="<?= nilaiPengaturan($konfigurasi, 'email') ?>" placeholder="email@tokokamu.com">
                                <span class="hint">Untuk korespondensi tagihan supplier dan faktur.</span>
                            </div>

                            <div class="fg">
                                <label><i class="fa-solid fa-globe"></i> WEBSITE TOKO</label>
                                <input name="website" value="<?= nilaiPengaturan($konfigurasi, 'website') ?>" placeholder="https://">
                            </div>
                        </div>
                    </section>

                    <!-- 04 JAM KERJA -->
                    <section class="panel" id="jam">
                        <div class="panel-head">
                            <span class="num">04</span>
                            <div class="txt">
                                <h2>Jam Kerja & Ketentuan Self Pick-up</h2>
                                <p>Atur jadwal operasional dan kebijakan logistik toko.</p>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="fg">
                                <label>JAM BUKA</label>
                                <input type="time" name="jam_buka" value="<?= nilaiPengaturan($konfigurasi, 'jam_buka', '05:00') ?>">
                            </div>

                            <div class="fg">
                                <label>JAM TUTUP</label>
                                <input type="time" name="jam_tutup" value="<?= nilaiPengaturan($konfigurasi, 'jam_tutup', '20:00') ?>">
                            </div>

                            <div class="fg">
                                <label>HARI OPERASIONAL</label>
                                <input name="hari_operasional" value="<?= nilaiPengaturan($konfigurasi, 'hari_operasional', 'Senin - Sabtu') ?>">
                            </div>

                            <div class="fg">
                                <label>KEBIJAKAN PENGIRIMAN</label>
                                <select name="kebijakan_pengiriman">
                                    <option value="100% Self Pick-up" <?= ($konfigurasi['kebijakan_pengiriman'] ?? '') === '100% Self Pick-up' ? 'selected' : '' ?>>100% Self Pick-up</option>
                                    <option value="Pengiriman Toko" <?= ($konfigurasi['kebijakan_pengiriman'] ?? '') === 'Pengiriman Toko' ? 'selected' : '' ?>>Pengiriman Toko</option>
                                    <option value="Ambil atau Kirim" <?= ($konfigurasi['kebijakan_pengiriman'] ?? '') === 'Ambil atau Kirim' ? 'selected' : '' ?>>Ambil atau Kirim</option>
                                </select>
                            </div>

                            <div class="fg">
                                <label>ONGKOS KIRIM DEFAULT (RP)</label>
                                <input type="number" min="0" name="ongkos_kirim" value="<?= nilaiPengaturan($konfigurasi, 'ongkos_kirim', '0') ?>">
                            </div>

                            <div class="fg full">
                                <label>CATATAN OPERASIONAL</label>
                                <textarea name="catatan_operasional"><?= nilaiPengaturan($konfigurasi, 'catatan_operasional') ?></textarea>
                            </div>
                        </div>
                    </section>

                    <!-- 05 NOTA -->
                    <section class="panel" id="nota">
                        <div class="panel-head">
                            <span class="num">05</span>
                            <div class="txt">
                                <h2>Kebijakan Nota, Faktur & Pembukuan Kasir</h2>
                                <p>Atur informasi yang ditampilkan pada nota transaksi toko.</p>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="fg full">
                                <label>SYARAT PEMBAYARAN</label>
                                <textarea name="syarat_pembayaran"><?= nilaiPengaturan($konfigurasi, 'syarat_pembayaran') ?></textarea>
                            </div>

                            <div class="fg full">
                                <label>CATATAN PADA NOTA</label>
                                <textarea name="catatan_nota"><?= nilaiPengaturan($konfigurasi, 'catatan_nota') ?></textarea>
                            </div>

                            <div class="fg full">
                                <label>FOOTER NOTA</label>
                                <input name="footer_nota" value="<?= nilaiPengaturan($konfigurasi, 'footer_nota') ?>">
                            </div>
                        </div>

                        <div class="note">
                            <i class="fa-solid fa-receipt"></i>
                            Pengaturan ini menyimpan teks konfigurasi nota. Agar tampil pada struk, modul Penjualan juga perlu membaca konfigurasi ini.
                        </div>
                    </section>

                    <div class="form-footer">
                        <button type="reset" class="btn btn-light" id="btnReset">
                            <i class="fa-solid fa-rotate-left"></i> Kosongkan Perubahan Form
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Semua Perubahan
                        </button>
                    </div>
                </form>

                <!-- ===== KANAN: RINGKASAN KONFIGURASI AKTIF (live dari isi form) ===== -->
                <aside class="aside">
                    <div class="card">
                        <div class="card-title">
                            <h3>Ringkasan<br>Konfigurasi Aktif</h3>
                            <small>Live Preview</small>
                        </div>

                        <div class="pv-hero">
                            <img id="pvLogo" src="<?= esc($logoSrc, 'attr') ?>" alt="Logo">
                            <h3 id="pvNama"><?= $namaBrand !== '' ? esc($namaBrand) : '-' ?></h3>
                            <div class="tg" id="pvTagline"><?= esc($tagline) ?></div>
                            <div class="pv-status">
                                <span class="on" id="pvBuka"><i class="fa-regular fa-circle-check"></i> -</span>
                                <span id="pvJam"><?= esc($jamBuka) ?> - <?= esc($jamTutup) ?></span>
                            </div>
                        </div>

                        <div class="pv-rows">
                            <div class="pv-row"><span>WhatsApp Kasir</span><span id="pvWa"><?= $whatsapp !== '' ? esc($whatsapp) : '-' ?></span></div>
                            <div class="pv-row"><span>Telepon</span><span id="pvTelp"><?= $telepon !== '' ? esc($telepon) : '-' ?></span></div>
                            <div class="pv-row"><span>Hari Operasional</span><span id="pvHari"><?= esc($hariOps) ?></span></div>
                            <div class="pv-row"><span>Metode Ambil</span><span id="pvMetode"><?= $kebijakan !== '' ? esc($kebijakan) : '-' ?></span></div>
                            <div class="pv-row"><span>Titik Lokasi</span><span id="pvTitik"><?= $titikLokasi ?> Titik<?= $kapasitas !== '' ? ' (' . esc($kapasitas) . ')' : '' ?></span></div>
                        </div>

                        <?php if (!empty($diperbarui)): ?>
                            <div class="saved">
                                <i class="fa-regular fa-circle-check"></i> Terakhir Disimpan:<br>
                                <b><?= esc(date('d M Y, H:i', strtotime((string) $diperbarui))) ?> WIB</b>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button class="btn btn-primary btn-block" type="submit" form="formPengaturan">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Semua Perubahan
                    </button>
                </aside>
            </div>
        </div>
    </main>

    <!-- ===== MODAL RIWAYAT ===== -->
    <div class="modal" id="modalRiwayat">
        <div class="modal-box">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                <h2>Riwayat Perubahan Pengaturan</h2>
                <button class="btn btn-danger" type="button" onclick="tutupRiwayat()">Tutup</button>
            </div>
            <div id="isiRiwayat">Memuat riwayat...</div>
        </div>
    </div>

    <script>
        const q = s => document.querySelector(s);
        const nilai = n => {
            const el = q('[name="' + n + '"]');
            return el ? el.value.trim() : '';
        };
        const rupiah = n => 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');

        // ===== RINGKASAN LIVE (membaca isi form saat ini) =====
        function menit(t) {
            const p = (t || '').split(':');
            return p.length >= 2 ? (+p[0]) * 60 + (+p[1]) : null;
        }

        function segarkan() {
            const nama = nilai('nama_brand');
            q('#pvNama').textContent = nama || '-';
            q('#pvTagline').textContent = nilai('tagline');
            q('#pvWa').textContent = nilai('whatsapp') || '-';
            q('#pvTelp').textContent = nilai('telepon') || '-';
            q('#pvHari').textContent = nilai('hari_operasional') || '-';

            const kebijakan = nilai('kebijakan_pengiriman');
            q('#pvMetode').textContent = kebijakan || '-';
            q('#stKebijakan').textContent = kebijakan || '-';
            q('#stOngkir').textContent = rupiah(nilai('ongkos_kirim'));

            const kap = nilai('kapasitas_gudang');
            const titik = [nilai('lokasi_toko'), nilai('lokasi_gudang')].filter(Boolean).length;
            q('#pvTitik').textContent = titik + ' Titik' + (kap ? ' (' + kap + ')' : '');
            q('#stTitik').textContent = titik;
            q('#stKapasitas').textContent = kap || '-';
            q('#pillTitik').innerHTML = titik + ' TITIK<br>TERISI';

            const saluran = ['whatsapp', 'telepon', 'email', 'website'].filter(n => nilai(n)).length;
            const nomor = ['whatsapp', 'telepon'].filter(n => nilai(n)).length;
            q('#stSaluran').textContent = saluran;
            q('#pillNomor').innerHTML = nomor + ' NOMOR<br>AKTIF';

            const pn = q('#pillNib');
            if (nilai('nib')) {
                pn.className = 'pill';
                pn.innerHTML = 'TERDAFTAR<br>NIB';
            } else {
                pn.className = 'pill soft';
                pn.innerHTML = 'NIB BELUM<br>DIISI';
            }

            // Status operasional mengikuti hari dan jam lokal Indonesia.
            const buka = nilai('jam_buka');
            const tutup = nilai('jam_tutup');
            const b = menit(buka);
            const t = menit(tutup);
            const now = new Date();
            const hariIndex = now.getDay(); // Minggu = 0
            const menitSekarang = now.getHours() * 60 + now.getMinutes();

            const namaHari = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
            const jadwal = (nilai('hari_operasional') || 'Senin - Sabtu')
                .toLowerCase()
                .replace(/\s+sampai\s+/g, '-')
                .replace(/\s+sd\.?\s+/g, '-')
                .replace(/\s+hingga\s+/g, '-')
                .replace(/\s+/g, ' ')
                .trim();

            let hariBuka = [];
            if (jadwal.includes('setiap hari') || jadwal.includes('tiap hari')) {
                hariBuka = [0, 1, 2, 3, 4, 5, 6];
            } else {
                const cocokRentang = jadwal.match(/(minggu|senin|selasa|rabu|kamis|jumat|sabtu)\s*-\s*(minggu|senin|selasa|rabu|kamis|jumat|sabtu)/);
                if (cocokRentang) {
                    const awal = namaHari.indexOf(cocokRentang[1]);
                    const akhir = namaHari.indexOf(cocokRentang[2]);
                    let i = awal;
                    while (true) {
                        hariBuka.push(i);
                        if (i === akhir) break;
                        i = (i + 1) % 7;
                    }
                } else {
                    namaHari.forEach((hari, index) => {
                        if (new RegExp('(^|[^a-z])' + hari + '([^a-z]|$)').test(jadwal)) {
                            hariBuka.push(index);
                        }
                    });
                }
            }

            const hariIniBuka = hariBuka.includes(hariIndex);
            let jamSekarangBuka = false;
            if (b !== null && t !== null) {
                jamSekarangBuka = b <= t
                    ? (menitSekarang >= b && menitSekarang < t)
                    : (menitSekarang >= b || menitSekarang < t);
            }
            const isBuka = hariIniBuka && jamSekarangBuka;
            const label = isBuka ? 'Toko Sedang Buka' : 'Toko Sedang Tutup';
            const alasan = !hariIniBuka ? 'Hari ini tidak beroperasi' : (!jamSekarangBuka ? 'Di luar jam operasional' : 'Sedang beroperasi');

            q('#stStatus').textContent = isBuka ? 'Toko Buka' : 'Toko Tutup';
            q('#stDot').className = 'dot' + (isBuka ? '' : ' off');
            q('#stJam').textContent = (nilai('hari_operasional') || '-') + ' · ' + buka + ' - ' + tutup + ' WIB';
            q('#pvBuka').className = isBuka ? 'on' : 'off';
            q('#pvBuka').innerHTML = '<i class="fa-regular fa-circle-check"></i> ' + label;
            q('#pvJam').textContent = alasan + ' · ' + buka + ' - ' + tutup + ' WIB';
        }

        document.querySelectorAll('#formPengaturan input, #formPengaturan textarea, #formPengaturan select')
            .forEach(el => el.addEventListener('input', segarkan));
        q('#btnReset').addEventListener('click', () => setTimeout(segarkan, 0));
        segarkan();
        setInterval(segarkan, 60000);

        // ===== PRATINJAU LOGO =====
        const logoInput = q('#logoInput');
        logoInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                alert('Pilih file gambar yang valid.');
                this.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran logo maksimal 2 MB.');
                this.value = '';
                return;
            }
            const url = URL.createObjectURL(file);
            q('#logoPreview').src = url;
            q('#pvLogo').src = url;
        });

        // ===== TAB = ANCHOR + SCROLL SPY =====
        const tabLinks = Array.from(document.querySelectorAll('#tabs .tab'));
        const panels = tabLinks.map(a => q(a.getAttribute('href')));

        function aktifkanTab() {
            let idx = 0;
            const batas = window.scrollY + 190;
            panels.forEach((p, i) => {
                if (p && p.offsetTop <= batas) idx = i;
            });
            tabLinks.forEach((a, i) => a.classList.toggle('active', i === idx));
        }
        window.addEventListener('scroll', aktifkanTab, {
            passive: true
        });
        aktifkanTab();

        // ===== RIWAYAT =====
        function bukaRiwayat() {
            const isi = q('#isiRiwayat');
            q('#modalRiwayat').classList.add('show');
            isi.innerHTML = 'Memuat riwayat...';

            fetch('<?= site_url('pemilik/pengaturan-toko/riwayat') ?>')
                .then(r => {
                    if (!r.ok) throw new Error('Gagal mengambil riwayat.');
                    return r.json();
                })
                .then(data => {
                    if (!data.length) {
                        isi.innerHTML = '<p>Belum ada riwayat perubahan.</p>';
                        return;
                    }
                    isi.innerHTML = data.map(item => `
                        <div class="history-item">
                            <b>${escapeHtml(item.aktivitas)}</b>
                            <p>${escapeHtml(item.keterangan || '')}</p>
                            <small>${escapeHtml(item.nama_lengkap || 'Pemilik')} · ${escapeHtml(item.created_at)}</small>
                        </div>
                    `).join('');
                })
                .catch(() => {
                    isi.innerHTML = '<p>Riwayat belum dapat dimuat.</p>';
                });
        }

        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[c]);
        }

        function tutupRiwayat() {
            q('#modalRiwayat').classList.remove('show');
        }
        q('#modalRiwayat').addEventListener('click', function(e) {
            if (e.target === this) tutupRiwayat();
        });
    </script>
</body>

</html>