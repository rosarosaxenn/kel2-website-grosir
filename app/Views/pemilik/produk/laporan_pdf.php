<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Data Produk Grosir Bu Dewi</title>
<style>
    @page { margin: 22px 25px; }
    body { font-family: DejaVu Sans, sans-serif; color: #29243b; font-size: 9px; }
    .header { text-align: center; border-bottom: 2px solid #30216f; padding-bottom: 10px; margin-bottom: 14px; }
    .header h1 { color: #30216f; font-size: 18px; margin: 0 0 5px; }
    .header p { margin: 2px 0; color: #625b70; }
    .meta { width: 100%; margin-bottom: 12px; }
    .meta td { padding: 3px 0; }
    table.data { width: 100%; border-collapse: collapse; }
    .data th { background: #30216f; color: #fff; padding: 7px 5px; font-size: 8px; text-align: center; }
    .data td { border: 1px solid #ded9e5; padding: 6px 5px; vertical-align: middle; }
    .data tbody tr:nth-child(even) { background: #f7f5fa; }
    .center { text-align: center; }
    .right { text-align: right; }
    .aktif { color: #087b50; font-weight: bold; }
    .nonaktif { color: #bd342d; font-weight: bold; }
    .footer { margin-top: 12px; font-size: 8px; color: #716b7d; text-align: right; }
</style>
</head>
<body>
    <div class="header">
        <h1>GROSIR BU DEWI</h1>
        <p>LAPORAN DATA PRODUK</p>
        <p>Daftar produk, kategori, harga, persediaan, dan status produk</p>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Tanggal Cetak:</strong> <?= esc($tanggalCetak) ?></td>
            <td class="right"><strong>Total Produk:</strong> <?= number_format((int) $total, 0, ',', '.') ?></td>
        </tr>
        <?php if (!empty($filter['q']) || !empty($filter['kategori']) || !empty($filter['status']) || !empty($filter['kondisi'])): ?>
        <tr>
            <td colspan="2"><strong>Filter:</strong>
                <?= !empty($filter['q']) ? 'Pencarian: ' . esc($filter['q']) . ' | ' : '' ?>
                <?= !empty($filter['kategori']) ? 'Kategori ID: ' . esc($filter['kategori']) . ' | ' : '' ?>
                <?= !empty($filter['status']) ? 'Status/kondisi stok: ' . esc($filter['status']) . ' | ' : '' ?>
                <?= !empty($filter['kondisi']) ? 'Kedaluwarsa: ' . esc($filter['kondisi']) : '' ?>
            </td>
        </tr>
        <?php endif; ?>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:3%">No</th>
                <th style="width:10%">Kode</th>
                <th style="width:19%">Nama Produk</th>
                <th style="width:12%">Kategori</th>
                <th style="width:7%">Satuan</th>
                <th style="width:10%">Harga Beli</th>
                <th style="width:10%">Harga Jual</th>
                <th style="width:7%">Stok Toko</th>
                <th style="width:7%">Stok Gudang</th>
                <th style="width:8%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($produk)): ?>
                <?php foreach ($produk as $i => $p): ?>
                    <?php
                    $aktif = filter_var($p['status_aktif'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $status = $aktif ? 'Aktif' : 'Tidak Aktif';
                    ?>
                    <tr>
                        <td class="center"><?= $i + 1 ?></td>
                        <td><?= esc($p['kode_barang'] ?? '-') ?></td>
                        <td><?= esc($p['nama_barang'] ?? '-') ?></td>
                        <td><?= esc($p['nama_kategori'] ?? '-') ?></td>
                        <td class="center"><?= esc($p['singkatan'] ?? ($p['nama_satuan'] ?? '-')) ?></td>
                        <td class="right">Rp <?= number_format((float) ($p['harga_beli'] ?? 0), 0, ',', '.') ?></td>
                        <td class="right">Rp <?= number_format((float) ($p['harga_jual'] ?? 0), 0, ',', '.') ?></td>
                        <td class="center"><?= number_format((float) ($p['stok_toko'] ?? 0), 0, ',', '.') ?></td>
                        <td class="center"><?= number_format((float) ($p['stok_gudang'] ?? 0), 0, ',', '.') ?></td>
                        <td class="center <?= $aktif ? 'aktif' : 'nonaktif' ?>"><?= $status ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="10" class="center">Tidak ada data produk.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">Dokumen dibuat otomatis oleh Sistem Grosir Bu Dewi</div>
</body>
</html>
