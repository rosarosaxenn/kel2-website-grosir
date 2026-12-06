
<?php
/**
 * HALAMAN DETAIL PRODUK GROSIR BU DEWI
 * Lokasi: app/Views/pemilik/produk/detail.php
 *
 * Foto produk:
 * 1. Mengutamakan foto hasil upload aplikasi.
 * 2. Jika tidak ditemukan, mencari foto di assets/images/produk/part 2/.
 * 3. Pencarian nama file tidak membedakan huruf besar dan kecil.
 */

// =====================================================
// 1. DATA PRODUK
// =====================================================

$namaProduk = $produk['nama_barang'] ?? '-';
$kodeProduk = $produk['kode_barang'] ?? '-';

// Mendukung kolom gambar maupun foto.
$gambar = trim((string) (
    $produk['gambar'] ??
    $produk['foto'] ??
    ''
));

$gambarUrl = '';
$gambarAda = false;

// =====================================================
// 2. PENCARIAN FOTO HASIL UPLOAD
// =====================================================

if ($gambar !== '') {

    $namaFileGambar = basename(
        str_replace('\\', '/', $gambar)
    );

    $pathUpload = FCPATH . 'uploads/produk/' . $namaFileGambar;

    if (is_file($pathUpload)) {

        $gambarUrl = base_url(
            'uploads/produk/' . rawurlencode($namaFileGambar)
        );

        $gambarAda = true;
    }
}

// =====================================================
// 3. PENCARIAN FOTO DARI FOLDER ASSETS
// =====================================================

if (!$gambarAda) {

    $folderGambar = FCPATH . 'assets/images/produk/part 2/';

    if (is_dir($folderGambar)) {

        $daftarFile = scandir($folderGambar);

        // Normalisasi nama produk.
        $normalisasiNama = static function ($nama) {

            $nama = strtoupper(trim($nama));

            return preg_replace('/[^A-Z0-9]/', '', $nama);
        };

        $namaProdukNormal = $normalisasiNama($namaProduk);

        foreach ($daftarFile as $file) {

            if ($file === '.' || $file === '..') {
                continue;
            }

            $ekstensi = strtolower(
                pathinfo($file, PATHINFO_EXTENSION)
            );

            // Format gambar yang didukung.
            if (!in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }

            $namaFileTanpaEkstensi = pathinfo(
                $file,
                PATHINFO_FILENAME
            );

            $namaFileNormal = $normalisasiNama(
                $namaFileTanpaEkstensi
            );

            // Cocokkan nama file dengan nama produk.
            if ($namaFileNormal === $namaProdukNormal) {

                $gambarUrl = base_url(
                    'assets/images/produk/part%202/' .
                    rawurlencode($file)
                );

                $gambarAda = true;

                break;
            }
        }
    }
}

// =====================================================
// 4. STATUS PRODUK
// =====================================================

$statusAktif = in_array(
    strtolower((string) ($produk['status_aktif'] ?? '')),
    ['1', 't', 'true', 'yes', 'on'],
    true
);

$tampilKatalog = in_array(
    strtolower((string) ($produk['tampil_di_katalog'] ?? '')),
    ['1', 't', 'true', 'yes', 'on'],
    true
);

$punyaKedaluwarsa = in_array(
    strtolower((string) ($produk['punya_kedaluwarsa'] ?? '')),
    ['1', 't', 'true', 'yes', 'on'],
    true
);

// =====================================================
// 5. PERHITUNGAN STOK
// =====================================================

$stokToko = (float) ($produk['stok_toko'] ?? 0);

$stokGudang = (float) ($produk['stok_gudang'] ?? 0);

$totalStok = $stokToko + $stokGudang;

// =====================================================
// 6. FORMAT RUPIAH
// =====================================================

$formatRupiah = static function ($angka) {

    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
};

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Detail Produk - Grosir Bu Dewi</title>

<style>

/* =====================================================
   1. VARIABEL WARNA
===================================================== */

:root {
    --ungu: #35236f;
    --ungu-dark: #29185d;
    --kuning: #f3d34b;
    --krem: #f8f4ee;
    --coklat: #987957;
    --garis: #eee3d9;
    --putih: #ffffff;
    --hijau: #18865f;
    --merah: #c44242;
}

/* =====================================================
   2. RESET DAN BODY
===================================================== */

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--krem);
    color: var(--ungu);
    font-family: Arial, sans-serif;
    font-size: 13px;
}

.container {
    max-width: 1050px;
    margin: 32px auto;
    padding: 0 22px 40px;
}

/* =====================================================
   3. HEADER
===================================================== */

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 24px;
}

.breadcrumb {
    color: var(--coklat);
    font-size: 11px;
    margin-bottom: 12px;
}

