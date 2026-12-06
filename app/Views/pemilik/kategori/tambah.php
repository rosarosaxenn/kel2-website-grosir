<?php
$menuAktif = 'pemilik/kategori';
// ===== DATA DARI CONTROLLER =====
$kodeKategori = $kodeKategori ?? 'KTG007';
$old = $old ?? [];
$statusAktif = old('status_aktif') ?? '1';
$ikonDipilih = old('ikon') ?: 'fa-kitchen-set';

// ===== PILIHAN IKON: [label, kelas FontAwesome] =====
$ikonList = [
    ['Dapur/Wajan', 'fa-kitchen-set'],
    ['Beras / Biji', 'fa-bowl-rice'],
    ['Keranjang', 'fa-basket-shopping'],
    ['Buah Segar', 'fa-apple-whole'],
    ['Camilan/Snack', 'fa-cookie-bite'],
    ['Botol Minuman', 'fa-bottle-water'],
    ['Sabun/Rumah', 'fa-pump-soap'],
    ['Sayuran Hijau', 'fa-leaf']
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Kategori - Grosir Bu Dewi</title>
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
            --border: #eee5dc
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
        select,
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
            width: 320px;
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

        /* ===== JUDUL HALAMAN ===== */
        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 24px
        }

        .page-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            margin-bottom: 8px;
            color: #2a1c63;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap
        }

        .slot-tag {
            font-family: 'DM Sans', sans-serif;
            font-size: 10px;
            font-weight: 800;
            background: #fbe9a6;
            color: #5e4700;
            padding: 5px 11px;
            border-radius: 20px;
            letter-spacing: .4px
        }

        .page-heading p {
            color: #6f6580;
            font-size: 12px;
            line-height: 1.7;
            max-width: 620px
        }

        .back-btn {
            background: #fff;
            border: 1px solid #e6dccf;
            padding: 11px 16px;
            color: var(--purple);
            border-radius: 10px;
            font-weight: 700;
            font-size: 11px;
            white-space: nowrap;
            display: inline-flex;
            gap: 8px;
            align-items: center
        }

        /* ===== GRID ===== */
        .form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 26px;
            align-items: start
        }

        .right-column {
            display: flex;
            flex-direction: column;
            gap: 26px
        }

        .card {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 16px;
            padding: 28px
        }

        .card-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 26px
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 13px
        }

        .card-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: var(--purple2);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 15px;
            flex-shrink: 0
        }

        .card-title h2 {
            font-size: 18px;
            color: var(--purple);
            font-weight: 700
        }

        .card-title p {
            font-size: 11px;
            color: #6f6580;
            margin-top: 3px
        }

        .step-tag {
            font-size: 10px;
            font-weight: 700;
            background: #f3ede6;
            color: #7a6a55;
            padding: 5px 11px;
            border-radius: 6px;
            white-space: nowrap
        }

        /* ===== FIELD ===== */
        .field {
            margin-bottom: 22px
        }

        .label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            gap: 8px
        }

        .label-row label {
            font-weight: 700;
            font-size: 13px;
            color: #1f1a33
        }

        .label-row label span.opt {
            font-weight: 400
        }

        .required-star {
            color: #d94d49
        }

        .meta {
            font-size: 10px;
            font-weight: 700;
            color: #6f6580;
            letter-spacing: .3px
        }

        .meta.lock {
            color: #7a5c00
        }

        .code-box {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f7efe6;
            border-radius: 10px;
            padding: 14px 16px;
            color: #9a8b7a
        }

        .code-box input {
            border: 0;
            background: transparent;
            outline: none;
            font-size: 15px;
            font-weight: 700;
            color: var(--purple);
            letter-spacing: 1px;
            width: 100%
        }

        .help {
            font-size: 11px;
            color: #4a4160;
            margin-top: 10px;
            line-height: 1.6;
            display: flex;
            gap: 7px;
            align-items: flex-start
        }

        .help i {
            margin-top: 2px;
            color: #7a5c00
        }

        .help.row {
            justify-content: space-between
        }

        .help .cnt {
            font-weight: 700;
            color: #6f6580;
            white-space: nowrap
        }

        .input-ico {
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid #ecdcc6;
            border-radius: 10px;
            padding: 0 16px;
            color: #6f6580;
            background: #fff
        }

        .input-ico:focus-within,
        textarea:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(52, 33, 111, .07)
        }

        .input-ico input {
            border: 0;
            outline: none;
            background: transparent;
            padding: 14px 0;
            width: 100%;
            font-size: 13px;
            color: var(--ink)
        }

        textarea {
            width: 100%;
            border: 1px solid #ecdcc6;
            border-radius: 10px;
            outline: none;
            padding: 14px 16px;
            font-size: 13px;
            color: var(--ink);
            resize: vertical;
            min-height: 112px;
            line-height: 1.7
        }

        input::placeholder,
        textarea::placeholder {
            color: #b5a99b
        }

        /* ===== TAB IKON ===== */
        .tabs {
            display: inline-flex;
            background: #f7efe6;
            padding: 4px;
            border-radius: 8px;
            gap: 2px;
            margin-bottom: 16px
        }

        .tabs button {
            border: 0;
            background: transparent;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #6f6580;
            cursor: pointer
        }

        .tabs button.on {
            background: #fff;
            color: var(--purple);
            box-shadow: 0 1px 3px rgba(0, 0, 0, .08)
        }

        .icon-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px
        }

        .icon-opt {
            position: relative;
            background: #f7efe6;
            border: 2px solid transparent;
            border-radius: 11px;
            padding: 16px 6px 12px;
            text-align: center;
            cursor: pointer;
            font-size: 10px;
            font-weight: 700;
            color: #2f2748;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            min-height: 72px
        }

        .icon-opt i {
            font-size: 20px;
            color: #7a5c00
        }

        .icon-opt input {
            display: none
        }

        .icon-opt .check {
            display: none;
            position: absolute;
            top: -7px;
            right: -7px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--purple);
            color: #fff;
            font-size: 9px;
            place-items: center;
            border: 2px solid #fff
        }

        .icon-opt.sel {
            border-color: var(--purple);
            background: #f3effa
        }

        .icon-opt.sel i {
            color: var(--purple)
        }

        .icon-opt.sel .check {
            display: grid
        }

        .upload-box {
            border: 2px dashed #ead9c9;
            border-radius: 12px;
            background: #fdf8f1;
            padding: 26px;
            text-align: center;
            cursor: pointer
        }

        .upload-box i {
            font-size: 24px;
            color: #6b5a4a;
            margin-bottom: 10px
        }

        .upload-box p {
            font-size: 11px;
            color: #6f6580;
            margin-top: 6px
        }

        .upload-box strong {
            color: var(--purple)
        }

        .upload-box img {
            max-width: 90px;
            max-height: 90px;
            border-radius: 10px;
            display: none;
            margin: 0 auto 10px;
            object-fit: cover
        }

        #gambar {
            display: none
        }

        .hidden {
            display: none !important
        }

        /* ===== STATUS ===== */
        .status-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px
        }

        .status-opt {
            border: 2px solid transparent;
            background: #f7efe6;
            border-radius: 12px;
            padding: 18px;
            cursor: pointer;
            display: flex;
            gap: 12px;
            align-items: flex-start
        }

        .status-opt input {
            accent-color: var(--purple);
            width: 15px;
            height: 15px;
            margin-top: 3px
        }

        .status-opt.sel {
            border-color: var(--purple);
            background: #fff
        }

        .status-opt b {
            font-size: 14px;
            color: var(--purple);
            display: inline-flex;
            gap: 8px;
            align-items: center
        }

        .status-opt p {
            font-size: 11px;
            color: #4a4160;
            line-height: 1.65;
            margin-top: 8px
        }

        .badge {
            font-size: 8px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 20px;
            letter-spacing: .5px
        }

        .badge.y {
            background: #fbe9a6;
            color: #5e4700
        }

        .badge.g {
            background: #e6dccf;
            color: #6f6580
        }

        .shield-note {
            background: #f7efe6;
            border-radius: 10px;
            padding: 14px 16px;
            margin-top: 16px;
            font-size: 11px;
            line-height: 1.7;
            color: #4a4160;
            display: flex;
            gap: 11px;
            align-items: flex-start
        }

        .shield-note i {
            margin-top: 2px;
            color: var(--purple)
        }

        /* ===== PREVIEW ===== */
        .preview-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px
        }

        .preview-top h3 {
            font-size: 15px;
            color: var(--purple);
            display: flex;
            gap: 10px;
            align-items: center
        }

        .rt {
            font-size: 9px;
            font-weight: 800;
            background: #fbe9a6;
            color: #5e4700;
            padding: 4px 10px;
            border-radius: 20px
        }

        .rt::before {
            content: "●";
            color: var(--green);
            margin-right: 5px
        }

        .preview-desc {
            font-size: 11px;
            line-height: 1.7;
            color: #4a4160;
            margin-bottom: 20px
        }

        .pv-card {
            background: #f7efe6;
            border-radius: 14px;
            padding: 20px
        }

        .pv-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px
        }

        .pv-ico {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: var(--purple2);
            color: var(--yellow);
            display: grid;
            place-items: center;
            font-size: 24px;
            overflow: hidden
        }

        .pv-ico img {
            width: 100%;
            height: 100%;
            object-fit: cover
        }

        .pv-status {
            font-size: 10px;
            font-weight: 800;
            background: #e1f6ec;
            color: #168e68;
            padding: 5px 11px;
            border-radius: 20px
        }

        .pv-status.off {
            background: #e6dccf;
            color: #6f6580
        }

        .pv-status::before {
            content: "●";
            margin-right: 6px
        }

        .pv-meta {
            display: flex;
            gap: 10px;
            align-items: center;
            font-size: 10px;
            font-weight: 700;
            color: #4a4160;
            margin-bottom: 8px
        }

        .pv-meta span.code {
            background: #efe2d2;
            color: var(--purple);
            padding: 3px 7px;
            border-radius: 5px
        }

        .pv-name {
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            color: var(--purple);
            margin-bottom: 8px
        }

        .pv-desc {
            font-size: 11px;
            line-height: 1.7;
            color: #4a4160;
            margin-bottom: 18px
        }

        .pv-foot {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            font-weight: 700;
            color: #4a4160
        }

        .pv-foot span:last-child {
            color: #7a5c00
        }

        .filter-label {
            font-size: 10px;
            font-weight: 800;
            color: #1f1a33;
            margin: 22px 0 12px;
            letter-spacing: .3px
        }

        .chips {
            display: flex;
            gap: 8px;
            overflow: hidden
        }

        .chip {
            background: #f7efe6;
            color: #4a4160;
            font-size: 10px;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 20px;
            white-space: nowrap
        }

        .chip.on {
            background: var(--purple);
            color: #fff
        }

        /* ===== ATURAN ===== */
        .rules h3 {
            font-size: 15px;
            color: var(--purple);
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 20px
        }

        .rule {
            background: #f7efe6;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            gap: 14px;
            margin-bottom: 12px;
            font-size: 11px;
            line-height: 1.65;
            color: #4a4160
        }

        .rule:last-child {
            margin-bottom: 0
        }

        .rule .no {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--purple);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 10px;
            font-weight: 800;
            flex-shrink: 0
        }

        .rule b {
            display: block;
            color: #1f1a33;
            font-size: 12px;
            margin-bottom: 2px
        }

        /* ===== FOOTER ===== */
        .form-footer {
            position: sticky;
            bottom: 16px;
            z-index: 8;
            margin-top: 40px;
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 16px;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            box-shadow: 0 6px 22px rgba(52, 33, 111, .07)
        }

        .footer-note {
            display: flex;
            gap: 14px;
            align-items: center
        }

        .footer-note .fi {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #fbe9a6;
            color: var(--purple);
            display: grid;
            place-items: center
        }

        .footer-note b {
            display: block;
            font-size: 13px;
            color: var(--purple)
        }

        .footer-note small {
            font-size: 11px;
            color: #6f6580
        }

        .footer-actions {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .btn {
            border: 0;
            border-radius: 10px;
            padding: 13px 20px;
            background: transparent;
            color: var(--purple);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            gap: 8px;
            align-items: center
        }

        .btn-reset {
            background: #f7efe6
        }

        .btn-submit {
            background: var(--purple);
            color: #fff;
            padding: 13px 22px
        }

        .btn-submit:hover {
            background: #4a3291
        }

        .btn-submit:disabled {
            opacity: .7;
            cursor: wait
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

            .status-grid {
                grid-template-columns: 1fr
            }

            .icon-grid {
                grid-template-columns: repeat(2, 1fr)
            }

            .form-footer {
                flex-direction: column;
                align-items: stretch
            }

            .footer-actions {
                justify-content: flex-end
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
                <b>Tambah Kategori</b>
            </div>
            <div class="topbar-right">
                <div class="search"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari barang, kategori, transaksi...</div>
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
                    <h1>Tambah Kategori Baru <span class="slot-tag">Slot: <?= esc($kodeKategori) ?></span></h1>
                    <p>Tambahkan kategori baru untuk mengelompokkan produk Grosir Bu Dewi secara rapi, memudahkan klasifikasi harga grosir bertingkat, dan mempercepat pencarian kasir.</p>
                </div>
                <a href="<?= site_url('pemilik/kategori') ?>" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Kembali ke Kategori</a>
            </div>

            <!-- ===== FORM ===== -->
            <form action="<?= site_url('pemilik/kategori/simpan') ?>" method="post" enctype="multipart/form-data" id="formKategori">
                <?= csrf_field() ?>

                <div class="form-grid">

                    <!-- ===== KOLOM KIRI ===== -->
                    <section class="card">
                        <div class="card-heading">
                            <div class="card-title">
                                <span class="card-icon"><i class="fa-solid fa-shapes"></i></span>
                                <div>
                                    <h2>Informasi Kategori</h2>
                                    <p>Data identitas klasifikasi komoditas grosir & ritel</p>
                                </div>
                            </div>
                            <span class="step-tag">Langkah 1 dari 1</span>
                        </div>

                        <!-- Kode -->
                        <div class="field">
                            <div class="label-row">
                                <label>Kode Kategori <span class="opt">(Sistem)</span></label>
                                <span class="meta lock"><i class="fa-solid fa-lock"></i> Terkunci Otomatis</span>
                            </div>
                            <div class="code-box">
                                <i class="fa-solid fa-hashtag"></i>
                                <input type="text" name="kode_kategori" value="<?= esc($kodeKategori) ?>" readonly>
                            </div>
                            <div class="help"><i class="fa-regular fa-circle-question"></i> Kode unik kategori di-generate otomatis berurutan oleh sistem (<?= esc($kodeKategori) ?>).</div>
                        </div>

                        <!-- Nama -->
                        <div class="field">
                            <div class="label-row">
                                <label>Nama Kategori <span class="required-star">*</span></label>
                                <span class="meta">Maksimal 60 karakter</span>
                            </div>
                            <div class="input-ico">
                                <i class="fa-solid fa-tag"></i>
                                <input type="text" name="nama_kategori" id="nama_kategori" maxlength="60" required
                                    placeholder="Contoh: Perlengkapan Dapur, Bumbu Masak Nusantara..." value="<?= esc($old['nama_kategori'] ?? '') ?>">
                            </div>
                            <div class="help row">
                                <span>Nama kategori wajib diisi dan tidak boleh duplikat dengan kategori aktif.</span>
                                <span class="cnt" id="cntNama">0/60</span>
                            </div>
                        </div>

                        <!-- Deskripsi -->
                        <div class="field">
                            <div class="label-row">
                                <label>Deskripsi Kategori <span class="opt">(Opsional)</span></label>
                                <span class="meta" id="cntDeskripsi">0 / 200 karakter</span>
                            </div>
                            <textarea name="deskripsi" id="deskripsi" maxlength="200"
                                placeholder="Contoh: Berbagai macam perlengkapan dan peralatan yang digunakan untuk kebutuhan dapur sehari-hari, warung makan, dan katering."><?= esc($old['deskripsi'] ?? '') ?></textarea>
                            <div class="help">Deskripsi akan membantu staf kasir memahami cakupan item serta tampil di katalog digital grosir.</div>
                        </div>

                        <!-- Ikon -->
                        <div class="field">
                            <div class="label-row">
                                <label>Ikon atau Gambar Kategori</label>
                                <span class="meta" style="color:#48358a">Visual Identitas</span>
                            </div>

                            <div class="tabs">
                                <button type="button" class="on" id="tabIkon">Pilih Ikon Cepat</button>
                                <button type="button" id="tabUpload">Upload Gambar Kustom</button>
                            </div>

                            <div id="panelIkon">
                                <div class="icon-grid">
                                    <?php foreach ($ikonList as $ik): ?>
                                        <label class="icon-opt <?= $ikonDipilih === $ik[1] ? 'sel' : '' ?>">
                                            <input type="radio" name="ikon" value="<?= $ik[1] ?>" <?= $ikonDipilih === $ik[1] ? 'checked' : '' ?>>
                                            <span class="check"><i class="fa-solid fa-check"></i></span>
                                            <i class="fa-solid <?= $ik[1] ?>"></i>
                                            <?= esc($ik[0]) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div id="panelUpload" class="hidden">
                                <label for="gambar" class="upload-box" style="display:block">
                                    <img src="" id="uploadPreview" alt="Preview">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <p><strong>Klik untuk pilih gambar</strong><br>JPG, PNG, WEBP (Maksimal 2 MB)</p>
                                </label>
                                <input type="file" name="gambar" id="gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            </div>
                        </div>

                        <!-- Status -->
                        <div class="field" style="margin-bottom:0">
                            <div class="label-row"><label>Status Kategori</label></div>
                            <div class="status-grid">
                                <label class="status-opt <?= $statusAktif === '1' ? 'sel' : '' ?>">
                                    <input type="radio" name="status_aktif" value="1" <?= $statusAktif === '1' ? 'checked' : '' ?>>
                                    <div>
                                        <b>Aktif <span class="badge y">REKOMENDASI</span></b>
                                        <p>Kategori langsung dapat dipilih saat penambahan produk baru, dan langsung muncul pada kasir & katalog online.</p>
                                    </div>
                                </label>
                                <label class="status-opt <?= $statusAktif === '0' ? 'sel' : '' ?>">
                                    <input type="radio" name="status_aktif" value="0" <?= $statusAktif === '0' ? 'checked' : '' ?>>
                                    <div>
                                        <b>Tidak Aktif <span class="badge g">Draf</span></b>
                                        <p>Disimpan sementara. Tidak dapat dipilih untuk produk baru dan disembunyikan dari katalog pelanggan.</p>
                                    </div>
                                </label>
                            </div>
                            <div class="shield-note"><i class="fa-solid fa-shield-halved"></i>
                                <span>Kategori tidak aktif tidak dapat dipilih saat menambah produk baru, namun <b>tidak akan menghapus atau mengubah</b> produk lama yang telah terafiliasi.</span>
                            </div>
                        </div>
                    </section>

                    <!-- ===== KOLOM KANAN ===== -->
                    <div class="right-column">

                        <!-- LIVE PREVIEW -->
                        <section class="card">
                            <div class="preview-top">
                                <h3><i class="fa-regular fa-eye"></i> Live Preview Kategori</h3>
                                <span class="rt">Real-time</span>
                            </div>
                            <p class="preview-desc">Simulasi representasi kartu kategori saat diakses di tablet kasir, web pelanggan, dan manajemen persediaan:</p>

                            <div class="pv-card">
                                <div class="pv-head">
                                    <div class="pv-ico" id="pvIco"><i class="fa-solid <?= esc($ikonDipilih) ?>" id="pvIcon"></i></div>
                                    <span class="pv-status" id="pvStatus">Aktif</span>
                                </div>
                                <div class="pv-meta"><span class="code"><?= esc($kodeKategori) ?></span> <span>Grosir & Eceran</span></div>
                                <div class="pv-name" id="pvNama">Perlengkapan Dapur</div>
                                <div class="pv-desc" id="pvDeskripsi">Belum ada deskripsi kategori. Tambahkan teks penjelasan di kolom kiri untuk melengkapi...</div>
                                <div class="pv-foot">
                                    <span><i class="fa-solid fa-boxes-stacked"></i> 0 Produk (Kategori Baru)</span>
                                    <span>Bu Dewi Catalog</span>
                                </div>
                            </div>

                            <div class="filter-label">TAMPILAN FILTER DI TAB KASIR:</div>
                            <div class="chips">
                                <span class="chip">Semua Produk</span>
                                <span class="chip">Sembako (84)</span>
                                <span class="chip on"><i class="fa-solid <?= esc($ikonDipilih) ?>" id="chipIcon"></i> <span id="chipNama">Perlengkapan Dapur</span></span>
                            </div>
                        </section>

                        <!-- ATURAN BISNIS -->
                        <section class="card rules">
                            <h3><i class="fa-solid fa-gavel"></i> Aturan Bisnis & Pengelompokan</h3>
                            <div class="rule">
                                <span class="no">1</span>
                                <div><b>1 Produk = 1 Kategori Utama:</b>Setiap SKU barang di Grosir Bu Dewi hanya boleh terhubung ke satu kategori untuk sinkronisasi laporan laba rugi.</div>
                            </div>
                            <div class="rule">
                                <span class="no">2</span>
                                <div><b>Nama Kategori Unik:</b>Sistem mencegah nama yang telah terdaftar agar staf gudang tidak keliru saat melakukan stok opname berkala.</div>
                            </div>
                            <div class="rule">
                                <span class="no">3</span>
                                <div><b>Integritas Riwayat Transaksi:</b>Kategori yang kelak memiliki produk aktif tidak dapat dihapus permanen, hanya dapat dinonaktifkan statusnya.</div>
                            </div>
                        </section>
                    </div>
                </div>

                <!-- ===== FOOTER ===== -->
                <div class="form-footer">
                    <div class="footer-note">
                        <span class="fi"><i class="fa-solid fa-arrow-up-from-bracket"></i></span>
                        <div>
                            <b>Siap Menyimpan Kategori?</b>
                            <small>Periksa kembali data nama dan ikon sebelum finalisasi data master.</small>
                        </div>
                    </div>
                    <div class="footer-actions">
                        <a href="<?= site_url('pemilik/kategori') ?>" class="btn">Batal</a>
                        <button type="reset" class="btn btn-reset">Reset Form</button>
                        <button type="submit" class="btn btn-submit" id="submitButton"><i class="fa-regular fa-floppy-disk"></i> Simpan Kategori</button>
                    </div>
                </div>

            </form>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const $ = (id) => document.getElementById(id);
            const form = $('formKategori');
            const nama = $('nama_kategori');
            const deskripsi = $('deskripsi');
            const DEF_NAMA = 'Perlengkapan Dapur';
            const DEF_DESK = 'Belum ada deskripsi kategori. Tambahkan teks penjelasan di kolom kiri untuk melengkapi...';
            let uploadUrl = null;

            function ikonTerpilih() {
                const r = document.querySelector('[name="ikon"]:checked');
                return r ? r.value : 'fa-kitchen-set';
            }

            function setIkon() {
                const cls = 'fa-solid ' + ikonTerpilih();
                $('pvIcon').className = cls;
                $('chipIcon').className = cls;
                document.querySelectorAll('.icon-opt').forEach(function(el) {
                    el.classList.toggle('sel', el.querySelector('input').checked);
                });
            }

            function updatePreview() {
                const n = nama.value.trim();
                const d = deskripsi.value.trim();
                $('pvNama').textContent = n || DEF_NAMA;
                $('chipNama').textContent = n || DEF_NAMA;
                $('pvDeskripsi').textContent = d || DEF_DESK;
                $('cntNama').textContent = nama.value.length + '/60';
                $('cntDeskripsi').textContent = deskripsi.value.length + ' / 200 karakter';
            }

            function updateStatus() {
                const aktif = document.querySelector('[name="status_aktif"]:checked').value === '1';
                const el = $('pvStatus');
                el.textContent = aktif ? 'Aktif' : 'Tidak Aktif';
                el.classList.toggle('off', !aktif);
                document.querySelectorAll('.status-opt').forEach(function(o) {
                    o.classList.toggle('sel', o.querySelector('input').checked);
                });
            }

            nama.addEventListener('input', updatePreview);
            deskripsi.addEventListener('input', updatePreview);
            document.querySelectorAll('[name="ikon"]').forEach(function(r) {
                r.addEventListener('change', setIkon);
            });
            document.querySelectorAll('[name="status_aktif"]').forEach(function(r) {
                r.addEventListener('change', updateStatus);
            });

            // TAB IKON / UPLOAD
            $('tabIkon').addEventListener('click', function() {
                this.classList.add('on');
                $('tabUpload').classList.remove('on');
                $('panelIkon').classList.remove('hidden');
                $('panelUpload').classList.add('hidden');
            });
            $('tabUpload').addEventListener('click', function() {
                this.classList.add('on');
                $('tabIkon').classList.remove('on');
                $('panelUpload').classList.remove('hidden');
                $('panelIkon').classList.add('hidden');
            });

            // UPLOAD GAMBAR KUSTOM
            $('gambar').addEventListener('change', function() {
                const file = this.files[0];
                if (!file) return;
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    alert('Format gambar harus JPG, PNG, atau WEBP.');
                    this.value = '';
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran gambar maksimal 2 MB.');
                    this.value = '';
                    return;
                }
                if (uploadUrl) URL.revokeObjectURL(uploadUrl);
                uploadUrl = URL.createObjectURL(file);
                $('uploadPreview').src = uploadUrl;
                $('uploadPreview').style.display = 'block';
                $('pvIco').innerHTML = '<img src="' + uploadUrl + '" alt="Ikon kategori">';
            });

            // RESET
            form.addEventListener('reset', function() {
                setTimeout(function() {
                    if (uploadUrl) {
                        URL.revokeObjectURL(uploadUrl);
                        uploadUrl = null;
                    }
                    $('uploadPreview').style.display = 'none';
                    $('pvIco').innerHTML = '<i class="fa-solid fa-kitchen-set" id="pvIcon"></i>';
                    setIkon();
                    updatePreview();
                    updateStatus();
                }, 0);
            });

            // VALIDASI SEBELUM SIMPAN
            form.addEventListener('submit', function(e) {
                if (!nama.value.trim()) {
                    e.preventDefault();
                    alert('Nama kategori wajib diisi.');
                    nama.focus();
                    return;
                }
                $('submitButton').disabled = true;
                $('submitButton').textContent = 'Menyimpan...';
            });

            setIkon();
            updatePreview();
            updateStatus();
        });
    </script>

</body>

</html>