<?php
// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$formatRupiah = static function ($angka) {
    return 'Rp ' . number_format((float) ($angka ?? 0), 0, ',', '.');
};

$utang             = $utang ?? [];
$stat              = $stat ?? [];
$pembayaranHariIni = $pembayaranHariIni ?? [];
$detail            = $detail ?? null;
$riwayat           = $riwayat ?? [];
$audit             = $audit ?? [];
$cari              = $cari ?? '';
$filterStatus      = $filterStatus ?? '';

$totalPiutang    = (float) ($stat['total_piutang'] ?? 0);
$totalOverdue    = (float) ($stat['total_overdue'] ?? 0);
$totalHariIni    = (float) ($pembayaranHariIni['total'] ?? 0);
$jumlahUtang     = (int) ($stat['jumlah_utang'] ?? 0);
$jumlahPelanggan = (int) ($stat['pelanggan_berutang'] ?? 0);

$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

// ---------- helper tampilan ----------
$inisial = static function ($nama) {
    $kata = preg_split('/\s+/', trim((string) $nama));
    $awalan = ['ibu', 'bu', 'bapak', 'pak', 'mas', 'mbak', 'h.', 'hj.', 'haji', 'hajjah'];
    $f = array_values(array_filter($kata, fn($k) => !in_array(mb_strtolower($k), $awalan, true)));
    if (empty($f)) $f = $kata;
    $i = mb_substr($f[0] ?? '', 0, 1);
    if (isset($f[1])) $i .= mb_substr($f[1], 0, 1);
    return mb_strtoupper($i ?: '?');
};

$nomorWa = static function ($hp) {
    $n = preg_replace('/[^0-9]/', '', (string) $hp);
    if ($n !== '' && $n[0] === '0') $n = '62' . substr($n, 1);
    return $n;
};

$selisihHari = static function ($tgl) {
    if (empty($tgl)) return null;
    $a = new DateTime(date('Y-m-d'));
    $b = new DateTime(substr((string) $tgl, 0, 10));
    return (int) $a->diff($b)->format('%r%a'); // negatif = sudah lewat
};

$tabUrl = static function ($status) use ($cari) {
    $q = array_filter(['cari' => $cari, 'status' => $status], fn($v) => $v !== '' && $v !== null);
    return site_url('pemilik/utang-pelanggan') . ($q ? '?' . http_build_query($q) : '');
};

// ---------- menu sidebar (sama dengan dashboard) ----------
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
$menuAktif = 'pemilik/utang-pelanggan';