.breadcrumb a {
    color: inherit;
    text-decoration: none;
}

.breadcrumb strong {
    color: var(--ungu);
}

h1 {
    font-family: Georgia, serif;
    font-size: 29px;
    margin: 0 0 7px;
    color: var(--ungu-dark);
}

.subtitle {
    color: var(--coklat);
    margin: 0;
    font-size: 13px;
}

/* =====================================================
   4. BUTTON
===================================================== */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: 9px;
    padding: 12px 19px;
    text-decoration: none;
    font-weight: bold;
    font-size: 12px;
    cursor: pointer;
    transition: .2s;
}

.btn:hover {
    opacity: .86;
    transform: translateY(-1px);
}

.btn-primary {
    background: var(--ungu);
    color: white;
}

.btn-secondary {
    background: white;
    border: 1px solid var(--garis);
    color: #79552f;
}

/* =====================================================
   5. MAIN CARD
===================================================== */

.card {
    background: white;
    border: 1px solid var(--garis);
    border-radius: 16px;
    overflow: hidden;
}

.card-heading {
    padding: 22px 26px;
    border-bottom: 1px solid var(--garis);
    display: flex;
    align-items: center;
    gap: 13px;
}

.heading-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: #f5eadc;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.card-heading h2 {
    font-family: Georgia, serif;
    font-size: 19px;
    margin: 0 0 5px;
}

.card-heading p {
    margin: 0;
    color: var(--coklat);
    font-size: 11px;
}

.card-body {
    padding: 26px;
}

/* =====================================================
   6. PRODUCT HERO DAN FOTO PRODUK
===================================================== */

.product-hero {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 27px;
    align-items: center;
    padding: 22px;
    border: 1px solid var(--garis);
    border-radius: 14px;
    background: #fcf9f5;
    margin-bottom: 28px;
}

.product-image {
    width: 220px;
    height: 200px;
    object-fit: contain;
    border-radius: 12px;
    background: white;
    border: 1px solid var(--garis);
    padding: 12px;
    display: block;
}

.product-placeholder {
    width: 220px;
    height: 200px;
    border-radius: 12px;
    background: #f2ece4;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #a58e75;
    font-size: 45px;
}

.product-info h2 {
    font-family: Georgia, serif;
    font-size: 25px;
    margin: 0 0 9px;
    color: var(--ungu-dark);
}

.product-code {
    color: var(--coklat);
    font-size: 12px;
    margin-bottom: 17px;
}

/* =====================================================
   7. STATUS PRODUK
===================================================== */

.status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 13px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.status-active {
    color: var(--hijau);
    background: #e8f7ef;
}

.status-inactive {
    color: var(--merah);
    background: #fff0ee;
}

/* =====================================================
   8. HARGA PRODUK
===================================================== */

.product-price {
    margin-top: 18px;
    color: var(--coklat);
    font-size: 11px;
}

.product-price strong {
    display: block;
    color: var(--ungu);
    font-size: 22px;
    margin-top: 5px;
}

/* =====================================================
   9. RINGKASAN STOK
===================================================== */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 28px;
}

.summary-item {
    background: #fcf9f5;
    border: 1px solid var(--garis);
    border-radius: 12px;
    padding: 17px;
}

.summary-item span {
    display: block;
    color: var(--coklat);
    font-size: 11px;
    margin-bottom: 9px;
}

.summary-item strong {
    font-family: Georgia, serif;
    font-size: 22px;
    color: var(--ungu);
}

/* =====================================================
   10. SECTION
===================================================== */

.section {
    margin-bottom: 27px;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 13px;
    border-bottom: 1px solid var(--garis);
    margin-bottom: 15px;
}

.section-number {
    width: 27px;
    height: 27px;
    background: var(--ungu);
    color: white;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.section-title h3 {
    font-size: 14px;
    margin: 0;
}

/* =====================================================
   11. DETAIL TABLE
===================================================== */

.detail-table {
    width: 100%;
    border-collapse: collapse;
}

.detail-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #f0e8df;
    vertical-align: top;
    line-height: 1.6;
}

.detail-table tr:last-child td {
    border-bottom: 0;
}

.detail-table td:first-child {
    width: 34%;
    color: var(--coklat);
}

.detail-table td:last-child {
    color: var(--ungu);
    font-weight: bold;
}

/* =====================================================
   12. SETTINGS
===================================================== */

.setting-list {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.setting-item {
    background: #fcf9f5;
    border: 1px solid var(--garis);
    border-radius: 10px;
    padding: 15px;
}

.setting-item span {
    display: block;
    color: var(--coklat);
    font-size: 11px;
    margin-bottom: 9px;
}

.setting-item strong {
    font-size: 12px;
}

/* =====================================================
   13. FOOTER
===================================================== */

.footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding-top: 22px;
    border-top: 1px solid var(--garis);
}

