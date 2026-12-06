<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 28px 30px; }
body { font-family: DejaVu Sans, sans-serif; color:#24213a; font-size:9px; }
h1 { color:#2B1B6E; font-size:18px; margin:0 0 5px; text-align:center; }
.sub { text-align:center; color:#666; margin-bottom:16px; }
table { width:100%; border-collapse:collapse; }
th { background:#2B1B6E; color:#fff; padding:7px 5px; font-size:8px; }
td { border:1px solid #ddd6e8; padding:6px 5px; vertical-align:top; }
.meta td { border:0; padding:4px; }
.right { text-align:right; }
.total { margin-top:12px; text-align:right; font-weight:bold; font-size:11px; }
.footer { margin-top:22px; color:#777; font-size:8px; }
</style>
</head>
<body>
<h1>LAPORAN BARANG RUSAK DAN KEDALUWARSA</h1>
<div class="sub">Grosir Bu Dewi</div>
<table class="meta">
<tr><td><b>Dicetak oleh</b></td><td><?= esc($nama) ?></td><td><b>Tanggal cetak</b></td><td><?= esc($dicetak) ?></td></tr>
<tr><td><b>Jumlah data</b></td><td><?= (int)($data['total'] ?? 0) ?></td><td><b>Filter</b></td><td><?= esc($filter['tab'] ?? 'semua') ?></td></tr>
</table>
<table>
<thead><tr>
<th>No</th><th>Kode Catatan</th><th>Tanggal</th><th>Barang</th><th>SKU</th><th>Jenis</th><th>Lokasi</th><th>Jumlah</th><th>Nilai Kerugian</th><th>Status</th><th>Penanganan</th>
</tr></thead>
<tbody>
<?php if (empty($data['rows'])): ?>
<tr><td colspan="11" style="text-align:center">Belum ada data.</td></tr>
<?php else: foreach ($data['rows'] as $i => $r): ?>
<tr>
<td><?= $i + 1 ?></td><td><?= esc($r['kode_catatan'] ?? '-') ?></td><td><?= esc($r['tanggal_catat'] ?? '-') ?></td>
<td><?= esc($r['nama'] ?? '-') ?></td><td><?= esc($r['sku'] ?? '-') ?></td><td><?= esc($r['jenis'] ?? '-') ?></td>
<td><?= esc($r['lokasi'] ?? '-') ?></td><td class="right"><?= number_format((float)($r['jumlah'] ?? 0), 2, ',', '.') ?> <?= esc($r['satuan'] ?? '') ?></td>
<td class="right">Rp <?= number_format((float)($r['nilai_kerugian'] ?? 0), 0, ',', '.') ?></td>
<td><?= esc($r['status'] ?? '-') ?></td><td><?= esc($r['penanganan'] ?? '-') ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
<div class="total">Total estimasi kerugian: Rp <?= number_format((float)($data['total_kerugian'] ?? 0), 0, ',', '.') ?></div>
<div class="footer">Dokumen dibuat otomatis berdasarkan data sistem Grosir Bu Dewi, bukan tangkapan layar halaman aplikasi.</div>
</body>
</html>