// data untuk tombol pengingat WA (pelanggan terpilih)
$waDetail = null;
if ($detail && (float) ($detail['sisa_utang'] ?? 0) > 0 && $nomorWa($detail['no_hp'] ?? '') !== '') {
    $waDetail = [
        'nomor' => $nomorWa($detail['no_hp']),
        'pesan' => 'Halo ' . ($detail['nama_pelanggan'] ?? 'Pelanggan') .
            ', kami ingin mengingatkan mengenai sisa utang sebesar ' .
            $formatRupiah($detail['sisa_utang']) . ' di Grosir Bu Dewi. Terima kasih.',
    ];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utang Pelanggan | Grosir Bu Dewi</title>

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

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 11px;
            font-weight: 700;
            color: #a29589
        }

        .breadcrumb a {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #a29589
        }

        .breadcrumb a:hover {
            color: var(--purple)
        }

        .breadcrumb .sep {
            font-size: 12px;
            font-weight: 400
        }

        .breadcrumb strong {
            color: var(--purple);
            font-weight: 800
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

        .seg {
            display: flex;
            background: var(--purple);
            border-radius: 8px;
            padding: 3px;
            gap: 2px
        }

        .seg span {
            padding: 7px 11px;
            font-size: 9px;
            color: #cfc8ea;
            border-radius: 6px;
            font-weight: 600
        }

        .seg span.on {
            background: #fff;
            color: var(--purple);
            font-weight: 800
        }

        .icon-btn {
            width: 34px;
            height: 34px;
            border: 1px solid var(--line);
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: #7a6f86;
            position: relative
        }

        .icon-btn .dot-r {
            position: absolute;
            top: 7px;
            right: 8px;
            width: 7px;
            height: 7px;
            background: var(--red);
            border-radius: 50%
        }

        .quick {
            background: var(--yellow);
            color: var(--purple);
            padding: 11px 16px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 10px;
            display: flex;
            gap: 9px;
            align-items: center
        }

        .content {
            padding: 24px 26px 40px;
            max-width: 1600px;
            margin: auto
        }

        /* ===== HEAD ===== */
        .page-head {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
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
            justify-content: flex-end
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
            font-size: 23px;
            font-weight: 700;
            color: #39266f;
            margin-top: 12px
        }

        .stat-desc {
            font-size: 9px;
            color: var(--muted);
            margin-top: 6px;
            line-height: 1.5
        }

        .red {
            color: var(--red) !important
        }

        /* ===== BANNER ===== */
        .policy {
            background: linear-gradient(110deg, #30216f, #4b3693);
            border-radius: 14px;
            padding: 20px 22px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 18px
        }

        .policy-icon {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 10px;
            background: var(--yellow);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 18px
        }

        .policy-content {
            flex: 1;
            min-width: 0
        }

        .policy h3 {
            color: var(--yellow);
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            margin-bottom: 7px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap
        }

        .policy h3 .tag {
            background: #fff;
            color: var(--purple);
            font-size: 8px;
            padding: 3px 8px;
            border-radius: 5px
        }

        .policy p {
            color: #eee9ff;
            font-size: 10px;
            line-height: 1.8
        }

        .policy p b {
            color: #fff;
            text-decoration: underline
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
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap
        }

        .toolbar form.search-form {
            flex: 1 1 260px;
            display: flex;
            gap: 8px;
            min-width: 220px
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

        .tabs {
            display: flex;
            gap: 4px;
            background: #f6f2ec;
            padding: 4px;
            border-radius: 9px;
            flex-wrap: wrap
        }

        .tab {
            padding: 8px 12px;
            border-radius: 6px;
            color: #927c63;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap
        }

        .tab.active {
            background: var(--purple);
            color: #fff
        }

        .list-panel {
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px
        }

        .list-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
            flex-wrap: wrap
        }

        .list-head h2 {
            font-size: 18px
        }

        .list-head p {
            font-size: 10px;
            color: var(--muted);
            margin-top: 4px
        }

        .sort {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 9px;
            font-weight: 800;
            color: #766957
        }

        .sort select {
            border: 0;
            background: transparent;
            font-size: 9px;
            font-weight: 800;
            color: var(--purple);
            outline: none
        }

        /* ===== TABEL ===== */
        .table-wrap {
            overflow-x: auto;
            border-radius: 11px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 860px
        }

        thead {
            background: #f3e9dd
        }

        th {
            text-align: left;
            padding: 13px 12px;
            font-size: 9px;
            color: #78695b;
            text-transform: uppercase;
            letter-spacing: .4px
        }

        th.r,
        td.r {
            text-align: right
        }

        td {
            padding: 15px 12px;
            border-top: 1px solid #f0e6da;
            font-size: 10px;
            vertical-align: middle;
            color: #685f70;
            background: #fff
        }

        tbody tr:hover td {
            background: #fffaf4
        }

        tr.selected td {
            background: #fff6d6
        }

        .person {
            display: flex;
            align-items: center;
            gap: 10px
        }

        .av {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #eee8ff;
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 9px;
            font-weight: 800;
            flex-shrink: 0
        }

        .customer-name {
            font-family: 'Playfair Display', serif;
            font-size: 13px;
            font-weight: 700;
            color: #35256f
        }

        .muted {
            font-size: 9px;
            color: var(--muted);
            line-height: 1.5;
            margin-top: 3px
        }

        .muted.late {
            color: var(--red);
            font-weight: 700
        }

        .muted.soon {
            color: #a27a1b;
            font-weight: 700
        }

        .money {
            font-weight: 800;
            color: #35256f;
            font-size: 11px
        }

        .money.big {
            font-family: 'Playfair Display', serif;
            font-size: 14px
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            background: #f4eadf;
            color: #80634a;
            white-space: nowrap
        }

        .badge-danger {
            background: #ffe0dd;
            color: #c33737
        }

        .badge-warning {
            background: #f3efe9;
            color: #5c4d3c
        }

        .badge-success {
            background: #fff0b7;
            color: #6e540c
        }

        .badge-ok {
            background: #d9f5e9;
            color: #08764e
        }

        .row-actions {
            display: flex;
            gap: 6px;
            align-items: center
        }

        .ico {
            width: 29px;
            height: 29px;
            border: 0;
            border-radius: 7px;
            background: #f3efe9;
            color: var(--purple);
            display: inline-grid;
            place-items: center
        }

        .ico:hover {
            background: var(--yellow)
        }

        .ico.main {
            background: var(--purple);
            color: #fff
        }

        .empty {
            text-align: center;
            color: var(--muted);
            padding: 36px 15px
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

        /* ===== DETAIL + FORM ===== */
        .detail-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 18px;
            margin-bottom: 18px;
            align-items: start
        }

        .card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px
        }

        .card-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: flex-start;
            margin-bottom: 16px
        }

        .code {
            display: inline-block;
            font-size: 9px;
            font-weight: 800;
            background: var(--purple);
            color: #fff;
            padding: 4px 8px;
            border-radius: 6px
        }

        .title-line {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap
        }

        .title-line h2 {
            font-size: 20px
        }

        .wa-line {
            font-size: 10px;
            color: #766957;
            margin-top: 8px;
            display: flex;
            gap: 8px;
            align-items: center
        }

        .limit-box {
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 14px 16px;
            margin-bottom: 16px
        }

        .limit-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 10px;
            font-weight: 800;
            color: #35256f;
            flex-wrap: wrap
        }

        .limit-bar {
            height: 8px;
            background: #e9e1d7;
            border-radius: 8px;
            margin: 10px 0
        }

        .limit-bar i {
            display: block;
            height: 100%;
            border-radius: 8px;
            background: var(--purple)
        }

        .limit-bar i.hot {
            background: var(--red)
        }

        .sum-lines {
            border: 1px solid var(--border);
            border-radius: 11px;
            overflow: hidden;
            margin-bottom: 16px
        }

        .sum-line {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 14px;
            font-size: 10px;
            border-top: 1px solid #f2e9e1
        }

        .sum-line:first-child {
            border-top: 0
        }

        .sum-line span:first-child {
            color: var(--muted)
        }

        .sum-line.total {
            background: #fbf6ef;
            font-weight: 800
        }

        .hist-title {
            font-size: 10px;
            font-weight: 800;
            color: var(--purple);
            letter-spacing: .4px;
            margin: 4px 0 10px
        }

        .history-item {
            padding: 11px 13px;
            border: 1px solid var(--border);
            border-radius: 10px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 11px;
            background: #fffaf5
        }

        .history-item>i {
            color: var(--green);
            font-size: 16px
        }

        .history-item .grow {
            flex: 1;
            min-width: 0
        }

        .history-item strong {
            font-size: 11px;
            color: #35256f
        }

        .history-item small {
            color: var(--muted);
            display: block;
            margin-top: 4px;
            font-size: 9px;
            line-height: 1.5
        }

        .form-title {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            font-weight: 700;
            color: #35256f
        }

        .form-sub {
            font-size: 10px;
            color: var(--muted);
            margin: 6px 0 16px;
            line-height: 1.6;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--line)
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px
        }

        .form-group label {
            display: block;
            font-size: 9px;
            font-weight: 800;
            color: #35256f;
            margin-bottom: 7px
        }

        .form-group.full {
            grid-column: 1/-1
        }

        .form-group textarea {
            min-height: 70px;
            resize: vertical
        }

        .field[readonly] {
            background: #f1eee9;
            color: #6f6578
        }

        .label-row {
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .label-row small {
            font-size: 9px;
            font-weight: 800;
            color: var(--purple)
        }

        .amount-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f6efe6;
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 6px 14px
        }

        .amount-wrap span {
            font-weight: 800;
            color: #766957
        }

        .amount-input {
            border: 0;
            background: transparent;
            outline: none;
            width: 100%;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 22px;
            color: #35256f;
            padding: 6px 0
        }

        .chips {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap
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

        .chip {
            border: 1px solid var(--border);
            background: #fff;
            color: var(--purple);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 9px;
            font-weight: 800
        }

        .chip.hl {
            background: var(--yellow);
            border-color: var(--yellow)
        }

        .methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px
        }

        .method {
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 11px 8px;
            text-align: center;
            font-size: 9px;
            font-weight: 800;
            color: var(--purple);
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px
        }

        .method:has(input:checked) {
            border-color: var(--purple);
            background: #f3f0fb
        }

        .verify {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            background: #fff9e8;
            border: 1px solid #f1dfa5;
            border-radius: 9px;
            padding: 12px;
            font-size: 9px;
            line-height: 1.6;
            color: #6e540c
        }

        .form-actions {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 8px
        }

        /* ===== SOP ===== */
        .sop-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px
        }

        .sop-card {
            background: #fbf1e6;
            border-radius: 12px;
            padding: 16px;
            min-height: 150px
        }

        .sop-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--purple)
        }

        .sop-number {
            color: #b5a77c;
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700
        }

        .sop-card h4 {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 800;
            margin: 12px 0 7px
        }

        .sop-card p {
            color: #786c7d;
            font-size: 10px;
            line-height: 1.7
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .detail-grid {
                grid-template-columns: 1fr
            }

            .sop-grid {
                grid-template-columns: repeat(2, 1fr)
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

            .topbar {
                height: auto;
                padding: 12px;
                flex-wrap: wrap;
                gap: 10px
            }

            .stats,
            .form-grid,
            .sop-grid,
            .methods,
            .form-actions {
                grid-template-columns: 1fr
            }

            .page-head,
            .policy {
                display: block
            }

            .actions {
                margin-top: 12px;
                justify-content: flex-start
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
            .pager,
            .row-actions,
            .policy .btn {
                display: none !important
            }

            .main {
                margin: 0
            }

            body {
                background: #fff
            }

            .detail-grid {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body><?php
$menuAktif = 'pemilik/utang-pelanggan';
echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]);
?>


    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Utang Pelanggan</b>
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
                    <h1>Pemantauan Utang Pelanggan</h1>
                    <div class="subtitle">
                        Pantau saldo sisa utang berjalan mitra warung, rekapitulasi setoran cicilan kasir,
                        mitigasi risiko gagal bayar, dan batasan plafon resmi Grosir Bu Dewi.
                    </div>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-yellow" onclick="kirimPengingat()">
                        <i class="fa-brands fa-whatsapp"></i> Kirim Pengingat WA
                    </button>
                    <a href="<?= site_url('pemilik/utang/pdf') ?>" class="btn btn-light">
                        <i class="fa-solid fa-file-pdf"></i> Unduh Laporan PDF
                    </a>
                </div>
            </div>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <!-- ===== STATISTIK ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">TOTAL PIUTANG<br>BERJALAN <span class="stat-icon"><i class="fa-solid fa-file-invoice-dollar"></i></span></div>
                    <div class="stat-value"><?= $formatRupiah($totalPiutang) ?></div>
                    <div class="stat-desc">Total saldo piutang yang masih berjalan</div>
                </div>

                <div class="stat">
                    <div class="stat-top">PELANGGAN BERUTANG <span class="stat-icon"><i class="fa-solid fa-store"></i></span></div>
                    <div class="stat-value"><?= number_format($jumlahPelanggan, 0, ',', '.') ?> Mitra</div>
                    <div class="stat-desc"><?= number_format($jumlahUtang, 0, ',', '.') ?> catatan utang berjalan</div>
                </div>

                <div class="stat">
                    <div class="stat-top">PEMBAYARAN HARI INI <span class="stat-icon"><i class="fa-solid fa-hand-holding-dollar"></i></span></div>
                    <div class="stat-value"><?= $formatRupiah($totalHariIni) ?></div>
                    <div class="stat-desc"><?= count($audit) ?> setoran kasir masuk hari ini</div>
                </div>

                <div class="stat">
                    <div class="stat-top">UTANG JATUH TEMPO<br>(OVERDUE) <span class="stat-icon"><i class="fa-solid fa-clock"></i></span></div>
                    <div class="stat-value red"><?= $formatRupiah($totalOverdue) ?></div>
                    <div class="stat-desc">Saldo yang melewati tanggal jatuh tempo</div>
                </div>
            </section>

            <!-- ===== BANNER KEBIJAKAN ===== -->
            <section class="policy">
                <div class="policy-icon"><i class="fa-solid fa-shield-halved"></i></div>
                <div class="policy-content">
                    <h3>KEBIJAKAN PLAFON RESMI & ISOLASI OMZET GROSIR BU DEWI <span class="tag">SOP OWNER</span></h3>
                    <p>
                        Batas maksimal fasilitas utang tempo adalah <b style="text-decoration:none">Rp 1.000.000</b> per pelanggan warung mitra B2B yang telah disurvei fisik dan disetujui langsung oleh Bu Dewi.
                        Pesanan online <b style="text-decoration:none">dilarang berutang</b> (wajib lunas sebelum pick-up).
                        Pembayaran cicilan utang <b>HANYA mengurangi saldo piutang dan TIDAK BOLEH dihitung sebagai omzet penjualan baru</b> untuk mencegah distorsi pembukuan laba-rugi.
                    </p>
                </div>
                <a href="#sop" class="btn btn-light">Baca Aturan Piutang</a>
            </section>

            <!-- ===== FILTER ===== -->
            <section class="panel" id="daftarPiutang">
                <div class="toolbar">
                    <form class="search-form" method="get" action="<?= site_url('pemilik/utang-pelanggan') ?>">
                        <input type="text" class="field" name="cari" value="<?= esc($cari) ?>" placeholder="Cari nama pemilik warung, kode pelanggan, atau nomor nota...">
                        <?php if ($filterStatus !== ''): ?><input type="hidden" name="status" value="<?= esc($filterStatus) ?>"><?php endif; ?>
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                    </form>

                    <div class="tabs">
                        <a class="tab <?= $filterStatus === '' ? 'active' : '' ?>" href="<?= $tabUrl('') ?>">Semua Utang</a>
                        <a class="tab <?= $filterStatus === 'Belum Lunas' ? 'active' : '' ?>" href="<?= $tabUrl('Belum Lunas') ?>">Berjalan / Lancar</a>
                        <a class="tab <?= $filterStatus === 'Lewat Tempo' ? 'active' : '' ?>" href="<?= $tabUrl('Lewat Tempo') ?>">Jatuh Tempo</a>
                        <a class="tab <?= $filterStatus === 'Lunas' ? 'active' : '' ?>" href="<?= $tabUrl('Lunas') ?>">Lunas</a>
                    </div>

                    <a class="btn btn-light" href="<?= site_url('pemilik/utang-pelanggan') ?>"><i class="fa-solid fa-rotate"></i> Reset Filter</a>
                </div>
            </section>

            <!-- ===== DAFTAR PIUTANG ===== -->
            <section class="list-panel">
                <div class="list-head">
                    <div>
                        <h2>Daftar Buku Piutang Aktif Mitra Warung</h2>
                        <p>Menampilkan data utang tempo belanja fisik kasir Grosir Bu Dewi</p>
                    </div>
                    <label class="sort">Urutkan:
                        <select id="urutan">
                            <option value="sisa">Sisa Utang Tertinggi</option>
                            <option value="tempo">Jatuh Tempo Terdekat</option>
                            <option value="nama">Nama A-Z</option>
                        </select>
                    </label>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Pelanggan & Warung</th>
                                <th>Kontak WA</th>
                                <th>Tanggal & Tempo</th>
                                <th class="r">Nilai Bon (Awal)</th>
                                <th class="r">Sudah Dibayar</th>
                                <th class="r">Sisa Utang</th>
                                <th>Status Piutang</th>
                                <th>Aksi Cepat</th>
                            </tr>
                        </thead>

                        <tbody id="daftarUtang">
                            <?php if (!empty($utang)): ?>
                                <?php foreach ($utang as $u): ?>
                                    <?php
                                    $sisa       = (float) ($u['sisa_utang'] ?? 0);
                                    $jatuhTempo = $u['jatuh_tempo'] ?? null;
                                    $selisih    = $selisihHari($jatuhTempo);
                                    $terlambat  = ($selisih !== null && $selisih < 0 && $sisa > 0);

                                    if ($sisa <= 0) {
                                        $statusTampil = 'Lunas';
                                        $badgeClass = 'badge-success';
                                    } elseif ($terlambat) {
                                        $statusTampil = 'Lewat Tempo';
                                        $badgeClass = 'badge-danger';
                                    } else {
                                        $statusTampil = 'Lancar';
                                        $badgeClass = 'badge-warning';
                                    }

                                    $wa = $nomorWa($u['no_hp'] ?? '');
                                    $namaPelanggan = $u['nama_pelanggan'] ?? 'Pelanggan';
                                    $terpilihRow = $detail && (string) ($detail['id_utang'] ?? '') === (string) ($u['id_utang'] ?? '');
                                    ?>
                                    <tr class="utang-row <?= $terpilihRow ? 'selected' : '' ?>"
                                        data-sisa="<?= $sisa ?>"
                                        data-tempo="<?= esc(substr((string) $jatuhTempo, 0, 10), 'attr') ?>"
                                        data-nama="<?= esc(mb_strtolower($namaPelanggan), 'attr') ?>">

                                        <td>
                                            <div class="person">
                                                <span class="av"><?= esc($inisial($namaPelanggan)) ?></span>
                                                <div>
                                                    <div class="customer-name"><?= esc($namaPelanggan) ?></div>
                                                    <div class="muted"><?= esc($u['kode_pelanggan'] ?? '-') ?></div>
                                                </div>
                                            </div>
                                        </td>

                                        <td><?= esc($u['no_hp'] ?? '-') ?></td>

                                        <td>
                                            <b style="color:#382d50"><?= !empty($u['tanggal_utang']) ? date('d M Y', strtotime($u['tanggal_utang'])) : '-' ?></b>
                                            <div class="muted">Jatuh tempo: <?= $jatuhTempo ? date('d M Y', strtotime($jatuhTempo)) : '-' ?></div>
                                            <?php if ($sisa > 0 && $selisih !== null): ?>
                                                <?php if ($selisih < 0): ?>
                                                    <div class="muted late"><i class="fa-solid fa-circle-exclamation"></i> Lewat <?= abs($selisih) ?> hari</div>
                                                <?php elseif ($selisih === 0): ?>
                                                    <div class="muted soon"><i class="fa-solid fa-triangle-exclamation"></i> Jatuh tempo hari ini</div>
                                                <?php else: ?>
                                                    <div class="muted">Sisa <?= $selisih ?> hari</div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>

                                        <td class="r">
                                            <div class="money"><?= $formatRupiah($u['total_utang'] ?? 0) ?></div>
                                            <?php if (isset($u['batas_utang'])): ?>
                                                <div class="muted">Plafon <?= $formatRupiah($u['batas_utang']) ?></div>
                                            <?php endif; ?>
                                        </td>

                                        <td class="r"><?= $formatRupiah($u['total_dibayar'] ?? 0) ?></td>

                                        <td class="r"><span class="money big <?= $terlambat ? 'red' : '' ?>"><?= $formatRupiah($sisa) ?></span></td>

                                        <td><span class="badge <?= $badgeClass ?>"><?= esc($statusTampil) ?></span></td>

                                        <td>
                                            <div class="row-actions">
                                                <a class="ico" title="Lihat Detail"
                                                    href="<?= site_url('pemilik/utang-pelanggan?detail=' . $u['id_utang']) ?>#detailUtang">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>

                                                <?php if ($wa !== '' && $sisa > 0): ?>
                                                    <a class="ico" title="Hubungi WhatsApp" target="_blank" rel="noopener"
                                                        href="https://wa.me/<?= esc($wa) ?>?text=<?= rawurlencode(
                                                                                                        'Halo ' . $namaPelanggan .
                                                                                                            ', kami ingin mengingatkan mengenai sisa utang sebesar ' .
                                                                                                            $formatRupiah($sisa) . ' di Grosir Bu Dewi. Terima kasih.'
                                                                                                    ) ?>">
                                                        <i class="fa-brands fa-whatsapp"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <tr id="barisKosong" style="display:none">
                                    <td colspan="8" class="empty">Tidak ada data utang yang cocok.</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty">
                                        <i class="fa-solid fa-folder-open" style="font-size:25px"></i>
                                        <p style="margin-top:8px">Belum ada data utang pelanggan.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="infoHalaman">Menampilkan 0 data buku piutang</div>
                    <div class="pager" id="pager"></div>
                </div>
            </section>

            <!-- ===== DETAIL + FORM SETORAN ===== -->
            <?php if ($detail): ?>
                <?php
                $sisaD   = (float) ($detail['sisa_utang'] ?? 0);
                $batasD  = (float) ($detail['batas_utang'] ?? 0);
                $persenD = $batasD > 0 ? min(100, round(($sisaD / $batasD) * 100)) : 0;
                $kuotaD  = max(0, $batasD - $sisaD);
                $waD     = $nomorWa($detail['no_hp'] ?? '');
                ?>
                <section class="detail-grid" id="detailUtang">

                    <!-- KIRI: DETAIL MITRA -->
                    <div class="card">
                        <div class="card-head">
                            <div>
                                <div class="title-line">
                                    <span class="code"><?= esc($detail['kode_pelanggan'] ?? '-') ?></span>
                                    <h2><?= esc($detail['nama_pelanggan'] ?? 'Pelanggan') ?></h2>
                                </div>
                                <div class="wa-line"><i class="fa-brands fa-whatsapp" style="color:#16a477"></i> WA: <?= esc($detail['no_hp'] ?? '-') ?></div>
                            </div>
                            <div class="row-actions">
                                <button type="button" class="ico" title="Cetak" onclick="window.print()"><i class="fa-solid fa-print"></i></button>
                                <?php if ($waD !== ''): ?>
                                    <a class="ico" title="Hubungi WhatsApp" target="_blank" rel="noopener" href="https://wa.me/<?= esc($waD) ?>"><i class="fa-brands fa-whatsapp"></i></a>
                                <?php endif; ?>
                                <a class="btn btn-light btn-small" href="<?= site_url('pemilik/utang-pelanggan') ?>"><i class="fa-solid fa-xmark"></i> Tutup</a>
                            </div>
                        </div>

                        <?php if ($batasD > 0): ?>
                            <div class="limit-box">
                                <div class="limit-row">
                                    <span>Plafon Disetujui: <?= $formatRupiah($batasD) ?></span>
                                    <span>Sisa Utang Berjalan: <?= $formatRupiah($sisaD) ?></span>
                                </div>
                                <div class="limit-bar"><i class="<?= $persenD >= 90 ? 'hot' : '' ?>" style="width:<?= max($persenD, 2) ?>%"></i></div>
                                <div class="limit-row" style="font-weight:600;color:#766957">
                                    <span>Terpakai: <?= $persenD ?>% dari batas plafon</span>
                                    <span style="color:#6e540c;font-weight:800">Sisa Kuota Belanja Tempo: <?= $formatRupiah($kuotaD) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="sum-lines">
                            <div class="sum-line"><span>Nomor nota bon</span><strong><?= esc($detail['no_nota'] ?? '-') ?></strong></div>
                            <?php if (!empty($detail['tanggal_utang'])): ?>
                                <div class="sum-line"><span>Tanggal pengambilan</span><strong><?= date('d M Y', strtotime($detail['tanggal_utang'])) ?></strong></div>
                            <?php endif; ?>
                            <?php if (!empty($detail['jatuh_tempo'])): ?>
                                <div class="sum-line"><span>Jatuh tempo</span><strong><?= date('d M Y', strtotime($detail['jatuh_tempo'])) ?></strong></div>
                            <?php endif; ?>
                            <div class="sum-line"><span>Total bon awal</span><strong><?= $formatRupiah($detail['total_utang'] ?? 0) ?></strong></div>
                            <div class="sum-line"><span>Total dibayar</span><strong><?= $formatRupiah($detail['total_dibayar'] ?? 0) ?></strong></div>
                            <div class="sum-line total"><span>Sisa utang</span><strong class="<?= $sisaD > 0 ? '' : '' ?>"><?= $formatRupiah($sisaD) ?></strong></div>
                        </div>

                        <div class="hist-title">HISTORI SETORAN MASUK PELANGGAN INI:</div>

                        <?php if (!empty($riwayat)): ?>
                            <?php foreach ($riwayat as $i => $r): ?>
                                <div class="history-item">
                                    <i class="fa-regular fa-circle-check"></i>
                                    <div class="grow">
                                        <strong>Cicilan <?= $i + 1 ?>: <?= $formatRupiah($r['jumlah_bayar'] ?? 0) ?> (<?= esc($r['metode_bayar'] ?? 'Tunai') ?>)</strong>
                                        <small>
                                            <?= !empty($r['tanggal_bayar']) ? date('d M Y, H:i', strtotime($r['tanggal_bayar'])) . ' WIB' : '-' ?>
                                            <?php if (!empty($r['nama_lengkap'])): ?> • Diterima: <?= esc($r['nama_lengkap']) ?><?php endif; ?>
                                        </small>
                                        <?php if (!empty($r['catatan'])): ?><small><?= esc($r['catatan']) ?></small><?php endif; ?>
                                    </div>
                                    <span class="badge badge-warning" style="font-size:8px">Memotong Saldo</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty" style="padding:18px">Belum ada riwayat pembayaran untuk utang ini.</div>
                        <?php endif; ?>
                    </div>

                </section>
            <?php endif; ?>

            <!-- ===== AUDIT SETORAN HARI INI ===== -->
            <?php $adaSisaAudit = true; ?>
            <section class="list-panel" style="background:#fff">
                <div class="list-head">
                    <div>
                        <h2><i class="fa-solid fa-receipt"></i> Riwayat Setoran Piutang Diterima Hari Ini (Audit Trail Kasir)</h2>
                        <p><?= count($audit) ?> pembayaran berstatus disetujui pada <?= date('d M Y') ?></p>
                    </div>
                    <span class="badge badge-success">Total Masuk: <?= $formatRupiah($totalHariIni) ?></span>
                </div>

                <div class="table-wrap">
                    <table style="min-width:720px">
                        <thead>
                            <tr>
                                <th>Waktu & Kasir</th>
                                <th>Pelanggan Mitra</th>
                                <th>Metode Pembayaran</th>
                                <th class="r">Jumlah Setor</th>
                                <?php if ($adaSisaAudit): ?><th class="r">Sisa Utang Akhir</th><?php endif; ?>
                                <th>Status Audit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($audit)): ?>
                                <?php foreach ($audit as $a): ?>
                                    <tr>
                                        <td>
                                            <strong style="color:#382d50"><?= !empty($a['tanggal_bayar']) ? date('H:i', strtotime($a['tanggal_bayar'])) . ' WIB' : '-' ?></strong>
                                            <div class="muted"><?= esc($a['nama_lengkap'] ?? 'Petugas') ?></div>
                                        </td>
                                        <td>
                                            <strong style="color:#35256f"><?= esc($a['nama_pelanggan'] ?? 'Nama pelanggan tidak tersedia') ?></strong>
                                            <?php if (!empty($a['kode_pelanggan'])): ?><div class="muted"><?= esc($a['kode_pelanggan']) ?></div><?php endif; ?>
                                        </td>
                                        <td><span class="badge" style="border-radius:6px"><?= esc($a['metode_bayar'] ?? '-') ?></span></td>
                                        <td class="r"><span class="money big"><?= $formatRupiah($a['jumlah_bayar'] ?? 0) ?></span></td>
                                        <?php if ($adaSisaAudit): ?><td class="r"><?= $formatRupiah($a['sisa_utang'] ?? 0) ?></td><?php endif; ?>
                                        <td><span class="badge badge-success"><i class="fa-regular fa-circle-check"></i> Pembayaran Disetujui</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?= $adaSisaAudit ? 6 : 5 ?>" class="empty">Belum ada setoran yang diterima hari ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ===== SOP ===== -->
            <section class="panel" id="sop">
                <h2 style="font-size:20px;margin-bottom:16px"><i class="fa-solid fa-gavel"></i> Standar Operasional Prosedur (SOP) 4 Pilar Piutang Mitra</h2>
                <div class="sop-grid">
                    <div class="sop-card">
                        <div class="sop-top"><span class="sop-number">01</span><i class="fa-solid fa-lock"></i></div>
                        <h4>Batas Plafon Mutlak</h4>
                        <p>Maksimal Rp1.000.000 per warung mitra fisik resmi. Dilarang melampaui plafon tanpa tanda tangan otorisasi tertulis Bu Dewi.</p>
                    </div>
                    <div class="sop-card">
                        <div class="sop-top"><span class="sop-number">02</span><i class="fa-solid fa-building-columns"></i></div>
                        <h4>Isolasi Pembukuan Kas</h4>
                        <p>Setoran cicilan murni memotong buku piutang dan dilarang digabung sebagai omzet penjualan POS baru agar laba-rugi tidak bias.</p>
                    </div>
                    <div class="sop-card">
                        <div class="sop-top"><span class="sop-number">03</span><i class="fa-solid fa-stopwatch"></i></div>
                        <h4>Maksimal 14 Hari Kalender</h4>
                        <p>Seluruh nota bon tempo wajib dilunasi dalam batas 14 hari sebelum warung mitra diizinkan mengambil kulakan baru di toko.</p>
                    </div>
                    <div class="sop-card">
                        <div class="sop-top"><span class="sop-number">04</span><i class="fa-solid fa-ban"></i></div>
                        <h4>Larangan Utang Online</h4>
                        <p>Pesanan via e-commerce/website wajib lunas sebelum atau saat self pick-up. Kebijakan tempo hanya berlaku untuk B2B fisik.</p>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <script>
        // ===== PENGINGAT WA =====
        const waDetail = <?= json_encode($waDetail, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function kirimPengingat() {
            if (waDetail) {
                window.open('https://wa.me/' + waDetail.nomor + '?text=' + encodeURIComponent(waDetail.pesan), '_blank');
                return;
            }
            const nomor = prompt('Masukkan nomor WhatsApp pelanggan (contoh: 62812xxxxxxxx):');
            if (!nomor) return;
            let bersih = nomor.replace(/[^0-9]/g, '');
            if (bersih.startsWith('0')) bersih = '62' + bersih.substring(1);
            if (bersih.length < 10) {
                alert('Nomor WhatsApp tidak valid.');
                return;
            }
            const pesan = encodeURIComponent('Halo, kami dari Grosir Bu Dewi ingin mengingatkan mengenai kewajiban pembayaran utang Anda. Silakan hubungi kami untuk informasi saldo piutang. Terima kasih.');
            window.open('https://wa.me/' + bersih + '?text=' + pesan, '_blank');
        }

        // ===== URUTAN + PAGINASI TABEL (sisi browser, dari data yang sama) =====
        const daftar = document.getElementById('daftarUtang');
        const barisKosong = document.getElementById('barisKosong');
        const pager = document.getElementById('pager');
        const infoHalaman = document.getElementById('infoHalaman');
        const urutan = document.getElementById('urutan');
        let halaman = 1;
        let perHalaman = 6;

        function terapkan() {
            const rows = Array.from(document.querySelectorAll('.utang-row'));
            const mode = urutan.value;

            rows.sort((a, b) => {
                if (mode === 'tempo') return (a.dataset.tempo || '9999').localeCompare(b.dataset.tempo || '9999');
                if (mode === 'nama') return (a.dataset.nama || '').localeCompare(b.dataset.nama || '');
                return Number(b.dataset.sisa) - Number(a.dataset.sisa);
            });

            const jumlah = rows.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rows.forEach(r => r.style.display = 'none');
            rows.slice(awal, akhir).forEach(r => {
                r.style.display = '';
                daftar.insertBefore(r, barisKosong || null);
            });
            if (barisKosong) barisKosong.style.display = jumlah === 0 ? '' : 'none';

            if (infoHalaman) {
                infoHalaman.innerHTML = jumlah === 0 ?
                    'Menampilkan 0 data buku piutang' :
                    'Menampilkan <b>' + (awal + 1) + '–' + akhir + '</b> dari <b>' + jumlah + '</b> data buku piutang';
            }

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
            tombol('‹', halaman - 1, false, halaman === 1);
            for (let i = 1; i <= totalHal; i++) tombol(String(i), i, i === halaman, false);
            tombol('›', halaman + 1, false, halaman === totalHal);
        }

        if (urutan && daftar) {
            urutan.addEventListener('change', () => {
                halaman = 1;
                terapkan();
            });
            window.addEventListener('beforeprint', () => {
                perHalaman = 100000;
                terapkan();
            });
            window.addEventListener('afterprint', () => {
                perHalaman = 6;
                terapkan();
            });
            terapkan();
        }

        <?php if ($detail): ?>
            document.getElementById('detailUtang').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        <?php endif; ?>
    </script>

</body>

</html>