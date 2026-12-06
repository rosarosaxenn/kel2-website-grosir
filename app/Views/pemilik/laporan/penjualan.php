<?php
$menuAktif = 'pemilik/laporan';
// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$rupiah          = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$namaPemilik     = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');
$daftarPenjualan = $daftarPenjualan ?? [];
$totalPendapatan = $totalPendapatan ?? 0;
$totalTransaksi  = $totalTransaksi ?? count($daftarPenjualan);
$totalTunai      = $totalTunai ?? 0;
$totalNonTunai   = $totalNonTunai ?? 0;
$totalItem       = $totalItem ?? 0;
$jenisPeriode = $jenisPeriode ?? 'bulanan';
$tanggal = $tanggal ?? date('Y-m-d');
$bulan = $bulan ?? date('Y-m');
$tahun = $tahun ?? date('Y');
$awal = $awal ?? date('Y-m-01');
$akhir = $akhir ?? date('Y-m-d');
$labelPeriode = $labelPeriode ?? (date('d/m/Y', strtotime($awal)) . ' sampai ' . date('d/m/Y', strtotime($akhir)));
$metodeTerpilih = $metodeTerpilih ?? '';
$fmt = static function ($n) {
    $n = (float) $n;
    return number_format($n, fmod($n, 1.0) == 0.0 ? 0 : 2, ',', '.');
};
$ringkas = static function ($n) {
    $n = (float) $n;
    if ($n >= 1000000000) return number_format($n / 1000000000, 1, ',', '.') . ' M';
    if ($n >= 1000000) return number_format($n / 1000000, 1, ',', '.') . ' Jt';
    if ($n >= 1000) return number_format($n / 1000, 0, ',', '.') . ' Rb';
    return number_format($n, 0, ',', '.');
};

$req = service('request');
$fMulai = $jenisPeriode === 'rentang' ? $awal : '';
$fAkhir = $jenisPeriode === 'rentang' ? $akhir : '';
$fMetode = $metodeTerpilih;
$kriteriaAktif = 1 + ($fMetode !== '' ? 1 : 0);
$urlPdfLaporan = site_url('pemilik/laporan/penjualan/pdf') . '?' . http_build_query($_GET);

//// ---------- turunan dari data nyata ----------
$perHari  = [];
$perMetode = [];
$jumlahSelesai = 0;
$hariIni  = date('Y-m-d');
$seninIni = date('Y-m-d', strtotime('monday this week'));
$rekapHari   = ['nilai' => 0, 'trx' => 0];
$rekapPekan  = ['nilai' => 0, 'trx' => 0];
$tglMin = null;
$tglMax = null;

foreach ($daftarPenjualan as $row) {
    $nilai = (float) ($row['total_belanja'] ?? 0);
    $metode = trim((string) ($row['metode_pembayaran'] ?? '')) ?: '-';
    $status = (string) ($row['status_penjualan'] ?? 'Selesai');

    if (!isset($perMetode[$metode])) $perMetode[$metode] = ['nilai' => 0, 'trx' => 0];
    $perMetode[$metode]['nilai'] += $nilai;
    $perMetode[$metode]['trx']   += 1;
    if ($status === 'Selesai') $jumlahSelesai++;

    if (!empty($row['tanggal_penjualan'])) {
        $ts = strtotime((string) $row['tanggal_penjualan']);
        if ($ts) {
            $d = date('Y-m-d', $ts);
            $perHari[$d] = ($perHari[$d] ?? 0) + $nilai;
            if ($tglMin === null || $ts < $tglMin) $tglMin = $ts;
            if ($tglMax === null || $ts > $tglMax) $tglMax = $ts;
            if ($d === $hariIni) {
                $rekapHari['nilai'] += $nilai;
                $rekapHari['trx']++;
            }
            if ($d >= $seninIni && $d <= $hariIni) {
                $rekapPekan['nilai'] += $nilai;
                $rekapPekan['trx']++;
            }
        }
    }
}
ksort($perHari);
uasort($perMetode, fn($a, $b) => $b['nilai'] <=> $a['nilai']);

$jumlahList   = count($daftarPenjualan);
$totalList    = array_sum(array_column($perMetode, 'nilai'));
$rataTransaksi = (int) $totalTransaksi > 0 ? (float) $totalPendapatan / (int) $totalTransaksi : 0;
$persenSelesai = $jumlahList > 0 ? round(($jumlahSelesai / $jumlahList) * 100) : null;

$totalBayar  = (float) $totalTunai + (float) $totalNonTunai;
$persenTunai = $totalBayar > 0 ? ((float) $totalTunai / $totalBayar) * 100 : 0;
$persenNon   = $totalBayar > 0 ? 100 - $persenTunai : 0;

