<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
/**
 * KERANJANG BELANJA (Pelanggan)
 * Lokasi: app/Views/pelanggan/keranjang/index.php
 *
 * Data dari controller Pelanggan\Keranjang::index():
 * $items = [id, nama, kat, label, satuan, foto, harga, status, stok, qty, tag]
 */

$img = static function ($f): string {
    $f = trim((string) $f);

    // Fallback SVG dari helper foto_produk().
    if ($f === '' || str_starts_with($f, 'data:image/')) {
        return $f;
    }

    // Jika berupa URL absolut.
    if (preg_match('#^https?://#i', $f)) {
        return $f;
    }

    // Normalisasi pemisah folder.
    $f = str_replace('\\', '/', ltrim($f, '/'));

    // Foto hasil upload berada di public/uploads/produk/.
    if (str_starts_with($f, 'uploads/')) {
        $segmen = array_map('rawurlencode', explode('/', $f));
        return base_url(implode('/', $segmen));
    }

    // Foto bawaan berada di public/assets/images/produk/.
    $segmen = array_map('rawurlencode', explode('/', $f));
    return base_url('assets/images/produk/' . implode('/', $segmen));
};

$rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

$jenis = count($items);
$kuantitas = array_sum(array_column($items, 'qty'));
$subtotal = 0;

foreach ($items as $it) {
    $subtotal += $it['qty'] * $it['harga'];
}

$poin = intdiv($subtotal, 10000);
?>

<style>
body {
    overflow-x: clip;
}

.kr {
    display: block;
    margin-top: -24px;
}

.kr-wrap {
    width: min(1248px, calc(100% - 48px));
    margin: 0 auto;
    padding: 0 0 72px;
}

.kr .material-symbols-outlined {
    font-size: 20px;
}

.kr-flash {
    border-radius: 14px;
    padding: 12px 18px;
    font-size: 14px;
    font-weight: 600;
    margin-top: 20px;
}

.kr-flash--ok {
    background: #d5f5e3;
    color: #0f7a45;
}

.kr-flash--err {
    background: #fdecea;
    color: #c0392b;
}

/* Header */

.kr-crumb {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--muted);
    padding: 34px 0 14px;
}

.kr-crumb a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: var(--purple-dark);
}

.kr-crumb .material-symbols-outlined {
    font-size: 16px;
}

.kr-crumb b {
    color: var(--purple-dark);
}

.kr-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 24px;
    flex-wrap: wrap;
    margin-bottom: 26px;
}

.kr-head h1 {
    font-size: 46px;
    line-height: 1.1;
    color: var(--purple-dark);
    margin-bottom: 8px;
}

.kr-head p {
    font-size: 16px;
    color: #4b4260;
}

.kr-pick-card {
    display: flex;
    align-items: center;
    gap: 14px;
    background: var(--peach);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 14px 20px;
    box-shadow: 0 4px 12px rgba(50, 36, 112, .05);
}

.kr-pick-card__ico {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: #2d1b78 !important;
    color: #fff !important;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.kr-pick-card__ico .material-symbols-outlined {
    color: #fff !important;
    font-size: 25px;
    font-variation-settings: 'FILL' 1;
}

.kr-sum__head > span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    white-space: nowrap;
}

.kr-sum__head > span .material-symbols-outlined {
    color: #6b5200;
    font-size: 17px;
}

.kr-pick-card b {
    display: block;
    font-size: 14.5px;
    letter-spacing: .4px;
    color: var(--purple-dark);
}

.kr-pick-card span.t {
    font-size: 14px;
    color: #4b4260;
}

.kr-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    background: var(--peach);
    border-radius: 20px;
    padding: 18px 24px;
    margin-bottom: 34px;
}

.kr-info__l {
    display: flex;
    align-items: center;
    gap: 14px;
    font-size: 15px;
    line-height: 1.55;
    color: #2b2340;
}

.kr-info__l .material-symbols-outlined {
    font-size: 28px;
    color: #6b5200;
    flex-shrink: 0;
}

.kr-info__l strong {
    color: #1d1535;
}

.kr-info__l em {
    font-style: normal;
    font-weight: 700;
    color: var(--purple-dark);
}

.kr-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--beige);
    border-radius: 10px;
    padding: 8px 14px;
    font-size: 12.5px;
    font-weight: 700;
    letter-spacing: .5px;
    color: #6b5200;
    white-space: nowrap;
}

.kr-chip .material-symbols-outlined {
    font-size: 18px;
}

