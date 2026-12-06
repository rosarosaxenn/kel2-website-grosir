<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 28px 30px; }
body { font-family: DejaVu Sans, sans-serif; color:#24213a; font-size:10px; }
h1 { color:#30216f; font-size:19px; margin:0 0 5px; text-align:center; }
.sub { text-align:center; color:#666; margin-bottom:18px; }
.meta { width:100%; margin-bottom:14px; border-collapse:collapse; }
.meta td { padding:4px 6px; }
table.data { width:100%; border-collapse:collapse; }
.data th { background:#30216f; color:#fff; padding:7px 5px; font-size:8px; }
.data td { border:1px solid #ddd6e8; padding:6px 5px; vertical-align:top; }
.right { text-align:right; }
.total { margin-top:12px; text-align:right; font-weight:bold; font-size:11px; }
.footer { margin-top:24px; color:#777; font-size:8px; }
</style>
</head>
<body>
<h1>LAPORAN BARANG RUSAK DAN KEDALUWARSA</h1>
<div class="sub">Grosir Bu Dewi</div>
<table class="meta">
<tr><td><b>Toko</b></td><td><?= esc($toko['nama_toko'] ?? '-') ?></td><td><b>Tanggal cetak</b></td><td><?= esc($dicetak) ?></td></tr>
<tr><td><b>Filter</b></td><td><?= esc($filter !== '' ? $filter : 'Semua kasus') ?></td><td><b>Jumlah data</b></td><td><?= count($rows) ?> catatan</td></tr>
</table>
<table class="data">
<thead><tr>
<th>No</th><th>Kode Kasus</th><th>Tanggal</th><th>Nama Barang</th><th>SKU</th>
<th>Jenis</th><th>Lokasi</th><th>Jumlah</th><th>Nilai Kerugian</th><th>Keputusan</th><th>Dicatat Oleh</th>
</tr></thead>
<tbody>
<?php $total = 0; ?>
<?php if (!$rows): ?>
<tr><td colspan="11" style="text-align:center">Belum ada data temuan.</td></tr>
<?php else: foreach ($rows as $i => $r): $total += (float)($r['nilai_kerugian'] ?? 0); ?>
<tr>
<td><?= $i + 1 ?></td>
<td><?= 'BR-' . str_pad((string)$r['id_kerusakan'], 5, '0', STR_PAD_LEFT) ?></td>
<td><?= esc($r['tanggal_catat'] ?? '-') ?></td>
<td><?= esc($r['nama_barang'] ?? '-') ?></td>
<td><?= esc($r['kode_barang'] ?? '-') ?></td>
<td><?= esc($r['jenis'] ?? '-') ?></td>
<td><?= esc($r['lokasi'] ?? '-') ?></td>
<td class="right"><?= number_format((float)($r['jumlah'] ?? 0), 2, ',', '.') ?> <?= esc($r['singkatan'] ?? $r['nama_satuan'] ?? '') ?></td>
<td class="right">Rp <?= number_format((float)($r['nilai_kerugian'] ?? 0), 0, ',', '.') ?></td>
<td><?= esc($r['tindakan'] ?? 'Menunggu Keputusan Owner') ?></td>
<td><?= esc($r['nama_lengkap'] ?? '-') ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
<div class="total">Total estimasi kerugian: Rp <?= number_format($total, 0, ',', '.') ?></div>
<div class="footer">Dokumen ini dibuat secara otomatis berdasarkan data Barang Rusak dan Kedaluwarsa pada sistem Grosir Bu Dewi.</div>
</body>
</html>