// geometri grafik tren (SVG)
$W = 800;
$H = 230;
$padL = 8;
$padR = 8;
$padT = 14;
$padB = 10;
$maksHari = max(array_merge([1], array_values($perHari)));
$nHari = count($perHari);
$titik = [];
$i = 0;
foreach ($perHari as $tgl => $v) {
    $x = $nHari > 1 ? $padL + ($W - $padL - $padR) * ($i / ($nHari - 1)) : $W / 2;
    $y = $H - $padB - ($v / $maksHari) * ($H - $padT - $padB);
    $titik[] = ['x' => round($x, 1), 'y' => round($y, 1), 'tgl' => $tgl, 'v' => $v];
    $i++;
}
$rataHari = $nHari > 0 ? array_sum($perHari) / $nHari : 0;
$yRata = $H - $padB - ($rataHari / $maksHari) * ($H - $padT - $padB);
$pathGaris = '';
$pathArea = '';
foreach ($titik as $k => $p) {
    $pathGaris .= ($k === 0 ? 'M' : 'L') . $p['x'] . ' ' . $p['y'] . ' ';
}
if ($nHari > 1) {
    $pathArea = $pathGaris . 'L' . $titik[$nHari - 1]['x'] . ' ' . ($H - $padB) . ' L' . $titik[0]['x'] . ' ' . ($H - $padB) . ' Z';
}