/* Layout */

.kr-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 392px;
    gap: 34px;
    align-items: start;
}

.kr-card {
    background: #fff;
    border-radius: 22px;
    box-shadow: 0 8px 24px rgba(50, 36, 112, .07);
}

/* Pilih semua */

.kr-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    padding: 16px 22px;
    margin-bottom: 14px;
}

.kr-bar__l {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
}

.kr-bar__l .t {
    font-size: 18px;
    font-weight: 700;
    color: var(--purple-dark);
}

.kr-bar__l .s {
    width: 1px;
    height: 14px;
    background: #d9cfe5;
}

.kr-bar__l .c {
    font-size: 12.5px;
    font-weight: 700;
    letter-spacing: .6px;
    color: #5d5170;
}

.kr-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: 12px;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
    transition: transform .2s, background .2s;
    text-decoration: none;
}

.kr-btn:hover {
    transform: translateY(-2px);
}

.kr-btn--beige {
    background: var(--beige);
    color: #4b4260;
    height: 42px;
    padding: 0 16px;
    font-size: 12.5px;
    letter-spacing: .5px;
}

.kr-btn--beige:hover {
    background: #eadfd2;
}

.kr-btn--dark {
    background: #2d1b78 !important;
    color: #fff !important;
    height: 54px;
    min-height: 54px;
    font-size: 15.5px;
    letter-spacing: .5px;
    box-shadow: 0 8px 18px rgba(50, 36, 112, .25);
    width: 100%;
    border: 0;
}

#krLanjut.kr-btn--dark {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 8px;
    visibility: visible !important;
    background: #2d1b78 !important;
    color: #fff !important;
    font-size: 15.5px !important;
    font-weight: 700 !important;
    line-height: 1.2;
}

#krLanjut.kr-btn--dark .material-symbols-outlined {
    color: #fff !important;
    font-size: 20px;
}

#krLanjut.kr-btn--dark:disabled {
    opacity: .55 !important;
    cursor: not-allowed;
}

.kr-btn--dark:hover {
    background: var(--purple);
}

.kr-btn--dark[disabled] {
    opacity: .5;
    cursor: not-allowed;
    transform: none;
}

.kr-btn--yellow {
    background: var(--yellow);
    color: var(--purple-dark);
    height: 54px;
    font-size: 15.5px;
    letter-spacing: .4px;
    width: 100%;
}

.kr-note {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    font-weight: 700;
    letter-spacing: .5px;
    color: #5d5170;
    padding: 4px 6px 18px;
}

.kr-note .material-symbols-outlined {
    font-size: 18px;
}

/* Checkbox */

.kr-check {
    position: relative;
    display: inline-flex;
    cursor: pointer;
    flex-shrink: 0;
}

.kr-check input {
    position: absolute;
    opacity: 0;
    width: 100%;
    height: 100%;
    margin: 0;
    cursor: pointer;
}

.kr-check__box {
    width: 20px;
    height: 20px;
    border-radius: 5px;
    border: 2px solid #c9bfd9;
    background: #fff;
    display: grid;
    place-items: center;
}

.kr-check input:checked + .kr-check__box {
    background: var(--purple-dark);
    border-color: var(--purple-dark);
}

.kr-check input:checked + .kr-check__box::after {
    content: "";
    width: 10px;
    height: 5px;
    border-left: 2px solid #fff;
    border-bottom: 2px solid #fff;
    transform: rotate(-45deg) translate(1px, -1px);
}

.kr-check input:focus-visible + .kr-check__box {
    outline: 3px solid var(--gold);
    outline-offset: 2px;
}

/* Produk */

.kr-items {
    display: grid;
    gap: 18px;
    margin-bottom: 26px;
}

.kr-item {
    display: grid;
    grid-template-columns: 20px 118px minmax(0, 1fr);
    gap: 18px;
    align-items: start;
    padding: 20px 24px 20px 18px;
}

.kr-item > .kr-check {
    margin-top: 20px;
}

.kr-item__img {
    position: relative;
    display: block;
    width: 118px;
    height: 118px;
    border-radius: 16px;
    overflow: hidden;
    background: var(--beige);
}

.kr-item__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.kr-tag {
    position: absolute;
    left: 6px;
    bottom: 6px;
    background: rgba(255, 255, 255, .94);
    border-radius: 8px;
    padding: 3px 9px;
    font-size: 11.5px;
    font-weight: 600;
    color: #4b4260;
}

.kr-tag--red {
    color: #c0392b;
    background: #fdecea;
    font-weight: 700;
}

