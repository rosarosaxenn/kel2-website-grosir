
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Struk <?= esc($faktur['no_nota']) ?></title>
<style>
body{font-family:Arial,sans-serif;color:#222}
.struk{width:300px;margin:20px auto;padding:10px}
.center{text-align:center}
hr{border:0;border-top:1px dashed #777;margin:10px 0}
table{width:100%;font-size:12px;border-collapse:collapse}
td{padding:4px 0}
.right{text-align:right}
.total{font-weight:bold;font-size:14px}
@media print{.no-print{display:none}body{margin:0}.struk{margin:0 auto}}
</style>
</head>
<body>
<div class="struk">
    <div class="center">
        <h3>GROSIR BU DEWI</h3>
        <p>Terima kasih telah berbelanja</p>
    </div>
    <hr>
    <p>Nota: <?= esc($faktur['no_nota']) ?></p>
    <p>Tanggal: <?= date('d/m/Y H:i', strtotime($faktur['tanggal_penjualan'])) ?></p>
    <hr>

    <table>
        <?php foreach ($detail as $d): ?>
            <tr><td colspan="2"><?= esc($d['nama_barang']) ?></td></tr>
            <tr>
                <td><?= number_format($d['jumlah'],0,',','.') ?> x Rp <?= number_format($d['harga_satuan'],0,',','.') ?></td>
                <td class="right">Rp <?= number_format($d['subtotal'],0,',','.') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <hr>
    <table>
        <tr class="total">
            <td>TOTAL</td>
            <td class="right">Rp <?= number_format($faktur['total_belanja'],0,',','.') ?></td>
        </tr>
        <tr><td>Bayar</td><td class="right">Rp <?= number_format($faktur['jumlah_bayar'],0,',','.') ?></td></tr>
        <tr><td>Kembalian</td><td class="right">Rp <?= number_format($faktur['kembalian'],0,',','.') ?></td></tr>
    </table>

    <hr>
    <div class="center">
        <p>Metode: <?= esc($faktur['metode_pembayaran']) ?></p>
        <p><?= esc($faktur['status_penjualan']) ?></p>
        <p>Terima kasih atas kunjungan Anda.</p>
    </div>
    <button class="no-print" onclick="window.print()">Cetak Struk</button>
</div>
</body>
</html>
