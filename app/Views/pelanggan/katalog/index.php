<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
/**
 * KATALOG PRODUK (Pelanggan)
 * Lokasi: app/Views/pelanggan/katalog/index.php
 */
$img = fn($p) => base_url('assets/images/' . $p);
$rp  = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

/* ============================================================
 * FOTO PRODUK
 * Folder: public/assets/images/produk/  (SEMUA subfolder ikut dipindai,
 * termasuk "part 2", "part 3", dst. tanpa perlu diatur lagi)
 *
 * Urutan pencarian:
 * 1) Kolom gambar dari database kalau file-nya ada.
 * 2) Peta manual ($petaManual) kalau diisi.
 * 3) Cocokkan otomatis lewat NAMA PRODUK ke nama file.
 *
 * Kalau ada produk yang salah / tidak ketemu, isi peta manual:
 *   'nama produk di database' => 'nama file.jpg'
 *   'nama produk di database' => 'part 2/NAMA FILE.webp'   (kalau di subfolder)
 * ============================================================ */
$petaManual = [
    'Telur'            => 'TELUR SEPAPAN.jpg',
    'Mi Sedaap Goreng' => 'MIE SEDAP GORENG.jpg',
    // Contoh untuk nama yang mirip / ambigu:
    // 'Aqua 600ml'       => 'part 2/AQUA SEDANG.webp',
    // 'Aqua 1500ml'      => 'part 2/AQUA BESAR.webp',
    // 'Cabai Merah'      => 'part 2/CABE MERAH.webp',
    // 'Cabai Hijau'      => 'part 2/CABE HIJAU.webp',
    // 'Cabai Rawit'      => 'part 2/CABE RAWIT.webp',
    // 'Beras Rojo Lele 5kg'    => 'BERAS.jpg',
    // 'Minyak Goreng Filma 2L' => 'MINYAK GORENG 1L.jpg',
];

$norm = static fn(string $s): string => preg_replace('/[^a-z0-9]+/', '', strtolower($s));
$petaManual = array_combine(array_map($norm, array_keys($petaManual)), array_values($petaManual));

// Padanan ejaan (kiri => kanan) supaya "cabai" = "cabe", "mie" = "mi", dst.
$aliasEja = [
    'cabai'   => 'cabe',
    'mie'     => 'mi',
    'shampoo' => 'sampo',
    'shampo'  => 'sampo',
    'tissue'  => 'tisu',
    'tisue'   => 'tisu',
    'sweat'   => 'sweet',
];

// "sedaap" dan "sedap" dianggap sama; ejaan ikut disamakan lewat $aliasEja
$normProduk = static function (string $s) use ($norm, $aliasEja): string {
    $n = strtr($norm($s), $aliasEja);
    return preg_replace('/([a-z])\1+/', '$1', $n);
};

// Kotak beige polos kalau file fotonya memang belum ada
$placeholder = 'data:image/svg+xml;utf8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300"><rect width="400" height="300" fill="#f2ebe3"/></svg>'
);

// Cari foto produk dari folder upload terlebih dahulu, lalu folder foto lama.
$cariFoto = static function ($foto, array $folder = []) use ($placeholder): string {
    $foto = trim((string) $foto);

    if ($foto === '' || substr($foto, -1) === '/') {
        return $placeholder;
    }

    if (preg_match('#^(data:image/|https?://)#i', $foto)) {
        return $foto;
    }

    $foto = str_replace('\\', '/', $foto);
    $nama = basename($foto);

    // Foto baru hasil upload disimpan di public/uploads/produk/.
    $lokasiUpload = FCPATH . 'uploads/produk/' . $nama;
    if (is_file($lokasiUpload)) {
        return base_url('uploads/produk/' . rawurlencode($nama));
    }

    // Dukung nilai database yang sudah berisi path folder lama.
    $pathRelatif = ltrim($foto, '/');
    foreach (['assets/images/', 'public/assets/images/'] as $prefix) {
        if (str_starts_with($pathRelatif, $prefix)) {
            $pathRelatif = substr($pathRelatif, strlen($prefix));
            break;
        }
    }

    $calon = [];
    if ($pathRelatif !== '') {
        $calon[] = $pathRelatif;
    }
    if ($nama !== '') {
        foreach ($folder as $f) {
            $calon[] = trim($f, '/') . '/' . $nama;
        }
        $calon[] = 'produk/' . $nama;
    }

    foreach (array_unique($calon) as $c) {
        $c = ltrim(str_replace('\\', '/', $c), '/');
        $path = FCPATH . 'assets/images/' . $c;

        if (is_file($path)) {
            return base_url(
                'assets/images/' .
                implode('/', array_map('rawurlencode', explode('/', $c)))
            );
        }
    }

    return $placeholder;
};