.footer-note {
    color: var(--coklat);
    font-size: 11px;
}

.footer-actions {
    display: flex;
    gap: 10px;
}

/* =====================================================
   14. RESPONSIVE
===================================================== */

@media(max-width:650px) {

    .container {
        padding: 0 12px 25px;
    }

    .header {
        flex-direction: column;
        align-items: flex-start;
    }

    .product-hero {
        grid-template-columns: 1fr;
    }

    .product-image,
    .product-placeholder {
        width: 100%;
        height: 210px;
    }

    .summary-grid,
    .setting-list {
        grid-template-columns: 1fr;
    }

    .card-body {
        padding: 17px;
    }

    .detail-table td {
        padding: 12px 7px;
    }

    .footer {
        flex-direction: column;
        align-items: stretch;
    }

    .footer-actions .btn {
        flex: 1;
    }

}

</style>

</head>

<body>

<div class="container">

    <!-- =================================================
         HEADER
    ================================================== -->

    <div class="header">

        <div>

            <div class="breadcrumb">

                Dashboard &nbsp; › &nbsp;

                <a href="<?= site_url('pemilik/produk') ?>">
                    Data Produk
                </a>

                &nbsp; › &nbsp;

                <strong>Detail Produk</strong>

            </div>

            <h1>Detail Produk</h1>

            <p class="subtitle">
                Informasi lengkap produk Grosir Bu Dewi
            </p>

        </div>

        <a
            href="<?= site_url('pemilik/produk') ?>"
            class="btn btn-secondary"
        >
            ← Kembali
        </a>

    </div>


    <!-- =================================================
         MAIN CARD
    ================================================== -->

    <div class="card">

        <!-- CARD HEADING -->

        <div class="card-heading">

            <div class="heading-icon">
                ▤
            </div>

            <div>

                <h2>Informasi Produk</h2>

                <p>
                    Detail barang, harga, dan persediaan produk
                </p>

            </div>

        </div>


        <div class="card-body">


            <!-- =================================================
                 PRODUCT HERO
            ================================================== -->

            <div class="product-hero">

                <!-- FOTO PRODUK -->

                <div>

                    <?php if ($gambarAda): ?>

                        <img
                            src="<?= esc($gambarUrl, 'attr') ?>"
                            alt="<?= esc($namaProduk) ?>"
                            class="product-image"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                        >

                        <div
                            class="product-placeholder"
                            style="display:none"
                        >
                            ▣
                        </div>

                    <?php else: ?>

                        <div class="product-placeholder">
                            ▣
                        </div>

                    <?php endif; ?>

                </div>


                <!-- INFORMASI PRODUK -->

                <div class="product-info">

                    <h2>
                        <?= esc($namaProduk) ?>
                    </h2>

                    <div class="product-code">

                        Kode Produk:
                        <?= esc($kodeProduk) ?>

                    </div>

                    <span class="status <?= $statusAktif ? 'status-active' : 'status-inactive' ?>">

                        <?= $statusAktif
                            ? '● Produk Aktif'
                            : '● Tidak Aktif'
                        ?>

                    </span>

                    <div class="product-price">

                        Harga Jual

                        <strong>
                            <?= $formatRupiah($produk['harga_jual'] ?? 0) ?>
                        </strong>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 SUMMARY
            ================================================== -->

            <div class="summary-grid">

                <div class="summary-item">

                    <span>Stok Toko</span>

                    <strong>
                        <?= number_format($stokToko, 0, ',', '.') ?>
                    </strong>

                </div>


                <div class="summary-item">

                    <span>Stok Gudang</span>

                    <strong>
                        <?= number_format($stokGudang, 0, ',', '.') ?>
                    </strong>

                </div>


                <div class="summary-item">

                    <span>Total Persediaan</span>

                    <strong>
                        <?= number_format($totalStok, 0, ',', '.') ?>
                    </strong>

                </div>

            </div>


            <!-- =================================================
                 SECTION 1: INFORMASI DASAR
            ================================================== -->

            <div class="section">

                <div class="section-title">

                    <div class="section-number">
                        1
                    </div>

                    <h3>Informasi Dasar Produk</h3>

                </div>


                <table class="detail-table">

                    <tr>

                        <td>Nama Produk</td>

                        <td>
                            <?= esc($namaProduk) ?>
                        </td>

                    </tr>


                    <tr>

                        <td>Kode Produk</td>

                        <td>
                            <?= esc($kodeProduk) ?>
                        </td>

                    </tr>


                    <tr>

                        <td>Kategori</td>

                        <td>
                            <?= esc($produk['nama_kategori'] ?? '-') ?>
                        </td>

                    </tr>


                    <tr>

                        <td>Satuan</td>

                        <td>

                            <?= esc($produk['nama_satuan'] ?? '-') ?>

                            (<?= esc($produk['singkatan'] ?? '-') ?>)

                        </td>

                    </tr>

                </table>

            </div>


            <!-- =================================================
                 SECTION 2: INFORMASI HARGA
            ================================================== -->

            <div class="section">

                <div class="section-title">

                    <div class="section-number">
                        2
                    </div>

                    <h3>Informasi Harga Produk</h3>

                </div>


                <table class="detail-table">

                    <tr>

                        <td>Harga Beli</td>

                        <td>
                            <?= $formatRupiah($produk['harga_beli'] ?? 0) ?>
                        </td>

                    </tr>


                    <tr>

                        <td>Harga Jual</td>

                        <td>
                            <?= $formatRupiah($produk['harga_jual'] ?? 0) ?>
                        </td>

                    </tr>

                </table>

            </div>


            <!-- =================================================
                 SECTION 3: PERSEDIAAN
            ================================================== -->

            <div class="section">

                <div class="section-title">

                    <div class="section-number">
                        3
                    </div>

                    <h3>Informasi Persediaan</h3>

                </div>


                <table class="detail-table">

                    <tr>

                        <td>Stok Toko</td>

                        <td>

                            <?= number_format($stokToko, 0, ',', '.') ?>

                            <?= esc($produk['singkatan'] ?? '') ?>

                        </td>

                    </tr>


                    <tr>

                        <td>Stok Gudang</td>

                        <td>

                            <?= number_format($stokGudang, 0, ',', '.') ?>

                            <?= esc($produk['singkatan'] ?? '') ?>

                        </td>

                    </tr>


                    <tr>

                        <td>Total Stok</td>

                        <td>

                            <?= number_format($totalStok, 0, ',', '.') ?>

                            <?= esc($produk['singkatan'] ?? '') ?>

                        </td>

                    </tr>


                    <tr>

                        <td>Stok Minimum</td>

                        <td>

                            <?= number_format(
                                (float) ($produk['stok_minimum'] ?? 0),
                                0,
                                ',',
                                '.'
                            ) ?>

                            <?= esc($produk['singkatan'] ?? '') ?>

                        </td>

                    </tr>

                </table>

            </div>


            <!-- =================================================
                 SECTION 4: DESKRIPSI
            ================================================== -->

            <div class="section">

                <div class="section-title">

                    <div class="section-number">
                        4
                    </div>

                    <h3>Deskripsi Produk</h3>

                </div>


                <table class="detail-table">

                    <tr>

                        <td>Deskripsi</td>

                        <td>

                            <?= !empty($produk['deskripsi'])
                                ? nl2br(esc($produk['deskripsi']))
                                : 'Belum ada deskripsi produk.'
                            ?>

                        </td>

                    </tr>

                </table>

            </div>


            <!-- =================================================
                 SECTION 5: STATUS DAN PENGATURAN
            ================================================== -->

            <div class="section">

                <div class="section-title">

                    <div class="section-number">
                        5
                    </div>

                    <h3>Status dan Pengaturan Produk</h3>

                </div>


                <div class="setting-list">

                    <div class="setting-item">

                        <span>Status Produk</span>

                        <strong>
                            <?= $statusAktif ? 'Aktif' : 'Tidak Aktif' ?>
                        </strong>

                    </div>


                    <div class="setting-item">

                        <span>Tampil di Katalog</span>

                        <strong>
                            <?= $tampilKatalog ? 'Ya' : 'Tidak' ?>
                        </strong>

                    </div>


                    <div class="setting-item">

                        <span>Kedaluwarsa</span>

                        <strong>
                            <?= $punyaKedaluwarsa ? 'Ya' : 'Tidak' ?>
                        </strong>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 FOOTER
            ================================================== -->

            <div class="footer">

                <div class="footer-note">

                    Informasi produk Grosir Bu Dewi

                </div>


                <div class="footer-actions">

                    <a
                        href="<?= site_url('pemilik/produk') ?>"
                        class="btn btn-secondary"
                    >
                        Kembali
                    </a>


                    <a
                        href="<?= site_url('pemilik/produk/edit/' . ($produk['id_barang'] ?? 0)) ?>"
                        class="btn btn-primary"
                    >
                        ✎ Edit Produk
                    </a>

                </div>

            </div>

        </div>

    </div>

</div>

</body>

</html>
