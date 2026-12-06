<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 28px 30px 38px 30px; }
body { font-family: DejaVu Sans, sans-serif; color:#25213a; font-size:9px; }
.header { border-bottom:3px solid #4b347c; padding-bottom:12px; margin-bottom:14px; }
.brand { color:#4b347c; font-size:18px; font-weight:bold; letter-spacing:.5px; }
.subtitle { color:#6d6878; font-size:9px; margin-top:4px; }
.meta { width:100%; margin-top:10px; }
.meta td { padding:3px 0; }
h2 { color:#4b347c; font-size:11px; margin:16px 0 7px; }
.summary { width:100%; border-collapse:separate; border-spacing:6px 0; margin:8px 0 12px; }
.summary td { border:1px solid #ddd8e8; padding:9px; width:25%; }
.summary .label { color:#6d6878; font-size:8px; }
.summary .value { color:#332451; font-size:12px; font-weight:bold; margin-top:4px; }
table.data { width:100%; border-collapse:collapse; }
table.data th { background:#4b347c; color:white; padding:7px 5px; font-size:8px; text-align:left; }
table.data td { border-bottom:1px solid #e5e1eb; padding:6px 5px; font-size:8px; }
.num { text-align:right; }
.muted { color:#777; }
.footer { position:fixed; bottom:-22px; left:0; right:0; border-top:1px solid #ddd; padding-top:6px; color:#777; font-size:7px; }
.note { background:#f5f2fa; padding:8px; margin-top:10px; color:#55486d; }
</style>
</head>
<body>
<div class="header">
 <div class="brand">GROSIR BU DEWI</div>
 <div class="subtitle">Laporan Rekapitulasi Utang Pelanggan</div>
 <table class="meta">
  <tr><td><b>Tanggal cetak:</b> <?= esc($tanggalCetak) ?></td><td style="text-align:right"><b>Dicetak oleh:</b> <?= esc($namaPemilik) ?></td></tr>
  <tr><td><b>Filter pelanggan:</b> <?= esc($filterCari !== '' ? $filterCari : 'Semua pelanggan') ?></td><td style="text-align:right"><b>Filter status:</b> <?= esc($filterStatus !== '' ? $filterStatus : 'Semua status') ?></td></tr>
 </table>
</div>

<h2>Ringkasan Piutang</h2>
<table class="summary">
 <tr>
  <td><div class="label">Total Nilai Utang</div><div class="value">Rp <?= number_format((float)($ringkasan['total_utang'] ?? 0),0,',','.') ?></div></td>
  <td><div class="label">Total Sudah Dibayar</div><div class="value">Rp <?= number_format((float)($ringkasan['total_dibayar'] ?? 0),0,',','.') ?></div></td>
  <td><div class="label">Sisa Piutang</div><div class="value">Rp <?= number_format((float)($ringkasan['total_sisa'] ?? 0),0,',','.') ?></div></td>
  <td><div class="label">Pelanggan Berutang</div><div class="value"><?= number_format((int)($ringkasan['jumlah_pelanggan'] ?? 0),0,',','.') ?> pelanggan</div></td>
 </tr>
</table>

<h2>Daftar Utang Pelanggan</h2>
<table class="data">
 <thead><tr>
  <th>No</th><th>Kode</th><th>Nama Pelanggan</th><th>Nama Warung</th><th>Tanggal Utang</th><th>Jatuh Tempo</th>
  <th class="num">Total Utang</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Status</th>
 </tr></thead>
 <tbody>
 <?php if (!empty($utang)): foreach ($utang as $i => $u): ?>
 <tr>
  <td><?= $i+1 ?></td><td><?= esc($u['kode_pelanggan'] ?? '-') ?></td>
  <td><?= esc($u['nama_pelanggan'] ?? '-') ?></td><td><?= esc($u['nama_toko'] ?? '-') ?></td>
  <td><?= !empty($u['tanggal_utang']) ? date('d/m/Y',strtotime($u['tanggal_utang'])) : '-' ?></td>
  <td><?= !empty($u['jatuh_tempo']) ? date('d/m/Y',strtotime($u['jatuh_tempo'])) : '-' ?></td>
  <td class="num">Rp <?= number_format((float)$u['total_utang'],0,',','.') ?></td>
  <td class="num">Rp <?= number_format((float)$u['total_dibayar'],0,',','.') ?></td>
  <td class="num">Rp <?= number_format((float)$u['sisa_utang'],0,',','.') ?></td>
  <td><?= esc($u['status_utang'] ?? '-') ?></td>
 </tr>
 <?php endforeach; else: ?>
 <tr><td colspan="10" style="text-align:center;padding:15px">Tidak ada data utang untuk filter ini.</td></tr>
 <?php endif; ?>
 </tbody>
</table>

<h2>Riwayat Pembayaran yang Disetujui</h2>
<table class="data">
 <thead><tr><th>No</th><th>Tanggal</th><th>Kode Pelanggan</th><th>Nama Pelanggan</th><th>Metode</th><th>Petugas</th><th class="num">Jumlah Pembayaran</th></tr></thead>
 <tbody>
 <?php if (!empty($pembayaran)): foreach ($pembayaran as $i => $p): ?>
 <tr>
  <td><?= $i+1 ?></td><td><?= !empty($p['tanggal_bayar']) ? date('d/m/Y H:i',strtotime($p['tanggal_bayar'])) : '-' ?></td>
  <td><?= esc($p['kode_pelanggan'] ?? '-') ?></td><td><?= esc($p['nama_pelanggan'] ?? '-') ?></td>
  <td><?= esc($p['metode_bayar'] ?? '-') ?></td><td><?= esc($p['nama_petugas'] ?? '-') ?></td>
  <td class="num">Rp <?= number_format((float)$p['jumlah_bayar'],0,',','.') ?></td>
 </tr>
 <?php endforeach; else: ?>
 <tr><td colspan="7" style="text-align:center;padding:15px">Belum ada pembayaran yang disetujui.</td></tr>
 <?php endif; ?>
 </tbody>
</table>
<div class="note">Catatan: Laporan ini bersumber langsung dari data database. Pembayaran yang masih menunggu verifikasi atau ditolak tidak dihitung sebagai pembayaran yang disetujui.</div>
<div class="footer">Grosir Bu Dewi • Dokumen laporan utang pelanggan • Dicetak pada <?= esc($tanggalCetak) ?></div>
</body>
</html>
