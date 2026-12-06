<?php
helper(['url', 'form']);

// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$toko      = $toko ?? [];
$pelanggan = $pelanggan ?? [];
$barang    = $barang ?? [];
$pesanan   = $pesanan ?? [];
$ringkasan = $ringkasan ?? [];
$detail    = $detail ?? null;
$filter    = $filter ?? '';

if (!function_exists('waRupiah')) {
    function waRupiah($n)
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }
}

if (!function_exists('waStatus')) {
    function waStatus($s)
    {
        return match ($s) {
            'Menunggu Konfirmasi' => 'waiting',
            'Sedang Diproses'     => 'process',
            'Siap Diambil'        => 'ready',
            'Selesai'             => 'done',
            'Dibatalkan'          => 'cancel',
            default               => 'waiting'
        };
    }
}

if (!function_exists('waTanggal')) {
    function waTanggal($date)
    {
        return $date ? date('d/m/Y H:i', strtotime($date)) : '-';
    }
}

if (!function_exists('waNomor')) {
    function waNomor($hp)
    {
        $n = preg_replace('/\D+/', '', (string) $hp);
        if ($n !== '' && $n[0] === '0') $n = '62' . substr($n, 1);
        return $n;
    }
}

if (!function_exists('waQty')) {
    function waQty($v)
    {
        $s = number_format((float) $v, 3, ',', '.');
        return rtrim(rtrim($s, '0'), ',');
    }
}

$jumlahPesanan = count($pesanan);
$namaPemilik   = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

$menungguWa = (int) ($ringkasan['menunggu'] ?? 0);
$bulanWa    = (int) ($ringkasan['bulan'] ?? 0);
$omzetWa    = (float) ($ringkasan['omzet'] ?? 0);
$rataWa     = $bulanWa > 0 ? $omzetWa / $bulanWa : 0;

// kolom petugas hanya tampil bila query controller menyediakannya
$kolomPetugas = null;
if (!empty($pesanan)) {
    foreach (['nama_petugas', 'nama_lengkap', 'petugas'] as $k) {
        if (array_key_exists($k, $pesanan[0])) {
            $kolomPetugas = $k;
            break;
        }
    }
}

// opsi filter pembayaran diambil dari data nyata
$opsiBayar = [];
foreach ($pesanan as $p) {
    $v = trim((string) ($p['status_pembayaran'] ?? ''));
    if ($v !== '') $opsiBayar[$v] = true;
}
$opsiBayar = array_keys($opsiBayar);
sort($opsiBayar);

