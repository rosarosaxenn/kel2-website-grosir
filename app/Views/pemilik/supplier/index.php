<?php
// ===== HELPER =====
if (!function_exists('rupiahSupplier')) {
    function rupiahSupplier($angka)
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

// Status aktif aman untuk boolean / 't' / 'f' (PostgreSQL) / 1 / 0
if (!function_exists('supplierAktif')) {
    function supplierAktif($v): bool
    {
        return in_array($v, [true, 1, '1', 't', 'true', 'yes'], true);
    }
}

// Nomor lokal 08xx -> 628xx agar link wa.me valid
if (!function_exists('supplierWa')) {
    function supplierWa($telp): string
    {
        $n = preg_replace('/\D+/', '', (string) $telp);
        if ($n === '') return '';
        if (strpos($n, '0') === 0) $n = '62' . substr($n, 1);
        return 'https://wa.me/' . $n;
    }
}

// Inisial avatar: lewati awalan badan usaha (PT/CV/UD)
if (!function_exists('supplierInisial')) {
    function supplierInisial($nama): string
    {
        $kata = preg_split('/\s+/', trim((string) $nama));
        $kata = array_values(array_filter($kata, fn($k) => !in_array(strtoupper($k), ['PT', 'PT.', 'CV', 'CV.', 'UD', 'UD.'], true)));
        if (empty($kata)) $kata = preg_split('/\s+/', trim((string) $nama));
        $ini = mb_substr($kata[0] ?? '', 0, 1);
        if (isset($kata[1])) $ini .= mb_substr($kata[1], 0, 1);
        return mb_strtoupper($ini ?: '?');
    }
}

$success  = session()->getFlashdata('success');
$error    = session()->getFlashdata('error');
$terpilih = $supplierTerpilih ?? null;
$riwayat  = $riwayat ?? [];

$persenAktif = $totalSupplier > 0 ? round(($supplierAktif / $totalSupplier) * 100, 1) : 0;

// ===== MENU SIDEBAR (sama dengan dashboard) =====
// Format: [label, ikon, url, badge teks, kelas badge]
$menu = [
    ['Dashboard', 'fa-table-cells-large', 'pemilik/dashboard', '', ''],
    ['Data Produk', 'fa-box', 'pemilik/produk', '', ''],
    ['Kategori Barang', 'fa-tags', 'pemilik/kategori', '', ''],
    ['Persediaan', 'fa-warehouse', 'pemilik/persediaan', '12 Menipis', 'b-red'],
    ['Pembelian', 'fa-cart-shopping', 'pemilik/pembelian', '', ''],
    ['Penjualan', 'fa-receipt', 'pemilik/penjualan', '', ''],
    ['Data Pelanggan', 'fa-users', 'pemilik/pelanggan', '', ''],
    ['Data Supplier', 'fa-truck', 'pemilik/supplier', '', ''],
    ['Utang Pelanggan', 'fa-file-invoice-dollar', 'pemilik/utang-pelanggan', '', ''],
    ['Pesanan Online', 'fa-bag-shopping', 'pemilik/pesanan-online', '5 Baru', 'b-red'],
    ['Pesanan WhatsApp', 'fa-comment-dots', 'pemilik/pesanan-whatsapp', '8 Chat', 'b-teal'],
    ['Barang Rusak & Kadaluwarsa', 'fa-triangle-exclamation', 'pemilik/barang-rusak', '', ''],
    ['Retur Barang', 'fa-rotate-left', 'pemilik/retur', '', ''],
    ['Stok Opname', 'fa-clipboard-check', 'pemilik/stok-opname', '', ''],
    ['Laporan Bisnis', 'fa-chart-column', 'pemilik/laporan', '', '']
];
$menuAktif = 'pemilik/supplier';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Supplier | Grosir Bu Dewi</title>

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
            --green: #16a477;
            --red: #df5148;
            --cream: #f6f3ee;
            --border: #e9dfd4;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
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
        h3 {
            font-family: 'Playfair Display', serif;
            color: #35256f
        }

        /* ===== SIDEBAR (sama dengan dashboard) ===== */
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
            font-size: 9px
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
            min-height: 100vh;
            min-width: 0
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
            z-index: 5
        }

        .breadcrumb {
            color: var(--muted)
        }

        .breadcrumb strong {
            color: var(--purple)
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
            color: var(--muted);
            font-weight: 400
        }

        .search input {
            border: 0;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: 10px;
            color: var(--ink)
        }

        .search-top {
            width: 290px;
            padding: 9px 14px;
            border: 1px solid var(--line);
            background: #faf9f7;
            border-radius: 8px;
            font-size: 10px;
            color: var(--ink);
            outline: none
        }

        .icon-btn {
            width: 34px;
            height: 34px;
            border: 1px solid var(--line);
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: #7a6f86;
            background: #fff
        }

        .top-user {
            font-size: 11px;
            font-weight: 800;
            color: var(--purple);
            display: flex;
            align-items: center;
            gap: 8px
        }

        .content {
            padding: 24px 26px 45px;
            max-width: 1600px;
            margin: auto
        }

        /* ===== HEAD ===== */
        .page-head {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            align-items: center;
            margin-bottom: 20px
        }

        .page-head > div:first-child {
            flex: 1 1 auto;
            min-width: 280px
        }

        .title-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap
        }

        h1 {
            font-size: 29px
        }

        .tag {
            background: var(--yellow);
            color: #5a4410;
            font-size: 9px;
            font-weight: 800;
            padding: 5px 11px;
            border-radius: 20px
        }

        .subtitle {
            font-size: 11px;
            color: var(--muted);
            line-height: 1.7;
            margin-top: 6px;
            max-width: 620px
        }

        .actions {
            display: flex;
            flex: 0 0 auto;
            gap: 8px;
            flex-wrap: nowrap;
            justify-content: flex-end;
            align-items: center;
            white-space: nowrap
        }

        .actions .btn {
            padding: 10px 12px;
            flex: 0 0 auto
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

        .btn-light {
            background: #fff;
            color: var(--purple);
            border: 1px solid var(--border)
        }

        .btn-wa {
            background: #eefaf4;
            color: #168e68;
            border: 1px solid #cdeedd
        }

        .btn-small {
            padding: 7px 11px;
            font-size: 9px
        }

        .alert {
            padding: 12px 15px;
            border-radius: 9px;
            margin-bottom: 14px;
            font-size: 11px
        }

        .alert-success {
            background: #e7f7ee;
            color: #16734e
        }

        .alert-error {
            background: #fff0ef;
            color: #c43b3b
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
            gap: 8px
        }

        .stat-label {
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
            background: #eaf0ff;
            color: #466ac1
        }

        .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            font-weight: 700;
            color: #39266f;
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap
        }

        .stat-number.money-s {
            font-size: 22px
        }

        .chip-green {
            font-family: 'DM Sans', sans-serif;
            font-size: 9px;
            font-weight: 800;
            background: #e3f7ef;
            color: #168e68;
            padding: 4px 8px;
            border-radius: 6px
        }

        .stat-note {
            font-size: 9px;
            color: var(--muted);
            margin-top: 6px;
            line-height: 1.5
        }

        /* ===== PANEL ===== */
        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px
        }

        .toolbar {
            display: grid;
            grid-template-columns: minmax(200px, 1.3fr) auto minmax(180px, .8fr) auto;
            gap: 10px;
            align-items: center
        }

        .field {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: #fcf9f6;
            color: var(--purple);
            outline: none;
            font-size: 10px
        }

        .field:focus {
            border-color: var(--purple2);
            box-shadow: 0 0 0 3px #49358e15
        }

        .pills {
            display: flex;
            gap: 4px;
            background: #f6f2ec;
            padding: 4px;
            border-radius: 9px
        }

        .pill {
            border: 0;
            background: transparent;
            color: #927c63;
            border-radius: 6px;
            padding: 7px 11px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap
        }

        .pill.active {
            background: var(--purple);
            color: #fff
        }

        /* ===== TABEL ===== */
        .table-wrap {
            overflow-x: auto;
            border: 1px solid #f0ebe5;
            border-radius: 11px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px
        }

        thead {
            background: #f8f5f1
        }

        th {
            text-align: left;
            padding: 14px 12px;
            font-size: 9px;
            color: #978b7e;
            text-transform: uppercase;
            letter-spacing: .4px
        }

        th.r,
        td.r {
            text-align: right
        }

        td {
            padding: 16px 12px;
            border-top: 1px solid #f0ebe5;
            font-size: 10px;
            vertical-align: middle;
            color: #685f70
        }

        tbody tr:hover {
            background: #fffaf4
        }

        .code {
            display: inline-block;
            font-size: 9px;
            font-weight: 800;
            color: var(--purple);
            line-height: 1.4
        }

        .code.box {
            background: #f3f0fb;
            padding: 4px 8px;
            border-radius: 6px
        }

        .supplier-name {
            font-family: 'Playfair Display', serif;
            font-size: 13px;
            font-weight: 700;
            color: #35256f
        }

        .muted {
            font-size: 9px;
            color: var(--muted);
            line-height: 1.5;
            margin-top: 4px
        }

        .contact {
            display: flex;
            gap: 10px;
            align-items: center
        }

        .contact b {
            color: #382d50;
            font-size: 10px
        }

        .wa-ico {
            color: #16a477;
            font-size: 18px
        }

        .money {
            font-weight: 800;
            color: #35256f;
            font-size: 11px
        }

        .status {
            display: inline-block;
            border-radius: 6px;
            padding: 5px 9px;
            font-size: 9px;
            font-weight: 800
        }

        .status.active {
            background: #e3f7ef;
            color: #168e68
        }

        .status.inactive {
            background: #f3efe9;
            color: #7a6c5c
        }

        .row-actions {
            display: flex;
            gap: 5px;
            align-items: center;
            justify-content: center
        }

        .row-actions form {
            display: inline-flex
        }

        .icon-sm {
            width: 28px;
            height: 28px;
            border: 0;
            background: transparent;
            color: #9a8fa3;
            border-radius: 6px
        }

        .icon-sm:hover {
            background: var(--yellow);
            color: var(--purple)
        }

        .icon-sm.on {
            color: var(--green)
        }

        .empty {
            text-align: center;
            padding: 36px;
            color: var(--muted)
        }

        .empty p {
            margin: 10px 0 14px
        }

        .table-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 14px;
            font-size: 10px;
            color: #766957;
            flex-wrap: wrap
        }

        .pager {
            display: flex;
            gap: 5px;
            align-items: center
        }

        .pager button {
            min-width: 30px;
            height: 30px;
            padding: 0 10px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--purple);
            border-radius: 7px;
            font-size: 10px;
            font-weight: 700
        }

        .pager button.active {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple)
        }

        .pager button:disabled {
            color: #c9c0b8;
            cursor: default
        }

        /* ===== DETAIL ===== */
        .profile {
            background: #fff;
            border: 2px solid #ddd0c3;
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 18px
        }

        .profile-head {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: flex-start;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--line)
        }

        .profile-name {
            display: flex;
            gap: 14px;
            align-items: center
        }

        .avatar {
            width: 52px;
            height: 52px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: var(--purple);
            color: var(--yellow);
            font-weight: 800;
            font-size: 16px;
            flex-shrink: 0
        }

        .profile-name h2 {
            font-size: 22px
        }

        .badges {
            display: flex;
            gap: 8px;
            align-items: center;
            margin: 7px 0;
            flex-wrap: wrap
        }

        .profile-actions {
            display: grid;
            gap: 8px;
            justify-items: stretch;
            min-width: 190px
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin: 18px 0
        }

        .info-card {
            background: #fcf6ef;
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 16px
        }

        .info-card small {
            font-size: 8px;
            color: #927d68;
            font-weight: 800;
            letter-spacing: .5px
        }

        .info-card strong {
            display: block;
            font-size: 13px;
            margin-top: 9px;
            color: #382d50
        }

        .info-card p {
            font-size: 10px;
            color: #766d78;
            line-height: 1.7;
            margin: 6px 0 0
        }

        .history-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0 12px
        }

        .history-head h3 {
            font-size: 17px
        }

        .note-box {
            background: #fff9e8;
            border: 1px solid #f1dfa5;
            border-radius: 11px;
            padding: 14px 16px;
            font-size: 10px;
            line-height: 1.7;
            margin-top: 16px;
            color: #8a6a12;
            display: flex;
            gap: 12px
        }

        .note-box b {
            color: #6e540c;
            display: block;
            margin-bottom: 3px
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

        .pay {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 800
        }

        .pay.ok {
            background: #e3f7ef;
            color: #168e68
        }

        .pay.wait {
            background: #fff1cf;
            color: #a27a1b
        }

        /* ===== FORM ===== */
        .form-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px
        }

        .form-title {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 700;
            color: #35256f
        }

        .form-subtitle {
            font-size: 10px;
            color: var(--muted);
            margin: 5px 0 18px
        }

        .kode-baru {
            font-size: 9px;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 8px
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px
        }

        .form-group label {
            display: block;
            font-size: 9px;
            font-weight: 800;
            color: #766b7c;
            margin-bottom: 6px;
            letter-spacing: .3px
        }

        .form-group textarea {
            min-height: 78px;
            resize: vertical
        }

        .form-group.full {
            grid-column: 1/-1
        }

        .form-group.span2 {
            grid-column: span 2
        }

        .field[readonly] {
            background: #f1eee9;
            color: #8b8195
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 16px
        }

        /* ===== SOP ===== */
        .sop {
            background: linear-gradient(110deg, #30216f, #4b3693);
            border-radius: 16px;
            padding: 24px;
            color: #fff
        }

        .sop h2 {
            color: #fff;
            font-size: 19px;
            margin-top: 6px
        }

        .sop-head {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
            padding-bottom: 14px
        }

        .sop-badge {
            font-size: 9px;
            color: #e5defa;
            border: 1px solid #ffffff30;
            background: #ffffff14;
            padding: 7px 14px;
            border-radius: 20px
        }

        .sop-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 8px
        }

        .sop-card {
            background: #ffffff12;
            border: 1px solid #ffffff18;
            border-radius: 11px;
            padding: 16px
        }

        .sop-num {
            background: var(--yellow);
            color: var(--purple);
            border-radius: 6px;
            padding: 5px 8px;
            font-size: 10px;
            font-weight: 900
        }

        .sop-card strong {
            display: block;
            font-size: 10px;
            margin: 14px 0 7px;
            letter-spacing: .3px
        }

        .sop-card p {
            font-size: 9px;
            color: #e5defa;
            line-height: 1.7
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .toolbar {
                grid-template-columns: 1fr 1fr
            }

            .sop-grid {
                grid-template-columns: repeat(2, 1fr)
            }
        }

        @media(max-width:1100px) {
            .page-head {
                display: block
            }

            .actions {
                margin-top: 12px;
                justify-content: flex-start;
                flex-wrap: wrap
            }
        }

        @media(max-width:900px) {
            .sidebar {
                width: 210px
            }

            .main {
                margin-left: 210px
            }

            .search-top {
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

            .stats,
            .toolbar,
            .profile-grid,
            .form-grid,
            .sop-grid {
                grid-template-columns: 1fr
            }

            .form-group.span2 {
                grid-column: auto
            }

            .page-head,
            .profile-head {
                display: block
            }

            .actions {
                margin-top: 12px;
                justify-content: flex-start
            }

            .profile-actions {
                margin-top: 12px
            }

            .content {
                padding: 16px 11px
            }
        }

        @media print {

            .sidebar,
            .topbar,
            .actions,
            .toolbar,
            .form-actions,
            .row-actions,
            .pager,
            .sop,
            #formSupplier {
                display: none !important
            }

            .main {
                margin: 0
            }

            body {
                background: #fff
            }

            .panel,
            .profile,
            .stat {
                break-inside: avoid
            }
        }
    </style>
