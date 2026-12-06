<?php
$rupiah = static fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
$items = $detail['items'] ?? [];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Berita Acara Retur Penjualan</title>
<style>
@page{margin:32px 42px}
body{font-family:DejaVu Sans,sans-serif;color:#252238;font-size:10px;line-height:1.55}
.header{text-align:center;border-bottom:3px solid #30216f;padding-bottom:12px}
.header h1{margin:0;font-size:20px;color:#30216f}
.header p{margin:3px 0 0;font-size:8px;color:#776f82}
.title{text-align:center;margin:22px 0 18px}
.title h2{font-size:15px;color:#30216f;margin:0;text-decoration:underline}
.title p{margin:5px 0 0;font-size:9px}
.intro{text-align:justify;margin-bottom:14px}
h3{color:#30216f;font-size:10px;margin:17px 0 7px}
.identity,.items{width:100%;border-collapse:collapse}
.identity th,.identity td,.items th,.items td{border:1px solid #d9d3df;padding:8px;font-size:9px}
.identity th{width:31%;background:#f5f2f9;text-align:left;color:#40365c}
.items th{background:#30216f;color:#fff;text-align:center}
.items td{vertical-align:top}
.note{border:1px solid #d9d3df;background:#faf9fc;padding:11px;margin-top:12px}
.signatures{width:100%;margin-top:38px;border-collapse:collapse;text-align:center}
.signatures td{width:50%;vertical-align:top;padding:5px 15px}
.signspace{height:70px}
.footer{margin-top:28px;border-top:1px solid #ddd;padding-top:7px;font-size:7px;color:#81788a}
</style>
</head>
<body>
<div class="header">
    <h1><?= esc($toko['nama_toko'] ?? 'GROSIR BU DEWI') ?></h1>
    <p>DOKUMEN ADMINISTRASI RETUR PENJUALAN</p>
</div>

<div class="title">
    <h2>BERITA ACARA RETUR PENJUALAN</h2>
    <p>Nomor Dokumen: BAR/RETUR/<?= (int) $detail['id_retur'] ?></p>
</div>

<p class="intro">
    Berita acara ini dibuat sebagai dokumentasi pencatatan retur penjualan
    berdasarkan data yang tersimpan pada sistem <?= esc($toko['nama_toko'] ?? 'Grosir Bu Dewi') ?>.
</p>

<h3>A. IDENTITAS RETUR</h3>
<table class="identity">
<tr><th>ID Retur</th><td><?= (int) $detail['id_retur'] ?></td></tr>
<tr><th>Tanggal Retur</th><td><?= !empty($detail['tanggal_retur']) ? date('d/m/Y H:i', strtotime($detail['tanggal_retur'])) . ' WIB' : '-' ?></td></tr>
<tr><th>ID Penjualan</th><td><?= esc($detail['id_penjualan'] ?? '-') ?></td></tr>
<tr><th>ID Pelanggan</th><td><?= esc($detail['id_pelanggan'] ?? '-') ?></td></tr>
<tr><th>Petugas Pencatat</th><td><?= esc($detail['nama_lengkap'] ?? ($detail['id_pengguna'] ?? '-')) ?></td></tr>
</table>

<h3>B. RINCIAN BARANG YANG DIRETUR</h3>
<table class="items">
<thead>
<tr>
    <th>Kode Barang</th>
    <th>Nama Barang</th>
    <th>Jumlah</th>
    <th>Harga Satuan</th>
    <th>Subtotal</th>
    <th>Kembali ke Stok</th>
</tr>
</thead>
<tbody>
<?php if ($items): ?>
    <?php foreach ($items as $item): ?>
        <tr>
            <td><?= esc($item['kode_barang'] ?? '-') ?></td>
            <td><?= esc($item['nama_barang'] ?? '-') ?></td>
            <td style="text-align:right"><?= number_format((float) $item['jumlah'], 3, ',', '.') ?></td>
            <td style="text-align:right"><?= $rupiah($item['harga_satuan']) ?></td>
            <td style="text-align:right"><?= $rupiah($item['subtotal']) ?></td>
            <td style="text-align:center"><?= !empty($item['kembali_ke_stok']) ? 'Ya' : 'Tidak' ?></td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="6" style="text-align:center">Tidak ada rincian barang pada retur ini.</td></tr>
<?php endif; ?>
</tbody>
</table>

<h3>C. ALASAN DAN NILAI RETUR</h3>
<table class="identity">
<tr><th>Alasan Retur</th><td><?= nl2br(esc($detail['alasan'] ?? '-')) ?></td></tr>
<tr><th>Total Retur</th><td><strong><?= $rupiah($detail['total_retur'] ?? 0) ?></strong></td></tr>
</table>

<div class="note">
    Dokumen ini merupakan berita acara pencatatan retur berdasarkan tabel
    retur_penjualan dan detail_retur. Kolom kembali_ke_stok menunjukkan nilai
    pencatatan pada detail retur. Dokumen ini tidak menyatakan adanya persetujuan
    owner atau perubahan stok di luar data yang tersedia pada database.
</div>

<p style="margin-top:15px;text-align:justify">
    Demikian Berita Acara Retur Penjualan ini dibuat sebagai dokumentasi
    administrasi berdasarkan data yang tercatat dalam sistem.
</p>

<table class="signatures">
<tr>
    <td>
        Petugas Pencatat
        <div class="signspace"></div>
        <strong><?= esc($detail['nama_lengkap'] ?? '________________________') ?></strong>
    </td>
    <td>
        Mengetahui, Pemilik Toko
        <div class="signspace"></div>
        <strong>________________________</strong>
    </td>
</tr>
</table>

<div class="footer">
    <?= esc($toko['nama_toko'] ?? 'Grosir Bu Dewi') ?> |
    Berita Acara Retur Penjualan | Dicetak <?= esc($tanggalCetak) ?> WIB
</div>
</body>
</html>
