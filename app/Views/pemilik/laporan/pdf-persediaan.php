<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 24px 28px; }
    body { font-family: DejaVu Sans, sans-serif; color:#30284b; font-size:9px; }
    h1 { font-size:19px; margin:0 0 5px; color:#30216f; }
    h2 { font-size:12px; margin:18px 0 8px; color:#30216f; }
    .muted { color:#766f7c; }
    .header { border-bottom:2px solid #30216f; padding-bottom:10px; margin-bottom:12px; }
    .meta { width:100%; margin:10px 0 14px; border-collapse:collapse; }
    .meta td { border:1px solid #e5dfd7; padding:7px; background:#faf8f4; }
    .stats { width:100%; border-collapse:collapse; margin-bottom:14px; }
    .stats th { background:#30216f; color:#fff; padding:8px; text-align:left; }
    .stats td { border:1px solid #e5dfd7; padding:8px; font-weight:bold; }
    table.data { width:100%; border-collapse:collapse; }
    .data th { background:#30216f; color:#fff; padding:7px 5px; text-align:left; }
    .data td { border:1px solid #ded8d0; padding:6px 5px; }
    .right { text-align:right; }
    .center { text-align:center; }
    .foot { margin-top:14px; font-size:8px; color:#766f7c; }
</style>
</head>
<body>
<div class="header">
    <div class="muted">GROSIR BU DEWI</div>
    <h1>LAPORAN PERSEDIAAN BARANG</h1>
    <div class="muted">
        Toko: <?= esc($tokoAktif['nama_toko'] ?? 'Semua Toko') ?> |
        Lokasi: <?= esc($labelLokasi ?? 'Semua Lokasi') ?> |
        Dicetak: <?= date('d/m/Y H:i') ?>
    </div>
</div>

<table class="meta">
    <tr>
        <td><b>Kategori</b><br><?= esc($fKategori !== '' ? (array_values(array_filter($daftarKategori, fn($k) => (string)$k['id_kategori'] === (string)$fKategori))[0]['nama_kategori'] ?? 'Kategori terpilih') : 'Semua Kategori') ?></td>
        <td><b>Kondisi Stok</b><br><?= esc($fKondisi !== '' ? $fKondisi : 'Semua Kondisi') ?></td>
        <td><b>Jumlah Produk</b><br><?= number_format($totalProduk,0,',','.') ?> SKU</td>
    </tr>
</table>

<table class="stats">
    <tr><th>Total Stok Toko</th><th>Total Stok Gudang</th><th>Total Seluruh Stok</th><th>Stok Menipis dan Kritis</th></tr>
    <tr>
        <td><?= number_format($totalToko,2,',','.') ?> unit</td>
        <td><?= number_format($totalGudang,2,',','.') ?> unit</td>
        <td><?= number_format($totalKeseluruhan,2,',','.') ?> unit</td>
        <td><?= number_format($totalBermasalah,0,',','.') ?> SKU</td>
    </tr>
</table>

<h2>Rincian Persediaan per Produk</h2>
<table class="data">
    <thead>
        <tr>
            <th>No</th><th>Kode</th><th>Nama Produk</th><th>Kategori</th>
            <th>Satuan</th><th class="right">Stok Toko</th><th class="right">Stok Gudang</th>
            <th class="right">Total</th><th class="right">Batas Minimum</th><th>Status</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!empty($daftarStok)): ?>
        <?php foreach ($daftarStok as $i => $item): ?>
        <tr>
            <td class="center"><?= $i + 1 ?></td>
            <td><?= esc($item['kode_barang'] ?? '') ?></td>
            <td><?= esc($item['nama_barang'] ?? '') ?></td>
            <td><?= esc($item['nama_kategori'] ?? 'Tanpa Kategori') ?></td>
            <td><?= esc($item['singkatan'] ?? $item['nama_satuan'] ?? '') ?></td>
            <td class="right"><?= number_format((float)($item['stok_toko'] ?? 0),2,',','.') ?></td>
            <td class="right"><?= number_format((float)($item['stok_gudang'] ?? 0),2,',','.') ?></td>
            <td class="right"><?= number_format((float)($item['stok_total'] ?? 0),2,',','.') ?></td>
            <td class="right"><?= number_format((float)($item['stok_minimum'] ?? 0),2,',','.') ?></td>
            <td><?= esc($item['status_stok'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="10" class="center">Tidak ada data persediaan sesuai filter.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
<div class="foot">
    Laporan ini dihasilkan langsung dari data persediaan pada basis data Grosir Bu Dewi. Nilai stok toko dan gudang ditampilkan terpisah.
</div>
</body>
</html>
