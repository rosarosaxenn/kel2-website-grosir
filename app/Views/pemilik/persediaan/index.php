<?php
// ===== HALAMAN AKTIF: menandai menu sidebar =====
// ===== DATA MENU SIDEBAR (sama persis dengan dashboard) =====
// Format: [label, ikon, url, badge teks, kelas badge]
// ===== DATA DARI CONTROLLER / DATABASE =====
$ringkasan = $ringkasan ?? [
    'total_sku' => '0',
    'stok_toko' => '0',
    'stok_gudang' => '0',
    'menipis' => '0',
    'nilai' => '0'
];

$restock = $restock ?? [];
$persediaan = $persediaan ?? [];
$riwayat = $riwayat ?? [];
$totalBaris = (int) ($totalBaris ?? count($persediaan));
$jumlahHalaman = (int) ($jumlahHalaman ?? 1);
$daftarKategori = $daftarKategori ?? [];

// Menentukan status stok berdasarkan total stok dan batas minimum.
if (!function_exists('statusStok')) {
    function statusStok($stokToko, $stokGudang, $batasMinimum): array
    {
        $stokToko = (float) $stokToko;
        $stokGudang = (float) $stokGudang;
        $batasMinimum = (float) $batasMinimum;
        $totalStok = $stokToko + $stokGudang;

        if ($totalStok <= $batasMinimum) {
            if ($stokToko <= 0) {
                return ['Habis (Toko)', 'st-red'];
            }

            return ['Menipis', 'st-yellow'];
        }

        return ['Aman', 'st-green'];
    }
}