// ---------- menu sidebar (sama dengan halaman Utang Pelanggan / Dashboard) ----------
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
    ['Pesanan WhatsApp', 'fa-comment-dots', 'pemilik/pesanan-whatsapp', $menungguWa > 0 ? $menungguWa . ' Chat' : '', 'b-teal'],
    ['Barang Rusak & Kadaluwarsa', 'fa-triangle-exclamation', 'pemilik/barang-rusak', '', ''],
    ['Retur Barang', 'fa-rotate-left', 'pemilik/retur', '', ''],
    ['Stok Opname', 'fa-clipboard-check', 'pemilik/stok-opname', '', ''],
    ['Laporan Bisnis', 'fa-chart-column', 'pemilik/laporan', '', '']
];
$menuAktif = 'pemilik/pesanan-whatsapp';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan WhatsApp | Grosir Bu Dewi</title>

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

        /* ===== SIDEBAR ===== */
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
            border-radius: 20px;
            font-size: 10px;
            color: var(--muted)
        }

        .search input {
            border: 0;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: 10px;
            color: var(--ink)
        }

        .bell {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            color: #7a6f86;
            position: relative
        }

        .bell .dot-r {
            position: absolute;
            top: 6px;
            right: 8px;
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

        .who .fb {
            display: none;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--yellow);
            color: var(--purple);
            place-items: center;
            font-size: 10px;
            font-weight: 800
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

        /* ===== HEAD ===== */
        .page-head {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            flex-wrap: wrap;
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
            width: 100%;
            max-width: none;
            gap: 10px;
            flex-wrap: nowrap;
            justify-content: flex-start;
            align-items: center;
        }

        .actions .btn {
            flex: 0 0 auto;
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

        .btn-green {
            background: #e2f3e9;
            color: #176b47
        }

        .btn-red {
            background: #fde8e8;
            color: #b33340
        }

        .btn-small {
            padding: 7px 11px;
            font-size: 9px
        }

        .alert {
            padding: 12px 15px;
            border-radius: 9px;
            margin-bottom: 14px;
            font-size: 11px;
            font-weight: 700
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
            min-height: 112px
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
            background: #fff0ed;
            color: #d84d43
        }

        .stat:nth-child(3) .stat-icon {
            background: #fff5d9;
            color: #c99417
        }

        .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: #39266f;
            margin-top: 12px
        }

        .stat-value.red {
            color: #c94444
        }

        .stat-desc {
            font-size: 9px;
            color: var(--muted);
            margin-top: 6px;
            line-height: 1.5
        }

        /* ===== BANNER ===== */
        .policy {
            background: linear-gradient(110deg, #30216f, #4b3693);
            border-radius: 14px;
            padding: 22px 24px;
            color: #fff;
            margin-bottom: 18px
        }

        .policy-top {
            display: flex;
            gap: 14px;
            align-items: center;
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

        .policy small {
            color: var(--yellow);
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 1px
        }

        .policy h2 {
            color: #fff;
            font-size: 19px;
            margin-top: 4px
        }

        .policy .tag {
            margin-left: auto;
            font-size: 8px;
            font-weight: 800;
            background: #ffffff1f;
            border: 1px solid #ffffff30;
            padding: 7px 12px;
            border-radius: 9px;
            color: #ddd6ef;
            text-align: center
        }

        .policy-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px
        }

        .policy-step strong {
            font-size: 12px;
            color: #fff;
            display: block
        }

        .policy-step p {
            font-size: 10px;
            color: #ddd6ef;
            line-height: 1.7;
            margin-top: 8px
        }

        /* ===== PANEL ===== */
        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px;
            min-width: 0
        }

        .list-panel {
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px;
            min-width: 0
        }

        .tabs {
            display: flex;
            gap: 4px;
            background: #f6f2ec;
            padding: 4px;
            border-radius: 9px;
            flex-wrap: wrap;
            margin-bottom: 14px
        }

        .tab {
            padding: 9px 14px;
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

        .toolbar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap
        }

        .tool-input {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #fcf9f6;
            border: 1px solid var(--border);
            padding: 10px 12px;
            border-radius: 8px;
            flex: 1;
            min-width: 220px
        }

        .tool-input input {
            border: 0;
            outline: 0;
            background: transparent;
            width: 100%;
            font-size: 10px;
            color: var(--purple)
        }

        .field,
        .tool-select {
            border: 1px solid var(--border);
            background: #fcf9f6;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 10px;
            color: var(--purple);
            outline: none;
            width: 100%
        }

        .tool-select {
            width: auto;
            min-width: 170px
        }

        .field:focus,
        .tool-select:focus {
            border-color: var(--purple2);
            box-shadow: 0 0 0 3px #49358e15
        }

        .field[readonly] {
            background: #f1eee9;
            color: #6f6578
        }

        /* ===== TABEL ===== */
        .table-wrap {
            overflow-x: auto;
            border-radius: 11px;
            margin-top: 14px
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

        .code {
            font-weight: 800;
            color: var(--purple);
            line-height: 1.5
        }

        .customer {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 13px;
            color: #35256f
        }

        .muted {
            color: var(--muted);
            font-size: 9px;
            margin-top: 4px;
            line-height: 1.5
        }

        .amount {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 14px;
            color: #35256f;
            white-space: nowrap
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap
        }

        .waiting {
            background: #fff0b7;
            color: #6e540c
        }

        .process {
            background: #eae7ff;
            color: #514092
        }

        .ready {
            background: #fff0b7;
            color: #6e540c
        }

        .done {
            background: #ece8e1;
            color: #5c4d3c
        }

        .cancel {
            background: #ffe0dd;
            color: #c33737
        }

        .pay {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 800;
            background: #f3efe9;
            color: #5c4d3c
        }

        tr.is-cancel td:not(:last-child) {
            opacity: .75
        }

        tr.is-cancel .items {
            text-decoration: line-through
        }

        .row-btn {
            display: inline-block;
            padding: 9px 12px;
            border-radius: 7px;
            font-size: 9px;
            font-weight: 800;
            text-align: center;
            background: #f3efe9;
            color: var(--purple)
        }

        .row-btn.main {
            background: var(--purple);
            color: #fff
        }

        .row-btn.gold {
            background: var(--yellow);
            color: var(--purple)
        }

        .empty {
            text-align: center;
            padding: 36px 15px;
            color: var(--muted)
        }

        .empty i {
            font-size: 28px;
            color: #c7bfdc;
            margin-bottom: 10px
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
        .detail-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
            flex-wrap: wrap
        }

        .detail-title {
            display: flex;
            align-items: center;
            gap: 14px
        }

        .detail-ico {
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

        .detail-title h2 {
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap
        }

        .detail-layout {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 16px;
            align-items: start
        }

        .box {
            background: #fbf6ef;
            border: 1px solid #f1e8df;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 14px
        }

        .box:last-child {
            margin-bottom: 0
        }

        .box h3 {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            color: #35256f;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px
        }

        .cust-name {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            font-weight: 700;
            color: #35256f;
            margin: 4px 0 10px
        }

        .grid2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        .kv small {
            display: block;
            font-size: 8px;
            font-weight: 800;
            color: #927d68;
            letter-spacing: .4px;
            margin-bottom: 4px
        }

        .kv strong {
            font-size: 11px;
            color: #35256f
        }

        .quote {
            background: #fff9e8;
            border-left: 3px solid var(--yellow);
            border-radius: 9px;
            padding: 14px 16px;
            font-size: 11px;
            line-height: 1.8;
            color: #5c4d3c;
            font-style: italic
        }

        .quote small {
            display: block;
            font-style: normal;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: .5px;
            color: #6e540c;
            margin-bottom: 6px
        }

        .item-line {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #eee5dd
        }

        .item-line strong {
            font-family: 'Playfair Display', serif;
            font-size: 13px;
            color: #35256f
        }

        .sum-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 10px;
            color: #766957
        }

        .sum-row b {
            color: #35256f
        }

        .detail-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid #eee5dd;
            margin-top: 6px;
            font-weight: 800;
            color: #35256f
        }

        .detail-total strong {
            font-family: 'Playfair Display', serif;
            font-size: 20px
        }

        .pay-box {
            background: #fff9e8;
            border: 1px solid #f1dfa5;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 10px;
            color: #6e540c;
            line-height: 1.7
        }

        .pay-box small {
            display: block;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: .5px;
            margin-bottom: 4px
        }

        .pay-box strong {
            color: #35256f;
            font-size: 11px
        }

        .detail-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px
        }

        .detail-actions form {
            display: inline-flex
        }

        /* ===== FORM ===== */
        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 16px
        }

        .panel-head h2 {
            font-size: 20px
        }

        .panel-head p {
            font-size: 10px;
            color: var(--muted);
            margin-top: 5px
        }

        .tagchip {
            font-size: 8px;
            font-weight: 800;
            background: #f3efe9;
            color: #7a6c5c;
            padding: 6px 12px;
            border-radius: 7px;
            white-space: nowrap
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px
        }

        .fg label {
            display: block;
            font-size: 9px;
            font-weight: 800;
            color: #35256f;
            margin-bottom: 7px;
            letter-spacing: .2px
        }

        .fg textarea {
            min-height: 78px;
            resize: vertical
        }

        .full {
            grid-column: 1/-1
        }

        .items-box {
            background: #fbf6ef;
            border: 1px solid #f1e8df;
            border-radius: 12px;
            padding: 16px;
            margin-top: 18px
        }

        .items-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px
        }

        .items-head strong {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            color: #35256f
        }

        .items-head small {
            font-size: 9px;
            font-weight: 700;
            color: #927d68
        }

        .item-row {
            display: grid;
            grid-template-columns: 2.4fr .8fr 1fr 1fr 34px;
            gap: 10px;
            align-items: end;
            padding: 12px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 10px;
            margin-bottom: 8px
        }

        .item-row select,
        .item-row input {
            width: 100%;
            min-width: 0;
            border: 1px solid var(--border);
            padding: 10px;
            border-radius: 8px;
            font-size: 10px;
            background: #fcf9f6;
            color: var(--purple);
            outline: none
        }

        .item-label {
            font-size: 8px;
            color: #927d68;
            font-weight: 800;
            margin-bottom: 6px;
            letter-spacing: .3px
        }

        .remove {
            border: 0;
            background: transparent;
            color: #9a8fa3;
            height: 36px;
            border-radius: 7px
        }

        .remove:hover {
            background: #fde8e8;
            color: #b33340
        }

        .form-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff5dc;
            padding: 14px 16px;
            border-radius: 10px;
            margin-top: 12px;
            font-size: 11px;
            font-weight: 800;
            color: #35256f
        }

        .form-total strong {
            font-family: 'Playfair Display', serif;
            font-size: 20px
        }

        .verify {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            background: #fff9e8;
            border: 1px solid #f1dfa5;
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 10px;
            line-height: 1.6;
            color: #6e540c;
            margin-top: 14px
        }

        .form-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 16px;
            flex-wrap: wrap
        }

        /* ===== SOP ===== */
        .sop-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 14px
        }

        .sop-card {
            background: #fbf1e6;
            border-radius: 12px;
            padding: 18px;
            display: flex;
            flex-direction: column
        }

        .sop-number {
            color: #c3b7d7;
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700
        }

        .sop-card h4 {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 800;
            margin: 10px 0 8px
        }

        .sop-card p {
            color: #786c7d;
            font-size: 10px;
            line-height: 1.7;
            flex: 1
        }

        .sop-card .foot {
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #eadfd0;
            font-size: 9px;
            font-weight: 700;
            color: var(--purple);
            display: flex;
            gap: 7px;
            align-items: center
        }

        .footer {
            text-align: center;
            margin-top: 8px;
            line-height: 1.3;
            page-break-inside: avoid;
        }

        /* ===== PEMBAYARAN PESANAN ===== */
        .payment-panel {
            width: 100%;
            flex: 0 0 100%;
            min-width: 0;
            box-sizing: border-box;
            margin-top: 14px;
            padding: 20px;
            background: #fffaf3;
            border: 1px solid #eadfce;
            border-radius: 15px;
        }

        .payment-panel h3 { margin-bottom: 8px; }
        .payment-intro {
            color: #817568;
            font-size: 10px;
            line-height: 1.65;
            margin: 0 0 16px;
        }
        .payment-method-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            width: 100%;
            align-items: stretch;
        }
        .payment-method-card {
            min-width: 0;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 18px;
            background: #fff;
            border: 1px solid #e9e1d7;
            border-radius: 13px;
            box-shadow: 0 3px 12px rgba(48,33,111,.04);
        }
        .payment-method-head {
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .payment-method-icon {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            display: grid;
            place-items: center;
            border-radius: 11px;
            background: #f0ecff;
            color: #35256f;
            font-size: 17px;
        }
        .payment-method-card.qris-card .payment-method-icon {
            background: #fff4cf;
            color: #8b6810;
        }
        .payment-method-title {
            color: #35256f;
            font-size: 14px;
            font-weight: 800;
        }
        .payment-method-desc {
            margin-top: 3px;
            color: #8b8176;
            font-size: 9px;
            line-height: 1.55;
        }
        .payment-total {
            padding: 11px 13px;
            border-radius: 9px;
            background: #f8f5ff;
            color: #766b84;
            font-size: 9px;
        }
        .payment-total strong {
            display: block;
            margin-top: 3px;
            color: #35256f;
            font-size: 18px;
            font-family: 'Playfair Display', serif;
        }
        .payment-method-card .field {
            box-sizing: border-box;
            min-width: 0;
            width: 100%;
            min-height: 43px;
            font-size: 12px;
        }
        .payment-method-card .btn {
            box-sizing: border-box;
            width: 100%;
            min-height: 44px;
            padding: 12px 16px;
            font-size: 11px;
            border-radius: 9px;
            margin-top: auto;
        }
        .payment-change-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 9px;
            background: #f2f8f3;
            color: #526b59;
            font-size: 10px;
        }
        .payment-change-row strong { color: #176b47; font-size: 13px; }
        .qris-active-card {
            display: grid;
            grid-template-columns: minmax(180px, .8fr) minmax(0, 1.2fr);
            gap: 22px;
            align-items: center;
            padding: 18px;
            background: #fff;
            border: 1px solid #eadfce;
            border-radius: 13px;
        }
        .qris-image-wrap {
            padding: 12px;
            border: 1px solid #eee5da;
            border-radius: 12px;
            background: #fff;
            text-align: center;
        }
        .qris-image-wrap img {
            display: block;
            width: 100%;
            max-width: 230px;
            max-height: 250px;
            object-fit: contain;
            margin: 0 auto;
        }
        .qris-countdown {
            margin-top: 10px;
            text-align: center;
            color: #b33340;
            font-size: 18px;
            font-weight: 900;
        }
        .qris-upload-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-width: 0;
        }
        .qris-upload-form .field { padding: 11px; }
        .payment-notice {
            padding: 11px 13px;
            border-radius: 9px;
            background: #fff7df;
            border: 1px solid #f0dfad;
            color: #765c17;
            font-size: 10px;
            line-height: 1.6;
        }

        @media(max-width:800px) {
            .payment-method-grid { grid-template-columns: 1fr; }
            .qris-active-card { grid-template-columns: 1fr; }
        }
        @media(max-width:480px) {
            .payment-panel { padding: 13px; }
            .payment-method-card { padding: 14px; }
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .detail-layout {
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

            .policy-grid {
                grid-template-columns: 1fr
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
            .grid2 {
                grid-template-columns: 1fr
            }

            .page-head {
                display: block
            }

            .actions {
                margin-top: 12px;
                justify-content: flex-start;
                flex-wrap: wrap;
            }

            .content {
                padding: 16px 11px
            }

            .item-row {
                grid-template-columns: 1fr 1fr
            }
        }

        @media print {

            .sidebar,
            .topbar,
            .actions,
            .toolbar,
            .tabs,
            .pager,
            .detail-actions,
            #formPesanan,
            .footer,
            .row-btn {
                display: none !important
            }

            .main {
                margin: 0
            }

            body {
                background: #fff
            }
        }

        /* ===== KUNCI UKURAN TOMBOL AKSI PESANAN ===== */
        #orderTable {
            width: 100%;
            min-width: 1100px;
            table-layout: auto;
            height: auto !important;
        }

        #orderTable tbody tr.order-row {
            height: auto !important;
        }

        #orderTable tbody tr.order-row td {
            height: auto !important;
            padding: 15px 12px;
            vertical-align: middle;
            line-height: 1.4;
        }

        #orderTable tbody tr.order-row td:last-child {
            height: auto !important;
            vertical-align: middle !important;
            white-space: nowrap;
        }

        #orderTable tbody tr.order-row td:last-child .row-btn,
        #orderTable tbody tr.order-row td:last-child a.row-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex: 0 0 auto !important;
            width: auto !important;
            min-width: 0 !important;
            height: 36px !important;
            min-height: 36px !important;
            max-height: 36px !important;
            padding: 0 14px !important;
            margin: 0 !important;
            line-height: 1 !important;
            white-space: nowrap !important;
            box-sizing: border-box !important;
            vertical-align: middle !important;
        }

        #orderTable th:last-child,
        #orderTable td:last-child {
            min-width: 145px;
        }

        #orderTable .items {
            min-width: 150px;
        }
    </style>
