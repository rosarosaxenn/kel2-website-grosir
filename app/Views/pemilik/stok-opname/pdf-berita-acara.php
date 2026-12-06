<?php
$formatAngka = static fn($n) => number_format((float) ($n ?? 0), 2, ',', '.');
$detail = $detail ?? [];
$items = $detail['items'] ?? [];
$tanggal = $detail['tanggal_opname'] ?? date('Y-m-d');
$kode = 'SO-' . date('Y', strtotime($tanggal)) . '-'
    . str_pad((string) ($detail['id_opname'] ?? 0), 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 28px 30px; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #30284b; line-height: 1.5; }
.header { border-bottom: 3px solid #30216f; padding-bottom: 12px; text-align: center; }
.header h1 { font-size: 20px; color: #30216f; margin: 0; }
.header p { margin: 3px 0; color: #777; }
.title { text-align: center; margin: 22px 0; }
.title h2 { font-size: 16px; color: #30216f; text-decoration: underline; margin-bottom: 5px; }
.identity { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
.identity td { padding: 7px; border: 1px solid #ded8d0; }
.identity td:first-child { width: 23%; background: #f5f1eb; font-weight: bold; }
h3 { color: #30216f; font-size: 11px; margin: 17px 0 8px; }
.data { width: 100%; border-collapse: collapse; }
.data th { background: #30216f; color: white; padding: 8px 5px; font-size: 8px; text-align: center; }
.data td { border: 1px solid #ded8d0; padding: 7px 5px; text-align: center; }
.data tr:nth-child(even) td { background: #faf7f2; }
.left { text-align: left !important; }
.summary { width: 100%; border-collapse: collapse; margin-top: 12px; }
.summary td { width: 33.33%; border: 1px solid #ded8d0; padding: 10px; background: #f8f5f0; }
.decision, .note { border: 1px solid #ded8d0; padding: 11px; margin-top: 10px; background: #faf7f2; }
.signatures { width: 100%; margin-top: 30px; text-align: center; }
.signatures td { width: 50%; vertical-align: top; }
.sign-space { height: 65px; }
.footer { border-top: 1px solid #ddd; margin-top: 20px; padding-top: 8px; font-size: 8px; color: #777; }
</style>
</head>
<body>
<div class="header">
    <h1>GROSIR BU DEWI</h1>
    <p>Sistem Manajemen Persediaan</p>
    <p>Dokumen Administrasi Audit Persediaan</p>
</div>
<div class="title">
    <h2>BERITA ACARA STOK OPNAME</h2>
    <p>Nomor: BAO/<?= esc($kode) ?></p>
</div>
<p>
    Pada tanggal <strong><?= date('d/m/Y', strtotime($tanggal)) ?></strong>,
    telah dilaksanakan pemeriksaan fisik persediaan barang pada Grosir Bu Dewi.
</p>
<h3>A. IDENTITAS PELAKSANAAN</h3>
<table class="identity">
<tr><td>Nomor Sesi Opname</td><td><?= esc($kode) ?></td></tr>
<tr><td>Tanggal Pelaksanaan</td><td><?= date('d/m/Y', strtotime($tanggal)) ?></td></tr>
<tr><td>Petugas Pemeriksa</td><td><?= esc($detail['nama_petugas'] ?? '-') ?></td></tr>
<tr><td>Status Opname</td><td><?= esc($detail['status_opname'] ?? '-') ?></td></tr>
<tr><td>Catatan Sesi</td><td><?= esc($detail['catatan'] ?? '-') ?: '-' ?></td></tr>
</table>
<h3>B. HASIL PEMERIKSAAN FISIK PERSEDIAAN</h3>
<table class="data"><thead><tr>
    <th>No</th><th>Kode Barang</th><th>Nama Barang</th><th>Lokasi</th>
    <th>Stok Sistem</th><th>Stok Fisik</th><th>Selisih</th><th>Keterangan</th>
</tr></thead><tbody>
<?php if ($items): ?>
    <?php foreach ($items as $i => $item): $selisih = (float) ($item['selisih'] ?? 0); ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= esc($item['kode_barang'] ?? '-') ?></td>
        <td class="left"><?= esc($item['nama_barang'] ?? '-') ?></td>
        <td><?= esc($item['lokasi'] ?? '-') ?></td>
        <td><?= $formatAngka($item['stok_sistem'] ?? 0) ?></td>
        <td><?= $formatAngka($item['stok_fisik'] ?? 0) ?></td>
        <td><?= $selisih > 0 ? '+' : '' ?><?= $formatAngka($selisih) ?></td>
        <td class="left"><?= esc($item['keterangan'] ?? '-') ?: '-' ?></td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="8">Belum ada hasil penghitungan fisik.</td></tr>
<?php endif; ?>
</tbody></table>
<h3>C. RINGKASAN SELISIH PERSEDIAAN</h3>
<table class="summary"><tr>
    <td><strong>Total Barang Kurang</strong><br><?= $formatAngka($sumKurang ?? 0) ?></td>
    <td><strong>Total Barang Lebih</strong><br>+<?= $formatAngka($sumLebih ?? 0) ?></td>
    <td><strong>Selisih Netto</strong><br><?= $formatAngka(($sumLebih ?? 0) - ($sumKurang ?? 0)) ?></td>
</tr></table>
<h3>D. KEPUTUSAN PEMILIK</h3>
<div class="decision">
    <strong>Keputusan Owner:</strong><br><?= esc($detail['keputusan_owner'] ?? 'Belum ada keputusan') ?><br><br>
    <strong>Status:</strong><br><?= esc($detail['status_opname'] ?? '-') ?><br><br>
    <strong>Catatan Owner:</strong><br><?= esc($detail['catatan_owner'] ?? '-') ?: '-' ?>
</div>
<div class="note">
    <strong>Catatan:</strong><br>
    Hasil pemeriksaan fisik menjadi dasar evaluasi persediaan. Penyesuaian saldo stok sistem hanya dilakukan setelah mendapatkan persetujuan resmi dari pemilik.
</div>
<h3>E. PENGESAHAN BERITA ACARA</h3>
<p>
    Demikian berita acara ini dibuat berdasarkan hasil penghitungan fisik persediaan
    yang tercatat dalam sistem untuk digunakan sebagai dokumen pemeriksaan dan pertanggungjawaban stok.
</p>
<table class="signatures"><tr>
    <td>Petugas Pemeriksa<div class="sign-space"></div><strong><?= esc($detail['nama_petugas'] ?? '________________') ?></strong></td>
    <td>Mengetahui dan Menyetujui<div class="sign-space"></div><strong><?= esc($namaPemilik ?? 'Bu Dewi') ?></strong><br>Pemilik Grosir Bu Dewi</td>
</tr></table>
<div class="footer">Grosir Bu Dewi | Berita Acara Stok Opname | <?= esc($kode) ?></div>
</body></html>
