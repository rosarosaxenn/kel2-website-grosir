<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($namaFile) ?></title>
<style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;color:#29213f;margin:28px;font-size:11px}.head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #322470;padding-bottom:14px;margin-bottom:18px}.head h1{font-size:20px;margin:0 0 5px;color:#322470}.head p{margin:3px 0;color:#6d6679}.meta{text-align:right;color:#6d6679}table{width:100%;border-collapse:collapse}th{background:#322470;color:#fff;text-align:left;padding:9px 7px;font-size:9px}td{padding:8px 7px;border-bottom:1px solid #e8e1d9;vertical-align:top}tr:nth-child(even){background:#fbf7f1}.status{font-weight:bold}.footer{margin-top:18px;color:#777;font-size:9px}.print{position:fixed;right:24px;top:18px;padding:10px 16px;background:#f5d64c;border:0;border-radius:8px;font-weight:bold;cursor:pointer}@page{size:A4 landscape;margin:12mm}@media print{body{margin:0}.print{display:none}}
</style>
</head>
<body>
<button class="print" onclick="window.print()">Cetak / Simpan PDF</button>
<div class="head"><div><h1>GROSIR BU DEWI</h1><strong>LAPORAN DATA BARANG</strong><p>Status data: <?= esc(ucfirst($status)) ?></p><?php if ($q !== ''): ?><p>Pencarian: <?= esc($q) ?></p><?php endif; ?></div><div class="meta">Nama file: <?= esc($namaFile) ?>.pdf<br>Dicetak: <?= esc($tanggalCetak) ?><br>Total data: <?= count($barang) ?> barang</div></div>
<table><thead><tr><th>No</th><th>Kode SKU</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th><th>Harga Modal</th><th>Harga Jual</th><th>Stok Rak</th><th>Stok Gudang</th><th>Status</th></tr></thead><tbody>
<?php if ($barang): foreach ($barang as $i => $b): ?>
<tr><td><?= $i + 1 ?></td><td><?= esc($b['kode_barang']) ?></td><td><?= esc($b['nama_barang']) ?></td><td><?= esc($b['nama_kategori']) ?></td><td><?= esc($b['singkatan']) ?></td><td>Rp <?= number_format((float)$b['harga_beli'],0,',','.') ?></td><td>Rp <?= number_format((float)$b['harga_jual'],0,',','.') ?></td><td><?= esc($b['stok_toko']) ?> <?= esc($b['singkatan']) ?></td><td><?= esc($b['stok_gudang']) ?> <?= esc($b['singkatan']) ?></td><td class="status"><?= in_array($b['status_aktif'], [true,'t','1',1,'true'], true) ? 'Aktif' : 'Nonaktif' ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="10">Tidak ada data barang sesuai filter.</td></tr><?php endif; ?>
</tbody></table><div class="footer">Dokumen ini dicetak dari sistem informasi Grosir Bu Dewi.</div>
<script>window.addEventListener('load',()=>window.print());</script>
</body></html>