</head>

<body><?php
$menuAktif = 'pemilik/supplier';
echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]);
?>


    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Data Supplier</b>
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
            <div class="page-head">
                <div>
                    <div class="title-row">
                        <h1>Data Supplier</h1>
                        <span class="tag">Sembako &amp; Kebutuhan Pokok</span>
                    </div>
                    <div class="subtitle">
                        Kelola data mitra distributor dan pemasok sembako resmi Grosir Bu Dewi,
                        pantau riwayat faktur kulakan, serta kelancaran pasokan persediaan toko.
                    </div>
                </div>

                <div class="actions">
                    <a class="btn btn-light" href="<?= site_url('pemilik/supplier/ekspor-pdf') ?>" target="_blank" rel="noopener">
                        <i class="fa-solid fa-file-pdf"></i> Ekspor Data
                    </a>
                    <button class="btn btn-light" onclick="document.getElementById('sop').scrollIntoView({behavior:'smooth'})">
                        <i class="fa-solid fa-circle-question"></i> Panduan SOP Kulakan
                    </button>
                    <button class="btn btn-primary" onclick="bukaTambah()">
                        <i class="fa-solid fa-plus"></i> Tambah Supplier Baru
                    </button>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= esc($error) ?></div>
            <?php endif; ?>

            <!-- ===== STATISTIK (semua dari DB) ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL SUPPLIER</div>
                        <div class="stat-icon"><i class="fa-regular fa-building"></i></div>
                    </div>
                    <div class="stat-number"><?= number_format($totalSupplier, 0, ',', '.') ?> Mitra</div>
                    <div class="stat-note">Seluruh pemasok terdaftar</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <div class="stat-label">SUPPLIER AKTIF</div>
                        <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                    </div>
                    <div class="stat-number">
                        <?= number_format($supplierAktif, 0, ',', '.') ?> Aktif
                        <span class="chip-green"><?= rtrim(rtrim(number_format($persenAktif, 1, ',', '.'), '0'), ',') ?>% Aktif</span>
                    </div>
                    <div class="stat-note">Supplier yang dapat digunakan</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL PEMBELIAN<br>(BULAN INI)</div>
                        <div class="stat-icon"><i class="fa-solid fa-coins"></i></div>
                    </div>
                    <div class="stat-number money-s"><?= rupiahSupplier($totalPembelianBulan) ?></div>
                    <div class="stat-note">Nilai pembelian bulan ini</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <div class="stat-label">SUPPLIER NONAKTIF</div>
                        <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                    </div>
                    <div class="stat-number"><?= number_format($supplierNonaktif, 0, ',', '.') ?></div>
                    <div class="stat-note">Supplier yang ditangguhkan</div>
                </div>
            </section>

            <!-- ===== FILTER + DIREKTORI ===== -->
            <section class="panel" style="padding-bottom:14px">
                <div class="toolbar">
                    <input type="text" id="cariSupplier" class="field" placeholder="Cari nama supplier, kontak sales, atau telepon...">

                    <div class="pills">
                        <button type="button" class="pill active" data-status="">Semua (<?= (int) $totalSupplier ?>)</button>
                        <button type="button" class="pill" data-status="aktif">Aktif (<?= (int) $supplierAktif ?>)</button>
                        <button type="button" class="pill" data-status="nonaktif">Ditangguhkan (<?= (int) $supplierNonaktif ?>)</button>
                    </div>

                    <select class="field" id="filterUrutan">
                        <option value="nama">Urutkan: Nama A-Z</option>
                        <option value="pembelian">Urutkan: Pembelian Terbanyak</option>
                        <option value="faktur">Urutkan: Faktur Terbanyak</option>
                        <option value="terbaru">Urutkan: Supplier Terbaru</option>
                    </select>

                    <button type="button" class="btn btn-light" onclick="resetFilter()">Reset</button>
                </div>
            </section>

            <section class="panel">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Supplier</th>
                                <th>Kontak Sales &amp; WhatsApp</th>
                                <th>Alamat / Gudang Distribusi</th>
                                <th class="r">Total Pembelian</th>
                                <th>Status</th>
                                <th style="text-align:center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="daftarSupplier">
                            <?php if (empty($supplier)): ?>
                                <tr>
                                    <td colspan="7" class="empty">
                                        <i class="fa-solid fa-truck" style="font-size:28px"></i>
                                        <p>Belum ada supplier terdaftar.</p>
                                        <button class="btn btn-primary" onclick="bukaTambah()">Tambah Supplier Baru</button>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($supplier as $s): ?>
                                    <?php $aktif = supplierAktif($s['status_aktif'] ?? null); ?>
                                    <tr class="supplier-row"
                                        data-search="<?= esc(strtolower(
                                                            ($s['nama_supplier'] ?? '') . ' ' .
                                                                ($s['nama_kontak'] ?? '') . ' ' .
                                                                ($s['no_telepon'] ?? '') . ' ' .
                                                                ($s['alamat'] ?? '')
                                                        ), 'attr') ?>"
                                        data-status="<?= $aktif ? 'aktif' : 'nonaktif' ?>"
                                        data-pembelian="<?= (float) ($s['total_pembelian'] ?? 0) ?>"
                                        data-faktur="<?= (int) ($s['jumlah_faktur'] ?? 0) ?>"
                                        data-nama="<?= esc(strtolower($s['nama_supplier']), 'attr') ?>"
                                        data-created="<?= esc($s['created_at'] ?? '', 'attr') ?>">

                                        <td>
                                            <span class="code">SUP-<br><?= str_pad((string) $s['id_supplier'], 3, '0', STR_PAD_LEFT) ?></span>
                                        </td>

                                        <td>
                                            <div class="supplier-name"><?= esc($s['nama_supplier']) ?></div>
                                            <div class="muted">
                                                <?= !empty($s['catatan'])
                                                    ? esc(mb_strimwidth($s['catatan'], 0, 70, '…'))
                                                    : 'Mitra pemasok Grosir Bu Dewi' ?>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="contact">
                                                <div>
                                                    <b><?= esc($s['nama_kontak'] ?: 'Kontak belum diisi') ?></b>
                                                    <div class="muted"><?= esc($s['no_telepon'] ?: '-') ?></div>
                                                </div>
                                                <?php if (!empty($s['no_telepon']) && supplierWa($s['no_telepon'])): ?>
                                                    <a target="_blank" rel="noopener" class="wa-ico" title="Chat WhatsApp"
                                                        href="<?= esc(supplierWa($s['no_telepon']), 'attr') ?>">
                                                        <i class="fa-brands fa-whatsapp"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <td><?= esc($s['alamat'] ?: 'Alamat belum diisi') ?></td>

                                        <td class="r">
                                            <div class="money"><?= rupiahSupplier($s['total_pembelian'] ?? 0) ?></div>
                                            <div class="muted"><?= (int) ($s['jumlah_faktur'] ?? 0) ?> Faktur Kulakan</div>
                                        </td>

                                        <td>
                                            <span class="status <?= $aktif ? 'active' : 'inactive' ?>">
                                                <?= $aktif ? 'Aktif' : 'Ditangguhkan' ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="row-actions">
                                                <a class="btn btn-small btn-light"
                                                    href="<?= site_url('pemilik/supplier?detail=' . $s['id_supplier']) ?>">Detail</a>

                                                <button type="button" class="btn btn-small btn-light"
                                                    onclick='editSupplier(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'>Edit</button>

                                                <form method="post"
                                                    action="<?= site_url('pemilik/supplier/status/' . $s['id_supplier']) ?>"
                                                    onsubmit="return confirm('Ubah status supplier ini?')">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="icon-sm <?= $aktif ? '' : 'on' ?>"
                                                        title="<?= $aktif ? 'Tangguhkan supplier' : 'Aktifkan supplier' ?>">
                                                        <i class="fa-solid <?= $aktif ? 'fa-ban' : 'fa-check' ?>"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <tr id="barisKosong" style="display:none">
                                    <td colspan="7" class="empty">Tidak ada supplier yang cocok dengan pencarian.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="infoHalaman">Menampilkan 0 dari <?= (int) $totalSupplier ?> supplier</div>
                    <div class="pager" id="pager"></div>
                </div>
            </section>

            <!-- ===== DETAIL SUPPLIER ===== -->
            <?php if ($terpilih): ?>
                <?php
                $aktifT = supplierAktif($terpilih['status_aktif'] ?? null);
                $jumlahFaktur = count($riwayat);
                $nilaiFaktur = 0;
                foreach ($riwayat as $r) {
                    $nilaiFaktur += (float) ($r['total_pembelian'] ?? 0);
                }
                ?>
                <section class="profile" id="detailSupplier">

                    <div class="profile-head">
                        <div class="profile-name">
                            <div class="avatar"><?= esc(supplierInisial($terpilih['nama_supplier'])) ?></div>
                            <div>
                                <h2><?= esc($terpilih['nama_supplier']) ?></h2>
                                <div class="badges">
                                    <span class="status <?= $aktifT ? 'active' : 'inactive' ?>">
                                        <?= $aktifT ? 'Supplier Aktif' : 'Supplier Ditangguhkan' ?>
                                    </span>
                                    <span class="code box">Kode: SUP-<?= str_pad((string) $terpilih['id_supplier'], 3, '0', STR_PAD_LEFT) ?></span>
                                </div>
                                <div class="muted"><?= esc($terpilih['catatan'] ?: 'Mitra pemasok Grosir Bu Dewi') ?></div>
                            </div>
                        </div>

                        <div class="profile-actions">
                            <?php if (!empty($terpilih['no_telepon']) && supplierWa($terpilih['no_telepon'])): ?>
                                <a class="btn btn-wa" target="_blank" rel="noopener"
                                    href="<?= esc(supplierWa($terpilih['no_telepon']), 'attr') ?>">
                                    <i class="fa-brands fa-whatsapp"></i> Hubungi PIC Sales (WA)
                                </a>
                            <?php endif; ?>
                            <a class="btn btn-primary" href="<?= site_url('pemilik/pembelian') ?>">
                                <i class="fa-solid fa-plus"></i> Buat Faktur Kulakan Baru
                            </a>
                        </div>
                    </div>

                    <div class="profile-grid">
                        <div class="info-card">
                            <small>KONTAK PENANGGUNG JAWAB (SALES)</small>
                            <strong><?= esc($terpilih['nama_kontak'] ?: 'Belum diisi') ?></strong>
                            <p><i class="fa-solid fa-phone"></i> &nbsp;<?= esc($terpilih['no_telepon'] ?: 'Nomor telepon belum tersedia') ?></p>
                        </div>

                        <div class="info-card">
                            <small>GUDANG &amp; LOGISTIK PENGIRIMAN</small>
                            <strong>Alamat Supplier</strong>
                            <p><?= nl2br(esc($terpilih['alamat'] ?: 'Alamat belum diisi')) ?></p>
                        </div>

                        <div class="info-card">
                            <small>RINGKASAN FAKTUR KULAKAN</small>
                            <strong><?= rupiahSupplier($nilaiFaktur) ?></strong>
                            <p><?= $jumlahFaktur ?> faktur tercatat dari supplier ini</p>
                        </div>
                    </div>

                    <div class="history-head">
                        <h3>Riwayat Faktur Kulakan Terakhir</h3>
                        <a href="<?= site_url('pemilik/pembelian') ?>" style="font-size:10px;font-weight:700;color:var(--purple)">Lihat Semua Faktur →</a>
                    </div>

                    <div class="table-wrap">
                        <table style="min-width:650px">
                            <thead>
                                <tr>
                                    <th>No. Faktur</th>
                                    <th>Tanggal Terima</th>
                                    <th class="r">Nilai Faktur</th>
                                    <th>Status Bayar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($riwayat)): ?>
                                    <tr>
                                        <td colspan="4" class="empty">Belum ada riwayat pembelian dari supplier ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($riwayat as $r): ?>
                                        <?php
                                        $st = (string) ($r['status_pembayaran'] ?? '');
                                        $lunas = stripos($st, 'lunas') !== false && stripos($st, 'belum') === false;
                                        ?>
                                        <tr>
                                            <td><span class="code"><?= esc($r['no_faktur'] ?: 'Tanpa nomor faktur') ?></span></td>
                                            <td><?= !empty($r['tanggal_pembelian']) ? date('d M Y', strtotime($r['tanggal_pembelian'])) : '-' ?></td>
                                            <td class="r money"><?= rupiahSupplier($r['total_pembelian'] ?? 0) ?></td>
                                            <td><span class="pay <?= $lunas ? 'ok' : 'wait' ?>"><?= esc($st ?: '-') ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (!empty($terpilih['catatan'])): ?>
                        <div class="note-box">
                            <i class="fa-regular fa-clock" style="font-size:16px;margin-top:2px"></i>
                            <div>
                                <b>Catatan Khusus Pemilik Toko (Bu Dewi):</b>
                                <?= nl2br(esc($terpilih['catatan'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="margin-top:14px">
                        <a class="btn btn-light" href="<?= site_url('pemilik/supplier') ?>">
                            <i class="fa-solid fa-arrow-left"></i> Tutup Detail
                        </a>
                    </div>
                </section>
            <?php endif; ?>

            <!-- ===== FORM TAMBAH / EDIT ===== -->
            <section class="panel" id="formSupplier" style="padding:22px">

                <div class="form-head">
                    <div>
                        <div class="form-title" id="judulForm">Formulir Tambah Mitra Supplier Baru</div>
                        <div class="form-subtitle">Daftarkan data distributor resmi atau pemasok untuk kelancaran faktur dan pembayaran.</div>
                    </div>
                    <div class="kode-baru">Kode: <span class="code box" id="kodeForm">Dibuat otomatis</span></div>
                </div>

                <form id="formDataSupplier" action="<?= site_url('pemilik/supplier/simpan') ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="form-grid">
                        <div class="form-group span2">
                            <label>NAMA PERUSAHAAN / SUPPLIER RESMI *</label>
                            <input class="field" type="text" name="nama_supplier" id="namaSupplier" required maxlength="150"
                                placeholder="Contoh: PT Sinar Surya Pangan Distribusi">
                        </div>

                        <div class="form-group">
                            <label>KODE IDENTIFIKASI</label>
                            <input class="field" type="text" id="kodeField" value="Dibuat otomatis" readonly>
                        </div>

                        <div class="form-group span2">
                            <label>NAMA KONTAK / PIC SALES</label>
                            <input class="field" type="text" name="nama_kontak" id="namaKontak" maxlength="150"
                                placeholder="Contoh: Bpk. Bambang Irawan">
                        </div>

                        <div class="form-group">
                            <label>NOMOR TELEPON / WHATSAPP AKTIF</label>
                            <input class="field" type="text" name="no_telepon" id="noTelepon" maxlength="30"
                                placeholder="Contoh: 0812-9988-7766">
                        </div>

                        <div class="form-group full">
                            <label>ALAMAT GUDANG / DEPO LOGISTIK SUPPLIER</label>
                            <textarea class="field" name="alamat" id="alamatSupplier"
                                placeholder="Masukkan alamat lengkap pengiriman/gudang pusat..."></textarea>
                        </div>

                        <div class="form-group full">
                            <label>CATATAN KERJA SAMA / KETERANGAN TAMBAHAN</label>
                            <textarea class="field" name="catatan" id="catatanSupplier"
                                placeholder="Contoh: Jadwal pengiriman, informasi pemesanan, dan catatan lainnya..."></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn btn-light" onclick="resetFormSupplier()">Batal / Reset Formulir</button>
                        <button type="submit" class="btn btn-primary" id="tombolSimpan">Simpan Data Mitra Supplier</button>
                    </div>
                </form>
            </section>

            <!-- ===== SOP ===== -->
            <section class="sop" id="sop">
                <div class="sop-head">
                    <div>
                        <div style="font-size:9px;color:var(--yellow);font-weight:800;letter-spacing:1px">STANDAR OPERASIONAL PROSEDUR (SOP) GROSIR</div>
                        <h2>4 Pilar Integritas Pengadaan &amp; Kulakan Bu Dewi</h2>
                    </div>
                    <span class="sop-badge">Berlaku untuk seluruh tim gudang &amp; kasir</span>
                </div>

                <div class="sop-grid">
                    <div class="sop-card">
                        <span class="sop-num">01</span>
                        <strong>LEGALITAS DISTRIBUTOR</strong>
                        <p>Pastikan data identitas dan kontak supplier tercatat dengan benar sebelum melakukan transaksi kulakan.</p>
                    </div>
                    <div class="sop-card">
                        <span class="sop-num">02</span>
                        <strong>PEMERIKSAAN FISIK</strong>
                        <p>Periksa jumlah, kondisi, dan kesesuaian barang saat barang diterima di gudang atau toko.</p>
                    </div>
                    <div class="sop-card">
                        <span class="sop-num">03</span>
                        <strong>AKURASI PENCATATAN</strong>
                        <p>Catat setiap pembelian berdasarkan faktur, tanggal penerimaan, dan total nilai pembelian.</p>
                    </div>
                    <div class="sop-card">
                        <span class="sop-num">04</span>
                        <strong>TRANSPARANSI PEMBAYARAN</strong>
                        <p>Pastikan status pembayaran faktur diperbarui agar riwayat utang supplier tetap akurat.</p>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <script>
        const cariSupplier = document.getElementById('cariSupplier');
        const topSearch = document.getElementById('topSearch');
        const filterUrutan = document.getElementById('filterUrutan');
        const pills = document.querySelectorAll('.pill');
        const daftarSupplier = document.getElementById('daftarSupplier');
        const barisKosong = document.getElementById('barisKosong');
        const pager = document.getElementById('pager');
        const infoHalaman = document.getElementById('infoHalaman');
        const TOTAL_SUPPLIER = <?= (int) $totalSupplier ?>;

        let statusAktif = '';
        let halaman = 1;
        let perHalaman = 5;

        function terapkan() {
            const kata = cariSupplier.value.toLowerCase().trim();
            const rows = Array.from(document.querySelectorAll('.supplier-row'));
            const urutan = filterUrutan.value;

            let cocok = rows.filter(row =>
                (row.dataset.search || '').includes(kata) &&
                (!statusAktif || row.dataset.status === statusAktif)
            );

            cocok.sort((a, b) => {
                if (urutan === 'pembelian') return Number(b.dataset.pembelian) - Number(a.dataset.pembelian);
                if (urutan === 'faktur') return Number(b.dataset.faktur) - Number(a.dataset.faktur);
                if (urutan === 'terbaru') return (b.dataset.created || '').localeCompare(a.dataset.created || '');
                return (a.dataset.nama || '').localeCompare(b.dataset.nama || '');
            });

            const jumlah = cocok.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;

            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rows.forEach(row => row.style.display = 'none');
            cocok.slice(awal, akhir).forEach(row => {
                row.style.display = '';
                daftarSupplier.insertBefore(row, barisKosong || null);
            });

            if (barisKosong) barisKosong.style.display = jumlah === 0 ? '' : 'none';

            if (infoHalaman) {
                infoHalaman.innerHTML = jumlah === 0 ?
                    'Menampilkan 0 dari <b>' + TOTAL_SUPPLIER + '</b> supplier' :
                    'Menampilkan <b>' + (awal + 1) + ' – ' + akhir + '</b> dari <b>' + jumlah + '</b> supplier';
            }

            buatPager(totalHal);
        }

        function buatPager(totalHal) {
            pager.innerHTML = '';
            if (totalHal <= 1) return;

            const tombol = (label, hal, aktif, mati) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = label;
                if (aktif) b.classList.add('active');
                if (mati) b.disabled = true;
                b.addEventListener('click', () => {
                    halaman = hal;
                    terapkan();
                });
                pager.appendChild(b);
            };

            tombol('Sebelumnya', halaman - 1, false, halaman === 1);
            for (let i = 1; i <= totalHal; i++) tombol(String(i), i, i === halaman, false);
            tombol('Berikutnya', halaman + 1, false, halaman === totalHal);
        }

        function filterBaru() {
            halaman = 1;
            terapkan();
        }

        cariSupplier.addEventListener('input', () => {
            topSearch.value = cariSupplier.value;
            filterBaru();
        });

        topSearch.addEventListener('input', () => {
            cariSupplier.value = topSearch.value;
            filterBaru();
        });

        filterUrutan.addEventListener('change', filterBaru);

        pills.forEach(pill => {
            pill.addEventListener('click', function() {
                pills.forEach(p => p.classList.remove('active'));
                this.classList.add('active');
                statusAktif = this.dataset.status;
                filterBaru();
            });
        });

        function resetFilter() {
            cariSupplier.value = '';
            topSearch.value = '';
            filterUrutan.value = 'nama';
            statusAktif = '';
            pills.forEach(p => p.classList.toggle('active', p.dataset.status === ''));
            filterBaru();
        }

        // Cetak/ekspor: tampilkan semua baris, lalu kembalikan paginasi
        window.addEventListener('beforeprint', () => {
            perHalaman = 100000;
            terapkan();
        });
        window.addEventListener('afterprint', () => {
            perHalaman = 5;
            terapkan();
        });

        function bukaTambah() {
            resetFormSupplier();
            document.getElementById('formSupplier').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        function resetFormSupplier() {
            const form = document.getElementById('formDataSupplier');
            form.reset();
            form.action = "<?= site_url('pemilik/supplier/simpan') ?>";
            document.getElementById('judulForm').textContent = 'Formulir Tambah Mitra Supplier Baru';
            document.getElementById('tombolSimpan').textContent = 'Simpan Data Mitra Supplier';
            document.getElementById('kodeForm').textContent = 'Dibuat otomatis';
            document.getElementById('kodeField').value = 'Dibuat otomatis';
        }

        function editSupplier(s) {
            const form = document.getElementById('formDataSupplier');
            form.action = "<?= site_url('pemilik/supplier/update') ?>/" + s.id_supplier;

            document.getElementById('namaSupplier').value = s.nama_supplier || '';
            document.getElementById('namaKontak').value = s.nama_kontak || '';
            document.getElementById('noTelepon').value = s.no_telepon || '';
            document.getElementById('alamatSupplier').value = s.alamat || '';
            document.getElementById('catatanSupplier').value = s.catatan || '';

            const kode = 'SUP-' + String(s.id_supplier).padStart(3, '0');
            document.getElementById('kodeForm').textContent = kode;
            document.getElementById('kodeField').value = kode;
            document.getElementById('judulForm').textContent = 'Edit Data Mitra Supplier';
            document.getElementById('tombolSimpan').textContent = 'Simpan Perubahan';

            document.getElementById('formSupplier').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        terapkan();

        <?php if ($terpilih): ?>
            document.getElementById('detailSupplier').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        <?php endif; ?>
    </script>
</body>

</html>