.kr-item__top {
    display: flex;
    justify-content: space-between;
    gap: 16px;
}

.kr-chips {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 6px;
}

.kr-cat {
    background: var(--beige);
    border-radius: 8px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 600;
    color: #5d5170;
}

.kr-stok {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12.5px;
    font-weight: 700;
    color: #6b5200;
}

.kr-stok i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #0f9d58;
}

.kr-stok--low {
    color: #c0392b;
}

.kr-stok--low i {
    background: #d93025;
}

.kr-item h3 {
    font-family: inherit;
    font-weight: 700;
    font-size: 21px;
    line-height: 1.25;
    color: var(--purple-dark);
    margin-bottom: 4px;
}

.kr-item h3 a:hover {
    color: var(--purple);
}

.kr-item__sub {
    font-size: 14px;
    color: #4b4260;
}

.kr-unit {
    text-align: right;
    flex-shrink: 0;
    font-size: 14px;
    color: #4b4260;
}

.kr-unit small {
    display: block;
    font-size: 14px;
    margin-bottom: 2px;
}

.kr-unit b {
    font-size: 18px;
    color: var(--purple-dark);
}

.kr-item__bot {
    display: grid;
    grid-template-columns: 1fr auto 34px;
    align-items: center;
    gap: 16px;
    border-top: 1px solid var(--line);
    margin-top: 10px;
    padding-top: 12px;
}

.kr-qtywrap {
    display: flex;
    align-items: center;
    gap: 18px;
}

.kr-qty {
    display: inline-flex;
    align-items: center;
    border: 3px solid var(--beige);
    border-radius: 14px;
    padding: 2px;
    background: #fff;
}

.kr-qty button {
    width: 40px;
    height: 38px;
    border: 0;
    border-radius: 10px;
    background: var(--beige);
    color: var(--purple-dark);
    display: grid;
    place-items: center;
    cursor: pointer;
    transition: background .2s;
}

.kr-qty button:hover:not(:disabled) {
    background: #eadfd2;
}

.kr-qty button:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.kr-qty input {
    width: 52px;
    border: 0;
    background: none;
    text-align: center;
    font: inherit;
    font-size: 18px;
    font-weight: 700;
    color: var(--purple-dark);
    -moz-appearance: textfield;
    appearance: textfield;
    outline: 0;
}

.kr-qty input::-webkit-outer-spin-button,
.kr-qty input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.kr-max {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .6px;
    color: #5d5170;
}

.kr-max--low {
    color: #c0392b;
}

.kr-subtotal {
    text-align: right;
}

.kr-subtotal small {
    display: block;
    font-size: 12.5px;
    font-weight: 700;
    letter-spacing: .8px;
    color: #4b4260;
}

.kr-subtotal strong {
    font-size: 27px;
    font-weight: 700;
    color: var(--purple-dark);
    line-height: 1.15;
}

.kr-del {
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 10px;
    background: none;
    color: #8b7fa0;
    display: grid;
    place-items: center;
    cursor: pointer;
    transition: background .2s, color .2s;
}

.kr-del:hover {
    background: #fdecea;
    color: #c0392b;
}

/* Catatan */

.kr-catatan {
    padding: 24px 26px 28px;
    margin-bottom: 26px;
}

.kr-catatan h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: inherit;
    font-weight: 700;
    font-size: 20px;
    color: var(--purple-dark);
    margin-bottom: 10px;
}

.kr-catatan p {
    font-size: 15px;
    line-height: 1.6;
    color: #4b4260;
    margin-bottom: 16px;
}

.kr-catatan textarea {
    width: 100%;
    min-height: 96px;
    border: 1px solid var(--line);
    border-radius: 16px;
    background: var(--peach);
    padding: 16px 20px;
    font: inherit;
    font-size: 15px;
    color: var(--text);
    resize: vertical;
    outline: 0;
}

.kr-catatan textarea::placeholder {
    color: #a39383;
}

.kr-catatan textarea:focus {
    box-shadow: 0 0 0 3px var(--gold);
}

/* Tiga informasi */

