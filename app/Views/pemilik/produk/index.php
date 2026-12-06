<?php
// ===== HALAMAN AKTIF =====
$menuAktif = 'pemilik/produk';

// ===== DATA MENU SIDEBAR =====
$menu = [
    ['Dashboard', 'fa-table-cells-large', 'pemilik/dashboard', '', ''],
    ['Daftar Barang', 'fa-box', 'pemilik/produk', '', ''],
    ['Kategori Barang', 'fa-tags', 'pemilik/kategori', '', ''],
    ['Stok Barang', 'fa-warehouse', 'pemilik/persediaan', '', ''],
    ['Pembelian', 'fa-cart-shopping', 'pemilik/pembelian', '', ''],
    ['Penjualan', 'fa-receipt', 'pemilik/penjualan', '', ''],
    ['Daftar Pelanggan', 'fa-users', 'pemilik/pelanggan', '', ''],
    ['Daftar Pemasok', 'fa-truck', 'pemilik/supplier', '', ''],
    ['Utang Pelanggan', 'fa-file-invoice-dollar', 'pemilik/utang-pelanggan', '', ''],
    ['Pesanan Online', 'fa-bag-shopping', 'pemilik/pesanan-online', '', ''],
    ['Pesanan WhatsApp', 'fa-comment-dots', 'pemilik/pesanan-whatsapp', '', ''],
    ['Barang Rusak & Kadaluwarsa', 'fa-triangle-exclamation', 'pemilik/barang-rusak', '', ''],
    ['Retur Barang', 'fa-rotate-left', 'pemilik/retur', '', ''],
    ['Cek Stok Barang', 'fa-clipboard-check', 'pemilik/stok-opname', '', ''],
    ['Laporan Usaha', 'fa-chart-column', 'pemilik/laporan', '', '']
];

// ===== DATA DARI CONTROLLER DAN DATABASE =====
$produk = $produk ?? [];
$ringkasanData = $ringkasan ?? [];
$filter = $filter ?? ['q' => '', 'kategori' => '', 'status' => '', 'kondisi' => ''];
$total = (int) ($total ?? count($produk));
$page = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$perPage = (int) ($perPage ?? 50);
$nomorAwal = (int) ($nomorAwal ?? 1);
$kategori = $kategori ?? [];

$ringkasan = [
    ['JUMLAH BARANG', number_format((int) ($ringkasanData['total_produk'] ?? $total), 0, ',', '.'), 'Produk', count($kategori) . ' jenis barang', 'fa-box-archive', 'c-sand'],
    ['BARANG AKTIF', number_format((int) ($ringkasanData['produk_aktif'] ?? 0), 0, ',', '.'), 'Produk', 'Bisa Dijual', 'fa-circle-check', 'c-green'],
    ['STOK HAMPIR HABIS', number_format((int) ($ringkasanData['stok_menipis'] ?? 0), 0, ',', '.'), 'Produk', 'Perlu Dibeli Lagi', 'fa-triangle-exclamation', 'c-yellow'],
    ['BARANG TIDAK AKTIF', number_format((int) ($ringkasanData['produk_tidak_aktif'] ?? 0), 0, ',', '.'), 'Produk', 'Tidak Aktif', 'fa-ban', 'c-red']
];

$namaKategoriAktif = [];
foreach ($kategori as $itemKategori) {
    $namaKategoriAktif[(int) $itemKategori['id_kategori']] = (string) $itemKategori['nama_kategori'];
}

// ===== MEMBANGUN URL FOTO DARI DATA DATABASE ATAU ASET FOTO YANG SUDAH ADA =====
$folderAsetProduk = FCPATH . 'assets/images/produk/';
$indeksFoto = [];
if (is_dir($folderAsetProduk)) {
    $iteratorFoto = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folderAsetProduk, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iteratorFoto as $fileFoto) {
        if (!$fileFoto->isFile() || !preg_match('/\.(jpe?g|png|webp)$/i', $fileFoto->getFilename())) {
            continue;
        }
        $namaDasar = strtolower($fileFoto->getFilename());
        $pathRelatif = str_replace('\\', '/', substr($fileFoto->getPathname(), strlen(FCPATH)));
        $indeksFoto[$namaDasar] = $pathRelatif;
    }
}

