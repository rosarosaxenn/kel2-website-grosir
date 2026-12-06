<?php
$qty = static fn($x) => rtrim(
    rtrim(number_format((float) $x, 3, ',', '.'), '0'),
    ','
);

$ya = static fn($v) => in_array(
    $v,
    [true, 't', '1', 1, 'true'],
    true
);

$url = static function (array $ubah) use ($q, $kat, $status) {
    $param = array_merge([
        'q' => $q,
        'kategori' => $kat ?: null,
        'status' => $status !== 'aktif' ? $status : null
    ], $ubah);

    return base_url('karyawan/barang?' . http_build_query(
        array_filter(
            $param,
            static fn($v) => $v !== null && $v !== ''
        )
    ));
};

/*
|--------------------------------------------------------------------------
| PEMETAAN GAMBAR PRODUK
|--------------------------------------------------------------------------
| Prioritas:
| 1. Gunakan nilai kolom gambar dari database.
| 2. Jika kosong, cari file berdasarkan nama barang.
| 3. Jika tidak ditemukan, tampilkan inisial barang.
*/

$folderProduk = FCPATH . 'assets/images/produk/';
$daftarGambar = [];

$normalisasiGambar = static function ($teks) {
    return preg_replace(
        '/[^a-z0-9]/',
        '',
        strtolower(pathinfo((string) $teks, PATHINFO_FILENAME))
    );
};

if (is_dir($folderProduk)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $folderProduk,
            FilesystemIterator::SKIP_DOTS
        )
    );

    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }

        $ext = strtolower($file->getExtension());

        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            continue;
        }

        $relatif = str_replace(
            '\\',
            '/',
            substr($file->getPathname(), strlen($folderProduk))
        );

        $kunci = $normalisasiGambar($file->getFilename());

        $daftarGambar[$kunci] = $relatif;
    }
}

$cariGambar = static function ($gambar, $namaBarang) use (
    $folderProduk,
    $daftarGambar,
    $normalisasiGambar
) {
    $gambar = trim((string) ($gambar ?? ''));

    // Jika gambar berupa URL eksternal.
    if (
        $gambar !== '' &&
        preg_match('/^https?:\/\//i', $gambar)
    ) {
        return $gambar;
    }

    // Periksa alamat gambar yang tersimpan di database.
    if ($gambar !== '') {
        $gambar = str_replace('\\', '/', $gambar);

        $penanda = 'assets/images/produk/';
        $posisi = stripos($gambar, $penanda);

        if ($posisi !== false) {
            $gambar = substr(
                $gambar,
                $posisi + strlen($penanda)
            );
        }

        $gambar = ltrim($gambar, '/');

        if (str_starts_with(strtolower($gambar), 'public/')) {
            $gambar = substr($gambar, 7);
        }

        if (str_starts_with(strtolower($gambar), 'produk/')) {
            $gambar = substr($gambar, 7);
        }

        $pathFile = $folderProduk . $gambar;

        if (is_file($pathFile)) {
            $bagian = explode('/', $gambar);

            return base_url(
                'assets/images/produk/' .
                    implode('/', array_map('rawurlencode', $bagian))
            );
        }

        // Jika database hanya menyimpan nama file.
        $namaFile = basename($gambar);
        $kunci = $normalisasiGambar($namaFile);

        if (isset($daftarGambar[$kunci])) {
            $gambar = $daftarGambar[$kunci];
            $bagian = explode('/', $gambar);

            return base_url(
                'assets/images/produk/' .
                    implode('/', array_map('rawurlencode', $bagian))
            );
        }
    }

    // Jika kolom gambar kosong, cocokkan nama barang.
    $kunciNama = $normalisasiGambar($namaBarang);

    if (isset($daftarGambar[$kunciNama])) {
        $gambar = $daftarGambar[$kunciNama];
        $bagian = explode('/', $gambar);

        return base_url(
            'assets/images/produk/' .
                implode('/', array_map('rawurlencode', $bagian))
        );
    }

    return '';
};

?>

<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/barang.css?v=1') ?>">