// Pindai folder produk beserta semua subfoldernya
// (dibungkus closure supaya variabel loop tidak menimpa $f / $p / $n milik halaman ini)
$pindaiProduk = static function (string $dasar) use ($normProduk): array {
    $file = []; // 'part 2/TOMAT.webp' => 'tomat'
    $sub  = []; // 'produk/part 2'     => true
    if (! is_dir($dasar)) { return [$file, $sub]; }

    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dasar, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $fi) {
        if (! $fi->isFile() || ! preg_match('/\.(jpe?g|png|webp|gif)$/i', $fi->getFilename())) { continue; }
        $rel = ltrim(str_replace('\\', '/', substr($fi->getPathname(), strlen($dasar))), '/');
        $file[$rel] = $normProduk(pathinfo($rel, PATHINFO_FILENAME));
        $dir = dirname($rel);
        if ($dir !== '.') { $sub['produk/' . $dir] = true; }
    }
    return [$file, $sub];
};
[$fileProduk, $subProduk] = $pindaiProduk(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'produk');

// Folder tempat mencari nama file dari kolom database
$folderProduk = array_merge(['produk', 'pelanggan/produk', 'pelanggan'], array_keys($subProduk));

// Encode per segmen supaya "part 2/NAMA FILE.webp" jadi URL yang valid
$urlProduk = static fn(string $file): string =>
    base_url('assets/images/produk/' . implode('/', array_map('rawurlencode', explode('/', $file))));

$fotoProduk = static function ($foto, $nama) use ($cariFoto, $placeholder, $petaManual, $norm, $normProduk, $fileProduk, $folderProduk, $urlProduk): string {
    // 1) dari database
    $hasil = $cariFoto($foto, $folderProduk);
    if ($hasil !== $placeholder) { return $hasil; }

    // 2) peta manual
    $kunci = $norm((string) $nama);
    if (isset($petaManual[$kunci]) && is_file(FCPATH . 'assets/images/produk/' . $petaManual[$kunci])) {
        return $urlProduk($petaManual[$kunci]);
    }

    // 3) cocokkan otomatis dari nama
    $n = $normProduk((string) $nama);
    if (strlen($n) < 3) { return $placeholder; }

    $terbaik = null; $skor = 0;
    foreach ($fileProduk as $file => $k) {
        if ($k === $n) {
            $s = 100;
        } elseif (strlen($k) >= 3 && (str_contains($k, $n) || str_contains($n, $k))) {
            // makin mirip panjangnya, makin tinggi skornya (80-99)
            $s = 80 + 19 * min(strlen($k), strlen($n)) / max(strlen($k), strlen($n));
        } else {
            similar_text($n, $k, $s);
        }
        if ($s > $skor) { $skor = $s; $terbaik = $file; }
    }
    return ($terbaik !== null && $skor >= 70) ? $urlProduk($terbaik) : $placeholder;
};

// Query string saat ini (untuk link paginasi / pilihan cepat / reset)
$query = array_filter([
    'q'        => $f['q'],
    'kategori' => $f['kat'] ?: null,
    'min'      => $f['min'] ?: null,
    'maks'     => $f['maks'] !== 150000 ? $f['maks'] : null,
    'stok'     => ! $stokDefault ? $f['stok'] : null,
    'urut'     => $f['urut'] !== 'relevan' ? $f['urut'] : null,
    'per'      => $f['per'] !== 12 ? $f['per'] : null, // per=0 berarti tampilkan semua
], fn($v) => $v !== null && $v !== '');
$url = fn(array $o = []) => base_url('pelanggan/katalog') . ($o + $query ? '?' . http_build_query(array_filter($o + $query, fn($v) => $v !== null)) : '');

$filterAktif = $f['kat'] || $f['q'] !== '' || ! $stokDefault || $f['min'] || $f['maks'] !== 150000;