$normalisasiFoto = static function (string $teks): string {
    $teks = strtoupper(pathinfo($teks, PATHINFO_FILENAME));
    $teks = preg_replace('/\bCOPY\b/i', ' ', $teks);
    return trim(preg_replace('/[^A-Z0-9]+/', '', $teks));
};

$cariFotoProduk = static function (array $item) use ($indeksFoto, $normalisasiFoto): string {
    $gambar = trim((string) ($item['gambar'] ?? ''));
    $namaProduk = trim((string) ($item['nama_barang'] ?? ''));

    if ($gambar !== '' && preg_match('#^https?://#i', $gambar)) {
        return $gambar;
    }

    $gambarBersih = ltrim(str_replace('\\', '/', $gambar), '/');
    $namaFile = basename($gambarBersih);

    // Prioritas pertama: path gambar yang tersimpan di database.
    if ($gambarBersih !== '') {
        if (str_starts_with($gambarBersih, 'uploads/') || str_starts_with($gambarBersih, 'assets/')) {
            if (is_file(FCPATH . $gambarBersih)) {
                return base_url(implode('/', array_map('rawurlencode', explode('/', $gambarBersih))));
            }
        }

        foreach ([
            'uploads/produk/' . $namaFile,
            'assets/images/produk/' . $namaFile,
        ] as $calonPath) {
            if ($namaFile !== '' && is_file(FCPATH . $calonPath)) {
                return base_url(implode('/', array_map('rawurlencode', explode('/', $calonPath))));
            }
        }

        if ($namaFile !== '' && isset($indeksFoto[strtolower($namaFile)])) {
            $rel = $indeksFoto[strtolower($namaFile)];
            return base_url(implode('/', array_map('rawurlencode', explode('/', $rel))));
        }
    }

    // Jika kolom gambar kosong, cari foto dengan nama produk yang cocok.
    $namaNormal = $normalisasiFoto($namaProduk);
    if ($namaNormal !== '') {
        foreach ($indeksFoto as $file => $rel) {
            if ($normalisasiFoto($file) === $namaNormal) {
                return base_url(implode('/', array_map('rawurlencode', explode('/', $rel))));
            }
        }

        // Pencocokan nama yang aman untuk file seperti "TELUR SEPAPAN.jpg".
        $tokenProduk = array_values(array_filter(
            preg_split('/[^A-Z0-9]+/', strtoupper($namaProduk)),
            static fn($token) => strlen($token) >= 3
        ));
        $calonTerbaik = '';
        $skorTerbaik = 0;
        foreach ($indeksFoto as $file => $rel) {
            $tokenFile = array_values(array_filter(
                preg_split('/[^A-Z0-9]+/', strtoupper(pathinfo($file, PATHINFO_FILENAME))),
                static fn($token) => strlen($token) >= 3
            ));
            if (!$tokenFile) {
                continue;
            }
            $cocok = count(array_intersect($tokenProduk, $tokenFile));
            if ($cocok > $skorTerbaik && $cocok >= min(1, count($tokenProduk))) {
                $skorTerbaik = $cocok;
                $calonTerbaik = $rel;
            }
        }
        if ($calonTerbaik !== '') {
            return base_url(implode('/', array_map('rawurlencode', explode('/', $calonTerbaik))));
        }
    }

    return '';
};

