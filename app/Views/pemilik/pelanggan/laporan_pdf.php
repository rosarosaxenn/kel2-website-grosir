<?php
$rp = static fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$fmt = static function ($v) {
    if (!$v) return '-';
    try { return date('d/m/Y H:i', strtotime((string) $v)); }
    catch (\Throwable $e) { return (string) $v; }
};
$esc = static fn($v) => esc((string) ($v ?? '-'));
$total = count($pelanggan ?? []);
$aktif = count(array_filter($pelanggan ?? [], static fn($p) => !empty($p['status_aktif'])));
$nonaktif = $total - $aktif;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 24px 28px 30px; }
body { font-family: DejaVu Sans, sans-serif; color:#30284b; font-size:9px; }
.header { border-bottom:2px solid #30216f; padding-bottom:9px; margin-bottom:14px; }
.brand { font-size:17px; font-weight:bold; color:#30216f; }
.sub { color:#766d7b; font-size:8px; margin-top:3px; }
.title { text-align:center; margin:12px 0 3px; font-size:16px; color:#30216f; font-weight:bold; }
.meta { text-align:center; color:#766d7b; font-size:8px; margin-bottom:12px; }
.stats { width:100%; border-collapse:collapse; margin-bottom:13px; }
.stats td { width:25%; border:1px solid #e7dfeb; background:#f5f2fa; padding:8px; }
.stats small { display:block; color:#766d7b; font-size:7px; margin-bottom:4px; }
.stats strong { font-size:12px; color:#30216f; }
h3 { color:#30216f; font-size:11px; margin:13px 0 6px; border-bottom:1px solid #e8e1d8; padding-bottom:4px; }
.customer { page-break-inside:avoid; margin-bottom:12px; border:1px solid #e8e1d8; padding:8px; }
.identity { width:100%; border-collapse:collapse; margin-bottom:6px; }
.identity td { padding:3px 5px; width:33.3%; vertical-align:top; }
.label { color:#8b8177; font-size:7px; text-transform:uppercase; }
.value { font-weight:bold; margin-top:2px; }
table.data { width:100%; border-collapse:collapse; margin-top:5px; }
.data th { background:#30216f; color:#fff; text-align:left; padding:5px; font-size:7px; }
.data td { border:1px solid #e7e1dc; padding:5px; font-size:7px; vertical-align:top; }
.muted { color:#827a82; }
.section-note { color:#827a82; font-size:7px; margin:3px 0; }
.footer { border-top:1px solid #ddd; margin-top:16px; padding-top:6px; color:#827a82; font-size:7px; }
</style>
</head>
<body>
<div class="header">
  <div class="brand">GROSIR BU DEWI</div>
  <div class="sub">Sembako dan Kebutuhan Pokok | Laporan Data Pelanggan</div>
</div>
<div class="title">LAPORAN DATA PELANGGAN</div>
<div class="meta">Daftar pelanggan, transaksi belanja terakhir, serta riwayat utang dan setoran<br>Tanggal cetak: <?= esc($tanggalCetak ?? date('d/m/Y H:i')) ?></div>
<table class="stats"><tr>
<td><small>TOTAL PELANGGAN</small><strong><?= $total ?></strong></td>
<td><small>PELANGGAN AKTIF</small><strong><?= $aktif ?></strong></td>
<td><small>PELANGGAN NONAKTIF</small><strong><?= $nonaktif ?></strong></td>
<td><small>TOTAL PLAFON UTANG</small><strong><?= $rp(array_sum(array_map(static fn($p) => (float)($p['batas_utang'] ?? 0), $pelanggan ?? []))) ?></strong></td>
</tr></table>

<?php if (empty($pelanggan)): ?>
<p>Tidak ada data pelanggan.</p>
<?php else: ?>
<?php foreach ($pelanggan as $p): $id=(int)$p['id_pelanggan']; ?>
<div class="customer">
  <h3><?= $esc($p['nama_toko'] ?: $p['nama_pelanggan']) ?> <span class="muted">| <?= $esc($p['kode_pelanggan'] ?? '-') ?></span></h3>
  <table class="identity">
    <tr>
      <td><div class="label">Nama pelanggan / PIC</div><div class="value"><?= $esc($p['nama_pelanggan'] ?? '-') ?></div></td>
      <td><div class="label">Nomor WhatsApp</div><div class="value"><?= $esc($p['no_hp'] ?? '-') ?></div></td>
      <td><div class="label">Email</div><div class="value"><?= $esc($p['email'] ?? '-') ?></div></td>
    </tr>
    <tr>
      <td><div class="label">Tipe pelanggan</div><div class="value"><?= $esc($p['tipe_pelanggan'] ?? '-') ?></div></td>
      <td><div class="label">Alamat</div><div class="value"><?= $esc($p['alamat'] ?? '-') ?></div></td>
      <td><div class="label">Status</div><div class="value"><?= !empty($p['status_aktif']) ? 'Aktif' : 'Nonaktif' ?></div></td>
    </tr>
  </table>

  <strong>3 Transaksi Belanja Terakhir</strong>
  <?php $trx=$riwayatTransaksi[$id] ?? []; ?>
  <?php if ($trx): ?>
  <table class="data">
    <tr><th>No. Nota</th><th>Tanggal Transaksi</th><th>Metode Pembayaran</th><th>Status</th><th>Total Belanja</th></tr>
    <?php foreach ($trx as $t): ?><tr>
      <td><?= $esc($t['no_nota'] ?? '-') ?></td><td><?= $fmt($t['tanggal_penjualan'] ?? null) ?></td>
      <td><?= $esc($t['metode_pembayaran'] ?? '-') ?></td><td><?= $esc($t['status_penjualan'] ?? '-') ?></td>
      <td><?= $rp($t['total_belanja'] ?? 0) ?></td>
    </tr><?php endforeach; ?>
  </table>
  <?php else: ?><div class="section-note">Belum ada transaksi belanja.</div><?php endif; ?>

  <strong>Riwayat Utang dan Setoran</strong>
  <?php $utangList=$riwayatUtang[$id] ?? []; ?>
  <?php if ($utangList): ?>
    <?php foreach ($utangList as $u): ?>
    <table class="data">
      <tr><th colspan="5">Utang #<?= (int)$u['id_utang'] ?> | <?= $esc($u['status_utang']) ?></th></tr>
      <tr><td>Tanggal utang: <?= $fmt($u['tanggal_utang']) ?></td><td>Jatuh tempo: <?= $fmt($u['jatuh_tempo']) ?></td><td>Total: <?= $rp($u['total_utang']) ?></td><td>Terbayar: <?= $rp($u['total_dibayar']) ?></td><td>Sisa: <?= $rp($u['sisa_utang']) ?></td></tr>
      <tr><th>Tanggal Setoran</th><th>Nominal</th><th>Metode</th><th colspan="2">Catatan</th></tr>
      <?php if (!empty($u['setoran'])): foreach ($u['setoran'] as $s): ?>
      <tr><td><?= $fmt($s['tanggal_bayar']) ?></td><td><?= $rp($s['jumlah_bayar']) ?></td><td><?= $esc($s['metode_bayar']) ?></td><td colspan="2"><?= $esc($s['catatan'] ?? '-') ?></td></tr>
      <?php endforeach; else: ?><tr><td colspan="5" class="muted">Belum ada setoran disetujui.</td></tr><?php endif; ?>
    </table>
    <?php endforeach; ?>
  <?php else: ?><div class="section-note">Belum ada riwayat utang atau setoran.</div><?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
<div class="footer">Dokumen dibuat otomatis oleh sistem Grosir Bu Dewi. Data bersumber dari database aplikasi.</div>
</body>
</html>