.kr-tiles {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.kr-tile {
    display: flex;
    gap: 14px;
    align-items: flex-start;
    background: var(--peach);
    border-radius: 20px;
    padding: 24px 22px;
}

.kr-tile .material-symbols-outlined {
    font-size: 30px;
    color: #6b5200;
}

.kr-tile b {
    display: block;
    font-size: 14.5px;
    letter-spacing: .6px;
    color: var(--purple-dark);
    margin-bottom: 4px;
}

.kr-tile span.t {
    font-size: 14px;
    line-height: 1.6;
    color: #4b4260;
}

/* Ringkasan */

.kr-side {
    position: sticky;
    top: 100px;
    display: grid;
    gap: 22px;
}

.kr-sum {
    padding: 28px;
}

.kr-sum__head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--line);
    margin-bottom: 22px;
}

.kr-sum__head h2 {
    font-size: 25px;
    color: var(--purple-dark);
}

.kr-sum__head span {
    background: var(--beige);
    color: #6b5200;
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .5px;
}

.kr-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    font-size: 14.5px;
    color: #4b4260;
    margin-bottom: 18px;
}

.kr-row b {
    font-size: 17px;
    color: var(--purple-dark);
}

.kr-row .g {
    font-size: 13.5px;
    font-weight: 700;
    letter-spacing: .5px;
    color: #6b5200;
}

.kr-row .material-symbols-outlined {
    font-size: 18px;
    vertical-align: -4px;
    margin-left: 4px;
    color: #8b7fa0;
}

.kr-total {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 10px;
    border-top: 1px solid var(--line);
    padding-top: 22px;
    margin: 4px 0 26px;
}

.kr-total b {
    display: block;
    font-size: 19px;
    color: var(--purple-dark);
}

.kr-total small {
    font-size: 13px;
    color: #4b4260;
}

.kr-total strong {
    font-family: var(--serif);
    font-weight: 400;
    font-size: 42px;
    line-height: 1;
    color: var(--purple-dark);
}

.kr-btns {
    display: grid;
    gap: 14px;
    margin-bottom: 26px;
}

.kr-loket {
    background: var(--peach);
    border-radius: 18px;
    padding: 20px 22px;
}

.kr-loket h4 {
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: inherit;
    font-weight: 700;
    font-size: 15px;
    letter-spacing: .4px;
    color: var(--purple-dark);
    margin-bottom: 10px;
}

.kr-loket h4 .material-symbols-outlined {
    font-size: 20px;
    color: #6b5200;
}

.kr-loket p {
    font-size: 14px;
    line-height: 1.7;
    color: #4b4260;
    padding-left: 4px;
}

.kr-loket hr {
    border: 0;
    border-top: 1px solid var(--line);
    margin: 16px 0;
}

.kr-member {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    border-radius: 18px;
}

.kr-member__ico {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--yellow);
    color: var(--purple-dark);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.kr-member b {
    display: block;
    font-size: 14.5px;
    letter-spacing: .4px;
    color: var(--purple-dark);
}

.kr-member small {
    font-size: 13px;
    color: #4b4260;
}

.kr-member__poin {
    margin-left: auto;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: .5px;
    color: #6b5200;
    white-space: nowrap;
}

/* Keranjang kosong */

.kr-empty {
    text-align: center;
    padding: 64px 24px;
}

.kr-empty .material-symbols-outlined {
    font-size: 56px;
    color: var(--olive);
}

.kr-empty h2 {
    font-size: 30px;
    color: var(--purple-dark);
    margin: 10px 0 8px;
}

.kr-empty p {
    color: #4b4260;
    margin-bottom: 22px;
}

.kr-empty .kr-btn {
    display: inline-flex;
    width: auto;
    padding: 0 28px;
}

/* Responsif */

@media (max-width: 1000px) {
    .kr-grid {
        grid-template-columns: 1fr;
    }

    .kr-side {
        position: static;
    }

    .kr-tiles {
        grid-template-columns: 1fr;
    }

    .kr-head h1 {
        font-size: 38px;
    }
}

@media (max-width: 650px) {
    .kr-wrap {
        width: calc(100% - 32px);
    }

    .kr-info {
        flex-direction: column;
        align-items: flex-start;
    }

    .kr-item {
        grid-template-columns: 20px minmax(0, 1fr);
        padding: 16px;
    }

    .kr-item__img {
        grid-column: 2;
        width: 100%;
        height: 170px;
    }

    .kr-item__main {
        grid-column: 1 / -1;
    }

    .kr-item__top {
        flex-direction: column;
        gap: 8px;
    }

    .kr-unit {
        text-align: left;
    }

    .kr-item__bot {
        grid-template-columns: 1fr auto;
    }

    .kr-del {
        grid-column: 2;
        grid-row: 1;
    }

    .kr-subtotal {
        grid-column: 1 / -1;
        text-align: left;
    }

    .kr-sum {
        padding: 22px;
    }

    .kr-total strong {
        font-size: 34px;
    }
}
</style>

