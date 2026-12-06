<?php
// ===== DATA DARI CONTROLLER (tetap seperti kode asli) =====
$kategori = $kategori ?? [];
$statistik = $statistik ?? [
    'total' => 0,
    'aktif' => 0,
    'tidak_aktif' => 0,
    'jumlah_produk' => 0
];

$warnaStatus = static function ($status) {
    return in_array(strtolower((string) $status), ['1', 't', 'true'], true);
};

// ===== HALAMAN AKTIF: menandai menu sidebar =====
// ===== DATA MENU SIDEBAR (sama persis dengan dashboard) =====
// Format: [label, ikon, url, badge teks, kelas badge]
$namaUser = session()->get('nama_lengkap') ?? 'Bu Dewi';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kategori Barang - Grosir Bu Dewi</title>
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
            --red: #df5148
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #fff9f4;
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
            gap: 20px;
            font-size: 11px
        }

        .crumb {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #7a6f86;
            white-space: nowrap
        }

        .crumb b {
            color: var(--purple)
        }

        .crumb .fa-chevron-right {
            font-size: 8px;
            color: #b9aebd
        }

        .search-top {
            flex: 1;
            max-width: 600px;
            padding: 11px 16px;
            border: 1px solid #e6d0b0;
            background: #fbf1e3;
            border-radius: 10px;
            font-size: 11px;
            color: var(--ink);
            outline: none
        }

        .search-wrap {
            position: relative;
            flex: 1;
            max-width: 600px
        }

        .search-wrap i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #8f7f6e
        }

        .search-wrap input {
            width: 100%;
            padding-left: 42px
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px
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
            padding-left: 16px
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
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 24px
        }

        .page-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            margin-bottom: 8px;
            color: #2a1c63
        }

        .page-heading p {
            color: #5e5664;
            line-height: 1.7;
            max-width: 700px;
            font-size: 13px
        }

        .master-badge {
            background: #fbdf7a;
            color: #6b5200;
            border-radius: 20px;
            padding: 4px 10px;
            font-size: 10px;
            font-weight: 700;
            margin-left: 8px;
            vertical-align: middle;
            font-family: 'DM Sans'
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 12px 18px;
            border: 0;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap
        }

        .btn-primary {
            background: var(--purple);
            color: #fff
        }

        .btn-primary:hover {
            background: #4b3590
        }

        .btn-light {
            background: #f3e8dd;
            color: var(--purple)
        }

        .alert {
            padding: 12px 15px;
            border-radius: 9px;
            margin-bottom: 15px
        }

        .alert-success {
            background: #e5f8ef;
            color: #12845d
        }

        .alert-error {
            background: #fff0ee;
            color: #bd3029
        }

        /* ===== KARTU STATISTIK ===== */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
            align-items: start
        }

        .stat-card {
            background: #fff;
            border: 1px solid #f0e8e0;
            border-radius: 14px;
            padding: 16px
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px
        }

        .stat-label {
            font-size: 10px;
            font-weight: 700;
            color: #5e5664;
            letter-spacing: 1px;
            line-height: 1.6;
            padding-top: 2px
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-size: 20px;
            flex-shrink: 0
        }

        .i-purple {
            background: #e9e4ff;
            color: #5a49b0
        }

        .i-green {
            background: #e3f8ef;
            color: #12a074
        }

        .i-gray {
            background: #efe5dc;
            color: #4a3d46
        }

        .i-yellow {
            background: #fbd84e;
            color: #3e3300
        }

        .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 700;
            color: #7a6a5a;
            margin-top: 2px
        }

        .stat-number small {
            font-family: 'DM Sans';
            font-size: 15px;
            font-weight: 700;
            color: var(--ink);
            margin-left: 4px
        }

        .stat-description {
            font-size: 12px;
            color: #5e5664;
            margin-top: 8px;
            display: flex;
            gap: 8px;
            align-items: flex-start;
            line-height: 1.5
        }

        .stat-description i {
            margin-top: 3px;
            font-size: 11px
        }

        .stat-bottom {
            background: #fbf1e7;
            border-radius: 8px;
            padding: 10px 12px;
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 10px;
            letter-spacing: .5px;
            color: #4a3d46
        }

        .stat-bottom span {
            font-weight: 700;
            max-width: 90px
        }

        .stat-bottom strong {
            color: var(--purple);
            text-align: left;
            max-width: 100px
        }

        /* ===== TABEL ===== */
        .table-card {
            background: #fff;
            border: 1px solid #f0e8e0;
            border-radius: 14px;
            overflow: hidden
        }

        .filter-bar {
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap
        }

        .f-search {
            flex: 1;
            min-width: 220px;
            position: relative
        }

        .f-search i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #8f7f6e
        }

        .f-search input {
            width: 100%;
            padding: 13px 14px 13px 42px;
            border: 1px solid #f0e5db;
            border-radius: 9px;
            background: #fcf1e3;
            color: var(--ink);
            font-size: 12px;
            outline: none
        }

        .filter-bar select {
            padding: 13px 34px 13px 15px;
            border: 1px solid #f0e5db;
            border-radius: 9px;
            background-color: #fff;
            color: var(--ink);
            font-size: 12px;
            outline: none;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%23999' fill='none' stroke-width='1.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 13px center
        }

        .filter-bar .btn-light {
            padding: 11px 14px;
            font-size: 11px;
            background: #efe5dc
        }

        .showing {
            font-size: 12px;
            color: #4a3d46;
            max-width: 130px;
            line-height: 1.4
        }

        .showing b {
            color: var(--ink)
        }

        .table-wrap {
            overflow-x: auto
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 980px
        }

        thead {
            background: #fbf1e7
        }

        th {
            padding: 18px 12px;
            text-align: left;
            font-size: 10px;
            color: #3a2f45;
            letter-spacing: 1px;
            font-weight: 700
        }

        td {
            padding: 18px 12px;
            border-bottom: 1px solid #f0e6dd;
            font-size: 12px;
            color: #4a3d46;
            vertical-align: middle
        }

        tbody tr:hover {
            background: #fffcf8
        }

        .code {
            background: #ebe6ff;
            color: var(--purple);
            padding: 6px 9px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            font-family: 'Courier New', monospace
        }

        .category-name {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 190px
        }

        .category-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #f3e8dd;
            display: grid;
            place-items: center;
            color: #4a3d46;
            font-size: 16px;
            flex-shrink: 0
        }

        .category-name strong {
            display: block;
            color: var(--purple);
            font-size: 15px
        }

        .category-name small {
            display: block;
            color: #4a3d46;
            font-size: 10px;
            margin-top: 4px;
            letter-spacing: .8px;
            font-weight: 700
        }

        .desc-cell {
            max-width: 260px;
            line-height: 1.7
        }

        .product-count {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #fbe48a;
            color: #3e3300;
            border-radius: 20px;
            padding: 9px 12px;
            font-weight: 700;
            font-size: 11px;
            line-height: 1.3;
            text-align: center
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .5px
        }

        .status.active {
            background: #d5f8e8;
            color: #07865a
        }

        .status.inactive {
            background: #eee9e5;
            color: #756d70
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 14px
        }

        .actions form {
            margin: 0
        }

        .action {
            border: 0;
            background: transparent;
            width: 24px;
            height: 24px;
            font-size: 15px;
            cursor: pointer;
            display: grid;
            place-items: center;
            color: var(--purple)
        }

        .action.edit {
            color: #7a6200
        }

        .action.delete {
            color: #c4372d
        }

        .action:hover {
            opacity: .65
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #8e7b6c
        }

        .table-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 24px;
            font-size: 12px;
            color: #4a3d46;
            flex-wrap: wrap
        }

        .tf-left {
            display: flex;
            align-items: center;
            gap: 16px
        }

        .tf-left .sep {
            width: 1px;
            height: 18px;
            background: #e6dccf
        }

        .tf-left select {
            padding: 8px 12px;
            border: 0;
            border-radius: 7px;
            background: #fcf1e3;
            color: var(--ink);
            font-size: 12px
        }

        .pager {
            display: flex;
            gap: 8px;
            align-items: center
        }

        .pager span {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
            background: #faf5ef;
            color: #a89a88
        }

        .pager span.on {
            background: var(--purple);
            color: #fff;
            padding: 8px 13px
        }

        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: #1c123c99;
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 18px
        }

        .modal.show {
            display: flex
        }

        .modal-card {
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            background: #fff;
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 15px 50px #0003
        }

        .modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px
        }

        .modal-head h2 {
            font-family: 'Playfair Display', serif;
            color: var(--purple);
            font-size: 22px
        }

        .close {
            border: 0;
            background: #f5eee8;
            border-radius: 8px;
            width: 34px;
            height: 34px;
            font-size: 20px;
            cursor: pointer
        }

        .form-group {
            margin-bottom: 15px
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--purple);
            margin-bottom: 7px
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #eaded1;
            background: #fffaf5;
            border-radius: 8px;
            outline: none;
            font-size: 13px
        }

        .form-group textarea {
            min-height: 90px;
            resize: vertical
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            margin-top: 20px
        }

        .detail-row {
            padding: 13px 0;
            border-bottom: 1px solid #eee3d9
        }

        .detail-row small {
            display: block;
            color: #8a8190;
            margin-bottom: 5px
        }

        .detail-row strong {
            color: var(--purple)
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }
        }

        @media(max-width:900px) {
            .sidebar {
                width: 210px
            }

            .main {
                margin-left: 210px
            }

            .search-wrap {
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

            .stats {
                grid-template-columns: 1fr
            }

            .page-heading {
                flex-direction: column
            }

            .topbar {
                padding: 0 12px
            }
        }
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/kategori']) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> &nbsp;Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Kategori Barang</b>
            </div>

            <div class="search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input class="search-top" type="text" placeholder="Cari nama barang atau kategori..." id="pencarianGlobal">
            </div>

            <div class="topbar-right">
                <div class="bell"><i class="fa-regular fa-bell"></i><span class="dot-r"></span></div>
                <div class="who">
                    <img src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>" alt="<?= esc($namaUser) ?>" onerror="this.style.visibility='hidden'">
                    <div><b><?= esc($namaUser) ?></b><small>Pemilik</small></div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
            </div>
        </header>

        <div class="content">

            <!-- ===== JUDUL ===== -->
            <div class="page-heading">
                <div>
                    <h1>Kategori Barang</h1>
                    <p>Atur kelompok barang agar lebih mudah dicari dan dicatat saat penjualan.</p>
                </div>

                <a href="<?= site_url('pemilik/kategori/tambah') ?>" class="btn btn-primary">
                    <i class="fa-regular fa-plus"></i> Tambah Kategori
                </a>
            </div>

            <?php if ($pesan = session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check"></i> <?= esc($pesan) ?></div>
            <?php endif; ?>

            <?php if ($pesan = session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= esc($pesan) ?></div>
            <?php endif; ?>

            <!-- ===== KARTU STATISTIK ===== -->
            <section class="stats">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">JUMLAH KATEGORI</div>
                        <div class="stat-icon i-purple"><i class="fa-solid fa-table-cells-large"></i></div>
                    </div>
                    <div class="stat-number"><?= number_format($statistik['total']) ?> <small>Kategori</small></div>
                    <div class="stat-description"><i class="fa-solid fa-circle" style="font-size:5px;color:var(--purple)"></i> Jumlah kategori yang sudah dibuat</div>
                    <div class="stat-bottom"><span>Kategori digunakan</span><strong><?= (int) $statistik['aktif'] ?> / <?= (int) $statistik['total'] ?> Kelompok</strong></div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">KATEGORI DIGUNAKAN</div>
                        <div class="stat-icon i-green"><i class="fa-solid fa-certificate"></i></div>
                    </div>
                    <div class="stat-number"><?= number_format($statistik['aktif']) ?> <small>Kategori</small></div>
                    <div class="stat-description"><i class="fa-regular fa-circle-check" style="color:#12a074"></i> Bisa dipilih saat penjualan</div>
                    <div class="stat-bottom"><span>Kegunaan</span><strong>Bisa digunakan</strong></div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">KATEGORI TIDAK DIGUNAKAN</div>
                        <div class="stat-icon i-gray"><i class="fa-solid fa-ban"></i></div>
                    </div>
                    <div class="stat-number"><?= number_format($statistik['tidak_aktif']) ?> <small>Kategori</small></div>
                    <div class="stat-description"><i class="fa-regular fa-circle-pause" style="color:#756d70"></i> Tidak digunakan saat ini</div>
                    <div class="stat-bottom"><span>Kategori tidak digunakan</span><strong><?= (int) $statistik['tidak_aktif'] ?> Tidak ditampilkan</strong></div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">JUMLAH SELURUH BARANG</div>
                        <div class="stat-icon i-yellow"><i class="fa-regular fa-clone"></i></div>
                    </div>
                    <div class="stat-number" style="color:#7a6200"><?= number_format($statistik['jumlah_produk']) ?> <small>Barang</small></div>
                    <div class="stat-description"><i class="fa-regular fa-clipboard" style="color:#7a6200"></i> Dikelompokkan dalam <?= (int) $statistik['total'] ?> kategori</div>
                    <div class="stat-bottom">
                        <span>Rata-rata barang per kategori</span>
                        <strong><?= $statistik['total'] > 0 ? number_format($statistik['jumlah_produk'] / $statistik['total'], 0) : 0 ?> barang / kategori</strong>
                    </div>
                </div>
            </section>

            <!-- ===== TABEL KATEGORI ===== -->
            <section class="table-card">
                <div class="filter-bar">
                    <div class="f-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="searchKategori" placeholder="Cari nama atau kode kategori, misalnya Sembako...">
                    </div>

                    <select id="filterStatus">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Tidak Digunakan</option>
                    </select>

                    <select id="filterJumlah">
                        <option value="">Semua Jumlah Barang</option>
                        <option value="ada">Ada Barang</option>
                        <option value="kosong">Belum Ada Barang</option>
                    </select>

                    <button type="button" class="btn btn-light" id="resetFilter"><i class="fa-solid fa-rotate-right"></i> Atur Ulang</button>
                    <span class="showing" id="showingInfo">Menampilkan <b><?= count($kategori) ?></b> dari <b><?= count($kategori) ?></b> kategori</span>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>NO</th>
                                <th>KODE<br>KATEGORI</th>
                                <th>NAMA KATEGORI</th>
                                <th>KETERANGAN</th>
                                <th style="text-align:center">JUMLAH<br>BARANG</th>
                                <th>STATUS</th>
                                <th>TANGGAL<br>DITAMBAHKAN</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>

                        <tbody id="kategoriTable">
                            <?php foreach ($kategori as $i => $item): ?>
                                <?php
                                $id = (int) $item['id_kategori'];
                                $nama = $item['nama_kategori'] ?? '';
                                $deskripsi = $item['deskripsi'] ?? '';
                                $jumlah = (int) ($item['jumlah_produk'] ?? 0);
                                $aktif = $warnaStatus($item['status_aktif'] ?? false);
                                $kode = 'KTG' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
                                $tanggal = !empty($item['created_at'])
                                    ? date('d M Y', strtotime($item['created_at']))
                                    : '-';
                                // Subjudul di bawah nama kategori; pakai kolom 'subjudul' bila ada, jika tidak tampilkan kode
                                $subjudul = trim((string) ($item['subjudul'] ?? '')) ?: $kode;

                                // Ikon FontAwesome sesuai nama kategori
                                $ikon = 'fa-box';
                                if (stripos($nama, 'sembako') !== false) $ikon = 'fa-basket-shopping';
                                elseif (stripos($nama, 'buah') !== false) $ikon = 'fa-apple-whole';
                                elseif (stripos($nama, 'sayur') !== false) $ikon = 'fa-leaf';
                                elseif (stripos($nama, 'jajan') !== false) $ikon = 'fa-cookie-bite';
                                elseif (stripos($nama, 'minuman') !== false) $ikon = 'fa-mug-hot';
                                elseif (stripos($nama, 'rumah') !== false) $ikon = 'fa-broom';
                                ?>
                                <tr class="kategori-row"
                                    data-search="<?= esc(strtolower($kode . ' ' . $nama . ' ' . $deskripsi)) ?>"
                                    data-status="<?= $aktif ? 'aktif' : 'nonaktif' ?>"
                                    data-jumlah="<?= $jumlah > 0 ? 'ada' : 'kosong' ?>">

                                    <td><?= $i + 1 ?></td>
                                    <td><span class="code"><?= esc($kode) ?></span></td>
                                    <td>
                                        <div class="category-name">
                                            <div class="category-icon"><i class="fa-solid <?= $ikon ?>"></i></div>
                                            <div>
                                                <strong><?= esc($nama) ?></strong>
                                                <small><?= esc($subjudul) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="desc-cell"><?= esc($deskripsi ?: '-') ?></td>
                                    <td style="text-align:center">
                                        <a href="<?= site_url('pemilik/produk?kategori=' . $id) ?>" class="product-count" title="Lihat barang dalam kategori ini">
                                            <span><?= $jumlah ?><br>Barang</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="status <?= $aktif ? 'active' : 'inactive' ?>">
                                            <?= $aktif ? '● AKTIF' : '● TIDAK AKTIF' ?>
                                        </span>
                                    </td>
                                    <td><?= esc($tanggal) ?></td>
                                    <td>
                                        <div class="actions">
                                            <button type="button" class="action" title="Lihat Kategori"
                                                onclick='lihatDetail(<?= json_encode([
                                                                            "kode" => $kode,
                                                                            "nama" => $nama,
                                                                            "deskripsi" => $deskripsi,
                                                                            "jumlah" => $jumlah,
                                                                            "status" => $aktif ? "Digunakan" : "Tidak Digunakan",
                                                                            "tanggal" => $tanggal
                                                                        ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'>
                                                <i class="fa-regular fa-eye"></i>
                                            </button>

                                            <a href="<?= site_url('pemilik/kategori/edit/' . $id) ?>"
                                                class="action edit"
                                                title="Ubah Kategori">
                                                <i class="fa-solid fa-pencil"></i>
                                            </a>

                                            <form action="<?= site_url('pemilik/kategori/hapus/' . $id) ?>" method="post"
                                                onsubmit="return confirm('Apakah Ibu yakin ingin menghapus kategori ini?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="action delete" title="Hapus Kategori"><i class="fa-regular fa-trash-can"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($kategori)): ?>
                                <tr id="barisKosong">
                                    <td colspan="8" class="empty">Belum ada kategori. Klik tombol Tambah Kategori untuk membuat kategori baru.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div id="emptyFilter" class="empty" style="display:none">
                        Kategori tidak ditemukan. Coba kata pencarian atau pilihan lainnya.
                    </div>
                </div>

                <div class="table-footer">
                    <div class="tf-left">
                        <span id="footerInfo">Menampilkan <b>1-<?= count($kategori) ?></b> dari <b><?= count($kategori) ?></b> kategori</span>
                        <span class="sep"></span>
                        <span>Tampilkan: &nbsp;<select>
                                <option>10 kategori</option>
                                <option>25 kategori</option>
                                <option>50 kategori</option>
                            </select></span>
                    </div>
                    <div class="pager">
                        <span><i class="fa-solid fa-arrow-left"></i> Sebelumnya</span>
                        <span class="on">1</span>
                        <span>Berikutnya <i class="fa-solid fa-arrow-right"></i></span>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- ===== MODAL TAMBAH DAN EDIT ===== -->
    <div class="modal" id="modalKategori">
        <div class="modal-card">
            <div class="modal-head">
                <h2 id="judulModal">Tambah Kategori</h2>
                <button type="button" class="close" onclick="tutupModal('modalKategori')">×</button>
            </div>

            <form method="post" id="formKategori" action="<?= site_url('pemilik/kategori/simpan') ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Nama Kategori *</label>
                    <input type="text" name="nama_kategori" id="namaKategori" maxlength="100" required placeholder="Contoh: Sembako">
                </div>

                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="deskripsi" id="deskripsiKategori" maxlength="500" placeholder="Keterangan kategori..."></textarea>
                </div>

                <div class="form-group">
                    <label>Status Kategori</label>
                    <select name="status_aktif" id="statusKategori" required>
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-light" onclick="tutupModal('modalKategori')">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-regular fa-floppy-disk"></i> Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL DETAIL ===== -->
    <div class="modal" id="modalDetail">
        <div class="modal-card">
            <div class="modal-head">
                <h2>Lihat Kategori</h2>
                <button type="button" class="close" onclick="tutupModal('modalDetail')">×</button>
            </div>

            <div class="detail-row"><small>Kode Kategori</small><strong id="detailKode"></strong></div>
            <div class="detail-row"><small>Nama Kategori</small><strong id="detailNama"></strong></div>
            <div class="detail-row"><small>Keterangan</small><strong id="detailKeterangan"></strong></div>
            <div class="detail-row"><small>Jumlah Barang</small><strong id="detailJumlah"></strong></div>
            <div class="detail-row"><small>Status</small><strong id="detailStatus"></strong></div>
            <div class="detail-row"><small>Tanggal Ditambahkan</small><strong id="detailTanggal"></strong></div>

            <div class="modal-actions">
                <button type="button" class="btn btn-primary" onclick="tutupModal('modalDetail')">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        const baseKategori = "<?= site_url('pemilik/kategori') ?>";

        function bukaTambah() {
            document.getElementById('judulModal').textContent = 'Tambah Kategori';
            document.getElementById('formKategori').action = baseKategori + '/simpan';
            document.getElementById('namaKategori').value = '';
            document.getElementById('deskripsiKategori').value = '';
            document.getElementById('statusKategori').value = '1';
            document.getElementById('modalKategori').classList.add('show');
        }

        function bukaEdit(id, nama, deskripsi, status) {
            document.getElementById('judulModal').textContent = 'Ubah Kategori';
            document.getElementById('formKategori').action = baseKategori + '/update/' + id;
            document.getElementById('namaKategori').value = nama;
            document.getElementById('deskripsiKategori').value = deskripsi;
            document.getElementById('statusKategori').value = status ? '1' : '0';
            document.getElementById('modalKategori').classList.add('show');
        }

        function lihatDetail(data) {
            document.getElementById('detailKode').textContent = data.kode;
            document.getElementById('detailNama').textContent = data.nama;
            document.getElementById('detailKeterangan').textContent = data.deskripsi || '-';
            document.getElementById('detailJumlah').textContent = data.jumlah + ' Barang';
            document.getElementById('detailStatus').textContent = data.status;
            document.getElementById('detailTanggal').textContent = data.tanggal;
            document.getElementById('modalDetail').classList.add('show');
        }

        function tutupModal(id) {
            document.getElementById(id).classList.remove('show');
        }

        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', event => {
                if (event.target === modal) modal.classList.remove('show');
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(modal => modal.classList.remove('show'));
            }
        });

        // PENCARIAN DAN FILTER TABEL
        document.addEventListener('DOMContentLoaded', function() {
            const search = document.getElementById('searchKategori');
            const status = document.getElementById('filterStatus');
            const jumlah = document.getElementById('filterJumlah');
            const reset = document.getElementById('resetFilter');
            const rows = Array.from(document.querySelectorAll('.kategori-row'));
            const showing = document.getElementById('showingInfo');
            const footer = document.getElementById('footerInfo');
            const empty = document.getElementById('emptyFilter');

            function filterKategori() {
                const keyword = search.value.toLowerCase().trim();
                let visible = 0;

                rows.forEach(row => {
                    const cocok =
                        row.dataset.search.includes(keyword) &&
                        (!status.value || row.dataset.status === status.value) &&
                        (!jumlah.value || row.dataset.jumlah === jumlah.value);

                    row.style.display = cocok ? '' : 'none';
                    if (cocok) visible++;
                });

                showing.innerHTML = 'Menampilkan <b>' + visible + '</b> dari <b>' + rows.length + '</b> kategori';
                footer.innerHTML = visible > 0 ?
                    'Menampilkan <b>1-' + visible + '</b> dari <b>' + rows.length + '</b> kategori' :
                    'Menampilkan <b>0</b> kategori';
                empty.style.display = visible === 0 && rows.length > 0 ? 'block' : 'none';
            }

            search.addEventListener('input', filterKategori);
            status.addEventListener('change', filterKategori);
            jumlah.addEventListener('change', filterKategori);

            reset.addEventListener('click', function() {
                search.value = '';
                status.value = '';
                jumlah.value = '';
                filterKategori();
            });

            filterKategori();

            // Pencarian global mengarahkan pencarian ke tabel kategori
            const globalSearch = document.getElementById('pencarianGlobal');
            globalSearch.addEventListener('keydown', function(event) {
                if (event.key === 'Enter') {
                    search.value = globalSearch.value;
                    filterKategori();
                    document.querySelector('.table-card').scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>

</body>

</html>