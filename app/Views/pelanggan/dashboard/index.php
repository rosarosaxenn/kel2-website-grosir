<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
$img = fn($p) => base_url('assets/images/' . $p);

// Foto hero dashboard (public/assets/images/pelanggan/)
$heroKeranjang = $img('pelanggan/' . rawurlencode('unnamed (23).jpg'));
$heroLorong    = $img('pelanggan/' . rawurlencode('unnamed (24).jpg'));

/* ============================================================
 * FOTO KATEGORI
 * Folder: public/assets/images/pelanggan/kategori/
 * ============================================================ */
$fotoKategori = [
    'Sembako'     => 'unnamed (27).jpg',
    'Buah-buahan' => 'unnamed (25).jpg',
    'Sayuran'     => 'unnamed (26).jpg',
    'Jajanan'     => 'unnamed (28).jpg',
    'Minuman'     => 'unnamed (29).jpg',
    'Lainnya'     => 'unnamed (30).jpg',
];

$norm = static fn(string $s): string => preg_replace('/[^a-z0-9]+/', '', strtolower($s));
$fotoKategori = array_combine(array_map($norm, array_keys($fotoKategori)), array_values($fotoKategori));

/* Putar foto kategori yang tersimpan miring (derajat, searah jarum jam) */
$putarKategori = [
    'Sembako'     => -90,
    'Buah-buahan' => -90,
    'Sayuran'     => -90,
    'Jajanan'     => -90,
    'Minuman'     => 0,
    'Lainnya'     => -90,
];
$putarKategori = array_combine(array_map($norm, array_keys($putarKategori)), array_values($putarKategori));

// Urutan kartu kategori: Sembako dulu, bukan urut abjad
if (is_array($kategori)) {
    $urutanKategori = array_flip(array_map($norm, ['Sembako', 'Buah-buahan', 'Sayuran', 'Jajanan', 'Minuman', 'Lainnya']));
    usort($kategori, static fn($a, $b) =>
        ($urutanKategori[$norm((string) $a[0])] ?? 99) <=> ($urutanKategori[$norm((string) $b[0])] ?? 99)
    );
}

// Kotak beige polos kalau file fotonya memang belum ada
$placeholder = 'data:image/svg+xml;utf8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300"><rect width="400" height="300" fill="#f2ebe3"/></svg>'
);

// Cari file foto: coba path apa adanya, lalu di beberapa folder umum.
$cariFoto = static function ($foto, array $folder = []) use ($placeholder): string {
    $foto = trim((string) $foto);
    if ($foto === '' || substr($foto, -1) === '/') { return $placeholder; }
    if (preg_match('#^https?://#i', $foto)) { return $foto; }

    $nama  = basename($foto);
    $calon = array_merge([$foto], array_map(static fn($f) => $f . '/' . $nama, $folder));
    foreach ($calon as $c) {
        $c = ltrim($c, '/');
        if (is_file(FCPATH . 'assets/images/' . $c)) {
            return base_url('assets/images/' . implode('/', array_map('rawurlencode', explode('/', $c))));
        }
    }
    return $placeholder;
};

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

// Pindai folder produk beserta semua subfoldernya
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
?>

<style>
/* Foto kategori yang perlu diputar: kotak foto dijadikan container supaya
   foto yang diputar 90 derajat tetap memenuhi kotak. */
.cat__img { container-type: size; }
.cat__img img.rot-q {
    position: absolute; top: 50%; left: 50%;
    width: 100cqh; height: 100cqw; max-width: none;
    transform: translate(-50%, -50%) rotate(var(--rot));
    object-fit: cover;
}
.cat__img img.rot-h { transform: rotate(180deg); }
</style>

<!-- WELCOME -->
<section class="welcome">
    <div class="welcome__top">
        <div>
            <span class="chip chip--yellow"><span class="material-symbols-outlined">verified</span>Akun Terverifikasi<?= !empty($user['level']) ? ' ' . esc($user['level']) : '' ?></span>
            <h1>Halo, <?= esc($user['nama']) ?>! 👋</h1>
            <p>Selamat datang kembali di Grosir Bu Dewi. Temukan ragam kebutuhan pokok dan sembako keluarga dengan harga grosir hemat & jaminan mutu terbaik.</p>
        </div>
        <a href="<?= base_url('pelanggan/pesanan') ?>" class="btn btn--dark">Lihat Status Pesanan Saya <span class="material-symbols-outlined">arrow_forward</span></a>
    </div>
    <div class="stats">
        <?php foreach ($stats as [$label, $icon, $val, $note, $type]): ?>
            <div class="stat <?= $type ? 'stat--' . $type : '' ?>">
                <div class="stat__head"><small><?= $label ?></small><span class="ico <?= $type === 'proses' ? 'ico--yellow' : '' ?>"><span class="material-symbols-outlined"><?= $icon ?></span></span></div>
                <h3><?= $val ?></h3>
                <p><?= $type ? '<i class="dot"></i>' : '' ?><?= $note ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- HERO -->
