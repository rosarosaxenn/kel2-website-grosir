
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Penjualan</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
body{background:#fff8f1;font:12px 'DM Sans',sans-serif;color:#30284b;padding:25px}
.box{max-width:850px;margin:auto;background:white;border:1px solid #eee3d9;border-radius:13px;padding:25px}
h1{font:700 25px 'Playfair Display';color:#30216f}
p{margin:8px 0;color:#92869a}
table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{text-align:left;padding:12px;border-bottom:1px solid #eee3d9;font-size:11px}
th{background:#f8f1e9}
.total{text-align:right;margin-top:20px;font-size:18px;font-weight:700;color:#30216f}
.actions{display:flex;gap:10px;margin-top:20px}
a{padding:10px 14px;border-radius:7px;text-decoration:none;background:#30216f;color:white;font-size:10px}
</style>
</head>
<body>
<div class="box">
    <h1>Detail Transaksi Penjualan</h1>
    <p>GROSIR BU DEWI</p>
    <hr>
    <p>Nomor Nota: <strong><?= esc($faktur['no_nota']) ?></strong></p>
    <p>Tanggal: <?= date('d-m-Y H:i', strtotime($faktur['tanggal_penjualan'])) ?></p>
    <p>Metode Pembayaran: <?= esc($faktur['metode_pembayaran']) ?></p>
    <p>Status: <?= esc($faktur['status_penjualan']) ?></p>

    <table>
        <thead>
            <tr><th>Produk</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr>
        </thead>
        <tbody>
        <?php foreach ($detail as $d): ?>
            <tr>
                <td><?= esc($d['nama_barang']) ?></td>
                <td><?= number_format($d['jumlah'],0,',','.') ?></td>
                <td>Rp <?= number_format($d['harga_satuan'],0,',','.') ?></td>
                <td>Rp <?= number_format($d['subtotal'],0,',','.') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total">Total: Rp <?= number_format($faktur['total_belanja'],0,',','.') ?></div>
    <p>Jumlah Bayar: Rp <?= number_format($faktur['jumlah_bayar'],0,',','.') ?></p>
    <p>Kembalian: Rp <?= number_format($faktur['kembalian'],0,',','.') ?></p>

    <div class="actions">
        <a href="<?= base_url('pemilik/penjualan') ?>">Kembali</a>
        <a target="_blank" href="<?= base_url('pemilik/penjualan/struk/'.$faktur['id_penjualan']) ?>">Cetak Struk</a>
    </div>
</div>
</body>
</html>