$warnaMetode = ['#30216f', '#f4d34f', '#d9772a', '#2f8f8a', '#a29589'];

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan | Grosir Bu Dewi</title>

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
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap
        }

        h1 .per {
            font-family: 'DM Sans', sans-serif;
            font-size: 9px;
            font-weight: 800;
            background: #f4eadf;
            color: #5c4d3c;
            padding: 6px 10px;
            border-radius: 20px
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
            color: #766957
        }

        .filter-row {
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap
        }

        .fg {
            display: flex;
            flex-direction: column;
            gap: 7px;
            flex: 1;
            min-width: 160px
        }

        .fg label {
            font-size: 9px;
            font-weight: 800;
            color: #35256f;
            letter-spacing: .3px
        }

        .fg select,
        .fg input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: #fcf9f6;
            font-size: 11px;
            color: var(--ink);
            outline: none
        }

        .fg select:focus,
        .fg input:focus {
            border-color: var(--purple2)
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
            min-height: 130px;
            display: flex;
            flex-direction: column
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px
        }

        .stat-label {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .5px;
            text-transform: uppercase;
            line-height: 1.5
        }

        .stat-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: grid;
            place-items: center;
            background: #fff1bd;
            color: #c99417;
            flex-shrink: 0
        }

        .stat:nth-child(2) .stat-icon {
            background: var(--purple);
            color: #fff
        }

        .stat:nth-child(3) .stat-icon {
            background: #ffe9d6;
            color: #d9772a
        }

        .stat:nth-child(4) .stat-icon {
            background: #eee8ff;
            color: var(--purple)
        }

        .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 700;
            color: #39266f;
            margin: 12px 0 8px
        }

        .stat-value small {
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            color: #6d6179
        }

        .stat-desc {
            font-size: 10px;
            color: #766957;
            line-height: 1.6;
            margin-top: auto;
            font-weight: 700
        }

        /* ===== GRAFIK + DISTRIBUSI ===== */
        .split {
            display: grid;
            grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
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

        .panel-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: flex-start;
            flex-wrap: wrap
        }

        .panel h2 {
            font-size: 21px;
            margin-bottom: 4px
        }

        .panel .sub {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.6
        }

        .pill {
            font-size: 9px;
            font-weight: 800;
            background: #f4eadf;
            color: #5c4d3c;
            padding: 6px 10px;
            border-radius: 20px
        }

        .legend {
            display: flex;
            gap: 16px;
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            flex-wrap: wrap
        }

        .legend i {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            margin-right: 6px
        }

        .trend {
            margin-top: 18px
        }

        .trend svg {
            width: 100%;
            height: auto;
            display: block
        }

        .xlab {
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            font-weight: 800;
            color: #6d6179;
            margin-top: 8px
        }

        .donut-wrap {
            display: grid;
            place-items: center;
            margin: 18px 0
        }

        .donut {
            width: 170px;
            height: 170px;
            border-radius: 50%;
            display: grid;
            place-items: center
        }

        .donut div {
            width: 118px;
            height: 118px;
            border-radius: 50%;
            background: #fff;
            display: grid;
            place-items: center;
            text-align: center
        }

        .donut b {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: var(--purple);
            display: block
        }

        .donut small {
            font-size: 8px;
            font-weight: 800;
            color: #6d6179;
            letter-spacing: .4px
        }

        .met {
            background: #fbf6ef;
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px
        }

        .met .l {
            display: flex;
            gap: 10px;
            align-items: center
        }

        .met .l i {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            flex-shrink: 0
        }

        .met b {
            font-size: 11px;
            color: #35256f;
            display: block
        }

        .met small {
            font-size: 9px;
            color: var(--muted)
        }

        .met .r {
            text-align: right;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: #35256f;
            font-size: 13px
        }

        .met .r small {
            display: block;
            font-family: 'DM Sans', sans-serif;
            font-weight: 800
        }

        /* ===== TABEL + DETAIL ===== */
        .tbl-split {
            display: grid;
            grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
            gap: 16px;
            margin-bottom: 18px;
            align-items: start
        }

        .list-panel {
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
            min-width: 0
        }

        .list-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 14px
        }

        .list-head h2 {
            font-size: 21px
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
            background: #f3e9dd;
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 9px;
            font-weight: 800;
            color: var(--purple);
            outline: none
        }

        .table-wrap {
            overflow-x: auto;
            border-radius: 11px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 940px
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
            color: #685f70;
            vertical-align: middle;
            background: #fff
        }

        tbody tr {
            cursor: pointer
        }

        tbody tr:hover td {
            background: #fffaf4
        }

        tr.selected td {
            background: #fff6d6
        }

        .nota {
            font-weight: 800;
            color: var(--purple);
            font-size: 11px
        }

        .cust {
            font-weight: 800;
            color: #35256f;
            font-size: 11px
        }

        .money {
            font-weight: 800;
            color: var(--purple);
            font-size: 11px
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            background: #f3efe9;
            color: #5c4d3c;
            white-space: nowrap
        }

        .badge.good {
            background: #fff0b7;
            color: #6e540c
        }

        .badge.m {
            background: #f3efe9;
            color: #5c4d3c
        }

        .badge.q {
            background: #fff0b7;
            color: #6e540c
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

        .detail {
            background: #fff;
            border: 1px solid var(--border);
            border-top: 4px solid var(--yellow);
            border-radius: 14px;
            padding: 20px;
            position: sticky;
            top: 16px
        }

        .detail .eyebrow {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .5px
        }

        .detail h3 {
            font-size: 20px;
            margin: 4px 0 16px
        }

        .kvs {
            background: #fbf6ef;
            border-radius: 10px;
            padding: 6px 14px;
            margin-bottom: 14px
        }

        .kv {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 0;
            border-bottom: 1px solid #f0e6da;
            font-size: 10px
        }

        .kv:last-child {
            border-bottom: 0
        }

        .kv span:first-child {
            color: var(--muted);
            font-weight: 700
        }

        .kv b {
            color: #35256f;
            text-align: right
        }

        .tot-box {
            background: #f1e9de;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 14px
        }

        .tot-box .row {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #766957;
            padding: 4px 0
        }

        .tot-box .grand {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 1px solid #e0d3be;
            margin-top: 8px;
            padding-top: 10px
        }

        .tot-box .grand span {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c
        }

        .tot-box .grand b {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--purple)
        }

        .detail .btns {
            display: grid;
            gap: 8px
        }

        .detail .btn {
            padding: 13px
        }

        /* ===== REKAP ===== */
        .recap {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 18px
        }

        .recap-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px
        }

        .recap-head h2 {
            font-size: 21px
        }

        .recap-head p {
            font-size: 10px;
            color: var(--muted);
            margin-top: 4px
        }

        .recap-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px
        }

        .rc {
            background: #fbf1e6;
            border-radius: 12px;
            padding: 18px
        }

        .rc .top {
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .4px
        }

        .rc .top span:last-child {
            color: var(--purple)
        }

        .rc .val {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--purple);
            margin: 12px 0
        }

        .rc .row {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #766957
        }

        .rc .row b {
            color: #35256f
        }

        .rc .bar {
            height: 5px;
            border-radius: 5px;
            background: #e7dccb;
            margin-top: 10px;
            overflow: hidden
        }

        .rc .bar i {
            display: block;
            height: 100%;
            background: var(--yellow)
        }

        .rc.dark {
            background: var(--purple)
        }

        .rc.dark .top,
        .rc.dark .row,
        .rc.dark .row b {
            color: #e5defa
        }

        .rc.dark .val {
            color: #fff
        }

        .rc.dark .top span:last-child {
            background: var(--yellow);
            color: var(--purple);
            padding: 3px 9px;
            border-radius: 6px
        }

        .rc.dark .bar {
            background: #ffffff25
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .split,
            .tbl-split {
                grid-template-columns: 1fr
            }

            .detail {
                position: static
            }

            .recap-grid {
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

            .stats {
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

            .split,
            .tbl-split {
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
                <b>Laporan Penjualan</b>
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
                    <h1>Laporan Penjualan <span class="per">Periode: <?= esc($labelPeriode) ?></span></h1>
                    <div class="subtitle">
                        Pantau pendapatan, jumlah transaksi, metode pembayaran, dan riwayat penjualan Grosir Bu Dewi.
                    </div>
                </div>
                <div class="actions no-print">
                    <a class="btn btn-primary" href="<?= esc($urlPdfLaporan, 'attr') ?>"><i class="fa-solid fa-file-pdf"></i> Unduh PDF Periode Ini</a>
                    <a class="btn btn-light" href="<?= esc($urlPdfLaporan, 'attr') ?>"><i class="fa-solid fa-print"></i> Cetak Halaman</a>
                </div>
            </div>

            <!-- ===== FILTER ===== -->
            <form class="filters no-print" method="get" action="<?= current_url() ?>" id="filterLaporan">
                <div class="filters-head">
                    <h3><i class="fa-solid fa-sliders"></i> Periode Laporan Penjualan</h3>
                    <small><?= esc($labelPeriode) ?></small>
                </div>
                <div class="filter-row">
                    <div class="fg">
                        <label>JENIS PERIODE</label>
                        <select name="periode" id="jenisPeriode">
                            <option value="harian" <?= $jenisPeriode === 'harian' ? 'selected' : '' ?>>Harian</option>
                            <option value="mingguan" <?= $jenisPeriode === 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
                            <option value="bulanan" <?= $jenisPeriode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                            <option value="tahunan" <?= $jenisPeriode === 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
                            <option value="rentang" <?= $jenisPeriode === 'rentang' ? 'selected' : '' ?>>Rentang Tanggal</option>
                        </select>
                    </div>
                    <div class="fg periode-field" data-for="harian mingguan">
                        <label>TANGGAL ACUAN</label>
                        <input type="date" name="tanggal" value="<?= esc($tanggal) ?>">
                    </div>
                    <div class="fg periode-field" data-for="bulanan">
                        <label>BULAN</label>
                        <input type="month" name="bulan" value="<?= esc($bulan) ?>">
                    </div>
                    <div class="fg periode-field" data-for="tahunan">
                        <label>TAHUN</label>
                        <input type="number" name="tahun" min="2000" max="2100" value="<?= esc($tahun) ?>">
                    </div>
                    <div class="fg periode-field" data-for="rentang">
                        <label>DARI TANGGAL</label>
                        <input type="date" name="tanggal_mulai" value="<?= esc($awal) ?>">
                    </div>
                    <div class="fg periode-field" data-for="rentang">
                        <label>SAMPAI TANGGAL</label>
                        <input type="date" name="tanggal_akhir" value="<?= esc($akhir) ?>">
                    </div>
                    <div class="fg">
                        <label>METODE PEMBAYARAN</label>
                        <select name="metode">
                            <option value="">Semua Metode</option>
                            <option value="Tunai" <?= $fMetode === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                            <option value="Transfer" <?= $fMetode === 'Transfer' ? 'selected' : '' ?>>Transfer</option>
                            <option value="QRIS" <?= $fMetode === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit" style="padding:12px 18px"><i class="fa-solid fa-filter"></i> Terapkan</button>
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan/penjualan') ?>" style="padding:12px 18px"><i class="fa-solid fa-rotate"></i> Reset</a>
                </div>
            </form>

            <!-- ===== STATISTIK ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Total Penjualan</span>
                        <span class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></span>
                    </div>
                    <div class="stat-value"><?= $rupiah($totalPendapatan) ?></div>
                    <div class="stat-desc">Nilai penjualan tercatat</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Jumlah Transaksi</span>
                        <span class="stat-icon"><i class="fa-solid fa-receipt"></i></span>
                    </div>
                    <div class="stat-value"><?= number_format((int) $totalTransaksi, 0, ',', '.') ?> <small>Trx</small></div>
                    <div class="stat-desc">
                        <?php if ($persenSelesai !== null): ?>
                            <i class="fa-regular fa-circle-check"></i> <?= $persenSelesai ?>% berstatus Selesai (dari <?= number_format($jumlahList, 0, ',', '.') ?> transaksi tampil)
                        <?php else: ?>
                            Jumlah transaksi penjualan
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Rata-rata Transaksi (AOV)</span>
                        <span class="stat-icon"><i class="fa-solid fa-chart-line"></i></span>
                    </div>
                    <div class="stat-value"><?= $rupiah($rataTransaksi) ?></div>
                    <div class="stat-desc"><i class="fa-solid fa-basket-shopping"></i> Per keranjang belanja</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Total Barang Terjual</span>
                        <span class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
                    </div>
                    <div class="stat-value"><?= $fmt($totalItem) ?> <small>Item</small></div>
                    <div class="stat-desc">Akumulasi jumlah item terjual</div>
                </div>
            </section>

            <!-- ===== TREN + DISTRIBUSI ===== -->
            <section class="split">
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2>Tren Penjualan Harian</h2>
                            <div class="sub">Total belanja per tanggal dari transaksi yang tampil pada laporan.</div>
                        </div>
                        <div style="display:grid;gap:8px;justify-items:end">
                            <span class="pill"><?= $nHari ?> Hari</span>
                            <div class="legend">
                                <span><i style="background:var(--purple)"></i>Omzet (Rp)</span>
                                <span><i style="background:var(--yellow)"></i>Rata-rata: <?= $rupiah($rataHari) ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if ($nHari > 0): ?>
                        <div class="trend">
                            <svg viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none" role="img" aria-label="Grafik tren penjualan harian">
                                <?php for ($gi = 0; $gi <= 3; $gi++): ?>
                                    <?php $gy = $padT + ($H - $padT - $padB) * ($gi / 3); ?>
                                    <line x1="0" x2="<?= $W ?>" y1="<?= $gy ?>" y2="<?= $gy ?>" stroke="#efe7de" stroke-width="1" />
                                <?php endfor; ?>
                                <?php if ($pathArea !== ''): ?>
                                    <path d="<?= $pathArea ?>" fill="#30216f" fill-opacity=".10" />
                                <?php endif; ?>
                                <line x1="0" x2="<?= $W ?>" y1="<?= round($yRata, 1) ?>" y2="<?= round($yRata, 1) ?>" stroke="#d9b92b" stroke-width="1.5" stroke-dasharray="5 5" />
                                <?php if ($nHari > 1): ?>
                                    <path d="<?= $pathGaris ?>" fill="none" stroke="#30216f" stroke-width="2.5" stroke-linejoin="round" />
                                <?php endif; ?>
                                <?php foreach ($titik as $p): ?>
                                    <circle cx="<?= $p['x'] ?>" cy="<?= $p['y'] ?>" r="4.5" fill="#30216f" stroke="#fff" stroke-width="2">
                                        <title><?= esc(date('d M Y', strtotime($p['tgl']))) ?>: <?= esc($rupiah($p['v'])) ?></title>
                                    </circle>
                                <?php endforeach; ?>
                            </svg>
                            <div class="xlab">
                                <span><?= date('d M Y', strtotime(array_key_first($perHari))) ?></span>
                                <span>Puncak: <?= esc($rupiah($maksHari)) ?></span>
                                <span><?= date('d M Y', strtotime(array_key_last($perHari))) ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty">Belum ada transaksi untuk digrafikkan.</div>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <h2>Distribusi Pembayaran</h2>
                    <div class="sub">Perbandingan nilai pembayaran tunai dan non-tunai pada periode laporan.</div>

                    <div class="donut-wrap">
                        <div class="donut" style="background:conic-gradient(var(--purple) 0 <?= round($persenTunai, 2) ?>%, var(--yellow) <?= round($persenTunai, 2) ?>% 100%)">
                            <div>
                                <span><b><?= number_format($persenTunai, 0) ?>%</b><small>TUNAI</small></span>
                            </div>
                        </div>
                    </div>

                    <div class="met">
                        <div class="l"><i style="background:var(--purple)"></i>
                            <div><b>Tunai</b><small>Akumulasi pembayaran tunai</small></div>
                        </div>
                        <div class="r"><?= $rupiah($totalTunai) ?><small><?= number_format($persenTunai, 0) ?>%</small></div>
                    </div>
                    <div class="met">
                        <div class="l"><i style="background:var(--yellow)"></i>
                            <div><b>Non-Tunai</b><small>Transfer, QRIS, dan lainnya</small></div>
                        </div>
                        <div class="r"><?= $rupiah($totalNonTunai) ?><small><?= number_format($persenNon, 0) ?>%</small></div>
                    </div>

                    <?php if (!empty($perMetode)): ?>
                        <div class="sub" style="margin:14px 0 8px;font-weight:800;color:#5c4d3c">RINCIAN PER METODE (TRANSAKSI TAMPIL)</div>
                        <?php $ci = 0;
                        foreach ($perMetode as $nm => $v): ?>
                            <?php $pm = $totalList > 0 ? round(($v['nilai'] / $totalList) * 100) : 0; ?>
                            <div class="met">
                                <div class="l"><i style="background:<?= $warnaMetode[min($ci, count($warnaMetode) - 1)] ?>"></i>
                                    <div><b><?= esc($nm) ?></b><small><?= number_format($v['trx'], 0, ',', '.') ?> transaksi</small></div>
                                </div>
                                <div class="r"><?= $rupiah($v['nilai']) ?><small><?= $pm ?>%</small></div>
                            </div>
                        <?php $ci++;
                        endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- ===== TABEL + DETAIL ===== -->
            <section class="tbl-split">
                <div class="list-panel">
                    <div class="list-head">
                        <div>
                            <h2>Histori Transaksi Penjualan</h2>
                            <p>Daftar transaksi penjualan sesuai periode yang dipilih. Klik baris untuk melihat ringkasannya.</p>
                        </div>
                        <label class="sort no-print">Urutkan:
                            <select id="urutan">
                                <option value="waktu">Waktu Terbaru</option>
                                <option value="total">Total Tertinggi</option>
                                <option value="nota">No. Nota</option>
                            </select>
                        </label>
                    </div>

                    <div class="table-wrap">
                        <table id="tabelPenjualan">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>No. Nota</th>
                                    <th>Tanggal</th>
                                    <th>Pelanggan</th>
                                    <th>Jumlah Item</th>
                                    <th class="r">Subtotal</th>
                                    <th class="r">Pembulatan</th>
                                    <th class="r">Total Belanja</th>
                                    <th>Metode Bayar</th>
                                    <th>Status</th>
                                    <th class="no-print">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="isiPenjualan">
                                <?php if (!empty($daftarPenjualan)): ?>
                                    <?php foreach ($daftarPenjualan as $i => $row): ?>
                                        <?php
                                        $nota = $row['no_nota'] ?? $row['nomor_penjualan'] ?? '-';
                                        $tglRow = !empty($row['tanggal_penjualan']) ? strtotime((string) $row['tanggal_penjualan']) : null;
                                        $metodeRow = (string) ($row['metode_pembayaran'] ?? '-');
                                        $statusRow = (string) ($row['status_penjualan'] ?? 'Selesai');
                                        $pelRow = (string) ($row['nama_pelanggan'] ?? 'Pelanggan Umum');
                                        $urlDetail = !empty($row['id_penjualan']) ? site_url('pemilik/laporan/detail-penjualan/' . $row['id_penjualan']) : '';
                                        ?>
                                        <tr class="pj-row"
                                            data-nota="<?= esc((string) $nota, 'attr') ?>"
                                            data-ts="<?= (int) $tglRow ?>"
                                            data-tanggal="<?= $tglRow ? esc(date('d M Y, H:i', $tglRow) . ' WIB', 'attr') : '-' ?>"
                                            data-pelanggan="<?= esc($pelRow, 'attr') ?>"
                                            data-item="<?= esc(number_format((float) ($row['jumlah_item'] ?? 0), 0, ',', '.'), 'attr') ?>"
                                            data-subtotal="<?= esc($rupiah($row['subtotal'] ?? 0), 'attr') ?>"
                                            data-pembulatan="<?= esc($rupiah($row['pembulatan'] ?? 0), 'attr') ?>"
                                            data-total="<?= esc($rupiah($row['total_belanja'] ?? 0), 'attr') ?>"
                                            data-totalnum="<?= (float) ($row['total_belanja'] ?? 0) ?>"
                                            data-metode="<?= esc($metodeRow, 'attr') ?>"
                                            data-status="<?= esc($statusRow, 'attr') ?>"
                                            data-url="<?= esc($urlDetail, 'attr') ?>">
                                            <td><?= $i + 1 ?></td>
                                            <td><span class="nota"><?= esc($nota) ?></span></td>
                                            <td><?= $tglRow ? date('d/m/Y H:i', $tglRow) : '-' ?></td>
                                            <td><span class="cust"><?= esc($pelRow) ?></span></td>
                                            <td><?= number_format((float) ($row['jumlah_item'] ?? 0), 0, ',', '.') ?></td>
                                            <td class="r"><?= $rupiah($row['subtotal'] ?? 0) ?></td>
                                            <td class="r"><?= $rupiah($row['pembulatan'] ?? 0) ?></td>
                                            <td class="r"><span class="money"><?= $rupiah($row['total_belanja'] ?? 0) ?></span></td>
                                            <td><span class="badge <?= strtoupper($metodeRow) === 'QRIS' ? 'q' : 'm' ?>"><?= esc($metodeRow) ?></span></td>
                                            <td><span class="badge good"><i class="fa-solid fa-check"></i> <?= esc($statusRow) ?></span></td>
                                            <td class="no-print">
                                                <?php if ($urlDetail !== ''): ?>
                                                    <a class="btn btn-light btn-small" href="<?= $urlDetail ?>"><i class="fa-solid fa-eye"></i> Detail</a>
                                                <?php else: ?>-<?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr style="cursor:default">
                                        <td colspan="11">
                                            <div class="empty"><i class="fa-solid fa-receipt" style="font-size:30px"></i>
                                                <p style="margin-top:8px">Belum ada transaksi penjualan pada periode ini.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-foot">
                        <div id="infoHalaman">Menampilkan <?= $jumlahList ?> transaksi</div>
                        <div class="pager no-print" id="pager"></div>
                    </div>
                </div>

                <!-- RINGKASAN TRANSAKSI TERPILIH -->
                <aside class="detail">
                    <div class="eyebrow"><i class="fa-regular fa-file-lines"></i> RINGKASAN TRANSAKSI TERPILIH</div>
                    <h3 id="dNota">-</h3>

                    <div class="kvs">
                        <div class="kv"><span>Pelanggan</span><b id="dPelanggan">-</b></div>
                        <div class="kv"><span>Waktu</span><b id="dTanggal">-</b></div>
                        <div class="kv"><span>Jumlah Item</span><b id="dItem">-</b></div>
                        <div class="kv"><span>Metode Bayar</span><b id="dMetode">-</b></div>
                        <div class="kv"><span>Status</span><b id="dStatus">-</b></div>
                    </div>

                    <div class="tot-box">
                        <div class="row"><span>Subtotal Transaksi</span><b id="dSubtotal">-</b></div>
                        <div class="row"><span>Pembulatan</span><b id="dPembulatan">-</b></div>
                        <div class="grand"><span>TOTAL BELANJA</span><b id="dTotal">-</b></div>
                    </div>

                    <div class="btns no-print">
                        <a class="btn btn-primary" id="dLink" href="#"><i class="fa-solid fa-receipt"></i> Buka Detail Transaksi</a>
                        <a class="btn btn-light" href="<?= esc($urlPdfLaporan, 'attr') ?>"><i class="fa-solid fa-print"></i> Cetak Laporan PDF</a>
                    </div>
                </aside>
            </section>

            <!-- ===== REKAP CEPAT ===== -->
            <section class="recap">
                <div class="recap-head">
                    <div>
                        <h2>Rekapitulasi Penjualan Cepat</h2>
                        <p>Ringkasan nilai dan jumlah transaksi dari data yang tampil pada laporan ini.</p>
                    </div>
                    <a class="btn btn-primary no-print" href="<?= esc($urlPdfLaporan, 'attr') ?>"><i class="fa-solid fa-list-check"></i> Cetak Laporan Rekap PDF</a>
                </div>

                <div class="recap-grid">
                    <div class="rc">
                        <div class="top"><span>REKAP HARIAN</span><span>Hari Ini (<?= date('d M') ?>)</span></div>
                        <div class="val"><?= $rupiah($rekapHari['nilai']) ?></div>
                        <div class="row"><span>Volume Order</span><b><?= number_format($rekapHari['trx'], 0, ',', '.') ?> Transaksi</b></div>
                        <div class="bar"><i style="width:<?= (float) $totalPendapatan > 0 ? min(100, ($rekapHari['nilai'] / (float) $totalPendapatan) * 100) : 0 ?>%"></i></div>
                    </div>
                    <div class="rc">
                        <div class="top"><span>REKAP MINGGUAN</span><span>Pekan Ini (sejak <?= date('d M', strtotime($seninIni)) ?>)</span></div>
                        <div class="val"><?= $rupiah($rekapPekan['nilai']) ?></div>
                        <div class="row"><span>Volume Order</span><b><?= number_format($rekapPekan['trx'], 0, ',', '.') ?> Transaksi</b></div>
                        <div class="bar"><i style="width:<?= (float) $totalPendapatan > 0 ? min(100, ($rekapPekan['nilai'] / (float) $totalPendapatan) * 100) : 0 ?>%;background:var(--purple)"></i></div>
                    </div>
                    <div class="rc dark">
                        <div class="top"><span>REKAP PERIODE</span><span><?= esc($labelPeriode) ?></span></div>
                        <div class="val"><?= $rupiah($totalPendapatan) ?></div>
                        <div class="row"><span>Total Volume</span><b><?= number_format((int) $totalTransaksi, 0, ',', '.') ?> Transaksi</b></div>
                        <div class="bar"><i style="width:100%"></i></div>
                    </div>
                </div>
            </section>

            <a class="btn btn-light no-print" href="<?= site_url('pemilik/laporan') ?>"><i class="fa-solid fa-arrow-left"></i> Kembali ke Laporan Bisnis</a>
        </div>
    </main>

    <script>
        // Tampilkan input yang sesuai dengan jenis periode.
        const jenisPeriode = document.getElementById('jenisPeriode');
        function aturFieldPeriode() {
            const jenis = jenisPeriode ? jenisPeriode.value : 'bulanan';
            document.querySelectorAll('.periode-field').forEach(el => {
                const aktif = (el.dataset.for || '').split(' ').includes(jenis);
                el.style.display = aktif ? '' : 'none';
                el.querySelectorAll('input').forEach(input => input.disabled = !aktif);
            });
        }
        if (jenisPeriode) {
            jenisPeriode.addEventListener('change', aturFieldPeriode);
            aturFieldPeriode();
        }

        // ===== URUTAN + PAGINASI (sisi browser, dari data yang sama) =====
        const tbody = document.getElementById('isiPenjualan');
        const rowsAll = Array.from(document.querySelectorAll('.pj-row'));
        const pager = document.getElementById('pager');
        const info = document.getElementById('infoHalaman');
        const urutan = document.getElementById('urutan');
        let halaman = 1;
        let perHalaman = 5;
        let terpilih = rowsAll[0] || null;

        function isiPanel(r) {
            if (!r) return;
            const set = (id, v) => {
                document.getElementById(id).textContent = v || '-';
            };
            set('dNota', r.dataset.nota);
            set('dPelanggan', r.dataset.pelanggan);
            set('dTanggal', r.dataset.tanggal);
            set('dItem', r.dataset.item);
            set('dMetode', r.dataset.metode);
            set('dStatus', r.dataset.status);
            set('dSubtotal', r.dataset.subtotal);
            set('dPembulatan', r.dataset.pembulatan);
            set('dTotal', r.dataset.total);
            const a = document.getElementById('dLink');
            if (r.dataset.url) {
                a.href = r.dataset.url;
                a.style.display = '';
            } else {
                a.style.display = 'none';
            }
            rowsAll.forEach(x => x.classList.toggle('selected', x === r));
        }

        function terapkan() {
            const mode = urutan ? urutan.value : 'waktu';
            const rows = rowsAll.slice().sort((a, b) => {
                if (mode === 'total') return Number(b.dataset.totalnum) - Number(a.dataset.totalnum);
                if (mode === 'nota') return (a.dataset.nota || '').localeCompare(b.dataset.nota || '');
                return Number(b.dataset.ts) - Number(a.dataset.ts);
            });

            const jumlah = rows.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rowsAll.forEach(r => r.style.display = 'none');
            rows.slice(awal, akhir).forEach(r => {
                r.style.display = '';
                tbody.appendChild(r);
            });

            if (info && jumlah > 0) {
                info.innerHTML = 'Menampilkan <b>' + (awal + 1) + ' – ' + akhir + '</b> dari <b>' + jumlah + '</b> transaksi';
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
            rowsAll.forEach(r => r.addEventListener('click', e => {
                if (e.target.closest('a')) return;
                terapkan.terpilih = r;
                isiPanel(r);
            }));
            if (urutan) urutan.addEventListener('change', () => {
                halaman = 1;
                terapkan();
            });
            window.addEventListener('beforeprint', () => {
                perHalaman = 100000;
                terapkan();
            });
            window.addEventListener('afterprint', () => {
                perHalaman = 5;
                terapkan();
            });
            terapkan();
            isiPanel(terpilih);
        }

        // ===== EKSPOR CSV (semua baris) =====
        function exportCSV() {
            const table = document.getElementById('tabelPenjualan');
            const rows = Array.from(table.querySelectorAll('tr')).map(tr =>
                Array.from(tr.querySelectorAll('th,td')).slice(0, 10)
                .map(td => '"' + td.textContent.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"').join(','));
            const blob = new Blob(['\uFEFF' + rows.join('\n')], {
                type: 'text/csv;charset=utf-8;'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'laporan-penjualan.csv';
            link.click();
            URL.revokeObjectURL(link.href);
        }
    </script>
</body>

</html>