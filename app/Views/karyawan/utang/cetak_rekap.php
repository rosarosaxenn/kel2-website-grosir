
<?php
$rp = static fn($nilai) => 'Rp ' . number_format((float) ($nilai ?? 0), 0, ',', '.');
$tanggal = static fn($nilai) => !empty($nilai) ? date('d/m/Y', strtotime((string) $nilai)) : '-';
$waktu = static fn($nilai) => !empty($nilai) ? date('d/m/Y H:i', strtotime((string) $nilai)) : '-';

$toko = $toko ?? [];
$ringkasan = $ringkasan ?? [];
$pelanggan = $pelanggan ?? [];
$nota = $nota ?? [];
$pembayaran = $pembayaran ?? [];
$namaPetugas = $namaPetugas ?? 'Karyawan';
$tanggalCetak = $tanggalCetak ?? date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Utang Pelanggan</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #202033;
            margin: 24px;
            font-size: 12px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #30216f;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .header h1 {
            font-size: 21px;
            margin: 0 0 4px;
            color: #30216f;
        }

        .header h2 {
            font-size: 15px;
            margin: 7px 0 4px;
        }

        .muted {
            color: #666;
        }

        .meta {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 7px 0 10px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 6px;
            margin-bottom: 10px;
        }

        .card {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 6px;
            min-width: 0;
        }

        .card small {
            display: block;
            color: #666;
            margin-bottom: 3px;
            text-transform: uppercase;
            font-size: 8px;
        }

        .card strong {
            font-size: 12px;
            color: #30216f;
            overflow-wrap: anywhere;
        }

        h3 {
            font-size: 12px;
            color: #30216f;
            margin: 11px 0 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        th, td {
            border: 1px solid #d7d7df;
            padding: 4px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f0eef8;
            color: #30216f;
            font-size: 9px;
        }

        td {
            font-size: 9px;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .center {
            text-align: center;
        }

        .note {
            font-size: 8px;
            color: #666;
            margin: 3px 0 6px;
        }

        .sign {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin: 12px 20px 0;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .sign div {
            min-height: 35px;
            font-size: 10px;
        }

        .sign b {
            display: block;
            margin-top: 22px;
            border-top: 1px solid #555;
            padding-top: 4px;
            font-weight: 600;
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 14px;
        }

        button {
            border: 0;
            background: #30216f;
            color: white;
            padding: 9px 15px;
            border-radius: 5px;
            cursor: pointer;
        }

        @media print {
            @page {
                size: A4 landscape;
                margin: 6mm;
            }

            html, body {
                margin: 0 !important;
                padding: 0 !important;
            }

            body {
                font-size: 8px;
            }

            .actions {
                display: none !important;
            }

            .card, h3, table, .sign {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            h3 {
                break-after: avoid;
                page-break-after: avoid;
            }

            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            th {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <div class="actions">
        <button type="button" onclick="window.print()">
            Cetak Laporan
        </button>

        <button type="button" onclick="window.close()">
            Tutup
        </button>
    </div>

    <header class="header">
        <h1>
            <?= esc(strtoupper((string) ($toko['nama_toko'] ?? 'GROSIR BU DEWI'))) ?>
        </h1>

        <div>
            <?= esc((string) ($toko['alamat'] ?? '')) ?>
        </div>

        <h2>LAPORAN REKAPITULASI UTANG PELANGGAN</h2>

        <div class="muted">
            Seluruh catatan utang dan pembayaran pada toko
        </div>
    </header>

    <div class="meta">
        <div>
            <b>Dicetak oleh:</b>
            <?= esc((string) $namaPetugas) ?>
        </div>

        <div>
            <b>Waktu cetak:</b>
            <?= esc((string) $tanggalCetak) ?>
        </div>
    </div>

    <h3>1. Ringkasan Utang Pelanggan</h3>

    <section class="cards">

        <div class="card">
            <small>Pelanggan masih berutang</small>
            <strong>
                <?= (int) ($ringkasan['pelanggan_berutang'] ?? 0) ?>
                pelanggan
            </strong>
        </div>

        <div class="card">
            <small>Total utang awal</small>
            <strong><?= $rp($ringkasan['total_utang_awal'] ?? 0) ?></strong>
        </div>

        <div class="card">
            <small>Total pembayaran diterima</small>
            <strong><?= $rp($ringkasan['total_dibayar'] ?? 0) ?></strong>
        </div>

        <div class="card">
            <small>Total sisa utang</small>
            <strong><?= $rp($ringkasan['total_sisa'] ?? 0) ?></strong>
        </div>

        <div class="card">
            <small>Jumlah nota</small>
            <strong><?= (int) ($ringkasan['jumlah_nota'] ?? 0) ?></strong>
        </div>

        <div class="card">
            <small>Nota belum lunas</small>
            <strong><?= (int) ($ringkasan['nota_belum_lunas'] ?? 0) ?></strong>
        </div>

        <div class="card">
            <small>Nota lunas</small>
            <strong><?= (int) ($ringkasan['nota_lunas'] ?? 0) ?></strong>
        </div>

        <div class="card">
            <small>Nota lewat tempo</small>
            <strong><?= (int) ($ringkasan['nota_lewat_tempo'] ?? 0) ?></strong>
        </div>

    </section>

    <h3>2. Rekap Saldo Utang per Pelanggan</h3>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode pelanggan</th>
                <th>Nama pelanggan</th>
                <th>Usaha</th>
                <th>Kontak</th>
                <th class="num">Jumlah nota</th>
                <th class="num">Utang awal</th>
                <th class="num">Pembayaran</th>
                <th class="num">Sisa utang</th>
                <th class="num">Plafon</th>
                <th>Jatuh tempo terdekat</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($pelanggan)): ?>

                <tr>
                    <td colspan="11" class="center">
                        Belum ada catatan utang.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($pelanggan as $i => $p): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td>
                            <?= esc((string) ($p['kode_pelanggan'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($p['nama_pelanggan'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($p['nama_toko'] ?? 'Pembeli individu')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($p['no_hp'] ?? '-')) ?>
                        </td>

                        <td class="num">
                            <?= (int) ($p['jumlah_nota'] ?? 0) ?>
                        </td>

                        <td class="num">
                            <?= $rp($p['total_utang_awal'] ?? 0) ?>
                        </td>

                        <td class="num">
                            <?= $rp($p['total_dibayar'] ?? 0) ?>
                        </td>

                        <td class="num">
                            <b><?= $rp($p['sisa_utang'] ?? 0) ?></b>
                        </td>

                        <td class="num">
                            <?= $rp($p['batas_utang'] ?? 0) ?>
                        </td>

                        <td>
                            <?= $tanggal($p['jatuh_tempo_terdekat'] ?? null) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>
    </table>

    <h3>3. Rincian Seluruh Nota Utang</h3>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No. nota penjualan</th>
                <th>Kode pelanggan</th>
                <th>Nama pelanggan</th>
                <th>Tanggal utang</th>
                <th>Jatuh tempo</th>
                <th>Kasir</th>
                <th class="num">Nilai utang</th>
                <th class="num">Terbayar</th>
                <th class="num">Sisa</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($nota)): ?>

                <tr>
                    <td colspan="11" class="center">
                        Tidak ada nota utang.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($nota as $i => $n): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td>
                            <?= esc((string) ($n['no_nota'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($n['kode_pelanggan'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($n['nama_pelanggan'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= $waktu($n['tanggal_utang'] ?? null) ?>
                        </td>

                        <td>
                            <?= $tanggal($n['jatuh_tempo'] ?? null) ?>
                        </td>

                        <td>
                            <?= esc((string) ($n['kasir'] ?? '-')) ?>
                        </td>

                        <td class="num">
                            <?= $rp($n['total_utang'] ?? 0) ?>
                        </td>

                        <td class="num">
                            <?= $rp($n['total_dibayar'] ?? 0) ?>
                        </td>

                        <td class="num">
                            <?= $rp($n['sisa_utang'] ?? 0) ?>
                        </td>

                        <td>
                            <?= esc((string) ($n['status'] ?? '-')) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>
    </table>

    <h3>4. Riwayat Seluruh Pembayaran Utang</h3>

    <p class="note">
        Satu kode bukti dapat muncul pada beberapa baris jika pembayaran
        dialokasikan ke beberapa nota utang.
    </p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode bukti kuitansi</th>
                <th>Tanggal pembayaran</th>
                <th>Kode pelanggan</th>
                <th>Nama pelanggan</th>
                <th>No. nota</th>
                <th>Metode</th>
                <th class="num">Jumlah dibayar</th>
                <th>Kasir</th>
                <th>Catatan</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($pembayaran)): ?>

                <tr>
                    <td colspan="10" class="center">
                        Belum ada pembayaran utang.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($pembayaran as $i => $b): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td>
                            <?= esc((string) (($b['kode_bukti'] ?? '') ?: 'BYR-' . ($b['id_pembayaran'] ?? ''))) ?>
                        </td>

                        <td>
                            <?= $waktu($b['tanggal_bayar'] ?? null) ?>
                        </td>

                        <td>
                            <?= esc((string) ($b['kode_pelanggan'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($b['nama_pelanggan'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($b['no_nota'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($b['metode_bayar'] ?? '-')) ?>
                        </td>

                        <td class="num">
                            <?= $rp($b['jumlah_bayar'] ?? 0) ?>
                        </td>

                        <td>
                            <?= esc((string) ($b['kasir'] ?? '-')) ?>
                        </td>

                        <td>
                            <?= esc((string) ($b['catatan'] ?? '-')) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>
    </table>

    <p class="note">
        Pembayaran utang merupakan penerimaan pelunasan piutang
        dan tidak dihitung sebagai omzet penjualan baru.
    </p>

    <div class="sign">
        <div>
            Petugas Kasir
            <b><?= esc((string) $namaPetugas) ?></b>
        </div>

        <div>
            Owner
            <b>Dewi</b>
        </div>
    </div>

</body>
</html>
