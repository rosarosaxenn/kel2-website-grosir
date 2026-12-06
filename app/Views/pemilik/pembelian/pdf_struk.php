<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 24px; }
body { font-family: DejaVu Sans, sans-serif; color:#222; font-size:10px; }
h1 { text-align:center; font-size:17px; color:#30216f; margin:0 0 4px; }
h2 { text-align:center; font-size:12px; margin:0 0 4px; }
.center { text-align:center; }
.muted { color:#666; font-size:9px; }
hr { border:0; border-top:1px dashed #888; margin:12px 0; }
.meta { width:100%; }
.meta td { padding:3px 0; vertical-align:top; }
.items { width:100%; border-collapse:collapse; margin-top:8px; }
.items th { text-align:left; border-bottom:1px solid #333; padding:6px 3px; }
.items td { border-bottom:1px solid #ddd; padding:6px 3px; }
.right { text-align:right; }
.total { border-top:1px solid #333; padding-top:8px; margin-top:8px; font-size:13px; font-weight:bold; text-align:right; }
.note { margin-top:14px; font-size:9px; }
</style>
</head>
<body>
<h1>BUKTI PEMBELIAN BARANG</h1>
<h2><?= esc($faktur['nama_toko'] ?? 'Grosir Bu Dewi') ?></h2>
<div class="center muted"><?= esc($faktur['alamat_toko'] ?? '') ?><br><?= esc($faktur['telepon_toko'] ?? '') ?></div>
<hr>
<table class="meta">
<tr><td width="34%">Kode Pembelian</td><td>: <?= esc($faktur['kode_pembelian'] ?? '-') ?></td></tr>
<tr><td>Nomor Faktur / Nota</td><td>: <?= esc($faktur['no_faktur'] ?? '-') ?></td></tr>
<tr><td>Tanggal Pembelian</td><td>: <?= !empty($faktur['tanggal_pembelian']) ? date('d/m/Y', strtotime($faktur['tanggal_pembelian'])) : '-' ?></td></tr>
<tr><td>Sumber Pembelian</td><td>: <?= esc($faktur['sumber_pembelian'] ?? '-') ?></td></tr>
<tr><td>Supplier</td><td>: <?= esc($faktur['nama_supplier'] ?? 'Pembelian Pasar') ?></td></tr>
<tr><td>Kontak Supplier</td><td>: <?= esc($faktur['nama_kontak'] ?? '-') ?> <?= !empty($faktur['telepon_supplier']) ? '(' . esc($faktur['telepon_supplier']) . ')' : '' ?></td></tr>
<tr><td>Status Pembayaran</td><td>: <?= esc($faktur['status_pembayaran'] ?? '-') ?></td></tr>
</table>
<hr>
<table class="items">
<thead><tr><th>Barang</th><th class="right">Jumlah</th><th class="right">Harga</th><th class="right">Subtotal</th></tr></thead>
<tbody>
<?php foreach ($detail as $d): ?>
<tr>
<td><?= esc($d['nama_barang']) ?><br><span class="muted"><?= esc($d['kode_barang']) ?> | <?= esc($d['lokasi_simpan']) ?> | <?= esc($d['kondisi_barang']) ?></span></td>
<td class="right"><?= esc($d['jumlah']) ?> <?= esc($d['singkatan'] ?? '') ?></td>
<td class="right">Rp <?= number_format((float)$d['harga_beli'],0,',','.') ?></td>
<td class="right">Rp <?= number_format((float)$d['subtotal'],0,',','.') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="total">TOTAL: Rp <?= number_format((float)$faktur['total_pembelian'],0,',','.') ?></div>
<div class="note"><b>Catatan:</b> <?= esc($faktur['catatan'] ?? 'Tidak ada catatan.') ?></div>
<hr>
<div class="center muted">Dokumen ini dicetak secara otomatis oleh sistem Grosir Bu Dewi.</div>
</body>
</html>