// Nomor halaman
$nomor = [];
if ($lastPage <= 6) {
    $nomor = range(1, $lastPage);
} else {
    $set = array_unique(array_filter([1, 2, 3, $page - 1, $page, $page + 1, $lastPage], fn($n) => $n >= 1 && $n <= $lastPage));
    sort($set);
    $prev = 0;
    foreach ($set as $n) {
        if ($prev && $n - $prev > 1) $nomor[] = '…';
        $nomor[] = $n;
        $prev = $n;
    }
}
$mulai = $f['maks'] >= $maksHarga ? 100 : round($f['maks'] / $maksHarga * 100);

// Mode "Lihat Semua Produk" (?semua=1)
$semua = ! empty($semua);
?>
<link rel="stylesheet" href="<?= base_url('assets/css/katalog.css') ?>">

<?php
/* Card "Tidak Menemukan Barang yang Dicari?" dipakai di 2 tempat:
   - mode biasa  : di bawah paginasi (lebar penuh)
   - mode semua  : di samping (sidebar kiri) */
ob_start(); ?>
<div class="kt-lost <?= $semua ? 'kt-lost--top' : '' ?>">
    <span class="kt-lost__ico"><span class="material-symbols-outlined">person_search</span></span>
    <div class="kt-lost__txt">
        <h3>Tidak Menemukan Barang yang Dicari?</h3>
        <p>Bila produk sembako tertentu belum tertera di katalog online, Anda dapat mengajukan permintaan barang langsung ke admin CS kami atau mengembalikan seluruh filter pencarian.</p>
    </div>
    <div class="kt-lost__act">
        <?php if (! $semua): ?>
            <a href="<?= base_url('pelanggan/katalog?semua=1') ?>" class="kt-btn kt-btn--beige">Lihat Semua Produk</a>
        <?php endif; ?>
        <a href="https://wa.me/6283851730071" target="_blank" rel="noopener" class="kt-btn kt-btn--yellow"><span class="material-symbols-outlined">chat</span>Tanya CS Toko</a>
    </div>
</div>
<?php $lostHtml = ob_get_clean(); ?>

<?php
/* Card promo "Beli Per Dus / Karung" dipakai di 2 tempat:
   - mode biasa : di sidebar paling bawah
   - mode semua : berdampingan dengan card "Tidak Menemukan" di atas grid */
ob_start(); ?>
<div class="kt-promo">
    <small><span class="material-symbols-outlined">inventory</span>HEMAT PEMBELIAN GROSIR</small>
    <h3>Beli Per Dus / Karung Lebih Murah!</h3>
    <p>Dapatkan potongan harga kuantiti bertingkat otomatis saat belanja dalam jumlah kartonan atau kemasan grosir untuk warung Anda.</p>
    <a href="<?= base_url('pelanggan/katalog?kategori=5') ?>" class="kt-btn kt-btn--yellow">Pelajari Skema Grosir <span class="material-symbols-outlined">arrow_forward</span></a>
</div>
<?php $promoHtml = ob_get_clean(); ?>

