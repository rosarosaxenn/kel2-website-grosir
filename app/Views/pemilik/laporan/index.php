<?php
// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$rupiah = static function ($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
};

$awal  = $awal ?? date('Y-m-01');
$akhir = $akhir ?? date('Y-m-d');

$totalPendapatan = (float) ($penjualan['total_pendapatan'] ?? 0);
$totalTransaksi  = (int) ($penjualan['total_transaksi'] ?? 0);
$rataTransaksi   = (float) ($penjualan['rata_transaksi'] ?? 0);
$totalPembelian  = (float) ($pembelian['total_pembelian'] ?? 0);
$totalFaktur     = (int) ($pembelian['total_faktur'] ?? 0);
$totalProduk     = (int) ($produk['total_produk'] ?? 0);
$totalStok       = (float) ($stok['total_stok'] ?? 0);
$totalKritis     = (int) ($kritis['total_kritis'] ?? 0);
$totalUtang      = 1000000; // Tampilan batas utang pelanggan: Rp 1.000.000

$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

// ---------- turunan dari data nyata ----------
$maksGrafik  = max($totalPendapatan, $totalPembelian, 1);
$persenJual  = round(($totalPendapatan / $maksGrafik) * 100);
$persenBeli  = round(($totalPembelian / $maksGrafik) * 100);
$rasioBeli   = $totalPendapatan > 0 ? round(($totalPembelian / $totalPendapatan) * 100, 1) : null;
$selisihKotor = $totalPendapatan - $totalPembelian;

// ---------- filter cepat periode ----------
$hariIni = date('Y-m-d');
$rentang = [
    'Hari Ini'   => [$hariIni, $hariIni],
    'Kemarin'    => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
    'Minggu Ini' => [date('Y-m-d', strtotime('monday this week')), $hariIni],
    'Bulan Ini'  => [date('Y-m-01'), $hariIni],
    'Bulan Lalu' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))],
    'Tahun Ini'  => [date('Y-01-01'), $hariIni],
];
$urlRentang = static function ($a, $b) {
    return site_url('pemilik/laporan') . '?awal=' . urlencode($a) . '&akhir=' . urlencode($b);
};

