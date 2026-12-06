<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { size: A4 landscape; margin: 24px 25px 38px 25px; }
body { font-family: DejaVu Sans, sans-serif; color: #29243e; font-size: 8px; }
.header { text-align: center; border-bottom: 2px solid #30216f; padding-bottom: 10px; margin-bottom: 12px; }
.header h1 { color: #30216f; font-size: 17px; margin: 0 0 3px; }
.header p { margin: 2px 0; color: #6f6879; }
h2 { color: #30216f; text-align: center; font-size: 14px; margin: 12px 0 4px; }
.period { text-align: center; margin-bottom: 12px; color: #625d70; }
.meta, .summary, .report { width: 100%; border-collapse: collapse; }
.meta { margin-bottom: 10px; }
.meta td { padding: 6px; border: 1px solid #e5dfd4; background: #f7f4ee; }
.summary { margin-bottom: 14px; }
.summary th { padding: 7px; background: #30216f; color: #fff; text-align: left; }
.summary td { padding: 7px; border: 1px solid #e5dfd4; background: #faf8f4; font-weight: bold; }
.report { table-layout: fixed; }
.report thead { display: table-header-group; }
.report th { background: #30216f; color: #fff; border: 1px solid #30216f; padding: 6px 4px; text-align: left; font-size: 7px; }
.report td { border: 1px solid #ded9e8; padding: 5px 4px; vertical-align: top; overflow-wrap: break-word; }
.report tbody tr:nth-child(even) { background: #f8f6fb; }
.right { text-align: right; }
.center { text-align: center; }
.total { margin-top: 12px; width: 35%; margin-left: auto; border-collapse: collapse; }
.total td { padding: 6px; border-bottom: 1px solid #ded9e8; }
.total tr:last-child td { font-weight: bold; color: #30216f; border-top: 2px solid #30216f; }
.empty { padding: 18px; text-align: center; border: 1px solid #ded9e8; }
.footer { position: fixed; bottom: -24px; left: 0; right: 0; text-align: center; color: #777; font-size: 7px; }
</style>
</head>
<body>
<?php
$rupiah = static fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$tanggalCetak = date('d/m/Y H:i');
$totalNilai = (float) ($totalPembelian ?? 0);
$totalFaktur = (int) ($totalFaktur ?? count($daftarPembelian ?? []));
$totalBarang = (float) ($totalBarangMasuk ?? 0);
?>
<div class="header">
    <h1>GROSIR BU DEWI</h1>
    <p>LAPORAN ADMINISTRASI PEMBELIAN</p>
    <p>Rekapitulasi faktur, penerimaan barang, dan pembayaran supplier</p>
</div>
<h2>LAPORAN PEMBELIAN</h2>
<div class="period">Periode <?= esc(date('d/m/Y', strtotime($awal))) ?> sampai <?= esc(date('d/m/Y', strtotime($akhir))) ?></div>

<table class="meta">
<tr>
    <td><strong>Tanggal dicetak</strong><br><?= esc($tanggalCetak) ?></td>
    <td><strong>Sumber pembelian</strong><br><?= esc($filter['sumber'] ?: 'Semua sumber') ?></td>
    <td><strong>Supplier</strong><br><?php
        $namaSupplierFilter = 'Semua supplier';
        if (!empty($filter['supplier'])) {
            foreach (($daftarSupplier ?? []) as $sup) {
                if ((string) ($sup['id_supplier'] ?? '') === (string) $filter['supplier']) {
                    $namaSupplierFilter = $sup['nama_supplier'];
                    break;
                }
            }
        }
        echo esc($namaSupplierFilter);
    ?></td>
    <td><strong>Status pembayaran</strong><br><?= esc($filter['status_pembayaran'] ?: 'Semua status') ?></td>
</tr>
</table>

<table class="summary">
<tr><th>Total faktur</th><th>Total barang masuk</th><th>Total nilai pembelian</th><th>Pembelian belum selesai</th></tr>
<tr>
<td><?= number_format($totalFaktur, 0, ',', '.') ?> faktur</td>
<td><?= number_format($totalBarang, 2, ',', '.') ?> unit</td>
<td><?= esc($rupiah($totalNilai)) ?></td>
<td><?= number_format((int) ($pembelianBelumSelesai ?? 0), 0, ',', '.') ?> faktur</td>
</tr>
</table>

<h3>Rincian Faktur dan Barang Pembelian</h3>
<?php if (empty($daftarPembelian)): ?>
<div class="empty">Tidak ada transaksi pembelian pada filter yang dipilih.</div>
<?php else: ?>
<table class="report">
<thead>
<tr>
    <th style="width:3%">No</th>
    <th style="width:8%">Tanggal</th>
    <th style="width:8%">No. Faktur</th>
    <th style="width:9%">Sumber</th>
    <th style="width:10%">Supplier</th>
    <th style="width:7%">Penerimaan</th>
    <th style="width:7%">Pembayaran</th>
    <th style="width:7%">Kode</th>
    <th style="width:12%">Nama barang</th>
    <th style="width:5%">Jumlah</th>
    <th style="width:5%">Satuan</th>
    <th style="width:8%" class="right">Harga beli</th>
    <th style="width:8%" class="right">Subtotal</th>
    <th style="width:7%">Kedaluwarsa</th>
    <th style="width:6%">Kondisi</th>
    <th style="width:6%">Lokasi</th>
    <th style="width:9%" class="right">Total faktur</th>
</tr>
</thead>
<tbody>
<?php $no = 0; foreach ($daftarPembelian as $faktur): ?>
    <?php $items = $faktur['detail_barang'] ?? []; if (!$items) $items = [[]]; ?>
    <?php foreach ($items as $item): $no++; ?>
    <tr>
        <td class="center"><?= $no ?></td>
        <td><?= esc($faktur['tanggal_pembelian'] ?? '-') ?></td>
        <td><?= esc($faktur['no_faktur'] ?? '-') ?></td>
        <td><?= esc($faktur['sumber_pembelian'] ?? '-') ?></td>
        <td><?= esc($faktur['nama_supplier'] ?? '-') ?></td>
        <td><?= esc($faktur['status_penerimaan'] ?? '-') ?></td>
        <td><?= esc($faktur['status_pembayaran'] ?? '-') ?></td>
        <td><?= esc($item['kode_barang'] ?? '-') ?></td>
        <td><?= esc($item['nama_barang'] ?? ($items ? '-' : 'Tidak ada detail')) ?></td>
        <td class="center"><?= isset($item['jumlah']) ? esc(number_format((float) $item['jumlah'], 2, ',', '.')) : '-' ?></td>
        <td><?= esc($item['singkatan'] ?? $item['nama_satuan'] ?? '-') ?></td>
        <td class="right"><?= isset($item['harga_beli']) ? esc($rupiah($item['harga_beli'])) : '-' ?></td>
        <td class="right"><?= isset($item['subtotal']) ? esc($rupiah($item['subtotal'])) : '-' ?></td>
        <td><?= esc($item['tanggal_kedaluwarsa'] ?? '-') ?></td>
        <td><?= esc($item['kondisi_barang'] ?? '-') ?></td>
        <td><?= esc($item['lokasi_simpan'] ?? '-') ?></td>
        <td class="right"><?= esc($rupiah($faktur['total_pembelian'] ?? 0)) ?></td>
    </tr>
    <?php endforeach; ?>
<?php endforeach; ?>
</tbody>
</table>
<table class="total">
<tr><td>Total faktur</td><td class="right"><?= number_format($totalFaktur, 0, ',', '.') ?></td></tr>
<tr><td>Total barang masuk</td><td class="right"><?= number_format($totalBarang, 2, ',', '.') ?></td></tr>
<tr><td>Total pembelian</td><td class="right"><?= esc($rupiah($totalNilai)) ?></td></tr>
</table>
<?php endif; ?>
<div class="footer">Grosir Bu Dewi | Laporan pembelian <?= esc($awal) ?> sampai <?= esc($akhir) ?></div>
</body>
</html>
