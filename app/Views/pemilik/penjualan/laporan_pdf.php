<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Data Penjualan</title>
<style>
@page{margin:28px 30px}body{font-family:DejaVu Sans,sans-serif;color:#29233d;font-size:9px}.header{border-bottom:2px solid #30216f;padding-bottom:12px;margin-bottom:16px}h1{color:#30216f;font-size:19px;margin:0 0 5px}.muted{color:#716b78;font-size:8px}.summary{width:100%;border-collapse:collapse;margin:12px 0 16px}.summary td{border:1px solid #e5dfd8;padding:8px;width:25%;background:#faf7f2}.summary strong{display:block;color:#30216f;font-size:12px;margin-top:4px}h2{color:#30216f;font-size:12px;margin:16px 0 7px}table.data{width:100%;border-collapse:collapse}table.data th{background:#30216f;color:#fff;padding:7px 5px;text-align:left;font-size:8px}table.data td{border:1px solid #e8e2dc;padding:6px 5px;vertical-align:top}.right{text-align:right}.center{text-align:center}.status{font-weight:bold}.items{margin:5px 0 10px 12px;width:calc(100% - 12px)}.items th{background:#f1ecf8!important;color:#30216f!important}.items td{font-size:8px}.footer{margin-top:18px;border-top:1px solid #ddd;padding-top:7px;color:#777;font-size:8px}.empty{text-align:center;padding:18px;color:#777}
</style>
</head>
<body>
<div class="header">
<h1>LAPORAN DATA PENJUALAN</h1><strong><?= esc($namaToko) ?></strong><br>
<span class="muted">Periode: <?= $awal ? esc(date('d/m/Y',strtotime($awal))) : 'Semua tanggal' ?> sampai <?= $akhir ? esc(date('d/m/Y',strtotime($akhir))) : 'Hari ini' ?> | Dicetak: <?= esc($tanggalCetak) ?></span>
</div>
<table class="summary"><tr>
<td>Jumlah transaksi<strong><?= count($penjualan) ?> nota</strong></td>
<td>Omzet transaksi selesai<strong>Rp <?= number_format((float)$totalOmzet,0,',','.') ?></strong></td>
<td>Transaksi selesai<strong><?= count(array_filter($penjualan,static fn($p)=>($p['status_penjualan']??'')==='Selesai')) ?> transaksi</strong></td>
<td>Transaksi lainnya<strong><?= count(array_filter($penjualan,static fn($p)=>($p['status_penjualan']??'')!=='Selesai')) ?> transaksi</strong></td>
</tr></table>
<h2>REKAPITULASI TRANSAKSI DAN DETAIL BARANG</h2>
<?php if(empty($penjualan)): ?><div class="empty">Tidak ada data penjualan pada periode yang dipilih.</div>
<?php else: ?>
<table class="data"><thead><tr><th>No</th><th>Nomor Nota</th><th>Tanggal</th><th>Pelanggan</th><th>Sumber</th><th>Metode Pembayaran</th><th>Status</th><th class="right">Total Belanja</th></tr></thead><tbody>
<?php foreach($penjualan as $i=>$p): ?>
<tr>
<td class="center"><?= $i+1 ?></td><td><?= esc($p['no_nota']??'TRX-'.$p['id_penjualan']) ?></td>
<td><?= !empty($p['tanggal_penjualan'])?esc(date('d/m/Y H:i',strtotime($p['tanggal_penjualan']))):'-' ?></td>
<td><?= esc($p['nama_pelanggan']??'Pelanggan Umum') ?></td><td><?= esc($p['sumber_penjualan']??'-') ?></td>
<td><?= esc($p['metode_pembayaran']??'-') ?></td><td class="status"><?= esc($p['status_penjualan']??'-') ?></td>
<td class="right">Rp <?= number_format((float)($p['total_belanja']??0),0,',','.') ?></td>
</tr>
<?php $items=$detailPerPenjualan[(int)$p['id_penjualan']]??[]; ?>
<tr><td colspan="8">
<strong>Rincian barang nota <?= esc($p['no_nota']??'TRX-'.$p['id_penjualan']) ?></strong>
<?php if($items): ?><table class="data items"><thead><tr><th>Nama Barang</th><th>Kode</th><th class="right">Jumlah</th><th>Satuan</th><th class="right">Harga Satuan</th><th class="right">Subtotal</th></tr></thead><tbody>
<?php foreach($items as $item): ?><tr>
<td><?= esc($item['nama_barang']??'-') ?></td><td><?= esc($item['kode_barang']??'-') ?></td>
<td class="right"><?= number_format((float)($item['jumlah']??0),2,',','.') ?></td>
<td><?= esc($item['singkatan']??$item['nama_satuan']??'-') ?></td>
<td class="right">Rp <?= number_format((float)($item['harga_satuan']??0),0,',','.') ?></td>
<td class="right">Rp <?= number_format((float)($item['subtotal']??0),0,',','.') ?></td>
</tr><?php endforeach; ?></tbody></table>
<?php else: ?><span class="muted">Detail barang tidak tersedia untuk nota ini.</span><?php endif; ?>
</td></tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?>
<div class="footer">Dokumen dibuat otomatis oleh sistem Grosir Bu Dewi. Omzet ringkasan hanya menjumlahkan transaksi berstatus Selesai.</div>
</body></html>