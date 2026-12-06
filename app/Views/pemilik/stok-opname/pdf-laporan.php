<?php
$formatAngka = static fn($n) => number_format((float) ($n ?? 0), 2, ',', '.');
$kodeSO = static function ($tanggal, $id) {
    return 'SO-' . date('Y', strtotime($tanggal)) . '-'
        . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
};
$ringkasan = $ringkasan ?? [];
$sesi = $sesi ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 28px 30px; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #30284b; }
.header { border-bottom: 3px solid #30216f; padding-bottom: 12px; margin-bottom: 20px; }
.header h1 { font-size: 19px; color: #30216f; margin: 0 0 5px; }
.header p { margin: 3px 0; color: #777; }
.title { text-align: center; margin: 22px 0; }
.title h2 { font-size: 16px; color: #30216f; margin-bottom: 5px; }
.title p { color: #777; margin: 3px; }
.summary { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
.summary td { width: 25%; padding: 12px; border: 1px solid #e9dfd4; background: #faf7f2; }
.summary strong { display: block; font-size: 17px; color: #30216f; margin-top: 5px; }
h3 { font-size: 12px; color: #30216f; margin: 16px 0 8px; }
table.data { width: 100%; border-collapse: collapse; }
.data th { background: #30216f; color: white; padding: 9px 6px; text-align: center; font-size: 8px; }
.data td { padding: 8px 6px; border: 1px solid #ded8d0; text-align: center; }
.data tr:nth-child(even) td { background: #faf7f2; }
.left { text-align: left !important; }
.footer { margin-top: 25px; font-size: 8px; color: #777; border-top: 1px solid #ddd; padding-top: 10px; }
.signatures { width: 100%; margin-top: 30px; text-align: center; }
.signatures td { width: 50%; padding: 8px; }
.space { height: 60px; }
</style>
</head>
<body>
<div class="header">
    <h1>GROSIR BU DEWI</h1>
    <p>Sistem Manajemen Persediaan</p>
    <p>Dokumen Resmi Laporan Audit Stok Opname</p>
</div>
<div class="title">
    <h2>LAPORAN STOK OPNAME PERSEDIAAN</h2>
    <p>Rekap seluruh sesi audit yang tercatat dalam sistem</p>
    <p>Tanggal Cetak: <?= esc($tanggalCetak ?? date('d/m/Y H:i:s')) ?></p>
</div>
<table class="summary"><tr>
    <td>Total Sesi<strong><?= (int) ($ringkasan['total'] ?? 0) ?></strong></td>
    <td>Sedang Berlangsung<strong><?= (int) ($ringkasan['draft'] ?? 0) ?></strong></td>
    <td>Menunggu Persetujuan<strong><?= (int) ($ringkasan['menunggu'] ?? 0) ?></strong></td>
    <td>Selesai dan Disahkan<strong><?= (int) ($ringkasan['selesai'] ?? 0) ?></strong></td>
</tr></table>
<h3>Riwayat Sesi Stok Opname</h3>
<table class="data">
<thead><tr>
    <th>No</th><th>Kode Opname</th><th>Tanggal</th><th>Petugas</th>
    <th>Jumlah Item</th><th>Total Selisih</th><th>Total Kurang</th>
    <th>Total Lebih</th><th>Status</th><th>Keputusan Owner</th>
</tr></thead>
<tbody>
<?php if (!empty($sesi)): ?>
    <?php foreach ($sesi as $i => $row): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= esc($kodeSO($row['tanggal_opname'], $row['id_opname'])) ?></td>
        <td><?= !empty($row['tanggal_opname']) ? date('d/m/Y', strtotime($row['tanggal_opname'])) : '-' ?></td>
        <td class="left"><?= esc($row['nama_petugas'] ?? '-') ?></td>
        <td><?= (int) ($row['jumlah_item'] ?? 0) ?></td>
        <td><?= $formatAngka($row['total_selisih_item'] ?? 0) ?></td>
        <td><?= $formatAngka($row['total_kurang'] ?? 0) ?></td>
        <td><?= $formatAngka($row['total_lebih'] ?? 0) ?></td>
        <td><?= esc($row['status_opname'] ?? '-') ?></td>
        <td class="left"><?= esc($row['keputusan_owner'] ?? 'Belum diputuskan') ?></td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="10">Belum ada data stok opname.</td></tr>
<?php endif; ?>
</tbody></table>
<div class="footer">
    <p>Dokumen dibuat otomatis oleh Sistem Grosir Bu Dewi.</p>
    <p>Data laporan bersumber dari database stok opname. Dicetak oleh: <?= esc($namaPemilik ?? 'Bu Dewi') ?></p>
</div>
<table class="signatures"><tr>
    <td>Dibuat oleh,<div class="space"></div><strong><?= esc($namaPemilik ?? 'Bu Dewi') ?></strong><br>Pemilik</td>
    <td>Diperiksa oleh,<div class="space"></div><strong>________________________</strong><br>Petugas Pemeriksa</td>
</tr></table>
</body></html>
