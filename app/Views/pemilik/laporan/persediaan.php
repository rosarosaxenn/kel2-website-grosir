<?php
$menuAktif = 'pemilik/laporan';
// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$rupiah      = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');
$daftarStok  = $daftarStok ?? [];
$daftarKategori = $daftarKategori ?? [];

$fmt = static function ($n) {
    $n = (float) $n;
    return number_format($n, fmod($n, 1.0) == 0.0 ? 0 : 2, ',', '.');
};

$totalProduk  = count($daftarStok);
$totalToko    = 0;
$totalGudang  = 0;
$totalKritis  = 0;
$totalMenipis = 0;

$perKategori = [];   // komposisi per kategori (nyata)
$prioritas   = [];   // produk kritis/menipis (nyata)

foreach ($daftarStok as $item) {
    $toko    = (float) ($item['stok_toko'] ?? 0);
    $gudang  = (float) ($item['stok_gudang'] ?? 0);
    $minimum = (float) ($item['stok_minimum'] ?? 0);
    $total   = $toko + $gudang;

    $totalToko   += $toko;
    $totalGudang += $gudang;

    $kat = trim((string) ($item['nama_kategori'] ?? '')) ?: 'Tanpa Kategori';
    if (!isset($perKategori[$kat])) $perKategori[$kat] = ['toko' => 0, 'gudang' => 0];
    $perKategori[$kat]['toko']   += $toko;
    $perKategori[$kat]['gudang'] += $gudang;

    $statusItem = (string) ($item['status_stok'] ?? 'Aman');
    $stokDinilai = (float) ($item['stok_dinilai'] ?? $total);

    if ($statusItem === 'Kritis') {
        $totalKritis++;
        $prioritas[] = ['item' => $item, 'total' => $stokDinilai, 'min' => $minimum, 'level' => 'bad', 'selisih' => $stokDinilai - $minimum];
    } elseif ($statusItem === 'Menipis') {
        $totalMenipis++;
        $prioritas[] = ['item' => $item, 'total' => $stokDinilai, 'min' => $minimum, 'level' => 'warn', 'selisih' => $stokDinilai - $minimum];
    }
}

usort($prioritas, fn($a, $b) => $a['selisih'] <=> $b['selisih']);
$prioritas = array_slice($prioritas, 0, 5);

$totalKeseluruhan = $totalToko + $totalGudang;
$persenToko   = $totalKeseluruhan > 0 ? ($totalToko / $totalKeseluruhan) * 100 : 0;
$persenGudang = $totalKeseluruhan > 0 ? ($totalGudang / $totalKeseluruhan) * 100 : 0;
$rasioGudang  = $totalToko > 0 ? $totalGudang / $totalToko : null;
$totalBermasalah = $totalKritis + $totalMenipis;

