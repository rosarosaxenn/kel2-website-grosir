<?php
$rupiah = static fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Retur Penjualan</title>
<style>
@page{margin:25px 28px}
body{font-family:DejaVu Sans,sans-serif;color:#29243a;font-size:9px;line-height:1.45}
.header{text-align:center;border-bottom:3px solid #30216f;padding-bottom:12px}
.header h1{margin:0;color:#30216f;font-size:19px}
.header p{margin:4px 0 0;color:#746b7c;font-size:8px}
.title{text-align:center;margin:17px 0 14px}
.title h2{margin:0 0 4px;color:#30216f;font-size:15px}
.title p{margin:0;color:#746b7c;font-size:8px}
.summary{width:100%;border-collapse:collapse;margin-bottom:15px}
.summary td{width:50%;border:1px solid #ded8e8;background:#f7f5fb;padding:10px}
.label{color:#756b82;font-size:8px;font-weight:bold;text-transform:uppercase}
.value{color:#30216f;font-size:14px;font-weight:bold;margin-top:4px}
table.data{width:100%;border-collapse:collapse}
.data th{background:#30216f;color:#fff;padding:7px 5px;text-align:center;font-size:7px}
.data td{border:1px solid #ddd7e2;padding:6px 5px;font-size:7px;vertical-align:top}
.data tr:nth-child(even) td{background:#faf9fc}
.center{text-align:center}.right{text-align:right}
.note{margin-top:12px;padding:9px;border:1px solid #e2dcec;background:#faf9fc}
.footer{margin-top:17px;padding-top:7px;border-top:1px solid #ddd;color:#81788a;font-size:7px}
</style>
</head>
<body>
<div class="header">
    <h1><?= esc($toko['nama_toko'] ?? 'GROSIR BU DEWI') ?></h1>
    <p>LAPORAN ADMINISTRASI RETUR PENJUALAN</p>
</div>

<div class="title">
    <h2>LAPORAN RETUR PENJUALAN</h2>
    <p>Dicetak pada <?= esc($tanggalCetak) ?> WIB</p>
</div>

<table class="summary">
<tr>
    <td><div class="label">Jumlah Transaksi Retur</div><div class="value"><?= (int) ($ringkasan['total_retur'] ?? 0) ?></div></td>
    <td><div class="label">Total Nilai Retur</div><div class="value"><?= $rupiah($ringkasan['nilai_total'] ?? 0) ?></div></td>
</tr>
</table>

<table class="data">
<thead>
<tr>
    <th>No</th>
    <th>ID Retur</th>
    <th>Tanggal Retur</th>
    <th>ID Penjualan</th>
    <th>ID Pelanggan</th>
    <th>Nama Barang</th>
    <th>Jumlah</th>
    <th>Harga Satuan</th>
    <th>Subtotal</th>
    <th>Kembali ke Stok</th>
    <th>Alasan</th>
</tr>
</thead>
<tbody>
<?php $no = 1; $totalRincian = 0; ?>
<?php if (!empty($retur)): ?>
    <?php foreach ($retur as $r): ?>
        <?php
        $db = \Config\Database::connect();
        $items = $db->table('detail_retur d')
            ->select('d.jumlah, d.harga_satuan, d.subtotal, d.kembali_ke_stok, b.nama_barang')
            ->join('barang b', 'b.id_barang = d.id_barang', 'left')
            ->where('d.id_retur', (int) $r['id_retur'])
            ->orderBy('d.id_detail_retur', 'ASC')
            ->get()->getResultArray();
        ?>
        <?php if ($items): ?>
            <?php foreach ($items as $item): ?>
                <?php $totalRincian += (float) $item['subtotal']; ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <td><?= (int) $r['id_retur'] ?></td>
                    <td><?= !empty($r['tanggal_retur']) ? date('d/m/Y H:i', strtotime($r['tanggal_retur'])) : '-' ?></td>
                    <td><?= esc($r['id_penjualan'] ?? '-') ?></td>
                    <td><?= esc($r['id_pelanggan'] ?? '-') ?></td>
                    <td><?= esc($item['nama_barang'] ?? '-') ?></td>
                    <td class="right"><?= number_format((float) $item['jumlah'], 3, ',', '.') ?></td>
                    <td class="right"><?= $rupiah($item['harga_satuan']) ?></td>
                    <td class="right"><?= $rupiah($item['subtotal']) ?></td>
                    <td class="center"><?= !empty($item['kembali_ke_stok']) ? 'Ya' : 'Tidak' ?></td>
                    <td><?= esc($r['alasan'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td class="center"><?= $no++ ?></td>
                <td><?= (int) $r['id_retur'] ?></td>
                <td><?= !empty($r['tanggal_retur']) ? date('d/m/Y H:i', strtotime($r['tanggal_retur'])) : '-' ?></td>
                <td><?= esc($r['id_penjualan'] ?? '-') ?></td>
                <td><?= esc($r['id_pelanggan'] ?? '-') ?></td>
                <td colspan="6">Tidak ada rincian barang</td>
                <td><?= esc($r['alasan'] ?? '-') ?></td>
            </tr>
        <?php endif; ?>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="11" class="center">Belum ada data retur penjualan.</td></tr>
<?php endif; ?>
</tbody>
</table>

<div class="note">
    <strong>Total nilai retur pada tabel utama:</strong>
    <?= $rupiah($ringkasan['nilai_total'] ?? 0) ?>.
    <br>
    <strong>Total subtotal rincian barang yang tercetak:</strong>
    <?= $rupiah($totalRincian) ?>.
    Nilai retur utama mengikuti kolom total_retur pada tabel retur_penjualan.
</div>

<div class="footer">
    <?= esc($toko['nama_toko'] ?? 'Grosir Bu Dewi') ?> |
    Laporan Retur Penjualan | Dicetak <?= esc($tanggalCetak) ?> WIB
</div>
</body>
</html>
