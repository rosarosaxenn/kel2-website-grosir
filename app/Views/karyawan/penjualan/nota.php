<?php
$rp  = static fn($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
$qty = static fn($x) => rtrim(rtrim(number_format((float) $x, 3, ',', '.'), '0'), ',');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk <?= esc($p['no_nota']) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #f3eee8;
            color: #111;
            font-family: "Courier New", monospace;
        }

        body {
            padding: 16px 0;
            font-size: 11px;
        }

        .struk {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 3mm;
            background: #fff;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .1);
            overflow-wrap: anywhere;
        }

        h1 {
            margin: 0 0 3px;
            text-align: center;
            font-size: 14px;
            line-height: 1.2;
        }

        .tengah {
            text-align: center;
        }

        .kecil {
            color: #444;
            font-size: 9px;
            line-height: 1.3;
        }

        hr {
            margin: 6px 0;
            border: 0;
            border-top: 1px dashed #444;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 5px;
            line-height: 1.25;
            margin: 1px 0;
        }

        .baris > span:first-child {
            min-width: 0;
        }

        .baris > span:last-child,
        .baris > b:last-child {
            flex-shrink: 0;
            text-align: right;
        }

        .item {
            margin: 0 0 5px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .item .nama {
            margin-bottom: 1px;
            font-weight: 700;
            line-height: 1.2;
        }

        .total {
            margin: 3px 0;
            font-size: 13px;
            font-weight: 700;
        }

        .aksi {
            display: flex;
            gap: 8px;
            width: 80mm;
            max-width: 100%;
            margin: 12px auto;
        }

        .aksi a,
        .aksi button {
            flex: 1;
            padding: 9px 5px;
            border: 1px solid #2F2270;
            border-radius: 7px;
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
            size: 80mm 150mm;
            margin: 0;
        }

        @media print {
            html,
            body {
                width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            body {
                font-size: 10px;
            }

            .struk {
                width: 80mm !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 3mm !important;
                box-shadow: none !important;
                border: 0 !important;
            }

            .aksi {
                display: none !important;
            }

            .item,
            .baris {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            * {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

<div class="struk" id="struk">

    <h1><?= esc($p['nama_toko']) ?></h1>

    <div class="tengah kecil">
        <?= esc($p['alamat'] ?? '') ?>
        <?= !empty($p['no_telepon']) ? '<br>Telp ' . esc($p['no_telepon']) : '' ?>
    </div>

    <hr>

    <div class="baris">
        <span>No. Nota</span>
        <b><?= esc($p['no_nota']) ?></b>
    </div>

    <div class="baris">
        <span>Tanggal</span>
        <span><?= date('d/m/Y H:i', strtotime($p['tanggal_penjualan'])) ?></span>
    </div>

    <div class="baris">
        <span>Kasir</span>
        <span><?= esc($p['kasir'] ?? '-') ?></span>
    </div>

    <div class="baris">
        <span>Pelanggan</span>
        <span><?= esc($p['nama_pelanggan'] ?? 'Umum') ?></span>
    </div>

    <hr>

    <?php foreach ($item as $i): ?>
        <div class="item">
            <div class="nama"><?= esc($i['nama_barang']) ?></div>
            <div class="baris">
                <span>
                    <?= $qty($i['jumlah']) . ' ' . esc($i['singkatan']) ?>
                    × <?= $rp($i['harga_satuan']) ?>
                </span>
                <span><?= $rp($i['subtotal']) ?></span>
            </div>
        </div>
    <?php endforeach; ?>

    <hr>

    <div class="baris">
        <span>Subtotal</span>
        <span><?= $rp($p['subtotal']) ?></span>
    </div>

    <?php if ((float) $p['pembulatan'] != 0): ?>
        <div class="baris">
            <span>Pembulatan</span>
            <span><?= $rp($p['pembulatan']) ?></span>
        </div>
    <?php endif; ?>

    <div class="baris total">
        <span>TOTAL</span>
        <span><?= $rp($p['total_belanja']) ?></span>
    </div>

    <div class="baris">
        <span>Metode</span>
        <span><?= esc($p['metode_pembayaran']) ?></span>
    </div>

    <?php if ($p['metode_pembayaran'] === 'Tunai'): ?>
        <div class="baris">
            <span>Bayar</span>
            <span><?= $rp($p['jumlah_bayar']) ?></span>
        </div>

        <div class="baris">
            <span>Kembali</span>
            <span><?= $rp($p['kembalian']) ?></span>
        </div>

    <?php elseif ($utang): ?>
        <div class="baris">
            <span>Status</span>
            <b>UTANG</b>
        </div>

        <div class="baris">
            <span>Jatuh tempo</span>
            <span><?= date('d/m/Y', strtotime($utang['jatuh_tempo'])) ?></span>
        </div>
    <?php endif; ?>

    <hr>

    <div class="tengah kecil">
        Terima kasih sudah berbelanja.
    </div>

</div>

<div class="aksi">
    <button type="button" onclick="cetakStruk()">
        Cetak / Simpan PDF
    </button>

    <a href="<?= base_url('karyawan/penjualan') ?>">
        Kembali ke Kasir
    </a>
</div>

<script>
function aturUkuranHalaman() {
    const struk = document.getElementById('struk');

    if (!struk) {
        return;
    }

    /*
     * Ukur tinggi struk sebenarnya, lalu buat tinggi kertas PDF
     * mengikuti isi struk agar seluruh transaksi berada di satu halaman.
     */
    const tinggiPx = struk.scrollHeight;
    const tinggiMm = Math.ceil((tinggiPx * 25.4 / 96) + 6);

    let aturan = document.getElementById('ukuranHalamanStruk');

    if (!aturan) {
        aturan = document.createElement('style');
        aturan.id = 'ukuranHalamanStruk';
        document.head.appendChild(aturan);
    }

    aturan.textContent = '@page { size: 80mm ' + tinggiMm + 'mm; margin: 0; }';
}

function cetakStruk() {
    aturUkuranHalaman();
    window.print();
}

window.addEventListener('beforeprint', aturUkuranHalaman);

<?php if ($cetak): ?>
window.addEventListener('load', function () {
    aturUkuranHalaman();
    window.print();
});
<?php endif; ?>
</script>

</body>
</html>
