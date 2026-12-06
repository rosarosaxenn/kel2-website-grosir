<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    @page { size: A4 landscape; margin: 22px 24px 34px 24px; }
    body { font-family: DejaVu Sans, sans-serif; color: #25213d; font-size: 8px; }
    .header { text-align: center; border-bottom: 2px solid #30216f; padding-bottom: 9px; margin-bottom: 12px; }
    .header h1 { font-size: 17px; margin: 0 0 3px; color: #30216f; }
    .header p { margin: 2px 0; color: #625d70; }
    .title { text-align: center; margin: 10px 0 3px; font-size: 14px; font-weight: bold; text-transform: uppercase; }
    .period { text-align: center; color: #625d70; margin-bottom: 11px; }
    .meta, .summary, .report { width: 100%; border-collapse: collapse; }
    .meta { margin-bottom: 10px; }
    .meta td { padding: 5px 7px; background: #f5f2eb; border: 1px solid #e5dfd4; }
    .summary { margin-bottom: 13px; }
    .summary th { background: #30216f; color: #fff; padding: 6px; text-align: left; }
    .summary td { background: #f8f6f1; padding: 6px; border: 1px solid #e5dfd4; font-weight: bold; }
    .report { table-layout: fixed; }
    .report thead { display: table-header-group; }
    .report th { background: #30216f; color: #fff; padding: 6px 4px; text-align: left; border: 1px solid #30216f; font-size: 7px; }
    .report td { border: 1px solid #ded9e8; padding: 5px 4px; vertical-align: top; overflow-wrap: break-word; }
    .report tbody tr:nth-child(even) { background: #f8f6fb; }
    .report tfoot td { background: #eeeaf7; color: #30216f; font-weight: bold; border-top: 2px solid #30216f; }
    .right { text-align: right; }
    .center { text-align: center; }
    .empty { text-align: center; padding: 16px; background: #f8f6f1; border: 1px solid #e5dfd4; }
    .footer { position: fixed; bottom: -21px; left: 0; right: 0; text-align: center; color: #777; font-size: 7px; }
    .muted { color: #686273; }
</style>
</head>
<body>
<?php
$rupiah = static function ($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
};
$tanggal = static function ($value) {
    if (!$value) return '-';
    $ts = strtotime($value);
    return $ts ? date('d/m/Y H:i', $ts) : esc($value);
};
$daftar = $daftarPenjualan ?? [];
$totalTransaksi = count($daftar);
$totalPendapatan = (float) ($totalPendapatan ?? 0);
$totalItem = (float) ($totalItem ?? 0);
$jumlahBaris = 0;
?>
<div class="header">
    <h1>GROSIR BU DEWI</h1>
    <p>LAPORAN ADMINISTRASI PENJUALAN</p>
    <p class="muted">Dokumen laporan transaksi penjualan</p>
</div>

<div class="title">Laporan Penjualan</div>
<div class="period">Periode: <?= esc($labelPeriode ?? (($awal ?? '') . ' sampai ' . ($akhir ?? ''))) ?></div>

<table class="meta">
    <tr>
        <td><strong>Tanggal awal</strong><br><?= esc(date('d/m/Y', strtotime($awal))) ?></td>
        <td><strong>Tanggal akhir</strong><br><?= esc(date('d/m/Y', strtotime($akhir))) ?></td>
        <td><strong>Tanggal dicetak</strong><br><?= date('d/m/Y H:i') ?></td>
    </tr>
</table>

<table class="summary">
    <tr>
        <th>Total transaksi</th>
        <th>Total item terjual</th>
        <th>Total pendapatan</th>
    </tr>
    <tr>
        <td><?= number_format($totalTransaksi, 0, ',', '.') ?> transaksi</td>
        <td><?= number_format($totalItem, 0, ',', '.') ?> item</td>
        <td><?= esc($rupiah($totalPendapatan)) ?></td>
    </tr>
</table>

<h3>Rincian Seluruh Transaksi dan Barang</h3>

<?php if (empty($daftar)): ?>
    <div class="empty">Tidak terdapat transaksi penjualan pada periode yang dipilih.</div>
<?php else: ?>
<table class="report">
    <thead>
        <tr>
            <th style="width:3%" class="center">No</th>
            <th style="width:8%">Tanggal</th>
            <th style="width:9%">No. Nota</th>
            <th style="width:9%">Pelanggan</th>
            <th style="width:6%">Metode</th>
            <th style="width:6%">Status</th>
            <th style="width:7%">Kode</th>
            <th style="width:13%">Nama barang</th>
            <th style="width:5%" class="center">Jumlah</th>
            <th style="width:5%">Satuan</th>
            <th style="width:9%" class="right">Harga satuan</th>
            <th style="width:9%" class="right">Subtotal item</th>
            <th style="width:11%" class="right">Total transaksi</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($daftar as $index => $trx): ?>
        <?php
        $detail = $trx['detail_barang'] ?? [];
        $barisDetail = !empty($detail) ? $detail : [[]];
        $nomorNota = $trx['no_nota'] ?? $trx['nomor_penjualan'] ?? 'Tanpa nomor nota';
        foreach ($barisDetail as $itemIndex => $item):
            $jumlahBaris++;
            $jumlah = (float) ($item['jumlah'] ?? 0);
            $harga = (float) ($item['harga_satuan'] ?? 0);
            $subtotalItem = (float) ($item['subtotal'] ?? ($jumlah * $harga));
        ?>
        <tr>
            <td class="center"><?= $jumlahBaris ?></td>
            <td><?= esc($tanggal($trx['tanggal_penjualan'] ?? null)) ?></td>
            <td><?= esc($nomorNota) ?></td>
            <td><?= esc($trx['nama_pelanggan'] ?? 'Pelanggan Umum') ?></td>
            <td><?= esc($trx['metode_pembayaran'] ?? '-') ?></td>
            <td><?= esc($trx['status_penjualan'] ?? '-') ?></td>
            <td><?= esc($item['kode_barang'] ?? '-') ?></td>
            <td><?= esc($item['nama_barang'] ?? ($detail ? '-' : 'Detail barang tidak tersedia')) ?></td>
            <td class="center"><?= $detail ? esc(number_format($jumlah, 2, ',', '.')) : '-' ?></td>
            <td><?= esc($item['singkatan'] ?? $item['nama_satuan'] ?? '-') ?></td>
            <td class="right"><?= $detail ? esc($rupiah($harga)) : '-' ?></td>
            <td class="right"><?= $detail ? esc($rupiah($subtotalItem)) : '-' ?></td>
            <td class="right"><?= $itemIndex === 0 ? esc($rupiah($trx['total_belanja'] ?? $trx['subtotal'] ?? 0)) : '' ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="8">TOTAL KESELURUHAN</td>
            <td class="center"><?= number_format($totalItem, 0, ',', '.') ?></td>
            <td></td>
            <td></td>
            <td class="right"><?= esc($rupiah($totalPendapatan)) ?></td>
            <td class="right"><?= esc($rupiah($totalPendapatan)) ?></td>
        </tr>
    </tfoot>
</table>
<?php endif; ?>

<div class="footer">Grosir Bu Dewi | Laporan penjualan periode <?= esc($awal) ?> sampai <?= esc($akhir) ?></div>
</body>
</html>
