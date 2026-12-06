<?php
$rupiah = static fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
$detail = is_array($detail ?? null) ? $detail : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($title ?? 'Detail Penjualan') ?> | Grosir Bu Dewi</title>
<style>
body{margin:0;padding:28px;background:#f8f5ef;color:#30284b;font-family:Arial,sans-serif;font-size:14px}
.wrap{max-width:1050px;margin:auto;background:#fff;border:1px solid #e8dfd4;border-radius:14px;padding:28px}
h1{margin:0 0 6px;color:#30216f;font-size:25px}.muted{color:#81778b;margin-bottom:22px}
.info{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:22px}
.info div{background:#f7f3ec;padding:13px;border-radius:8px}.info small{display:block;color:#81778b;margin-bottom:6px}
.info strong{color:#30216f}table{width:100%;border-collapse:collapse}
th{background:#30216f;color:#fff;text-align:left;padding:12px}td{border-bottom:1px solid #eee8df;padding:12px}
.right{text-align:right}.total{width:360px;max-width:100%;margin:18px 0 0 auto}.total td{padding:8px}
.grand{color:#30216f;font-size:17px;font-weight:bold;border-top:2px solid #30216f}
.actions{display:flex;gap:10px;margin-top:24px}.btn{display:inline-block;padding:10px 15px;border-radius:7px;background:#30216f;color:#fff;text-decoration:none;border:0;cursor:pointer}
.light{background:#eee9f5;color:#30216f}@media(max-width:700px){body{padding:10px}.wrap{padding:16px}.info{grid-template-columns:1fr}}
@media print{body{background:#fff;padding:0}.wrap{border:0}.actions{display:none}}
</style>
</head>
<body><div class="wrap">
<h1>Detail Transaksi Penjualan</h1><div class="muted">Grosir Bu Dewi</div>
<div class="info">
<div><small>Nomor nota</small><strong><?= esc($penjualan['no_nota'] ?? $penjualan['nomor_penjualan'] ?? '-') ?></strong></div>
<div><small>Tanggal transaksi</small><strong><?= esc($penjualan['tanggal_penjualan'] ?? '-') ?></strong></div>
<div><small>Pelanggan</small><strong><?= esc($penjualan['nama_pelanggan'] ?? 'Pelanggan Umum') ?></strong></div>
<div><small>Metode pembayaran</small><strong><?= esc($penjualan['metode_pembayaran'] ?? '-') ?></strong></div>
<div><small>Status</small><strong><?= esc($penjualan['status_penjualan'] ?? '-') ?></strong></div>
</div>
<h2>Barang yang dibeli</h2>
<table><thead><tr><th>No</th><th>Kode</th><th>Nama barang</th><th class="right">Jumlah</th><th>Satuan</th><th class="right">Harga</th><th class="right">Subtotal</th></tr></thead><tbody>
<?php if ($detail): foreach ($detail as $i => $item): ?>
<?php $jumlah=(float)($item['jumlah']??$item['kuantitas']??0);$harga=(float)($item['harga_satuan']??$item['harga_jual']??$item['harga']??0);$subtotal=(float)($item['subtotal']??($jumlah*$harga)); ?>
<tr><td><?= $i+1 ?></td><td><?= esc($item['kode_barang']??'-') ?></td><td><?= esc($item['nama_barang']??'-') ?></td><td class="right"><?= number_format($jumlah,2,',','.') ?></td><td><?= esc($item['singkatan']??$item['nama_satuan']??'-') ?></td><td class="right"><?= $rupiah($harga) ?></td><td class="right"><?= $rupiah($subtotal) ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="7" style="text-align:center">Tidak ada detail barang untuk transaksi ini.</td></tr><?php endif; ?>
</tbody></table>
<table class="total">
<tr><td>Subtotal</td><td class="right"><?= $rupiah($penjualan['subtotal']??0) ?></td></tr>
<tr><td>Pembulatan</td><td class="right"><?= $rupiah($penjualan['pembulatan']??0) ?></td></tr>
<tr class="grand"><td>Total belanja</td><td class="right"><?= $rupiah($penjualan['total_belanja']??0) ?></td></tr>
</table>
<div class="actions"><a class="btn light" href="<?= site_url('pemilik/laporan/penjualan') ?>">Kembali ke laporan</a><button class="btn" onclick="window.print()">Cetak detail</button></div>
</div></body></html>