$queryParams = array_filter([
    'q' => $filter['q'] ?? '',
    'kategori' => $filter['kategori'] ?? '',
    'status' => $filter['status'] ?? '',
    'kondisi' => $filter['kondisi'] ?? '',
    'perPage' => $perPage,
], static fn($value) => $value !== null && $value !== '');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Barang - Grosir Bu Dewi</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --purple: #30216f;
            --purple2: #4b3693;
            --yellow: #f4d34f;
            --ink: #30284b;
            --muted: #a29589;
            --line: #eee7df;
            --green: #16a477;
            --red: #df5148;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f6f3ee;
            color: var(--ink);
            font-size: 13px;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        h3 {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            color: #35256f;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 260px;
            background: var(--purple);
            color: #fff;
            padding: 18px 12px;
            overflow-y: auto;
            z-index: 10;
            display: flex;
            flex-direction: column;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 2px 6px 18px;
            font-weight: 800;
            font-size: 13px;
            font-family: 'Playfair Display', serif;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: #fff;
            border-radius: 12px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            overflow: hidden;
        }

        .brand-icon img {
            width: 88%;
            height: 88%;
            object-fit: contain;
            display: block;
        }

        .brand small {
            display: block;
            font-family: 'DM Sans';
            font-size: 8px;
            color: var(--yellow);
            letter-spacing: 1px;
            margin-top: 3px;
        }

        .brand .fa-angles-left {
            margin-left: auto;
            color: #a69acb;
            font-size: 11px;
        }

        .menu-title {
            font-size: 8px;
            letter-spacing: 1.5px;
            color: #a69acb;
            font-weight: 800;
            padding: 10px 8px;
        }

        .nav {
            display: grid;
            gap: 3px;
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px;
            border-radius: 8px;
            font-size: 11px;
            color: #ddd6ef;
        }

        .nav a i {
            width: 15px;
            text-align: center;
        }

        .nav a:hover,
        .nav a.active {
            background: var(--yellow);
            color: var(--purple);
            font-weight: 800;
        }

        .badge-menu {
            margin-left: auto;
            padding: 3px 7px;
            border-radius: 12px;
            font-size: 8px;
            color: #fff;
            font-weight: 700;
        }

        .b-red {
            background: #db483d;
        }

        .b-teal {
            background: #2f8f8a;
        }

        .profile-sidebar {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #51458a;
        }

        .profile-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px;
            border-radius: 8px;
            font-size: 11px;
            color: #ddd6ef;
        }

        .profile-item .profile-photo {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            object-position: center;
            border: 2px solid var(--yellow);
            background: #fff;
            flex-shrink: 0;
            display: block;
        }

        .profile-item .profile-info {
            min-width: 0;
            line-height: 1.4;
        }

        .profile-item b {
            color: #fff;
        }

        .profile-item small {
            color: #a69acb;
            font-size: 9px;
            margin-left: 4px;
        }

        .profile-item .logout-ico {
            margin-left: auto;
            color: #a69acb;
        }

        .profile-item .logout-ico:hover {
            color: var(--yellow);
        }

        /* ===== TOPBAR ===== */
        .main {
            margin-left: 260px;
            min-height: 100vh;
        }

        .topbar {
            height: 62px;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 24px;
            border-bottom: 1px solid var(--line);
            font-size: 11px;
        }

        .crumb {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #7a6f86;
        }

        .crumb b {
            color: var(--purple);
        }

        .crumb .fa-chevron-right {
            font-size: 8px;
            color: #b9aebd;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .search {
            padding: 10px 16px;
            width: 320px;
            border: 1px solid #e6d9c8;
            background: #fbf5ec;
            border-radius: 10px;
            font-size: 11px;
            color: var(--muted);
        }

        .bell {
            position: relative;
            color: #7a6f86;
            font-size: 16px;
        }

        .bell .dot-r {
            position: absolute;
            top: -3px;
            right: -3px;
            width: 8px;
            height: 8px;
            background: var(--red);
            border-radius: 50%;
            border: 1.5px solid #fff;
        }

        .who {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 16px;
            border-left: 1px solid var(--line);
        }

        .who img {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--line);
        }

        .who b {
            display: block;
            color: var(--purple);
            font-size: 11px;
        }

        .who small {
            color: var(--muted);
            font-size: 9px;
        }

        .who .fa-chevron-down {
            font-size: 9px;
            color: #b9aebd;
        }

        .content {
            padding: 26px 24px;
        }

        /* ===== JUDUL HALAMAN ===== */
        .page-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--line);
            margin-bottom: 20px;
        }

        .page-head h1 {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            color: #2a1c63;
            margin-bottom: 6px;
        }

        .page-head p {
            font-size: 12px;
            color: #6f6580;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-shrink: 0;
        }

        .btn {
            padding: 11px 16px;
            border-radius: 9px;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            gap: 8px;
            align-items: center;
            white-space: nowrap;
        }

        .btn-out {
            background: #fff;
            border: 1px solid #e6dccf;
            color: var(--purple);
        }

        .btn-main {
            background: var(--purple);
            color: #fff;
        }

        /* ===== KARTU RINGKASAN ===== */
        .sum {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 18px;
        }

        .sum-card {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .sum-card span.lbl {
            font-size: 10px;
            letter-spacing: 1px;
            color: #7a6f86;
            font-weight: 600;
        }

        .sum-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            margin: 7px 0 10px;
            color: var(--purple);
        }

        .sum-card h2 small {
            font-family: 'DM Sans';
            font-size: 11px;
            color: var(--muted);
            font-weight: 400;
            margin-left: 4px;
        }

        .sum-card .chip {
            font-size: 9px;
            padding: 4px 9px;
            border-radius: 6px;
            font-weight: 600;
            display: inline-block;
        }

        .sum-ico {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-size: 18px;
        }

        .c-sand .sum-ico {
            background: #f1e8dd;
            color: #7a5c3a;
        }

        .c-sand .chip {
            background: #f3ece1;
            color: #8f7b66;
        }

        .c-sand h2 {
            color: var(--purple);
        }

        .c-green .sum-ico {
            background: #cdeee1;
            color: #19a679;
        }

        .c-green .chip {
            background: #d8f3e8;
            color: #15906a;
        }

        .c-yellow .sum-ico {
            background: #fbd84e;
            color: #6b5200;
        }

        .c-yellow .chip {
            background: #fbd84e;
            color: #6b5200;
        }

        .c-yellow h2 {
            color: #8a6a00;
        }

        .c-red .sum-ico {
            background: #fcdcd7;
            color: #d84d43;
        }

        .c-red .chip {
            background: #fff3f1;
            color: #c4372d;
        }

        .c-red h2 {
            color: #c4372d;
        }

        /* ===== BAR FILTER ===== */
        .filter {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 14px;
            padding: 14px;
            display: flex;
            gap: 12px;
            align-items: center;
            margin-bottom: 20px;
        }

        .f-search {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fcf3e6;
            border: 1px solid #ecdcc6;
            border-radius: 10px;
            padding: 0 14px;
            height: 40px;
            color: #b3a38f;
        }

        .f-search input {
            flex: 1;
            border: 0;
            background: transparent;
            outline: 0;
            font: inherit;
            font-size: 11px;
            color: var(--ink);
        }

        .f-select {
            height: 40px;
            border: 1px solid #e6dccf;
            border-radius: 10px;
            padding: 0 34px 0 14px;
            font: inherit;
            font-size: 11px;
            font-weight: 500;
            color: var(--ink);
            background: #fff;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%23999' fill='none' stroke-width='1.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 13px center;
        }

        .f-reset {
            height: 40px;
            border: 1px solid #e6dccf;
            border-radius: 10px;
            padding: 0 16px;
            background: #fff;
            font: inherit;
            font-size: 11px;
            color: #6f6580;
            display: flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
        }

        /* ===== TABEL PRODUK ===== */
        .panel {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 14px;
            overflow: hidden;
        }

        .tw {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #fbf6ee;
            color: var(--purple);
            font-size: 10px;
            letter-spacing: .8px;
            font-weight: 800;
            text-align: left;
            padding: 18px 10px;
            border-bottom: 1px solid #efe5d8;
        }

        td {
            border-bottom: 1px solid #f3ece3;
            padding: 12px 10px;
            font-size: 11px;
            color: #6b6172;
            vertical-align: middle;
        }

        tr:last-child td {
            border-bottom: 0;
        }

        .r {
            text-align: right;
        }

        .c {
            text-align: center;
        }

        .no {
            color: var(--muted);
            padding-left: 16px;
        }

        .pn {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .foto-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: #f1e8dd;
            display: grid;
            place-items: center;
            color: #a29589;
            flex-shrink: 0;
        }

        .pn img {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: cover;
            background: #f1e8dd;
            flex-shrink: 0;
            display: block;
        }

        .pn b {
            display: block;
            color: var(--purple);
            font-size: 12px;
            margin-bottom: 3px;
        }

        .pn small {
            font-size: 9px;
            color: #b9aebd;
            letter-spacing: .5px;
        }

        .cat {
            background: #f3ece1;
            color: #7a6c5c;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 500;
        }

        .sell {
            font-weight: 800;
            color: var(--purple);
        }

        .col-toko {
            background: #fdfaf4;
        }

        .stok-low {
            color: #8a6a00;
            font-weight: 600;
        }

        .stok-out {
            color: #c4372d;
            font-weight: 700;
        }

        .stok-g {
            color: var(--purple);
            font-weight: 800;
        }

        .st {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            line-height: 1.3;
        }

        .s-ok {
            background: #cdeee1;
            color: #15906a;
        }

        .s-low {
            background: #fbd84e;
            color: #6b5200;
        }

        .s-out {
            background: #c4372d;
            color: #fff;
        }

        .s-off {
            background: #f3ece1;
            color: #a89a88;
        }

        .ico {
            display: flex;
            gap: 16px;
            justify-content: center;
            color: #a89cb0;
            font-size: 13px;
        }

        .ico a:hover {
            color: var(--purple);
        }

        .ico a.del {
            color: #df5148;
        }

        tr.off td {
            opacity: .75;
        }

        /* ===== PAGINASI ===== */
        .foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 18px;
            border-top: 1px solid #efe5d8;
            font-size: 11px;
            color: #7a6f86;
        }

        .foot b {
            color: var(--purple);
        }

        .per {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .per select {
            height: 34px;
            border: 1px solid #e6dccf;
            border-radius: 8px;
            padding: 0 12px;
            font: inherit;
            font-size: 11px;
            color: var(--purple);
            background: #fff;
        }

        .pg {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .pg a {
            min-width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid #e6dccf;
            display: grid;
            place-items: center;
            font-size: 11px;
            color: var(--ink);
            background: #fff;
        }

        .pg a.on {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
            font-weight: 700;
        }

        .pg a.dis,
        .pg button.dis {
            color: #c9bfb2;
            background: #faf6f0;
        }

        .pg button {
            min-width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid #e6dccf;
            display: grid;
            place-items: center;
            font-size: 11px;
            color: var(--ink);
            background: #fff;
            cursor: pointer;
        }

        .pg button:disabled {
            cursor: not-allowed;
        }

        .pg span {
            color: var(--muted);
            padding: 0 2px;
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .sum {
                grid-template-columns: repeat(2, 1fr);
            }

            .page-head {
                flex-direction: column;
            }

            .filter {
                flex-wrap: wrap;
            }

            .f-search {
                flex-basis: 100%;
            }
        }

        @media(max-width:900px) {
            .sidebar {
                width: 210px;
            }

            .main {
                margin-left: 210px;
            }

            .search {
                display: none;
            }
        }

        @media(max-width:650px) {
            .sidebar {
                position: relative;
                width: 100%;
                max-height: 400px;
            }

            .main {
                margin-left: 0;
            }

            .sum {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-wrap: wrap;
            }

            .foot {
                flex-direction: column;
                gap: 12px;
            }
        }
    </style>
</head>

<body><?php
$menuAktif = 'pemilik/produk';
echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]);
?>


    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">

            <div class="crumb">
                <i class="fa-solid fa-house"></i>
                Dashboard
                <i class="fa-solid fa-chevron-right"></i>
                <b>Daftar Barang</b>
            </div>

            <div class="topbar-right">

                <div class="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    &nbsp;Cari barang atau pelanggan...
                </div>

                <div class="bell">
                    <i class="fa-regular fa-bell"></i>
                    <span class="dot-r"></span>
                </div>

                <div class="who">
                    <img
                        src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>"
                        alt="Bu Dewi"
                        onerror="this.style.visibility='hidden'"
                    >

                    <div>
                        <b>Bu Dewi</b>
                        <small>Pemilik</small>
                    </div>

                    <i class="fa-solid fa-chevron-down"></i>
                </div>

            </div>
        </header>

        <div class="content">

            <!-- ===== JUDUL + TOMBOL AKSI ===== -->
            <section class="page-head">

                <div>
                    <h1>Daftar Barang</h1>
                    <p>Lihat dan atur nama barang, harga, serta jumlah stok di Grosir Bu Dewi</p>
                </div>

                <div class="actions">
                    <a href="<?= site_url('pemilik/produk/unduh-laporan') . (!empty($queryParams) ? '?' . http_build_query(array_diff_key($queryParams, ['perPage' => true])) : '') ?>" class="btn btn-out">
                        <i class="fa-solid fa-download"></i>
                        Unduh Laporan Barang
                    </a>

                    <a href="<?= base_url('pemilik/produk/impor') ?>" class="btn btn-out">
                        <i class="fa-solid fa-upload"></i>
                        Masukkan Banyak Barang
                    </a>

                    <a href="<?= base_url('pemilik/produk/tambah') ?>" class="btn btn-main">
                        <i class="fa-solid fa-plus"></i>
                        Tambah Barang
                    </a>
                </div>

            </section>

            <!-- ===== KARTU RINGKASAN ===== -->
            <section class="sum">

                <?php foreach ($ringkasan as $r): ?>

                    <article class="sum-card <?= $r[5] ?>">

                        <div>
                            <span class="lbl"><?= esc($r[0]) ?></span>

                            <h2>
                                <?= esc($r[1]) ?>
                                <small><?= esc($r[2]) ?></small>
                            </h2>

                            <span class="chip">
                                <?= esc($r[3]) ?>
                            </span>
                        </div>

                        <div class="sum-ico">
                            <i class="fa-solid <?= $r[4] ?>"></i>
                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

            <!-- ===== BAR FILTER ===== -->
            <form class="filter" method="get" action="<?= site_url('pemilik/produk') ?>">

                <div class="f-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input
                        type="text"
                        name="q"
                        value="<?= esc($filter['q'] ?? '') ?>"
                        placeholder="Cari kode atau nama barang..."
                    >
                    <button type="button" id="hapusCariProduk" aria-label="Hapus pencarian" style="border:0;background:none;color:#b3a38f;cursor:pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <select class="f-select" name="kategori">
                    <option value="">Semua Jenis Barang</option>
                    <?php foreach ($kategori as $itemKategori): ?>
                        <option
                            value="<?= (int) $itemKategori['id_kategori'] ?>"
                            <?= (string) ($filter['kategori'] ?? '') === (string) $itemKategori['id_kategori'] ? 'selected' : '' ?>
                        ><?= esc($itemKategori['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select class="f-select" name="status">
                    <option value="">Semua Keadaan Barang</option>
                    <option value="aktif" <?= ($filter['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Bisa Dijual</option>
                    <option value="nonaktif" <?= ($filter['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Tidak Dijual</option>
                    <option value="menipis" <?= ($filter['status'] ?? '') === 'menipis' ? 'selected' : '' ?>>Stok Hampir Habis</option>
                    <option value="habis" <?= ($filter['status'] ?? '') === 'habis' ? 'selected' : '' ?>>Stok Habis</option>
                </select>

                <select class="f-select" name="kondisi">
                    <option value="">Semua Kondisi</option>
                    <option value="punya" <?= ($filter['kondisi'] ?? '') === 'punya' ? 'selected' : '' ?>>Ada Tanggal Kedaluwarsa</option>
                    <option value="tanpa" <?= ($filter['kondisi'] ?? '') === 'tanpa' ? 'selected' : '' ?>>Tidak Ada Tanggal Kedaluwarsa</option>
                </select>

                <input type="hidden" name="perPage" value="<?= $perPage ?>">

                <button type="submit" class="f-reset">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Terapkan
                </button>

                <a href="<?= site_url('pemilik/produk') ?>" class="f-reset" id="resetFilterProduk">
                    <i class="fa-solid fa-rotate-right"></i>
                    Hapus Pilihan
                </a>

            </form>

            <!-- ===== TABEL PRODUK ===== -->
            <section class="panel">

                <div class="tw">

                    <table>

                        <thead>
                            <tr>
                                <th style="padding-left:16px">NO</th>
                                <th>NAMA BARANG</th>
                                <th>JENIS BARANG</th>
                                <th class="c">SATUAN</th>
                                <th class="r">HARGA<br>BELI</th>
                                <th class="r">HARGA<br>JUAL</th>
                                <th class="c">STOK<br>DI TOKO</th>
                                <th class="c">STOK<br>DI GUDANG</th>
                                <th class="c">STATUS</th>
                                <th class="c">PILIHAN</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($produk)): ?>

                                <?php foreach ($produk as $i => $p): ?>

                                    <?php
                                    $idBarang = (int) ($p['id_barang'] ?? 0);
                                    $namaProduk = trim((string) ($p['nama_barang'] ?? ''));
                                    $stokToko = (float) ($p['stok_toko'] ?? 0);
                                    $stokGudang = (float) ($p['stok_gudang'] ?? 0);
                                    $nilaiStatus = strtolower(trim((string) ($p['status_aktif'] ?? '')));
                                    $statusAktif = in_array($nilaiStatus, ['1', 't', 'true', 'yes', 'on'], true);
                                    $stokMinimum = (float) ($p['stok_minimum'] ?? 0);
                                    $totalStok = $stokToko + $stokGudang;
                                    $punyaKedaluwarsa = filter_var($p['punya_kedaluwarsa'] ?? false, FILTER_VALIDATE_BOOLEAN);

                                    // Status produk hanya mengikuti kolom status_aktif.
                                    // Kondisi stok ditampilkan pada kolom stok, bukan status produk.
                                    if ($statusAktif) {
                                        $statusClass = 's-ok';
                                        $statusLabel = 'Aktif';
                                    } else {
                                        $statusClass = 's-off';
                                        $statusLabel = 'Tidak Aktif';
                                    }

                                    $fotoUrl = $cariFotoProduk($p);
                                    ?>

                                    <tr class="produk-row <?= $statusClass === 's-off' ? 'off' : '' ?>">
                                        <td class="no"><?= $nomorAwal + $i ?></td>

                                        <td>
                                            <div class="pn">
                                                <?php if ($fotoUrl !== ''): ?>
                                                    <img
                                                        src="<?= esc($fotoUrl) ?>"
                                                        alt="Foto <?= esc($namaProduk) ?>"
                                                        loading="lazy"
                                                        onerror="this.onerror=null;this.src='<?= esc(base_url('assets/images/produk/placeholder.png')) ?>';"
                                                    >
                                                <?php else: ?>
                                                    <div class="foto-placeholder" aria-label="Foto belum tersedia">
                                                        <i class="fa-solid fa-image"></i>
                                                    </div>
                                                <?php endif; ?>

                                                <div>
                                                    <b><?= esc($namaProduk !== '' ? $namaProduk : '-') ?></b>
                                                    <small><?= esc($p['kode_barang'] ?? '-') ?></small>
                                                </div>
                                            </div>
                                        </td>

                                        <td><span class="cat"><?= esc($p['nama_kategori'] ?? '-') ?></span></td>
                                        <td class="c"><?= esc($p['singkatan'] ?: ($p['nama_satuan'] ?? '-')) ?></td>
                                        <td class="r">Rp <?= number_format((float) ($p['harga_beli'] ?? 0), 0, ',', '.') ?></td>
                                        <td class="r sell">Rp <?= number_format((float) ($p['harga_jual'] ?? 0), 0, ',', '.') ?></td>
                                        <td class="c col-toko <?= $statusClass === 's-low' ? 'stok-low' : ($statusClass === 's-out' ? 'stok-out' : '') ?>">
                                            <?= number_format($stokToko, 0, ',', '.') ?>
                                        </td>
                                        <td class="c <?= $statusClass === 's-out' ? 'stok-out' : 'stok-g' ?>">
                                            <?= number_format($stokGudang, 0, ',', '.') ?>
                                        </td>
                                        <td class="c"><span class="st <?= $statusClass ?>"><?= $statusLabel === 'Aktif' ? 'Bisa Dijual' : 'Tidak Dijual' ?></span></td>

                                        <td>
                                            <div class="ico">
                                                <a href="<?= site_url('pemilik/produk/detail/' . $idBarang) ?>" title="Lihat Rincian Barang">
                                                    <i class="fa-regular fa-eye"></i>
                                                </a>
                                                <a href="<?= site_url('pemilik/produk/edit/' . $idBarang) ?>" title="Ubah Barang">
                                                    <i class="fa-solid fa-pen"></i>
                                                </a>
                                                <form action="<?= site_url('pemilik/produk/hapus/' . $idBarang) ?>" method="post" style="display:inline" onsubmit="return confirm('Apakah Ibu yakin ingin menghapus barang ini?')">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="del" title="Hapus" style="border:0;background:none;color:#df5148;cursor:pointer">
                                                        <i class="fa-regular fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="c" style="padding:35px">
                                        Tidak ada produk yang sesuai dengan pencarian atau filter.
                                    </td>
                                </tr>
                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- ===== PAGINASI ===== -->
                <div class="foot">

                    <div class="per">
                        <span>
                            Menampilkan
                            <b><?= $total > 0 ? $nomorAwal : 0 ?> sampai <?= min($nomorAwal + count($produk) - 1, $total) ?></b>
                            dari <b><?= number_format($total, 0, ',', '.') ?></b> produk
                            &nbsp;|&nbsp; Tampilkan
                        </span>

                        <form method="get" action="<?= site_url('pemilik/produk') ?>" style="display:inline-flex;align-items:center;gap:6px">
                            <?php foreach ($queryParams as $key => $value): ?>
                                <?php if ($key !== 'perPage'): ?>
                                    <input type="hidden" name="<?= esc($key) ?>" value="<?= esc($value) ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <select name="perPage" onchange="this.form.submit()">
                                <option value="10" <?= $perPage === 10 ? 'selected' : '' ?>>10 baris</option>
                                <option value="25" <?= $perPage === 25 ? 'selected' : '' ?>>25 baris</option>
                                <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>50 baris</option>
                            </select>
                        </form>
                    </div>

                    <div class="pg">
                        <?php
                        $urlHalaman = static function (int $nomor) use ($queryParams): string {
                            return site_url('pemilik/produk') . '?' . http_build_query($queryParams + ['page' => $nomor]);
                        };
                        ?>
                        <a class="<?= $page <= 1 ? 'dis' : '' ?>" href="<?= $page > 1 ? esc($urlHalaman($page - 1)) : '#' ?>" aria-label="Halaman sebelumnya">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>

                        <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>

                        <a class="<?= $page >= $totalPages ? 'dis' : '' ?>" href="<?= $page < $totalPages ? esc($urlHalaman($page + 1)) : '#' ?>" aria-label="Halaman berikutnya">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </div>

                </div>

            </section>

        </div>

    </main>



</body>

</html>
