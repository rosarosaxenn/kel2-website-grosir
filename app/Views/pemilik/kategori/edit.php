<?php
$menuAktif = 'pemilik/kategori';
// ===== DATA DARI CONTROLLER (logika asli dipertahankan) =====
$id = (int) ($dataKategori['id_kategori'] ?? 0);
$nama = old('nama_kategori', $dataKategori['nama_kategori'] ?? '');
$deskripsi = old('deskripsi', $dataKategori['deskripsi'] ?? '');
$status = (string) old(
    'status_aktif',
    !empty($dataKategori['status_aktif']) ? '1' : '0'
);
$kodeKategori = 'KTG' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);

// ===== DATA OPSIONAL (kirim dari controller bila tersedia) =====
// $jumlahProduk : jumlah produk aktif pada kategori ini
// $produkTerkait: [['nama'=>, 'sku'=>, 'stok_toko'=>, 'stok_gudang'=>, 'gambar'=>], ...] (maks. 4 produk volume tertinggi)
$jumlahProduk = (int) ($jumlahProduk ?? 0);
$produkTerkait = $produkTerkait ?? [];
$ikonKategori = $dataKategori['ikon'] ?? 'fa-apple-whole';

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Kategori - Grosir Bu Dewi</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --purple: #30216f;
            --purple2: #4b3693;
            --yellow: #f4d34f;
            --ink: #30284b;
            --muted: #a29589;
            --line: #eee7df;
            --green: #16a477;
            --red: #df5148;
            --soft: #fbf1e7;
            --border: #eee3d9
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f6f3ee;
            color: var(--ink);
            font-size: 13px
        }

        a {
            text-decoration: none;
            color: inherit
        }

        button,
        input,
        textarea {
            font-family: inherit
        }

        /* ===== SIDEBAR (disalin persis dari dashboard) ===== */
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 260px;
            background: var(--purple);
            color: #fff;
            padding: 18px 12px;
            overflow-y: auto;
            z-index: 10;
            display: flex;
            flex-direction: column
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 2px 6px 18px;
            font-weight: 800;
            font-size: 13px;
            font-family: 'Playfair Display', serif
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: #fff;
            border-radius: 12px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            overflow: hidden
        }

        .brand-icon img {
            width: 88%;
            height: 88%;
            object-fit: contain;
            display: block
        }

        .brand small {
            display: block;
            font-family: 'DM Sans';
            font-size: 8px;
            color: var(--yellow);
            letter-spacing: 1px;
            margin-top: 3px
        }

        .brand .fa-angles-left {
            margin-left: auto;
            color: #a69acb;
            font-size: 11px
        }

        .menu-title {
            font-size: 8px;
            letter-spacing: 1.5px;
            color: #a69acb;
            font-weight: 800;
            padding: 10px 8px
        }

        .nav {
            display: grid;
            gap: 3px
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px;
            border-radius: 8px;
            font-size: 11px;
            color: #ddd6ef
        }

        .nav a i {
            width: 15px;
            text-align: center
        }

        .nav a:hover,
        .nav a.active {
            background: var(--yellow);
            color: var(--purple);
            font-weight: 800
        }

        .badge-menu {
            margin-left: auto;
            padding: 3px 7px;
            border-radius: 12px;
            font-size: 8px;
            color: #fff;
            font-weight: 700
        }

        .b-red {
            background: #db483d
        }

        .b-teal {
            background: #2f8f8a
        }

        .profile-sidebar {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #51458a
        }

        .profile-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px;
            border-radius: 8px;
            font-size: 11px;
            color: #ddd6ef
        }

        .profile-item .profile-photo {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            object-position: center;
            border: 2px solid var(--yellow);
            background: #fff;
            flex-shrink: 0;
            display: block
        }

        .profile-item .profile-info {
            min-width: 0;
            line-height: 1.4
        }

        .profile-item b {
            color: #fff
        }

        .profile-item small {
            color: #a69acb;
            font-size: 9px;
            margin-left: 4px
        }

        .profile-item .logout-ico {
            margin-left: auto;
            color: #a69acb
        }

        .profile-item .logout-ico:hover {
            color: var(--yellow)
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
            font-size: 11px
        }

        .crumb {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #7a6f86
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
            gap: 16px
        }

        .search {
            padding: 10px 16px;
            width: 450px;
            max-width: 40vw;
            border: 1px solid #e6d9c8;
            background: #fbf5ec;
            border-radius: 10px;
            font-size: 11px;
            color: var(--muted)
        }

        .bell {
            position: relative;
            color: #7a6f86;
            font-size: 16px
        }

        .bell .dot-r {
            position: absolute;
            top: -3px;
            right: -3px;
            width: 8px;
            height: 8px;
            background: var(--red);
            border-radius: 50%;
            border: 1.5px solid #fff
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
            padding: 26px 24px 24px
        }

        /* ===== JUDUL ===== */
        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 24px
        }

        .eyebrow {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 9px;
            margin-bottom: 10px
        }

        .pill {
            padding: 5px 11px;
            border-radius: 20px;
            background: #ffedb5;
            color: #725900;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .6px
        }

        .pill.green {
            background: #e7f7ef;
            color: #078b68
        }

        .pill.gray {
            background: #e6dccf;
            color: #6f6580
        }

        .pill.gold {
            background: #ffdf69;
            color: #725900
        }

        .page-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            margin-bottom: 8px;
            color: #2a1c63
        }

        .page-heading p {
            color: #6f6580;
            font-size: 13px
        }

        .back-btn {
            background: #fff;
            border: 1px solid #e6dccf;
            padding: 12px 18px;
            color: #4a4160;
            border-radius: 25px;
            font-size: 12px;
            white-space: nowrap;
            display: inline-flex;
            gap: 8px;
            align-items: center
        }

        /* ===== GRID ===== */
        .form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 24px;
            align-items: start
        }

        .left-column,
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 24px
        }

        .card {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 14px;
            padding: 24px
        }

        .card-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee8e3
        }

        .card-heading h2 {
            font-size: 19px;
            color: var(--purple);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px
        }

        .card-heading h2 .dot-p {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--purple)
        }

        .card-heading h2 i {
            font-size: 16px
        }

        .tag {
            padding: 6px 12px;
            border-radius: 5px;
            background: var(--soft);
            color: #76624f;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .5px;
            white-space: nowrap
        }

        .link-more {
            font-size: 10px;
            font-weight: 800;
            color: var(--purple);
            letter-spacing: .5px;
            white-space: nowrap
        }

        /* ===== FIELD ===== */
        .two-fields {
            display: grid;
            grid-template-columns: 1fr 1.05fr;
            gap: 16px;
            margin-bottom: 20px
        }

        .field {
            margin-bottom: 20px
        }

        .two-fields .field {
            margin-bottom: 0
        }

        .field-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #302a29;
            font-size: 12px
        }

        .field-label small {
            color: #7a5c00;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .5px
        }

        .required {
            color: #d83232
        }

        .field input[type="text"],
        .field textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #e7dce9;
            border-radius: 9px;
            background: #fff;
            color: var(--ink);
            font-size: 14px;
            outline: none
        }

        .field input:focus,
        .field textarea:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(52, 33, 111, .06)
        }

        .input-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid #e7dce9;
            border-radius: 9px;
            padding: 0 14px;
            background: #fff;
            color: #6f6580
        }

        .input-wrap:focus-within {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(52, 33, 111, .06)
        }

        .input-wrap input[type="text"] {
            border: 0 !important;
            box-shadow: none !important;
            padding: 13px 0 !important;
            background: transparent !important
        }

        .input-wrap.locked {
            background: #f7f0eb;
            color: #a39588
        }

        .input-wrap.locked input {
            color: #80778a !important
        }

        .field textarea {
            min-height: 92px;
            resize: vertical;
            line-height: 1.7
        }

        .helper {
            color: #4a4160;
            font-size: 11px;
            margin-top: 9px;
            line-height: 1.5
        }

        .counter {
            text-align: right;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .4px;
            color: #6f6580;
            margin-top: 8px
        }

        /* ===== STATUS ===== */
        .status-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        .status-option {
            position: relative
        }

        .status-option input {
            position: absolute;
            opacity: 0
        }

        .status-option label {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 16px;
            min-height: 72px;
            border: 1px solid var(--border);
            border-radius: 11px;
            background: var(--soft);
            cursor: pointer
        }

        .status-option .radio {
            width: 16px;
            height: 16px;
            border: 1.5px solid #8a7f99;
            border-radius: 50%;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #fff
        }

        .status-option input:checked+label {
            border: 2px solid var(--purple);
            background: #fff
        }

        .status-option input:checked+label .radio {
            border-color: var(--purple)
        }

        .status-option input:checked+label .radio::after {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--purple)
        }

        .status-title {
            font-size: 14px;
            color: #302a29;
            display: flex;
            gap: 8px;
            align-items: center
        }

        .status-description {
            margin-top: 5px;
            font-size: 11px;
            color: #4a4160;
            line-height: 1.5
        }

        .dot-green,
        .dot-red {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block
        }

        .dot-green {
            background: #19b987
        }

        .dot-red {
            background: #d92f35
        }

        /* ===== PRODUK TERKAIT ===== */
        .rel-desc {
            font-size: 12px;
            color: #4a4160;
            margin-bottom: 18px
        }

        .product-list {
            display: grid;
            gap: 12px
        }

        .product-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--soft);
            font-size: 12px;
            color: #302a29
        }

        .product-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0
        }

        .product-thumb {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: #fff;
            object-fit: cover;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            color: #b5a99b;
            overflow: hidden
        }

        .product-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover
        }

        .product-left b {
            font-weight: 500;
            display: block;
            margin-bottom: 4px
        }

        .product-sku {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .5px;
            color: #4a4160
        }

        .product-meta {
            text-align: right;
            white-space: nowrap;
            line-height: 1.6;
            color: #4a4160
        }

        .product-meta .t {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .4px;
            color: #302a29
        }

        .empty-products {
            padding: 20px;
            background: var(--soft);
            border-radius: 9px;
            color: #83766c;
            font-size: 12px;
            text-align: center
        }

        /* ===== KANAN ===== */
        .preview-box {
            background: var(--soft);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px
        }

        .preview-top {
            display: flex;
            align-items: center;
            gap: 18px
        }

        .preview-icon {
            position: relative;
            width: 96px;
            height: 96px;
            border-radius: 12px;
            background: #fbdc59;
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 34px;
            flex-shrink: 0
        }

        .preview-icon .live {
            position: absolute;
            right: -4px;
            bottom: -4px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #19b987;
            border: 2px solid #fff
        }

        .preview-title {
            font-weight: 800;
            color: #1f1a33;
            font-size: 15px;
            margin-bottom: 8px
        }

        .preview-format {
            color: #4a4160;
            font-size: 12px;
            margin-bottom: 8px
        }

        .preview-sub {
            color: #7a5c00;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .3px
        }

        .preview-actions {
            display: flex;
            gap: 10px;
            margin-top: 16px
        }

        .preview-button {
            flex: 1;
            padding: 11px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--soft);
            color: var(--purple);
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            gap: 8px;
            align-items: center;
            justify-content: center
        }

        .preview-button.delete {
            flex: 0 0 auto;
            padding: 11px 16px;
            color: #cf2626;
            background: #fff0ee;
            border-color: #fff0ee
        }

        .filter-title {
            font-size: 10px;
            color: #1f1a33;
            font-weight: 800;
            letter-spacing: .6px;
            margin: 20px 0 12px
        }

        .pos-preview {
            padding: 14px;
            background: var(--soft);
            border: 1px solid var(--border);
            border-radius: 10px
        }

        .pos-item {
            display: flex;
            align-items: center;
            gap: 14px
        }

        .pos-icon {
            width: 46px;
            height: 46px;
            border-radius: 9px;
            display: grid;
            place-items: center;
            background: var(--purple2);
            color: #fff;
            font-size: 20px;
            flex-shrink: 0
        }

        .pos-name {
            font-size: 15px;
            font-weight: 700;
            color: #1f1a33
        }

        .pos-count {
            margin-top: 4px;
            font-size: 12px;
            color: #4a4160
        }

        .top-badge {
            margin-left: auto;
            padding: 7px 11px;
            background: #ffdf69;
            border-radius: 5px;
            color: #4a3a00;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap
        }

        .filter-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px
        }

        .chip {
            padding: 9px 13px;
            border-radius: 20px;
            background: #eee4dc;
            color: #4a4160;
            font-size: 12px
        }

        .chip.active {
            background: var(--purple2);
            color: #fff;
            display: inline-flex;
            gap: 7px;
            align-items: center
        }

        .chip.active .d {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--yellow)
        }

        .warning {
            background: #fff2cb;
            border: 1px solid #ffdf77;
            border-radius: 12px;
            padding: 18px;
            color: #816600;
            font-size: 12px;
            line-height: 1.8;
            display: flex;
            gap: 14px
        }

        .warning i {
            color: #725900;
            font-size: 16px;
            margin-top: 2px
        }

        .warning strong {
            display: block;
            margin-bottom: 4px;
            color: #4a3a00;
            font-size: 12px
        }

        .warning b {
            color: #4a3a00
        }

        .error {
            background: #fff0ee;
            color: #bd3029;
            padding: 12px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 15px
        }

        /* ===== FOOTER ===== */
        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 20px 24px;
            margin-top: 32px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 3px 8px rgba(50, 30, 70, .07)
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 20px;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px
        }

        .btn-primary {
            background: var(--purple2);
            color: #fff
        }

        .btn-primary:hover {
            background: var(--purple)
        }

        .btn-light {
            background: var(--soft);
            color: #4a4160;
            border: 1px solid var(--border)
        }

        .btn-delete {
            background: #ffdddd;
            color: #bd2020
        }

        .footer-actions {
            display: flex;
            gap: 12px
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .form-grid {
                grid-template-columns: 1fr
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

            .page-heading {
                flex-direction: column
            }

            .two-fields,
            .status-grid {
                grid-template-columns: 1fr
            }

            .footer {
                flex-direction: column;
                align-items: stretch
            }

            .footer-actions {
                flex-wrap: wrap
            }

            .topbar {
                padding: 0 12px
            }
        }
    </style>
</head>

<body>

<?php echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]); ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="<?= site_url('pemilik/kategori') ?>">Kategori Barang</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Edit Kategori</b>
            </div>
            <div class="topbar-right">
                <div class="search"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari produk, transaksi, pelanggan...</div>
                <div class="bell"><i class="fa-regular fa-bell"></i><span class="dot-r"></span></div>
                <div class="who">
                    <img src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>" alt="Bu Dewi" onerror="this.style.visibility='hidden'">
                    <div><b>Bu Dewi</b><small>Pemilik</small></div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
            </div>
        </header>

        <div class="content">

            <!-- ===== JUDUL ===== -->
            <div class="page-heading">
                <div>
                    <div class="eyebrow">
                        <span class="pill">● KATALOG GROSIR • <?= esc($kodeKategori) ?></span>
                        <span class="pill gray" id="pillStatus"><i class="fa-solid fa-circle-check"></i> <?= number_format($jumlahProduk, 0, ',', '.') ?> SKU <?= $status === '1' ? 'Aktif' : 'Tidak Aktif' ?></span>
                    </div>
                    <h1>Edit Kategori: <?= esc($nama) ?></h1>
                    <p>Perbarui informasi master, deskripsi, serta pengaturan visibilitas kategori barang grosir.</p>
                </div>
                <a href="<?= site_url('pemilik/kategori') ?>" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Kembali ke Data Kategori</a>
            </div>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="error"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('errors')): ?>
                <div class="error">
                    <?php foreach (session()->getFlashdata('errors') as $error): ?>
                        <div>• <?= esc($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('pemilik/kategori/update/' . $id) ?>" method="post">
                <?= csrf_field() ?>

                <div class="form-grid">

                    <!-- ===== KOLOM KIRI ===== -->
                    <div class="left-column">

                        <!-- INFORMASI KATEGORI -->
                        <section class="card">
                            <div class="card-heading">
                                <h2><span class="dot-p"></span> Informasi Kategori</h2>
                                <span class="tag">RELASI TERKUNCI</span>
                            </div>

                            <div class="two-fields">
                                <div class="field">
                                    <div class="field-label">
                                        <span>Kode Kategori</span>
                                        <small><i class="fa-solid fa-lock"></i> Terkunci Sistem</small>
                                    </div>
                                    <div class="input-wrap locked">
                                        <i class="fa-solid fa-key"></i>
                                        <input type="text" value="<?= esc($kodeKategori) ?>" readonly>
                                        <i class="fa-solid fa-lock"></i>
                                    </div>
                                    <div class="helper">Kode permanen database produk.</div>
                                </div>

                                <div class="field">
                                    <div class="field-label">
                                        <label for="nama_kategori">Nama Kategori <span class="required">*</span></label>
                                    </div>
                                    <div class="input-wrap">
                                        <i class="fa-solid fa-tag"></i>
                                        <input type="text" id="nama_kategori" name="nama_kategori" maxlength="60" value="<?= esc($nama) ?>" required>
                                    </div>
                                    <div class="helper">Tampil di nota dan katalog web.</div>
                                </div>
                            </div>

                            <div class="field">
                                <div class="field-label">
                                    <label for="deskripsi">Deskripsi Kategori</label>
                                </div>
                                <textarea id="deskripsi" name="deskripsi" maxlength="200"><?= esc($deskripsi) ?></textarea>
                                <div class="counter">Maks. 200 karakter ringkas</div>
                            </div>

                            <div class="field" style="margin-bottom:0">
                                <div class="field-label"><span>Status Operasional / Visibilitas</span></div>
                                <div class="status-grid">
                                    <div class="status-option">
                                        <input type="radio" id="aktif" name="status_aktif" value="1" <?= $status === '1' ? 'checked' : '' ?>>
                                        <label for="aktif">
                                            <span class="radio"></span>
                                            <div>
                                                <div class="status-title">Aktif Penuh <span class="dot-green"></span></div>
                                                <div class="status-description">Tampil di POS kasir & online</div>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="status-option">
                                        <input type="radio" id="nonaktif" name="status_aktif" value="0" <?= $status === '0' ? 'checked' : '' ?>>
                                        <label for="nonaktif">
                                            <span class="radio"></span>
                                            <div>
                                                <div class="status-title">Nonaktifkan <span class="dot-red"></span></div>
                                                <div class="status-description">Sembunyikan dari katalog aktif</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- RELASI PRODUK -->
                        <section class="card">
                            <div class="card-heading">
                                <h2><i class="fa-regular fa-rectangle-list"></i> Statistik & Relasi Produk (<?= number_format($jumlahProduk, 0, ',', '.') ?> SKU)</h2>
                                <a href="<?= site_url('pemilik/produk') ?>" class="link-more">Lihat Semua Produk <i class="fa-solid fa-arrow-right"></i></a>
                            </div>

                            <?php if (!empty($produkTerkait)): ?>
                                <p class="rel-desc"><?= count($produkTerkait) ?> produk komoditas volume tertinggi yang terhubung langsung pada kategori ini:</p>
                                <div class="product-list">
                                    <?php foreach ($produkTerkait as $p): ?>
                                        <div class="product-item">
                                            <div class="product-left">
                                                <span class="product-thumb">
                                                    <?php if (!empty($p['gambar'])): ?>
                                                        <img src="<?= base_url('uploads/produk/' . $p['gambar']) ?>" alt="<?= esc($p['nama']) ?>">
                                                    <?php else: ?>
                                                        <i class="fa-regular fa-image"></i>
                                                    <?php endif; ?>
                                                </span>
                                                <div>
                                                    <b><?= esc($p['nama']) ?></b>
                                                    <span class="product-sku">SKU: <?= esc($p['sku']) ?></span>
                                                </div>
                                            </div>
                                            <div class="product-meta">
                                                <div class="t">Toko: <?= esc($p['stok_toko']) ?></div>
                                                <div>Gudang: <?= esc($p['stok_gudang']) ?></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-products">Belum ada produk yang terhubung dengan kategori ini.</div>
                            <?php endif; ?>
                        </section>
                    </div>

                    <!-- ===== KOLOM KANAN ===== -->
                    <aside class="right-column">

                        <!-- IKON & FOTO -->
                        <section class="card">
                            <div class="card-heading">
                                <h2>Ikon & Foto Kategori</h2>
                                <span class="pill gold">UTAMA</span>
                            </div>

                            <div class="preview-box">
                                <div class="preview-top">
                                    <div class="preview-icon">
                                        <i class="fa-solid <?= esc($ikonKategori) ?>"></i>
                                        <span class="live"></span>
                                    </div>
                                    <div>
                                        <div class="preview-title">Ikon Karung <span id="icoNama"><?= esc($nama) ?></span></div>
                                        <div class="preview-format">Format: SVG Vektor / Rasio 1:1</div>
                                        <div class="preview-sub">Resolusi tajam di layar POS kasir</div>
                                    </div>
                                </div>
                            </div>

                            <div class="preview-actions">
                                <button type="button" class="preview-button" onclick="alert('Kolom ikon belum tersedia di tabel kategori database.')">
                                    <i class="fa-regular fa-image"></i> Ganti Gambar / Ikon
                                </button>
                                <button type="button" class="preview-button delete" onclick="alert('Kolom ikon belum tersedia di tabel kategori database.')">
                                    <i class="fa-regular fa-trash-can"></i> Hapus
                                </button>
                            </div>
                        </section>

                        <!-- PRATINJAU POS -->
                        <section class="card">
                            <div class="card-heading">
                                <h2><i class="fa-regular fa-eye"></i> Pratinjau POS & Website</h2>
                                <span class="pill gold">Realtime</span>
                            </div>

                            <div class="filter-title" style="margin-top:0">TOMBOL CEPAT MESIN KASIR POS</div>
                            <div class="pos-preview">
                                <div class="pos-item">
                                    <div class="pos-icon"><i class="fa-solid <?= esc($ikonKategori) ?>"></i></div>
                                    <div>
                                        <div class="pos-name" id="previewName"><?= esc($nama) ?></div>
                                        <div class="pos-count"><?= number_format($jumlahProduk, 0, ',', '.') ?> Pilihan Barang</div>
                                    </div>
                                    <span class="top-badge">TOP #1 KASIR</span>
                                </div>
                            </div>

                            <div class="filter-title">FILTER MENU NAVIGASI E-COMMERCE</div>
                            <div class="preview-box" style="padding:12px">
                                <div class="filter-chips">
                                    <span class="chip active"><i class="fa-solid <?= esc($ikonKategori) ?>"></i> <span id="previewChip"><?= esc($nama) ?></span> <span class="d"></span></span>
                                    <span class="chip">Bumbu & Rempah</span>
                                    <span class="chip">Minyak</span>
                                </div>
                            </div>
                        </section>

                        <!-- PERINGATAN -->
                        <section class="warning">
                            <i class="fa-solid fa-shield-halved"></i>
                            <div>
                                <strong>Perhatian & Proteksi Bisnis</strong>
                                Kategori <b>"<span id="warningName"><?= esc($nama) ?></span>"</b> saat ini menaungi <b><?= number_format($jumlahProduk, 0, ',', '.') ?> produk aktif</b>. Mengubah nama atau status operasional akan disinkronkan secara aman ke seluruh modul kasir dan transaksi grosir.
                            </div>
                        </section>
                    </aside>
                </div>

                <!-- ===== FOOTER ===== -->
                <div class="footer">
                    <div>
                        <a href="<?= site_url('pemilik/kategori/hapus/' . $id) ?>" class="btn btn-delete" id="deleteButton">
                            <i class="fa-regular fa-trash-can"></i> Hapus Kategori
                        </a>
                    </div>
                    <div class="footer-actions">
                        <a href="<?= site_url('pemilik/kategori') ?>" class="btn btn-light">Batal</a>
                        <button type="submit" class="btn btn-primary"><i class="fa-regular fa-floppy-disk"></i> Simpan Perubahan</button>
                    </div>
                </div>
            </form>

            <!-- FORM HAPUS TERPISAH -->
            <form id="deleteForm" action="<?= site_url('pemilik/kategori/hapus/' . $id) ?>" method="post" style="display:none">
                <?= csrf_field() ?>
            </form>

        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const nama = document.getElementById('nama_kategori');
            const jumlah = '<?= number_format($jumlahProduk, 0, ',', '.') ?>';

            function updatePreview() {
                const v = nama.value.trim() || 'Nama Kategori';
                document.getElementById('previewName').textContent = v;
                document.getElementById('previewChip').textContent = v;
                document.getElementById('warningName').textContent = v;
                document.getElementById('icoNama').textContent = v;

                const st = document.querySelector('input[name="status_aktif"]:checked');
                const pill = document.getElementById('pillStatus');
                const aktif = st && st.value === '1';
                pill.className = 'pill ' + (aktif ? 'green' : 'gray');
                pill.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + jumlah + ' SKU ' + (aktif ? 'Aktif' : 'Tidak Aktif');
            }

            nama.addEventListener('input', updatePreview);
            document.querySelectorAll('input[name="status_aktif"]').forEach(function(el) {
                el.addEventListener('change', updatePreview);
            });

            document.getElementById('deleteButton').addEventListener('click', function(e) {
                e.preventDefault();
                if (confirm('Apakah kamu yakin ingin menghapus kategori ini? Pastikan kategori tidak masih digunakan oleh produk.')) {
                    document.getElementById('deleteForm').submit();
                }
            });

            updatePreview();
        });
    </script>

</body>

</html>