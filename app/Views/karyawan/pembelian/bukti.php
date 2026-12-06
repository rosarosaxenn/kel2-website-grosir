<?php
$rp  = static fn($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
$qty = static fn($x) => rtrim(rtrim(number_format((float) $x, 3, ',', '.'), '0'), ',');
$tgl = static fn($s) => $s ? date('d/m/Y', strtotime($s)) : '-';
$sisa = max(0, (float) $p['total_pembelian'] - (float) $p['jumlah_dibayar']);
$namaPetugasPenerima = 'Karyawan Grosir Bu Dewi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Penerimaan <?= esc($p['kode_pembelian'] ?? '') ?></title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3eee8;
            font-family: Arial, sans-serif;
            color: #111;
            font-size: 13px;
        }

        .dok {
            width: min(1035px, calc(100% - 32px));
            min-height: 637px;
            margin: 20px auto;
            padding: 28px 38px;
            background: #fff;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .1);
        }

        h1 {
            margin: 0;
            font-size: 18px;
        }

        h2 {
            margin: 18px 0 6px;
            font-size: 14px;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 3px 0;
        }

        table {
            width: 100%;
            margin-top: 8px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 6px 8px;
            border: 1px solid #ccc;
            text-align: left;
        }

        th {
            background: #f5eee6;
            font-size: 11px;
        }

        .kanan {
            text-align: right;
        }

        .tebal {
            font-weight: 700;
        }

        .ttd {
            display: flex;
            justify-content: space-around;
            gap: 24px;
            margin-top: 42px;
            text-align: center;
        }

        .ttd div {
            width: 40%;
            min-height: 95px;
        }

        .ttd .nama {
            display: block;
            margin-top: 6px;
            font-weight: 700;
        }

        .ttd hr {
            margin-top: 48px;
            border: 0;
            border-top: 1px solid #333;
        }

        .aksi {
            display: flex;
            width: min(1035px, calc(100% - 32px));
            gap: 8px;
            margin: 0 auto 20px;
        }

        .aksi a,
        .aksi button {
            flex: 1;
            padding: 10px;
            border: 1px solid #2F2270;
            border-radius: 8px;
            background: #2F2270;
            color: #fff;
            font: inherit;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }

        .aksi a {
            background: #fff;
            color: #2F2270;
        }

        @page {
            size: 260mm 160mm;
            margin: 8mm;
        }

        @media print {
            html,
            body {
                width: 100%;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .dok {
                width: 100%;
                min-height: 0;
                margin: 0;
                padding: 5mm 7mm;
                border: 0;
                box-shadow: none;
            }

            .aksi {
                display: none !important;
            }
        }

        @media screen and (max-width: 700px) {
            .dok {
                width: calc(100% - 20px);
                min-height: 0;
                padding: 20px 16px;
            }

            .aksi {
                width: calc(100% - 20px);
            }

            .ttd {
                gap: 12px;
            }
        }
    </style>
</head>
<body>
<div class="dok">
    <h1><?= esc($p['nama_toko']) ?></h1>
    <div>Bukti Penerimaan Barang (Pembelian)</div>

    <h2>No. <?= esc($p['kode_pembelian'] ?? '-') ?></h2>

    <div class="baris">
        <span>Tanggal pembelian</span>
        <b><?= $tgl($p['tanggal_pembelian']) ?></b>
    </div>

    <div class="baris">
        <span>Sumber</span>
        <b><?= esc($p['sumber_pembelian']) ?><?= ! empty($p['nama_supplier']) ? ' - ' . esc($p['nama_supplier']) : '' ?></b>
    </div>

    <div class="baris">
        <span>No. faktur / nota</span>
        <b><?= esc($p['no_faktur'] ?? '-') ?></b>
    </div>

    <div class="baris">
        <span>Dicatat oleh</span>
        <b><?= esc($p['petugas'] ?? '-') ?></b>
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th class="kanan">Jumlah</th>
                <th class="kanan">Harga Beli</th>
                <th class="kanan">Subtotal</th>
                <th>Simpan di</th>
                <th>Exp.</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($item as $i): ?>
            <tr>
                <td><?= esc($i['kode_barang']) ?></td>
                <td><?= esc($i['nama_barang']) ?></td>
                <td class="kanan"><?= $qty($i['jumlah']) . ' ' . esc($i['singkatan']) ?></td>
                <td class="kanan"><?= $rp($i['harga_beli']) ?></td>
                <td class="kanan"><?= $rp($i['subtotal']) ?></td>
                <td><?= esc($i['lokasi_simpan']) ?></td>
                <td><?= $tgl($i['tanggal_kedaluwarsa']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="baris tebal" style="margin-top:12px">
        <span>Total pembelian</span>
        <span><?= $rp($p['total_pembelian']) ?></span>
    </div>

    <div class="baris">
        <span>Metode bayar</span>
        <span><?= esc($p['metode_bayar'] ?? '-') ?></span>
    </div>

    <div class="baris">
        <span>Dibayar</span>
        <span><?= $rp($p['jumlah_dibayar']) ?></span>
    </div>

    <div class="baris">
        <span>Sisa hutang<?= $sisa > 0 && ! empty($p['jatuh_tempo']) ? ' (jatuh tempo ' . $tgl($p['jatuh_tempo']) . ')' : '' ?></span>
        <b><?= $rp($sisa) ?></b>
    </div>

    <?php if (! empty($p['catatan'])): ?>
        <div class="baris">
            <span>Catatan</span>
            <span><?= esc($p['catatan']) ?></span>
        </div>
    <?php endif; ?>

    <div class="ttd">
        <div>
            Petugas Penerima
            <hr>
            <span class="nama"><?= esc($namaPetugasPenerima) ?></span>
        </div>
        <div>
            Pengirim / Supplier
            <hr>
        </div>
    </div>
</div>

<div class="aksi">
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="<?= base_url('karyawan/pembelian') ?>">Kembali ke Pembelian</a>
</div>

<?php if ($cetak): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
<?php endif; ?>
</body>
</html>