<div class="kt">

    <!-- ===== HEADER HALAMAN ===== -->
    <section class="kt-bleed kt-hero">
        <div class="kt-wrap kt-hero__in">
            <div class="kt-hero__text">
                <nav class="kt-crumb" aria-label="Breadcrumb">
                    <a href="<?= base_url('pelanggan/dashboard') ?>"><span class="material-symbols-outlined">home</span>Beranda</a>
                    <span class="material-symbols-outlined">chevron_right</span>
                    <b>Katalog Produk</b>
                </nav>
                <h1>Katalog Produk</h1>
                <p>Temukan berbagai kebutuhan harian dengan pilihan produk terlengkap, segar, dan hemat langsung dari Grosir Bu Dewi. Belanja eceran rasa grosir, siap ambil tanpa antre.</p>
            </div>
            <div class="kt-hero__chips">
                <span class="kt-pill"><span class="material-symbols-outlined">verified</span>Jaminan Mutu Teruji</span>
                <span class="kt-pill"><span class="material-symbols-outlined">price_check</span>Harga Grosir Terbuka Eceran</span>
                <span class="kt-pill"><span class="material-symbols-outlined">storefront</span>Self Pick-up Cepat</span>
            </div>
        </div>
    </section>

    <form method="get" action="<?= base_url('pelanggan/katalog') ?>" id="katForm" data-stok-default="<?= $stokDefault ? '1' : '0' ?>">

        <!-- ===== PENCARIAN ===== -->
        <div class="kt-search">
            <label class="kt-search__box">
                <span class="material-symbols-outlined">search</span>
                <input type="search" name="q" value="<?= esc($f['q']) ?>" placeholder="Cari nama produk sembako, beras, minyak, bumbu, buah..." autocomplete="off">
            </label>
            <button type="submit" class="kt-btn kt-btn--dark kt-search__btn"><span class="material-symbols-outlined">search</span>Cari</button>
        </div>

        <div class="kt-bar">
            <div class="kt-pop">
                <span class="kt-label">Populer:</span>
                <?php foreach ($populer as $p): ?>
                    <a href="<?= base_url('pelanggan/katalog?q=' . urlencode($p)) ?>" class="kt-tag"><?= esc($p) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="kt-sort">
                <span>Menampilkan <b><?= count($produk) ?></b> dari <?= $total ?> Produk</span>
                <label class="kt-sort__sel">
                    <span class="kt-label">Urutkan:</span>
                    <select name="urut" data-auto>
                        <option value="relevan"  <?= $f['urut'] === 'relevan'  ? 'selected' : '' ?>>Paling Relevan / Terbaru</option>
                        <option value="termurah" <?= $f['urut'] === 'termurah' ? 'selected' : '' ?>>Harga Termurah</option>
                        <option value="termahal" <?= $f['urut'] === 'termahal' ? 'selected' : '' ?>>Harga Termahal</option>
                        <option value="az"       <?= $f['urut'] === 'az'       ? 'selected' : '' ?>>Nama A - Z</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="kt-active">
            <span class="kt-label">FILTER AKTIF:</span>
            <span class="kt-tag kt-tag--on">Kategori: <?= esc($namaKategori) ?></span>
            <span class="kt-tag kt-tag--on">Stok: <?= esc($labelStok) ?>
                <a href="<?= $url(['stok' => ['aman', 'terbatas', 'habis']]) ?>" aria-label="Hapus filter stok">×</a></span>
            <?php if ($f['q'] !== ''): ?><span class="kt-tag kt-tag--on">Cari: <?= esc($f['q']) ?> <a href="<?= $url(['q' => null]) ?>" aria-label="Hapus pencarian">×</a></span><?php endif; ?>
            <a href="<?= base_url('pelanggan/katalog') ?>" class="kt-reset"><span class="material-symbols-outlined">restart_alt</span>Reset Filter</a>
        </div>

        <!-- ===== ISI: SIDEBAR + GRID ===== -->
        <div class="kt-layout <?= $semua ? 'kt-layout--semua' : '' ?>">

            <?php if (! $semua): ?>
            <aside class="kt-side">

                <!-- Kategori -->
                <div class="kt-card">
                    <div class="kt-card__head"><h3>Kategori Produk</h3><span class="material-symbols-outlined">category</span></div>
                    <div class="kt-cats">
                        <?php foreach ($kategori as [$id, $nama, $jml, $ikon]): ?>
                            <label class="kt-cat">
                                <input type="radio" name="kategori" value="<?= $id ?>" <?= $f['kat'] === $id ? 'checked' : '' ?> data-auto>
                                <span class="kt-cat__box">
                                    <span class="material-symbols-outlined"><?= $ikon ?></span>
                                    <span class="kt-cat__name"><?= esc($nama) ?></span>
                                    <em><?= $jml ?></em>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Harga -->
                <div class="kt-card">
                    <div class="kt-card__head"><h3>Rentang Harga</h3><span class="material-symbols-outlined">tune</span></div>
                    <input type="range" id="rangeMaks" class="kt-range" min="0" max="<?= $maksHarga ?>" step="5000" value="<?= $f['maks'] ?>" style="--p: <?= $mulai ?>%">
                    <div class="kt-range__lbl"><span>Rp 0</span><span>Rp <?= number_format($maksHarga, 0, ',', '.') ?>+</span></div>
                    <div class="kt-price">
                        <label>Min (Rp)<input type="number" name="min" id="inMin" value="<?= $f['min'] ?>" min="0" step="1000" placeholder="0"></label>
                        <label>Maks (Rp)<input type="number" name="maks" id="inMaks" value="<?= $f['maks'] ?>" min="0" step="1000" placeholder="150000"></label>
                    </div>
                    <span class="kt-label kt-label--sm">PILIHAN CEPAT:</span>
                    <div class="kt-quick">
                        <a href="<?= $url(['min' => null, 'maks' => 25000]) ?>"><span>&lt;</span>Rp 25.000</a>
                        <a href="<?= $url(['min' => 25000, 'maks' => 75000]) ?>">Rp 25.000 - Rp 75.000</a>
                        <a href="<?= $url(['min' => 75000, 'maks' => 150000]) ?>">Rp 75.000 - Rp 150.000</a>
                        <a href="<?= $url(['min' => 150000, 'maks' => $maksHarga]) ?>"><span>&gt;</span>Rp 150.000</a>
                    </div>
                </div>

                <!-- Stok -->
                <div class="kt-card">
                    <div class="kt-card__head"><h3>Ketersediaan Stok</h3><span class="material-symbols-outlined">inventory</span></div>
                    <div class="kt-checks">
                        <label class="kt-check"><input type="checkbox" id="stokSemua" <?= ($stokDefault || count($f['stok']) === 3) ? 'checked' : '' ?>><span class="kt-check__box"></span><span class="kt-check__txt">Semua Ketersediaan</span></label>
                        <label class="kt-check"><input type="checkbox" name="stok[]" value="aman" <?= in_array('aman', $f['stok'], true) ? 'checked' : '' ?>><span class="kt-check__box"></span><span class="kt-check__txt">Tersedia Aman</span><em><?= $jumlahStok['aman'] ?></em></label>
                        <label class="kt-check"><input type="checkbox" name="stok[]" value="terbatas" <?= in_array('terbatas', $f['stok'], true) ? 'checked' : '' ?>><span class="kt-check__box"></span><span class="kt-check__txt">Stok Terbatas</span><em><?= $jumlahStok['terbatas'] ?></em></label>
                        <label class="kt-check"><input type="checkbox" name="stok[]" value="habis" <?= in_array('habis', $f['stok'], true) ? 'checked' : '' ?>><span class="kt-check__box"></span><span class="kt-check__txt">Sertakan Produk Habis</span><em><?= $jumlahStok['habis'] ?></em></label>
                    </div>
                </div>

                <!-- Promo -->
                <?= $promoHtml ?>

            </aside>
            <?php endif; ?>

            <!-- ===== GRID PRODUK ===== -->
            <section class="kt-main">
                <?php if ($semua): /* mode semua: 2 card satu paket, berdampingan, tepat di atas grid */ ?>
                    <div class="kt-duo">
                        <?= $lostHtml ?>
                        <?= $promoHtml ?>
                    </div>
                <?php endif; ?>
                <?php if (! $produk): ?>
                    <div class="kt-empty">
                        <span class="material-symbols-outlined">search_off</span>
                        <h3>Produk tidak ditemukan</h3>
                        <p>Coba ubah kata kunci atau reset filter pencarian Anda.</p>
                        <a href="<?= base_url('pelanggan/katalog') ?>" class="kt-btn kt-btn--dark">Reset Filter</a>
                    </div>
                <?php else: ?>
                    <div class="kt-grid">
                        <?php foreach ($produk as $p): $habis = $p['status'] === 'habis'; ?>
                            <article class="kt-prod <?= $habis ? 'is-habis' : '' ?>">
                                <a href="<?= base_url('pelanggan/produk/' . $p['id']) ?>" class="kt-prod__img">
                                    <img src="<?= $fotoProduk($p['foto'] ?? '', $p['nama']) ?>" alt="<?= esc($p['nama']) ?>" loading="lazy">
                                    <span class="kt-chip kt-chip--cat"><?= esc($p['kat']) ?></span>
                                    <span class="kt-chip kt-chip--<?= $p['status'] ?>"><i></i><?= esc($p['status_teks']) ?></span>
                                </a>
                                <div class="kt-prod__body">
                                    <small><?= esc($p['label']) ?></small>
                                    <h4><a href="<?= base_url('pelanggan/produk/' . $p['id']) ?>"><?= esc($p['nama']) ?></a></h4>
                                    <p><?= esc($p['desc']) ?></p>
                                    <div class="kt-prod__price">
                                        <div><b><?= $rp($p['harga']) ?></b><span>/ <?= esc($p['satuan']) ?></span></div>
                                        <?php if ($habis): ?><em class="kt-moq kt-moq--habis">Habis</em><?php elseif ($p['moq']): ?><em class="kt-moq"><?= esc($p['moq']) ?></em><?php endif; ?>
                                    </div>
                                    <div class="kt-prod__act">
                                        <a href="<?= base_url('pelanggan/produk/' . $p['id']) ?>" class="kt-btn kt-btn--beige">Detail</a>
                                        <?php if ($habis): ?>
                                            <button type="button" class="kt-btn kt-btn--off" disabled><span class="material-symbols-outlined">shopping_cart</span>Habis</button>
                                        <?php else: ?>
                                            <button type="submit" class="kt-btn kt-btn--dark" formmethod="post" formaction="<?= base_url('pelanggan/keranjang/tambah') ?>" name="id_barang" value="<?= $p['id'] ?>"><span class="material-symbols-outlined">shopping_cart</span><span class="kt-add"><i>+</i>Keranjang</span></button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?= csrf_field() ?>
                <?php endif; ?>

                <!-- Paginasi -->
                <div class="kt-pager">
                    <label class="kt-pager__per">Tampilkan:
                        <select name="per" data-auto>
                            <?php foreach ([12, 24, 48] as $n): ?>
                                <option value="<?= $n ?>" <?= $f['per'] === $n ? 'selected' : '' ?>><?= $n ?> per halaman</option>
                            <?php endforeach; ?>
                            <option value="0" <?= $semua ? 'selected' : '' ?>>Semua produk</option>
                        </select>
                    </label>
                    <?php if (! $semua): ?>
                    <nav class="kt-pager__nav" aria-label="Halaman">
                        <?php if ($page > 1): ?><a href="<?= $url(['page' => $page - 1]) ?>" class="kt-pg kt-pg--txt"><span class="material-symbols-outlined">chevron_left</span>Sebelumnya</a>
                        <?php else: ?><span class="kt-pg kt-pg--txt is-off"><span class="material-symbols-outlined">chevron_left</span>Sebelumnya</span><?php endif; ?>
                        <?php foreach ($nomor as $n): ?>
                            <?php if ($n === '…'): ?><span class="kt-pg__dots">...</span>
                            <?php else: ?><a href="<?= $url(['page' => $n]) ?>" class="kt-pg <?= $n === $page ? 'is-on' : '' ?>"><?= $n ?></a><?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($page < $lastPage): ?><a href="<?= $url(['page' => $page + 1]) ?>" class="kt-pg kt-pg--txt">Berikutnya<span class="material-symbols-outlined">chevron_right</span></a>
                        <?php else: ?><span class="kt-pg kt-pg--txt is-off">Berikutnya<span class="material-symbols-outlined">chevron_right</span></span><?php endif; ?>
                    </nav>
                    <?php else: ?>
                    <span class="kt-pager__all">Menampilkan semua <?= $total ?> produk</span>
                    <?php endif; ?>
                </div>

                <?php if (! $semua) echo $lostHtml; /* mode biasa: card di bawah paginasi */ ?>
            </section>
        </div>
    </form>

    <?php if (! $semua): ?>
    <!-- ===== INFO BAWAH (disembunyikan di mode "Lihat Semua Produk") ===== -->
    <section class="kt-info">
        <div class="kt-info__card">
            <span class="kt-info__ico"><span class="material-symbols-outlined">storefront</span></span>
            <div>
                <h3>Prosedur Self Pick-up Cepat</h3>
                <p>Seluruh pesanan Anda disiapkan di konter pick-up loket Grosir Bu Dewi. Anda dapat langsung mengambil pesanan tanpa antre setelah menerima notifikasi siap ambil di aplikasi.</p>
            </div>
        </div>
        <div class="kt-info__card">
            <span class="kt-info__ico kt-info__ico--yellow"><span class="material-symbols-outlined">price_check</span></span>
            <div>
                <h3>Transparansi Harga Bersahabat</h3>
                <p>Harga jujur langsung dari gudang distributor pangan. Terbuka untuk konsumsi harian keluarga maupun stok kulakan pemilik toko kelontong &amp; warteg.</p>
            </div>
        </div>
    </section>
    <?php endif; ?>

</div>

<script src="<?= base_url('assets/js/katalog.js') ?>" defer></script>
<?= $this->endSection() ?>