<section class="hero">
    <div class="hero__text">
        <div class="tags">
            <span class="chip chip--beige"><span class="material-symbols-outlined">grass</span>Jaminan Mutu Beras & Sembako</span>
            <span class="chip chip--beige"><span class="material-symbols-outlined">timer</span>Self Pick-up Tanpa Antre</span>
        </div>
        <h2>Belanja Kebutuhan Harian Lebih Mudah, Hemat & Segar</h2>
        <p>Temukan berbagai kebutuhan harian keluarga dengan pilihan produk terlengkap dari Grosir Bu Dewi. Pesan dari rumah, ambil langsung di toko tanpa perlu antre panjang di kasir umum.</p>
        <div class="hero__cta">
            <a href="<?= base_url('pelanggan/katalog') ?>" class="btn btn--primary"><span class="material-symbols-outlined">shopping_cart</span>Mulai Belanja Sekarang</a>
            <a href="<?= base_url('pelanggan/katalog') ?>" class="btn btn--beige">Lihat Katalog Lengkap</a>
        </div>
        <div class="hero__stats">
            <div><b>500+</b><span>Varian Produk Sembako</span></div>
            <div><b class="olive">100%</b><span>Timbangan & Stok Akurat</span></div>
            <div><b>0 Menit</b><span>Bebas Antre Kasir Pick-up</span></div>
        </div>
    </div>
    <div class="hero__media">
        <div class="hero__main">
            <img src="<?= $heroKeranjang ?>" alt="Keranjang sayur dan sembako">
            <span class="chip chip--white"><span class="material-symbols-outlined">eco</span>Panen Segar Langsung Dapur</span>
        </div>
        <div class="hero__sub">
            <div class="hero__shelf"><img src="<?= $heroLorong ?>" alt="Lorong sembako rapi"><span>Lorong Sembako Rapi</span></div>
            <div class="hero__note"><span class="material-symbols-outlined">storefront</span><b>Grosir & Eceran</b><p>Harga sama murahnya per dus maupun satuan</p></div>
        </div>
    </div>
</section>

<!-- KATEGORI -->
<section class="section">
    <div class="section__head">
        <div>
            <small class="eyebrow">KATALOG TERSTRUKTUR</small>
            <h2>Belanja Berdasarkan Kategori</h2>
            <p>Pilih kategori sembako dan kebutuhan pokok untuk memenuhi stok dapur dan usaha Anda.</p>
        </div>
        <a href="<?= base_url('pelanggan/katalog') ?>" class="link">Lihat Semua Kategori (6 Kategori Utama) <span class="material-symbols-outlined">chevron_right</span></a>
    </div>
    <div class="grid grid--6">
        <?php foreach ($kategori as [$nama, $jml, $desc, $foto, $idk]): ?>
            <?php
            $fotoKat   = $cariFoto(($fotoKategori[$norm((string) $nama)] ?? '') ?: $foto, ['pelanggan/kategori']);
            $putar     = (int) ($putarKategori[$norm((string) $nama)] ?? 0);
            $kelasFoto = abs($putar) === 90 ? 'rot-q' : ($putar === 180 ? 'rot-h' : '');
            ?>
            <a href="<?= base_url('pelanggan/katalog?kategori=' . $idk) ?>" class="cat">
                <div class="cat__img"><img src="<?= $fotoKat ?>" alt=""<?= $kelasFoto ? ' class="' . $kelasFoto . '" style="--rot:' . $putar . 'deg"' : '' ?>><span><?= $jml ?> Produk</span></div>
                <h4><?= esc($nama) ?></h4><p><?= esc($desc) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- PRODUK PILIHAN -->
<section class="section">
    <div class="section__head">
        <div>
            <small class="eyebrow">STOK TOKO SIAP ANGKUT</small>
            <h2>Produk Pilihan Grosir Bu Dewi</h2>
            <p>Pilihan terbaik yang paling direkomendasikan minggu ini dengan stok display terverifikasi.</p>
        </div>
        <span class="chip chip--beige chip--lg"><i class="dot"></i>Diperbarui: Hari ini <?= $updated ?> WIB</span>
    </div>
    <div class="grid grid--4">
        <?php foreach ($produk as [$kat, $status, $nama, $desc, $harga, $satuan, $foto, $idb]): ?>
            <article class="prod">
                <div class="prod__img"><img src="<?= $fotoProduk($foto, $nama) ?>" alt="<?= esc($nama) ?>" loading="lazy"><span class="chip chip--white"><?= esc($kat) ?></span></div>
                <small class="status"><?= esc($status) ?></small>
                <h4><?= esc($nama) ?></h4>
                <p><?= esc($desc) ?></p>
                <div class="prod__foot">
                    <div><b><?= $harga ?></b><span>per <?= esc($satuan) ?></span></div>
                    <form action="<?= base_url('pelanggan/keranjang/tambah') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id_barang" value="<?= $idb ?>"><button type="submit" class="btn btn--primary btn--sm"><span class="material-symbols-outlined">add_shopping_cart</span>+ Keranjang</button></form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- TERLARIS -->