<div class="kr">
    <div class="kr-wrap">

        <nav class="kr-crumb" aria-label="Breadcrumb">
            <a href="<?= base_url('pelanggan/dashboard') ?>">
                <span class="material-symbols-outlined">home</span>
                Beranda
            </a>
            <span class="material-symbols-outlined">chevron_right</span>
            <b>Keranjang Belanja</b>
        </nav>

        <?php if (session()->getFlashdata('sukses')): ?>
            <div class="kr-flash kr-flash--ok">
                <?= esc(session()->getFlashdata('sukses')) ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="kr-flash kr-flash--err">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <div class="kr-head">
            <div>
                <h1>Keranjang Belanja</h1>
                <p>Periksa kembali kuantitas dan produk sembako pilihanmu sebelum pembuatan nomor antrean loket.</p>
            </div>

            <div class="kr-pick-card">
                <span class="kr-pick-card__ico">
                    <span class="material-symbols-outlined">storefront</span>
                </span>
                <div>
                    <b>Ambil Mandiri (Self Pick-up)</b>
                    <span class="t">Siap ambil dalam 15 sampai 30 menit • Bebas Ongkir</span>
                </div>
            </div>
        </div>

        <div class="kr-info">
            <div class="kr-info__l">
                <span class="material-symbols-outlined">info</span>
                <div>
                    <strong>Sistem Ambil Mandiri di Toko Grosir Bu Dewi:</strong>
                    Tanpa ongkir kurir (<em>Rp 0</em>). Tim kami menyiapkan barang di loket khusus pelanggan terdaftar, bayar di kasir secara Tunai atau QRIS.
                </div>
            </div>

            <span class="kr-chip">
                <span class="material-symbols-outlined">savings</span>
                Hemat Waktu &amp; Biaya
            </span>
        </div>

        <?php if (! $items): ?>

            <div class="kr-card kr-empty">
                <span class="material-symbols-outlined">shopping_bag</span>
                <h2>Keranjang masih kosong</h2>
                <p>Yuk pilih kebutuhan harian Anda dari katalog Grosir Bu Dewi.</p>
                <a href="<?= base_url('pelanggan/katalog') ?>" class="kr-btn kr-btn--dark">
                    Mulai Belanja di Katalog
                </a>
            </div>

        <?php else: ?>

        <form
            method="post"
            action="<?= base_url('pelanggan/pesanan/buat') ?>"
            id="krForm"
            data-ubah="<?= base_url('pelanggan/keranjang/ubah') ?>"
            data-csrf="<?= csrf_token() ?>"
            data-hapus="<?= base_url('pelanggan/keranjang/hapus') ?>"
        >
            <?= csrf_field() ?>

            <div class="kr-grid">

                <!-- DAFTAR PRODUK -->

                <div>
                    <div class="kr-card kr-bar">
                        <div class="kr-bar__l">
                            <label class="kr-check">
                                <input type="checkbox" id="krAll" checked aria-label="Pilih semua">
                                <span class="kr-check__box"></span>
                            </label>

                            <span class="t">Pilih Semua (<?= $jenis ?> Produk)</span>
                            <span class="s"></span>
                            <span class="c" id="krDicentang">
                                <?= $jenis ?> produk dicentang
                            </span>
                        </div>

                        <button
                            type="submit"
                            id="krHapusPilih"
                            class="kr-btn kr-btn--beige"
                            formaction="<?= base_url('pelanggan/keranjang/hapus') ?>"
                        >
                            <span class="material-symbols-outlined">delete_sweep</span>
                            Hapus Produk Terpilih
                        </button>
                    </div>

                    <p class="kr-note">
                        <span class="material-symbols-outlined">schedule</span>
                        Harga dan stok di keranjang diperbarui langsung sesuai persediaan fisik Toko Gang Cimacan.
                    </p>

                    <div class="kr-items">

                        <?php foreach ($items as $it): ?>
                            <?php $low = $it['status'] === 'terbatas'; ?>

                            <article
                                class="kr-card kr-item"
                                data-id="<?= (int) $it['id'] ?>"
                                data-harga="<?= (int) $it['harga'] ?>"
                                data-maks="<?= (int) $it['stok'] ?>"
                            >

                                <label class="kr-check">
                                    <input
                                        type="checkbox"
                                        name="pilih[]"
                                        value="<?= (int) $it['id'] ?>"
                                        class="kr-pilih"
                                        checked
                                        aria-label="Pilih <?= esc($it['nama']) ?>"
                                    >
                                    <span class="kr-check__box"></span>
                                </label>

                                <a
                                    href="<?= base_url('pelanggan/produk/' . $it['id']) ?>"
                                    class="kr-item__img"
                                >
                                    <img
                                        src="<?= esc($img($it['foto'])) ?>"
                                        alt="<?= esc($it['nama']) ?>"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='<?= base_url('assets/images/no-image.png') ?>';"
                                    >

                                    <span class="kr-tag <?= $it['tag'][1] ? 'kr-tag--red' : '' ?>">
                                        <?= esc($it['tag'][0]) ?>
                                    </span>
                                </a>

                                <div class="kr-item__main">

                                    <div class="kr-item__top">
                                        <div>
                                            <div class="kr-chips">
                                                <span class="kr-cat">
                                                    <?= esc($it['kat']) ?>
                                                </span>

                                                <span class="kr-stok <?= $low ? 'kr-stok--low' : '' ?>">
                                                    <i></i>
                                                    <?= $low ? 'Sisa' : 'Tersedia' ?>
                                                    <?= (int) $it['stok'] ?>
                                                    <?= esc($it['satuan']) ?>
                                                </span>
                                            </div>

                                            <h3>
                                                <a href="<?= base_url('pelanggan/produk/' . $it['id']) ?>">
                                                    <?= esc($it['nama']) ?>
                                                </a>
                                            </h3>

                                            <p class="kr-item__sub">
                                                Satuan: <?= esc($it['satuan']) ?>
                                                • <?= esc($it['label']) ?>
                                            </p>
                                        </div>

                                        <div class="kr-unit">
                                            <small>Harga Satuan</small>
                                            <b><?= $rp($it['harga']) ?></b>
                                            / <?= esc(strtolower($it['satuan'])) ?>
                                        </div>
                                    </div>

                                    <div class="kr-item__bot">

                                        <div class="kr-qtywrap">
                                            <div class="kr-qty">
                                                <button
                                                    type="button"
                                                    class="kr-min"
                                                    aria-label="Kurangi"
                                                >
                                                    <span class="material-symbols-outlined">remove</span>
                                                </button>

                                                <input
                                                    type="number"
                                                    name="qty[<?= (int) $it['id'] ?>]"
                                                    value="<?= (int) $it['qty'] ?>"
                                                    min="1"
                                                    max="<?= (int) $it['stok'] ?>"
                                                    class="kr-in"
                                                    aria-label="Jumlah"
                                                >

                                                <button
                                                    type="button"
                                                    class="kr-plus"
                                                    aria-label="Tambah"
                                                >
                                                    <span class="material-symbols-outlined">add</span>
                                                </button>
                                            </div>

                                            <?php if ($low): ?>
                                                <span class="kr-max kr-max--low">
                                                    Maksimal <?= (int) $it['stok'] ?>
                                                    <?= esc(strtolower($it['satuan'])) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="kr-max">
                                                    Maks <?= (int) $it['stok'] ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="kr-subtotal">
                                            <small>Subtotal</small>
                                            <strong class="kr-sub">
                                                <?= $rp($it['qty'] * $it['harga']) ?>
                                            </strong>
                                        </div>

                                        <button
                                            type="submit"
                                            class="kr-del"
                                            name="id"
                                            value="<?= (int) $it['id'] ?>"
                                            formaction="<?= base_url('pelanggan/keranjang/hapus') ?>"
                                            aria-label="Hapus <?= esc($it['nama']) ?>"
                                        >
                                            <span class="material-symbols-outlined">delete</span>
                                        </button>

                                    </div>
                                </div>
                            </article>

                        <?php endforeach; ?>

                    </div>

                    <div class="kr-card kr-catatan">
                        <h3>
                            <span class="material-symbols-outlined">edit_note</span>
                            Catatan Khusus Pesanan (Opsional)
                        </h3>

                        <p>
                            Pesan khusus untuk kasir atau staf gudang saat penyiapan barang
                            (misal: "tolong pilih pisang yang agak mengkal"
                            atau "minyak jangan ditumpuk berat").
                        </p>

                        <textarea
                            name="catatan"
                            maxlength="300"
                            placeholder="Tuliskan catatan untuk tim penyiap barang Grosir Bu Dewi..."
                        ></textarea>
                    </div>

                    <div class="kr-tiles">
                        <div class="kr-tile">
                            <span class="material-symbols-outlined">inventory_2</span>
                            <div>
                                <b>Pengecekan Dobel</b>
                                <span class="t">Ditimbang dan dicek ulang di loket kasir.</span>
                            </div>
                        </div>

                        <div class="kr-tile">
                            <span class="material-symbols-outlined">timer</span>
                            <div>
                                <b>Siap Cepat</b>
                                <span class="t">Pesanan dibundel sebelum Anda sampai.</span>
                            </div>
                        </div>

                        <div class="kr-tile">
                            <span class="material-symbols-outlined">qr_code_2</span>
                            <div>
                                <b>Bayar Fleksibel</b>
                                <span class="t">Bisa QRIS atau Tunai pas ambil di toko.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RINGKASAN BELANJA -->

                <aside class="kr-side">
                    <div class="kr-card kr-sum">

                        <div class="kr-sum__head">
                            <h2>Ringkasan Belanja</h2>
                            <span>
                                <span class="material-symbols-outlined" aria-hidden="true">storefront</span>
                                Ambil Mandiri
                            </span>
                        </div>

                        <div class="kr-row">
                            <span>Jumlah Jenis Produk</span>
                            <b id="krJenis"><?= $jenis ?> Jenis</b>
                        </div>

                        <div class="kr-row">
                            <span>Total Kuantitas Barang</span>
                            <b id="krQty"><?= $kuantitas ?> Barang</b>
                        </div>

                        <div class="kr-row">
                            <span>Subtotal Belanja</span>
                            <b id="krSub"><?= $rp($subtotal) ?></b>
                        </div>

                        <div class="kr-row">
                            <span>
                                Biaya Pengiriman
                                <span
                                    class="material-symbols-outlined"
                                    title="Pesanan diambil sendiri di toko, tanpa kurir"
                                >help</span>
                            </span>
                            <span class="g">Rp 0 (Self Pick-up)</span>
                        </div>

                        <div class="kr-row">
                            <span>Biaya Packing / Kantong</span>
                            <span class="g">GRATIS (Rp 0)</span>
                        </div>

                        <div class="kr-total">
                            <div>
                                <b>Total Pembayaran</b>
                                <small>Bayar di Kasir (Tunai / QRIS)</small>
                            </div>
                            <strong id="krTotal"><?= $rp($subtotal) ?></strong>
                        </div>

                        <div class="kr-btns">
                            <button
                                type="submit"
                                class="kr-btn kr-btn--dark"
                                id="krLanjut"
                            >
                                Lanjutkan ke Buat Pesanan
                                <span class="material-symbols-outlined">arrow_forward</span>
                            </button>

                            <a
                                href="<?= base_url('pelanggan/katalog') ?>"
                                class="kr-btn kr-btn--yellow"
                            >
                                <span class="material-symbols-outlined">shopping_bag</span>
                                Lanjutkan Belanja di Katalog
                            </a>
                        </div>

                        <div class="kr-loket">
                            <h4>
                                <span class="material-symbols-outlined">location_on</span>
                                Lokasi Pengambilan Loket:
                            </h4>

                            <p>
                                Loket Kasir Grosir Bu Dewi, Jl. Karya Gang Cimacan Ujung No. 14.
                                Buka setiap hari 05.00 sampai 20.00 WIB.
                            </p>

                            <hr>

                            <h4>
                                <span class="material-symbols-outlined">payments</span>
                                Ketentuan Kasir:
                            </h4>

                            <p>
                                Pelanggan dipersilakan mengecek kualitas barang terlebih dahulu
                                sebelum bayar. Tidak melayani sistem bon atau utang.
                            </p>
                        </div>

                    </div>

                    <div class="kr-card kr-member">
                        <span class="kr-member__ico">
                            <span class="material-symbols-outlined">sell</span>
                        </span>

                        <div>
                            <b>Member <?= esc($user['nama']) ?></b>
                            <small>Dapatkan 1 Poin tiap kelipatan Rp 10.000</small>
                        </div>

                        <span class="kr-member__poin" id="krPoin">
                            +<?= $poin ?> Poin
                        </span>
                    </div>
                </aside>

            </div>
        </form>

        <?php endif; ?>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Navbar Pesanan Saya aktif di halaman keranjang.
    var menu = document.querySelector('.navbar__menu');

    if (menu) {
        menu.querySelectorAll(':scope > a').forEach(function (a) {
            a.classList.remove('active');
            a.removeAttribute('aria-current');
        });

        var link = menu.querySelector('a[href*="pelanggan/pesanan"]');

        if (link) {
            link.classList.add('active');
            link.setAttribute('aria-current', 'page');
        }
    }

    var form = document.getElementById('krForm');

    if (!form) {
        return;
    }

    var items = Array.prototype.slice.call(
        form.querySelectorAll('.kr-item')
    );

    var all = document.getElementById('krAll');

    var rp = function (n) {
        return 'Rp ' + Math.round(n)
            .toString()
            .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };

    var $ = function (id) {
        return document.getElementById(id);
    };

    // Simpan jumlah ke server dengan jeda 400 milidetik.
    var timers = {};

    function simpan(id, qty) {
        clearTimeout(timers[id]);

        timers[id] = setTimeout(function () {

            var tokenName = form.getAttribute('data-csrf');
            var tokenInput = form.querySelector(
                'input[name="' + tokenName + '"]'
            );

            var fd = new FormData();

            fd.append('id', id);
            fd.append('qty', qty);

            if (tokenInput) {
                fd.append(tokenName, tokenInput.value);
            }

            fetch(form.getAttribute('data-ubah'), {
                method: 'POST',
                body: fd,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function (r) {
                return r.json();
            })
            .then(function (j) {
                if (j && j.csrf && tokenInput) {
                    tokenInput.value = j.csrf;
                }
            })
            .catch(function () {});

        }, 400);
    }

    // Hitung subtotal dan ringkasan.
    function hitung() {

        var jenis = 0;
        var qtyTotal = 0;
        var sub = 0;

        items.forEach(function (it) {

            var harga = parseInt(
                it.getAttribute('data-harga'),
                10
            ) || 0;

            var inp = it.querySelector('.kr-in');
            var q = parseInt(inp.value, 10) || 1;

            it.querySelector('.kr-sub').textContent = rp(q * harga);

            if (it.querySelector('.kr-pilih').checked) {
                jenis++;
                qtyTotal += q;
                sub += q * harga;
            }
        });

        $('krJenis').textContent = jenis + ' Jenis';
        $('krQty').textContent = qtyTotal + ' Barang';
        $('krSub').textContent = rp(sub);
        $('krTotal').textContent = rp(sub);
        $('krPoin').textContent = '+' + Math.floor(sub / 10000) + ' Poin';
        $('krDicentang').textContent = jenis + ' produk dicentang';

        $('krLanjut').disabled = jenis === 0;

        if (all) {
            all.checked = jenis === items.length;
        }
    }

    // Kontrol kuantitas setiap produk.
    items.forEach(function (it) {

        var id = it.getAttribute('data-id');

        var maks = parseInt(
            it.getAttribute('data-maks'),
            10
        ) || 1;

        var inp = it.querySelector('.kr-in');
        var min = it.querySelector('.kr-min');
        var plus = it.querySelector('.kr-plus');

        function set(n) {

            n = parseInt(n, 10);

            if (isNaN(n) || n < 1) {
                n = 1;
            }

            if (n > maks) {
                n = maks;
            }

            inp.value = n;

            min.disabled = n <= 1;
            plus.disabled = n >= maks;

            hitung();
            simpan(id, n);
        }

        min.disabled = (parseInt(inp.value, 10) || 1) <= 1;
        plus.disabled = (parseInt(inp.value, 10) || 1) >= maks;

        min.addEventListener('click', function () {
            set((parseInt(inp.value, 10) || 1) - 1);
        });

        plus.addEventListener('click', function () {
            set((parseInt(inp.value, 10) || 0) + 1);
        });

        inp.addEventListener('change', function () {
            set(inp.value);
        });

        it.querySelector('.kr-pilih').addEventListener(
            'change',
            hitung
        );
    });

    // Pilih semua produk.
    if (all) {
        all.addEventListener('change', function () {

            items.forEach(function (it) {
                it.querySelector('.kr-pilih').checked = all.checked;
            });

            hitung();
        });
    }

    // Hapus produk terpilih dengan konfirmasi.
    $('krHapusPilih').addEventListener('click', function (e) {

        var n = items.filter(function (it) {
            return it.querySelector('.kr-pilih').checked;
        }).length;

        if (n === 0) {
            e.preventDefault();
            alert('Centang produk yang ingin dihapus dulu.');
            return;
        }

        if (!confirm('Hapus ' + n + ' produk terpilih dari keranjang?')) {
            e.preventDefault();
        }
    });

    hitung();
});
</script>

<?= $this->endSection() ?>