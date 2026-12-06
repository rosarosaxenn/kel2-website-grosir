<?php
helper(['url', 'form']);

$barang    = $barang ?? [];
$temuan    = $temuan ?? [];
$ringkasan = $ringkasan ?? [];
$detail    = $detail ?? null;
$filter    = $filter ?? '';

$formatRupiah = static function ($angka) {
    return 'Rp ' . number_format((float) ($angka ?? 0), 0, ',', '.');
};

$kodeKasus = static function ($id) {
    return 'BR-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
};

// Nilai kerugian selalu dihitung dari harga jual dikali jumlah.
// Tidak membaca nilai_kerugian yang tersimpan di database.
$hitungKerugian = static function ($item) {
    return (float) ($item['harga_jual'] ?? 0)
        * (float) ($item['jumlah'] ?? 0);
};

$namaPemilik = session('nama')
    ?: (session('nama_lengkap') ?: 'Bu Dewi');

// Ringkasan berasal dari Controller.
$jmlRusak  = (int) ($ringkasan['rusak'] ?? 0);
$jmlExp    = (int) ($ringkasan['kedaluwarsa'] ?? 0);
$jmlTunggu = (int) ($ringkasan['menunggu'] ?? 0);

// Total kerugian dihitung dari data temuan yang tersedia.
$totalRugi = (float) ($ringkasan['kerugian'] ?? 0);

// Perhitungan nilai kerugian per jenis dari data temuan.
$rugiRusak = 0;
$rugiExp   = 0;

foreach ($temuan as $t) {
    $nilai = $hitungKerugian($t);

    if (strtolower(trim($t['jenis'] ?? '')) === 'rusak') {
        $rugiRusak += $nilai;
    } elseif (strtolower(trim($t['jenis'] ?? '')) === 'kedaluwarsa') {
        $rugiExp += $nilai;
    }
}

$tanpaFilter = ($filter === '');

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

$menuAktif = 'pemilik/barang-rusak';

$tabs = [
    ''                   => ['Semua Kasus (' . ($jmlRusak + $jmlExp) . ')'],
    'Rusak'              => ['Barang Rusak / Cacat Fisik (' . $jmlRusak . ')'],
    'Kedaluwarsa'        => ['Barang Kedaluwarsa (' . $jmlExp . ')'],
    'Menunggu Keputusan' => ['Menunggu Keputusan (' . $jmlTunggu . ')'],
    'Selesai'            => ['Sudah Diproses'],
];