// ---------- nilai filter terpilih ----------
$req = service('request');
$f = static function ($k) use ($req) {
    return (string) ($req->getGet($k) ?? '');
};
$fPeriode  = '';
$fKategori = $f('kategori');
$fLokasi   = $f('lokasi');
$fKondisi  = $f('kondisi');

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Persediaan | Grosir Bu Dewi</title>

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
            --cream: #fff8f1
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
        select {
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

        /* ===== SIDEBAR (sama dengan Utang Pelanggan) ===== */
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

        .search-top {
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

        /* ===== HEAD ===== */
        .page-head {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap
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
            justify-content: flex-end;
            max-width: 440px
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

        /* ===== FILTER ===== */
        .filters {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px 20px;
            margin-bottom: 18px
        }

        .filters-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 14px
        }

        .filters-head h3 {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            display: flex;
            gap: 9px;
            align-items: center
        }

        .filters-head small {
            font-size: 9px;
            font-weight: 800;
            color: #766957;
            letter-spacing: .3px
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px
        }

        .fg label {
            display: block;
            font-size: 9px;
            font-weight: 800;
            color: #35256f;
            margin-bottom: 7px;
            letter-spacing: .3px
        }

        .fg select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: #fcf9f6;
            font-size: 11px;
            color: var(--ink);
            outline: none
        }

        .fg select:focus {
            border-color: var(--purple2)
        }

        .filters-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 14px
        }

        .filters-foot span {
            font-size: 10px;
            color: #766957
        }

        .filters-foot div {
            display: flex;
            gap: 8px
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
            min-height: 150px
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px
        }

        .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: #f0edfc;
            color: var(--purple)
        }

        .stat:nth-child(2) .stat-icon {
            background: #fff1bd;
            color: #c99417
        }

        .stat:nth-child(3) .stat-icon {
            background: #eee8ff;
            color: var(--purple2)
        }

        .stat:nth-child(4) .stat-icon {
            background: #ffe0dd;
            color: #c62828
        }

        .pill {
            font-size: 8px;
            font-weight: 800;
            padding: 5px 9px;
            border-radius: 14px;
            background: var(--yellow);
            color: var(--purple)
        }

        .pill.v {
            background: #e6e0fb
        }

        .pill.r {
            background: var(--red);
            color: #fff
        }

        .stat-label {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .5px;
            margin-top: 14px;
            text-transform: uppercase
        }

        .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 700;
            color: #39266f;
            margin: 6px 0
        }

        .stat-value small {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            font-weight: 500;
            color: #6d6179
        }

        .stat-desc {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.6
        }

        .location-action {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            margin-top: 9px;
            color: var(--purple);
            font-size: 10px;
            font-weight: 800
        }

        .location-action:hover {
            color: var(--purple2);
            text-decoration: underline
        }

        .stat:nth-child(4) .stat-label,
        .stat:nth-child(4) .stat-value {
            color: var(--red)
        }

        /* ===== KOMPOSISI + PRIORITAS ===== */
        .split {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
            gap: 16px;
            margin-bottom: 18px
        }

        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            min-width: 0
        }

        .eyebrow {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .6px;
            text-transform: uppercase
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 10px
        }

        .panel-head h2 {
            font-size: 22px;
            margin-top: 4px
        }

        .legend {
            display: flex;
            gap: 14px;
            background: #f6f2ec;
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c
        }

        .legend i {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            margin-right: 6px
        }

        .desc {
            font-size: 10px;
            color: #766957;
            line-height: 1.7;
            margin-bottom: 18px
        }

        .cat-row {
            margin-bottom: 16px
        }

        .cat-row .lab {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 10px;
            font-weight: 800;
            color: #35256f;
            margin-bottom: 7px;
            flex-wrap: wrap
        }

        .cat-row .lab span:last-child {
            color: #5c4d3c
        }

        .bar {
            height: 16px;
            background: #eee7df;
            border-radius: 20px;
            overflow: hidden;
            display: flex
        }

        .bar .t {
            background: var(--yellow);
            height: 100%
        }

        .bar .g {
            background: var(--purple);
            height: 100%
        }

        .ratio {
            background: #fbf1e6;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 10px;
            color: #766957;
            line-height: 1.7;
            display: flex;
            gap: 12px;
            align-items: flex-start
        }

        .ratio i {
            font-size: 18px;
            color: var(--purple);
            margin-top: 2px
        }

        .ratio b {
            color: #35256f
        }

        .ratio a {
            display: inline-block;
            margin-top: 6px;
            font-weight: 800;
            color: var(--purple)
        }

        .priority {
            background: linear-gradient(160deg, #30216f, #3a2a82);
            border-radius: 14px;
            padding: 22px;
            color: #fff;
            display: flex;
            flex-direction: column
        }

        .priority .eyebrow {
            color: #cfc4f5;
            display: flex;
            justify-content: space-between
        }

        .priority h3 {
            color: #fff;
            font-size: 22px;
            margin: 10px 0 6px
        }

        .priority p.d {
            font-size: 10px;
            color: #d7cef7;
            line-height: 1.7;
            margin-bottom: 14px
        }

        .prio-list {
            display: grid;
            gap: 8px;
            flex: 1;
            align-content: start
        }

        .prio {
            background: #ffffff14;
            border-radius: 10px;
            padding: 11px 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px
        }

        .prio b {
            font-size: 11px;
            display: block
        }

        .prio small {
            font-size: 9px;
            color: #cfc4f5
        }

        .prio .tag {
            font-size: 8px;
            font-weight: 800;
            padding: 5px 9px;
            border-radius: 14px;
            white-space: nowrap
        }

        .tag.bad {
            background: var(--red);
            color: #fff
        }

        .tag.warn {
            background: var(--yellow);
            color: var(--purple)
        }

        .prio-ok {
            background: #ffffff14;
            border-radius: 10px;
            padding: 16px;
            font-size: 10px;
            line-height: 1.7;
            color: #e5defa
        }

        .priority .btn {
            margin-top: 16px;
            padding: 13px
        }

        /* ===== TABEL ===== */
        .panel.tbl {
            margin-bottom: 18px
        }

        .tbl-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 14px
        }

        .tbl-head h2 {
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap
        }

        .tbl-head h2 .pill {
            font-family: 'DM Sans', sans-serif;
            background: #f4eadf;
            color: #80634a
        }

        .tbl-head p {
            font-size: 10px;
            color: var(--muted);
            margin-top: 4px
        }

        .search {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 260px;
            padding: 10px 14px;
            border: 1px solid var(--line);
            background: #faf9f7;
            border-radius: 8px;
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

        .table-wrap {
            overflow-x: auto;
            border-radius: 11px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px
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

        th.hl {
            background: #fff1bd
        }

        td {
            padding: 15px 12px;
            border-top: 1px solid #f0e6da;
            font-size: 10px;
            color: #685f70;
            vertical-align: middle;
            background: #fff
        }

        tbody tr:hover td {
            background: #fffaf4
        }

        tr.row-bad td {
            background: #fff6f4
        }

        .sku {
            font-weight: 800;
            color: var(--purple)
        }

        .pname {
            font-weight: 800;
            color: #35256f;
            font-size: 11px
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap;
            background: #f4eadf;
            color: #80634a
        }

        .good {
            background: #fff0b7;
            color: #6e540c
        }

        .warn {
            background: #fff2c6;
            color: #927000
        }

        .bad {
            background: #ffe0dd;
            color: #c33737
        }

        .badge.cat {
            border-radius: 6px
        }

        .num-toko {
            font-weight: 800;
            color: var(--purple)
        }

        .num-total {
            font-family: 'Playfair Display', serif;
            font-size: 14px;
            font-weight: 800;
            color: #35256f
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

        .table-foot a {
            font-weight: 800;
            color: var(--purple)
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

        /* ===== MUTASI / AUDIT ===== */
        .note-panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 18px
        }

        .note-panel h2 {
            font-size: 20px;
            margin-bottom: 6px
        }

        .note-panel p {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.7
        }

        .audit {
            background: #f1e9de;
            border-radius: 14px;
            padding: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap
        }

        .audit .l {
            display: flex;
            gap: 14px;
            align-items: center;
            max-width: 560px
        }

        .audit .ic {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: var(--purple);
            color: var(--yellow);
            display: grid;
            place-items: center;
            font-size: 22px;
            flex-shrink: 0
        }

        .audit h3 {
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            margin-bottom: 4px
        }

        .audit p {
            font-size: 10px;
            color: #766957;
            line-height: 1.7
        }

        .audit .r {
            display: flex;
            gap: 8px;
            flex-wrap: wrap
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {

            .stats,
            .filter-grid {
                grid-template-columns: repeat(2, 1fr)
            }

            .split {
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

            .topbar {
                height: auto;
                padding: 12px;
                flex-wrap: wrap;
                gap: 10px
            }

            .stats,
            .filter-grid {
                grid-template-columns: 1fr
            }

            .page-head {
                display: block
            }

            .actions {
                margin-top: 12px;
                justify-content: flex-start
            }

            .content {
                padding: 16px 11px
            }

            .search {
                width: 100%
            }
        }

        @media print {

            .sidebar,
            .topbar,
            .no-print {
                display: none !important
            }

            .main {
                margin: 0
            }

            body {
                background: #fff
            }

            .split {
                grid-template-columns: 1fr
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
                <a href="<?= site_url('pemilik/laporan') ?>">Laporan</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Laporan Persediaan</b>
            </div>
            <div class="topbar-right">
                <div class="search-top"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari produk, transaksi, pelanggan...</div>
                <div class="bell"><i class="fa-regular fa-bell"></i></div>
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
                    <h1>Laporan Persediaan Barang</h1>
                    <div class="subtitle">
                        Pantau audit stok real-time dengan pemisahan tegas antara <b>Toko</b> dan <b>Gudang</b>,
                        riwayat mutasi, serta mitigasi barang rusak dan kedaluwarsa.
                    </div>
                </div>
                <div class="actions no-print">
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan/persediaan/csv') . '?' . http_build_query($_GET) ?>"><i class="fa-solid fa-file-csv"></i> Ekspor CSV</a>
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan/persediaan/pdf') . '?' . http_build_query(array_merge($_GET, ['download' => 1])) ?>"><i class="fa-regular fa-file-pdf"></i> Simpan PDF</a>
                    <a class="btn btn-primary" target="_blank" href="<?= site_url('pemilik/laporan/persediaan/pdf') . '?' . http_build_query($_GET) ?>"><i class="fa-solid fa-print"></i> Cetak Laporan</a>
                </div>
            </div>

            <!-- ===== FILTER ===== -->
            <form class="filters no-print" method="get" action="<?= current_url() ?>">
                <div class="filters-head">
                    <h3><i class="fa-solid fa-sliders"></i> Filter Persediaan Multi-Dimensi</h3>
                    <small>PERBARUI TERAKHIR: <?= date('d/m/Y H:i') ?> WIB</small>
                </div>

                <div class="filter-grid">
                    <div class="fg">
                        <label>UNIT TOKO</label>
                        <select name="id_toko">
                            <?php foreach (($daftarToko ?? []) as $toko): ?>
                                <option value="<?= (int) $toko['id_toko'] ?>" <?= (int) ($idToko ?? 0) === (int) $toko['id_toko'] ? 'selected' : '' ?>>
                                    <?= esc($toko['nama_toko'] ?? ('Toko ' . $toko['id_toko'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>KATEGORI PRODUK</label>
                        <select name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($daftarKategori as $kategori): ?>
                                <?php $idk = (string) ($kategori['id_kategori'] ?? ''); ?>
                                <option value="<?= esc($idk, 'attr') ?>" <?= $fKategori !== '' && $fKategori === $idk ? 'selected' : '' ?>><?= esc($kategori['nama_kategori'] ?? '-') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>LOKASI PENYIMPANAN</label>
                        <select name="lokasi">
                            <option value="">Semua Lokasi</option>
                            <option value="Toko" <?= $fLokasi === 'Toko' ? 'selected' : '' ?>>Toko</option>
                            <option value="Gudang" <?= $fLokasi === 'Gudang' ? 'selected' : '' ?>>Gudang</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>KONDISI STOK</label>
                        <select name="kondisi">
                            <option value="">Semua Kondisi</option>
                            <option value="Aman" <?= $fKondisi === 'Aman' ? 'selected' : '' ?>>Aman</option>
                            <option value="Menipis" <?= $fKondisi === 'Menipis' ? 'selected' : '' ?>>Menipis</option>
                            <option value="Kritis" <?= $fKondisi === 'Kritis' ? 'selected' : '' ?>>Kritis</option>
                        </select>
                    </div>
                </div>

                <div class="filters-foot">
                    <span><i class="fa-solid fa-circle-info"></i> Menampilkan <?= number_format($totalProduk, 0, ',', '.') ?> produk pada laporan ini.</span>
                    <div>
                        <a class="btn btn-light" href="<?= site_url('pemilik/laporan/persediaan') ?>"><i class="fa-solid fa-rotate"></i> Reset Filter</a>
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Terapkan Filter</button>
                    </div>
                </div>
            </form>

            <!-- ===== STATISTIK ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-icon"><i class="fa-solid fa-box-archive"></i></span>
                    </div>
                    <div class="stat-label">Total Jenis Produk</div>
                    <div class="stat-value"><?= number_format($totalProduk, 0, ',', '.') ?> <small>SKU</small></div>
                    <div class="stat-desc">Produk yang terdaftar pada laporan</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-icon"><i class="fa-solid fa-store"></i></span>
                        <span class="pill">Rak Kasir</span>
                    </div>
                    <div class="stat-label">Stok Toko (Rak Kasir)</div>
                    <div class="stat-value"><?= $fmt($totalToko) ?> <small>unit</small></div>
                    <div class="stat-desc">Total stok lokasi toko (<?= number_format($persenToko, 1, ',', '.') ?>% dari seluruh stok)</div>
                    <a class="location-action" href="<?= site_url('pemilik/laporan/persediaan') . '?' . http_build_query(array_merge($_GET, ['lokasi' => 'Toko'])) ?>">Lihat stok toko <i class="fa-solid fa-arrow-right"></i></a>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-icon"><i class="fa-solid fa-warehouse"></i></span>
                        <span class="pill v">Palet</span>
                    </div>
                    <div class="stat-label">Stok Gudang (Palet)</div>
                    <div class="stat-value"><?= $fmt($totalGudang) ?> <small>unit</small></div>
                    <div class="stat-desc">Total stok lokasi gudang (<?= number_format($persenGudang, 1, ',', '.') ?>% dari seluruh stok)</div>
                    <a class="location-action" href="<?= site_url('pemilik/laporan/persediaan') . '?' . http_build_query(array_merge($_GET, ['lokasi' => 'Gudang'])) ?>">Lihat stok gudang <i class="fa-solid fa-arrow-right"></i></a>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                        <?php if ($totalBermasalah > 0): ?><span class="pill r">Perlu Aksi</span><?php endif; ?>
                    </div>
                    <div class="stat-label">Stok Menipis & Kritis</div>
                    <div class="stat-value"><?= number_format($totalBermasalah, 0, ',', '.') ?> <small style="color:#6d6179">SKU</small></div>
                    <div class="stat-desc"><?= number_format($totalKritis, 0, ',', '.') ?> kritis · <?= number_format($totalMenipis, 0, ',', '.') ?> menipis</div>
                </div>
            </section>

            <!-- ===== KOMPOSISI + PRIORITAS ===== -->
            <section class="split">
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <span class="eyebrow">Analisis Komposisi Fisik</span>
                            <h2>Perbandingan Distribusi Stok Toko vs Stok Gudang</h2>
                        </div>
                        <div class="legend">
                            <span><i style="background:var(--yellow)"></i>Toko (Rak Kasir)</span>
                            <span><i style="background:var(--purple)"></i>Gudang (Palet)</span>
                        </div>
                    </div>
                    <p class="desc">Visual bar horizontal menunjukkan porsi stok siap jual di rak toko versus volume penyangga di gudang, dihitung per kategori produk dari data stok saat ini.</p>

                    <?php if (!empty($perKategori)): ?>
                        <?php foreach ($perKategori as $namaKat => $v): ?>
                            <?php
                            $tk = $v['toko'] + $v['gudang'];
                            $pt = $tk > 0 ? ($v['toko'] / $tk) * 100 : 0;
                            $pg = $tk > 0 ? ($v['gudang'] / $tk) * 100 : 0;
                            ?>
                            <div class="cat-row">
                                <div class="lab">
                                    <span><?= esc($namaKat) ?></span>
                                    <span>Toko: <?= $fmt($v['toko']) ?> | Gudang: <?= $fmt($v['gudang']) ?></span>
                                </div>
                                <div class="bar">
                                    <div class="t" style="width:<?= $pt ?>%"></div>
                                    <div class="g" style="width:<?= $pg ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty">Belum ada data stok untuk dihitung.</div>
                    <?php endif; ?>

                    <div class="ratio">
                        <i class="fa-regular fa-square-check"></i>
                        <div>
                            <b>Rasio Toko vs Gudang: 1 : <?= $rasioGudang !== null ? number_format($rasioGudang, 2, ',', '.') : '-' ?></b><br>
                            Distribusi stok toko <?= number_format($persenToko, 1, ',', '.') ?>% dan stok gudang <?= number_format($persenGudang, 1, ',', '.') ?>% dari total <?= $fmt($totalKeseluruhan) ?> unit.
                            <br><a class="no-print" href="<?= site_url('pemilik/persediaan') ?>">Kelola Persediaan <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>

                <div class="priority">
                    <span class="eyebrow">Prioritas Pemeriksaan <i class="fa-solid fa-shield-halved"></i></span>
                    <h3>Stok Perlu Perhatian</h3>
                    <p class="d">Produk dengan total stok di bawah atau sama dengan batas minimum, diurutkan dari yang paling tipis.</p>

                    <div class="prio-list">
                        <?php if (!empty($prioritas)): ?>
                            <?php foreach ($prioritas as $p): ?>
                                <div class="prio">
                                    <div>
                                        <b><?= esc($p['item']['nama_barang'] ?? '-') ?></b>
                                        <small>Stok <?= $fmt($p['total']) ?> · Min <?= $fmt($p['min']) ?> <?= esc($p['item']['nama_satuan'] ?? '') ?></small>
                                    </div>
                                    <span class="tag <?= $p['level'] ?>"><?= $p['level'] === 'bad' ? 'Kritis' : 'Menipis' ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="prio-ok"><i class="fa-regular fa-circle-check"></i> Tidak ada produk yang menipis atau kritis pada data saat ini.</div>
                        <?php endif; ?>
                    </div>

                    <a class="btn btn-yellow no-print" href="<?= site_url('pemilik/persediaan') ?>"><i class="fa-solid fa-boxes-stacked"></i> Buka Kelola Persediaan</a>
                </div>
            </section>

            <!-- ===== MASTER PERSEDIAAN ===== -->
            <section class="panel tbl">
                <div class="tbl-head">
                    <div>
                        <h2>Master Persediaan per Produk <span class="pill" id="pillJumlah"><?= number_format($totalProduk, 0, ',', '.') ?> SKU</span></h2>
                        <p>Rincian terpisah antara stok pajang rak kasir dan stok tumpukan palet gudang.</p>
                    </div>
                    <div class="search no-print">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="cariStok" placeholder="Cari nama barang / SKU...">
                    </div>
                </div>

                <div class="table-wrap">
                    <table id="tabelPersediaan">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode SKU</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Satuan</th>
                                <th class="r <?= $fLokasi === 'Toko' ? 'hl' : '' ?>">Stok Toko (Rak)</th>
                                <th class="r <?= $fLokasi === 'Gudang' ? 'hl' : '' ?>">Stok Gudang (Palet)</th>
                                <th class="r">Total Stok</th>
                                <th class="r">Batas Min.</th>
                                <th>Status Stok</th>
                            </tr>
                        </thead>
                        <tbody id="isiStok">
                            <?php if (!empty($daftarStok)): ?>
                                <?php foreach ($daftarStok as $i => $item): ?>
                                    <?php
                                    $stokToko   = (float) ($item['stok_toko'] ?? 0);
                                    $stokGudang = (float) ($item['stok_gudang'] ?? 0);
                                    $stokTotal  = $stokToko + $stokGudang;
                                    $minimum    = (float) ($item['stok_minimum'] ?? 0);

                                    $statusData = (string) ($item['status_stok'] ?? 'Aman');
                                    if ($statusData === 'Kritis') {
                                        $status = 'Kritis / Habis';
                                        $kelas = 'bad';
                                    } elseif ($statusData === 'Menipis') {
                                        $status = 'Menipis';
                                        $kelas = 'warn';
                                    } else {
                                        $status = 'Aman';
                                        $kelas = 'good';
                                    }
                                    ?>
                                    <tr class="stok-row <?= $kelas === 'bad' ? 'row-bad' : '' ?>"
                                        data-cari="<?= esc(mb_strtolower(($item['kode_barang'] ?? '') . ' ' . ($item['nama_barang'] ?? '')), 'attr') ?>">
                                        <td><?= $i + 1 ?></td>
                                        <td><span class="sku"><?= esc($item['kode_barang'] ?? '-') ?></span></td>
                                        <td><span class="pname"><?= esc($item['nama_barang'] ?? '-') ?></span></td>
                                        <td><span class="badge cat"><?= esc($item['nama_kategori'] ?? '-') ?></span></td>
                                        <td><?= esc($item['nama_satuan'] ?? '-') ?></td>
                                        <td class="r <?= $fLokasi === 'Toko' ? 'hl' : '' ?>"><span class="num-toko"><?= $fmt($stokToko) ?></span></td>
                                        <td class="r <?= $fLokasi === 'Gudang' ? 'hl' : '' ?>"><b style="color:#35256f"><?= $fmt($stokGudang) ?></b></td>
                                        <td class="r"><span class="num-total"><?= $fmt($stokTotal) ?></span></td>
                                        <td class="r"><?= $fmt($minimum) ?></td>
                                        <td><span class="badge <?= $kelas ?>"><?= esc($status) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="barisKosong" style="display:none">
                                    <td colspan="10" class="empty">Tidak ada produk yang cocok dengan pencarian.</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10">
                                        <div class="empty"><i class="fa-solid fa-box-open" style="font-size:30px"></i>
                                            <p style="margin-top:8px">Belum ada data persediaan untuk ditampilkan.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="infoHalaman">Menampilkan <?= number_format($totalProduk, 0, ',', '.') ?> produk</div>
                    <div class="pager no-print" id="pager"></div>
                </div>
            </section>

            <!-- ===== RIWAYAT MUTASI ===== -->
            <section class="note-panel">
                <h2><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Pergerakan Stok (Audit Trail Mutasi)</h2>
                <p>
                    Riwayat mutasi stok dan tanggal kedaluwarsa belum ditampilkan karena Controller belum mengirim data mutasi dan batch barang ke halaman ini.
                    Tampilan stok toko dan gudang di atas bergantung pada data yang dikirim Controller. Gunakan laporan ini sebagai bahan pemeriksaan stok fisik toko dan gudang,
                    lalu cocokkan data sistem dengan jumlah barang yang benar-benar tersedia.
                </p>
            </section>

            <!-- ===== AUDIT ===== -->
            <section class="audit">
                <div class="l">
                    <span class="ic"><i class="fa-solid fa-shield-halved"></i></span>
                    <div>
                        <h3>Audit Laporan Persediaan Grosir Bu Dewi</h3>
                        <p>Stok toko <?= $fmt($totalToko) ?> unit dan stok gudang <?= $fmt($totalGudang) ?> unit tercatat dari <?= number_format($totalProduk, 0, ',', '.') ?> produk. Cetak laporan ini untuk arsip pemeriksaan stok fisik.</p>
                    </div>
                </div>
                <div class="r no-print">
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan/persediaan/csv') . '?' . http_build_query($_GET) ?>"><i class="fa-solid fa-file-csv"></i> Ekspor CSV</a>
                    <a class="btn btn-primary" target="_blank" href="<?= site_url('pemilik/laporan/persediaan/pdf') . '?' . http_build_query($_GET) ?>"><i class="fa-solid fa-download"></i> Cetak / Simpan PDF</a>
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan') ?>"><i class="fa-solid fa-arrow-left"></i> Kembali ke Laporan Bisnis</a>
                </div>
            </section>

        </div>
    </main>

    <script>
        // ===== PENCARIAN + PAGINASI (sisi browser, dari data yang sama) =====
        const rowsAll = Array.from(document.querySelectorAll('.stok-row'));
        const barisKosong = document.getElementById('barisKosong');
        const pager = document.getElementById('pager');
        const info = document.getElementById('infoHalaman');
        const cari = document.getElementById('cariStok');
        let halaman = 1;
        let perHalaman = 8;

        function terapkan() {
            const kata = (cari ? cari.value : '').trim().toLowerCase();
            const cocok = rowsAll.filter(r => !kata || (r.dataset.cari || '').includes(kata));
            const jumlah = cocok.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rowsAll.forEach(r => r.style.display = 'none');
            cocok.slice(awal, akhir).forEach(r => r.style.display = '');
            if (barisKosong) barisKosong.style.display = (rowsAll.length && jumlah === 0) ? '' : 'none';

            if (info) {
                info.innerHTML = jumlah === 0 ?
                    'Menampilkan 0 produk' :
                    'Menampilkan <b>' + (awal + 1) + '–' + akhir + '</b> dari <b>' + jumlah + '</b> produk';
            }

            if (!pager) return;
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

        if (rowsAll.length) {
            if (cari) cari.addEventListener('input', () => {
                halaman = 1;
                terapkan();
            });
            window.addEventListener('beforeprint', () => {
                perHalaman = 100000;
                terapkan();
            });
            window.addEventListener('afterprint', () => {
                perHalaman = 8;
                terapkan();
            });
            terapkan();
        }

    </script>
</body>

</html>