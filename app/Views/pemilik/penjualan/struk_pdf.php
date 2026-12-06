<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk <?= esc($faktur['nomor_nota'] ?? 'Penjualan') ?></title>
    <style>
        @page { margin: 5mm 4mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #222;
            font-size: 9px;
            line-height: 1.4;
            margin: 0;
        }
        .receipt { width: 100%; }
        .center { text-align: center; }
        .store {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .muted { color: #555; }
        .rule {
            border-top: 1px dashed #555;
            margin: 7px 0;
            height: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }
        .right { text-align: right; }
        .item-name { font-weight: bold; }
        .item-meta { color: #555; font-size: 8px; }
        .total td { font-weight: bold; font-size: 10px; padding-top: 5px; }
        .grand { font-size: 12px !important; }
        .footer { margin-top: 10px; text-align: center; font-size: 8px; }
        .label { width: 34%; color: #555; }
    </style>
</head>
<body>
<div class="receipt">
    <div class="center">
        <div class="store"><?= esc($faktur['nama_toko'] ?? 'Grosir Bu Dewi') ?></div>
        <div class="muted">Struk Pembelian</div>
    </div>

    <div class="rule"></div>
    <table>
        <tr><td class="label">No. Nota</td><td class="right"><?= esc($faktur['nomor_nota'] ?? '-') ?></td></tr>
        <tr><td class="label">Tanggal</td><td class="right"><?= esc(date('d/m/Y H:i', strtotime($faktur['tanggal_penjualan']))) ?> WIB</td></tr>
        <tr><td class="label">Pelanggan</td><td class="right"><?= esc($faktur['nama_pelanggan'] ?? 'Pelanggan Umum') ?></td></tr>
        <tr><td class="label">Kasir</td><td class="right">ID <?= esc($faktur['id_pengguna'] ?? '-') ?></td></tr>
    </table>

    <div class="rule"></div>
    <?php foreach ($detail as $item): ?>
        <table>
            <tr>
                <td colspan="2" class="item-name"><?= esc($item['nama_barang'] ?? 'Barang') ?></td>
            </tr>
            <tr>
                <td class="item-meta">
                    <?= number_format((float) ($item['jumlah'] ?? 0), 2, ',', '.') ?>
                    <?= esc($item['singkatan'] ?? $item['nama_satuan'] ?? 'unit') ?>
                    x Rp <?= number_format((float) ($item['harga_satuan'] ?? 0), 0, ',', '.') ?>
                </td>
                <td class="right">
                    Rp <?= number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') ?>
                </td>
            </tr>
        </table>
    <?php endforeach; ?>

    <div class="rule"></div>
    <table>
        <tr><td>Subtotal</td><td class="right">Rp <?= number_format((float) ($faktur['subtotal'] ?? 0), 0, ',', '.') ?></td></tr>
        <tr><td>Pembulatan</td><td class="right">Rp <?= number_format((float) ($faktur['pembulatan'] ?? 0), 0, ',', '.') ?></td></tr>
        <tr class="total grand"><td>TOTAL</td><td class="right">Rp <?= number_format((float) ($faktur['total_belanja'] ?? 0), 0, ',', '.') ?></td></tr>
        <tr><td>Metode Bayar</td><td class="right"><?= esc($faktur['metode_pembayaran'] ?? 'Tidak dicatat') ?></td></tr>
        <tr><td>Status</td><td class="right"><?= esc($faktur['status_pembayaran'] ?? $faktur['status_penjualan'] ?? '-') ?></td></tr>
        <?php if (isset($faktur['jumlah_bayar'])): ?>
            <tr><td>Jumlah Bayar</td><td class="right">Rp <?= number_format((float) $faktur['jumlah_bayar'], 0, ',', '.') ?></td></tr>
        <?php endif; ?>
        <?php if (isset($faktur['kembalian'])): ?>
            <tr><td>Kembalian</td><td class="right">Rp <?= number_format((float) $faktur['kembalian'], 0, ',', '.') ?></td></tr>
        <?php endif; ?>
    </table>

    <div class="rule"></div>
    <div class="footer">
        Terima kasih telah berbelanja di <?= esc($faktur['nama_toko'] ?? 'Grosir Bu Dewi') ?>.<br>
        Simpan struk ini sebagai bukti transaksi.<br>
        Dicetak: <?= esc($tanggalCetak) ?>
    </div>
</div>
</body>
</html>
