<?php
$menuAktif = 'pemilik/produk';
// ===== DATA DARI CONTROLLER (tetap seperti kode asli) =====
$kategori = $kategori ?? [];
$satuan = $satuan ?? [];

$kodeBarang = old('kode_barang')
    ?: ('BR' . str_pad((string) (time() % 100000), 5, '0', STR_PAD_LEFT));

$punyaKedaluwarsa = old('punya_kedaluwarsa') ?? '1';
$statusAktif = old('status_aktif') ?? '1';

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Produk - Grosir Bu Dewi</title>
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

        /* ===== SIDEBAR (disalin dari dashboard) ===== */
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
            padding-bottom: 16px;
            border-bottom: 1px solid var(--line);
            margin-bottom: 24px
        }

        .page-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            margin-bottom: 6px;
            color: #2a1c63
        }

        .page-heading p {
            color: #6f6580;
            font-size: 12px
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

        /* ===== GRID FORM ===== */
        .form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
            gap: 26px;
            align-items: start
        }

        .left-column,
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 26px
        }

        .card {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 16px;
            padding: 24px
        }

        .card-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f3ede7;
            margin-bottom: 20px
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 16px;
            font-weight: 700;
            color: var(--purple)
        }

        .card-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: #f7eee5;
            color: #6b5a4a;
            display: grid;
            place-items: center;
            font-size: 14px
        }

        .tag {
            font-size: 10px;
            font-weight: 700;
            border-radius: 20px;
            padding: 5px 11px;
            background: #f3ede6;
            color: #8f7f6e;
            white-space: nowrap
        }

        .tag.required {
            color: #d03a35;
            background: #fff0ed
        }

        .tag.yellow {
            background: #fbe9a6;
            color: #5e4700
        }

        .tag.multi {
            background: #f4ecf9;
            color: var(--purple)
        }

        /* ===== FIELD ===== */
        .field {
            margin-bottom: 18px
        }

        .field:last-child {
            margin-bottom: 0
        }

        .label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 9px;
            gap: 8px
        }

        .field label.lbl,
        .label-row label {
            display: block;
            font-weight: 600;
            font-size: 15px;
            color: var(--purple);
            margin-bottom: 9px
        }

        .label-row label {
            margin-bottom: 0
        }

        .required-star {
            color: #d94d49
        }

        .mini-tag {
            font-size: 9px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            background: #fbe9a6;
            color: #5e4700
        }

        .mini-txt {
            font-size: 9px;
            color: var(--muted)
        }

        .field input[type=text],
        .field input[type=number],
        .field input[type=date],
        .field select,
        .field textarea {
            width: 100%;
            border: 1px solid #ecdcc6;
            background: #fcf5ea;
            border-radius: 11px;
            outline: none;
            padding: 12px 15px;
            color: var(--ink);
            font-size: 13px;
            transition: .2s
        }

        .field select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%23999' fill='none' stroke-width='1.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            padding-right: 36px
        }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(52, 33, 111, .07)
        }

        .field textarea {
            resize: vertical;
            min-height: 86px;
            line-height: 1.6
        }

        .field input::placeholder,
        .field textarea::placeholder {
            color: #b5a28e
        }

        .field-help {
            color: #a68a6d;
            font-size: 10px;
            margin-top: 7px;
            line-height: 1.5
        }

        .two-fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px
        }

        .input-code {
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #ecdcc6;
            background: #fcf5ea;
            border-radius: 11px;
            padding: 0 8px 0 15px;
            color: #b59b7b
        }

        .input-code input {
            border: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            padding: 12px 6px !important;
            font-weight: 500;
            color: var(--ink) !important
        }

        .input-code button {
            border: none;
            border-radius: 8px;
            background: var(--yellow);
            color: var(--purple);
            padding: 8px 13px;
            cursor: pointer;
            font-weight: 700;
            font-size: 11px;
            white-space: nowrap
        }

        .info-note {
            background: #fbf1e5;
            border-radius: 9px;
            color: #8f7556;
            padding: 11px 14px;
            font-size: 10px;
            line-height: 1.6;
            margin-top: 14px;
            display: flex;
            gap: 9px;
            align-items: flex-start
        }

        .info-note i {
            margin-top: 2px
        }

        .info-note.warn i {
            color: #d03a35
        }

        /* ===== PREFIX Rp ===== */
        .rp {
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #ecdcc6;
            background: #fcf5ea;
            border-radius: 11px;
            padding: 0 15px;
            color: var(--muted);
            font-size: 12px
        }

        .rp:focus-within {
            border-color: var(--purple)
        }

        .rp input {
            border: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            padding: 12px 0 !important;
            font-weight: 600;
            color: var(--ink) !important
        }

        /* ===== UPLOAD GAMBAR ===== */
        .upload-area {
            border: 2px dashed #ead9c9;
            border-radius: 13px;
            background: #fdf8f1;
            padding: 22px;
            text-align: center;
            cursor: pointer;
            transition: .2s
        }

        .upload-area.dragover {
            border-color: var(--purple);
            background: #f3effa
        }

        .upload-icon {
            width: 48px;
            height: 48px;
            margin: 4px auto 14px;
            border-radius: 50%;
            background: #f1e6da;
            display: grid;
            place-items: center;
            font-size: 19px;
            color: #6b5a4a
        }

        .upload-area strong {
            color: var(--purple);
            font-size: 13px;
            font-weight: 500
        }

        .upload-area strong span {
            color: #7a5c00;
            font-weight: 700
        }

        .upload-area p {
            color: #a88d70;
            font-size: 10px;
            margin: 9px 0 12px
        }

        .upload-button {
            display: inline-flex;
            gap: 7px;
            align-items: center;
            padding: 8px 14px;
            border: 1px solid #eaded1;
            background: #fff;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            color: var(--purple)
        }

        #gambar {
            display: none
        }

        .preview-box {
            display: none;
            align-items: center;
            gap: 14px;
            margin-top: 18px;
            background: #fff;
            border: 1px solid var(--border);
            padding: 12px 16px;
            border-radius: 11px;
            text-align: left;
            cursor: default
        }

        .preview-box img {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 8px;
            background: #f8f4ee
        }

        .preview-info {
            flex: 1;
            min-width: 0
        }

        .preview-info strong {
            display: block;
            font-size: 12px;
            color: var(--purple);
            font-weight: 700;
            overflow-wrap: anywhere
        }

        .preview-info small {
            display: block;
            color: var(--green);
            font-size: 10px;
            margin-top: 5px;
            font-weight: 600
        }

        .remove-image {
            border: none;
            background: transparent;
            color: #d33d38;
            font-size: 15px;
            cursor: pointer
        }

        .upload-note {
            margin-top: 12px
        }

        /* ===== HASIL HARGA ===== */
        .price-result {
            background: linear-gradient(100deg, #fdecaa, #fff8e3 70%);
            border: 1px solid #f1d25a;
            border-radius: 13px;
            padding: 18px 20px;
            margin-top: 20px
        }

        .price-result-top {
            display: flex;
            align-items: center;
            gap: 14px
        }

        .price-ico {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--yellow);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 16px;
            flex-shrink: 0
        }

        .price-main {
            flex: 1
        }

        .price-label {
            font-size: 10px;
            color: #5e4700;
            font-weight: 700;
            letter-spacing: .6px
        }

        .price-profit {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: var(--purple);
            font-weight: 700;
            margin-top: 4px
        }

        .margin-box {
            text-align: right
        }

        .margin-value {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 700;
            color: #7a5c00;
            margin-top: 4px
        }

        .price-foot {
            border-top: 1px solid #f0dda1;
            padding-top: 12px;
            margin-top: 14px;
            font-size: 10px;
            color: #8f7556;
            display: flex;
            gap: 8px;
            align-items: center
        }

        .price-foot i {
            color: #d7a417
        }

        /* ===== STOK ===== */
        .stock-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        .stock-card {
            background: #fcf8f3;
            border: 1px solid #eee3d8;
            border-radius: 13px;
            padding: 16px
        }

        .stock-card label {
            font-size: 12px;
            font-weight: 700;
            display: block;
            margin-bottom: 10px;
            color: var(--purple);
            min-height: 32px
        }

        .stock-input {
            position: relative
        }

        .stock-input input {
            width: 100%;
            padding: 12px 54px 12px 12px;
            border: 1px solid #eaded1;
            border-radius: 10px;
            background: #fff;
            font-size: 14px;
            color: var(--purple);
            font-weight: 700;
            outline: none;
            text-align: center
        }

        .stock-input.left input {
            text-align: left;
            background: #fcf5ea;
            padding: 14px 60px 14px 16px;
            font-size: 13px;
            font-weight: 500;
            color: var(--ink)
        }

        .stock-input span {
            position: absolute;
            right: 11px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 10px;
            color: #a68a6d
        }

        .stock-help {
            font-size: 9px;
            color: #a68a6d;
            margin-top: 10px;
            text-align: center
        }

        .stock-total {
            margin-top: 16px;
            background: var(--purple);
            border-radius: 13px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #fff;
            gap: 12px
        }

        .stock-total .st-l {
            display: flex;
            gap: 12px;
            align-items: center
        }

        .stock-total .st-ico {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #4a3b8f;
            color: var(--yellow);
            display: grid;
            place-items: center
        }

        .stock-total .st-t {
            font-size: 10px;
            letter-spacing: 1px;
            font-weight: 700;
            color: #d5c9f0
        }

        .stock-total small {
            color: #fff;
            font-size: 10px;
            display: block;
            margin-top: 3px
        }

        .stock-total strong {
            font-family: 'Playfair Display', serif;
            color: var(--yellow);
            font-size: 26px
        }

        .stock-total .unit {
            font-size: 11px;
            color: #fff
        }

        .warning-note {
            background: #fbf1e5;
            color: #8f7556;
            padding: 12px 14px;
            border-radius: 9px;
            font-size: 10px;
            line-height: 1.6;
            margin-top: 12px;
            display: flex;
            gap: 9px
        }

        .warning-note i {
            color: #d03a35;
            margin-top: 2px
        }

        /* ===== RADIO ===== */
        .choice-grid,
        .status-choice {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        .choice {
            position: relative;
            border: 1px solid #eee3d8;
            border-radius: 12px;
            padding: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 52px;
            font-size: 13px;
            color: #8f7f6e;
            line-height: 1.4;
            background: #fff
        }

        .choice input {
            accent-color: var(--purple);
            margin: 0;
            width: 15px;
            height: 15px
        }

        .choice:has(input:checked) {
            border: 2px solid var(--purple);
            background: #fffbea;
            color: var(--purple);
            font-weight: 700
        }

        .status-choice .choice {
            min-height: 48px
        }

        .expired-fields {
            margin-top: 20px
        }

        .hidden {
            display: none !important
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            background: #27b47b
        }

        .status-dot.inactive {
            background: #aaa
        }

        /* ===== FOOTER FORM ===== */
        .form-footer {
            position: sticky;
            bottom: 16px;
            z-index: 8;
            margin-top: 26px;
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 16px;
            padding: 14px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            box-shadow: 0 6px 22px rgba(52, 33, 111, .07)
        }

        .footer-note {
            color: #7a6f86;
            font-size: 11px;
            display: flex;
            gap: 10px;
            align-items: center
        }

        .footer-note i {
            color: #b8a98d
        }

        .footer-actions {
            display: flex;
            align-items: center;
            gap: 10px
        }

        .btn {
            border: 1px solid #e6dccf;
            border-radius: 10px;
            padding: 11px 18px;
            background: #fff;
            color: var(--purple);
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            gap: 8px;
            align-items: center
        }

        .btn-reset {
            background: #f8eee4;
            border-color: #f8eee4
        }

        .btn-submit {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
            padding: 12px 22px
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

            .two-fields,
            .stock-grid,
            .choice-grid,
            .status-choice {
                grid-template-columns: 1fr
            }

            .form-footer {
                flex-direction: column;
                align-items: stretch
            }

            .footer-note {
                display: none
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
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-regular fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="<?= site_url('pemilik/produk') ?>">Data Produk</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Tambah Produk</b>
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
                    <h1>Tambah Produk</h1>
                    <p>Masukkan informasi produk baru ke dalam sistem Grosir Bu Dewi secara lengkap dan akurat.</p>
                </div>
                <a href="<?= site_url('pemilik/produk') ?>" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Kembali ke Data Produk</a>
            </div>

            <!-- ===== FORM ===== -->
            <form action="<?= site_url('pemilik/produk/simpan') ?>" method="post" enctype="multipart/form-data" id="formProduk">
                <?= csrf_field() ?>

                <div class="form-grid">

                    <!-- ===== KOLOM KIRI ===== -->
                    <div class="left-column">

                        <!-- A. INFORMASI PRODUK -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><span class="card-icon"><i class="fa-regular fa-box-archive"></i></span> A. Informasi Produk</div>
                                <span class="tag required">* Wajib Diisi</span>
                            </div>

                            <div class="field">
                                <div class="label-row">
                                    <label>Kode Produk / SKU <span class="required-star">*</span></label>
                                    <span class="mini-tag">Otomatis Sistem (Bisa Diedit)</span>
                                </div>
                                <div class="input-code">
                                    <i class="fa-solid fa-barcode"></i>
                                    <input type="text" name="kode_barang" id="kode_barang" value="<?= esc($kodeBarang) ?>" maxlength="50" required>
                                    <button type="button" id="generateCode"><i class="fa-solid fa-rotate"></i> Acak</button>
                                </div>
                                <div class="field-help">Kode produk harus unik dan tidak boleh sama dengan produk lain.</div>
                            </div>

                            <div class="field">
                                <label class="lbl">Nama Produk Lengkap <span class="required-star">*</span></label>
                                <input type="text" name="nama_barang" placeholder="Contoh: Beras Rojo Lele 5kg" value="<?= esc($old['nama_barang'] ?? '') ?>" maxlength="150" required>
                            </div>

                            <div class="two-fields">
                                <div class="field">
                                    <label class="lbl">Kategori <span class="required-star">*</span></label>
                                    <select name="id_kategori" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($kategori as $k): ?>
                                            <option value="<?= esc($k['id_kategori']) ?>" <?= (string)($old['id_kategori'] ?? '') === (string)$k['id_kategori'] ? 'selected' : '' ?>>
                                                <?= esc($k['nama_kategori']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field">
                                    <div class="label-row">
                                        <label>Satuan Dasar <span class="required-star">*</span></label>
                                        <span class="mini-txt">Dukung Timbangan</span>
                                    </div>
                                    <select name="id_satuan" required>
                                        <option value="">Pilih Satuan</option>
                                        <?php foreach ($satuan as $s): ?>
                                            <option value="<?= esc($s['id_satuan']) ?>" <?= (string)($old['id_satuan'] ?? '') === (string)$s['id_satuan'] ? 'selected' : '' ?>>
                                                <?= esc($s['nama_satuan']) ?>
                                                <?= !empty($s['singkatan']) ? ' (' . esc($s['singkatan']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="info-note"><i class="fa-regular fa-circle-question"></i> Satuan <b>Ons</b> dan <b>Kg</b> telah terintegrasi dengan modul timbangan kasir cepat.</div>

                            <div class="field" style="margin-top:20px">
                                <label class="lbl">Deskripsi & Catatan Kualitas</label>
                                <textarea name="deskripsi" placeholder="Masukkan deskripsi produk, kualitas, ukuran, atau informasi lainnya..."><?= esc($old['deskripsi'] ?? '') ?></textarea>
                            </div>
                        </section>

                        <!-- B. FOTO PRODUK -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><span class="card-icon"><i class="fa-regular fa-image"></i></span> B. Foto Produk</div>
                                <span class="tag">Opsional</span>
                            </div>

                            <div class="upload-area" id="uploadArea">
                                <div class="upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                                <strong>Tarik & lepas foto produk di sini atau <span>Klik untuk Pilih Gambar</span></strong>
                                <p>Format: JPG, JPEG, PNG, WEBP (Maksimal 5 MB)</p>

                                <label for="gambar" class="upload-button"><i class="fa-regular fa-image"></i> Pilih Gambar</label>
                                <input type="file" name="gambar" id="gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                                <div class="preview-box" id="previewBox">
                                    <img src="" id="previewImage" alt="Preview produk">
                                    <div class="preview-info">
                                        <strong id="previewName">Nama gambar</strong>
                                        <small>● Gambar Terunggah</small>
                                    </div>
                                    <button type="button" class="remove-image" id="removeImage" title="Hapus gambar"><i class="fa-regular fa-trash-can"></i></button>
                                </div>
                            </div>

                            <div class="field-help upload-note">Gunakan foto produk yang jelas agar mudah dikenali oleh kasir dan pelanggan.</div>
                        </section>

                        <!-- C. HARGA & MARGIN -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><span class="card-icon"><i class="fa-solid fa-money-bill-wave"></i></span> C. Informasi Harga & Margin</div>
                                <span class="tag yellow">Kalkulasi Otomatis</span>
                            </div>

                            <div class="two-fields">
                                <div class="field">
                                    <label class="lbl">Harga Beli (Modal Kulakan) <span class="required-star">*</span></label>
                                    <div class="rp">Rp <input type="number" name="harga_beli" id="harga_beli" min="0" step="0.01" placeholder="Contoh: 64000" value="<?= esc($old['harga_beli'] ?? '') ?>" required></div>
                                    <div class="field-help">Harga modal dari distributor/petani.</div>
                                </div>
                                <div class="field">
                                    <label class="lbl">Harga Jual ke Pelanggan <span class="required-star">*</span></label>
                                    <div class="rp">Rp <input type="number" name="harga_jual" id="harga_jual" min="0" step="0.01" placeholder="Contoh: 75000" value="<?= esc($old['harga_jual'] ?? '') ?>" required></div>
                                    <div class="field-help">Harga banderol saat transaksi kasir.</div>
                                </div>
                            </div>

                            <div class="price-result">
                                <div class="price-result-top">
                                    <div class="price-ico"><i class="fa-solid fa-arrow-trend-up"></i></div>
                                    <div class="price-main">
                                        <div class="price-label">ESTIMASI KEUNTUNGAN KOTOR</div>
                                        <div class="price-profit" id="profit">Rp 0</div>
                                    </div>
                                    <div class="margin-box">
                                        <div class="price-label" style="font-weight:500">Persentase Margin</div>
                                        <div class="margin-value" id="margin">0%</div>
                                    </div>
                                </div>
                                <div class="price-foot"><i class="fa-regular fa-lightbulb"></i> Estimasi Keuntungan Kotor per Unit (Bukan Laba Bersih Operasional Toko).</div>
                            </div>
                        </section>

                    </div>

                    <!-- ===== KOLOM KANAN ===== -->
                    <div class="right-column">

                        <!-- D. PERSEDIAAN -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><span class="card-icon"><i class="fa-regular fa-building"></i></span> D. Informasi Persediaan</div>
                                <span class="tag multi">Multi-Lokasi</span>
                            </div>

                            <div class="stock-grid">
                                <div class="stock-card">
                                    <label>Stok Toko (Rak Kasir)</label>
                                    <div class="stock-input">
                                        <input type="number" name="stok_toko" id="stok_toko" min="0" step="0.01" value="<?= esc($old['stok_toko'] ?? '0') ?>" required>
                                        <span id="unitToko">Unit</span>
                                    </div>
                                    <div class="stock-help">Display kasir depan</div>
                                </div>

                                <div class="stock-card">
                                    <label>Stok Gudang (Cadangan)</label>
                                    <div class="stock-input">
                                        <input type="number" name="stok_gudang" id="stok_gudang" min="0" step="0.01" value="<?= esc($old['stok_gudang'] ?? '0') ?>" required>
                                        <span id="unitGudang">Unit</span>
                                    </div>
                                    <div class="stock-help">Cadangan palet belakang</div>
                                </div>
                            </div>

                            <div class="stock-total">
                                <div class="st-l">
                                    <div class="st-ico"><i class="fa-solid fa-layer-group"></i></div>
                                    <div>
                                        <div class="st-t">TOTAL STOK TOKO</div>
                                        <small>Jumlah barang yang tersedia di toko</small>
                                    </div>
                                </div>
                                <div style="text-align:right">
                                    <strong id="totalStok">0</strong><span class="unit" id="unitTotal"> Unit</span>
                                </div>
                            </div>

                            <div class="field" style="margin-top:20px">
                                <label class="lbl">Batas Stok Minimum (Peringatan Otomatis)</label>
                                <div class="stock-input left">
                                    <input type="number" name="stok_minimum" id="stok_minimum" min="0" step="0.01" value="<?= esc($old['stok_minimum'] ?? '0') ?>" required>
                                    <span id="unitMinimum">Unit</span>
                                </div>
                            </div>

                            <div class="warning-note"><i class="fa-solid fa-triangle-exclamation"></i> Stok toko dan gudang dicatat di dua lokasi fisik terpisah untuk ketertiban mutasi barang. Notifikasi kulakan muncul saat total stok ≤ angka batas ini.</div>
                        </section>

                        <!-- E. KEDALUWARSA -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><span class="card-icon"><i class="fa-regular fa-calendar-check"></i></span> E. Informasi Kedaluwarsa</div>
                                <span class="tag">Opsional</span>
                            </div>

                            <div class="field">
                                <label style="display:block;font-weight:700;font-size:12px;color:var(--purple);margin-bottom:12px">Produk memiliki tanggal kedaluwarsa?</label>
                                <div class="choice-grid">
                                    <label class="choice">
                                        <input type="radio" name="punya_kedaluwarsa" value="1" <?= $punyaKedaluwarsa === '1' ? 'checked' : '' ?>>
                                        Ya, Ada Expired
                                    </label>
                                    <label class="choice">
                                        <input type="radio" name="punya_kedaluwarsa" value="0" <?= $punyaKedaluwarsa === '0' ? 'checked' : '' ?>>
                                        Tidak / Barang Kering
                                    </label>
                                </div>
                            </div>

                            <div class="expired-fields <?= $punyaKedaluwarsa === '0' ? 'hidden' : '' ?>" id="expiredFields">
                                <div class="field">
                                    <label class="lbl">Tanggal Kedaluwarsa Batch Pertama</label>
                                    <input type="date" name="tanggal_kedaluwarsa" id="tanggal_kedaluwarsa" value="<?= esc($old['tanggal_kedaluwarsa'] ?? '') ?>">
                                </div>
                                <div class="field">
                                    <label class="lbl">Nomor / Catatan Batch Pabrik (Opsional)</label>
                                    <input type="text" name="nomor_batch" id="nomor_batch" maxlength="100" placeholder="Contoh: BATCH-2025-02A" value="<?= esc($old['nomor_batch'] ?? '') ?>">
                                </div>
                                <div class="field-help">Tidak semua komoditas sembako (seperti garam batu atau gula kemasan tertentu) wajib memiliki expired ketat.</div>
                            </div>
                        </section>

                        <!-- F. STATUS -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><span class="card-icon"><i class="fa-solid fa-toggle-on"></i></span> F. Status Produk</div>
                            </div>

                            <div class="status-choice">
                                <label class="choice">
                                    <input type="radio" name="status_aktif" value="1" <?= $statusAktif === '1' ? 'checked' : '' ?>>
                                    <span class="status-dot"></span> Aktif
                                </label>
                                <label class="choice">
                                    <input type="radio" name="status_aktif" value="0" <?= $statusAktif === '0' ? 'checked' : '' ?>>
                                    <span class="status-dot inactive"></span> Tidak Aktif
                                </label>
                            </div>

                            <div class="info-note"><i class="fa-regular fa-circle-question"></i> Produk aktif akan langsung tampil di katalog kasir dan etalase toko.</div>

                            <input type="hidden" name="tampil_di_katalog" id="tampil_di_katalog" value="<?= esc($old['tampil_di_katalog'] ?? '1') ?>">
                        </section>

                    </div>
                </div>

                <!-- ===== FOOTER ===== -->
                <div class="form-footer">
                    <div class="footer-note"><i class="fa-regular fa-circle-check"></i> Pastikan seluruh data harga dan satuan telah sesuai sebelum disimpan ke sistem.</div>
                    <div class="footer-actions">
                        <a href="<?= site_url('pemilik/produk') ?>" class="btn">Batal</a>
                        <button type="reset" class="btn btn-reset">Reset Form</button>
                        <button type="submit" class="btn btn-submit" id="submitButton"><i class="fa-regular fa-circle-check"></i> Simpan Produk</button>
                    </div>
                </div>

            </form>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tampilkan pesan dari controller, termasuk jika kode produk sudah digunakan.
            <?php if ($pesanError = session()->getFlashdata('error')): ?>
                alert(<?= json_encode($pesanError, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>);
            <?php endif; ?>

            // FORMAT RUPIAH
            function rupiah(angka) {
                return 'Rp ' + Number(angka || 0).toLocaleString('id-ID', {
                    maximumFractionDigits: 2
                });
            }

            // KALKULASI HARGA DAN MARGIN (rumus tidak diubah)
            const hargaBeli = document.getElementById('harga_beli');
            const hargaJual = document.getElementById('harga_jual');
            const profit = document.getElementById('profit');
            const margin = document.getElementById('margin');

            function hitungHarga() {
                const beli = parseFloat(hargaBeli.value) || 0;
                const jual = parseFloat(hargaJual.value) || 0;
                const keuntungan = jual - beli;
                const persentase = jual > 0 ? (keuntungan / jual) * 100 : 0;

                profit.textContent = rupiah(keuntungan);
                margin.textContent = (persentase > 0 ? '+' : '') + persentase.toFixed(1) + '%';
                profit.style.color = keuntungan < 0 ? '#dc5149' : '#30216f';
            }
            hargaBeli.addEventListener('input', hitungHarga);
            hargaJual.addEventListener('input', hitungHarga);
            hitungHarga();

            // TOTAL STOK
            const stokToko = document.getElementById('stok_toko');
            const totalStok = document.getElementById('totalStok');

            // Total yang ditampilkan hanya mengikuti stok di toko.
            // Stok gudang tetap dicatat terpisah.
            function hitungStok() {
                const toko = parseFloat(stokToko.value) || 0;
                totalStok.textContent = toko.toLocaleString('id-ID', {
                    maximumFractionDigits: 2
                });
            }
            stokToko.addEventListener('input', hitungStok);
            hitungStok();

            // GENERATE KODE BARANG
            document.getElementById('generateCode').addEventListener('click', function() {
                const angka = Math.floor(10000 + Math.random() * 90000);
                document.getElementById('kode_barang').value = 'BR' + angka;
            });

            // PILIH SATUAN UNTUK LABEL STOK
            const satuanSelect = document.querySelector('[name="id_satuan"]');
            satuanSelect.addEventListener('change', function() {
                const text = this.options[this.selectedIndex].text.trim();
                const satuan = text.includes('(') ? text.split('(').pop().replace(')', '').trim() : text;
                document.getElementById('unitToko').textContent = satuan || 'Unit';
                document.getElementById('unitGudang').textContent = satuan || 'Unit';
                document.getElementById('unitMinimum').textContent = satuan || 'Unit';
                document.getElementById('unitTotal').textContent = ' ' + (satuan || 'Unit');
            });

            // KEDALUWARSA
            const expiredRadios = document.querySelectorAll('[name="punya_kedaluwarsa"]');
            const expiredFields = document.getElementById('expiredFields');
            const tanggalExpired = document.getElementById('tanggal_kedaluwarsa');

            function aturExpired() {
                const selected = document.querySelector('[name="punya_kedaluwarsa"]:checked');
                const aktif = selected && selected.value === '1';
                expiredFields.classList.toggle('hidden', !aktif);
                tanggalExpired.required = !!aktif;
                if (!aktif) {
                    tanggalExpired.value = '';
                    document.getElementById('nomor_batch').value = '';
                }
            }
            expiredRadios.forEach(function(radio) {
                radio.addEventListener('change', aturExpired);
            });
            aturExpired();

            // STATUS PRODUK
            document.querySelectorAll('[name="status_aktif"]').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    document.getElementById('tampil_di_katalog').value = this.value === '1' ? '1' : '0';
                });
            });

            // UPLOAD GAMBAR
            const gambarInput = document.getElementById('gambar');
            const uploadArea = document.getElementById('uploadArea');
            const previewBox = document.getElementById('previewBox');
            const previewImage = document.getElementById('previewImage');
            const previewName = document.getElementById('previewName');
            const removeImage = document.getElementById('removeImage');
            let imageUrl = null;

            function tampilkanGambar(file) {
                if (!file) return;
                const tipe = ['image/jpeg', 'image/png', 'image/webp'];
                if (!tipe.includes(file.type)) {
                    alert('Format gambar harus JPG, PNG, atau WEBP.');
                    gambarInput.value = '';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    alert('Ukuran gambar maksimal 5 MB.');
                    gambarInput.value = '';
                    return;
                }
                if (imageUrl) URL.revokeObjectURL(imageUrl);
                imageUrl = URL.createObjectURL(file);
                previewImage.src = imageUrl;
                previewName.textContent = file.name;
                previewBox.style.display = 'flex';
            }

            gambarInput.addEventListener('change', function() {
                tampilkanGambar(this.files[0]);
            });

            // Klik area unggah membuka pemilih file (kecuali klik pada tombol/label/preview)
            uploadArea.addEventListener('click', function(e) {
                if (e.target.closest('label, .preview-box')) return;
                gambarInput.click();
            });

            uploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                uploadArea.classList.add('dragover');
            });
            uploadArea.addEventListener('dragleave', function() {
                uploadArea.classList.remove('dragover');
            });
            uploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    gambarInput.files = files;
                    tampilkanGambar(files[0]);
                }
            });

            removeImage.addEventListener('click', function() {
                gambarInput.value = '';
                if (imageUrl) {
                    URL.revokeObjectURL(imageUrl);
                    imageUrl = null;
                }
                previewImage.src = '';
                previewBox.style.display = 'none';
            });

            // RESET FORM
            document.getElementById('formProduk').addEventListener('reset', function() {
                setTimeout(function() {
                    gambarInput.value = '';
                    if (imageUrl) {
                        URL.revokeObjectURL(imageUrl);
                        imageUrl = null;
                    }
                    previewImage.src = '';
                    previewBox.style.display = 'none';
                    aturExpired();
                    hitungHarga();
                    hitungStok();
                    document.getElementById('unitToko').textContent = 'Unit';
                    document.getElementById('unitGudang').textContent = 'Unit';
                    document.getElementById('unitMinimum').textContent = 'Unit';
                    document.getElementById('unitTotal').textContent = ' Unit';
                }, 0);
            });

            // VALIDASI SEBELUM SIMPAN
            document.getElementById('formProduk').addEventListener('submit', function(e) {
                const beli = parseFloat(hargaBeli.value) || 0;
                const jual = parseFloat(hargaJual.value) || 0;

                if (jual < beli) {
                    const lanjut = confirm('Harga jual lebih rendah daripada harga beli. Apakah kamu yakin ingin melanjutkan?');
                    if (!lanjut) {
                        e.preventDefault();
                        return;
                    }
                }

                const kode = document.getElementById('kode_barang').value.trim();
                if (!kode) {
                    e.preventDefault();
                    alert('Kode produk wajib diisi.');
                    return;
                }

                document.getElementById('submitButton').disabled = true;
                document.getElementById('submitButton').textContent = 'Menyimpan...';
            });

        });
    </script>

</body>

</html>