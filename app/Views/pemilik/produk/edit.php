<?php
// ===== DATA DARI CONTROLLER (tetap seperti kode asli) =====
$idBarang = $produk['id_barang'] ?? '';
$nilai = static function ($field, $default = '') use ($produk) {
    return old($field, $produk[$field] ?? $default);
};
$isChecked = static function ($field, $default = false) use ($produk) {
    $value = old($field, $produk[$field] ?? $default);

    return in_array(
        strtolower((string) $value),
        ['1', 't', 'true', 'yes', 'on'],
        true
    );
};

$gambar = trim((string) $nilai('gambar'));
$namaFileGambar = basename(str_replace('\\', '/', $gambar));

$gambarUrl = $namaFileGambar !== ''
    ? base_url('uploads/produk/' . rawurlencode($namaFileGambar))
    : '';

$namaKategori = $produk['nama_kategori'] ?? '-';
$namaSatuan = $produk['nama_satuan'] ?? '-';
$singkatan = $produk['singkatan'] ?? '';

$hargaBeli = (float) $nilai('harga_beli', 0);
$hargaJual = (float) $nilai('harga_jual', 0);

$stokTokoValue = old('stok_toko', $stokToko ?? 0);
$stokGudangValue = old('stok_gudang', $stokGudang ?? 0);

$punyaExpired = $isChecked('punya_kedaluwarsa');
$statusAktif = $isChecked('status_aktif');
$tampilKatalog = $isChecked('tampil_di_katalog');

