<?php
$formatRupiah = static fn($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');
$isAktif = static fn($nilai) => in_array($nilai, [true, 1, '1', 't', 'true', 'yes'], true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Supplier Grosir Bu Dewi</title>
    <style>
        @page { size: A4 landscape; margin: 15px 20px 14px 20px; }
        body { font-family: DejaVu Sans, sans-serif; color: #30284b; font-size: 7px; margin: 0; }
        .header { border-bottom: 2px solid #30216f; padding-bottom: 5px; margin-bottom: 6px; }
        .brand { font-size: 13px; font-weight: bold; color: #30216f; }
        .subtitle { color: #756d7c; font-size: 7px; margin-top: 2px; }
        .report-title { text-align: center; margin: 5px 0 7px; }
        .report-title h1 { font-size: 12px; margin: 0 0 3px; color: #30216f; }
        .report-title p { margin: 1px 0; color: #756d7c; font-size: 7px; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin: 0 0 7px; }
        .summary td { width: 25%; padding: 5px 7px; background: #f5f2fa; border: 1px solid #e6e0ef; }
        .summary .label { color: #766c83; font-size: 6px; }
        .summary .value { color: #30216f; font-size: 10px; font-weight: bold; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data th { background: #30216f; color: #fff; padding: 5px 4px; font-size: 6.5px; text-align: left; }
        table.data td { border: 1px solid #e7e1da; padding: 4px 4px; vertical-align: middle; font-size: 6.5px; line-height: 1.25; overflow-wrap: break-word; }
        table.data tr:nth-child(even) td { background: #faf8f5; }
        .center { text-align: center; }
        .right { text-align: right; }
        .status-aktif { color: #12805c; font-weight: bold; }
        .status-nonaktif { color: #9a6b28; font-weight: bold; }
        .muted { color: #817887; font-size: 5.8px; line-height: 1.2; }
        .footer-row { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
        .footer-row td { width: 50%; vertical-align: bottom; font-size: 6px; color: #817887; }
        .signature { text-align: center; color: #30284b; font-size: 7px; line-height: 1.25; }
        .signature .name { margin-top: 16px; font-weight: bold; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">GROSIR BU DEWI</div>
        <div class="subtitle">Sembako dan Kebutuhan Pokok | Laporan Mitra Supplier</div>
    </div>

    <div class="report-title">
        <h1>LAPORAN DATA SUPPLIER</h1>
        <p>Daftar mitra pemasok yang terdaftar pada sistem Grosir Bu Dewi</p>
        <p>Tanggal cetak: <?= esc($tanggalCetak) ?></p>
    </div>

    <table class="summary">
        <tr>
            <td><div class="label">TOTAL SUPPLIER</div><div class="value"><?= number_format((int) $totalSupplier, 0, ',', '.') ?></div></td>
            <td><div class="label">SUPPLIER AKTIF</div><div class="value"><?= number_format((int) $supplierAktif, 0, ',', '.') ?></div></td>
            <td><div class="label">SUPPLIER NONAKTIF</div><div class="value"><?= number_format((int) $supplierNonaktif, 0, ',', '.') ?></div></td>
            <td><div class="label">TOTAL NILAI PEMBELIAN</div><div class="value"><?= esc($formatRupiah($totalPembelian)) ?></div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:3%">No</th>
                <th style="width:7%">Kode</th>
                <th style="width:18%">Nama Supplier dan Catatan</th>
                <th style="width:11%">Kontak / PIC</th>
                <th style="width:11%">Telepon</th>
                <th style="width:25%">Alamat</th>
                <th class="center" style="width:6%">Faktur</th>
                <th class="right" style="width:11%">Total Pembelian</th>
                <th class="center" style="width:8%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($supplier)): ?>
                <tr><td colspan="9" class="center">Belum ada data supplier.</td></tr>
            <?php else: ?>
                <?php foreach ($supplier as $i => $s): ?>
                    <?php $aktif = $isAktif($s['status_aktif'] ?? null); ?>
                    <tr>
                        <td class="center"><?= $i + 1 ?></td>
                        <td>SUP-<?= str_pad((string) ($s['id_supplier'] ?? ''), 3, '0', STR_PAD_LEFT) ?></td>
                        <td>
                            <strong><?= esc($s['nama_supplier'] ?? '-') ?></strong>
                            <?php if (!empty($s['catatan'])): ?>
                                <br><span class="muted"><?= esc(mb_strimwidth(trim(strip_tags((string) $s['catatan'])), 0, 115, '…')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($s['nama_kontak'] ?? '-') ?></td>
                        <td><?= esc($s['no_telepon'] ?? '-') ?></td>
                        <td><?= esc($s['alamat'] ?? '-') ?></td>
                        <td class="center"><?= number_format((int) ($s['jumlah_faktur'] ?? 0), 0, ',', '.') ?></td>
                        <td class="right"><?= esc($formatRupiah($s['total_pembelian'] ?? 0)) ?></td>
                        <td class="center"><span class="<?= $aktif ? 'status-aktif' : 'status-nonaktif' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="footer-row">
        <tr>
            <td>Dokumen ini dibuat otomatis oleh sistem Grosir Bu Dewi. Data bersumber dari database aplikasi.</td>
            <td class="signature">
                Medan, <?= esc(date('d F Y')) ?><br>
                Pemilik Grosir Bu Dewi
                <div class="name">( Bu Dewi )</div>
            </td>
        </tr>
    </table>
</body>
</html>
