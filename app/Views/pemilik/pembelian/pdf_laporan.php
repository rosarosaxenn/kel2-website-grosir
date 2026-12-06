<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 24px 28px; }
body { font-family: DejaVu Sans, sans-serif; color:#222; font-size:9px; }
h1 { font-size:18px; margin:0 0 5px; color:#30216f; }
h2 { font-size:12px; margin:0 0 5px; }
.muted { color:#666; }
.header { border-bottom:2px solid #30216f; padding-bottom:10px; margin-bottom:14px; }
.meta { width:100%; margin-top:8px; }
.meta td { padding:2px 0; }
table.items { width:100%; border-collapse:collapse; margin-top:12px; }
.items th { background:#30216f; color:#fff; padding:7px 5px; text-align:left; }
.items td { border-bottom:1px solid #ddd; padding:6px 5px; vertical-align:top; }
.right { text-align:right; }
.center { text-align:center; }
.group { background:#f0edf8; font-weight:bold; color:#30216f; }
.total { margin-top:12px; text-align:right; font-size:12px; font-weight:bold; }
.footer { margin-top:24px; border-top:1px solid #ccc; padding-top:7px; font-size:8px; color:#666; }
</style>
</head>
<body>
<div class="header">
    <h1>LAPORAN PEMBELIAN BARANG</h1>
    <h2><?= esc($toko['nama_toko'] ?? 'Grosir Bu Dewi') ?></h2>
    <div class="muted"><?= esc($toko['alamat'] ?? '') ?> <?= !empty($toko['no_telepon']) ? ' | ' . esc($toko['no_telepon']) : '' ?></div>
    <table class="meta">
        <tr><td>Periode: Seluruh transaksi yang tercatat</td><td class="right">Dicetak: <?= esc($tanggalCetak) ?></td></tr>
        <tr><td>Jumlah faktur: <?= count($pembelian) ?></td><td class="right">Dokumen: Laporan Pembelian</td></tr>
    </table>
</div>

<table class="items">
<thead><tr>
<th style="width:4%">No</th><th style="width:13%">Tanggal</th><th style="width:16%">Kode / Faktur</th>
<th style="width:16%">Supplier / Sumber</th><th style="width:25%">Rincian Barang</th>
<th style="width:12%">Status Bayar</th><th class="right" style="width:14%">Total</th>
</tr></thead>
<tbody>
<?php if (!empty($pembelian)): ?>
<?php foreach ($pembelian as $i => $p): ?>
<tr>
<td><?= $i + 1 ?></td>
<td><?= !empty($p['tanggal_pembelian']) ? date('d/m/Y', strtotime($p['tanggal_pembelian'])) : '-' ?></td>
<td><?= esc($p['kode_pembelian'] ?? '-') ?><br><?= esc($p['no_faktur'] ?? '-') ?></td>
<td><?= esc($p['nama_supplier'] ?? 'Pembelian Pasar') ?><br><span class="muted"><?= esc($p['sumber_pembelian'] ?? '-') ?></span></td>
<td>
<?php foreach (($p['items'] ?? []) as $item): ?>
<?= esc($item['nama_barang']) ?> (<?= esc($item['jumlah']) ?> <?= esc($item['singkatan'] ?? '') ?>) × Rp <?= number_format((float)$item['harga_beli'],0,',','.') ?> = Rp <?= number_format((float)$item['subtotal'],0,',','.') ?><br>
<?php endforeach; ?>
</td>
<td><?= esc($p['status_pembayaran'] ?? '-') ?></td>
<td class="right">Rp <?= number_format((float)$p['total_pembelian'],0,',','.') ?></td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr><td colspan="7" class="center">Belum ada transaksi pembelian.</td></tr>
<?php endif; ?>
</tbody>
</table>
<div class="total">TOTAL SELURUH PEMBELIAN: Rp <?= number_format((float)$totalKeseluruhan,0,',','.') ?></div>
<div class="footer">Dokumen dibuat otomatis oleh sistem Grosir Bu Dewi.</div>
</body>
</html>