<div class="barang-wrap">


    <!-- HEADER DATA BARANG -->
    <section class="db-header">
        <div>
            <h1>Data Barang</h1>
            <p>
                Kelola dan pantau informasi barang yang tersedia
                di Grosir Bu Dewi melalui satu halaman terintegrasi.
            </p>
        </div>

        <div class="db-header-actions"
            style="display:flex; flex-direction:column; align-items:flex-end; justify-content:center; gap:8px; flex-shrink:0;">

            <a class="db-btn db-btn-export"
                href="<?= base_url('karyawan/barang/ekspor-pdf') ?>"
                style="display:inline-flex; align-items:center; justify-content:center; white-space:nowrap;">
                <span class="material-symbols-outlined">download</span>
                Ekspor PDF
                <small>PDF</small>
            </a>

            <?php if ($bolehKelola): ?>

                <a class="db-btn db-btn-primary"
                    href="<?= base_url('karyawan/barang/tambah') ?>"
                    style="display:inline-flex; align-items:center; justify-content:center; white-space:nowrap;">
                    <span class="material-symbols-outlined">add</span>
                    Tambah Barang
                    <small>Owner</small>
                </a>

            <?php else: ?>

                <button type="button"
                    class="db-btn db-btn-locked"
                    onclick="bukaModalAksesBarang()"
                    style="display:inline-flex; align-items:center; justify-content:center; white-space:nowrap;">
                    <span class="material-symbols-outlined">lock</span>
                    Tambah Barang
                    <small>Khusus Owner</small>
                </button>

            <?php endif; ?>

        </div>
    </section>


    <!-- STATISTIK -->
    <section class="db-stat-grid">

        <article class="db-stat">
            <div class="db-stat-top">
                <small>Total Barang Aktif</small>
                <span class="db-stat-icon kuning">
                    <span class="material-symbols-outlined">inventory_2</span>
                </span>
            </div>

            <strong><?= number_format((int) $jumlahAktif, 0, ',', '.') ?></strong>
            <p>Barang aktif dalam database</p>
        </article>

        <article class="db-stat db-stat-purple">
            <div class="db-stat-top">
                <small>Barang Tersedia</small>
                <span class="db-stat-icon kuning">
                    <span class="material-symbols-outlined">check_circle</span>
                </span>
            </div>

            <strong>
                <?= number_format(
                    max(0, (int) $jumlahAktif - (int) ($hitung['menipis'] ?? 0)),
                    0,
                    ',',
                    '.'
                ) ?>
            </strong>

            <p>Barang aktif selain stok menipis</p>
        </article>

        <article class="db-stat">
            <div class="db-stat-top">
                <small>Stok Menipis</small>
                <span class="db-stat-icon kuning-muda">
                    <span class="material-symbols-outlined">warning</span>
                </span>
            </div>

            <strong class="db-number-orange">
                <?= number_format((int) ($hitung['menipis'] ?? 0), 0, ',', '.') ?>
            </strong>

            <p>Di bawah batas minimum rak</p>
        </article>

        <article class="db-stat">
            <div class="db-stat-top">
                <small>Barang Nonaktif</small>
                <span class="db-stat-icon merah-muda">
                    <span class="material-symbols-outlined">remove_shopping_cart</span>
                </span>
            </div>

            <strong class="db-number-red">
                <?= number_format((int) $jumlahNonaktif, 0, ',', '.') ?>
            </strong>

            <p>Tidak tampil di kasir</p>
        </article>

    </section>

    <!-- PANDUAN -->
    <section class="db-guide">

        <div class="db-guide-heading">
            <span class="material-symbols-outlined">inventory</span>

            <div>
                <h3>Panduan Pengelolaan Data Barang</h3>
                <p>
                    Standar operasional pengelolaan barang Grosir Bu Dewi
                </p>
            </div>
        </div>

        <div class="db-guide-grid">

            <article>
                <span>1</span>
                <div>
                    <b>Validasi Transaksi</b>
                    <p>
                        Pastikan informasi barang dan ketersediaan stok
                        sesuai sebelum memproses penjualan.
                    </p>
                </div>
            </article>

            <article>
                <span>2</span>
                <div>
                    <b>Akurasi Satuan</b>
                    <p>
                        Periksa satuan barang seperti Kg, Sak, Liter,
                        Dus, dan Pcs.
                    </p>
                </div>
            </article>

            <article>
                <span>3</span>
                <div>
                    <b>Pengawasan Harga</b>
                    <p>
                        Perhatikan harga modal dan harga jual
                        agar pencatatan tetap akurat.
                    </p>
                </div>
            </article>

            <article>
                <span>4</span>
                <div>
                    <b>Pantau Stok Kritis</b>
                    <p>
                        Segera periksa barang yang stoknya menipis
                        atau sudah habis.
                    </p>
                </div>
            </article>

        </div>

    </section>

    <!-- FILTER STATUS -->
    <div class="db-tabs">

        <a class="<?= $status === 'aktif' ? 'active' : '' ?>"
            href="<?= $url(['status' => 'aktif', 'hal' => 1]) ?>">
            Semua Barang Aktif
            <b><?= number_format((int) $jumlahAktif, 0, ',', '.') ?></b>
        </a>

        <a class="<?= $status === 'nonaktif' ? 'active' : '' ?>"
            href="<?= $url(['status' => 'nonaktif', 'hal' => 1]) ?>">
            Barang Nonaktif
            <b><?= number_format((int) $jumlahNonaktif, 0, ',', '.') ?></b>
        </a>

        <a class="<?= $status === 'semua' ? 'active' : '' ?>"
            href="<?= $url(['status' => 'semua', 'hal' => 1]) ?>">
            Semua Status
            <b><?= number_format((int) $total, 0, ',', '.') ?></b>
        </a>

    </div>

    <!-- FILTER DAN PENCARIAN -->
    <section class="db-filter-panel">

        <form class="db-filter" method="get"
            action="<?= base_url('karyawan/barang') ?>">

            <div class="db-search">
                <span class="material-symbols-outlined">search</span>

                <input
                    type="search"
                    name="q"
                    value="<?= esc($q) ?>"
                    placeholder="Cari berdasarkan kode SKU atau nama barang...">
            </div>

            <select name="kategori">
                <option value="">Semua Kategori</option>

                <?php foreach ($kategori as $k): ?>
                    <option
                        value="<?= (int) $k['id_kategori'] ?>"
                        <?= $kat == $k['id_kategori'] ? 'selected' : '' ?>>
                        <?= esc($k['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status">
                <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>
                    Aktif
                </option>

                <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>
                    Nonaktif
                </option>

                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>
                    Semua Status
                </option>
            </select>

            <button class="db-btn db-btn-yellow" type="submit">
                Terapkan
            </button>

            <a class="db-reset" href="<?= base_url('karyawan/barang') ?>"
                title="Reset filter">
                <span class="material-symbols-outlined">refresh</span>
            </a>

        </form>

    </section>

    <!-- TABEL BARANG -->
    <section class="db-table-panel">

        <div class="db-table-heading">
            <div>
                <h3>
                    <span class="material-symbols-outlined">table_view</span>
                    Daftar Master Barang Grosir
                </h3>

                <p>
                    Menampilkan <?= count($rows) ?> barang pada halaman ini
                    dari <?= number_format((int) $total, 0, ',', '.') ?> barang
                    sesuai filter.
                </p>
            </div>

            <span class="db-sort">
                Urutkan: <b>Nama Barang A sampai Z</b>
            </span>
        </div>

        <?php if ($rows): ?>

            <div class="db-table-scroll">
                <table class="db-table">

                    <thead>
                        <tr>
                            <th>Kode SKU</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Satuan</th>
                            <th>Harga Modal</th>
                            <th>Harga Jual</th>
                            <th>Stok Rak</th>
                            <th>Stok Gudang</th>
                            <th>Status</th>

                            <?php if ($bolehKelola): ?>
                                <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($rows as $r):

                            $aktifBrg = $ya($r['status_aktif']);
                            $habis = (float) $r['stok_toko'] <= 0;

                            $tipis = ! $habis
                                && (float) $r['stok_minimum'] > 0
                                && (float) $r['stok_toko'] <= (float) $r['stok_minimum'];

                            $gambarUrl = $cariGambar(
                                $r['gambar'] ?? '',
                                $r['nama_barang']
                            );

                            $inisialBarang = strtoupper(
                                mb_substr(trim($r['nama_barang']), 0, 1)
                            );

                        ?>

                            <tr class="<?= ($aktifBrg ? '' : 'db-row-inactive') . ((int) ($detailId ?? 0) === (int) $r['id_barang'] ? ' db-row-selected' : '') ?>">

                                <td>
                                    <b class="db-code">
                                        <?= esc($r['kode_barang']) ?>
                                    </b>
                                </td>

                                <td>
                                    <div class="db-product">

                                        <div class="db-product-image">

                                            <?php if ($gambarUrl !== ''): ?>

                                                <img
                                                    src="<?= esc($gambarUrl) ?>"
                                                    alt="<?= esc($r['nama_barang']) ?>"
                                                    loading="lazy"
                                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">

                                                <span class="db-image-fallback" style="display:none">
                                                    <?= esc($inisialBarang) ?>
                                                </span>

                                            <?php else: ?>

                                                <span class="db-image-fallback">
                                                    <?= esc($inisialBarang) ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                        <div class="db-product-info">

                                            <a class="db-product-link"
                                                href="<?= $url(['detail' => (int) $r['id_barang']]) ?>">
                                                <?= esc($r['nama_barang']) ?>
                                            </a>

                                            <?php if (!empty($r['deskripsi'])): ?>
                                                <small>
                                                    <?= esc(mb_strimwidth(
                                                        $r['deskripsi'],
                                                        0,
                                                        65,
                                                        '...'
                                                    )) ?>
                                                </small>
                                            <?php endif; ?>

                                        </div>

                                    </div>
                                </td>

                                <td>
                                    <span class="db-category">
                                        <?= esc($r['nama_kategori']) ?>
                                    </span>
                                </td>

                                <td><?= esc($r['singkatan']) ?></td>

                                <td><?= kry_rp($r['harga_beli']) ?></td>

                                <td>
                                    <b class="db-price">
                                        <?= kry_rp($r['harga_jual']) ?>
                                    </b>
                                </td>

                                <td>
                                    <b class="<?= $habis ? 'db-red' : ($tipis ? 'db-orange' : 'db-green') ?>">
                                        <?= $qty($r['stok_toko']) ?>
                                        <?= esc($r['singkatan']) ?>
                                    </b>
                                </td>

                                <td>
                                    <?= $qty($r['stok_gudang']) ?>
                                    <?= esc($r['singkatan']) ?>
                                </td>

                                <td>
                                    <?php if (! $aktifBrg): ?>
                                        <span class="db-status db-status-gray">Nonaktif</span>
                                    <?php elseif ($habis): ?>
                                        <span class="db-status db-status-red">Rak Habis</span>
                                    <?php elseif ($tipis): ?>
                                        <span class="db-status db-status-yellow">Stok Menipis</span>
                                    <?php else: ?>
                                        <span class="db-status db-status-green">Stok Aman</span>
                                    <?php endif; ?>
                                </td>

                                <?php if ($bolehKelola): ?>
                                    <td>
                                        <div class="db-actions">
                                            <a href="<?= base_url('karyawan/barang/ubah/' . $r['id_barang']) ?>">
                                                Ubah
                                            </a>

                                            <form
                                                method="post"
                                                action="<?= base_url('karyawan/barang/status/' . $r['id_barang']) ?>"
                                                onsubmit="return confirm('<?= $aktifBrg ? 'Nonaktifkan' : 'Aktifkan' ?> barang ini?')">
                                                <?= csrf_field() ?>

                                                <button type="submit">
                                                    <?= $aktifBrg ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <?php if ($halaman > 1): ?>

                <nav class="db-pagination">

                    <span>
                        Menampilkan <?= count($rows) ?> dari
                        <?= number_format((int) $total, 0, ',', '.') ?> barang
                    </span>

                    <div>
                        <a class="<?= $hal <= 1 ? 'disabled' : '' ?>"
                            href="<?= $url(['hal' => max(1, $hal - 1)]) ?>">
                            Sebelumnya
                        </a>

                        <span>
                            Halaman <?= $hal ?> dari <?= $halaman ?>
                        </span>

                        <a class="<?= $hal >= $halaman ? 'disabled' : '' ?>"
                            href="<?= $url(['hal' => min($halaman, $hal + 1)]) ?>">
                            Selanjutnya
                        </a>
                    </div>

                </nav>

            <?php endif; ?>

        <?php else: ?>

            <div class="db-empty">
                <span class="material-symbols-outlined">inventory_2</span>
                <b>Data barang tidak ditemukan</b>
                <p>Tidak ada barang yang sesuai dengan pencarian atau filter.</p>
            </div>

        <?php endif; ?>

    </section>

    <!-- DETAIL BARANG DAN RIWAYAT MUTASI -->
    <?php if (!empty($detailBarang)): ?>
        <?php
        $stokToko = (float) ($detailBarang['stok_toko'] ?? 0);
        $stokGudang = (float) ($detailBarang['stok_gudang'] ?? 0);
        $totalStokDetail = $stokToko + $stokGudang;
        $batasMinimum = (float) ($detailBarang['stok_minimum'] ?? 0);
        $selisihMinimum = $totalStokDetail - $batasMinimum;
        $formatTanggal = static function ($tanggal) {
            if (empty($tanggal)) {
                return 'Belum tersedia';
            }
            $waktu = strtotime((string) $tanggal);
            return $waktu ? date('d M Y, H:i', $waktu) : esc($tanggal);
        };
        ?>

        <section class="db-detail-layout">

            <!-- KARTU DETAIL BARANG -->
            <article class="db-detail-card">

                <div class="db-detail-topline">
                    <div class="db-detail-tags">
                        <span class="db-detail-sku">
                            SKU: <?= esc($detailBarang['kode_barang']) ?>
                        </span>

                        <?php if ($stokToko <= 0): ?>
                            <span class="db-detail-warning merah">
                                <span class="material-symbols-outlined">warning</span>
                                Stok Rak Habis
                            </span>
                        <?php elseif ($batasMinimum > 0 && $stokToko <= $batasMinimum): ?>
                            <span class="db-detail-warning kuning">
                                <span class="material-symbols-outlined">warning</span>
                                Stok Menipis
                            </span>
                        <?php else: ?>
                            <span class="db-detail-warning hijau">
                                <span class="material-symbols-outlined">check_circle</span>
                                Stok Toko Aman
                            </span>
                        <?php endif; ?>
                    </div>

                    <small>
                        Terakhir diperbarui:
                        <?= esc($formatTanggal($detailBarang['updated_at'] ?? null)) ?>
                    </small>
                </div>

                <div class="db-detail-product">
                    <div class="db-detail-image">
                        <?php
                        $gambarDetail = $cariGambar(
                            $detailBarang['gambar'] ?? '',
                            $detailBarang['nama_barang'] ?? ''
                        );
                        $inisialDetail = strtoupper(
                            mb_substr(trim((string) $detailBarang['nama_barang']), 0, 1)
                        );
                        ?>

                        <?php if ($gambarDetail !== ''): ?>
                            <img
                                src="<?= esc($gambarDetail) ?>"
                                alt="<?= esc($detailBarang['nama_barang']) ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">
                            <span class="db-image-fallback" style="display:none">
                                <?= esc($inisialDetail) ?>
                            </span>
                        <?php else: ?>
                            <span class="db-image-fallback">
                                <?= esc($inisialDetail) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="db-detail-product-info">
                        <h2><?= esc($detailBarang['nama_barang']) ?></h2>

                        <?php if (!empty($detailBarang['deskripsi'])): ?>
                            <p><?= esc($detailBarang['deskripsi']) ?></p>
                        <?php endif; ?>

                        <div class="db-detail-meta">
                            <span>Kategori: <?= esc($detailBarang['nama_kategori']) ?></span>
                            <span>Satuan: <?= esc($detailBarang['nama_satuan']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="db-detail-prices">
                    <div>
                        <small>Harga Beli (HPP)</small>
                        <strong><?= kry_rp($detailBarang['harga_beli']) ?></strong>
                        <span>Per <?= esc($detailBarang['singkatan']) ?></span>
                    </div>

                    <div>
                        <small>Harga Jual POS</small>
                        <strong><?= kry_rp($detailBarang['harga_jual']) ?></strong>
                        <span>Per <?= esc($detailBarang['singkatan']) ?></span>
                    </div>
                </div>

                <div class="db-stock-heading">
                    <b>Alokasi dan Batas Minimum Stok</b>
                    <span>
                        Ambang batas minimum:
                        <?= rtrim(rtrim(number_format($batasMinimum, 3, ',', '.'), '0'), ',') ?>
                        <?= esc($detailBarang['singkatan']) ?>
                    </span>
                </div>

                <div class="db-stock-grid">
                    <div class="db-stock-box">
                        <small>Stok Toko</small>
                        <strong>
                            <?= rtrim(rtrim(number_format($stokToko, 3, ',', '.'), '0'), ',') ?>
                            <?= esc($detailBarang['singkatan']) ?>
                        </strong>
                        <span>Lokasi rak toko</span>
                    </div>

                    <div class="db-stock-box">
                        <small>Stok Gudang</small>
                        <strong>
                            <?= rtrim(rtrim(number_format($stokGudang, 3, ',', '.'), '0'), ',') ?>
                            <?= esc($detailBarang['singkatan']) ?>
                        </strong>
                        <span>Lokasi penyimpanan gudang</span>
                    </div>

                    <div class="db-stock-box total">
                        <small>Total Stok</small>
                        <strong>
                            <?= rtrim(rtrim(number_format($totalStokDetail, 3, ',', '.'), '0'), ',') ?>
                            <?= esc($detailBarang['singkatan']) ?>
                        </strong>
                        <span class="<?= $selisihMinimum < 0 ? 'db-red' : 'db-green' ?>">
                            <?php if ($selisihMinimum < 0): ?>
                                Defisit:
                                <?= rtrim(rtrim(number_format(abs($selisihMinimum), 3, ',', '.'), '0'), ',') ?>
                                <?= esc($detailBarang['singkatan']) ?>
                            <?php else: ?>
                                Di atas batas minimum
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="db-detail-footer">
                    <div>
                        <span>Ditambahkan</span>
                        <b><?= esc($formatTanggal($detailBarang['created_at'] ?? null)) ?></b>
                    </div>
                    <div>
                        <span>Status Barang</span>
                        <b>
                            <?= $ya($detailBarang['status_aktif'] ?? false) ? 'Aktif' : 'Nonaktif' ?>
                        </b>
                    </div>
                </div>

            </article>

            <!-- RIWAYAT MUTASI -->
            <aside class="db-mutation-card">
                <div class="db-mutation-heading">
                    <h3>
                        <span class="material-symbols-outlined">history</span>
                        Riwayat Mutasi Terakhir
                    </h3>
                    <small>SKU: <?= esc($detailBarang['kode_barang']) ?></small>
                </div>

                <?php if (!empty($mutasi)): ?>
                    <div class="db-mutation-list">
                        <?php foreach ($mutasi as $m): ?>
                            <?php
                            $jumlahMutasi = (float) ($m['jumlah'] ?? 0);
                            $jenisMutasi = (string) ($m['jenis_mutasi'] ?? 'Mutasi Stok');
                            $jenisLower = strtolower($jenisMutasi);
                            $mutasiMasuk = str_contains($jenisLower, 'masuk')
                                || str_contains($jenisLower, 'terima')
                                || str_contains($jenisLower, 'awal')
                                || str_contains($jenisLower, 'tambah');
                            $mutasiKeluar = str_contains($jenisLower, 'keluar')
                                || str_contains($jenisLower, 'jual')
                                || str_contains($jenisLower, 'rusak')
                                || str_contains($jenisLower, 'kurang');
                            ?>

                            <article class="db-mutation-item">
                                <span class="db-mutation-icon <?= $mutasiMasuk ? 'masuk' : ($mutasiKeluar ? 'keluar' : 'netral') ?>">
                                    <span class="material-symbols-outlined">
                                        <?= $mutasiMasuk ? 'move_to_inbox' : ($mutasiKeluar ? 'outbox' : 'swap_horiz') ?>
                                    </span>
                                </span>

                                <div class="db-mutation-info">
                                    <b><?= esc($jenisMutasi) ?></b>
                                    <p>
                                        <?= esc($m['keterangan'] ?: ($m['lokasi'] ?? 'Lokasi tidak tersedia')) ?>
                                    </p>
                                    <small>
                                        <?= esc($m['lokasi'] ?? 'Lokasi tidak tersedia') ?>
                                        · <?= esc($formatTanggal($m['created_at'] ?? null)) ?>
                                    </small>
                                    <small>
                                        Referensi:
                                        <?= esc($m['tipe_referensi'] ?: 'Tidak ada') ?>
                                        <?php if (!empty($m['id_referensi'])): ?>
                                            #<?= (int) $m['id_referensi'] ?>
                                        <?php endif; ?>
                                        · Pengguna ID: <?= (int) ($m['id_pengguna'] ?? 0) ?>
                                    </small>
                                </div>

                                <strong class="db-mutation-quantity <?= $mutasiMasuk ? 'masuk' : ($mutasiKeluar ? 'keluar' : '') ?>">
                                    <?= $mutasiMasuk ? '+' : ($mutasiKeluar ? '−' : '') ?>
                                    <?= rtrim(rtrim(number_format($jumlahMutasi, 3, ',', '.'), '0'), ',') ?>
                                </strong>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="db-mutation-empty">
                        <span class="material-symbols-outlined">history</span>
                        <p>Belum ada riwayat mutasi untuk barang ini.</p>
                    </div>
                <?php endif; ?>

                <div class="db-mutation-note">
                    Riwayat ditampilkan berdasarkan data mutasi barang pada toko aktif.
                </div>

                <!-- AKSI CEPAT KASIR -->
                <section class="db-quick-actions">
                    <h4>AKSI CEPAT KASIR</h4>
                    <div class="db-quick-action-grid">
                        <button type="button" class="db-quick-button"
                            data-copy-sku="<?= esc($detailBarang['kode_barang'], 'attr') ?>"
                            onclick="salinKodeBarang(this)">
                            <span class="material-symbols-outlined">barcode</span>
                            Salin Barcode
                        </button>
                        <a class="db-quick-button" href="<?= base_url('karyawan/riwayat-transaksi') ?>">
                            <span class="material-symbols-outlined">receipt_long</span>
                            Riwayat Nota
                        </a>
                    </div>
                    <a class="db-quick-report" href="<?= base_url('karyawan/barang-rusak') ?>">
                        <span class="material-symbols-outlined">warning</span>
                        Laporkan Barang Rusak / Expired
                    </a>
                    <small class="db-copy-feedback" aria-live="polite"></small>
                </section>
            </aside>

        </section>
    <?php endif; ?>

</div>

<script>
    function salinKodeBarang(tombol) {
        const kode = tombol.dataset.copySku || '';
        const feedback = tombol.closest('.db-quick-actions').querySelector('.db-copy-feedback');

        if (!kode) {
            feedback.textContent = 'Kode barang tidak tersedia.';
            return;
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(kode).then(() => {
                feedback.textContent = 'Kode SKU ' + kode + ' berhasil disalin.';
            }).catch(() => {
                feedback.textContent = 'Gagal menyalin kode. Silakan salin manual: ' + kode;
            });
        } else {
            const area = document.createElement('textarea');
            area.value = kode;
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand('copy');
                feedback.textContent = 'Kode SKU ' + kode + ' berhasil disalin.';
            } catch (e) {
                feedback.textContent = 'Salin kode secara manual: ' + kode;
            }
            area.remove();
        }
    }
</script>

<!-- MODAL AKSES TAMBAH BARANG -->
<?php if (!$bolehKelola): ?>

<div class="db-lock-modal" id="modalAksesBarang">

    <div class="db-lock-overlay"
         onclick="tutupModalAksesBarang()">
    </div>

    <div class="db-lock-card">

        <button type="button"
                class="db-lock-close"
                onclick="tutupModalAksesBarang()">
            <span class="material-symbols-outlined">close</span>
        </button>

        <div class="db-lock-illustration">
            <div class="db-lock-circle">
                <span class="material-symbols-outlined">
                    lock
                </span>
            </div>

            <span class="db-lock-decoration db-lock-decoration-one"></span>
            <span class="db-lock-decoration db-lock-decoration-two"></span>
        </div>

        <span class="db-lock-label">
            AKSES TERBATAS
        </span>

        <h2>Fitur Khusus Owner</h2>

        <p>
            Maaf, kamu tidak dapat mengakses halaman
            <strong>Tambah Barang</strong>.
        </p>

        <div class="db-lock-information">

            <span class="material-symbols-outlined">
                admin_panel_settings
            </span>

            <div>
                <b>Memerlukan Hak Akses Owner</b>
                <small>
                    Penambahan barang hanya dapat dilakukan
                    oleh pemilik toko yang memiliki izin.
                </small>
            </div>

        </div>

        <button type="button"
                class="db-lock-button"
                onclick="tutupModalAksesBarang()">
            Saya Mengerti
        </button>

        <small class="db-lock-footer">
            Grosir Bu Dewi | Sistem Informasi Manajemen Grosir
        </small>

    </div>

</div>

<script>
function bukaModalAksesBarang() {
    const modal = document.getElementById('modalAksesBarang');

    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function tutupModalAksesBarang() {
    const modal = document.getElementById('modalAksesBarang');

    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        tutupModalAksesBarang();
    }
});
</script>

<?php endif; ?>

<?= $this->endSection() ?>