// Mencari foto produk berdasarkan nama file, path database, atau nama produk.
function urlFotoPersediaan($gambar, $namaProduk = ''): string
{
    $gambar = trim(str_replace('\\', '/', (string) $gambar));
    $namaProduk = trim((string) $namaProduk);

    if ($gambar !== '' && preg_match('#^https?://#i', $gambar)) {
        return $gambar;
    }

    $namaFile = basename(ltrim($gambar, '/'));

    // Periksa path yang tersimpan langsung di database.
    $kandidatPath = [];
    $gambarBersih = ltrim($gambar, '/');

    if ($gambarBersih !== '' && (str_starts_with($gambarBersih, 'uploads/') || str_starts_with($gambarBersih, 'assets/'))) {
        $kandidatPath[] = $gambarBersih;
    }

    if ($namaFile !== '') {
        $kandidatPath[] = 'uploads/produk/' . $namaFile;
        $kandidatPath[] = 'assets/images/produk/' . $namaFile;
    }

    foreach (array_unique($kandidatPath) as $relatif) {
        if (is_file(FCPATH . $relatif)) {
            return base_url(implode('/', array_map('rawurlencode', explode('/', $relatif))));
        }
    }

    // Buat indeks foto aset termasuk seluruh subfolder.
    $indeksFoto = [];
    $folderAsetProduk = FCPATH . 'assets/images/produk/';

    if (is_dir($folderAsetProduk)) {
        $iteratorFoto = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folderAsetProduk, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iteratorFoto as $fileFoto) {
            if (!$fileFoto->isFile() || !preg_match('/\.(jpe?g|png|webp)$/i', $fileFoto->getFilename())) {
                continue;
            }

            $pathRelatif = str_replace('\\', '/', substr($fileFoto->getPathname(), strlen(FCPATH)));
            $indeksFoto[strtolower($fileFoto->getFilename())] = $pathRelatif;
        }
    }

    if ($namaFile !== '' && isset($indeksFoto[strtolower($namaFile)])) {
        $relatif = $indeksFoto[strtolower($namaFile)];
        return base_url(implode('/', array_map('rawurlencode', explode('/', $relatif))));
    }

    // Cocokkan nama produk dengan nama file foto.
    $normalisasi = static function (string $teks): string {
        $teks = strtoupper(pathinfo($teks, PATHINFO_FILENAME));
        $teks = preg_replace('/\bCOPY\b/i', ' ', $teks);
        return trim(preg_replace('/[^A-Z0-9]+/', '', $teks));
    };

    $namaNormal = $normalisasi($namaProduk);

    if ($namaNormal !== '') {
        foreach ($indeksFoto as $file => $relatif) {
            if ($normalisasi($file) === $namaNormal) {
                return base_url(implode('/', array_map('rawurlencode', explode('/', $relatif))));
            }
        }

        $tokenProduk = array_values(array_filter(
            preg_split('/[^A-Z0-9]+/', strtoupper($namaProduk)),
            static fn($token) => strlen($token) >= 3
        ));

        $calonTerbaik = '';
        $skorTerbaik = 0;

        foreach ($indeksFoto as $file => $relatif) {
            $tokenFile = array_values(array_filter(
                preg_split('/[^A-Z0-9]+/', strtoupper(pathinfo($file, PATHINFO_FILENAME))),
                static fn($token) => strlen($token) >= 3
            ));

            if (!$tokenFile) {
                continue;
            }

            $skor = count(array_intersect($tokenProduk, $tokenFile));

            if ($skor > $skorTerbaik) {
                $skorTerbaik = $skor;
                $calonTerbaik = $relatif;
            }
        }

        if ($calonTerbaik !== '' && $skorTerbaik > 0) {
            return base_url(implode('/', array_map('rawurlencode', explode('/', $calonTerbaik))));
        }
    }

    return '';
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Persediaan Barang - Grosir Bu Dewi</title>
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
            --border: #eee5dc
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f6f3ee;
            color: var(--ink);
            font-size: 13px
        }

        a {
            text-decoration: none;
            color: inherit
        }

        button,
        input,
        select,
        textarea {
            font-family: inherit
        }

        /* ===== TOPBAR ===== */
        .main {
            margin-left: 260px;
            min-height: 100vh
        }

        .topbar {
            height: 62px;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 24px;
            border-bottom: 1px solid var(--line);
            font-size: 11px
        }

        .crumb {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #7a6f86
        }

        .crumb b {
            color: var(--purple)
        }

        .crumb .fa-chevron-right {
            font-size: 8px;
            color: #b9aebd
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px
        }

        .search {
            padding: 10px 16px;
            width: 320px;
            border: 1px solid #e6d9c8;
            background: #fbf5ec;
            border-radius: 10px;
            font-size: 11px;
            color: var(--muted)
        }

        .bell {
            position: relative;
            color: #7a6f86;
            font-size: 16px
        }

        .bell .dot-r {
            position: absolute;
            top: -3px;
            right: -3px;
            width: 8px;
            height: 8px;
            background: var(--red);
            border-radius: 50%;
            border: 1.5px solid #fff
        }

        .who {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 16px;
            border-left: 1px solid var(--line)
        }

        .who img {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--line)
        }

        .who b {
            display: block;
            color: var(--purple);
            font-size: 11px
        }

        .who small {
            color: var(--muted);
            font-size: 9px
        }

        .who .fa-chevron-down {
            font-size: 9px;
            color: #b9aebd
        }

        .content {
            padding: 26px 24px 30px
        }

        /* ===== JUDUL ===== */
        .page-heading {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: stretch;
            gap: 20px;
            margin-bottom: 24px
        }

        .page-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: 30px;
            color: #2a1c63;
            margin-bottom: 10px
        }

        .page-heading p {
            color: #4a4160;
            font-size: 13px;
            line-height: 1.7;
            max-width: 560px
        }

        .head-actions {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            width: 100%;
            min-width: 0;
            align-items: stretch
        }

        .head-actions .hbtn {
            width: 100%;
            min-height: 48px;
            justify-content: center;
            text-align: center;
            white-space: normal;
            line-height: 1.4
        }

        .hbtn {
            border: 1px solid #e6dccf;
            background: #fff;
            color: var(--purple);
            border-radius: 10px;
            padding: 11px 16px;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            gap: 9px;
            align-items: center;
            white-space: nowrap;
            cursor: pointer
        }

        .hbtn.dark {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple)
        }

        .hbtn.gold {
            background: var(--yellow);
            border-color: var(--yellow)
        }

        /* ===== KARTU RINGKASAN ===== */
        .sum-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 24px
        }

        .sum {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 14px;
            padding: 18px;
            min-height: 182px;
            display: flex;
            flex-direction: column
        }

        .sum.hl {
            border: 2px solid var(--yellow)
        }

        .sum-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
            margin-bottom: 12px
        }

        .sum-label {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .6px;
            color: #6f6580;
            line-height: 1.5
        }

        .sum-ico {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            font-size: 13px;
            flex-shrink: 0;
            background: #f0edfc;
            color: var(--purple2)
        }

        .sum-ico.r {
            background: #fff0ed;
            color: #d84d43
        }

        .sum-ico.g {
            background: #e7f7f0;
            color: #159b72
        }

        .sum-chip {
            font-size: 9px;
            font-weight: 800;
            padding: 3px 9px;
            border-radius: 12px;
            background: #e1f6ec;
            color: #168e68;
            text-align: center;
            line-height: 1.3
        }

        .sum-chip.pp {
            background: #f4ecf9;
            color: var(--purple2)
        }

        .sum h2 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: #2a1c63;
            line-height: 1.25;
            margin-bottom: 8px
        }

        .sum h2.red {
            color: var(--red)
        }

        .sum .l1 {
            font-size: 11px;
            color: #4a4160
        }

        .sum .l1.gr {
            color: #078b68;
            font-weight: 700
        }

        .sum .l1.rd {
            color: #c4372d;
            font-weight: 700
        }

        .sum .l2 {
            margin-top: auto;
            font-size: 10px;
            color: #6f6580;
            line-height: 1.5
        }

        /* ===== PANEL ===== */
        .panel {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 16px;
            margin-bottom: 24px;
            min-width: 0
        }

        .panel-pad {
            padding: 26px
        }

        .eyebrow {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .6px;
            color: #c4372d;
            margin-bottom: 8px
        }

        .panel h2.title {
            font-family: 'Playfair Display', serif;
            font-size: 21px;
            color: var(--purple)
        }

        .panel .sub {
            font-size: 12px;
            color: #4a4160;
            margin-top: 6px
        }

        .p-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 20px
        }

        .pill-red {
            background: #ffe3df;
            color: #c4372d;
            font-size: 11px;
            font-weight: 800;
            padding: 7px 14px;
            border-radius: 20px;
            white-space: nowrap
        }

        /* ===== TABEL ===== */
        .tw {
            overflow-x: auto;
            border: 1px solid #f0ebe5;
            border-radius: 12px
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th {
            background: #faf6f1;
            color: #302a29;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .5px;
            text-align: center;
            padding: 14px 10px;
            line-height: 1.4
        }

        td {
            border-top: 1px solid #f0ebe5;
            padding: 14px 10px;
            font-size: 12px;
            color: #4a4160;
            text-align: center;
            vertical-align: middle
        }

        td.l,
        th.l {
            text-align: left
        }

        .pn {
            display: flex;
            gap: 12px;
            align-items: center;
            text-align: left
        }

        .pn .ab {
            font-size: 8px;
            font-weight: 800;
            background: #fdf1d8;
            color: #a27a1b;
            padding: 11px 6px;
            border-radius: 9px;
            min-width: 44px;
            text-align: center;
            flex-shrink: 0
        }

        .pn b {
            display: block;
            color: var(--purple);
            font-size: 12px;
            line-height: 1.4
        }

        .pn small {
            color: #6f6580;
            font-size: 9px
        }

        .cat {
            background: #e8f1fb;
            color: #3385b9;
            padding: 4px 11px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 700
        }

        .pill {
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            display: inline-block;
            line-height: 1.3
        }

        .pill.yellow {
            background: #fff4d7;
            color: #b88318;
            border: 1px solid #f1d25a
        }

        .pill.red {
            background: #ffe3df;
            color: #d64c43
        }

        .pill.dark {
            background: #c4372d;
            color: #fff
        }

        .act {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            text-align: left;
            line-height: 1.35;
            min-width: 112px
        }

        .btn-y {
            background: var(--yellow);
            color: #44336f
        }

        .btn-p {
            background: var(--purple);
            color: #fff
        }

        .num-red {
            color: #d64c43;
            font-weight: 800
        }

        /* ===== FILTER BAR ===== */
        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding: 22px 26px
        }

        .loc-tabs {
            display: inline-flex;
            background: #faf6f1;
            border: 1px solid var(--border);
            padding: 5px;
            border-radius: 10px;
            gap: 4px
        }

        .loc-tabs button {
            border: 0;
            background: transparent;
            padding: 11px 18px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            color: #6f6580;
            cursor: pointer;
            letter-spacing: .3px
        }

        .loc-tabs button.on {
            background: var(--purple);
            color: #fff
        }

        .filter-tools {
            display: grid;
            grid-template-columns: minmax(150px, 1fr) minmax(150px, 1fr) auto;
            gap: 10px;
            width: min(620px, 100%);
            max-width: 100%;
            align-items: center
        }

        .f-input {
            grid-column: 1 / 4;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #e6d9c8;
            background: #fbf5ec;
            border-radius: 10px;
            padding: 0 14px;
            color: #6f6580
        }

        .f-input input {
            border: 0;
            background: transparent;
            outline: none;
            padding: 11px 0;
            width: 100%;
            font-size: 11px
        }

        .f-select {
            border: 1px solid #e6d9c8;
            background: #fff;
            border-radius: 9px;
            padding: 11px 14px;
            font-size: 11px;
            color: var(--ink);
            outline: none
        }

        .f-reset {
            grid-column: 3;
            justify-self: stretch;
            white-space: nowrap;
            border: 1px solid #e6d9c8;
            background: #fff;
            border-radius: 9px;
            padding: 10px 16px;
            font-size: 11px;
            font-weight: 700;
            color: var(--purple);
            cursor: pointer;
            display: inline-flex;
            gap: 8px;
            align-items: center
        }

        .main-table th {
            background: #faf6f1;
            border-top: 1px solid #f0ebe5
        }

        .main-table .tw {
            border: 0;
            border-radius: 0
        }

        .thumb {
            width: 46px;
            height: 46px;
            border-radius: 9px;
            background: #f7efe6;
            display: grid;
            place-items: center;
            color: #b5a99b;
            overflow: hidden;
            flex-shrink: 0
        }

        .thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover
        }

        .nm {
            text-align: left;
            display: flex;
            gap: 12px;
            align-items: center
        }

        .nm b {
            display: block;
            color: var(--purple);
            font-size: 12px;
            line-height: 1.35;
            max-width: 110px
        }

        .nm small {
            font-family: 'Courier New', monospace;
            font-size: 10px;
            color: #6f6580
        }

        .nm small.r {
            color: #c4372d;
            font-weight: 700
        }

        .n-blue {
            color: var(--purple2);
            font-weight: 800
        }

        .n-red {
            color: #d64c43;
            font-weight: 800
        }

        .st {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800
        }

        .st-green {
            background: #e1f6ec;
            color: #168e68
        }

        .st-yellow {
            background: #ffedb5;
            color: #8a6c00
        }

        .st-red {
            background: #ffe3df;
            color: #c4372d
        }

        .st-red::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #c4372d
        }

        .st-red {
            flex-direction: row;
            text-align: center
        }

        .row-act {
            display: inline-flex;
            gap: 14px;
            align-items: center
        }

        .row-act a,
        .row-act button {
            width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            color: var(--purple);
            font-size: 13px;
            border: 0;
            background: transparent;
            cursor: pointer;
            border-radius: 6px
        }

        .row-act .hot {
            background: #6b5a1a;
            color: var(--yellow)
        }

        .pager {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 18px 26px;
            border-top: 1px solid #f0ebe5;
            font-size: 12px;
            color: #4a4160;
            flex-wrap: wrap
        }

        .pager small {
            color: #6f6580;
            font-size: 11px;
            margin-left: 14px;
            padding-left: 14px;
            border-left: 1px solid #e6dccf
        }

        .pages {
            display: flex;
            gap: 8px;
            align-items: center
        }

        .pages a {
            min-width: 32px;
            height: 32px;
            border: 1px solid #e6dccf;
            border-radius: 7px;
            display: grid;
            place-items: center;
            font-size: 11px;
            color: #4a4160;
            padding: 0 8px
        }

        .pages a.on {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple);
            font-weight: 800
        }

        /* ===== FORM GANDA ===== */
        .forms {
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            gap: 24px;
            margin-bottom: 24px;
            align-items: start
        }

        .fcard {
            background: #fff;
            border: 1px solid #e9dfd4;
            border-radius: 16px;
            padding: 24px
        }

        .fhead {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px
        }

        .fhead .t {
            display: flex;
            gap: 14px;
            align-items: center
        }

        .fico {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #f0edfc;
            color: var(--purple2);
            display: grid;
            place-items: center;
            flex-shrink: 0
        }

        .fico.y {
            background: #fff1cf;
            color: #a27a1b
        }

        .fhead h3 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--purple);
            font-weight: 600;
            line-height: 1.3
        }

        .ftag {
            font-size: 10px;
            font-weight: 800;
            padding: 6px 12px;
            border-radius: 20px;
            background: #e8f1fb;
            color: var(--purple2);
            white-space: nowrap;
            text-align: center
        }

        .ftag.y {
            background: #ffdf69;
            color: #5e4700
        }

        .fdesc {
            font-size: 12px;
            color: #4a4160;
            line-height: 1.7;
            margin-bottom: 18px
        }

        .fl {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .6px;
            color: #1f1a33;
            margin-bottom: 8px;
            display: block
        }

        .fi {
            width: 100%;
            border: 1px solid #ecdcc6;
            background: #fcf5ea;
            border-radius: 10px;
            padding: 13px 14px;
            font-size: 12px;
            color: var(--ink);
            outline: none
        }

        .fi:focus {
            border-color: var(--purple)
        }

        .fi.num {
            font-size: 15px;
            font-weight: 800;
            color: var(--purple)
        }

        .frow {
            display: grid;
            gap: 14px;
            margin-bottom: 16px
        }

        .frow.c2 {
            grid-template-columns: 1fr 1fr
        }

        .fnote {
            font-size: 10px;
            color: #6f6580;
            margin-top: 7px
        }

        .fnote b {
            color: var(--purple2)
        }

        .unit-box {
            position: relative
        }

        .unit-box span {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            color: #6f6580
        }

        .preview-box {
            display: flex;
            align-items: center;
            gap: 14px;
            background: #faf6f1;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 16px
        }

        .preview-box>i {
            color: var(--purple2);
            font-size: 18px
        }

        .preview-box .txt {
            flex: 1;
            font-size: 11px;
            color: #4a4160;
            line-height: 1.6
        }

        .preview-box .txt b {
            color: var(--purple)
        }

        .preview-box .net {
            font-size: 10px;
            font-weight: 800;
            background: #e1f6ec;
            color: #168e68;
            padding: 5px 11px;
            border-radius: 20px;
            white-space: nowrap
        }

        .big-btn {
            width: 100%;
            border: 0;
            border-radius: 10px;
            padding: 15px;
            font-size: 14px;
            font-weight: 800;
            color: #fff;
            background: var(--purple);
            cursor: pointer;
            display: inline-flex;
            gap: 10px;
            align-items: center;
            justify-content: center
        }

        .big-btn.orange {
            background: #f59e0b
        }

        .radios {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        .radio-opt {
            display: flex;
            gap: 10px;
            align-items: center;
            border: 1px solid #ecdcc6;
            background: #fcf5ea;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 12px;
            cursor: pointer
        }

        .radio-opt input {
            accent-color: var(--purple)
        }

        .radio-opt b {
            display: block;
            font-size: 11px
        }

        .radio-opt.sel {
            border: 2px solid var(--purple);
            background: #fff
        }

        /* ===== RIWAYAT ===== */
        .rw-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 26px 26px 18px
        }

        .rw-head h2 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--purple);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px
        }

        .rw-head h2::before {
            content: "";
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--purple)
        }

        .rw-head p {
            font-size: 12px;
            color: #4a4160;
            margin-top: 6px;
            line-height: 1.6;
            max-width: 560px
        }

        .rw-btns {
            display: flex;
            gap: 10px
        }

        .hbtn.sm {
            padding: 9px 14px;
            font-size: 10px
        }

        .mono {
            font-family: 'Courier New', monospace;
            font-size: 11px;
            color: #4a4160;
            text-align: left;
            white-space: nowrap
        }

        .p-pill {
            font-size: 9px;
            font-weight: 800;
            padding: 5px 11px;
            border-radius: 20px;
            display: inline-block;
            line-height: 1.3
        }

        .p-purple {
            background: #e8e1fa;
            color: var(--purple2)
        }

        .p-green {
            background: #d8f5e9;
            color: #078b68
        }

        .p-yellow {
            background: #ffedb5;
            color: #8a6c00
        }

        .sku-n {
            text-align: left;
            font-size: 12px;
            color: #4a4160
        }

        .sku-n b {
            color: var(--purple)
        }

        .out {
            color: #c4372d;
            font-weight: 800;
            line-height: 1.4
        }

        .inn {
            color: #078b68;
            font-weight: 800;
            line-height: 1.4
        }

        .petugas {
            color: var(--purple);
            font-weight: 800
        }

        .hidden {
            display: none !important
        }

        /* ===== MODAL PRATINJAU PDF ===== */
        .pdf-modal {
            position: fixed;
            inset: 0;
            background: rgba(30, 20, 70, .65);
            z-index: 100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px
        }

        .pdf-modal.show {
            display: flex
        }

        .pdf-box {
            background: #fff;
            border-radius: 16px;
            width: min(1100px, 100%);
            height: min(92vh, 900px);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .35)
        }

        .pdf-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            border-bottom: 1px solid var(--line);
            flex-wrap: wrap
        }

        .pdf-bar h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: var(--purple);
            display: flex;
            gap: 10px;
            align-items: center
        }

        .pdf-bar .btns {
            display: flex;
            gap: 10px
        }

        .pdf-frame {
            flex: 1;
            border: 0;
            width: 100%;
            background: #e9e4dc
        }

        .pdf-loading {
            flex: 1;
            display: grid;
            place-items: center;
            color: #6f6580;
            font-size: 13px
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .sum-grid {
                grid-template-columns: repeat(3, 1fr)
            }

            .forms {
                grid-template-columns: 1fr
            }

            .page-heading {
                flex-direction: column
            }

            .filter-bar {
                flex-direction: column
            }
        }

        @media(max-width:1250px) {
            .head-actions {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        @media(max-width:900px) {
            .head-actions {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .sidebar {
                width: 210px
            }

            .main {
                margin-left: 210px
            }

            .search {
                display: none
            }
        }

        @media(max-width:650px) {
            .sidebar {
                position: relative;
                width: 100%;
                max-height: 400px
            }

            .main {
                margin-left: 0
            }

            .sum-grid {
                grid-template-columns: 1fr 1fr
            }

            .frow.c2,
            .radios,
            .head-actions {
                grid-template-columns: 1fr
            }

            .filter-tools {
                grid-template-columns: 1fr 1fr;
                width: 100%
            }

            .f-input {
                grid-column: 1 / 3
            }

            .f-reset {
                grid-column: 1 / 3
            }

            .topbar {
                padding: 0 12px
            }

            .loc-tabs {
                flex-direction: column
            }
        }
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/persediaan']) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Persediaan Barang</b>
            </div>
            <div class="topbar-right">
                <div class="search"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari produk, transaksi, pelanggan...</div>
                <div class="bell"><i class="fa-regular fa-bell"></i><span class="dot-r"></span></div>
                <div class="who">
                    <img src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>" alt="Bu Dewi" onerror="this.style.visibility='hidden'">
                    <div><b>Bu Dewi</b><small>Pemilik</small></div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
            </div>
        </header>

        <div class="content">

            <?php if (session()->getFlashdata('success')): ?>
                <div style="background:#e1f6ec;color:#168e68;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-size:12px"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div style="background:#fff0ee;color:#bd3029;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-size:12px"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <!-- ===== JUDUL + AKSI ===== -->
            <div class="page-heading">
                <div>
                    <h1>Persediaan Barang</h1>
                    <p>Pantau ketersediaan fisik barang secara real-time di etalase toko depan dan cadangan karung gudang belakang, serta kelola mutasi tercatat dan peringatan restock kulakan.</p>
                </div>
                <div class="head-actions">
                    <a href="#riwayat" class="hbtn"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Pergerakan Stok</a>
                    <a href="#formSesuai" class="hbtn dark"><i class="fa-solid fa-sliders"></i> + Penyesuaian Stok Resmi</a>
                    <a href="#formPindah" class="hbtn"><i class="fa-solid fa-right-left"></i> Pindahkan Stok Gudang ke Toko</a>
                    <button type="button" class="hbtn gold" id="btnEkspor"><i class="fa-solid fa-download"></i> Ekspor Data Stok</button>
                </div>
            </div>

            <!-- ===== KARTU RINGKASAN ===== -->
            <section class="sum-grid">
                <article class="sum">
                    <div class="sum-head">
                        <span class="sum-label">TOTAL JENIS<br>BARANG</span>
                        <span class="sum-ico"><i class="fa-regular fa-rectangle-list"></i></span>
                    </div>
                    <h2><?= esc($ringkasan['total_sku']) ?> Jenis Barang</h2>
                    <div class="l1 gr"><?= number_format(count($daftarKategori), 0, ',', '.') ?> Kategori Terdaftar</div>
                    <div class="l2">Tersinkronisasi Toko Fisik & Online</div>
                </article>

                <article class="sum">
                    <div class="sum-head">
                        <span class="sum-label">STOK TOKO<br>(DISPLAY &<br>KASIR)</span>
                        <span class="sum-chip">Siap<br>Jual</span>
                    </div>
                    <h2><?= esc($ringkasan['stok_toko']) ?></h2>
                    <div class="l1">Akumulasi stok pada lokasi toko</div>
                    <div class="l2">Display etalase & laci kasir depan</div>
                </article>

                <article class="sum">
                    <div class="sum-head">
                        <span class="sum-label">STOK<br>GUDANG<br>(PENYANGGA)</span>
                        <span class="sum-chip pp">Palet<br>Besar</span>
                    </div>
                    <h2><?= esc($ringkasan['stok_gudang']) ?></h2>
                    <div class="l1">Akumulasi stok pada lokasi gudang</div>
                    <div class="l2">Gudang belakang karung & karton</div>
                </article>

                <article class="sum hl">
                    <div class="sum-head">
                        <span class="sum-label">STOK<br>MENIPIS</span>
                        <span style="display:flex;align-items:center;gap:10px"><i class="fa-solid fa-circle" style="color:var(--yellow);font-size:8px"></i><span class="sum-ico r"><i class="fa-solid fa-triangle-exclamation"></i></span></span>
                    </div>
                    <h2 class="red"><?= esc($ringkasan['menipis']) ?> Barang</h2>
                    <div class="l1" style="color:#c4372d;font-weight:700">Perlu Kulakan &<br>Restock Segera</div>
                    <div class="l2" style="color:#a27a1b">Berdasarkan batas minimum produk</div>
                </article>

                <article class="sum">
                    <div class="sum-head">
                        <span class="sum-label">NILAI TOTAL<br>PERSEDIAAN</span>
                        <span class="sum-ico g"><i class="fa-solid fa-wallet"></i></span>
                    </div>
                    <h2>Rp <?= esc($ringkasan['nilai']) ?></h2>
                    <div class="l1 gr">Aset Bersih Barang Fisik</div>
                    <div class="l2">Dihitung dari total stok dikali harga beli</div>
                </article>
            </section>

            <!-- ===== PRIORITAS RESTOCK ===== -->
            <section class="panel panel-pad">
                <div class="p-head">
                    <div>
                        <div class="eyebrow"><i class="fa-regular fa-bell"></i> PRIORITAS RESTOCK MENDESAK</div>
                        <h2 class="title">Daftar Barang Perlu Restock Segera (Prioritas Kulakan & Pindah Rak)</h2>
                        <p class="sub">Barang dengan stok toko menipis atau habis total yang perlu aksi cepat sebelum jam operasional ramai sore hari.</p>
                    </div>
                    <span class="pill-red"><?= number_format(count($restock), 0, ',', '.') ?> Item Perlu Restock</span>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th class="l" style="padding-left:40px">Barang & Kode Barang</th>
                                <th>Kategori</th>
                                <th>Stok Toko</th>
                                <th>Stok<br>Gudang</th>
                                <th>Batas<br>Minimum</th>
                                <th>Status</th>
                                <th>Aksi Cepat Pemilik</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($restock)): ?>
                                <tr><td colspan="7" style="padding:24px;text-align:center;color:#168e68">Tidak ada produk yang berada di bawah batas minimum stok.</td></tr>
                            <?php else: ?>
                            <?php foreach ($restock as $r): ?>
                                <tr>
                                    <td class="l">
                                        <div class="pn"><span class="ab"><?= esc($r[0]) ?></span>
                                            <div><b><?= esc($r[1]) ?></b><small><?= esc($r[2]) ?></small></div>
                                        </div>
                                    </td>
                                    <td><span class="cat"><?= esc($r[3]) ?></span></td>
                                    <td><span class="num-red"><?= esc($r[4]) ?></span></td>
                                    <td><?= esc($r[5]) ?></td>
                                    <td><?= esc($r[6]) ?></td>
                                    <td><span class="pill <?= esc($r[8]) ?>"><?= esc($r[7]) ?></span></td>
                                    <td><a href="<?= $r[10] === 'btn-p' ? site_url('pemilik/pembelian') : site_url('pemilik/persediaan') . '#formPindah' ?>" class="act <?= esc($r[10]) ?>"><i class="fa-solid <?= esc($r[11]) ?>"></i> <span><?= esc($r[9]) ?></span></a></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ===== DAFTAR PERSEDIAAN ===== -->
            <section class="panel main-table">
                <div class="filter-bar">
                    <div class="loc-tabs" id="locTabs">
                        <button type="button" class="on" data-loc="semua">Semua Lokasi (<?= number_format($totalBaris, 0, ',', '.') ?>)</button>
                        <button type="button" data-loc="toko">Toko Depan (Rak Kasir)</button>
                        <button type="button" data-loc="gudang">Gudang Belakang (Palet)</button>
                    </div>
                    <div class="filter-tools">
                        <div class="f-input"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="cariStok" placeholder="Cari kode barang atau nama barang sembako"></div>
                        <select class="f-select" id="fKategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($daftarKategori as $k): ?><option><?= esc($k) ?></option><?php endforeach; ?>
                        </select>
                        <select class="f-select" id="fStatus">
                            <option value="">Semua Status</option>
                            <option>Aman</option>
                            <option>Menipis</option>
                            <option>Habis (Toko)</option>
                        </select>
                        <button type="button" class="f-reset" id="fReset"><i class="fa-solid fa-rotate-right"></i> Reset</button>
                    </div>
                </div>

                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>NO</th>
                                <th class="l">FOTO & NAMA<br>BARANG</th>
                                <th>KATEGORI</th>
                                <th>SATUAN</th>
                                <th>STOK<br>TOKO</th>
                                <th>STOK<br>GUDANG</th>
                                <th>TOTAL<br>STOK</th>
                                <th>BATAS<br>MIN</th>
                                <th>STATUS<br>STOK</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="tbStok">
                            <?php if (empty($persediaan)): ?>
                                <tr><td colspan="10" style="padding:28px;text-align:center;color:#8b7d70">Belum ada data persediaan untuk toko yang dipilih.</td></tr>
                            <?php else: ?>
                            <?php foreach ($persediaan as $i => $p):
                                [$stLabel, $stClass] = statusStok($p[4], $p[5], $p[6]);
                                $total = $p[4] + $p[5];
                            ?>
                                <tr data-idx="<?= $i ?>" data-cari="<?= esc(strtolower($p[0] . ' ' . $p[1])) ?>" data-kat="<?= esc($p[2]) ?>" data-status="<?= esc($stLabel) ?>" data-toko="<?= (float) $p[4] ?>" data-gudang="<?= (float) $p[5] ?>">
                                    <td style="color:#6f6580"><?= $i + 1 ?></td>
                                    <td class="l">
                                        <div class="nm">
                                            <span class="thumb">
                                                <?php $fotoProduk = urlFotoPersediaan($p[7] ?? '', $p[0] ?? ''); ?>
                                                <?php if ($fotoProduk !== ''): ?>
                                                    <img
                                                        src="<?= esc($fotoProduk) ?>"
                                                        alt="<?= esc($p[0]) ?>"
                                                        loading="lazy"
                                                        onerror="this.onerror=null;this.style.display='none';this.parentElement.innerHTML='<i class=&quot;fa-regular fa-image&quot;></i>';"
                                                    >
                                                <?php else: ?>
                                                    <i class="fa-regular fa-image"></i>
                                                <?php endif; ?>
                                            </span>
                                            <div><b><?= esc($p[0]) ?></b><small class="<?= $stClass === 'st-red' ? 'r' : '' ?>">Kode Barang: <?= esc($p[1]) ?></small></div>
                                        </div>
                                    </td>
                                    <td><?= esc($p[2]) ?></td>
                                    <td><?= esc($p[3]) ?></td>
                                    <td><span class="<?= (float) $p[4] === 0.0 || $stClass === 'st-yellow' && $p[4] < $p[6] ? 'n-red' : 'n-blue' ?>"><?= esc($p[4]) ?></span></td>
                                    <td><span style="font-weight:800;color:<?= (float) $p[5] === 0.0 ? '#d64c43' : 'var(--ink)' ?>"><?= esc($p[5]) ?></span></td>
                                    <td><span class="<?= $stClass === 'st-green' ? 'n-blue' : 'n-red' ?>"><?= esc($total) ?></span></td>
                                    <td style="color:#6f6580"><?= esc($p[6]) ?></td>
                                    <td><span class="st <?= $stClass ?>"><?= esc($stLabel) ?></span></td>
                                    <td>
                                        <span class="row-act">
                                            <a href="<?= site_url('pemilik/produk/detail/' . (int) ($p[8] ?? 0)) ?>" title="Lihat detail"><i class="fa-regular fa-eye"></i></a>
                                            <a href="#formPindah" class="<?= $stClass !== 'st-green' ? 'hot' : '' ?>" title="Pindahkan stok" data-pindah="<?= esc($p[1]) ?>"><i class="fa-solid fa-right-left"></i></a>
                                            <a href="#formSesuai" title="Penyesuaian stok" data-sesuai="<?= esc($p[1]) ?>"><i class="fa-solid fa-sliders"></i></a>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pager">
                    <div>
                        Menampilkan <b><?= count($persediaan) > 0 ? '1 sampai ' . number_format(count($persediaan), 0, ',', '.') : '0' ?></b>
                        dari <b><?= number_format($totalBaris, 0, ',', '.') ?></b> produk
                        <small>Seluruh data aktif dari database ditampilkan</small>
                    </div>
                    <div class="pages">
                        <span style="font-size:11px;color:#6f6580">Total <?= number_format($totalBaris, 0, ',', '.') ?> Jenis Barang</span>
                    </div>
                </div>
            </section>

            <!-- ===== FORMULIR ===== -->
            <section class="forms">

                <!-- PEMINDAHAN -->
                <form class="fcard" id="formPindah" action="<?= site_url('pemilik/persediaan/pindah') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="fhead">
                        <div class="t">
                            <span class="fico"><i class="fa-solid fa-right-left"></i></span>
                            <h3>Formulir Pemindahan Stok Antar-Lokasi</h3>
                        </div>
                        <span class="ftag">Tercatat<br>Resmi</span>
                    </div>
                    <p class="fdesc">Pindahkan barang dari gudang ke toko. Sistem akan mengurangi stok gudang dan menambahkan stok toko secara otomatis, lalu mencatat pemindahan tersebut ke riwayat persediaan.</p>

                    <div class="frow">
                        <div>
                            <label class="fl">PILIH BARANG</label>
                            <select class="fi" name="sku" id="pPilih" required>
                                <?php foreach ($persediaan as $p): ?>
                                    <?php $stokProdukSemuaToko = $stokSemuaToko[$p[8]] ?? []; ?>
                                    <option value="<?= esc($p[1]) ?>" data-toko="<?= (float) $p[4] ?>" data-gudang="<?= (float) $p[5] ?>" data-satuan="<?= esc($p[3]) ?>" data-stok="<?= esc(json_encode($stokProdukSemuaToko, JSON_UNESCAPED_UNICODE)) ?>"><?= esc($p[0]) ?> (<?= esc($p[1]) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <input type="hidden" name="id_toko_asal" id="pTokoAsal" value="<?= (int) ($idTokoTerpilih ?? 0) ?>">
                    <input type="hidden" name="id_toko_tujuan" id="pTokoTujuan" value="<?= (int) ($idTokoTerpilih ?? 0) ?>">

                    <div class="frow c2">
                        <div>
                            <label class="fl">LOKASI ASAL (STOK DIKURANGI)</label>
                            <input type="hidden" name="lokasi_asal" id="pAsal" value="gudang">
                            <div class="fi" style="background:#f0edfc;font-weight:700;color:var(--purple)">Gudang (Palet Cadangan)</div>
                            <div class="fnote">Stok gudang saat ini: <b id="pAsalStok">0</b></div>
                        </div>
                        <div>
                            <label class="fl">LOKASI TUJUAN (STOK DITAMBAH)</label>
                            <input type="hidden" name="lokasi_tujuan" id="pTujuan" value="toko">
                            <div class="fi" style="background:#e7f7f0;font-weight:700;color:#168e68">Toko (Rak Kasir Display)</div>
                            <div class="fnote">Stok toko saat ini: <b id="pTujuanStok">0</b></div>
                        </div>
                    </div>

                    <div class="frow c2" style="grid-template-columns:.8fr 1.2fr">
                        <div>
                            <label class="fl">JUMLAH PINDAH</label>
                            <div class="unit-box"><input class="fi num" type="number" name="jumlah" id="pJumlah" min="1" step="0.01" value="10"><span id="pSatuan">Karung</span></div>
                        </div>
                        <div>
                            <label class="fl">ALASAN PEMINDAHAN</label>
                            <select class="fi" name="alasan">
                                <option>Restock Pajangan Display Toko</option>
                                <option>Pengisian Stok Toko dari Gudang</option>
                                <option>Penataan Stok Gudang ke Toko</option>
                            </select>
                        </div>
                    </div>

                    <div class="preview-box">
                        <i class="fa-solid fa-calculator"></i>
                        <div class="txt"><b>Preview Kalkulasi Real-Time</b><br><span id="pPreview">-</span></div>
                        <span class="net">Selisih Netto: 0</span>
                    </div>

                    <button type="submit" class="big-btn"><i class="fa-regular fa-circle-check"></i> Konfirmasi & Catat Pemindahan</button>
                </form>

                <!-- PENYESUAIAN -->
                <form class="fcard" id="formSesuai" action="<?= site_url('pemilik/persediaan/sesuaikan') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="fhead">
                        <div class="t">
                            <span class="fico y"><i class="fa-solid fa-sliders"></i></span>
                            <h3>Formulir Penyesuaian Stok</h3>
                        </div>
                        <span class="ftag y">Audit Selisih &<br>Koreksi</span>
                    </div>
                    <p class="fdesc">Penyesuaian stok harus memiliki keterangan jelas dan nomor berita acara, bukan perubahan sepihak tanpa rekam jejak.</p>

                    <div class="frow c2" style="grid-template-columns:1.25fr 1fr">
                        <div>
                            <label class="fl">PILIH PRODUK</label>
                            <select class="fi" name="sku" id="sPilih">
                                <?php foreach ($persediaan as $p): ?>
                                    <?php $stokProdukSemuaToko = $stokSemuaToko[$p[8]] ?? []; ?>
                                    <option value="<?= esc($p[1]) ?>" data-toko="<?= (float) $p[4] ?>" data-gudang="<?= (float) $p[5] ?>" data-satuan="<?= esc($p[3]) ?>" data-stok="<?= esc(json_encode($stokProdukSemuaToko, JSON_UNESCAPED_UNICODE)) ?>"><?= esc($p[0]) ?> (<?= esc($p[1]) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" id="idTokoStok" name="id_toko" value="<?= (int) ($idTokoTerpilih ?? 0) ?>">
                        </div>
                        <div>
                            <label class="fl">LOKASI KOREKSI</label>
                            <select class="fi" name="lokasi" id="sLokasi">
                                <option value="toko">Toko (Rak Kasir)</option>
                                <option value="gudang">Gudang (Palet Cadangan)</option>
                            </select>
                            <div class="fnote">Tercatat sistem: <b id="sTercatat">0</b></div>
                        </div>
                    </div>

                    <div class="frow c2">
                        <div>
                            <label class="fl">JENIS PENYESUAIAN</label>
                            <div class="radios">
                                <label class="radio-opt sel"><input type="radio" name="jenis" value="kurang" checked><span><b>-</b>Pengurangan</span></label>
                                <label class="radio-opt"><input type="radio" name="jenis" value="tambah"><span><b>+</b>Penambahan</span></label>
                            </div>
                        </div>
                        <div>
                            <label class="fl">JUMLAH SELISIH</label>
                            <input class="fi num" type="number" name="selisih" min="0.01" step="0.01" value="1">
                        </div>
                    </div>

                    <div class="frow">
                        <div>
                            <label class="fl">ALASAN PENYESUAIAN</label>
                            <select class="fi" name="alasan">
                                <option>Kemasan Bocor / Rusak Tertusuk</option>
                                <option>Selisih Hitung Stok Opname</option>
                                <option>Barang Kedaluwarsa</option>
                                <option>Barang Hilang</option>
                                <option>Koreksi Salah Input</option>
                            </select>
                        </div>
                        <div>
                            <label class="fl">CATATAN KRONOLOGIS</label>
                            <input class="fi" type="text" name="catatan" maxlength="255" value="Bocor saat ditata di rak nomor 2, disisihkan untuk retur supplier.">
                        </div>
                    </div>

                    <button type="submit" class="big-btn orange"><i class="fa-regular fa-floppy-disk"></i> Simpan Penyesuaian & Rekam Riwayat</button>
                </form>
            </section>

            <!-- ===== RIWAYAT ===== -->
            <section class="panel" id="riwayat">
                <div class="rw-head">
                    <div>
                        <h2>Riwayat Pergerakan Stok (Audit Trail Terintegrasi)</h2>
                        <p>Log mutasi real-time mencatat setiap perubahan stok akibat Pembelian, Penjualan POS Kasir, Pemindahan Antarlokasi, dan Koreksi Selisih.</p>
                    </div>
                    <div class="rw-btns">
                        <a href="#" class="hbtn sm"><i class="fa-solid fa-filter"></i> Semua Aktivitas</a>
                        <button type="button" class="hbtn sm" id="btnCetakLog"><i class="fa-solid fa-file-pdf"></i> Cetak Log</button>
                    </div>
                </div>

                <div class="tw" style="border-left:0;border-right:0;border-radius:0">
                    <table>
                        <thead>
                            <tr>
                                <th class="l" style="padding-left:26px">WAKTU</th>
                                <th class="l">KODE & NAMA BARANG</th>
                                <th>JENIS<br>AKTIVITAS</th>
                                <th>ALUR<br>LOKASI</th>
                                <th>MASUK</th>
                                <th>KELUAR</th>
                                <th>SALDO<br>AKHIR</th>
                                <th>PETUGAS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($riwayat)): ?>
                                <tr><td colspan="8" style="padding:24px;text-align:center;color:#8b7d70">Belum ada riwayat mutasi stok untuk toko ini.</td></tr>
                            <?php else: ?>
                            <?php foreach ($riwayat as $w): ?>
                                <tr>
                                    <td class="mono" style="padding-left:26px"><?= esc($w[0]) ?></td>
                                    <td class="sku-n"><b><?= esc($w[1]) ?></b> <?= esc($w[2]) ?></td>
                                    <td><span class="p-pill <?= esc($w[4]) ?>"><?= esc($w[3]) ?></span></td>
                                    <td style="font-size:11px"><?= esc($w[5]) ?></td>
                                    <td><?php if ($w[6] !== '-'): ?><span class="inn"><?= esc($w[6]) ?></span><?php else: ?>-<?php endif; ?></td>
                                    <td><?php if ($w[7] !== '-'): ?><span class="out"><?= esc($w[7]) ?></span><?php else: ?>-<?php endif; ?></td>
                                    <td style="font-size:11px"><?= esc($w[8]) ?></td>
                                    <td><span class="petugas"><?= esc($w[9]) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const $ = (id) => document.getElementById(id);

            // ===== FILTER TABEL PERSEDIAAN =====
            const rows = Array.from(document.querySelectorAll('#tbStok tr'));
            let lokasi = 'semua';

            function terapkanFilter() {
                const q = $('cariStok').value.trim().toLowerCase();
                const kat = $('fKategori').value;
                const st = $('fStatus').value;
                rows.forEach(function(tr) {
                    let ok = true;
                    if (q && !tr.dataset.cari.includes(q)) ok = false;
                    if (kat && tr.dataset.kat !== kat) ok = false;
                    if (st && tr.dataset.status !== st) ok = false;
                    if (lokasi === 'toko' && parseFloat(tr.dataset.toko) <= 0) ok = false;
                    if (lokasi === 'gudang' && parseFloat(tr.dataset.gudang) <= 0) ok = false;
                    tr.classList.toggle('hidden', !ok);
                });
            }
            $('cariStok').addEventListener('input', terapkanFilter);
            $('fKategori').addEventListener('change', terapkanFilter);
            $('fStatus').addEventListener('change', terapkanFilter);
            $('fReset').addEventListener('click', function() {
                $('cariStok').value = '';
                $('fKategori').value = '';
                $('fStatus').value = '';
                lokasi = 'semua';
                document.querySelectorAll('#locTabs button').forEach(function(b) {
                    b.classList.toggle('on', b.dataset.loc === 'semua');
                });
                terapkanFilter();
            });
            document.querySelectorAll('#locTabs button').forEach(function(b) {
                b.addEventListener('click', function() {
                    lokasi = b.dataset.loc;
                    document.querySelectorAll('#locTabs button').forEach(function(x) {
                        x.classList.toggle('on', x === b);
                    });
                    terapkanFilter();
                });
            });

            // ===== FORM PEMINDAHAN =====
            const fmt = (n) => Number(n).toLocaleString('id-ID', {
                maximumFractionDigits: 2
            });

            function stokDari(sel, lok, idToko) {
                const o = sel.options[sel.selectedIndex];
                let matrix = {};
                try { matrix = JSON.parse(o.dataset.stok || '{}'); } catch (e) {}
                const tokoId = String(idToko || $('pTokoAsal').value);
                if (matrix[tokoId] && matrix[tokoId][lok] !== undefined) {
                    return parseFloat(matrix[tokoId][lok]) || 0;
                }
                return parseFloat(o.dataset[lok]) || 0;
            }

            function hitungPindah() {
                const sel = $('pPilih');
                const asal = $('pAsal').value;
                const tujuan = $('pTujuan').value;
                const jml = parseFloat($('pJumlah').value) || 0;
                const sA = stokDari(sel, asal);
                const sT = stokDari(sel, tujuan);
                const satuan = sel.options[sel.selectedIndex].dataset.satuan;
                $('pSatuan').textContent = satuan;
                $('pAsalStok').textContent = fmt(sA) + ' ' + satuan;
                $('pTujuanStok').textContent = fmt(sT) + ' ' + satuan;
                const nama = {
                    gudang: 'Gudang',
                    toko: 'Toko'
                };
                if (asal === tujuan) {
                    $('pPreview').textContent = 'Lokasi asal dan tujuan tidak boleh sama.';
                } else {
                    $('pPreview').innerHTML = nama[asal] + ': <b>' + fmt(sA) + ' → ' + fmt(sA - jml) + '</b> • ' + nama[tujuan] + ': <b>' + fmt(sT) + ' → ' + fmt(sT + jml) + '</b>';
                }
            }
            ['pPilih', 'pJumlah'].forEach(function(id) {
                $(id).addEventListener('input', hitungPindah);
                $(id).addEventListener('change', hitungPindah);
            });

            $('formPindah').addEventListener('submit', function(e) {
                const sel = $('pPilih');
                const jml = parseFloat($('pJumlah').value) || 0;
                if (jml <= 0 || jml > stokDari(sel, $('pAsal').value, $('pTokoAsal').value)) {
                    e.preventDefault();
                    alert('Jumlah pindah harus lebih dari 0 dan tidak melebihi stok lokasi asal.');
                }
            });

            // ===== FORM PENYESUAIAN =====
            function hitungSesuai() {
                const sel = $('sPilih');
                const satuan = sel.options[sel.selectedIndex].dataset.satuan;
                $('sTercatat').textContent = fmt(stokDari(sel, $('sLokasi').value, $('idTokoStok') ? $('idTokoStok').value : 1)) + ' ' + satuan;
            }
            $('sPilih').addEventListener('change', hitungSesuai);
            $('sLokasi').addEventListener('change', hitungSesuai);
            document.querySelectorAll('#formSesuai [name="jenis"]').forEach(function(r) {
                r.addEventListener('change', function() {
                    document.querySelectorAll('#formSesuai .radio-opt').forEach(function(o) {
                        o.classList.toggle('sel', o.querySelector('input').checked);
                    });
                });
            });

            // Tombol aksi baris -> isi produk di formulir
            document.querySelectorAll('[data-pindah]').forEach(function(a) {
                a.addEventListener('click', function() {
                    $('pPilih').value = a.dataset.pindah;
                    hitungPindah();
                });
            });
            document.querySelectorAll('[data-sesuai]').forEach(function(a) {
                a.addEventListener('click', function() {
                    $('sPilih').value = a.dataset.sesuai;
                    hitungSesuai();
                });
            });

            hitungPindah();
            hitungSesuai();
        });
    </script>

    <!-- ===== MODAL PRATINJAU PDF ===== -->
    <div class="pdf-modal" id="pdfModal">
        <div class="pdf-box">
            <div class="pdf-bar">
                <h3><i class="fa-regular fa-file-pdf"></i> Pratinjau Laporan Stok (PDF)</h3>
                <div class="btns">
                    <button type="button" class="hbtn gold" id="pdfSimpan"><i class="fa-solid fa-download"></i> Simpan PDF</button>
                    <button type="button" class="hbtn" id="pdfCetak"><i class="fa-solid fa-print"></i> Cetak</button>
                    <button type="button" class="hbtn" id="pdfTutup"><i class="fa-solid fa-xmark"></i> Tutup</button>
                </div>
            </div>
            <div class="pdf-loading" id="pdfLoading">Menyiapkan dokumen PDF...</div>
            <iframe class="pdf-frame hidden" id="pdfFrame" title="Pratinjau PDF"></iframe>
        </div>
    </div>

    <?php
    // Data untuk PDF (status dihitung di server, sama dengan tabel)
    $dataEkspor = [];
    foreach ($persediaan as $i => $p) {
        [$stLabel] = statusStok($p[4], $p[5], $p[6]);
        $dataEkspor[] = [
            'idx' => $i,
            'sku' => $p[1],
            'nama' => $p[0],
            'kategori' => $p[2],
            'satuan' => $p[3],
            'toko' => $p[4],
            'gudang' => $p[5],
            'total' => $p[4] + $p[5],
            'min' => $p[6],
            'status' => $stLabel
        ];
    }
    ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const DATA = <?= json_encode($dataEkspor, JSON_UNESCAPED_UNICODE) ?>;
            const RINGKASAN = <?= json_encode($ringkasan, JSON_UNESCAPED_UNICODE) ?>;
            const modal = document.getElementById('pdfModal');
            const frame = document.getElementById('pdfFrame');
            const loading = document.getElementById('pdfLoading');
            let pdfDoc = null,
                pdfUrl = null,
                pdfName = 'Laporan_Persediaan_' + new Date().toISOString().slice(0, 10) + '.pdf';

            function tanggalSekarang() {
                return new Date().toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                }) + ' ' + new Date().toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }

            function barisTerlihat() {
                // Ekspor mengikuti filter/tab yang sedang aktif di tabel
                const tampil = new Set();
                document.querySelectorAll('#tbStok tr').forEach(function(tr) {
                    if (!tr.classList.contains('hidden')) tampil.add(parseInt(tr.dataset.idx, 10));
                });
                return DATA.filter(function(d) {
                    return tampil.has(d.idx);
                });
            }

            function buatPdf() {
                const {
                    jsPDF
                } = window.jspdf;
                const doc = new jsPDF({
                    orientation: 'landscape',
                    unit: 'pt',
                    format: 'a4'
                });
                const W = doc.internal.pageSize.getWidth();
                const rows = barisTerlihat();

                // Header
                doc.setFillColor(48, 33, 111);
                doc.rect(0, 0, W, 70, 'F');
                doc.setTextColor(255, 255, 255);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(18);
                doc.text('GROSIR BU DEWI', 40, 33);
                doc.setFontSize(10);
                doc.setFont('helvetica', 'normal');
                doc.setTextColor(244, 211, 79);
                doc.text('LAPORAN DATA PERSEDIAAN BARANG', 40, 52);
                doc.setTextColor(255, 255, 255);
                doc.text('Dicetak: ' + tanggalSekarang(), W - 40, 33, {
                    align: 'right'
                });
                doc.text('Oleh: Bu Dewi (Pemilik)', W - 40, 52, {
                    align: 'right'
                });

                // Ringkasan
                doc.setTextColor(48, 33, 111);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(11);
                doc.text('Ringkasan Persediaan', 40, 98);
                doc.autoTable({
                    startY: 106,
                    theme: 'grid',
                    head: [
                        ['Total Jenis Barang', 'Stok Toko (Unit/Kg)', 'Stok Gudang (Sak/Dus)', 'Barang Menipis', 'Nilai Total Persediaan']
                    ],
                    body: [
                        [RINGKASAN.total_sku + ' Jenis Barang', RINGKASAN.stok_toko, RINGKASAN.stok_gudang, RINGKASAN.menipis + ' Barang', 'Rp ' + RINGKASAN.nilai]
                    ],
                    styles: {
                        fontSize: 9,
                        halign: 'center',
                        cellPadding: 6
                    },
                    headStyles: {
                        fillColor: [250, 246, 241],
                        textColor: [48, 42, 41]
                    },
                    margin: {
                        left: 40,
                        right: 40
                    }
                });

                // Tabel utama
                const y = doc.lastAutoTable.finalY + 22;
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(11);
                doc.setTextColor(48, 33, 111);
                doc.text('Daftar Persediaan (' + rows.length + ' produk)', 40, y);

                doc.autoTable({
                    startY: y + 8,
                    theme: 'striped',
                    head: [
                        ['No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Toko', 'Stok Gudang', 'Total', 'Batas Min', 'Status']
                    ],
                    body: rows.map(function(d, n) {
                        return [n + 1, d.sku, d.nama, d.kategori, d.satuan, d.toko, d.gudang, d.total, d.min, d.status];
                    }),
                    styles: {
                        fontSize: 9,
                        cellPadding: 5,
                        valign: 'middle'
                    },
                    headStyles: {
                        fillColor: [48, 33, 111],
                        textColor: 255,
                        halign: 'center'
                    },
                    columnStyles: {
                        0: {
                            halign: 'center',
                            cellWidth: 28
                        },
                        1: {
                            cellWidth: 50
                        },
                        5: {
                            halign: 'center'
                        },
                        6: {
                            halign: 'center'
                        },
                        7: {
                            halign: 'center',
                            fontStyle: 'bold'
                        },
                        8: {
                            halign: 'center'
                        },
                        9: {
                            halign: 'center',
                            fontStyle: 'bold'
                        }
                    },
                    didParseCell: function(h) {
                        if (h.section === 'body' && h.column.index === 9) {
                            const s = h.cell.raw;
                            if (s === 'Aman') h.cell.styles.textColor = [22, 142, 104];
                            else if (s === 'Menipis') h.cell.styles.textColor = [160, 120, 0];
                            else h.cell.styles.textColor = [196, 55, 45];
                        }
                    },
                    margin: {
                        left: 40,
                        right: 40,
                        bottom: 40
                    }
                });

                // Footer nomor halaman
                const total = doc.getNumberOfPages();
                const H = doc.internal.pageSize.getHeight();
                for (let i = 1; i <= total; i++) {
                    doc.setPage(i);
                    doc.setFont('helvetica', 'normal');
                    doc.setFontSize(8);
                    doc.setTextColor(120, 110, 130);
                    doc.text('Grosir Bu Dewi - Laporan Persediaan Barang', 40, H - 20);
                    doc.text('Halaman ' + i + ' dari ' + total, W - 40, H - 20, {
                        align: 'right'
                    });
                }
                return doc;
            }

            function tutup() {
                modal.classList.remove('show');
                frame.classList.add('hidden');
                frame.removeAttribute('src');
                if (pdfUrl) {
                    URL.revokeObjectURL(pdfUrl);
                    pdfUrl = null;
                }
            }

            document.getElementById('btnEkspor').addEventListener('click', function() {
                if (!window.jspdf || !window.jspdf.jsPDF) {
                    alert('Library PDF gagal dimuat. Periksa koneksi internet lalu coba lagi.');
                    return;
                }
                modal.classList.add('show');
                loading.classList.remove('hidden');
                frame.classList.add('hidden');
                setTimeout(function() {
                    try {
                        pdfDoc = buatPdf();
                        const d = new Date();
                        pdfName = 'persediaan-barang-' + d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') + '.pdf';
                        pdfUrl = URL.createObjectURL(pdfDoc.output('blob'));
                        frame.src = pdfUrl;
                        loading.classList.add('hidden');
                        frame.classList.remove('hidden');
                    } catch (err) {
                        loading.textContent = 'Gagal membuat PDF: ' + err.message;
                    }
                }, 50);
            });

            document.getElementById('pdfSimpan').addEventListener('click', function() {
                if (pdfDoc) pdfDoc.save(pdfName);
            });
            document.getElementById('pdfCetak').addEventListener('click', function() {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } catch (e) {
                    if (pdfDoc) pdfDoc.save(pdfName);
                }
            });
            document.getElementById('pdfTutup').addEventListener('click', tutup);
            modal.addEventListener('click', function(e) {
                if (e.target === modal) tutup();
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('show')) tutup();
            });
        });
    </script>


    <script>
    // ===== CETAK PDF RIWAYAT PERGERAKAN STOK =====
    document.addEventListener('DOMContentLoaded', function () {
        const tombolCetakLog = document.getElementById('btnCetakLog');
        if (!tombolCetakLog) return;

        const DATA_LOG = <?= json_encode(array_values($riwayat), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        const ID_TOKO_LOG = <?= (int) ($idTokoTerpilih ?? 0) ?>;

        function formatTanggalLog() {
            return new Date().toLocaleString('id-ID', {
                day: '2-digit', month: 'long', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });
        }

        function buatLaporanLog() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert('Library PDF belum berhasil dimuat. Periksa koneksi internet lalu coba lagi.');
                return;
            }

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'landscape',
                unit: 'pt',
                format: 'a4'
            });

            const lebar = doc.internal.pageSize.getWidth();
            const tinggi = doc.internal.pageSize.getHeight();
            const tanggalCetak = formatTanggalLog();
            const namaFile = 'Laporan_Riwayat_Pergerakan_Stok_' +
                new Date().toISOString().slice(0, 10) + '.pdf';

            doc.setFillColor(48, 33, 111);
            doc.rect(0, 0, lebar, 92, 'F');
            doc.setTextColor(255, 255, 255);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(20);
            doc.text('GROSIR BU DEWI', 38, 34);
            doc.setFontSize(12);
            doc.text('LAPORAN RIWAYAT PERGERAKAN STOK', 38, 57);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(9);
            doc.text('Dokumen audit mutasi persediaan barang', 38, 74);

            doc.setTextColor(48, 40, 75);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(10);
            doc.text('Informasi Laporan', 38, 119);

            doc.setFont('helvetica', 'normal');
            doc.setFontSize(9);
            doc.text('Lokasi toko: ' + (ID_TOKO_LOG > 0 ? 'Toko ID ' + ID_TOKO_LOG : 'Seluruh toko'), 38, 138);
            doc.text('Tanggal cetak: ' + tanggalCetak, 38, 154);
            doc.text('Jumlah catatan: ' + DATA_LOG.length + ' aktivitas', 38, 170);

            const baris = DATA_LOG.map(function (w) {
                return [
                    w[0] ?? '-',
                    String((w[1] ?? '-') + ' ' + (w[2] ?? '-')).trim(),
                    w[3] ?? '-',
                    w[5] ?? '-',
                    w[6] ?? '-',
                    w[7] ?? '-',
                    w[8] ?? '-',
                    w[9] ?? '-'
                ];
            });

            if (typeof doc.autoTable !== 'function') {
                alert('Komponen tabel PDF belum berhasil dimuat. Muat ulang halaman lalu coba lagi.');
                return;
            }

            doc.autoTable({
                startY: 188,
                head: [[
                    'WAKTU',
                    'KODE DAN NAMA BARANG',
                    'JENIS AKTIVITAS',
                    'ALUR LOKASI',
                    'MASUK',
                    'KELUAR',
                    'SALDO AKHIR',
                    'PETUGAS'
                ]],
                body: baris.length ? baris : [['-', 'Belum ada riwayat mutasi stok', '-', '-', '-', '-', '-', '-']],
                theme: 'grid',
                margin: { left: 38, right: 38, bottom: 48 },
                styles: {
                    font: 'helvetica',
                    fontSize: 8,
                    cellPadding: 6,
                    textColor: [55, 48, 70],
                    lineColor: [230, 222, 213],
                    lineWidth: 0.5,
                    overflow: 'linebreak',
                    valign: 'middle'
                },
                headStyles: {
                    fillColor: [48, 33, 111],
                    textColor: [255, 255, 255],
                    fontStyle: 'bold',
                    halign: 'center'
                },
                alternateRowStyles: {
                    fillColor: [250, 247, 242]
                },
                columnStyles: {
                    0: { cellWidth: 88 },
                    1: { cellWidth: 125 },
                    2: { cellWidth: 88 },
                    3: { cellWidth: 65 },
                    4: { cellWidth: 48, halign: 'right' },
                    5: { cellWidth: 48, halign: 'right' },
                    6: { cellWidth: 65, halign: 'right' },
                    7: { cellWidth: 95 }
                },
                didDrawPage: function () {
                    const halaman = doc.internal.getNumberOfPages();
                    doc.setDrawColor(220, 212, 203);
                    doc.line(38, tinggi - 34, lebar - 38, tinggi - 34);
                    doc.setFont('helvetica', 'normal');
                    doc.setFontSize(8);
                    doc.setTextColor(120, 110, 125);
                    doc.text('Grosir Bu Dewi | Dokumen riwayat pergerakan stok', 38, tinggi - 19);
                    doc.text('Halaman ' + halaman, lebar - 38, tinggi - 19, { align: 'right' });
                }
            });

            doc.save(namaFile);
        }

        tombolCetakLog.addEventListener('click', buatLaporanLog);
    });
    </script>

</body>

</html>