<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Berita Acara Retur - Grosir Bu Dewi</title>
<style>
body{font-family:Arial,sans-serif;color:#222;margin:35px;line-height:1.6}
h1,h2{text-align:center}
h1{font-size:21px}
h2{font-size:15px}
hr{border:1px solid #333;margin:20px 0}
table{width:100%;border-collapse:collapse;margin:20px 0}
td,th{border:1px solid #777;padding:10px;text-align:left;font-size:12px}
.sign{display:flex;justify-content:space-between;margin-top:70px;text-align:center}
.sign div{width:220px}
button{padding:10px 18px;background:#30216f;color:white;border:0;border-radius:6px;cursor:pointer}
@media print{button{display:none}body{margin:20px}}
</style>
</head>
<body>

<button onclick="window.print()">Cetak Berita Acara Retur</button>

<h1><?= esc($toko['nama_toko'] ?? 'GROSIR BU DEWI') ?></h1>
<h2>BERITA ACARA RETUR BARANG (BAR)</h2>
<hr>

<p>Nomor Retur: <strong><?= esc($detail['kode_retur']) ?></strong></p>
<p>Tanggal: <?= date('d/m/Y H:i', strtotime($detail['tanggal_retur'])) ?></p>

<table>
<tr><th>Jenis Retur</th><td><?= esc($detail['jenis_retur']) ?></td></tr>
<tr><th>Pihak Terkait</th><td><?= esc($detail['pihak_terkait']) ?></td></tr>
<tr><th>Nomor Transaksi</th><td><?= esc($detail['nomor_transaksi'] ?: '-') ?></td></tr>
<tr><th>Nama Barang</th><td><?= esc($detail['nama_barang']) ?></td></tr>
<tr><th>Kode Barang</th><td><?= esc($detail['kode_barang']) ?></td></tr>
<tr><th>Jumlah</th><td><?= esc($detail['jumlah']) ?> <?= esc($detail['satuan'] ?? '') ?></td></tr>
<tr><th>Lokasi</th><td><?= esc($detail['lokasi']) ?></td></tr>
<tr><th>Alasan Retur</th><td><?= nl2br(esc($detail['alasan_retur'])) ?></td></tr>
<tr><th>Kondisi Barang</th><td><?= nl2br(esc($detail['kondisi_barang'] ?? '-')) ?></td></tr>
<tr><th>Nilai Retur</th><td>Rp <?= number_format((float)$detail['nilai_retur'], 0, ',', '.') ?></td></tr>
<tr><th>Status</th><td><?= esc($detail['status_retur']) ?></td></tr>
<tr><th>Keputusan Owner</th><td><?= esc($detail['keputusan_owner'] ?? 'Belum diputuskan') ?></td></tr>
<tr><th>Catatan Owner</th><td><?= nl2br(esc($detail['catatan_owner'] ?? '-')) ?></td></tr>
</table>

<p>
    Berita acara ini dibuat sebagai dokumentasi resmi pencatatan dan pemeriksaan
    retur barang di Grosir Bu Dewi.
</p>

<div class="sign">
    <div>
        <p>Petugas Pencatat</p>
        <br><br><br>
        <strong><?= esc($detail['nama_lengkap'] ?? 'Petugas') ?></strong>
    </div>
    <div>
        <p>Owner Grosir Bu Dewi</p>
        <br><br><br>
        <strong>______________________</strong>
    </div>
</div>

</body>
</html>