$urlTab = static function ($k) {
    return site_url('pemilik/barang-rusak')
        . ($k !== '' ? '?status=' . urlencode($k) : '');
};
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Barang Rusak & Kedaluwarsa') ?> | Grosir Bu Dewi</title>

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
            --cream: #f6f3ee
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

        /* SIDEBAR (sama dengan Utang Pelanggan) */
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

        /* TOPBAR */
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
            color: #7a6f86;
            font-weight: 700
        }

        .crumb a {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #a29589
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
            gap: 14px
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
            position: relative;
            color: #7a6f86
        }

        .dot-r {
            position: absolute;
            top: -3px;
            right: -3px;
            width: 7px;
            height: 7px;
            background: var(--red);
            border-radius: 50%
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

        /* HEAD */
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
            max-width: 620px
        }

        .actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 270px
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

        .btn-soft {
            background: #f3efe9;
            color: var(--purple)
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

        /* STATS */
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
            min-height: 130px;
            display: flex;
            flex-direction: column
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
            flex-shrink: 0
        }

        .stat:nth-child(1) .stat-icon {
            background: #fde8e8;
            color: #cf4b56
        }

        .stat:nth-child(2) .stat-icon {
            background: #fff3cf;
            color: #a17b12
        }

        .stat:nth-child(3) .stat-icon {
            background: #f0edfc;
            color: var(--purple)
        }

        .stat:nth-child(3) {
            border-color: #f1dfa5
        }

        .stat:nth-child(3) .stat-top {
            color: #c99417
        }

        .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: #39266f;
            margin-top: 10px
        }

        .stat-value small {
            font-family: 'DM Sans';
            font-size: 11px;
            font-weight: 500;
            color: #766957;
            margin-left: 4px
        }

        .stat-foot {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid var(--line);
            font-size: 9px;
            color: var(--muted)
        }

        .stat-foot b {
            color: #35256f;
            font-size: 10px
        }

        .stat.loss {
            background: var(--purple);
            border-color: var(--purple)
        }

        .stat.loss .stat-top {
            color: #cfc8ea
        }

        .stat.loss .stat-icon {
            background: #ffffff20;
            color: var(--yellow)
        }

        .stat.loss .stat-value {
            color: var(--yellow)
        }

        .stat.loss .stat-foot {
            border-color: #ffffff25;
            color: #cfc8ea
        }

        .stat.loss .stat-foot b {
            color: #fff
        }

        /* SOP */
        .sop {
            background: #efe5da;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 18px
        }

        .sop-head {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 16px
        }

        .sop-ico {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 10px;
            background: var(--purple);
            color: var(--yellow);
            display: grid;
            place-items: center;
            font-size: 18px
        }

        .sop-head small {
            display: block;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .8px;
            color: #a27a1b;
            margin-bottom: 4px
        }

        .sop-head h2 {
            font-size: 19px;
            line-height: 1.3
        }

        .sop-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px
        }

        .sop-card {
            background: #fff;
            border-radius: 12px;
            padding: 16px
        }

        .sop-card h4 {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 800;
            color: var(--purple);
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 9px
        }

        .num {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--yellow);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 10px;
            font-weight: 800;
            flex-shrink: 0
        }

        .sop-card p {
            color: #786c7d;
            font-size: 10px;
            line-height: 1.7
        }

        /* LIST */
        .list-panel {
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px
        }

        .tabs {
            display: inline-flex;
            gap: 4px;
            background: #fff;
            border: 1px solid var(--border);
            padding: 4px;
            border-radius: 9px;
            flex-wrap: wrap;
            margin-bottom: 12px
        }

        .tab {
            padding: 9px 14px;
            border-radius: 6px;
            color: #927c63;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap
        }

        .tab.active {
            background: #fff6d6;
            color: var(--purple);
            font-weight: 800;
            box-shadow: inset 0 0 0 1px #f1dfa5
        }

        .sync {
            font-size: 9px;
            color: #766957;
            font-weight: 700;
            margin-bottom: 12px
        }

        .sync span {
            background: #efe5da;
            color: var(--purple);
            padding: 4px 9px;
            border-radius: 6px;
            font-weight: 800;
            margin-left: 6px
        }

        .tools {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 14px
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

        .field[readonly] {
            background: #f1eee9;
            color: #6f6578
        }

        .tools .sbox {
            flex: 1 1 280px;
            position: relative
        }

        .tools .sbox i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #a29589;
            font-size: 11px
        }

        .tools .sbox .field {
            padding-left: 32px;
            background: #fff
        }

        .tools select.field {
            flex: 0 0 190px;
            width: 190px;
            background: #fff
        }

        .table-wrap {
            overflow-x: auto;
            border-radius: 11px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 980px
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

        .kode {
            font-weight: 800;
            color: var(--purple);
            font-size: 10px
        }

        .nm {
            font-family: 'Playfair Display', serif;
            font-size: 13px;
            font-weight: 700;
            color: #35256f;
            margin-top: 4px
        }

        .muted {
            font-size: 9px;
            color: var(--muted);
            line-height: 1.5;
            margin-top: 3px
        }

        .qty {
            display: inline-block;
            background: #f3efe9;
            border-radius: 8px;
            padding: 7px 11px;
            font-weight: 800;
            color: #35256f;
            font-size: 10px
        }

        .money {
            font-weight: 800;
            color: #35256f;
            font-size: 11px;
            white-space: nowrap
        }

        .cond {
            max-width: 220px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap
        }

        .b-rusak {
            background: #ffe0dd;
            color: #c33737
        }

        .b-exp {
            background: #fff0b7;
            color: #6e540c
        }

        .b-wait {
            background: #fff0b7;
            color: #6e540c;
            white-space: normal;
            text-align: center
        }

        .b-done {
            background: #d9f5e9;
            color: #08764e;
            white-space: normal;
            text-align: center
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

        .ico.btn-putuskan {
            background: var(--purple);
            color: #fff;
            width: auto;
            height: 20px;
            min-height: 20px;
            padding: 0 10px;
            font-size: 9px;
            line-height: 1;
            font-weight: 800;
            gap: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            flex: 0 0 auto;
        }

        .empty {
            text-align: center;
            color: var(--muted);
            padding: 36px 15px
        }

        .empty i {
            font-size: 28px;
            color: #c7bfdc;
            margin-bottom: 8px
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

        /* DETAIL */
        .detail {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 18px
        }

        .detail-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap
        }

        .detail-head .t {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .detail-head .t>i {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--yellow);
            color: var(--purple);
            display: grid;
            place-items: center
        }

        .detail-head small {
            display: block;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .8px;
            color: #a27a1b;
            margin-bottom: 4px
        }

        .detail-head h2 {
            font-size: 19px
        }

        .pill {
            padding: 9px 14px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            background: #fff0b7;
            color: #6e540c
        }

        .pill.ok {
            background: #d9f5e9;
            color: #08764e
        }

        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1.25fr;
            gap: 16px;
            align-items: start
        }

        .box {
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 14px
        }

        .box-title {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .6px;
            color: #766957;
            margin-bottom: 12px
        }

        .kv {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px
        }

        .kv span {
            display: block;
            font-size: 9px;
            color: var(--muted);
            margin-bottom: 4px
        }

        .kv strong {
            font-size: 11px;
            color: #35256f
        }

        .kv .big {
            font-family: 'Playfair Display', serif;
            font-size: 15px
        }

        .report {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 14px;
            font-size: 10px;
            line-height: 1.8;
            color: #554c60;
            margin-top: 10px
        }

        .who-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 10px
        }

        .who-line .av {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #eee8ff;
            color: var(--purple);
            display: inline-grid;
            place-items: center;
            font-size: 9px;
            font-weight: 800;
            margin-right: 8px
        }

        .form-title {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: #35256f;
            margin: 2px 0 14px
        }

        .choice {
            display: flex;
            gap: 11px;
            align-items: flex-start;
            padding: 14px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 10px;
            margin-bottom: 9px;
            cursor: pointer
        }

        .choice:has(input:checked) {
            border-color: var(--purple);
            background: #f3f0fb
        }

        .choice input {
            margin-top: 3px
        }

        .choice strong {
            font-size: 12px;
            color: var(--purple)
        }

        .choice p {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.6;
            margin-top: 4px
        }

        .lbl {
            display: block;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .4px;
            color: #766957;
            margin: 14px 0 7px
        }

        textarea.field {
            min-height: 70px;
            resize: vertical
        }

        .verify {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            background: #fff9e8;
            border: 1px solid #f1dfa5;
            border-radius: 9px;
            padding: 12px;
            font-size: 10px;
            line-height: 1.6;
            color: #6e540c;
            margin-top: 12px
        }

        .verify input {
            margin-top: 3px
        }

        .detail-actions {
            display: grid;
            grid-template-columns: auto auto 1fr;
            gap: 8px;
            margin-top: 14px
        }

        /* FORM INPUT */
        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 18px
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 18px
        }

        .panel-head small {
            display: block;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .8px;
            color: #766957;
            margin-bottom: 4px
        }

        .panel-head h2 {
            font-size: 20px
        }

        .panel-head p {
            font-size: 10px;
            color: var(--muted);
            margin-top: 4px
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px
        }

        .form-grid .full {
            grid-column: 1/-1
        }

        .form-grid .lbl {
            margin-top: 0
        }

        .jml {
            display: grid;
            grid-template-columns: 1fr 110px;
            gap: 8px
        }

        .form-bottom {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 14px;
            align-items: end
        }

        .confirm {
            display: flex;
            gap: 10px;
            background: #fff0ef;
            border-radius: 9px;
            padding: 13px;
            font-size: 10px;
            line-height: 1.6;
            color: #a62d39
        }

        .form-btns {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 16px
        }

        /* 4 PILAR */
        .pilar {
            background: #efe5da;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 18px
        }

        .pilar h2 {
            font-size: 19px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px
        }

        .pilar h2 i {
            color: var(--purple)
        }

        .pilar-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px
        }

        .pilar-card {
            background: #fff;
            border-radius: 12px;
            padding: 16px
        }

        .pilar-card h4 {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 800;
            color: var(--purple);
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 9px
        }

        .pilar-card p {
            color: #786c7d;
            font-size: 10px;
            line-height: 1.7
        }

        .footer {
            text-align: center;
            padding: 10px;
            color: var(--muted);
            font-size: 10px
        }

        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .detail-grid {
                grid-template-columns: 1fr
            }

            .pilar-grid {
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

            .sop-grid {
                grid-template-columns: 1fr
            }

            .form-grid {
                grid-template-columns: 1fr 1fr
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
            .pilar-grid,
            .form-bottom,
            .kv {
                grid-template-columns: 1fr
            }

            .page-head {
                display: block
            }

            .actions {
                margin-top: 12px;
                min-width: 0
            }

            .content {
                padding: 16px 11px
            }

            .detail-actions {
                grid-template-columns: 1fr
            }
        }

        @media print {

            .sidebar,
            .topbar,
            .actions,
            .tools,
            .pager,
            .tabs,
            .sync,
            .row-actions,
            #formTemuan,
            .pilar,
            .detail-actions,
            .footer {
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

<body>

    <!-- ===== SIDEBAR (sama dengan Utang Pelanggan) ===== -->
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon"><img src="<?= base_url('assets/images/logo/Logo Grosir Bu Dewi Berwarna-warni.png') ?>" alt="Logo Grosir Bu Dewi"></div>
            <div>GROSIR BU DEWI<small>● OWNER CONSOLE</small></div>
            <i class="fa-solid fa-angles-left"></i>
        </div>

        <div class="menu-title">MENU UTAMA TOKO</div>
        <nav class="nav">
            <?php foreach ($menu as $m): ?>
                <a href="<?= base_url($m[2]) ?>" class="<?= $m[2] === $menuAktif ? 'active' : '' ?>">
                    <i class="fa-solid <?= $m[1] ?>"></i> <?= esc($m[0]) ?>
                    <?php if ($m[3]): ?><span class="badge-menu <?= $m[4] ?>"><?= esc($m[3]) ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="menu-title" style="margin-top:8px">HAK AKSES & PENGATURAN</div>
        <nav class="nav">
            <a href="<?= base_url('pemilik/karyawan') ?>"><i class="fa-solid fa-user-gear"></i> Manajemen Karyawan</a>
            <a href="<?= base_url('pemilik/pengaturan-toko') ?>"><i class="fa-solid fa-gear"></i> Pengaturan Toko</a>
        </nav>

        <div class="profile-sidebar">
            <div class="profile-item">
                <img src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>" alt="Foto profil Bu Dewi" class="profile-photo"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">
                <span style="display:none;width:38px;height:38px;border-radius:50%;background:var(--yellow);color:var(--purple);place-items:center;font-size:11px;font-weight:800;flex-shrink:0;">BD</span>
                <span class="profile-info">
                    <b><?= esc($namaPemilik) ?></b>
                    <p><small>Pemilik</small></p>
                </span>
                <a href="<?= base_url('logout') ?>" class="logout-ico" title="Keluar"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </div>
    </aside>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Barang Rusak & Kadaluwarsa</b>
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
                    <h1>Barang Rusak & Kedaluwarsa</h1>
                    <div class="subtitle">Catat, pantau, dan verifikasi barang sembako dan kebutuhan pokok yang tidak layak jual akibat cacat kemasan, kontaminasi, pecah fisik, atau kedaluwarsa. Eksekusi penanganan resmi sesuai otorisasi Owner.</div>
                </div>
                <div class="actions">
                    <a href="#formTemuan" class="btn btn-primary"><i class="fa-solid fa-circle-plus"></i> + Catat Barang Afkir / Rusak</a>
                    <?php if ($detail): ?>
                        <a href="<?= site_url('pemilik/barang-rusak/cetak/' . $detail['id_kerusakan']) ?>"
                            target="_blank"
                            class="btn btn-light">
                            <i class="fa-solid fa-file-lines"></i> Berita Acara Pemusnahan (BAP)
                        </a>
                    <?php else: ?>
                        <a href="#daftarTemuan"
                            class="btn btn-light"
                            onclick="alert('Pilih detail kasus terlebih dahulu untuk mencetak Berita Acara.')">
                            <i class="fa-solid fa-file-lines"></i> Berita Acara Pemusnahan (BAP)
                        </a>
                    <?php endif; ?>

                    <a href="<?= site_url('pemilik/barang-rusak/ekspor' . ($filter !== '' ? '?status=' . urlencode($filter) : '')) ?>"
                        target="_blank"
                        class="btn btn-yellow">
                        <i class="fa-solid fa-download"></i> Ekspor Laporan Kerugian PDF
                    </a>
                </div>
            </div>

            <?php if ($msg = session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= esc($msg) ?></div>
            <?php endif; ?>

            <!-- ===== STATISTIK ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">KERUSAKAN FISIK <span class="stat-icon"><i class="fa-regular fa-image"></i></span></div>
                    <div class="stat-value"><?= $jmlRusak ?> <small>Kasus</small></div>
                    <div class="stat-foot"><span>Temuan barang rusak</span><?php if ($tanpaFilter): ?><b><?= $formatRupiah($rugiRusak) ?></b><?php endif; ?></div>
                </div>
                <div class="stat">
                    <div class="stat-top">KEDALUWARSA <span class="stat-icon"><i class="fa-solid fa-calendar-xmark"></i></span></div>
                    <div class="stat-value"><?= $jmlExp ?> <small>Kasus</small></div>
                    <div class="stat-foot"><span>Temuan barang kedaluwarsa</span><?php if ($tanpaFilter): ?><b><?= $formatRupiah($rugiExp) ?></b><?php endif; ?></div>
                </div>
                <div class="stat">
                    <div class="stat-top">OTORISASI TERTUNDA <span class="stat-icon"><i class="fa-solid fa-hourglass-half"></i></span></div>
                    <div class="stat-value"><?= $jmlTunggu ?> <small>Kasus Afkir</small></div>
                    <div class="stat-foot"><span>Menunggu keputusan Owner</span><?php if ($jmlTunggu > 0): ?><b style="color:var(--red)">● Prioritas</b><?php endif; ?></div>
                </div>
                <div class="stat loss">
                    <div class="stat-top">TOTAL KERUGIAN AKHIR <span class="stat-icon"><i class="fa-solid fa-wallet"></i></span></div>
                    <div class="stat-value"><?= $formatRupiah($totalRugi) ?></div>
                    <div class="stat-foot"><span>Estimasi nilai kerugian</span></div>
                </div>
            </section>

            <!-- ===== SOP ===== -->
            <section class="sop">
                <div class="sop-head">
                    <div class="sop-ico"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <small>STANDARD OPERATING PROCEDURE (SOP)</small>
                        <h2>STANDAR OPERASIONAL PEMISAHAN & PEMBUKUAN BARANG AFKIR GROSIR BU DEWI</h2>
                    </div>
                </div>
                <div class="sop-grid">
                    <div class="sop-card">
                        <h4><span class="num">1</span> Isolasi Fisik Segera</h4>
                        <p>Barang rusak atau lewat kedaluwarsa dipindahkan ke Palet Karantina / Rak Khusus Afkir di sudut gudang belakang agar tidak terambil staf kasir atau tercampur pesanan pelanggan.</p>
                    </div>
                    <div class="sop-card">
                        <h4><span class="num">2</span> Dilarang Dijual Kembali</h4>
                        <p>Dilarang keras mendiskon, memaketkan ulang, atau menjual barang afkir kepada pelanggan maupun mitra warung. Integritas mutu barang adalah prioritas nomor 1 demi keselamatan konsumen.</p>
                    </div>
                    <div class="sop-card">
                        <h4><span class="num">3</span> Pemotongan Stok Otorisasi Owner</h4>
                        <p>Keputusan pemusnahan, penggunaan internal, atau retur supplier dicatat dan diverifikasi oleh Owner. Stok baru dipotong setelah keputusan Owner ditetapkan.</p>
                    </div>
                </div>
            </section>

            <!-- ===== DAFTAR KASUS ===== -->
            <section class="list-panel" id="daftarTemuan">
                <div class="tabs">
                    <?php foreach ($tabs as $key => $t): ?>
                        <a class="tab <?= $filter === $key ? 'active' : '' ?>" href="<?= $urlTab($key) ?>"><?= esc($t[0]) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="sync">Sinkronisasi Stok: <span>Real-time Database</span></div>

                <div class="tools">
                    <div class="sbox"><i class="fa-solid fa-magnifying-glass"></i><input id="searchTemuan" class="field" placeholder="Cari kode kasus, kode barang, nama barang, atau jenis temuan..."></div>
                    <select id="lokasiFilter" class="field">
                        <option value="">Semua Lokasi Asal</option>
                        <option value="Toko">Toko</option>
                        <option value="Gudang">Gudang</option>
                    </select>
                    <a class="btn btn-light" href="<?= site_url('pemilik/barang-rusak') ?>" title="Reset Filter"><i class="fa-solid fa-filter-circle-xmark"></i></a>
                </div>

                <div class="table-wrap">
                    <table id="tableTemuan">
                        <thead>
                            <tr>
                                <th>Kode Kasus & Komoditas</th>
                                <th>Kategori</th>
                                <th>Jumlah & Satuan</th>
                                <th>Lokasi Temuan</th>
                                <th>Tgl. Catat</th>
                                <th>Kondisi Kerusakan Fisik</th>
                                <th class="r">Nilai Kerugian</th>
                                <th>Status Keputusan</th>
                                <th>Aksi Owner</th>
                            </tr>
                        </thead>
                        <tbody id="daftarTemuanBody">
                            <?php if (!empty($temuan)): ?>
                                <?php foreach ($temuan as $item): ?>
                                    <?php
                                    $statusKeputusan = trim($item['tindakan'] ?? '');

                                    if ($statusKeputusan === '') {
                                        $statusKeputusan = 'Menunggu Keputusan Owner';
                                    }

                                    // Normalisasi jenis agar nilai rusak/Rusak tetap terbaca sama.
                                    $jenisTemuan = strtolower(trim((string) ($item['jenis'] ?? '')));
                                    $isRusak = in_array($jenisTemuan, ['rusak', 'barang rusak', 'kerusakan fisik'], true);
                                    $isKedaluwarsa = in_array($jenisTemuan, ['kedaluwarsa', 'kadaluarsa', 'expired', 'barang kedaluwarsa'], true);

                                    $menunggu = ($statusKeputusan === 'Menunggu Keputusan Owner');
                                    $terpilih = $detail && (string) $detail['id_kerusakan'] === (string) $item['id_kerusakan'];
                                    ?>
                                    <tr class="temuan-row <?= $terpilih ? 'selected' : '' ?>"
                                        data-search="<?= esc(strtolower($kodeKasus($item['id_kerusakan']) . ' ' . ($item['kode_barang'] ?? '') . ' ' . ($item['nama_barang'] ?? '') . ' ' . $item['jenis'] . ' ' . $statusKeputusan), 'attr') ?>"
                                        data-lokasi="<?= esc($item['lokasi'], 'attr') ?>">
                                        <td>
                                            <div class="kode"><?= $kodeKasus($item['id_kerusakan']) ?></div>
                                            <div class="nm"><?= esc($item['nama_barang']) ?></div>
                                            <div class="muted">SKU: <?= esc($item['kode_barang']) ?></div>
                                        </td>
                                        <td>
                                            <?php if ($isRusak): ?>
                                                <span class="badge b-rusak">Kerusakan Fisik</span>
                                            <?php elseif ($isKedaluwarsa): ?>
                                                <span class="badge b-exp">Kedaluwarsa</span>
                                            <?php else: ?>
                                                <span class="badge"><?= esc($item['jenis'] ?? '-') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="qty"><?= esc($item['jumlah']) ?> <?= esc($item['singkatan'] ?? '') ?></span></td>
                                        <td><?= esc($item['lokasi']) ?></td>
                                        <td><?= !empty($item['tanggal_catat']) ? date('d M Y', strtotime($item['tanggal_catat'])) : '-' ?></td>
                                        <td>
                                            <div class="cond"><?= esc($item['catatan'] ?? '-') ?: '-' ?></div>
                                        </td>
                                        <td class="r"><span class="money"><?= $formatRupiah($item['nilai_kerugian']) ?></span></td>
                                        <td><span class="badge <?= $menunggu ? 'b-wait' : 'b-done' ?>"><?= esc($statusKeputusan) ?></span></td>
                                        <td>
                                            <div class="row-actions">
                                                <?php if ($menunggu): ?>
                                                    <a class="ico btn-putuskan" href="<?= site_url('pemilik/barang-rusak?detail=' . $item['id_kerusakan']) ?>#detailTemuan">Putuskan</a>
                                                <?php else: ?>
                                                    <a class="ico" title="Lihat Detail" href="<?= site_url('pemilik/barang-rusak?detail=' . $item['id_kerusakan']) ?>#detailTemuan"><i class="fa-solid fa-eye"></i></a>
                                                <?php endif; ?>
                                                <a class="ico" title="Cetak BAP" target="_blank" href="<?= site_url('pemilik/barang-rusak/cetak/' . $item['id_kerusakan']) ?>"><i class="fa-solid fa-print"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="barisKosong" style="display:none">
                                    <td colspan="9" class="empty">Tidak ada temuan yang cocok.</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="empty"><i class="fa-solid fa-box-open"></i>
                                        <p>Belum ada data barang rusak atau kedaluwarsa.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="infoHalaman">Menampilkan 0 catatan barang afkir</div>
                    <div class="pager" id="pager"></div>
                </div>
            </section>

            <!-- ===== DETAIL & KEPUTUSAN OWNER ===== -->
            <?php if ($detail): ?>
                <?php $statusDetail = trim($detail['tindakan'] ?? ''); ?>
                <?php if ($statusDetail === '') $statusDetail = 'Menunggu Keputusan Owner'; ?>
                <?php $detMenunggu = ($statusDetail === 'Menunggu Keputusan Owner'); ?>
                <section class="detail" id="detailTemuan">
                    <div class="detail-head">
                        <div class="t">
                            <i class="fa-solid fa-magnifying-glass-chart"></i>
                            <div>
                                <small>INVESTIGASI & EKSEKUSI PENANGANAN BARANG AFKIR</small>
                                <h2>Kasus Terpilih: <?= $kodeKasus($detail['id_kerusakan']) ?> (<?= esc($detail['nama_barang']) ?>)</h2>
                            </div>
                        </div>
                        <span class="pill <?= $detMenunggu ? '' : 'ok' ?>">
                            <?= $detMenunggu ? 'Status: Menunggu Keputusan Owner (Saldo Stok Belum Terpotong)' : 'Status: ' . esc($statusDetail) ?>
                        </span>
                    </div>

                    <div class="detail-grid">
                        <div>
                            <div class="box">
                                <div class="box-title">DATA BARANG & FINANSIAL</div>
                                <div class="kv">
                                    <div><span>Nama Komoditas</span><strong class="big"><?= esc($detail['nama_barang']) ?></strong></div>
                                    <div><span>Kode SKU</span><strong><?= esc($detail['kode_barang']) ?></strong></div>
                                    <div><span>Volume Terdampak</span><strong><?= esc($detail['jumlah']) ?> <?= esc($detail['singkatan'] ?? '') ?></strong></div>
                                    <div><span>Lokasi Penyimpanan Asal</span><strong><?= esc($detail['lokasi']) ?></strong></div>
                                    <div><span>Jenis Temuan</span><strong><?= $detail['jenis'] === 'Rusak' ? 'Kerusakan Fisik' : 'Kedaluwarsa' ?></strong></div>
                                    <div><span>Estimasi Nilai Rugi</span><strong class="big"><?= $formatRupiah($detail['nilai_kerugian']) ?></strong></div>
                                </div>
                            </div>

                            <div class="box">
                                <div class="who-line">
                                    <div class="box-title" style="margin:0">KRONOLOGI LAPANGAN</div>
                                    <span>Laporan: <?= !empty($detail['tanggal_catat']) ? date('d M Y', strtotime($detail['tanggal_catat'])) : '-' ?></span>
                                </div>
                                <div class="who-line" style="margin-top:12px;justify-content:flex-start">
                                    <span class="av"><?= esc(mb_strtoupper(mb_substr($detail['nama_lengkap'] ?? '-', 0, 2))) ?></span>
                                    <strong style="color:#35256f"><?= esc($detail['nama_lengkap'] ?? '-') ?></strong>
                                </div>
                                <div class="report"><?= nl2br(esc($detail['catatan'] ?? '-')) ?: '-' ?></div>
                            </div>
                        </div>

                        <div class="box" style="background:#fff;margin:0">
                            <div class="box-title">FORMULIR KEPUTUSAN OTORISASI</div>
                            <div class="form-title">Tindakan Penanganan Resmi oleh Bu Dewi</div>

                            <?php if ($detMenunggu): ?>
                                <form method="post" action="<?= site_url('pemilik/barang-rusak/keputusan/' . $detail['id_kerusakan']) ?>"
                                    onsubmit="return confirm('Yakin memproses keputusan? Sistem akan mengurangi stok dan mencatat mutasi keluar.')">
                                    <?= csrf_field() ?>

                                    <label class="choice">
                                        <input type="radio" name="tindakan" value="Pemusnahan Fisik" required>
                                        <div><strong>Pemusnahan Fisik Total (Dibuang / Hancurkan)</strong>
                                            <p>Untuk komoditas terkontaminasi zat berbahaya, berjamur, atau kedaluwarsa busuk. Barang dikeluarkan dari stok.</p>
                                        </div>
                                    </label>
                                    <label class="choice">
                                        <input type="radio" name="tindakan" value="Digunakan Internal" required>
                                        <div><strong>Digunakan Internal / Dapur Toko (Bu Dewi & Karyawan)</strong>
                                            <p>Barang dialihkan untuk penggunaan internal toko, bukan untuk dijual.</p>
                                        </div>
                                    </label>
                                    <label class="choice">
                                        <input type="radio" name="tindakan" value="Retur Supplier" required>
                                        <div><strong>Klaim Penggantian Supplier (Retur Eksternal)</strong>
                                            <p>Barang dikeluarkan dari stok toko untuk proses pengembalian kepada supplier.</p>
                                        </div>
                                    </label>

                                    <label class="lbl">INSTRUKSI & CATATAN KHUSUS BU DEWI</label>
                                    <textarea class="field" name="catatan" placeholder="Tuliskan alasan atau catatan keputusan..."></textarea>

                                    <label class="verify">
                                        <input type="checkbox" required>
                                        <span><b>Otorisasi Pengurangan Stok Otomatis:</b> Saya selaku Pemilik (Owner) telah memeriksa kondisi fisik dan menyetujui penanganan ini. Dengan mencentang ini, saldo stok persediaan <b><?= esc($detail['kode_barang']) ?></b> akan dipotong sebanyak <b><?= esc($detail['jumlah']) ?> <?= esc($detail['singkatan'] ?? '') ?></b> secara permanen pada buku stok.</span>
                                    </label>

                                    <div class="detail-actions">
                                        <a class="btn btn-light" href="<?= site_url('pemilik/barang-rusak') ?>">Tunda / Cek Fisik Ulang</a>
                                        <a class="btn btn-soft" target="_blank" href="<?= site_url('pemilik/barang-rusak/cetak/' . $detail['id_kerusakan']) ?>"><i class="fa-solid fa-print"></i> Cetak Draft BAP</a>
                                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-circle-check"></i> Konfirmasi & Eksekusi Potong Stok (<?= $formatRupiah($detail['nilai_kerugian']) ?>)</button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="verify" style="background:#e7f7ee;border-color:#bfe7d0;color:#16734e">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Keputusan sudah diproses: <b><?= esc($statusDetail) ?></b>.</span>
                                </div>
                                <div class="detail-actions">
                                    <a class="btn btn-light" href="<?= site_url('pemilik/barang-rusak') ?>">Tutup</a>
                                    <a class="btn btn-soft" target="_blank" href="<?= site_url('pemilik/barang-rusak/cetak/' . $detail['id_kerusakan']) ?>"><i class="fa-solid fa-print"></i> Cetak BAP</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- ===== FORM INPUT ===== -->
            <section class="panel" id="formTemuan">
                <div class="panel-head">
                    <div>
                        <small>INPUT INVENTARIS GUDANG</small>
                        <h2>Formulir Input Kasus Barang Rusak & Kedaluwarsa Baru</h2>
                        <p>Catat temuan fisik barang rusak atau lewat masa kedaluwarsa sebelum dilakukan investigasi penanganan oleh Bu Dewi.</p>
                    </div>
                    <span class="badge b-exp"><i class="fa-solid fa-pen"></i> Mode Registrasi Awal</span>
                </div>

                <form method="post" action="<?= site_url('pemilik/barang-rusak/simpan') ?>" id="formTemuanData">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div>
                            <label class="lbl">PILIH KOMODITAS BARANG *</label>

                            <select name="id_barang" id="idBarang" class="field" required>
                                <option value="">Pilih komoditas barang</option>

                                <?php foreach ($barang as $br): ?>
                                    <option
                                        value="<?= (int) $br['id_barang'] ?>"
                                        data-satuan="<?= esc($br['singkatan'] ?? $br['nama_satuan'] ?? '', 'attr') ?>"
                                        data-harga="<?= (float) ($br['harga_jual'] ?? 0) ?>"
                                        data-exp="<?= esc($br['tanggal_kedaluwarsa'] ?? '', 'attr') ?>">
                                        <?= esc($br['kode_barang'] ?? '') ?>
                                        -
                                        <?= esc($br['nama_barang'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        </div>
                        <div>
                            <label class="lbl">KATEGORI MASALAH / JENIS AFKIR *</label>
                            <select name="jenis" id="jenisAfkir" class="field" required>
                                <option value="">Pilih jenis temuan</option>
                                <option value="Rusak">Kemasan Rusak / Pecah / Bocor / Sobek</option>
                                <option value="Kedaluwarsa">Kedaluwarsa</option>
                            </select>
                        </div>

                        <div>
                            <label class="lbl">JUMLAH BARANG & SATUAN *</label>

                            <div class="jml">
                                <input
                                    class="field"
                                    type="number"
                                    name="jumlah"
                                    id="jumlahBarang"
                                    min="0.001"
                                    step="0.001"
                                    placeholder="Contoh: 5"
                                    required>

                                <input
                                    class="field"
                                    type="text"
                                    id="satuanBarang"
                                    readonly
                                    placeholder="Satuan">
                            </div>
                        </div>

                        <div>
                            <label class="lbl">LOKASI TEMUAN AWAL *</label>
                            <select name="lokasi" class="field" required>
                                <option value="">Pilih lokasi</option>
                                <option value="Toko">Rak Toko</option>
                                <option value="Gudang">Gudang</option>
                            </select>
                        </div>
                        <div>
                            <label class="lbl">TANGGAL PENCATATAN *</label>
                            <input class="field" type="date" name="tanggal_catat" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div>
                            <label class="lbl">ESTIMASI NILAI KERUGIAN (RP)</label>

                            <input
                                class="field"
                                type="text"
                                id="nilaiKerugian"
                                value="Rp 0"
                                readonly>

                            <small style="color:#a29589">
                                Perhitungan otomatis: harga jual × jumlah barang.
                                Nilai ini tidak disimpan ke database.
                            </small>
                        </div>

                        <div class="full" id="rowExp" style="display:none">
                            <label class="lbl">TANGGAL KEDALUWARSA (PADA KEMASAN)</label>

                            <input
                                class="field"
                                type="date"
                                id="tglExp"
                                readonly
                                style="max-width:280px">
                        </div>

                        <div class="full" id="rowExp" style="display:none">
                            <label class="lbl">TANGGAL KEDALUWARSA (PADA KEMASAN)</label>
                            <input
                                class="field"
                                type="date"
                                id="tglExp"
                                readonly
                                style="max-width:280px">
                        </div>
                        <div class="full">
                            <label class="lbl">KRONOLOGI LENGKAP KERUSAKAN / ALASAN AFKIR</label>
                            <textarea class="field" name="catatan" id="catatan" placeholder="Tuliskan secara objektif: bagaimana kerusakan terjadi, kondisi fisik kemasan, apakah ada cairan merembes, dan tindakan awal yang sudah dilakukan staf lapangan..."></textarea>
                        </div>
                    </div>

                    <div class="form-bottom">
                        <div>
                            <label class="lbl" style="margin-top:0">PETUGAS YANG MELAPORKAN *</label>
                            <input class="field" type="text" readonly value="<?= esc($namaPemilik) ?>">
                        </div>
                        <div class="confirm">
                            <i class="fa-solid fa-square-exclamation"></i>
                            <span><b>Konfirmasi Karantina:</b> Fisik barang telah dipindahkan ke Palet Karantina Gudang Belakang dan <b>DILARANG DIJUAL / DITAWARKAN</b> kepada pelanggan. Pencatatan ini belum mengurangi stok; pengurangan dilakukan setelah keputusan Owner.</span>
                        </div>
                    </div>

                    <div class="form-btns">
                        <button type="reset" class="btn btn-soft">Reset Formulir</button>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Catatan Temuan Barang Afkir</button>
                    </div>
                </form>
            </section>

            <!-- ===== 4 PILAR ===== -->
            <section class="pilar">
                <h2><i class="fa-solid fa-shield-halved"></i> 4 Pilar Pengendalian Mutu & Integritas Stok Grosir Bu Dewi</h2>
                <div class="pilar-grid">
                    <div class="pilar-card">
                        <h4><span class="num">01</span> Isolasi Karantina Seketika</h4>
                        <p>Pindahkan langsung dari rak jual ke rak karantina berlabel merah dalam tempo &lt;15 menit saat cacat ditemukan.</p>
                    </div>
                    <div class="pilar-card">
                        <h4><span class="num">02</span> Nol Toleransi Penjualan</h4>
                        <p>Haram menjual barang kedaluwarsa atau kemasan rusak demi reputasi nama baik toko.</p>
                    </div>
                    <div class="pilar-card">
                        <h4><span class="num">03</span> Audit Otorisasi Owner</h4>
                        <p>Stok fisik dan pembukuan hanya dipotong setelah ada otorisasi formal tertulis dan verifikasi dari Bu Dewi.</p>
                    </div>
                    <div class="pilar-card">
                        <h4><span class="num">04</span> Transparansi Rugi Buku</h4>
                        <p>Seluruh biaya kerugian afkir dibukukan jujur pada pos Biaya Kerusakan Barang, tidak disembunyikan dari neraca.</p>
                    </div>
                </div>
            </section>

            <footer class="footer">© <?= date('Y') ?> Grosir Bu Dewi · Sistem Manajemen Persediaan</footer>
        </div>
    </main>

    <script>
        // ===== FILTER + PAGINASI (sisi browser, dari data yang sama) =====
        const searchTemuan = document.getElementById('searchTemuan');
        const lokasiFilter = document.getElementById('lokasiFilter');
        const barisKosong = document.getElementById('barisKosong');
        const pager = document.getElementById('pager');
        const infoHalaman = document.getElementById('infoHalaman');
        let halaman = 1,
            perHalaman = 6;

        function terapkan() {
            const kw = (searchTemuan.value || '').toLowerCase();
            const lok = lokasiFilter.value;
            const rows = Array.from(document.querySelectorAll('.temuan-row'));
            const cocok = rows.filter(r => r.dataset.search.includes(kw) && (!lok || r.dataset.lokasi === lok));

            const jumlah = cocok.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rows.forEach(r => r.style.display = 'none');
            cocok.slice(awal, akhir).forEach(r => r.style.display = '');
            if (barisKosong) barisKosong.style.display = jumlah === 0 ? '' : 'none';

            if (infoHalaman) {
                infoHalaman.innerHTML = jumlah === 0 ? 'Menampilkan 0 catatan barang afkir' :
                    'Menampilkan <b>' + (awal + 1) + ' - ' + akhir + '</b> dari <b>' + jumlah + '</b> catatan barang afkir';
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

        if (searchTemuan) {
            searchTemuan.addEventListener('input', () => {
                halaman = 1;
                terapkan();
            });
            lokasiFilter.addEventListener('change', () => {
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

        // ===== FORM INPUT: satuan otomatis, tanggal kedaluwarsa =====
        const idBarang = document.getElementById('idBarang');
        const satuanBarang = document.getElementById('satuanBarang');
        const jenisAfkir = document.getElementById('jenisAfkir');
        const rowExp = document.getElementById('rowExp');
        const tglExp = document.getElementById('tglExp');
        const jumlahInput = document.querySelector('input[name="jumlah"]');
        const nilaiKerugian = document.getElementById('nilaiKerugian');

        function formatRupiah(nilai) {
            return 'Rp ' + Number(nilai || 0).toLocaleString('id-ID');
        }

        function hitungKerugian() {
            const option = idBarang.options[idBarang.selectedIndex];

            const harga = Number(option?.dataset.harga || 0);
            const jumlah = Number(jumlahInput.value || 0);

            nilaiKerugian.value = formatRupiah(harga * jumlah);
        }

        function isiDataBarang() {
            const option = idBarang.options[idBarang.selectedIndex];

            if (!option || !option.value) {
                satuanBarang.value = '';
                tglExp.value = '';
                nilaiKerugian.value = 'Rp 0';
                return;
            }

            satuanBarang.value = option.dataset.satuan || '';
            tglExp.value = option.dataset.exp || '';

            hitungKerugian();
        }

        function aturTanggalExp() {
            const kedaluwarsa = jenisAfkir.value === 'Kedaluwarsa';

            rowExp.style.display = kedaluwarsa ? '' : 'none';
        }

        idBarang.addEventListener('change', isiDataBarang);
        jumlahInput.addEventListener('input', hitungKerugian);
        jenisAfkir.addEventListener('change', aturTanggalExp);

        isiDataBarang();
        aturTanggalExp();

        <?php if ($detail): ?>
            document.getElementById('detailTemuan')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        <?php endif; ?>
    </script>
</body>

</html>