// ===== MENU SIDEBAR BERSAMA =====
$menuAktif = 'pemilik/produk';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Produk - Grosir Bu Dewi</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --purple: #30216f; --purple2: #4b3693; --yellow: #f4d34f; --ink: #30284b; --muted: #a29589; --line: #eee7df; --green: #16a477; --red: #df5148; --border: #eee3d9 }
        * { margin: 0; padding: 0; box-sizing: border-box }
        body { font-family: 'DM Sans', sans-serif; background: #f6f3ee; color: var(--ink); font-size: 13px }
        a { text-decoration: none; color: inherit }
        button, input, select, textarea { font-family: inherit }

        /* ===== TOPBAR ===== */
        .main { margin-left: 260px; min-height: 100vh }
        .topbar { height: 62px; background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 24px; border-bottom: 1px solid var(--line); font-size: 11px }
        .crumb { display: flex; align-items: center; gap: 9px; color: #7a6f86 }
        .crumb b { color: var(--purple) }
        .crumb .fa-chevron-right { font-size: 8px; color: #b9aebd }
        .topbar-right { display: flex; align-items: center; gap: 16px }
        .search { padding: 10px 16px; width: 320px; border: 1px solid #e6d9c8; background: #fbf5ec; border-radius: 10px; font-size: 11px; color: var(--muted) }
        .bell { position: relative; color: #7a6f86; font-size: 16px }
        .bell .dot-r { position: absolute; top: -3px; right: -3px; width: 8px; height: 8px; background: var(--red); border-radius: 50%; border: 1.5px solid #fff }
        .who { display: flex; align-items: center; gap: 10px; padding-left: 16px; border-left: 1px solid var(--line) }
        .who img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid var(--line) }
        .who b { display: block; color: var(--purple); font-size: 11px }
        .who small { color: var(--muted); font-size: 9px }
        .who .fa-chevron-down { font-size: 9px; color: #b9aebd }
        .content { padding: 24px 24px 24px }

        /* ===== JUDUL ===== */
        .page-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 15px; padding-bottom: 16px; border-bottom: 1px solid var(--line); margin-bottom: 24px }
        .product-label { color: #7a6200; font-size: 13px; font-weight: 700; letter-spacing: 1px; margin-bottom: 6px; display: flex; align-items: center; gap: 9px }
        .product-label .sep { width: 7px; height: 7px; border-radius: 50%; background: #d8cfc4 }
        .sku-badge { background: #f1ebe4; color: #594b60; padding: 4px 9px; border-radius: 7px; letter-spacing: 0; font-family: 'Courier New', monospace; font-weight: 700; font-size: 13px }
        .page-heading h1 { font-family: 'Playfair Display', serif; font-size: 30px; margin-bottom: 6px; color: #2a1c63 }
        .page-heading p { color: #6f6580; font-size: 12px }
        .btn { display: inline-flex; justify-content: center; align-items: center; gap: 8px; padding: 12px 18px; border: 1px solid #e6dccf; border-radius: 10px; background: #fff; color: var(--purple); font-weight: 700; font-size: 12px; cursor: pointer; transition: .2s; white-space: nowrap }
        .btn:hover { opacity: .88 }
        .btn-light { background: #f6efe6; border-color: #f1e7da }
        .btn-primary { background: var(--purple); color: #fff; border-color: var(--purple) }
        .btn-danger { color: #d52e2e; background: #fff; border-color: #f0b9b4 }

        /* ===== ALERT ===== */
        .alert { padding: 12px 15px; border-radius: 9px; margin-bottom: 15px; font-size: 12px }
        .alert-error { background: #fff0ee; color: #bd3029; border: 1px solid #ffd3ce }
        .alert-success { background: #e5f8ef; color: #12845d }

        /* ===== GRID ===== */
        .form-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 26px; align-items: start }
        .left-column, .right-column { display: flex; flex-direction: column; gap: 26px }
        .card { background: #fff; border: 1px solid #e9dfd4; border-radius: 16px; padding: 24px }
        .card-heading { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding-bottom: 16px; border-bottom: 1px solid #f3ede7; margin-bottom: 20px }
        .card-title { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 15px; color: var(--purple) }
        .card-icon { color: var(--purple); font-size: 16px }
        .tag { background: #f3ede6; color: #8f7f6e; border-radius: 20px; padding: 5px 11px; font-size: 10px; font-weight: 700; white-space: nowrap }
        .tag-yellow { background: #fbe9a6; color: #5e4700 }
        .tag-multi { background: #f4ecf9; color: var(--purple) }
        .sku-right { font-family: 'Courier New', monospace; font-size: 12px; color: #594b60; font-weight: 700 }

        /* ===== FIELD ===== */
        .field { margin-bottom: 18px }
        .field:last-child { margin-bottom: 0 }
        .field label.lbl { display: block; margin-bottom: 9px; font-weight: 700; color: var(--purple); font-size: 13px; letter-spacing: .6px; text-transform: uppercase }
        .label-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 9px }
        .label-row label { font-weight: 700; color: var(--purple); font-size: 13px; letter-spacing: .6px; text-transform: uppercase; line-height: 1.5 }
        .locked-note { color: #7a6200; font-size: 11px; display: flex; gap: 5px; align-items: center; white-space: nowrap }
        .field input:not([type=checkbox]):not([type=radio]), .field select, .field textarea { width: 100%; padding: 12px 15px; border: 1px solid #ecdcc6; border-radius: 11px; background: #fcf5ea; color: var(--ink); outline: none; font-size: 13px }
        .field select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%23999' fill='none' stroke-width='1.5'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 15px center; padding-right: 36px }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--purple); box-shadow: 0 0 0 3px rgba(52, 33, 111, .07) }
        .field textarea { min-height: 96px; resize: vertical; line-height: 1.6 }
        .field-help { margin-top: 8px; color: #7a6f86; font-size: 12px; line-height: 1.5 }
        .two-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 16px }
        .two-fields.sat { grid-template-columns: 1.4fr 1fr }

        /* ===== HARGA ===== */
        .price-box { background: #fcf1e6; border: 1px solid #f0e3d7; border-radius: 12px; padding: 16px }
        .price-box .field { margin: 0 }
        .price-box label.lbl { color: #5a4c58 }
        .rp { display: flex; align-items: center; gap: 8px; background: #fffaf4; border: 1px solid #ecdcc6; border-radius: 9px; padding: 0 14px; font-weight: 700; color: var(--purple) }
        .rp input { border: 0 !important; background: transparent !important; box-shadow: none !important; padding: 11px 0 !important; font-weight: 700; color: var(--purple) !important }
        .price-box .field-help { color: #7a6200; font-size: 12px }
        .price-result { margin-top: 18px; padding: 16px 18px; border-radius: 12px; background: #efe5da; display: flex; align-items: center; gap: 14px }
        .price-ico { width: 38px; height: 38px; border-radius: 10px; background: var(--yellow); color: var(--purple); display: grid; place-items: center; flex-shrink: 0 }
        .price-result .pr-l { flex: 1 }
        .price-result small { color: #7a6200; font-weight: 700; font-size: 12px; letter-spacing: .6px; display: block }
        .profit-value { margin-top: 5px; font-size: 15px; font-weight: 700; color: #30215f }
        .profit-value span { font-weight: 400; color: #7a6f86; font-size: 13px }
        .margin-box { text-align: right }
        .margin-value { margin-top: 5px; font-size: 15px; font-weight: 700; color: #7a6200 }

        /* ===== FOTO ===== */
        .current-image { display: flex; align-items: center; gap: 16px; padding: 16px; background: #fcf1e6; border: 1px solid #f0e2d5; border-radius: 12px }
        .img-wrap { position: relative; width: 112px; height: 112px; border-radius: 10px; overflow: hidden; background: #fff; border: 1px solid #eee3d9; flex-shrink: 0 }
        .img-wrap img { width: 100%; height: 100%; object-fit: cover; display: block }
        .img-wrap span { position: absolute; left: 0; right: 0; bottom: 0; background: rgba(30, 20, 60, .65); color: #fff; font-size: 9px; padding: 5px 7px }
        .image-info { flex: 1; min-width: 0 }
        .image-info strong { display: block; font-size: 15px; color: var(--purple); overflow-wrap: anywhere; margin-bottom: 6px }
        .image-info small { display: block; color: #6f6580; font-size: 13px; line-height: 1.5; margin-bottom: 12px }
        .img-actions { display: flex; gap: 8px; flex-wrap: wrap }
        .file-button { display: inline-flex; gap: 8px; align-items: center; background: var(--purple); color: #fff; padding: 9px 14px; border-radius: 8px; font-size: 13px; cursor: pointer; font-weight: 700 }
        .del-img { border: 1px solid #f0b9b4; background: #fff; color: #d52e2e; padding: 9px 14px; border-radius: 8px; font-size: 13px; cursor: pointer; display: inline-flex; gap: 8px; align-items: center }
        #gambar { display: none }
        .new-preview { display: none; margin-top: 12px; padding: 10px; background: #f5f1fa; border: 1px solid #e1d9ef; border-radius: 10px; align-items: center; gap: 10px }
        .new-preview img { width: 48px; height: 48px; object-fit: cover; background: #fff; border-radius: 7px }
        .new-preview span { flex: 1; overflow-wrap: anywhere; font-size: 11px }
        .remove-preview { border: 0; background: #fff; color: var(--red); padding: 7px 9px; border-radius: 6px; cursor: pointer }
        .photo-help { margin-top: 12px; font-size: 11px }

        /* ===== STOK ===== */
        .stock-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px }
        .stock-box { background: #fcf1e6; border: 1px solid #f0e3d7; padding: 14px; border-radius: 12px }
        .stock-box label { font-size: 13px; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: .6px; color: #5a4c58 }
        .stock-help { font-size: 10px; color: #7a6200; margin-bottom: 10px }
        .stock-input { display: flex; align-items: center; background: #fff; border: 1px solid #eaded1; border-radius: 8px; overflow: hidden }
        .stock-input input { width: 100%; min-width: 0; border: 0; outline: none; padding: 10px 12px; color: var(--purple); font-weight: 700; background: transparent; font-size: 14px }
        .stock-input span { padding: 8px 12px; color: #7a6f86; font-size: 13px }
        .stock-total { margin-top: 14px; padding: 4px 16px; background: #fff; border: 1px solid #eee3d9; border-radius: 11px }
        .stock-total .row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 0 }
        .stock-total .row + .row { border-top: 1px dashed #eee3d9 }
        .stock-total strong { font-size: 14px; color: var(--ink) }
        .stock-total .total-number { color: var(--purple) }
        .minimum-row { color: #62556a; font-size: 13px }
        .minimum-row .stock-input { width: 100px; background: #fffaf5 }
        .minimum-row .stock-input input { padding: 8px 10px; font-size: 13px }
        .minimum-row .stock-input span { padding: 6px 8px }
        .info-note { margin-top: 14px; background: #f2e6da; padding: 16px; border-radius: 12px; color: #4a3d46; font-size: 13px; line-height: 1.75; display: flex; gap: 12px; align-items: flex-start }
        .info-note > i { color: #7a6200; font-size: 15px; margin-top: 3px }
        .info-note a { display: inline-block; margin-top: 8px; color: var(--purple); font-weight: 700; text-decoration: underline }

        /* ===== KEDALUWARSA & STATUS ===== */
        .exp-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; background: #fcf1e6; border: 1px solid #f0e3d7; border-radius: 11px; padding: 14px 16px; margin-bottom: 16px }
        .exp-row > span { font-size: 14px; color: var(--ink) }
        .seg { display: flex; gap: 6px }
        .seg label { display: flex; align-items: center; gap: 6px; font-size: 11px; color: #756b68; padding: 6px 10px; border: 1px solid #ecdcc6; border-radius: 20px; background: #fff; cursor: pointer }
        .seg label input { accent-color: var(--purple); margin: 0 }
        .seg label:has(input:checked) { border-color: var(--purple); color: var(--purple); font-weight: 700; background: #fffbea }
        .expired-fields { margin-bottom: 18px }
        .tan-box { background: #fcf1e6; border: 1px solid #f0e3d7; border-radius: 11px; padding: 14px 16px }
        .tan-box label { display: block; font-size: 13px; font-weight: 700; color: #5a4c58; letter-spacing: .6px; margin-bottom: 8px; text-transform: uppercase }
        .tan-box input { width: 100%; border: 0 !important; background: transparent !important; box-shadow: none !important; padding: 0 !important; font-weight: 700; color: var(--ink) !important; font-size: 13px !important; letter-spacing: .5px }
        .tan-box.mono input { font-family: 'Courier New', monospace }
        .choice { border: 1px solid #eee3d8; background: #fcf1e6; border-radius: 11px; padding: 14px; display: flex; align-items: center; gap: 12px; cursor: pointer; min-height: 70px; color: #756b68; line-height: 1.5 }
        .choice input { accent-color: var(--purple); width: 16px; height: 16px; margin: 0 }
        .choice strong { font-size: 14px; color: var(--ink); display: block }
        .choice small { font-size: 11px; color: #7a6f86 }
        .choice:has(input:checked) { border: 2px solid var(--purple); background: #fff9e8 }
        .status-choice { display: grid; grid-template-columns: 1fr 1fr; gap: 12px }
        .hidden { display: none !important }

        /* ===== FOOTER ===== */
        .form-footer { position: sticky; bottom: 16px; z-index: 15; margin-top: 26px; background: #fff; border: 1px solid #e9dfd4; border-radius: 16px; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; box-shadow: 0 6px 22px rgba(52, 33, 111, .07) }
        .footer-actions { display: flex; gap: 10px; align-items: center }
        .delete-form { margin: 0 }
        .btn-primary:disabled { opacity: .7; cursor: wait }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) { .form-grid { grid-template-columns: 1fr } }
        @media(max-width:900px) { .main { margin-left: 220px } .search { display: none } }
        @media(max-width:650px) { .main { margin-left: 0 } .page-heading { flex-direction: column } .two-fields, .two-fields.sat, .stock-grid, .status-choice { grid-template-columns: 1fr } .current-image { flex-direction: column; align-items: flex-start } .exp-row { flex-direction: column; align-items: flex-start } .topbar { padding: 0 12px } }
    </style>
</head>

<body>

    <!-- ===== SIDEBAR BERSAMA PEMILIK ===== -->
    <?= view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-regular fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="<?= site_url('pemilik/produk') ?>">Data Produk</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Edit Produk</b>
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

            <!-- ===== JUDUL ===== -->
            <div class="page-heading">
                <div>
                    <div class="product-label">KATALOG GROSIR <span class="sep"></span> <span class="sku-badge"><?= esc($nilai('kode_barang')) ?></span></div>
                    <h1>Edit Produk</h1>
                    <p>Perbarui informasi dan pengaturan produk.</p>
                </div>
                <a href="<?= site_url('pemilik/produk') ?>" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Kembali ke Data Produk</a>
            </div>

            <!-- ===== PESAN ERROR ===== -->
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('errors')): ?>
                <div class="alert alert-error">
                    <strong>Periksa kembali data berikut:</strong>
                    <?php foreach (session()->getFlashdata('errors') as $error): ?>
                        <div style="margin-top:5px">• <?= esc($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-check"></i> <?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>

            <!-- ===== FORM EDIT ===== -->
            <form action="<?= site_url('pemilik/produk/update/' . $idBarang) ?>" method="post" enctype="multipart/form-data" id="formEditProduk">
                <?= csrf_field() ?>

                <!-- Nilai lama tetap dikirim agar katalog dan hapus gambar tidak hilang -->
                <input type="hidden" name="tampil_di_katalog" value="<?= $tampilKatalog ? '1' : '0' ?>">
                <input type="hidden" name="hapus_gambar" id="hapus_gambar" value="0">

                <div class="form-grid">

                    <!-- ===== KOLOM KIRI ===== -->
                    <div class="left-column">

                        <!-- INFORMASI PRODUK -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><i class="fa-regular fa-clipboard card-icon"></i> Informasi Produk</div>
                                <span class="sku-right">SKU: <?= esc($nilai('kode_barang')) ?></span>
                            </div>

                            <div class="two-fields">
                                <div class="field">
                                    <div class="label-row">
                                        <label>Kode Produk (SKU)</label>
                                        <span class="locked-note"><i class="fa-solid fa-lock"></i> Terkunci Sistem</span>
                                    </div>
                                    <input type="text" name="kode_barang" value="<?= esc($nilai('kode_barang')) ?>" maxlength="50" required>
                                    <div class="field-help">Digunakan untuk barcode kasir dan sinkronisasi nota.</div>
                                </div>

                                <div class="field">
                                    <label class="lbl">Kategori Produk</label>
                                    <select name="id_kategori" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($kategori as $k): ?>
                                            <option value="<?= esc($k['id_kategori']) ?>" <?= (string)$nilai('id_kategori') === (string)$k['id_kategori'] ? 'selected' : '' ?>>
                                                <?= esc($k['nama_kategori']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="field-help">Kategori utama produk di toko.</div>
                                </div>
                            </div>

                            <div class="two-fields sat">
                                <div class="field">
                                    <label class="lbl">Nama Produk</label>
                                    <input type="text" name="nama_barang" value="<?= esc($nilai('nama_barang')) ?>" maxlength="150" required>
                                </div>

                                <div class="field">
                                    <label class="lbl">Satuan</label>
                                    <select name="id_satuan" required>
                                        <option value="">Pilih Satuan</option>
                                        <?php foreach ($satuan as $s): ?>
                                            <option value="<?= esc($s['id_satuan']) ?>" <?= (string)$nilai('id_satuan') === (string)$s['id_satuan'] ? 'selected' : '' ?>>
                                                <?= esc($s['nama_satuan']) ?>
                                                <?= !empty($s['singkatan']) ? ' (' . esc($s['singkatan']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="field">
                                <label class="lbl">Deskripsi Produk</label>
                                <textarea name="deskripsi" placeholder="Masukkan deskripsi produk..."><?= esc($nilai('deskripsi')) ?></textarea>
                            </div>
                        </section>

                        <!-- HARGA -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><i class="fa-solid fa-money-bill-wave card-icon"></i> Harga & Kalkulasi Margin</div>
                                <span class="tag tag-yellow">Basis: Per <?= esc($singkatan ?: 'Unit') ?></span>
                            </div>

                            <div class="two-fields">
                                <div class="price-box">
                                    <div class="field">
                                        <label class="lbl">Harga Beli (Modal)</label>
                                        <div class="rp">Rp <input type="number" name="harga_beli" id="harga_beli" min="0" step="0.01" value="<?= esc($nilai('harga_beli')) ?>" required></div>
                                        <div class="field-help" id="catatanBeli">Harga modal produk.</div>
                                    </div>
                                </div>

                                <div class="price-box">
                                    <div class="field">
                                        <label class="lbl">Harga Jual (Grosir/Eceran)</label>
                                        <div class="rp">Rp <input type="number" name="harga_jual" id="harga_jual" min="0" step="0.01" value="<?= esc($nilai('harga_jual')) ?>" required></div>
                                        <div class="field-help" id="catatanJual">Harga jual kepada pelanggan.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="price-result">
                                <div class="price-ico"><i class="fa-solid fa-arrow-trend-up"></i></div>
                                <div class="pr-l">
                                    <small>ESTIMASI KEUNTUNGAN UNIT</small>
                                    <div class="profit-value"><b id="profitValue">Rp 0</b> <span>/ <?= esc($singkatan ?: 'Unit') ?></span></div>
                                </div>
                                <div class="margin-box">
                                    <small>MARGIN KEUNTUNGAN</small>
                                    <div class="margin-value"><span id="marginValue">0%</span> <i class="fa-regular fa-circle-check"></i></div>
                                </div>
                            </div>
                        </section>

                    </div>

                    <!-- ===== KOLOM KANAN ===== -->
                    <div class="right-column">

                        <!-- FOTO PRODUK -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><i class="fa-solid fa-image card-icon"></i> Foto Produk Eksisting</div>
                                <span class="tag tag-yellow">UTAMA</span>
                            </div>

                            <div class="current-image">
                                <div class="img-wrap" id="imgWrap" <?= $gambarUrl ? '' : 'style="display:none"' ?>>
                                    <img src="<?= esc($gambarUrl, 'attr') ?>" alt="<?= esc($nilai('nama_barang')) ?>" id="currentImage" onerror="document.getElementById('imgWrap').style.display='none'">
                                    <span><?= esc($nilai('nama_barang')) ?></span>
                                </div>

                                <div class="image-info">
                                    <strong id="currentImageName"><?= esc($namaFileGambar ?: 'Belum ada foto produk') ?></strong>
                                    <small>Format didukung: JPG, PNG, WEBP (Maksimal 5MB)</small>
                                    <div class="img-actions">
                                        <label for="gambar" class="file-button"><i class="fa-regular fa-file-image"></i> Ganti Gambar</label>
                                        <button type="button" class="del-img" id="hapusGambar"><i class="fa-regular fa-trash-can"></i> Hapus</button>
                                    </div>
                                </div>
                            </div>

                            <input type="file" name="gambar" id="gambar" accept="image/jpeg,image/png,image/webp">

                            <div class="new-preview" id="newPreview">
                                <img src="" id="newPreviewImage" alt="Preview gambar baru">
                                <span id="newPreviewName"></span>
                                <button type="button" class="remove-preview" id="removePreview"><i class="fa-solid fa-xmark"></i></button>
                            </div>

                            <div class="field-help photo-help">Pilih gambar baru apabila ingin mengganti foto produk. Jika tidak memilih gambar, foto lama tetap digunakan.</div>
                        </section>

                        <!-- PERSEDIAAN -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><i class="fa-solid fa-warehouse card-icon"></i> Informasi Persediaan</div>
                                <span class="tag tag-multi">Multi-Lokasi</span>
                            </div>

                            <div class="stock-grid">
                                <div class="stock-box">
                                    <label>STOK TOKO</label>
                                    <div class="stock-help">Display Rak Kasir Depan</div>
                                    <div class="stock-input">
                                        <input type="number" name="stok_toko" id="stok_toko" min="0" step="0.01" value="<?= esc($stokTokoValue) ?>" required>
                                        <span class="unit"><?= esc($singkatan ?: 'Unit') ?></span>
                                    </div>
                                </div>

                                <div class="stock-box">
                                    <label>STOK GUDANG</label>
                                    <div class="stock-help">Cadangan Palet Belakang</div>
                                    <div class="stock-input">
                                        <input type="number" name="stok_gudang" id="stok_gudang" min="0" step="0.01" value="<?= esc($stokGudangValue) ?>" required>
                                        <span class="unit"><?= esc($singkatan ?: 'Unit') ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="stock-total">
                                <div class="row">
                                    <strong>Stok Toko Saat Ini</strong>
                                    <strong class="total-number" id="stokTokoSaatIni">0 <?= esc($singkatan ?: 'Unit') ?></strong>
                                </div>
                                <div class="row minimum-row">
                                    <label for="stok_minimum">Ambang Peringatan Stok Minimum:</label>
                                    <div class="stock-input">
                                        <input type="number" name="stok_minimum" id="stok_minimum" min="0" step="0.01" value="<?= esc($nilai('stok_minimum', 0)) ?>" required>
                                        <span><?= esc($singkatan ?: 'Unit') ?></span>
                                    </div>
                                </div>
                                <p class="field-help" style="margin:0 0 12px">
                                    Peringatan dihitung berdasarkan stok toko saja. Stok gudang tidak dijumlahkan.
                                </p>
                            </div>

                            <div class="info-note">
                                <i class="fa-regular fa-circle-question"></i>
                                <div>
                                    <b>Perhatian:</b> Mengubah data produk tidak akan mengubah riwayat mutasi stok fisik. Perubahan persediaan jumlah besar disarankan melalui modul <i>‘Penyesuaian Persediaan (Stok Opname)’</i> atau <i>‘Mutasi Antar Lokasi’</i> untuk menjaga ketertiban audit pembukuan Grosir Bu Dewi.
                                    <br><a href="<?= site_url('pemilik/stok-opname') ?>">Buka Penyesuaian Stok →</a>
                                </div>
                            </div>
                        </section>

                        <!-- KEDALUWARSA DAN STATUS -->
                        <section class="card">
                            <div class="card-heading">
                                <div class="card-title"><i class="fa-regular fa-calendar-check card-icon"></i> Kedaluwarsa & Status</div>
                            </div>

                            <div class="exp-row">
                                <span>Memiliki Kedaluwarsa?</span>
                                <div class="seg">
                                    <label><input type="radio" name="punya_kedaluwarsa" value="1" <?= $punyaExpired ? 'checked' : '' ?>> Ya, Ada Expired</label>
                                    <label><input type="radio" name="punya_kedaluwarsa" value="0" <?= !$punyaExpired ? 'checked' : '' ?>> Tidak / Barang Kering</label>
                                </div>
                            </div>

                            <div id="expiredFields" class="expired-fields <?= !$punyaExpired ? 'hidden' : '' ?>">
                                <div class="two-fields">
                                    <div class="tan-box">
                                        <label for="tanggal_kedaluwarsa">Tanggal Kedaluwarsa</label>
                                        <input type="date" name="tanggal_kedaluwarsa" id="tanggal_kedaluwarsa" value="<?= esc($nilai('tanggal_kedaluwarsa')) ?>">
                                    </div>
                                    <div class="tan-box mono">
                                        <label for="nomor_batch">Batch Pabrik</label>
                                        <input type="text" name="nomor_batch" id="nomor_batch" maxlength="100" placeholder="Contoh: LOT-BR-2025-08" value="<?= esc($nilai('nomor_batch')) ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="field">
                                <label class="lbl">Status Produk</label>
                                <div class="status-choice">
                                    <label class="choice">
                                        <input type="radio" name="status_aktif" value="1" <?= $statusAktif ? 'checked' : '' ?>>
                                        <span><strong>Aktif</strong><small>Tersedia di Kasir</small></span>
                                    </label>
                                    <label class="choice">
                                        <input type="radio" name="status_aktif" value="0" <?= !$statusAktif ? 'checked' : '' ?>>
                                        <span><strong>Tidak Aktif</strong><small>Disembunyikan</small></span>
                                    </label>
                                </div>
                            </div>
                        </section>

                    </div>
                </div>
            </form>

            <!-- ===== FOOTER ===== -->
            <div class="form-footer">
                <form action="<?= site_url('pemilik/produk/hapus/' . $idBarang) ?>" method="post" class="delete-form"
                    onsubmit="return confirm('Apakah kamu yakin ingin mengarsipkan produk ini?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger"><i class="fa-regular fa-trash-can"></i> Hapus Produk</button>
                </form>

                <div class="footer-actions">
                    <a href="<?= site_url('pemilik/produk') ?>" class="btn">Batal</a>
                    <button type="submit" form="formEditProduk" class="btn btn-primary" id="saveButton"><i class="fa-solid fa-check"></i> Simpan Perubahan</button>
                </div>
            </div>

        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const satuan = '<?= esc($singkatan ?: 'Unit', 'js') ?>';

            // KALKULASI HARGA (rumus tidak diubah)
            const hargaBeli = document.getElementById('harga_beli');
            const hargaJual = document.getElementById('harga_jual');

            function formatRupiah(value) {
                return 'Rp ' + Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            }

            function hitungMargin() {
                const beli = parseFloat(hargaBeli.value) || 0;
                const jual = parseFloat(hargaJual.value) || 0;
                const keuntungan = jual - beli;
                const margin = jual > 0 ? (keuntungan / jual) * 100 : 0;

                document.getElementById('profitValue').textContent = formatRupiah(keuntungan);
                document.getElementById('marginValue').textContent = margin.toFixed(2) + '%';
                document.getElementById('profitValue').style.color = keuntungan < 0 ? '#d9433d' : '#30215f';

                // Catatan di bawah input harga
                document.getElementById('catatanBeli').textContent = 'Tercatat: ' + formatRupiah(beli) + ' / ' + satuan;
                document.getElementById('catatanJual').textContent = 'Tercatat: ' + formatRupiah(jual) + ' / ' + satuan;
            }
            hargaBeli.addEventListener('input', hitungMargin);
            hargaJual.addEventListener('input', hitungMargin);
            hitungMargin();

            // PERINGATAN STOK: hanya menggunakan jumlah stok di toko.
            const stokToko = document.getElementById('stok_toko');

            function hitungStokToko() {
                const jumlahStokToko = parseFloat(stokToko.value) || 0;
                document.getElementById('stokTokoSaatIni').textContent =
                    jumlahStokToko.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' ' + satuan;
            }
            stokToko.addEventListener('input', hitungStokToko);
            hitungStokToko();

            // KEDALUWARSA
            const expiredFields = document.getElementById('expiredFields');
            const tanggalExpired = document.getElementById('tanggal_kedaluwarsa');

            function aturExpired() {
                const pilihan = document.querySelector('[name="punya_kedaluwarsa"]:checked');
                const aktif = pilihan && pilihan.value === '1';
                expiredFields.classList.toggle('hidden', !aktif);
                tanggalExpired.required = !!aktif;
            }
            document.querySelectorAll('[name="punya_kedaluwarsa"]').forEach(function (radio) {
                radio.addEventListener('change', aturExpired);
            });
            aturExpired();

            // PREVIEW GAMBAR BARU
            const inputGambar = document.getElementById('gambar');
            const newPreview = document.getElementById('newPreview');
            const newPreviewImage = document.getElementById('newPreviewImage');
            const newPreviewName = document.getElementById('newPreviewName');
            const removePreview = document.getElementById('removePreview');
            let previewUrl = null;

            inputGambar.addEventListener('change', function () {
                const file = this.files[0];
                if (!file) return;

                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    alert('Format gambar harus JPG, PNG, atau WEBP.');
                    this.value = '';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    alert('Ukuran gambar maksimal 5 MB.');
                    this.value = '';
                    return;
                }
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = URL.createObjectURL(file);

                newPreviewImage.src = previewUrl;
                newPreviewName.textContent = 'Gambar baru: ' + file.name;
                newPreview.style.display = 'flex';
                document.getElementById('hapus_gambar').value = '0';
            });

            removePreview.addEventListener('click', function () {
                inputGambar.value = '';
                if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
                newPreviewImage.src = '';
                newPreview.style.display = 'none';
            });

            // TOMBOL HAPUS FOTO: menandai foto lama dihapus saat disimpan
            document.getElementById('hapusGambar').addEventListener('click', function () {
                if (!confirm('Foto produk akan dihapus saat perubahan disimpan. Lanjutkan?')) return;
                document.getElementById('hapus_gambar').value = '1';
                document.getElementById('imgWrap').style.display = 'none';
                document.getElementById('currentImageName').textContent = 'Foto akan dihapus saat disimpan';
            });

            // VALIDASI SIMPAN
            document.getElementById('formEditProduk').addEventListener('submit', function (e) {
                const beli = parseFloat(hargaBeli.value) || 0;
                const jual = parseFloat(hargaJual.value) || 0;

                if (jual < beli && !confirm('Harga jual lebih rendah daripada harga beli. Tetap lanjutkan?')) {
                    e.preventDefault();
                    return;
                }

                const tombol = document.getElementById('saveButton');
                tombol.disabled = true;
                tombol.textContent = 'Menyimpan...';
            });

        });
    </script>

</body>

</html>