// ---------- menu sidebar (SAMA dengan halaman Utang Pelanggan) ----------
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bisnis | Grosir Bu Dewi</title>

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

        .sync {
            background: #f8eee3;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 10px;
            font-weight: 800;
            color: #5c4d3c;
            display: flex;
            gap: 9px;
            align-items: center;
            line-height: 1.5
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
            padding: 16px 18px;
            margin-bottom: 18px;
            display: flex;
            gap: 14px;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap
        }

        .chips {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
            flex: 1 1 500px
        }

        .chip {
            background: #f6f2ec;
            border-radius: 20px;
            padding: 8px 14px;
            font-size: 9px;
            font-weight: 800;
            color: #6d6179
        }

        .chip.on {
            background: var(--purple);
            color: #fff
        }

        .range {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f6f2ec;
            border-radius: 20px;
            padding: 4px 6px 4px 12px;
            font-size: 9px;
            font-weight: 800;
            color: #6d6179
        }

        .range input {
            border: 0;
            background: transparent;
            outline: none;
            font-size: 10px;
            font-weight: 700;
            color: var(--purple);
            width: 112px
        }

        .filter-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end
        }

        /* ===== METRIK ===== */
        .grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px
        }

        .metric {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column
        }

        .metric-body {
            padding: 18px 18px 14px;
            flex: 1
        }

        .metric-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px
        }

        .metric-label {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .5px;
            text-transform: uppercase;
            line-height: 1.5
        }

        .metric-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #fff1bd;
            color: #c99417;
            display: grid;
            place-items: center;
            flex-shrink: 0
        }

        .metric-icon.v {
            background: #eee8ff;
            color: var(--purple)
        }

        .metric-icon.o {
            background: #ffe9d6;
            color: #d9772a
        }

        .metric-icon.r {
            background: #ffe0dd;
            color: #c62828
        }

        .metric-value {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--purple);
            margin-top: 12px
        }

        .metric-value small {
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: #6d6179
        }

        .metric-foot {
            background: #fbf6ef;
            padding: 12px 18px;
            font-size: 10px;
            color: #766957;
            line-height: 1.6;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center
        }

        .metric-foot b {
            color: #35256f
        }

        .metric.crit .metric-foot {
            background: #fff0ed;
            color: #c33737
        }

        .metric.crit .metric-value,
        .metric.crit .metric-label {
            color: var(--red)
        }

        .tagpill {
            background: var(--yellow);
            color: var(--purple);
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 8px;
            font-weight: 800;
            white-space: nowrap
        }

        .tagpill.dark {
            background: var(--purple);
            color: #fff
        }

        /* ===== BANNER ===== */
        .policy {
            background: linear-gradient(110deg, #30216f, #4b3693);
            border-radius: 14px;
            padding: 22px 24px;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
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

        .policy .per {
            font-size: 9px;
            font-weight: 700;
            margin-left: 8px;
            color: #e5defa
        }

        .policy h2 {
            color: #fff;
            font-size: 20px;
            margin: 10px 0 8px
        }

        .policy p {
            color: #e5defa;
            font-size: 10px;
            line-height: 1.8;
            max-width: 700px
        }

        /* ===== GRAFIK ===== */
        .panels {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 18px
        }

        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
            min-width: 0;
            display: flex;
            flex-direction: column
        }

        .eyebrow {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .6px;
            text-transform: uppercase
        }

        .panel h3 {
            font-size: 20px;
            margin: 4px 0 4px
        }

        .panel .sub {
            font-size: 10px;
            color: var(--muted);
            margin-bottom: 18px
        }

        .legend {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            margin-bottom: 16px
        }

        .legend i {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 2px;
            margin-right: 6px
        }

        .hbars {
            display: grid;
            gap: 16px;
            flex: 1;
            align-content: center;
            padding: 14px 0 22px
        }

        .hrow .lab {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            font-weight: 800;
            color: #5c4d3c;
            margin-bottom: 7px
        }

        .track {
            height: 26px;
            background: #f6f2ec;
            border-radius: 8px;
            overflow: hidden
        }

        .fill {
            height: 100%;
            border-radius: 8px;
            background: var(--purple);
            min-width: 4px
        }

        .fill.alt {
            background: var(--yellow)
        }

        .summary {
            background: #fbf6ef;
            border-radius: 10px;
            padding: 13px 15px;
            font-size: 10px;
            color: #766957;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            line-height: 1.6;
            align-items: center
        }

        .summary b {
            color: #35256f
        }

        .panel .btn {
            margin-top: 12px;
            align-self: flex-start
        }

        /* ===== SECTION ===== */
        .sec-head {
            margin: 26px 0 12px
        }

        .sec-head .eyebrow {
            color: #a27a1b
        }

        .sec-head h2 {
            font-size: 21px;
            margin-top: 3px
        }

        .ops {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px
        }

        .op {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0
        }

        .op .metric-icon {
            width: 46px;
            height: 46px;
            font-size: 18px
        }

        .op .eyebrow {
            font-size: 8px
        }

        .op strong {
            display: block;
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--purple);
            margin: 3px 0
        }

        .op strong small {
            font-family: 'DM Sans', sans-serif;
            font-size: 11px;
            font-weight: 500;
            color: #6d6179
        }

        .op span.n {
            font-size: 9px;
            color: var(--muted);
            display: block
        }

        .quick {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px
        }

        .quick a {
            display: flex;
            flex-direction: column;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            min-height: 190px
        }

        .quick a:hover {
            border-color: var(--purple);
            transform: translateY(-2px)
        }

        .quick .metric-icon {
            margin-bottom: 14px
        }

        .quick strong {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            color: #35256f;
            margin-bottom: 7px
        }

        .quick p {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.7;
            flex: 1
        }

        .quick em {
            font-style: normal;
            font-size: 10px;
            font-weight: 800;
            color: var(--purple);
            display: flex;
            justify-content: space-between;
            margin-top: 14px
        }

        .footer {
            padding: 26px;
            text-align: center;
            color: #928b99;
            font-size: 10px
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {

            .grid,
            .ops,
            .quick {
                grid-template-columns: repeat(2, 1fr)
            }

            .panels {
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

            .topbar {
                height: auto;
                padding: 12px;
                flex-wrap: wrap;
                gap: 10px
            }

            .grid,
            .ops,
            .quick {
                grid-template-columns: 1fr
            }

            .page-head,
            .policy {
                display: block
            }

            .policy .btn {
                margin-top: 14px
            }

            .content {
                padding: 16px 11px
            }
        }
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/laporan']) ?>

    <main class="main">

       <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Laporan Bisnis</b>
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
                    <h1>Laporan Bisnis</h1>
                    <div class="subtitle">
                        Pantau dan analisis seluruh aktivitas operasional Grosir Bu Dewi berdasarkan periode laporan terpilih secara menyeluruh.
                    </div>
                </div>
                <div class="sync"><i class="fa-regular fa-clock"></i> Terakhir sinkron: <?= date('d/m/Y H:i') ?> WIB</div>
            </div>

            <!-- ===== FILTER PERIODE ===== -->
            <form method="get" action="<?= site_url('pemilik/laporan') ?>" class="filters">
                <div class="chips">
                    <?php foreach ($rentang as $nama => $r): ?>
                        <?php $aktif = ($awal === $r[0] && $akhir === $r[1]); ?>
                        <a class="chip <?= $aktif ? 'on' : '' ?>" href="<?= esc($urlRentang($r[0], $r[1]), 'attr') ?>">
                            <?= $aktif ? '● ' : '' ?><?= esc($nama) ?>
                        </a>
                    <?php endforeach; ?>

                    <div class="range">
                        <i class="fa-regular fa-calendar"></i>
                        <input type="date" name="awal" value="<?= esc($awal) ?>">
                        –
                        <input type="date" name="akhir" value="<?= esc($akhir) ?>">
                    </div>
                </div>

                <div class="filter-actions">
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan') ?>"><i class="fa-solid fa-rotate"></i> Reset Filter</a>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Terapkan Filter</button>
                    <a class="btn btn-yellow" href="<?= site_url('pemilik/laporan/ekspor') . '?awal=' . urlencode($awal) . '&akhir=' . urlencode($akhir) ?>"><i class="fa-solid fa-download"></i> Ekspor Laporan</a>
                </div>
            </form>

            <!-- ===== METRIK ===== -->
            <section class="grid">
                <div class="metric">
                    <div class="metric-body">
                        <div class="metric-top">
                            <span class="metric-label">Total Pendapatan Penjualan</span>
                            <span class="metric-icon"><i class="fa-solid fa-cash-register"></i></span>
                        </div>
                        <div class="metric-value"><?= $rupiah($totalPendapatan) ?></div>
                    </div>
                    <div class="metric-foot">
                        <span><b>Catatan Eksplisit:</b> Pendapatan kotor dari transaksi penjualan, <b style="color:#c33737">BUKAN laba bersih.</b></span>
                    </div>
                </div>

                <div class="metric">
                    <div class="metric-body">
                        <div class="metric-top">
                            <span class="metric-label">Total Transaksi</span>
                            <span class="metric-icon v"><i class="fa-solid fa-receipt"></i></span>
                        </div>
                        <div class="metric-value"><?= number_format($totalTransaksi, 0, ',', '.') ?> <small>Struk</small></div>
                    </div>
                    <div class="metric-foot">
                        <span>Rata-rata <b><?= $rupiah($rataTransaksi) ?></b> per transaksi</span>
                    </div>
                </div>

                <div class="metric">
                    <div class="metric-body">
                        <div class="metric-top">
                            <span class="metric-label">Total Pembelian Kulakan</span>
                            <span class="metric-icon o"><i class="fa-solid fa-truck"></i></span>
                        </div>
                        <div class="metric-value"><?= $rupiah($totalPembelian) ?></div>
                    </div>
                    <div class="metric-foot">
                        <span>Faktur pembelian pada periode</span>
                        <span class="tagpill"><?= number_format($totalFaktur, 0, ',', '.') ?> Faktur</span>
                    </div>
                </div>

                <div class="metric">
                    <div class="metric-body">
                        <div class="metric-top">
                            <span class="metric-label">Batas Utang Pelanggan</span>
                            <span class="metric-icon"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                        </div>
                        <div class="metric-value"><?= $rupiah($totalUtang) ?></div>
                    </div>
                    <div class="metric-foot">
                        <span>Total batas utang pelanggan yang ditetapkan</span>
                    </div>
                </div>

                <div class="metric">
                    <div class="metric-body">
                        <div class="metric-top">
                            <span class="metric-label">Total Produk Aktif</span>
                            <span class="metric-icon v"><i class="fa-solid fa-box"></i></span>
                        </div>
                        <div class="metric-value"><?= number_format($totalProduk, 0, ',', '.') ?> <small>SKU</small></div>
                    </div>
                    <div class="metric-foot">
                        <span>SKU produk aktif terdaftar</span>
                    </div>
                </div>

                <div class="metric crit">
                    <div class="metric-body">
                        <div class="metric-top">
                            <span class="metric-label">Stok Menipis & Kritis</span>
                            <span class="metric-icon r"><i class="fa-solid fa-triangle-exclamation"></i></span>
                        </div>
                        <div class="metric-value"><?= number_format($totalKritis, 0, ',', '.') ?> <small style="color:#6d6179">Produk</small></div>
                    </div>
                    <div class="metric-foot">
                        <span><b style="color:#c33737"><?= number_format($totalStok, 2, ',', '.') ?></b> total unit stok tercatat</span>
                    </div>
                </div>
            </section>

            <!-- ===== BANNER ===== -->
            <section class="policy">
                <div>
                    <span class="tag">SOROTAN PERIODE</span><span class="per"><?= date('d/m/Y', strtotime($awal)) ?> – <?= date('d/m/Y', strtotime($akhir)) ?></span>
                    <h2>Ringkasan Operasional Grosir Bu Dewi</h2>
                    <p>Periode laporan <?= date('d/m/Y', strtotime($awal)) ?> sampai <?= date('d/m/Y', strtotime($akhir)) ?>. Gunakan ringkasan ini untuk memantau penjualan, pembelian, dan kondisi persediaan toko.</p>
                </div>
                <a class="btn btn-yellow" href="<?= site_url('pemilik/laporan/pembelian') ?>"><i class="fa-solid fa-cart-flatbed"></i> Siapkan Rencana Kulakan</a>
            </section>

            <!-- ===== GRAFIK (nilai total nyata periode terpilih) ===== -->
            <section class="panels">
                <div class="panel">
                    <span class="eyebrow">Tren Finansial</span>
                    <h3>Grafik Pendapatan Penjualan</h3>
                    <div class="sub">Ringkasan nilai penjualan pada periode terpilih</div>

                    <div class="legend">
                        <span><i style="background:var(--purple)"></i>Pendapatan Penjualan (<?= $rupiah($totalPendapatan) ?>)</span>
                        <span><i style="background:var(--yellow)"></i>Pembelian Kulakan (<?= $rupiah($totalPembelian) ?>)</span>
                    </div>

                    <div class="hbars">
                        <div class="hrow">
                            <div class="lab"><span>Pendapatan Penjualan</span><span><?= $rupiah($totalPendapatan) ?></span></div>
                            <div class="track"><div class="fill" style="width:<?= $persenJual ?>%"></div></div>
                        </div>
                        <div class="hrow">
                            <div class="lab"><span>Pembelian Kulakan</span><span><?= $rupiah($totalPembelian) ?></span></div>
                            <div class="track"><div class="fill alt" style="width:<?= $persenBeli ?>%"></div></div>
                        </div>
                    </div>

                    <div class="summary">
                        <span>Rata-rata per transaksi: <b><?= $rupiah($rataTransaksi) ?></b></span>
                        <span><b><?= number_format($totalTransaksi, 0, ',', '.') ?></b> transaksi</span>
                    </div>
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan/penjualan') ?>">Lihat Laporan Penjualan <i class="fa-solid fa-arrow-right"></i></a>
                </div>

                <div class="panel">
                    <span class="eyebrow">Alokasi Pasokan</span>
                    <h3>Grafik Pembelian Barang (Kulakan)</h3>
                    <div class="sub">Ringkasan pengeluaran pembelian pada periode terpilih</div>

                    <div class="legend">
                        <span><i style="background:#2c1a05"></i>Pengeluaran Kulakan (<?= $rupiah($totalPembelian) ?>)</span>
                        <span><i style="background:#8a7a2d"></i>Faktur (<?= number_format($totalFaktur, 0, ',', '.') ?>)</span>
                    </div>

                    <div class="hbars">
                        <div class="hrow">
                            <div class="lab"><span>Pengeluaran Kulakan</span><span><?= $rupiah($totalPembelian) ?></span></div>
                            <div class="track"><div class="fill" style="width:<?= $persenBeli ?>%;background:#2c1a05"></div></div>
                        </div>
                        <div class="hrow">
                            <div class="lab"><span>Pendapatan Penjualan (pembanding)</span><span><?= $rupiah($totalPendapatan) ?></span></div>
                            <div class="track"><div class="fill" style="width:<?= $persenJual ?>%;background:#8a7a2d"></div></div>
                        </div>
                    </div>

                    <div class="summary">
                        <span>Faktur pembelian: <b><?= number_format($totalFaktur, 0, ',', '.') ?></b></span>
                        <span>Rasio Kulakan/Jual: <b><?= $rasioBeli !== null ? number_format($rasioBeli, 1, ',', '.') . '%' : '-' ?></b></span>
                    </div>
                    <a class="btn btn-light" href="<?= site_url('pemilik/laporan/pembelian') ?>">Lihat Laporan Pembelian <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </section>

            <!-- ===== AKTIVITAS OPERASIONAL ===== -->
            <div class="sec-head">
                <span class="eyebrow">Aktivitas Toko Fisik & Digital</span>
                <h2>Ringkasan Aktivitas Operasional Grosir</h2>
            </div>
            <section class="ops">
                <div class="op">
                    <span class="metric-icon v"><i class="fa-solid fa-store"></i></span>
                    <div>
                        <span class="eyebrow">Penjualan</span>
                        <strong><?= number_format($totalTransaksi, 0, ',', '.') ?> <small>Transaksi</small></strong>
                        <span class="n">Transaksi penjualan tercatat</span>
                    </div>
                </div>
                <div class="op">
                    <span class="metric-icon o"><i class="fa-solid fa-truck-fast"></i></span>
                    <div>
                        <span class="eyebrow">Pembelian</span>
                        <strong><?= number_format($totalFaktur, 0, ',', '.') ?> <small>Faktur</small></strong>
                        <span class="n">Faktur pembelian tercatat</span>
                    </div>
                </div>
                <div class="op">
                    <span class="metric-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
                    <div>
                        <span class="eyebrow">Persediaan</span>
                        <strong><?= number_format($totalProduk, 0, ',', '.') ?> <small>Produk</small></strong>
                        <span class="n">Produk aktif terdaftar</span>
                    </div>
                </div>
                <div class="op">
                    <span class="metric-icon r"><i class="fa-solid fa-triangle-exclamation"></i></span>
                    <div>
                        <span class="eyebrow">Stok Kritis</span>
                        <strong style="color:var(--red)"><?= number_format($totalKritis, 0, ',', '.') ?> <small>Produk</small></strong>
                        <span class="n">Produk perlu diperiksa</span>
                    </div>
                </div>
            </section>

            <!-- ===== NAVIGASI CEPAT ===== -->
            <div class="sec-head">
                <span class="eyebrow">Akses Terperinci</span>
                <h2>Navigasi Cepat Modul Laporan</h2>
            </div>
            <section class="quick">
                <a href="<?= site_url('pemilik/laporan/penjualan') ?>">
                    <span class="metric-icon v"><i class="fa-solid fa-cash-register"></i></span>
                    <strong>Laporan Penjualan</strong>
                    <p>Riwayat transaksi, pendapatan, dan metode pembayaran.</p>
                    <em>Buka Laporan <i class="fa-solid fa-arrow-right"></i></em>
                </a>
                <a href="<?= site_url('pemilik/laporan/pembelian') ?>">
                    <span class="metric-icon o"><i class="fa-solid fa-cart-flatbed"></i></span>
                    <strong>Laporan Pembelian</strong>
                    <p>Faktur kulakan supplier dan riwayat pembelian.</p>
                    <em>Buka Laporan <i class="fa-solid fa-arrow-right"></i></em>
                </a>
                <a href="<?= site_url('pemilik/laporan/persediaan') ?>">
                    <span class="metric-icon" style="background:#f0edfc;color:var(--purple)"><i class="fa-solid fa-warehouse"></i></span>
                    <strong>Laporan Persediaan</strong>
                    <p>Audit stok toko, gudang, dan stok kritis.</p>
                    <em>Buka Laporan <i class="fa-solid fa-arrow-right"></i></em>
                </a>
                <a href="<?= site_url('pemilik/utang-pelanggan') ?>">
                    <span class="metric-icon"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                    <strong>Laporan Utang Pelanggan</strong>
                    <p>Pantau batas utang dan transaksi setoran pelanggan.</p>
                    <em>Buka Laporan <i class="fa-solid fa-arrow-right"></i></em>
                </a>
            </section>

            <div class="footer">© <?= date('Y') ?> Grosir Bu Dewi · Owner Management System</div>
        </div>
    </main>
</body>

</html>