</head>

<body><?php
$menuAktif = 'pemilik/pesanan-whatsapp';
echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]);
?>


    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Pesanan WhatsApp</b>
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
                    <h1>Pesanan WhatsApp</h1>
                    <div class="subtitle">
                        Pencatatan manual pesanan belanja sembako yang masuk melalui chat WhatsApp resmi toko.
                        Kelola pesanan, konfirmasi stok, persiapan barang, hingga penyelesaian pesanan.
                    </div>
                </div>

                <div class="actions">
                    <a href="#formPesanan" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Catat Pesanan WhatsApp Baru</a>
                    <button type="button" class="btn btn-yellow" onclick="kirimNotifikasi()"><i class="fa-brands fa-whatsapp"></i> Kirim Notifikasi WA</button>
                    <a href="<?= site_url('pemilik/pesanan-whatsapp/ekspor-rekap-harian') ?>"
                        class="btn btn-primary">
                        <i class="fa-solid fa-file-pdf"></i>
                        Ekspor Rekap Harian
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
                    <div class="stat-top">PESANAN HARI INI <span class="stat-icon"><i class="fa-solid fa-calendar-day"></i></span></div>
                    <div class="stat-value"><?= (int) ($ringkasan['hari_ini'] ?? 0) ?> Pesanan</div>
                    <div class="stat-desc">Pesanan WhatsApp tercatat hari ini</div>
                </div>

                <div class="stat">
                    <div class="stat-top">MENUNGGU DIPROSES <span class="stat-icon"><i class="fa-solid fa-clock"></i></span></div>
                    <div class="stat-value red"><?= $menungguWa ?> Pesanan</div>
                    <div class="stat-desc">Perlu konfirmasi</div>
                </div>

                <div class="stat">
                    <div class="stat-top">SIAP DIAMBIL <span class="stat-icon"><i class="fa-solid fa-box-open"></i></span></div>
                    <div class="stat-value"><?= (int) ($ringkasan['siap'] ?? 0) ?> Pesanan</div>
                    <div class="stat-desc">Menunggu pelanggan</div>
                </div>

                <div class="stat">
                    <div class="stat-top">TOTAL PESANAN<br>BULAN INI <span class="stat-icon"><i class="fa-solid fa-receipt"></i></span></div>
                    <div class="stat-value"><?= $bulanWa ?> Pesanan</div>
                    <div class="stat-desc"><?= waRupiah($omzetWa) ?><?= $bulanWa > 0 ? ' (rata-rata ' . waRupiah($rataWa) . '/pesanan)' : '' ?></div>
                </div>
            </section>

            <!-- ===== KEBIJAKAN ===== -->
            <section class="policy">
                <div class="policy-top">
                    <div class="policy-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <small>KEBIJAKAN BISNIS OWNER</small>
                        <h2>Prinsip Integritas Pencatatan Manual Pesanan WhatsApp Grosir Bu Dewi</h2>
                    </div>
                    <span class="tag">PROSEDUR WAJIB<br>KASIR</span>
                </div>

                <div class="policy-grid">
                    <div class="policy-step">
                        <strong><i class="fa-solid fa-pen-to-square"></i> 1. Murni Pencatatan Manual</strong>
                        <p>Chatbot otomatisasi dimatikan. Setiap obrolan dicatat manual kasir demi mengeliminasi kekeliruan varian sembako (sak, dus, liter, jenis beras).</p>
                    </div>
                    <div class="policy-step">
                        <strong><i class="fa-solid fa-box-archive"></i> 2. Verifikasi Fisik Rak Dahulu</strong>
                        <p>Stok tidak terpotong hanya saat barang fisik telah disisihkan dan ditempatkan ke Rak Khusus Pick-up.</p>
                    </div>
                    <div class="policy-step">
                        <strong><i class="fa-solid fa-store"></i> 3. Self Pick-up & Kasir Lunas</strong>
                        <p>Toko tidak melayani kirim paket internal. Pelanggan mengambil pesanan sendiri di meja kasir depan; pembayaran tunai / QRIS langsung di kasir sebelum serah barang.</p>
                    </div>
                </div>
            </section>

            <!-- ===== DAFTAR PESANAN ===== -->
            <section class="list-panel" id="daftarPesanan">

                <?php
                $filterList = [
                    ''                    => 'Semua Pesanan',
                    'Menunggu Konfirmasi' => 'Menunggu Diproses',
                    'Sedang Diproses'     => 'Sedang Disiapkan',
                    'Siap Diambil'        => 'Siap Diambil',
                    'Selesai'             => 'Selesai',
                    'Dibatalkan'          => 'Dibatalkan'
                ];
                ?>
                <div class="tabs">
                    <?php foreach ($filterList as $key => $label): ?>
                        <a class="tab <?= $filter === $key ? 'active' : '' ?>"
                            href="<?= site_url('pemilik/pesanan-whatsapp') . ($key !== '' ? '?status=' . urlencode($key) : '') ?>">
                            <?= esc($label) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="toolbar">
                    <div class="tool-input">
                        <i class="fa-solid fa-magnifying-glass" style="color:var(--muted)"></i>
                        <input id="tableSearch" placeholder="Cari nomor pesanan (WA-...), nama pelanggan, atau nomor WhatsApp...">
                    </div>
                    <select class="tool-select" id="paymentFilter">
                        <option value="">Semua Pembayaran</option>
                        <?php foreach ($opsiBayar as $ob): ?>
                            <option value="<?= esc($ob, 'attr') ?>"><?= esc($ob) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="table-wrap">
                    <table id="orderTable">
                        <thead>
                            <tr>
                                <th>No. Pesanan WA & Jam</th>
                                <th>Pelanggan & WhatsApp</th>
                                <th>Komoditas Utama & Jumlah</th>
                                <th>Total Pesanan</th>
                                <th>Status Pesanan</th>
                                <th>Status Bayar</th>
                                <?php if ($kolomPetugas): ?><th>Petugas</th><?php endif; ?>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="orderBody">
                            <?php if (empty($pesanan)): ?>
                                <tr>
                                    <td colspan="<?= $kolomPetugas ? 8 : 7 ?>">
                                        <div class="empty">
                                            <i class="fa-solid fa-inbox"></i>
                                            <p>Belum ada pesanan WhatsApp.</p>
                                            <small>Gunakan tombol Catat Pesanan WhatsApp Baru untuk memulai.</small>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pesanan as $ps): ?>
                                    <?php
                                    $stt   = $ps['status_pesanan'] ?? '';
                                    $terpilihRow = $detail && (string) ($detail['id_pesanan'] ?? '') === (string) ($ps['id_pesanan'] ?? '');
                                    $linkDetail = site_url('pemilik/pesanan-whatsapp?detail=' . $ps['id_pesanan'] . ($filter ? '&status=' . urlencode($filter) : '')) . '#detailPesanan';

                                    [$labelAksi, $kelasAksi] = match ($stt) {
                                        'Menunggu Konfirmasi' => ['Periksa & Siapkan', 'main'],
                                        'Siap Diambil'        => ['Serahkan', 'gold'],
                                        'Dibatalkan'          => ['Riwayat', ''],
                                        default               => ['Lihat Detail', '']
                                    };
                                    ?>
                                    <tr class="order-row <?= $terpilihRow ? 'selected' : '' ?> <?= $stt === 'Dibatalkan' ? 'is-cancel' : '' ?>"
                                        data-search="<?= esc(strtolower(
                                                            ($ps['kode_pesanan'] ?? '') . ' ' .
                                                                ($ps['nama_pelanggan'] ?? '') . ' ' .
                                                                ($ps['no_hp'] ?? '') . ' ' .
                                                                ($ps['daftar_barang'] ?? '')
                                                        ), 'attr') ?>"
                                        data-payment="<?= esc($ps['status_pembayaran'] ?? '', 'attr') ?>">

                                        <td>
                                            <div class="code"><?= esc($ps['kode_pesanan']) ?></div>
                                            <div class="muted"><?= waTanggal($ps['tanggal_pesanan'] ?? null) ?> WIB</div>
                                        </td>

                                        <td>
                                            <div class="customer"><?= esc($ps['nama_pelanggan']) ?></div>
                                            <div class="muted" style="font-weight:700;color:#35256f"><?= esc($ps['no_hp'] ?? '-') ?></div>
                                        </td>

                                        <td class="items"><?= esc($ps['daftar_barang'] ?? '-') ?></td>

                                        <td class="amount"><?= waRupiah($ps['total_pesanan'] ?? 0) ?></td>

                                        <td><span class="status <?= waStatus($stt) ?>"><?= esc($stt) ?></span></td>

                                        <td><span class="pay"><?= esc($ps['status_pembayaran'] ?? '-') ?></span></td>

                                        <?php if ($kolomPetugas): ?>
                                            <td style="font-weight:700;color:#382d50"><?= esc($ps[$kolomPetugas] ?? '-') ?></td>
                                        <?php endif; ?>

                                        <td><a class="row-btn <?= $kelasAksi ?>" href="<?= $linkDetail ?>"><?= $labelAksi ?></a></td>
                                    </tr>
                                <?php endforeach; ?>

                                <tr id="barisKosong" style="display:none">
                                    <td colspan="<?= $kolomPetugas ? 8 : 7 ?>" class="empty">Tidak ada pesanan yang cocok.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="resultCount">Menampilkan <?= $jumlahPesanan ?> pesanan WhatsApp</div>
                    <div class="pager" id="pager"></div>
                </div>
            </section>

            <!-- ===== DETAIL PESANAN ===== -->
            <?php if ($detail): ?>
                <?php
                $sttD = $detail['status_pesanan'] ?? '';
                $items = $detail['items'] ?? [];
                $subtotalItem = 0;
                foreach ($items as $it) {
                    $subtotalItem += (float) ($it['subtotal'] ?? 0);
                }
                $waD = waNomor($detail['no_hp'] ?? '');
                ?>
                <section class="panel" id="detailPesanan">

                    <div class="detail-head">
                        <div class="detail-title">
                            <div class="detail-ico"><i class="fa-solid fa-file-invoice"></i></div>
                            <div>
                                <h2>Detail Pesanan: <?= esc($detail['kode_pesanan']) ?> <span class="status <?= waStatus($sttD) ?>">Status: <?= esc($sttD) ?></span></h2>
                                <div class="muted">Dicatat <?= waTanggal($detail['tanggal_pesanan'] ?? null) ?> · Sumber: WhatsApp</div>
                            </div>
                        </div>

                        <div class="detail-actions" style="margin-top:0">
                            <?php if (in_array($sttD, ['Menunggu Konfirmasi', 'Sedang Diproses'], true)): ?>
                                <form method="post" action="<?= site_url('pemilik/pesanan-whatsapp/batalkan/' . $detail['id_pesanan']) ?>"
                                    onsubmit="return confirm('Yakin membatalkan pesanan ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="alasan_pembatalan" value="Dibatalkan oleh pemilik">
                                    <button class="btn btn-red" type="submit"><i class="fa-solid fa-xmark"></i> Batalkan</button>
                                </form>
                            <?php endif; ?>

                            <a class="btn btn-light" href="<?= site_url('pemilik/pesanan-whatsapp') ?>"><i class="fa-solid fa-xmark"></i> Tutup</a>
                        </div>
                    </div>

                    <div class="detail-layout">

                        <!-- KIRI -->
                        <div>
                            <div class="box">
                                <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">
                                    <div>
                                        <div class="kv"><small>PELANGGAN PEMESAN</small></div>
                                        <div class="cust-name"><?= esc($detail['nama_pelanggan']) ?></div>
                                    </div>
                                    <?php if ($waD !== ''): ?>
                                        <a class="btn btn-primary btn-small" target="_blank" rel="noopener" href="https://wa.me/<?= esc($waD) ?>">
                                            <i class="fa-regular fa-comment-dots"></i> Buka Chat WA Asli
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <div class="grid2">
                                    <div class="kv"><small>Kode Pelanggan</small><strong><?= esc($detail['kode_pelanggan'] ?? '-') ?></strong></div>
                                    <div class="kv"><small>Nomor WhatsApp</small><strong><?= esc($detail['no_hp'] ?? '-') ?></strong></div>
                                    <div class="kv"><small>Waktu Masuk & Dicatat</small><strong><?= waTanggal($detail['tanggal_pesanan'] ?? null) ?> WIB</strong></div>
                                    <div class="kv"><small>Alamat</small><strong><?= esc($detail['alamat'] ?? '-') ?></strong></div>
                                </div>
                            </div>

                            <?php if (!empty($detail['catatan_pelanggan'])): ?>
                                <div class="quote">
                                    <small><i class="fa-solid fa-quote-left"></i> SALINAN PESAN WHATSAPP ASLI DARI PELANGGAN:</small>
                                    <?= nl2br(esc($detail['catatan_pelanggan'])) ?>
                                </div>
                            <?php endif; ?>

                            <div class="detail-actions">
                                <?php if ($sttD === 'Menunggu Konfirmasi'): ?>
                                    <form method="post" action="<?= site_url('pemilik/pesanan-whatsapp/konfirmasi/' . $detail['id_pesanan']) ?>"
                                        onsubmit="return confirm('Konfirmasi pesanan dan kurangi stok barang?')">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-check"></i> Konfirmasi</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($sttD === 'Sedang Diproses'): ?>
                                    <form method="post" action="<?= site_url('pemilik/pesanan-whatsapp/siap-diambil/' . $detail['id_pesanan']) ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-yellow" type="submit"><i class="fa-solid fa-box-open"></i> Siap Diambil</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($sttD === 'Siap Diambil' && ($detail['status_pembayaran'] ?? '') !== 'Lunas'): ?>
                                    <section class="payment-panel" id="paymentPanel">
                                        <h3><i class="fa-solid fa-wallet"></i> Pembayaran Pesanan</h3>
                                        <p class="payment-intro">Pilih metode pembayaran yang digunakan pelanggan. Untuk pembayaran tunai, uang diterima dan kembalian hanya dihitung di halaman ini dan tidak disimpan ke database.</p>

                                        <?php if (!empty($pembayaranAktif)): ?>
                                            <div class="qris-active-card">
                                                <div class="qris-image-wrap">
                                                    <img src="<?= base_url('assets/images/QRIS.jpg') ?>" alt="QRIS Grosir Bu Dewi">
                                                    <div class="qris-countdown">Sisa waktu: <span id="qrisCountdown">01:00</span></div>
                                                </div>
                                                <div class="qris-upload-form">
                                                    <div class="payment-method-head">
                                                        <div class="payment-method-icon"><i class="fa-solid fa-qrcode"></i></div>
                                                        <div>
                                                            <div class="payment-method-title">Pembayaran QRIS</div>
                                                            <div class="payment-method-desc">Pindai kode QR di samping, lalu unggah bukti pembayaran sebelum waktu habis.</div>
                                                        </div>
                                                    </div>
                                                    <div class="payment-total">Total yang harus dibayar<strong><?= waRupiah($detail['total_pesanan']) ?></strong></div>
                                                    <form method="post" enctype="multipart/form-data" action="<?= site_url('pemilik/pesanan-whatsapp/upload-bukti-qris/' . $detail['id_pesanan']) ?>" class="qris-upload-form">
                                                        <?= csrf_field() ?>
                                                        <label class="item-label" for="bukti_qris">BUKTI PEMBAYARAN (JPG, PNG, WEBP, MAKS. 3 MB)</label>
                                                        <input class="field" type="file" id="bukti_qris" name="bukti_qris" accept="image/jpeg,image/png,image/webp" required>
                                                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-cloud-arrow-up"></i> Kirim Bukti Pembayaran</button>
                                                    </form>
                                                    <div class="payment-notice"><i class="fa-solid fa-clock"></i> Jika waktu habis, sesi QRIS akan ditutup. Kamu dapat memulai pembayaran baru dengan memilih Tunai atau QRIS kembali.</div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="payment-method-grid">
                                                <form method="post" action="<?= site_url('pemilik/pesanan-whatsapp/bayar-tunai/' . $detail['id_pesanan']) ?>" class="payment-method-card" id="formBayarTunai">
                                                    <?= csrf_field() ?>
                                                    <div class="payment-method-head">
                                                        <div class="payment-method-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
                                                        <div>
                                                            <div class="payment-method-title">Tunai / Cash</div>
                                                            <div class="payment-method-desc">Masukkan nominal uang yang diterima dari pelanggan.</div>
                                                        </div>
                                                    </div>
                                                    <div class="payment-total">Total tagihan<strong><?= waRupiah($detail['total_pesanan']) ?></strong></div>
                                                    <div>
                                                        <label class="item-label" for="uang_diterima">UANG DITERIMA</label>
                                                        <input class="field" type="number" id="uang_diterima" name="uang_diterima" min="<?= (float) $detail['total_pesanan'] ?>" step="1" inputmode="numeric" placeholder="Contoh: 100000" oninput="hitungKembalianTunai(this)" required>
                                                    </div>
                                                    <div class="payment-change-row"><span><i class="fa-solid fa-wallet"></i> Uang kembalian</span><strong id="nilaiKembalian">Rp 0</strong></div>
                                                    <button class="btn btn-green" id="btnBayarTunai" type="submit" disabled><i class="fa-solid fa-circle-check"></i> Konfirmasi Pembayaran Tunai</button>
                                                </form>

                                                <form method="post" action="<?= site_url('pemilik/pesanan-whatsapp/mulai-qris/' . $detail['id_pesanan']) ?>" class="payment-method-card qris-card">
                                                    <?= csrf_field() ?>
                                                    <div class="payment-method-head">
                                                        <div class="payment-method-icon"><i class="fa-solid fa-qrcode"></i></div>
                                                        <div>
                                                            <div class="payment-method-title">QRIS</div>
                                                            <div class="payment-method-desc">Pelanggan membayar dengan memindai QRIS dan mengirim bukti pembayaran.</div>
                                                        </div>
                                                    </div>
                                                    <div class="payment-total">Total tagihan<strong><?= waRupiah($detail['total_pesanan']) ?></strong></div>
                                                    <div class="payment-notice"><i class="fa-regular fa-clock"></i> Waktu pembayaran dibatasi 1 menit setelah sesi QRIS dimulai.</div>
                                                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-qrcode"></i> Lanjutkan dengan QRIS</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </section>
                                <?php elseif ($sttD === 'Siap Diambil' && ($detail['status_pembayaran'] ?? '') === 'Lunas'): ?>
                                    <form method="post" action="<?= site_url('pemilik/pesanan-whatsapp/selesaikan/' . $detail['id_pesanan']) ?>"
                                        onsubmit="return confirm('Pembayaran sudah lunas. Selesaikan pesanan?')">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-green" type="submit"><i class="fa-solid fa-circle-check"></i> Selesaikan Pesanan</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($waD !== ''): ?>
                                    <button type="button" class="btn btn-light" onclick="kirimNotifikasi()"><i class="fa-brands fa-whatsapp"></i> Kirim Notifikasi WA</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- KANAN -->
                        <div>
                            <div class="box">
                                <h3><i class="fa-solid fa-box"></i> Rincian Komoditas & Tagihan</h3>

                                <?php foreach ($items as $item): ?>
                                    <div class="item-line">
                                        <div>
                                            <strong><?= esc($item['nama_barang']) ?></strong>
                                            <div class="muted"><?= waQty($item['jumlah']) ?> <?= esc($item['singkatan'] ?? '') ?> × <?= waRupiah($item['harga_satuan']) ?></div>
                                        </div>
                                        <strong><?= waRupiah($item['subtotal']) ?></strong>
                                    </div>
                                <?php endforeach; ?>

                                <div class="sum-row" style="margin-top:8px">
                                    <span>Subtotal Barang (<?= count($items) ?> Item)</span>
                                    <b><?= waRupiah($subtotalItem) ?></b>
                                </div>

                                <div class="detail-total">
                                    <span>TOTAL TAGIHAN</span>
                                    <strong><?= waRupiah($detail['total_pesanan']) ?></strong>
                                </div>
                            </div>

                            <div class="pay-box">
                                <small><i class="fa-regular fa-credit-card"></i> METODE & STATUS PEMBAYARAN:</small>
                                <strong><?= esc($detail['metode_pembayaran'] ?? '-') ?></strong>
                                <div>Status: <b><?= esc($detail['status_pembayaran'] ?? '-') ?></b></div>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- ===== FORM PESANAN BARU ===== -->
            <section class="panel" id="formPesanan">
                <div class="panel-head">
                    <div>
                        <h2><i class="fa-brands fa-whatsapp"></i> Formulir Pencatatan Pesanan WhatsApp Baru</h2>
                        <p>Catat rincian pesanan dari pesan WhatsApp pelanggan langsung ke dalam buku pesanan operasional kasir.</p>
                    </div>
                    <span class="tagchip">Format Cepat Kasir</span>
                </div>

                <form action="<?= site_url('pemilik/pesanan-whatsapp/simpan') ?>" method="post" id="formOrder">
                    <?= csrf_field() ?>

                    <div class="form-grid">
                        <div class="fg">
                            <label>PILIH PELANGGAN / WARUNG MITRA *</label>
                            <select class="field" name="id_pelanggan" id="customerSelect" required>
                                <option value="">Pilih pelanggan</option>
                                <?php foreach ($pelanggan as $pl): ?>
                                    <option value="<?= (int) $pl['id_pelanggan'] ?>" data-phone="<?= esc($pl['no_hp'] ?? '', 'attr') ?>">
                                        <?= esc($pl['nama_pelanggan']) ?> (<?= esc($pl['kode_pelanggan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="fg">
                            <label>NOMOR WHATSAPP PELANGGAN *</label>
                            <input class="field" type="text" name="nomor_wa" id="customerPhone" placeholder="08xxxxxxxxxx" required>
                        </div>

                        <div class="fg">
                            <label>WAKTU PESAN MASUK</label>
                            <input class="field" type="text" value="<?= date('d M Y, H:i') ?> WIB" readonly>
                        </div>

                        <div class="fg full">
                            <label>SALINAN PESAN WHATSAPP ASLI (PASTE CHAT UNTUK AUDIT TRAIL)</label>
                            <textarea class="field" name="catatan_pelanggan" placeholder="Tempel teks chat WhatsApp pelanggan di sini (misal: 'Mbak Dewi mau pesen beras Rojo Lele 2 sak sama minyak 1 dus ya...')"></textarea>
                        </div>
                    </div>

                    <div class="items-box">
                        <div class="items-head">
                            <strong>Daftar Barang Belanjaan yang Dipesan</strong>
                            <small>Harga otomatis sesuai data barang</small>
                        </div>

                        <div id="items">
                            <div class="item-row">
                                <div>
                                    <div class="item-label">NAMA KOMODITAS / BARANG</div>
                                    <select name="id_barang[]" class="product-select" required>
                                        <option value="">Pilih barang</option>
                                        <?php foreach ($barang as $br): ?>
                                            <option value="<?= (int) $br['id_barang'] ?>" data-price="<?= (float) $br['harga_jual'] ?>">
                                                <?= esc($br['nama_barang']) ?> · <?= waRupiah($br['harga_jual']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <div class="item-label">JUMLAH</div>
                                    <input type="number" name="jumlah[]" class="qty" min="0.001" step="0.001" placeholder="Jumlah" required>
                                </div>

                                <div>
                                    <div class="item-label">HARGA SATUAN</div>
                                    <input type="text" class="unit-price" value="Rp 0" readonly>
                                </div>

                                <div>
                                    <div class="item-label">SUBTOTAL</div>
                                    <input type="text" class="subtotal" value="Rp 0" readonly>
                                </div>

                                <button type="button" class="remove" title="Hapus barang"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </div>

                        <button type="button" class="btn btn-light btn-small" id="addItem" style="margin-top:6px">
                            <i class="fa-solid fa-circle-plus"></i> Tambah Baris Barang
                        </button>
                    </div>

                    <div class="form-total">
                        <span>ESTIMASI TOTAL PESANAN</span>
                        <strong id="grandTotal">Rp 0</strong>
                    </div>

                    <label class="verify">
                        <input type="checkbox" required style="margin-top:2px">
                        <span><b>Pernyataan Kasir:</b> Saya menyatakan bahwa saya/staf telah memeriksa ketersediaan fisik barang di rak/gudang sebelum mendaftarkan pesanan ini. Stok akan diperiksa dan dikurangi ketika pesanan dikonfirmasi.</span>
                    </label>

                    <div class="form-bottom">
                        <button type="reset" class="btn btn-light" id="resetForm"><i class="fa-solid fa-rotate-left"></i> Reset Formulir</button>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pesanan WhatsApp</button>
                    </div>
                </form>
            </section>

            <!-- ===== SOP ===== -->
            <section class="panel" id="sop">
                <div style="font-size:9px;font-weight:800;letter-spacing:1px;color:#927d68">STANDARD OPERATING PROCEDURE</div>
                <h2 style="font-size:21px;margin-top:4px">4 Pilar Alur Operasional Pesanan WhatsApp Kasir</h2>

                <div class="sop-grid">
                    <div class="sop-card">
                        <span class="sop-number">01</span>
                        <h4>Input Manual Akurat</h4>
                        <p>Pencatatan dilakukan manual oleh kasir/owner. Membaca pesan teks pelanggan secara teliti untuk memvalidasi merk, kemasan sak/dus, dan kuantitas presisi tanpa bot.</p>
                        <div class="foot"><i class="fa-regular fa-circle-check"></i> Bebas salah tafsir sembako</div>
                    </div>
                    <div class="sop-card">
                        <span class="sop-number">02</span>
                        <h4>Cek Fisik Rak Dahulu</h4>
                        <p>Staf mengecek langsung keberadaan fisik barang di rak toko sebelum konfirmasi ketersediaan dikirim balik ke WhatsApp pelanggan. Tidak ada janji palsu stok.</p>
                        <div class="foot"><i class="fa-solid fa-boxes-stacked"></i> Fisik ada = pesanan sah</div>
                    </div>
                    <div class="sop-card">
                        <span class="sop-number">03</span>
                        <h4>Pengepakan & Label Rak</h4>
                        <p>Barang dikelompokkan dalam karung/kardus bertanda label nama pemesan dan nomor kode WA-... lalu diletakkan di rak pick-up depan meja kasir.</p>
                        <div class="foot"><i class="fa-solid fa-tag"></i> Tertata rapi siap ambil</div>
                    </div>
                    <div class="sop-card">
                        <span class="sop-number">04</span>
                        <h4>Serah Terima & Kasir POS</h4>
                        <p>Pelanggan datang ke kasir, menyebutkan nomor WA-..., penyerahan barang, pembayaran tunai/QRIS, kasir mencetak struk resmi, dan status ditutup menjadi Selesai.</p>
                        <div class="foot"><i class="fa-solid fa-check-double"></i> Transaksi resmi & tuntas</div>
                    </div>
                </div>
            </section>

            <div class="footer">© <?= date('Y') ?> Grosir Bu Dewi · Sistem Manajemen Pesanan WhatsApp</div>
        </div>
    </main>

    <script>
        const products = <?= json_encode(
                                array_map(static fn($b) => [
                                    'id'    => (int) $b['id_barang'],
                                    'name'  => $b['nama_barang'],
                                    'price' => (float) $b['harga_jual']
                                ], $barang),
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                            ) ?>;

        const money = v => 'Rp ' + new Intl.NumberFormat('id-ID').format(v || 0);

        function escapeText(v) {
            const el = document.createElement('span');
            el.textContent = v;
            return el.innerHTML;
        }

        function productOptions() {
            let html = '<option value="">Pilih barang</option>';
            products.forEach(p => {
                html += `<option value="${p.id}" data-price="${p.price}">${escapeText(p.name)} · ${money(p.price)}</option>`;
            });
            return html;
        }

        function calculate() {
            let total = 0;
            document.querySelectorAll('#items .item-row').forEach(row => {
                const price = Number(row.querySelector('.product-select').selectedOptions[0]?.dataset.price || 0);
                const qty = Number(row.querySelector('.qty').value || 0);
                const sub = price * qty;
                row.querySelector('.unit-price').value = money(price);
                row.querySelector('.subtotal').value = money(sub);
                total += sub;
            });
            document.getElementById('grandTotal').textContent = money(total);
        }

        function addRow() {
            const row = document.createElement('div');
            row.className = 'item-row';
            row.innerHTML = `
        <div><div class="item-label">NAMA KOMODITAS / BARANG</div>
            <select name="id_barang[]" class="product-select" required>${productOptions()}</select></div>
        <div><div class="item-label">JUMLAH</div>
            <input type="number" name="jumlah[]" class="qty" min="0.001" step="0.001" placeholder="Jumlah" required></div>
        <div><div class="item-label">HARGA SATUAN</div>
            <input type="text" class="unit-price" value="Rp 0" readonly></div>
        <div><div class="item-label">SUBTOTAL</div>
            <input type="text" class="subtotal" value="Rp 0" readonly></div>
        <button type="button" class="remove" title="Hapus barang"><i class="fa-solid fa-trash"></i></button>`;
            document.getElementById('items').appendChild(row);
        }

        document.getElementById('addItem').addEventListener('click', addRow);
        document.getElementById('items').addEventListener('input', calculate);
        document.getElementById('items').addEventListener('change', calculate);

        document.getElementById('items').addEventListener('click', e => {
            const button = e.target.closest('.remove');
            if (!button) return;
            const rows = document.querySelectorAll('#items .item-row');
            if (rows.length > 1) {
                button.closest('.item-row').remove();
            } else {
                const row = button.closest('.item-row');
                row.querySelector('.product-select').value = '';
                row.querySelector('.qty').value = '';
            }
            calculate();
        });

        document.getElementById('customerSelect').addEventListener('change', function() {
            document.getElementById('customerPhone').value = this.selectedOptions[0]?.dataset.phone || '';
        });

        document.getElementById('resetForm').addEventListener('click', () => {
            setTimeout(() => {
                const first = document.querySelector('#items .item-row');
                document.getElementById('items').innerHTML = '';
                if (first) document.getElementById('items').appendChild(first);
                first.querySelector('.product-select').value = '';
                first.querySelector('.qty').value = '';
                calculate();
            }, 0);
        });

        // ===== FILTER + PAGINASI TABEL (sisi browser, dari data yang sama) =====
        const orderBody = document.getElementById('orderBody');
        const barisKosong = document.getElementById('barisKosong');
        const pager = document.getElementById('pager');
        const resultCount = document.getElementById('resultCount');
        const tableSearch = document.getElementById('tableSearch');
        const globalSearch = document.getElementById('globalSearch');
        const paymentFilter = document.getElementById('paymentFilter');
        let halaman = 1;
        let perHalaman = 6;

        function terapkan() {
            const kata = tableSearch.value.toLowerCase().trim();
            const bayar = paymentFilter.value;
            const rows = Array.from(document.querySelectorAll('.order-row'));

            const cocok = rows.filter(r =>
                (r.dataset.search || '').includes(kata) &&
                (!bayar || r.dataset.payment === bayar)
            );

            const jumlah = cocok.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rows.forEach(r => r.style.display = 'none');
            cocok.slice(awal, akhir).forEach(r => r.style.display = '');
            if (barisKosong) barisKosong.style.display = (rows.length > 0 && jumlah === 0) ? '' : 'none';

            if (resultCount) {
                resultCount.innerHTML = jumlah === 0 ?
                    'Menampilkan 0 pesanan WhatsApp' :
                    'Menampilkan <b>' + (awal + 1) + ' – ' + akhir + '</b> dari <b>' + jumlah + '</b> pesanan WhatsApp';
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

        tableSearch?.addEventListener('input', () => {
            if (globalSearch) globalSearch.value = tableSearch.value;
            halaman = 1;
            terapkan();
        });
        globalSearch?.addEventListener('input', () => {
            if (tableSearch) tableSearch.value = globalSearch.value;
            halaman = 1;
            terapkan();
        });
        paymentFilter.addEventListener('change', () => {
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

        // ===== NOTIFIKASI WA (pelanggan pada detail pesanan) =====
        function kirimNotifikasi() {
            <?php if ($detail && !empty($detail['no_hp'])): ?>
                let phone = String(<?= json_encode($detail['no_hp']) ?>).replace(/\D/g, '');
                if (phone.startsWith('0')) phone = '62' + phone.substring(1);
                if (!phone) {
                    alert('Nomor WhatsApp pelanggan belum tersedia.');
                    return;
                }
                const message = <?= json_encode(
                                    'Halo ' . ($detail['nama_pelanggan'] ?? 'Pelanggan') .
                                        ', kami dari Grosir Bu Dewi. Pesanan Anda dengan kode ' . ($detail['kode_pesanan'] ?? '-') .
                                        ' saat ini berstatus ' . ($detail['status_pesanan'] ?? '-') .
                                        '. Total pesanan: ' . waRupiah($detail['total_pesanan'] ?? 0) .
                                        '. Terima kasih telah berbelanja di Grosir Bu Dewi.'
                                ) ?>;
                window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(message), '_blank');
            <?php else: ?>
                alert('Belum ada detail pesanan yang dipilih.\n\nKlik tombol pada daftar pesanan untuk membuka detail, lalu kirim notifikasi.');
            <?php endif; ?>
        }

        calculate();
        terapkan();

        <?php if ($detail): ?>
            document.getElementById('detailPesanan')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        <?php endif; ?>
    
        // Hitung kembalian secara langsung di browser. Nilai uang diterima
        // dan kembalian tidak dikirim sebagai data yang disimpan ke database.
        const totalTagihanTunai = <?= !empty($detail) ? json_encode((float) $detail['total_pesanan']) : '0' ?>;
        function hitungKembalianTunai(input) {
            const uangDiterima = Number.parseFloat(input.value) || 0;
            const kembalian = Math.max(0, uangDiterima - totalTagihanTunai);
            const target = document.getElementById('nilaiKembalian');
            const tombol = document.getElementById('btnBayarTunai');

            if (target) {
                target.textContent = money(kembalian);
                target.style.color = uangDiterima >= totalTagihanTunai ? '#087443' : '#b42318';
            }
            if (tombol) {
                tombol.disabled = uangDiterima < totalTagihanTunai;
            }
        }

        // Countdown QRIS menggunakan waktu sesi dari database.
        // Refresh halaman tidak akan mengulang timer menjadi 01:00.
        <?php if (!empty($pembayaranAktif)): ?>
        (function () {
            const target = document.getElementById('qrisCountdown');
            const waktuMulai = <?= json_encode((int) strtotime($pembayaranAktif['created_at']) * 1000) ?>;
            const batasWaktu = waktuMulai + 60000;
            let sudahKedaluwarsa = false;

            function perbaruiCountdown() {
                if (!target || sudahKedaluwarsa) return;

                const sisaMilidetik = batasWaktu - Date.now();

                if (sisaMilidetik <= 0) {
                    sudahKedaluwarsa = true;
                    target.textContent = '00:00';
                    alert('Waktu pembayaran QRIS telah habis. Silakan lakukan pembayaran ulang.');
                    window.location.reload();
                    return;
                }

                const totalDetik = Math.ceil(sisaMilidetik / 1000);
                const menit = Math.floor(totalDetik / 60);
                const detik = totalDetik % 60;
                target.textContent = String(menit).padStart(2, '0') + ':' + String(detik).padStart(2, '0');

                window.setTimeout(perbaruiCountdown, 250);
            }

            perbaruiCountdown();
        })();
        <?php endif; ?>
</script>
</body>

</html>