<?php
// ===== DATA DASHBOARD DARI DATABASE =====
$formatRupiah = static fn($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');
$formatJumlah = static fn($angka) => number_format((float) $angka, 0, ',', '.');
$persentase = static function ($nilai, $total) {
    return $total > 0 ? round(($nilai / $total) * 100, 1) : 0;
};

$statistik = $statistik ?? [];
$ringkasanStok = $ringkasanStok ?? [];
$rekapKas = $rekapKas ?? [];
$pembayaranUtangHariIni = $pembayaranUtangHariIni ?? [];

$jumlahTransaksi = (int) ($statistik['jumlah_transaksi'] ?? 0);
$pendapatanHariIni = (float) ($statistik['pendapatan_hari_ini'] ?? 0);
$stokMenipisCount = (int) ($statistik['stok_menipis'] ?? 0);
$totalKategori = (int) ($statistik['total_kategori'] ?? 0);
$totalBarang = (int) ($statistik['total_barang'] ?? 0);
$totalUtang = (float) ($statistik['total_utang'] ?? 0);
$pesananAktif = (int) ($statistik['pesanan_aktif'] ?? 0);
$stokToko = (float) ($ringkasanStok['stok_toko'] ?? $statistik['stok_toko'] ?? 0);
$stokGudang = (float) ($ringkasanStok['stok_gudang'] ?? $statistik['stok_gudang'] ?? 0);

$stats = [
    ['UANG MASUK HARI INI', $formatRupiah($pendapatanHariIni), 'Jumlah uang dari penjualan hari ini', 'Jumlah penjualan yang sudah selesai.', 'fa-wallet', 'purple', 0],
    ['JUMLAH PENJUALAN', $formatJumlah($jumlahTransaksi), 'Penjualan yang sudah selesai hari ini', 'Jumlah nota penjualan hari ini.', 'fa-receipt', 'green', 0],
    ['PESANAN BELUM SELESAI', $formatJumlah($pesananAktif),  'Masih perlu diproses',  'Pesanan yang masih perlu ditangani.', 'fa-cart-shopping', 'yellow', 1],
    [ 'STOK HAMPIR HABIS', $formatJumlah($stokMenipisCount) . ' Barang',  'Jumlah barang hampir habis',  'Barang yang jumlahnya sudah sedikit atau habis.', 'fa-circle-exclamation', 'red', 0],
    [ 'UTANG PELANGGAN', $formatRupiah($totalUtang), $formatJumlah($statistik['jumlah_pelanggan_berutang'] ?? 0) .  ' pelanggan masih memiliki utang',  'Jumlah utang pelanggan yang belum dibayar.', 'fa-credit-card', 'orange', 0],
    [ 'JUMLAH BARANG', $formatJumlah($totalBarang) . ' SKU', $formatJumlah($totalKategori) .  ' jenis kategori',  'Jumlah barang yang terdaftar di toko.', 'fa-boxes-stacked', 'blue', 0]
];

$grafikPenjualan = $grafikPenjualan ?? [];
$nilaiMaksGrafik = max(array_column($grafikPenjualan ?: [['total' => 0]], 'total')) ?: 1;
$bars = [];
foreach ($grafikPenjualan as $g) {
    $hariLabel = date('d/m', strtotime($g['tanggal']));
    $tinggi = max(4, (float) $g['total'] / $nilaiMaksGrafik * 100);
    $bars[] = [$hariLabel, $tinggi, ((float) $g['total'] === (float) $nilaiMaksGrafik ? 'dark' : ''), ''];
}

$kategoriPenjualan = $kategoriPenjualan ?? [];
$totalKategoriPenjualan = array_sum(array_map(static fn($x) => (float) $x['total'], $kategoriPenjualan));
$paletKategori = ['#382575', '#f1ce4b', '#19b987', '#f47c25', '#a855f7', '#3385b9'];
$kategori = [];
foreach ($kategoriPenjualan as $i => $k) {
    $kategori[] = [
        $k['nama_kategori'],
        $persentase((float) $k['total'], $totalKategoriPenjualan),
        $formatRupiah($k['total']),
        $paletKategori[$i % count($paletKategori)]
    ];
}
$bagianDonut = [];
$akumulasiDonut = 0;
foreach ($kategori as $k) {
    $bagianDonut[] = $k[3] . ' ' . $akumulasiDonut . '% ' . ($akumulasiDonut + $k[1]) . '%';
    $akumulasiDonut += $k[1];
}
$donutStyle = $bagianDonut ? 'conic-gradient(' . implode(', ', $bagianDonut) . ')' : '#eee7df';

$produkMenipis = $produkMenipis ?? [];
$menipis = [];
foreach ($produkMenipis as $p) {
    $stokTokoItem = (float) ($p['stok_toko'] ?? 0);
    $stokGudangItem = (float) ($p['stok_gudang'] ?? 0);
    $stokTotalItem = (float) ($p['stok_total'] ?? 0);
    $kelas = $stokTotalItem <= 0 ? 'dark' : 'red';
    $menipis[] = [
        strtoupper(substr($p['nama_barang'], 0, 5)),
        $p['nama_barang'],
        'SKU: ' . $p['kode_barang'],
        $p['nama_kategori'],
        $formatJumlah($stokTokoItem) . ' ' . $p['singkatan'],
        $formatJumlah($stokGudangItem) . ' ' . $p['singkatan'],
        $formatJumlah($p['stok_minimum']) . ' ' . $p['singkatan'],
        $stokTotalItem <= 0 ?  'Habis' : 'Stok Menipis',
        $kelas,
         'Lihat Stok Barang',
        'btn-y'
    ];
}

$produkTerlaris = $produkTerlaris ?? [];
$nilaiMaksProduk = max(array_map(static fn($x) => (float) $x['jumlah_terjual'], $produkTerlaris ?: [['jumlah_terjual' => 0]])) ?: 1;
$terlaris = [];
foreach ($produkTerlaris as $i => $p) {
    $terlaris[] = [
        $p['nama_barang'],
        $p['nama_kategori'] ??  'Belum ada kategori',
        $formatJumlah($p['jumlah_terjual']) .  ' terjual',
        $formatRupiah($p['total_penjualan']),
        round((float) $p['jumlah_terjual'] / $nilaiMaksProduk * 100),
        $paletKategori[$i % count($paletKategori)]
    ];
}

$pesananTerbaru = $pesananTerbaru ?? [];
$online = [];
foreach ($pesananTerbaru as $p) {
    $status = $p['status_pesanan'] ??   'Belum ada informasi';
    $perluKonfirmasi = stripos($status, 'Menunggu') !== false;
    $online[] = [
        $p['kode_pesanan'],
        $p['nama_pelanggan'] ??  'Nama pelanggan belum tersedia',
        $p['sumber_pesanan'] ??  'Pesanan online',
        $formatRupiah($p['total_pesanan']),
        $p['metode_pembayaran'] ??  'Belum ada tanggal',
        (($p['status_pembayaran'] ?? '') === 'Lunas' ? 'green' : 'yellow'),
         'Diambil di toko',
        $status,
        $perluKonfirmasi ? 1 : 0
    ];
}

$pesananWhatsapp = $pesananWhatsapp ?? [];
$utangTerbaru = $utangTerbaru ?? [];
$utang = [];
foreach ($utangTerbaru as $u) {
    $batas = (float) ($u['total_utang'] ?? 0);
    $sisa = (float) ($u['sisa_utang'] ?? 0);
    $persenSisa = $batas > 0 ? min(100, round($sisa / $batas * 100)) : 0;
    $utang[] = [
        $u['nama_pelanggan'],
        !empty($u['tanggal_utang']) ? date('d/m/Y', strtotime($u['tanggal_utang'])) :  'Belum tersedia',
         'Batas pembayaran: ' . (!empty($u['jatuh_tempo']) ? date('d/m/Y', strtotime($u['jatuh_tempo'])) :  'Belum ada tanggal'),
        $formatRupiah($u['total_utang']),
        $formatRupiah($u['total_dibayar']),
        $formatRupiah($sisa),
        $persenSisa,
        $persenSisa >= 80 ?  'Utang masih banyak' :  'Masih dipantau',
        $persenSisa >= 80 ? '#df5148' : '#f4a62a'
    ];
}

$pembelianTerbaru = $pembelianTerbaru ?? [];
$faktur = [];
foreach ($pembelianTerbaru as $f) {
    $faktur[] = [
        $f['no_faktur'],
        $f['nama_supplier'] ??  'Nama pemasok belum tersedia',
        $f['sumber_pembelian'] ??  'Pembelian barang',
        !empty($f['tanggal_pembelian']) ? date('d/m/Y', strtotime($f['tanggal_pembelian'])) :  'Belum tersedia',
        $formatRupiah($f['total_pembelian']),
         'Barang sudah dicatat',
        'green',
        $f['status_pembayaran'] ??  'Belum ada informasi',
         'Lihat Detail'
    ];
}

$aktivitasTerbaru = $aktivitasTerbaru ?? [];
$aktivitas = [];
foreach ($aktivitasTerbaru as $a) {
    $aktivitas[] = [
        'fa-clock',
        ($a['aksi'] ?? 'Aktivitas') . ' ' . ($a['nama_tabel'] ?? ''),
        ($a['keterangan'] ?? '') . (!empty($a['nama_lengkap']) ? ' Oleh ' . $a['nama_lengkap'] : ''),
        !empty($a['created_at']) ? date('d/m/Y H:i', strtotime($a['created_at'])) : '',
        'purple'
    ];
}

$jumlahPembayaranUtang = (float) ($pembayaranUtangHariIni['total'] ?? 0);
$jumlahPembayaranUtangCount = (int) ($pembayaranUtangHariIni['jumlah_utang'] ?? 0);
$totalAov = $jumlahTransaksi > 0 ? $pendapatanHariIni / $jumlahTransaksi : 0;
$rekapTunai = (float) ($rekapKas['total_penjualan_tunai'] ?? 0);
$rekapQris = (float) ($rekapKas['total_penjualan_qris'] ?? 0);
$totalPengeluaran = (float) ($rekapKas['total_pengeluaran'] ?? ($pengeluaranHariIni ?? 0));
$tanggalTampil = date('l, d F Y');
$namaHari = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
$namaBulan = [
    'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
    'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
    'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
    'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
];
$tanggalTampil = strtr($tanggalTampil, $namaHari);
$tanggalTampil = strtr($tanggalTampil, $namaBulan);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Pemilik - Grosir Bu Dewi</title>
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
            --red: #df5148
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

        h3 {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            color: #35256f
        }

        .avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--yellow);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 10px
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
            font-size: 11px;
            font-weight: 700
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .search {
            padding: 9px 14px;
            width: 290px;
            border: 1px solid var(--line);
            background: #faf9f7;
            border-radius: 8px;
            font-size: 10px;
            color: var(--muted);
            font-weight: 400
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
            padding: 22px
        }

        /* ===== HERO ===== */
        .hero {
            background: linear-gradient(110deg, #30216f, #4b3693);
            color: #fff;
            padding: 28px;
            border-radius: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 16px
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            margin-bottom: 10px
        }

        .hero p {
            font-size: 11px;
            line-height: 1.8;
            color: #ded8ef;
            max-width: 640px
        }

        .hero-right {
            display: flex;
            gap: 10px
        }

        .hero-box {
            border: 1px solid #ffffff35;
            background: #ffffff14;
            border-radius: 12px;
            padding: 14px;
            width: 120px;
            text-align: center
        }

        .hero-box span {
            font-size: 8px;
            display: block;
            color: #ddd6ef;
            letter-spacing: 1px
        }

        .hero-box b {
            display: block;
            font-size: 20px;
            margin: 7px 0 4px
        }

        .hero-box small {
            font-size: 8px;
            color: #ddd6ef
        }

        .hero-box.gold span {
            color: var(--yellow)
        }

        /* ===== STATISTIK ===== */
        .stats {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px
        }

        .stat {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 13px;
            padding: 15px;
            min-height: 150px
        }

        .stat.hl {
            border: 2px solid var(--yellow)
        }

        .stat-head {
            display: flex;
            justify-content: space-between;
            gap: 5px
        }

        .stat-label {
            font-size: 8px;
            color: #927d68;
            font-weight: 800;
            line-height: 1.5;
            letter-spacing: .5px
        }

        .stat-icon {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            display: grid;
            place-items: center;
            font-size: 11px;
            flex-shrink: 0
        }

        .purple {
            background: #f0edfc;
            color: #49358e
        }

        .green {
            background: #e7f7f0;
            color: #159b72
        }

        .yellow {
            background: #fff5d9;
            color: #c99417
        }

        .red {
            background: #fff0ed;
            color: #d84d43
        }

        .orange {
            background: #fff2e5;
            color: #d77c28
        }

        .blue {
            background: #eaf4fb;
            color: #3385b9
        }

        .stat h2 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #39266f;
            margin: 12px 0 6px
        }

        .stat .l1 {
            font-size: 9px;
            font-weight: 700;
            color: var(--green);
            display: block;
            margin-bottom: 6px
        }

        .stat .l1.r {
            color: var(--red)
        }

        .stat .l1.o {
            color: #c47a1a
        }

        .stat .l2 {
            color: var(--muted);
            font-size: 8px;
            line-height: 1.5;
            display: block
        }

        /* ===== PANEL UMUM ===== */
        .panel {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 15px;
            padding: 20px;
            min-width: 0
        }

        .eyebrow {
            color: #48358a;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .6px;
            margin-bottom: 7px
        }

        .desc {
            color: var(--muted);
            font-size: 10px;
            margin-top: 6px;
            line-height: 1.6
        }

        .head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 16px
        }

        .row2 {
            display: grid;
            gap: 17px;
            margin-bottom: 18px
        }

        .r-main {
            grid-template-columns: 1.8fr 1fr
        }

        .r-even {
            grid-template-columns: 1fr 1.25fr
        }

        .r-eq {
            grid-template-columns: 1fr 1fr
        }

        .btn {
            padding: 10px 14px;
            background: var(--purple);
            color: #fff;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            gap: 8px;
            align-items: center;
            white-space: nowrap
        }

        .btn-light {
            background: #f6f2ec;
            color: var(--purple);
            border: 1px solid var(--line)
        }

        .btn-green {
            background: #16a477
        }

        .filters {
            display: flex;
            gap: 3px;
            background: #f6f2ec;
            padding: 4px;
            border-radius: 8px
        }

        .filters span {
            padding: 7px 10px;
            color: #927c63;
            font-size: 9px;
            border-radius: 6px
        }

        .filters .on {
            background: var(--purple);
            color: #fff;
            font-weight: 700
        }

        /* ===== GRAFIK ===== */
        .strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            background: #f8f5f0;
            border: 1px solid #eee6dc;
            border-radius: 11px;
            padding: 14px 6px;
            margin-bottom: 14px
        }

        .strip div {
            padding: 0 14px;
            border-right: 1px solid #e9dfd4
        }

        .strip div:last-child {
            border: 0
        }

        .strip span {
            display: block;
            color: #a18e7c;
            font-size: 9px;
            margin-bottom: 7px
        }

        .strip b {
            font-size: 15px;
            color: #39266f
        }

        .strip small {
            display: block;
            color: var(--green);
            margin-top: 5px;
            font-size: 9px
        }

        .chart {
            height: 220px;
            display: flex;
            align-items: flex-end;
            gap: 14px;
            padding: 10px 10px 0;
            margin-bottom: 28px;
            border-bottom: 1px solid var(--line);
            background: repeating-linear-gradient(to bottom, transparent 0, transparent 52px, #f3eee8 53px)
        }

        .bar-col {
            height: 100%;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            gap: 6px;
            position: relative
        }

        .bar {
            width: 100%;
            background: #e7dfd6;
            border-radius: 6px 6px 0 0;
            position: relative
        }

        .bar.dark {
            background: #382575
        }

        .bar.gold {
            background: #f1cf4c
        }

        .bar.empty {
            border: 1px dashed #d9d0c6;
            background: transparent;
            height: 12% !important
        }

        .tag {
            position: absolute;
            top: -18px;
            left: 50%;
            transform: translateX(-50%);
            background: #f1cf4c;
            color: #5a4410;
            font-size: 8px;
            padding: 2px 7px;
            border-radius: 4px;
            font-weight: 700
        }

        .bar-col small {
            font-size: 9px;
            line-height: 1.4;
            color: #9c9188;
            position: absolute;
            bottom: -23px;
            white-space: nowrap
        }

        .legend-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            column-gap: 16px;
            row-gap: 10px;
            margin-top: 0;
            padding-top: 2px;
            font-size: 9px;
            line-height: 1.6;
            color: #766957
        }

        .legend-line > span {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px
        }

        .legend-line > a {
            white-space: nowrap
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px
        }

        /* ===== DONUT ===== */
        .donut-area {
            display: flex;
            justify-content: center;
            padding: 20px
        }

        .donut {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(#382575 0 45%, #f1ce4b 45% 65%, #19b987 65% 80%, #f47c25 80% 90%, #a855f7 90%);
            display: grid;
            place-items: center;
            position: relative
        }

        .donut::before {
            content: "";
            position: absolute;
            width: 92px;
            height: 92px;
            background: #fff;
            border-radius: 50%
        }

        .donut-center {
            position: relative;
            text-align: center;
            font-size: 8px;
            color: #a0907d
        }

        .donut-center b {
            display: block;
            font-size: 15px;
            color: #39266f;
            margin-top: 4px
        }

        .legend-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10px;
            color: #766957;
            padding: 8px 0
        }

        .legend-row b {
            color: #39266f
        }

        .legend-row small {
            color: var(--muted);
            font-weight: 400
        }

        /* ===== KARTU PERSEDIAAN ===== */
        .stock-card {
            border: 1px solid #eee5d9;
            border-radius: 13px;
            padding: 18px
        }

        .stock-top {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-bottom: 14px
        }

        .stock-ico {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: var(--purple);
            color: var(--yellow);
            flex-shrink: 0
        }

        .stock-ico.o {
            background: #f4a62a;
            color: #fff
        }

        .stock-top h4 {
            font-size: 13px;
            color: #35256f
        }

        .stock-top p {
            font-size: 9px;
            color: var(--muted);
            margin-top: 3px
        }

        .chip {
            margin-left: auto;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            background: #e3f7ef;
            color: #168e68;
            white-space: nowrap
        }

        .chip.y {
            background: #fff1cf;
            color: #a27a1b
        }

        .mini {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px
        }

        .mini div {
            background: #faf8f4;
            border: 1px solid #f0ebe5;
            padding: 11px;
            border-radius: 9px;
            text-align: center
        }

        .mini span {
            display: block;
            color: var(--muted);
            font-size: 8px;
            margin-bottom: 7px;
            font-weight: 700
        }

        .mini b {
            font-size: 15px;
            color: #39266f
        }

        .mini b.r {
            color: var(--red)
        }

        .note {
            margin-top: 12px;
            padding: 10px;
            border-radius: 8px;
            font-size: 9px;
            display: flex;
            gap: 8px;
            line-height: 1.5
        }

        .note.y {
            background: #fff8e6;
            color: #a27a1b;
            border: 1px dashed #ecd9a0
        }

        .note.g {
            background: #eefaf4;
            color: #168e68;
            border: 1px solid #cdeedd
        }

        /* ===== TABEL ===== */
        .tw {
            overflow-x: auto;
            border: 1px solid #f0ebe5;
            border-radius: 11px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap
        }

        th {
            background: #f8f5f1;
            color: #978b7e;
            font-size: 9px;
            text-align: left;
            padding: 13px 10px
        }

        td {
            border-top: 1px solid #f0ebe5;
            padding: 13px 10px;
            font-size: 10px;
            color: #685f70;
            white-space: normal;
            vertical-align: middle
        }

        .pn {
            display: flex;
            gap: 10px;
            align-items: center
        }

        .pn i {
            font-style: normal;
            font-size: 7px;
            font-weight: 800;
            background: #fdf1d8;
            color: #a27a1b;
            padding: 9px 5px;
            border-radius: 8px;
            min-width: 38px;
            text-align: center
        }

        .pn b {
            display: block;
            color: #382d50;
            font-size: 10px
        }

        .pn small {
            color: var(--muted);
            font-size: 8px
        }

        .cat {
            background: #e8f1fb;
            color: #3385b9;
            padding: 4px 9px;
            border-radius: 6px;
            font-size: 8px;
            font-weight: 700
        }

        .pill {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 8px;
            font-weight: 800;
            display: inline-block;
            text-align: center
        }

        .pill.red {
            background: #ffe3df;
            color: #d64c43
        }

        .pill.yellow {
            background: #fff4d7;
            color: #b88318
        }

        .pill.green {
            background: #e7f7ef;
            color: #168e68
        }

        .pill.dark {
            background: #c4372d;
            color: #fff
        }

        .pill.gray {
            background: #f3efe9;
            color: #7a6c5c
        }

        .act {
            display: inline-block;
            padding: 9px 12px;
            border-radius: 7px;
            font-size: 9px;
            font-weight: 800;
            text-align: center
        }

        .btn-y {
            background: var(--yellow);
            color: #44336f
        }

        .btn-p {
            background: var(--purple);
            color: #fff
        }

        .btn-o {
            border: 1px solid #ddd3c8;
            color: var(--purple);
            background: #fff
        }

        .sub {
            margin: 22px 0 12px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            font-weight: 800;
            color: #c4372d
        }

        .sub small {
            color: var(--muted);
            font-weight: 400
        }

        /* ===== DAFTAR (terlaris, WA, aktivitas) ===== */
        .fm {
            display: grid;
            gap: 18px;
            margin-top: 18px
        }

        .fm-top {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            margin-bottom: 8px;
            gap: 8px
        }

        .fm-top span {
            font-weight: 700;
            color: #382d50
        }

        .fm-top small {
            color: var(--muted)
        }

        .rank {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--yellow);
            display: inline-grid;
            place-items: center;
            font-size: 9px;
            font-weight: 800;
            margin-right: 8px
        }

        .progress {
            height: 6px;
            background: #f0ece7;
            border-radius: 8px
        }

        .progress i {
            display: block;
            height: 100%;
            border-radius: 8px
        }

        .tip {
            margin-top: 24px;
            padding: 12px;
            background: #faf8f4;
            border: 1px dashed #e4dbd0;
            border-radius: 9px;
            font-size: 9px;
            color: #8f8272
        }

        .wa {
            border: 1px solid #eee5d9;
            border-radius: 12px;
            padding: 15px;
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center
        }

        .wa b {
            font-size: 11px;
            color: #35256f
        }

        .wa p {
            font-size: 9px;
            color: var(--muted);
            margin: 6px 0;
            line-height: 1.5
        }

        .ph {
            background: #e3f7ef;
            color: #168e68;
            font-size: 8px;
            padding: 2px 7px;
            border-radius: 4px;
            margin-left: 6px
        }

        .wa-btn {
            display: grid;
            gap: 7px;
            text-align: center;
            min-width: 90px
        }

        .limit {
            height: 5px;
            background: #f0ece7;
            border-radius: 5px;
            margin-bottom: 5px
        }

        .limit i {
            display: block;
            height: 100%;
            border-radius: 5px
        }

        .cust small {
            display: block;
            color: var(--muted);
            font-size: 8px;
            margin-top: 3px;
            line-height: 1.4
        }

        .cust b {
            color: #382d50
        }

        /* ===== RIWAYAT & TUTUP TOKO ===== */
        .tl {
            display: grid;
            gap: 20px;
            margin-top: 22px
        }

        .tl-row {
            display: flex;
            gap: 12px;
            align-items: flex-start
        }

        .tl-ico {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            font-size: 12px
        }

        .tl-row b {
            font-size: 11px;
            color: #35256f
        }

        .tl-row p {
            font-size: 9px;
            color: var(--muted);
            margin-top: 4px;
            line-height: 1.5
        }

        .tl-row time {
            margin-left: auto;
            font-size: 8px;
            color: var(--muted);
            white-space: nowrap
        }

        .close-panel {
            background: linear-gradient(160deg, #30216f, #3c2a85);
            color: #fff;
            border-radius: 15px;
            padding: 22px
        }

        .close-panel .eyebrow {
            color: var(--yellow)
        }

        .close-panel h3 {
            color: #fff
        }

        .close-note {
            margin: 16px 0;
            padding: 12px;
            background: #ffffff14;
            border: 1px solid #ffffff25;
            border-radius: 9px;
            font-size: 9px;
            line-height: 1.7;
            color: #ded8ef
        }

        .close-note b {
            color: var(--yellow)
        }

        .rk {
            display: flex;
            justify-content: space-between;
            padding: 13px 0;
            border-bottom: 1px solid #ffffff18;
            font-size: 10px;
            color: #ded8ef
        }

        .rk b {
            color: #fff
        }

        .rk b.y {
            color: var(--yellow)
        }

        .print {
            display: block;
            text-align: center;
            background: var(--yellow);
            color: var(--purple);
            padding: 13px;
            border-radius: 9px;
            font-weight: 800;
            font-size: 11px;
            margin: 22px 0 10px
        }

        .close-panel small {
            display: block;
            text-align: center;
            font-size: 8px;
            color: #a69acb
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(3, 1fr)
            }

            .r-main,
            .r-even,
            .r-eq {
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

            .hero {
                flex-direction: column;
                align-items: flex-start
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

            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .mini,
            .strip {
                grid-template-columns: 1fr
            }

            .topbar {
                height: auto;
                padding: 12px;
                flex-wrap: wrap;
                gap: 10px
            }
        }
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/dashboard']) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div><i class="fa-solid fa-house"></i> &nbsp;Dashboard</div>
            <div class="topbar-right">
                <div class="search"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari beras, transaksi, faktur supplier, nama...</div>
                <form method="get" action="<?= base_url('pemilik/dashboard') ?>" style="display:flex;align-items:center">
                    <select name="id_toko" onchange="this.form.submit()" aria-label="Filter toko"
                        style="border:1px solid var(--line);background:#faf9f7;color:var(--purple);padding:9px 12px;border-radius:8px;font-size:10px;font-weight:700;max-width:190px">
                        <option value="">Semua Toko</option>
                        <?php foreach (($daftarToko ?? []) as $toko): ?>
                            <option value="<?= esc($toko['id_toko']) ?>" <?= (isset($idTokoTerpilih) && (int) $idTokoTerpilih === (int) $toko['id_toko']) ? 'selected' : '' ?>>
                                <?= esc($toko['nama_toko']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <div class="seg"><span class="on">Hari Ini</span><span>Minggu Ini</span><span>Bulan Ini</span></div>
                <div class="icon-btn"><i class="fa-regular fa-calendar"></i></div>
                <div class="icon-btn"><i class="fa-regular fa-bell"></i><span class="dot-r"></span></div>
                <a href="#" class="quick"><i class="fa-regular fa-circle-dot"></i> Menu Pintas <i class="fa-solid fa-chevron-down"></i></a>
            </div>
        </header>

        <div class="content">

            <!-- ===== HERO SELAMAT DATANG ===== -->
            <section class="hero">
                <div>
                    <h1>Selamat Datang, <?= esc($namaPemilik ?? 'Pemilik') ?>!</h1>
                    <p>Lihat jumlah penjualan, pesanan pelanggan, utang, dan stok barang di <?= esc($namaTokoTerpilih ?? 'Semua Toko') ?> hari ini (<b><?= esc($tanggalTampil) ?></b>). Angka ini berasal dari catatan transaksi toko.</p>
                </div>
                <div class="hero-right">
                    <div class="hero-box"><span>PENJUALAN BULAN INI</span><b style="font-size:15px"><?= esc($formatRupiah($statistik['penjualan_bulan'] ?? 0)) ?></b><small>Transaksi selesai</small></div>
                    <div class="hero-box gold"><span>JUMLAH STOK TERSEDIA</span><b style="font-size:17px"><?= esc($formatJumlah($stokToko + $stokGudang)) ?></b><small>Unit tercatat</small></div>
                </div>
            </section>

            <!-- ===== KARTU STATISTIK ===== -->
            <section class="stats">
                <?php foreach ($stats as $s): ?>
                    <article class="stat <?= $s[6] ? 'hl' : '' ?>">
                        <div class="stat-head">
                            <span class="stat-label"><?= esc($s[0]) ?></span>
                            <span class="stat-icon <?= $s[5] ?>"><i class="fa-solid <?= $s[4] ?>"></i></span>
                        </div>
                        <h2><?= esc($s[1]) ?></h2>
                        <span class="l1 <?= $s[5] === 'red' ? 'r' : ($s[5] === 'orange' ? 'o' : '') ?>"><?= esc($s[2]) ?></span>
                        <span class="l2"><?= esc($s[3]) ?></span>
                    </article>
                <?php endforeach; ?>
            </section>

            <!-- ===== GRAFIK + DONUT ===== -->
            <section class="row2 r-main">
                <article class="panel">
                    <div class="head">
                        <div>
                            <div class="eyebrow">GRAFIK PENJUALAN DAN UANG MASUK</div>
                            <h3>Ringkasan Uang Masuk Hari Ini</h3>
                            <p class="desc">Lihat uang yang diterima dari pembayaran tunai, QRIS, dan pembayaran utang.</p>
                        </div>
                        <div class="filters"><span class="on">Per Hari</span><span>Mingguan</span><span>Bulanan</span><span>Tahunan</span></div>
                    </div>

                    <div class="strip">
                        <div><span>Penjualan Tunai dan QRIS Hari Ini</span><b><?= esc($formatRupiah($rekapTunai + $rekapQris)) ?></b><small>Jumlah uang yang diterima hari ini</small></div>
                        <div><span>Pembayaran Utang yang Diterima</span><b><?= esc($formatRupiah($jumlahPembayaranUtang)) ?></b><small style="color:#6b79b5"><?= esc($jumlahPembayaranUtangCount) ?> pelanggan membayar utang</small></div>
                        <div><span>Rata-rata Belanja per Transaksi</span><b><?= esc($formatRupiah($totalAov)) ?></b><small style="color:#6b79b5"><?= esc($formatJumlah($jumlahTransaksi)) ?> transaksi selesai</small></div>
                    </div>

                    <div class="chart">
                        <?php foreach ($bars as $b): ?>
                            <div class="bar-col">
                                <div class="bar <?= $b[2] ?>" style="height:<?= $b[1] ?>%">
                                    <?php if ($b[3]): ?><span class="tag"><?= esc($b[3]) ?></span><?php endif; ?>
                                </div>
                                <small><?= esc($b[0]) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="legend-line">
                        <span><i class="dot" style="background:#382575"></i>Pembelian Langsung di Kasir &nbsp;&nbsp; <i class="dot" style="background:#f1cf4c"></i>Pesanan dari Website dan WhatsApp</span>
                        <a href="<?= base_url('pemilik/laporan') ?>" style="color:var(--purple);font-weight:700"> Lihat Laporan →</a>
                    </div>
                </article>

                <article class="panel">
                    <div class="head">
                        <div class="eyebrow" style="margin:0">PENJUALAN BARANG</div><i class="fa-solid fa-ellipsis-vertical" style="color:#bbb"></i>
                    </div>
                    <h3>Penjualan Berdasarkan Jenis Barang</h3>
                    <div class="donut-area">
                        <div class="donut" style="background:<?= esc($donutStyle) ?>">
                            <div class="donut-center">TOTAL OMZET<b><?= esc($formatRupiah($totalKategoriPenjualan)) ?></b></div>
                        </div>
                    </div>
                    <?php foreach ($kategori as $k): ?>
                        <div class="legend-row">
                            <span><i class="dot" style="background:<?= $k[3] ?>"></i><?= esc($k[0]) ?></span>
                            <span><b><?= $k[1] ?>%</b> <small>(<?= esc($k[2]) ?>)</small></span>
                        </div>
                    <?php endforeach; ?>
                    <a href="<?= base_url('pemilik/laporan') ?>" class="btn btn-light" style="width:100%;justify-content:center;margin-top:12px"><i class="fa-solid fa-download"></i> Unduh Laporan Penjualan per Jenis Barang</a>
                </article>
            </section>

            <!-- ===== MONITORING PERSEDIAAN TOKO VS GUDANG ===== -->
            <section class="panel" style="margin-bottom:18px">
                <div class="head">
                    <div>
                        <div class="eyebrow"><i class="fa-solid fa-clipboard-list"></i> PEMERIKSAAN STOK BARANG</div>
                        <h3>Perbandingan Stok Toko dan Gudang</h3>
                        <p class="desc">Lihat jumlah barang yang tersedia di toko dan di gudang.</p>
                    </div>
                    <div style="display:flex;gap:10px">
                        <a href="<?= base_url('pemilik/persediaan') ?>" class="btn"><i class="fa-solid fa-right-left"></i> Pindahkan Barang dari Gudang ke Toko</a>
                        <a href="<?= base_url('pemilik/persediaan') ?>" class="btn btn-light">Lihat Semua Stok Barang</a>
                    </div>
                </div>

                <div class="row2 r-eq" style="margin-bottom:0">
                    <div class="stock-card">
                        <div class="stock-top">
                            <div class="stock-ico"><i class="fa-solid fa-store"></i></div>
                            <div>
                                <h4>Stok Barang di Toko</h4>
                                <p>Barang yang tersedia untuk dibeli pelanggan.</p>
                            </div>
                            <span class="chip"><?= $stokMenipisCount > 0 ? 'Perlu Diperiksa' : 'Stok Aman' ?></span>
                        </div>
                        <div class="mini">
                            <div><span>JUMLAH STOK DI TOKO</span><b><?= esc($formatJumlah($stokToko)) ?></b></div>
                            <div><span style="color:var(--red)">BARANG HAMPIR HABIS</span><b class="r"><?= esc($stokMenipisCount) ?> SKU</b></div>
                            <div><span>JUMLAH JENIS BARANG</span><b><?= esc($formatJumlah($ringkasanStok['jenis_barang'] ?? 0)) ?> SKU</b></div>
                        </div>
                        <div class="note y"><i class="fa-solid fa-circle-exclamation"></i> <?= esc($stokMenipisCount) ?> barang berada pada atau di bawah batas minimum stok berdasarkan filter toko yang dipilih.</div>
                    </div>

                    <div class="stock-card">
                        <div class="stock-top">
                            <div class="stock-ico o"><i class="fa-solid fa-warehouse"></i></div>
                            <div>
                                <h4>Stok Barang di Gudang</h4>
                                <p>Jumlah barang yang tersimpan di gudang.</p>
                            </div>
                            <span class="chip y">Jumlah stok saat ini</span>
                        </div>
                        <div class="mini">
                            <div><span>JUMLAH STOK DI GUDANG</span><b><?= esc($formatJumlah($stokGudang)) ?></b></div>
                            <div><span>PEMBELIAN HARI INI</span><b><?= esc($formatJumlah(count(array_filter($pembelianTerbaru ?? [], static fn($x) => !empty($x['tanggal_pembelian']) && date('Y-m-d', strtotime($x['tanggal_pembelian'])) === date('Y-m-d'))))) ?> Nota</b></div>
                            <div><span>JUMLAH JENIS BARANG</span><b><?= esc($formatJumlah($ringkasanStok['jenis_barang'] ?? 0)) ?> SKU</b></div>
                        </div>
                        <div class="note g"><i class="fa-solid fa-circle-check"></i> Jumlah stok gudang dihitung dari catatan persediaan pada database untuk filter toko yang dipilih.</div>
                    </div>
                </div>

                <div class="sub"><span><i class="fa-solid fa-circle-exclamation"></i> Daftar Barang yang Hampir Habis</span><small>Data dari catatan toko</small></div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Barang dan Kode</th>
                                <th>Kategori</th>
                                <th>Stok Toko</th>
                                <th>Stok Gudang</th>
                                <th>Batas Stok Minimum</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menipis as $p): ?>
                                <tr>
                                    <td>
                                        <div class="pn"><i><?= esc($p[0]) ?></i>
                                            <div><b><?= esc($p[1]) ?></b><small><?= esc($p[2]) ?></small></div>
                                        </div>
                                    </td>
                                    <td><span class="cat"><?= esc($p[3]) ?></span></td>
                                    <td><b style="color:<?= $p[8] === 'red' || $p[8] === 'dark' ? '#d64c43' : '#382d50' ?>"><?= esc($p[4]) ?></b></td>
                                    <td><?= esc($p[5]) ?></td>
                                    <td><?= esc($p[6]) ?></td>
                                    <td><span class="pill <?= $p[8] ?>"><?= esc($p[7]) ?></span></td>
                                    <td><a href="<?= base_url('pemilik/pembelian') ?>" class="act <?= $p[10] ?>"><?= esc($p[9]) ?></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ===== BARANG TERLARIS + PESANAN ONLINE ===== -->
            <section class="row2 r-even">
                <article class="panel">
                    <div class="head">
                        <div>
                            <div class="eyebrow">BARANG YANG PALING LAKU</div>
                            <h3>Barang Paling Laku Minggu Ini</h3>
                        </div>
                        <a href="<?= base_url('pemilik/laporan') ?>" style="font-size:10px;font-weight:700">Lihat Laporan</a>
                    </div>
                    <div class="fm">
                        <?php foreach ($terlaris as $i => $t): ?>
                            <div>
                                <div class="fm-top">
                                    <span><i class="rank"><?= $i + 1 ?></i><?= esc($t[0]) ?> <small class="cat" style="margin-left:4px"><?= esc($t[1]) ?></small></span>
                                    <span><?= esc($t[2]) ?> <small>(<?= esc($t[3]) ?>)</small></span>
                                </div>
                                <div class="progress"><i style="width:<?= $t[4] ?>%;background:<?= $t[5] ?>"></i></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="tip"><i class="fa-solid fa-lightbulb"></i> Saran: Perbanyak stok Beras & Minyak sebelum hari Jumat (kulakan warung mitra meningkat).</div>
                </article>

                <article class="panel">
                    <div class="head">
                        <div>
                            <div class="eyebrow"><i class="fa-solid fa-bag-shopping"></i> PESANAN DARI WEBSITE</div>
                            <h3>Pesanan yang Perlu Diperiksa</h3>
                            <p class="desc">Setiap pesanan dari website perlu diperiksa terlebih dahulu. Pelanggan mengambil barang langsung di toko.</p>
                        </div>
                        <span class="pill dark" style="background:#df5148;white-space:nowrap">3 Pesanan Perlu Diperiksa</span>
                    </div>
                    <div class="tw">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kode Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Total Pesanan</th>
                                    <th>Cara Bayar</th>
                                    <th>Cara Mengambil Barang</th>
                                    <th>Status</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($online as $o): ?>
                                    <tr>
                                        <td><b style="color:var(--purple)"><?= esc($o[0]) ?></b></td>
                                        <td class="cust"><b><?= esc($o[1]) ?></b><small><?= esc($o[2]) ?></small></td>
                                        <td><b style="color:#382d50"><?= esc($o[3]) ?></b></td>
                                        <td><span class="pill <?= $o[5] ?>"><?= esc($o[4]) ?></span></td>
                                        <td><span class="pill gray"><?= esc($o[6]) ?></span></td>
                                        <td><span class="pill <?= $o[8] ? 'yellow' : 'green' ?>"><?= esc($o[7]) ?></span></td>
                                        <td>
                                            <?php if ($o[8]): ?>
                                                <a href="<?= base_url('pemilik/pesanan-online') ?>" class="act btn-p" style="display:block;margin-bottom:5px">Setujui Pesanan</a>
                                                <a href="#" class="act btn-o" style="display:block;color:var(--red)">Batalkan</a>
                                            <?php else: ?>
                                                <a href="<?= base_url('pemilik/pesanan-online') ?>" class="act btn-o">Lihat Nota</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>

            <!-- ===== WHATSAPP + BUKU UTANG ===== -->
            <section class="row2 r-even">
                <article class="panel">
                    <div class="head">
                        <div>
                            <div class="eyebrow" style="color:#16a477"><i class="fa-brands fa-whatsapp"></i> PESANAN MELALUI WHATSAPP</div>
                            <h3>Catatan Pesanan dari WhatsApp</h3>
                            <p class="desc">Pesanan yang masuk melalui WhatsApp dicatat oleh pemilik atau karyawan ke dalam sistem.</p>
                        </div>
                        <a href="<?= base_url('pemilik/pesanan-whatsapp') ?>" class="btn btn-green"><i class="fa-solid fa-pen"></i> Catat Pesanan WhatsApp</a>
                    </div>
                    <?php if (!empty($pesananWhatsapp)): ?>
                        <?php foreach ($pesananWhatsapp as $wa): ?>
                            <div class="wa">
                                <div>
                                    <b><?= esc($wa['nama_pelanggan'] ??  'Nama pelanggan belum tersedia') ?></b>
                                    <?php if (!empty($wa['no_hp'])): ?><span class="ph"><?= esc($wa['no_hp']) ?></span><?php endif; ?>
                                    <p><?= esc($wa['kode_pesanan']) ?> • <?= esc($wa['sumber_pesanan']) ?> • <?= esc($wa['tanggal_pesanan'] ? date('d/m/Y H:i', strtotime($wa['tanggal_pesanan'])) : '') ?></p>
                                    <b style="font-size:10px">Total: <?= esc($formatRupiah($wa['total_pesanan'])) ?> • <?= esc($wa['metode_pembayaran'] ??  'Belum ada tanggal') ?></b>
                                </div>
                                <div class="wa-btn"><span class="pill yellow"><?= esc($wa['status_pesanan']) ?></span><a href="<?= base_url('pemilik/pesanan-whatsapp') ?>" class="act btn-y">Lihat Detail Pesanan</a></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="tip">Belum ada pesanan WhatsApp untuk filter toko dan periode hari ini.</div>
                    <?php endif; ?>
                </article>

                <article class="panel">
                    <div class="head">
                        <div>
                            <div class="eyebrow"><i class="fa-solid fa-book"></i> CATATAN UTANG PELANGGAN</div>
                            <h3>Pemantauan Utang Pelanggan</h3>
                            <p class="desc"><b style="color:var(--red)">Penting:</b> Batas utang setiap pelanggan paling banyak Rp 1.000.000. Pesanan dari website tidak bisa dibayar dengan utang.</p>
                        </div>
                        <a href="<?= base_url('pemilik/utang-pelanggan') ?>" class="btn"><i class="fa-solid fa-plus"></i> Catat Pembayaran Utang</a>
                    </div>
                    <div class="tw">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Pelanggan</th>
                                    <th>Tanggal Utang</th>
                                    <th>Jumlah Utang</th>
                                    <th>Sudah Dibayar</th>
                                    <th>Sisa yang Belum Dibayar</th>
                                    <th>Batas Utang (Rp 1 Juta)</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($utang as $u): ?>
                                    <tr>
                                        <td class="cust"><b><?= esc($u[0]) ?></b><small><?= esc($u[2]) ?></small></td>
                                        <td><?= esc($u[1]) ?></td>
                                        <td><?= esc($u[3]) ?></td>
                                        <td><?= esc($u[4]) ?></td>
                                        <td><b style="color:<?= $u[6] ? '#d64c43' : '#16a477' ?>"><?= esc($u[5]) ?></b></td>
                                        <td style="min-width:110px">
                                            <div class="limit"><i style="width:<?= max($u[6], 4) ?>%;background:<?= $u[8] ?>"></i></div><small style="font-size:8px;color:<?= $u[8] ?>;font-weight:700"><?= esc($u[7]) ?></small>
                                        </td>
                                        <td><?php if ($u[6]): ?><a href="<?= base_url('pemilik/utang-pelanggan') ?>" class="act btn-y">Bayar Utang</a><?php else: ?><small style="color:var(--muted)">Sudah Lunas</small><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>

            <!-- ===== FAKTUR KULAKAN + RETUR ===== -->
            <section class="row2 r-even">
                <article class="panel">
                    <div class="head">
                        <div>
                            <div class="eyebrow"><i class="fa-solid fa-truck-ramp-box"></i> PEMBELIAN BARANG DARI PEMASOK</div>
                            <h3>Nota Pembelian Barang</h3>
                            <p class="desc">Periksa barang yang datang dan cocokkan dengan nota dari pemasok.</p>
                        </div>
                        <a href="<?= base_url('pemilik/pembelian') ?>" class="btn"><i class="fa-solid fa-plus"></i> Catat Pembelian Barang</a>
                    </div>
                    <div class="tw">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nomor Nota</th>
                                    <th>Nama Pemasok</th>
                                    <th>Tanggal</th>
                                    <th>Jumlah Pembelian</th>
                                    <th>Keterangan Barang</th>
                                    <th>Pembayaran</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($faktur as $f): ?>
                                    <tr>
                                        <td><b style="color:var(--purple)"><?= esc($f[0]) ?></b></td>
                                        <td class="cust"><b><?= esc($f[1]) ?></b><small><?= esc($f[2]) ?></small></td>
                                        <td><?= esc($f[3]) ?></td>
                                        <td><b style="color:#382d50"><?= esc($f[4]) ?></b></td>
                                        <td><span class="pill <?= $f[6] ?>"><?= esc($f[5]) ?></span></td>
                                        <td><span class="pill gray"><?= esc($f[7]) ?></span></td>
                                        <td><a href="<?= base_url('pemilik/pembelian') ?>" class="act btn-o"><?= esc($f[8]) ?></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="panel">
                    <div class="head">
                        <div>
                            <div class="eyebrow" style="color:#d77c28"><i class="fa-solid fa-triangle-exclamation"></i> BARANG RUSAK DAN RETUR</div>
                            <h3>Barang Rusak atau Kedaluwarsa</h3>
                            <p class="desc">Catat barang yang rusak atau sudah melewati tanggal kedaluwarsa agar bisa ditangani.</p>
                        </div>
                        <span class="pill dark" style="background:#df5148;white-space:nowrap">2 Catatan Baru</span>
                    </div>
                    <div class="wa" style="border-color:#f6d9d4;display:block">
                        <div style="display:flex;justify-content:space-between"><b>Minyak Kelapa Barco (Bocor)</b><span class="pill dark" style="background:#df5148">Kemasan Rusak</span></div>
                        <p>Jumlah: 2 Pouch &nbsp;&nbsp;&nbsp; Tercatat: 18 Mar (Karyawan)</p>
                        <div style="display:flex;justify-content:space-between;align-items:center"><b style="color:var(--red);font-size:9px">Disimpan untuk Dikembalikan</b><a href="<?= base_url('pemilik/retur') ?>" class="act btn-o" style="color:var(--red)">Klaim Retur</a></div>
                    </div>
                    <div class="wa" style="border-color:#f5e3c4;display:block">
                        <div style="display:flex;justify-content:space-between"><b>Biskuit Roma Kelapa 300g</b><span class="pill yellow" style="background:#f4a62a;color:#fff">Kedaluwarsa dalam 7 Hari</span></div>
                        <p>Jumlah: 14 Bungkus &nbsp;&nbsp;&nbsp; Tanggal Kedaluwarsa: 25 Mar 2025</p>
                        <div style="display:flex;justify-content:space-between;align-items:center"><b style="color:#a27a1b;font-size:9px">Saran: Jual dengan Potongan Harga 50%</b><a href="#" class="act btn-y">Buat Potongan Harga</a></div>
                    </div>
                </article>
            </section>

            <!-- ===== RIWAYAT + LAPORAN TUTUP TOKO ===== -->
            <section class="row2 r-even">
                <article class="panel">
                    <div class="eyebrow"><i class="fa-solid fa-clock-rotate-left"></i> RIWAYAT KEGIATAN TOKO</div>
                    <h3>Kegiatan Terbaru di Toko</h3>
                    <div class="tl">
                        <?php foreach ($aktivitas as $a): ?>
                            <div class="tl-row">
                                <div class="tl-ico <?= $a[4] ?>"><i class="fa-solid <?= $a[0] ?>"></i></div>
                                <div><b><?= esc($a[1]) ?></b>
                                    <p><?= esc($a[2]) ?></p>
                                </div>
                                <time><?= esc($a[3]) ?></time>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>

                <article class="close-panel">
                    <div class="head" style="margin-bottom:0">
                        <div>
                            <div class="eyebrow">LAPORAN PENUTUPAN TOKO HARI INI</div>
                            <h3>Ringkasan Uang Masuk dan Keluar Hari Ini</h3>
                        </div>
                        <i class="fa-regular fa-file-lines" style="color:var(--yellow)"></i>
                    </div>
                    <div class="close-note"><b>Catatan:</b> Angka di bawah menunjukkan uang masuk dan uang keluar hari ini. Angka ini belum dikurangi modal barang, biaya sewa, dan gaji karyawan, sehingga belum menunjukkan keuntungan bersih.</div>
                    <div class="rk"><span>Jumlah Penjualan Hari Ini</span><b><?= esc($formatRupiah($pendapatanHariIni)) ?></b></div>
                    <div class="rk"><span>Jumlah Nota Penjualan</span><b><?= esc($formatJumlah($jumlahTransaksi)) ?> Transaksi</b></div>
                    <div class="rk"><span>Uang Pembayaran Utang yang Diterima</span><b class="y"><?= esc($formatRupiah($jumlahPembayaranUtang)) ?></b></div>
                    <div class="rk"><span>Jumlah Pengeluaran Hari Ini</span><b><?= esc($formatRupiah($totalPengeluaran)) ?></b></div>
                    <div class="rk" style="border:0"><span>Pesanan dari Website dan WhatsApp</span><b><?= esc($formatJumlah($statistik['pesanan_hari_ini'] ?? 0)) ?> Pesanan</b></div>
                    <a href="<?= base_url('pemilik/laporan') ?>" class="print"><i class="fa-solid fa-print"></i> Cetak Ringkasan Hari Ini</a>
                    <small>Laporan ini dibuat otomatis untuk disimpan sebagai catatan toko.</small>
                </article>
            </section>

        </div>
    </main>
</body>

</html>