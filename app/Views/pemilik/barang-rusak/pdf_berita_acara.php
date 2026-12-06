<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 42px 48px; }
body { font-family: DejaVu Sans, sans-serif; color:#222; font-size:11px; line-height:1.55; }
h1 { text-align:center; font-size:16px; margin:0; text-decoration:underline; }
h2 { text-align:center; font-size:12px; margin:4px 0 24px; }
p { text-align:justify; }
table { width:100%; border-collapse:collapse; margin:12px 0; }
td { padding:6px 7px; vertical-align:top; }
.label { width:34%; }
.data td { border:1px solid #999; }
.sign { width:100%; margin-top:42px; text-align:center; }
.sign td { width:50%; }
.space { height:68px; }
.small { font-size:9px; color:#555; }
</style>
</head>
<body>
<h1>BERITA ACARA PENANGANAN</h1>
<h2>BARANG RUSAK DAN KEDALUWARSA<br>GROSIR BU DEWI</h2>

<p>Pada hari ini, berdasarkan pencatatan dan pemeriksaan persediaan Grosir Bu Dewi, telah dilakukan pendataan atas barang dengan rincian sebagai berikut:</p>

<table class="data">
<tr><td class="label">Nomor Kasus</td><td><?= 'BR-' . str_pad((string)$detail['id_kerusakan'], 5, '0', STR_PAD_LEFT) ?></td></tr>
<tr><td class="label">Tanggal Pencatatan</td><td><?= esc($detail['tanggal_catat'] ?? '-') ?></td></tr>
<tr><td class="label">Nama Barang</td><td><?= esc($detail['nama_barang'] ?? '-') ?></td></tr>
<tr><td class="label">Kode Barang</td><td><?= esc($detail['kode_barang'] ?? '-') ?></td></tr>
<tr><td class="label">Jenis Temuan</td><td><?= esc($detail['jenis'] ?? '-') ?></td></tr>
<tr><td class="label">Lokasi Persediaan</td><td><?= esc($detail['lokasi'] ?? '-') ?></td></tr>
<tr><td class="label">Jumlah</td><td><?= number_format((float)($detail['jumlah'] ?? 0), 2, ',', '.') ?> <?= esc($detail['singkatan'] ?? $detail['nama_satuan'] ?? '') ?></td></tr>
<tr><td class="label">Estimasi Nilai Kerugian</td><td>Rp <?= number_format((float)($detail['nilai_kerugian'] ?? 0), 0, ',', '.') ?></td></tr>
<tr><td class="label">Petugas Pencatat</td><td><?= esc($detail['nama_lengkap'] ?? '-') ?></td></tr>
<tr><td class="label">Keputusan Penanganan</td><td><?= esc($detail['tindakan'] ?? 'Belum diputuskan') ?></td></tr>
<tr><td class="label">Keterangan</td><td><?= nl2br(esc($detail['catatan'] ?? '-')) ?></td></tr>
</table>

<p>Dengan diterbitkannya berita acara ini, data temuan tersebut dinyatakan telah didokumentasikan pada sistem persediaan. Penyesuaian stok mengikuti keputusan penanganan yang tercatat pada sistem.</p>

<table class="sign">
<tr><td>Petugas</td><td>Pemilik Grosir Bu Dewi</td></tr>
<tr><td class="space"></td><td class="space"></td></tr>
<tr><td>(........................................)</td><td>(<?= esc($namaPemilik) ?>)</td></tr>
</table>

<p class="small">Dicetak pada <?= esc($dicetak) ?>. Dokumen ini dihasilkan dari data sistem dan bukan tangkapan layar halaman aplikasi.</p>
</body>
</html>