<section class="section">
    <div class="section__head">
        <div>
            <small class="eyebrow">PILIHAN FAVORIT WARGA & WARUNG</small>
            <h2>Paling Banyak Dicari Pelanggan</h2>
            <p>Berdasarkan volume transaksi kasir dan pesanan online terpopuler minggu ini.</p>
        </div>
        <span class="live"><span class="material-symbols-outlined">trending_up</span>Diperbarui real-time dari riwayat kasir</span>
    </div>
    <div class="grid grid--3">
        <?php foreach ($terlaris as $i => [$kat, $nama, $terjual, $harga, $ket, $foto, $idb]): ?>
            <article class="best">
                <span class="rank <?= $i === 0 ? 'rank--1' : '' ?>">#<?= $i + 1 ?> Terlaris</span>
                <div class="best__top">
                    <img src="<?= $fotoProduk($foto, $nama) ?>" alt="<?= esc($nama) ?>" loading="lazy">
                    <div><small><?= esc($kat) ?></small><h4><?= esc($nama) ?></h4>
                        <p class="rate"><span class="material-symbols-outlined">local_fire_department</span><b><?= $terjual ?></b></p></div>
                </div>
                <div class="best__foot">
                    <div><b><?= $harga ?></b><span><?= $ket ?></span></div>
                    <a href="<?= base_url('pelanggan/produk/' . $idb) ?>" class="btn btn--beige btn--sm">Beli Cepat <span class="material-symbols-outlined">chevron_right</span></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- PICKUP BANNER -->
<section class="pickup">
    <div class="pickup__text">
        <span class="chip chip--yellow chip--lg"><span class="material-symbols-outlined">storefront</span>Loket Khusus Ambil Mandiri (Self Pick-up)</span>
        <h2>Pesananmu Bisa Diambil Langsung di Meja Kasir Toko</h2>
        <p>Setelah pesanan Anda selesai dikonfirmasi dan disiapkan oleh tim staf kami, Anda dapat langsung datang ke toko Grosir Bu Dewi untuk mengambil barang tanpa antre dan bayar praktis via Tunai atau QRIS di kasir.</p>
        <div class="notice">
            <span class="material-symbols-outlined">info</span>
            <div><b>Pemberitahuan Sistem Ambil Langsung</b>
                <p>Grosir Bu Dewi berfokus pada model belanja hemat langsung di tempat dan <strong>TIDAK menyediakan layanan pesan-antar / delivery ojek online</strong>. Mohon pastikan waktu kedatangan Anda sesuai jam operasional.</p></div>
        </div>
    </div>
    <div class="pickup__card">
        <small>WAKTU LAYANAN PICK-UP</small>
        <h3><span class="material-symbols-outlined">schedule</span>05.00 - 20.00 WIB</h3>
        <p class="muted">Setiap hari (Senin s/d Minggu)</p>
        <hr>
        <p><span class="material-symbols-outlined">payments</span>Bayar Kasir: Tunai, QRIS BCA, Mandiri, BRI</p>
        <p><span class="material-symbols-outlined">verified_user</span>Cek ulang fisik barang sebelum membayar</p>
    </div>
</section>

<!-- LANGKAH -->
<section class="section section--center">
    <small class="eyebrow">PROSES BELANJA CEPAT</small>
    <h2>Belanja Mudah dalam 4 Langkah</h2>
    <p class="lead">Solusi belanja grosir modern dari rumah, barang disiapkan staf, tinggal angkut di toko tanpa repot.</p>
    <div class="grid grid--4 steps">
        <?php foreach ($langkah as $i => [$judul, $desc, $icon]): ?>
            <div class="step">
                <div class="step__head"><span class="num <?= $i === 3 ? 'num--yellow' : '' ?>"><?= $i + 1 ?></span><span class="material-symbols-outlined"><?= $icon ?></span></div>
                <h4><?= $judul ?></h4><p><?= $desc ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- BANTUAN -->
<section class="help">
    <span class="help__ico"><span class="material-symbols-outlined">help</span></span>
    <div><b>Butuh Bantuan Pesanan atau Tanya Stok?</b><p>Customer Care kami siap membantu pertanyaan stok dan konfirmasi pengambilan toko.</p></div>
    <a href="https://wa.me/6283851730071" target="_blank" rel="noopener" class="btn btn--white btn--sm"><span class="material-symbols-outlined">chat</span>Chat WhatsApp CS Toko</a>
</section>
<?= $this->endSection() ?>