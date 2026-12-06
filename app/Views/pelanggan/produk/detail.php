<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
/**
 * DETAIL PRODUK (Pelanggan)
 * Lokasi: app/Views/pelanggan/produk/detail.php
 *
 * Data dari controller Pelanggan\Produk::detail():
 *   $p       = array produk (lihat controller untuk daftar key)
 *   $terkait = array produk terkait (maks 4)
 */
// Path gambar dapat berupa path relatif, subfolder, atau data URI fallback.
$img = static function ($file): string {
    $file = trim((string) $file);

    if ($file === '') {
        return '';
    }

    // URL eksternal dan data URI dipakai apa adanya.
    if (preg_match('#^(data:image/|https?://)#i', $file)) {
        return $file;
    }

    $file = str_replace('\\', '/', $file);
    $file = ltrim($file, '/');

    // Jika controller/helper sudah mengirim URL relatif hasil upload.
    if (str_starts_with($file, 'uploads/produk/')) {
        $nama = basename($file);
        if (is_file(FCPATH . 'uploads/produk/' . $nama)) {
            return base_url('uploads/produk/' . rawurlencode($nama));
        }
    }

    // Jika database hanya menyimpan nama file, prioritaskan folder upload.
    $nama = basename($file);
    if ($nama !== '' && is_file(FCPATH . 'uploads/produk/' . $nama)) {
        return base_url('uploads/produk/' . rawurlencode($nama));
    }

    // Pertahankan foto lama di assets/images dan subfoldernya.
    $relatif = $file;
    foreach (['public/assets/images/', 'assets/images/'] as $prefix) {
        if (str_starts_with($relatif, $prefix)) {
            $relatif = substr($relatif, strlen($prefix));
            break;
        }
    }

    if (!str_starts_with($relatif, 'produk/')) {
        $relatif = 'produk/' . $relatif;
    }

    $segmen = array_values(array_filter(
        explode('/', $relatif),
        static fn ($part) => $part !== '' && $part !== '.' && $part !== '..'
    ));

    $path = FCPATH . 'assets/images/' . implode('/', $segmen);
    if (is_file($path)) {
        return base_url(
            'assets/images/' .
            implode('/', array_map('rawurlencode', $segmen))
        );
    }

    // Biarkan helper yang sudah menghasilkan URL tetap kompatibel.
    return base_url(
        'assets/images/produk/' .
        implode('/', array_map('rawurlencode', array_filter(explode('/', $nama))))
    );
};
$rp  = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

$habis = $p['status'] === 'habis';
$maks  = $habis ? 0 : min((int) $p['maks_beli'], (int) $p['stok']);
$aksiKeranjang = base_url('pelanggan/keranjang/tambah');
?>
<style>
/* =========================================================
   PRODUK-DETAIL.CSS — Grosir Bu Dewi (halaman Detail Produk)
   Lokasi: public/assets/css/produk-detail.css
   Memakai variabel warna dari pelanggan.css (--purple, --peach, dst.)
   Semua class berawalan .pd- supaya tidak bentrok dengan halaman lain.
   ========================================================= */
body { overflow-x: clip; }

.pd { display: block; margin-top: -24px; }
.pd-wrap { width: min(1248px, calc(100% - 48px)); margin: 0 auto; padding: 0 0 64px; }
.pd .material-symbols-outlined { font-size: 20px; }

/* ===== BUTTONS ===== */
.pd-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 48px; padding: 0 20px; border: 0; border-radius: 12px; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; white-space: nowrap; transition: transform .2s, background .2s, box-shadow .2s; }
.pd-btn:hover { transform: translateY(-2px); }
.pd-btn--dark { background: var(--purple-dark); color: #fff; box-shadow: 0 8px 18px rgba(50, 36, 112, .25); }
.pd-btn--dark:hover { background: var(--purple); }
.pd-btn--beige { background: var(--beige); color: var(--purple-dark); }
.pd-btn--beige:hover { background: #eadfd2; }
.pd-btn--off { background: var(--beige); color: #a99a8b; cursor: not-allowed; width: 100%; }
.pd-btn--off:hover { transform: none; }
.pd-btn:focus-visible, .pd-thumb:focus-visible, .pd-qty button:focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; }

/* ===== BREADCRUMB & BADGES ===== */
.pd-top { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; padding: 34px 0 40px; }
.pd-crumb { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; font-size: 13px; color: var(--muted); }
.pd-crumb a { display: inline-flex; align-items: center; gap: 4px; }
.pd-crumb a:hover { color: var(--purple); }
.pd-crumb .material-symbols-outlined { font-size: 16px; }
.pd-crumb b { color: var(--purple); font-weight: 700; }
.pd-back { height: 44px; font-size: 14px; }

.pd-badges { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 42px; }
.pd-pill { display: inline-flex; align-items: center; gap: 6px; background: var(--beige); border-radius: 999px; padding: 5px 14px; font-size: 12.5px; font-weight: 700; color: var(--purple-dark); }
.pd-pill .material-symbols-outlined { font-size: 16px; color: var(--olive); }
.pd-pill i { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
.pd-pill--aman { background: #d5f5e3; color: #0f7a45; }
.pd-pill--terbatas { background: var(--yellow); color: #6b5200; }
.pd-pill--habis { background: #fdecea; color: #c0392b; }

/* ===== UTAMA ===== */
.pd-main { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 42px; align-items: start; }

/* galeri */
.pd-gal__main { border-radius: 24px; overflow: hidden; background: var(--beige); aspect-ratio: 1 / 1; }
.pd-gal__main img { width: 100%; height: 100%; object-fit: cover; display: block; }
.pd-thumbs { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin: 14px 0 18px; }
.pd-thumb { position: relative; padding: 0; border: 3px solid transparent; border-radius: 16px; overflow: hidden; background: var(--beige); aspect-ratio: 1 / 1; cursor: pointer; transition: border-color .2s, transform .2s; box-shadow: 0 4px 12px rgba(50, 36, 112, .08); }
.pd-thumb:hover { transform: translateY(-2px); }
.pd-thumb.is-on { border-color: var(--purple-dark); }
.pd-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.pd-thumb span { position: absolute; left: 6px; right: 6px; bottom: 6px; background: rgba(255, 255, 255, .92); border-radius: 8px; padding: 3px 4px; font-size: 11px; font-weight: 700; color: var(--purple-dark); text-align: center; }
.pd-feats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.pd-feat { background: var(--peach); border-radius: 16px; padding: 18px; box-shadow: 0 4px 12px rgba(50, 36, 112, .05); }
.pd-feat .material-symbols-outlined { color: var(--purple-dark); margin-bottom: 8px; display: block; }
.pd-feat h4 { font-family: inherit; font-weight: 700; font-size: 16px; color: var(--purple-dark); margin-bottom: 4px; }
.pd-feat p { font-size: 13px; color: var(--muted); line-height: 1.5; }

/* info */
.pd-meta { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
.pd-cat { background: var(--beige); border-radius: 8px; padding: 6px 12px; font-size: 12px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: var(--purple-dark); }
.pd-sku { display: inline-flex; align-items: center; gap: 8px; font-size: 11.5px; font-weight: 700; letter-spacing: .5px; color: var(--muted); }
.pd-sku i { width: 4px; height: 4px; border-radius: 50%; background: #c9bfd9; }
.pd-sku b { color: var(--purple); }
.pd-info h1 { font-size: 42px; line-height: 1.15; color: var(--purple-dark); margin-bottom: 10px; }
.pd-sub { font-size: 18px; font-style: italic; color: #5d5170; margin-bottom: 16px; }
.pd-sub + .pd-price { margin-top: 26px; }

.pd-rate { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; font-size: 14px; color: #5d5170; margin-bottom: 26px; }
.pd-stars { display: inline-flex; color: var(--gold); }
.pd-stars .material-symbols-outlined { font-size: 20px; font-variation-settings: 'FILL' 1; }
.pd-rate b { font-size: 16px; color: var(--purple-dark); }
.pd-rate a { text-decoration: underline; text-underline-offset: 3px; color: #5d5170; }
.pd-rate a:hover { color: var(--purple); }
.pd-sep { width: 1px; height: 14px; background: #d9cfe5; }
.pd-sold { display: inline-flex; align-items: center; gap: 4px; font-size: 13px; font-weight: 700; color: #6b5200; }
.pd-sold .material-symbols-outlined { font-size: 16px; }

/* harga */
.pd-price { background: #fff; border-radius: 22px; padding: 26px 28px; box-shadow: 0 8px 24px rgba(50, 36, 112, .08); margin-bottom: 30px; }
.pd-price__row { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.pd-price__row--sm { margin-top: 14px; font-size: 13.5px; }
.pd-price strong { font-family: var(--serif); font-weight: 400; font-size: 58px; line-height: 1; color: var(--purple-dark); }
.pd-price__row > div span { font-size: 17px; color: #5d5170; margin-left: 8px; }
.pd-tagprice { font-style: normal; background: var(--yellow); color: #6b5200; border-radius: 8px; padding: 6px 12px; font-size: 11.5px; font-weight: 700; letter-spacing: .5px; }
.pd-stok { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; color: #0f7a45; }
.pd-stok--habis { color: #c0392b; }
.pd-muted { color: #5d5170; }

.pd-h2 { font-size: 24px; color: var(--purple-dark); margin-bottom: 16px; }
.pd-desc { font-size: 15.5px; line-height: 1.7; color: #4b4260; margin-bottom: 26px; }

.pd-spec { display: grid; grid-template-columns: 1fr 1fr; gap: 0 28px; background: var(--beige); border-radius: 22px; padding: 14px 24px; margin-bottom: 26px; }
.pd-spec__item { display: grid; grid-template-columns: 96px 1fr; gap: 10px; align-items: center; padding: 14px 0; min-height: 70px; font-size: 13px; color: #5d5170; }
.pd-spec__item b { font-size: 16px; font-weight: 700; color: var(--purple-dark); line-height: 1.3; }
.pd-spec__item b.is-green { color: #0f7a45; }

/* pesan */
.pd-order { background: #fff; border-radius: 22px; padding: 24px 26px; box-shadow: 0 8px 24px rgba(50, 36, 112, .08); }
.pd-order__head { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
.pd-order__head h3 { font-size: 18px; font-family: inherit; font-weight: 700; color: var(--purple-dark); margin-bottom: 2px; }
.pd-order__head small { font-size: 13px; color: #5d5170; }
.pd-qty { display: inline-flex; align-items: center; border: 3px solid var(--beige); border-radius: 16px; padding: 3px; background: #fff; }
.pd-qty button { width: 48px; height: 44px; border: 0; border-radius: 12px; background: var(--beige); color: var(--purple-dark); display: grid; place-items: center; cursor: pointer; transition: background .2s; }
.pd-qty button:hover:not(:disabled) { background: #eadfd2; }
.pd-qty button:disabled { opacity: .5; cursor: not-allowed; }
.pd-qty input { width: 56px; border: 0; background: none; text-align: center; font: inherit; font-size: 18px; font-weight: 700; color: var(--purple-dark); -moz-appearance: textfield; appearance: textfield; outline: 0; }
.pd-qty input::-webkit-outer-spin-button, .pd-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
.pd-limit { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #5d5170; margin: 16px 0; }
.pd-limit .material-symbols-outlined { font-size: 16px; }

.pd-total { display: flex; justify-content: space-between; align-items: center; gap: 12px; background: var(--peach); border-radius: 16px; padding: 18px 22px; margin-bottom: 20px; }
.pd-total span { font-size: 13.5px; color: #5d5170; }
.pd-total small { display: block; font-size: 11.5px; font-weight: 700; letter-spacing: .4px; color: #6b5200; margin-top: 4px; }
.pd-total__r { text-align: right; }
.pd-total__r strong { font-family: var(--serif); font-weight: 400; font-size: 32px; color: var(--purple-dark); line-height: 1.1; }
.pd-total__r small { color: #0f7a45; }

.pd-act { display: grid; grid-template-columns: 1fr 1fr 50px; gap: 12px; align-items: center; }
.pd-act .pd-btn { height: 54px; }
.pd-act .pd-btn--cart { height: 80px; white-space: normal; line-height: 1.3; justify-content: flex-start; gap: 18px; padding: 0 22px; text-align: left; }
.pd-fav { width: 50px; height: 50px !important; padding: 0; }
.pd-fav.is-on { background: #fdecea; color: #e5383b; }
.pd-fav.is-on .material-symbols-outlined { font-variation-settings: 'FILL' 1; }
.pd-act .pd-btn--off { grid-column: 1 / 3; }

/* ===== SOP ===== */
.pd-sop { background: var(--peach); border-radius: 32px; padding: 34px; margin-top: 56px; }
.pd-sop__head { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 26px; }
.pd-sop__ico { width: 58px; height: 58px; border-radius: 16px; background: var(--purple-dark); color: #fff; display: grid; place-items: center; flex-shrink: 0; }
.pd-sop__ico .material-symbols-outlined { font-size: 30px; }
.pd-sop__ttl { flex: 1; min-width: 260px; }
.pd-sop__ttl small { font-size: 11px; font-weight: 700; letter-spacing: 1px; color: #6b5200; }
.pd-sop__ttl h2 { font-size: 27px; color: var(--purple-dark); }
.pd-nokurir { display: inline-flex; align-items: center; gap: 8px; background: #fdecea; color: #c0392b; border-radius: 999px; padding: 10px 18px; font-size: 12px; font-weight: 700; letter-spacing: .3px; }
.pd-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
.pd-step { background: #fff; border-radius: 20px; padding: 22px; box-shadow: 0 6px 18px rgba(50, 36, 112, .05); }
.pd-step__top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; color: var(--purple); }
.pd-step__no { width: 34px; height: 34px; border-radius: 50%; background: var(--beige); color: var(--purple-dark); display: grid; place-items: center; font-weight: 700; font-size: 14px; }
.pd-step h4 { font-size: 17px; font-family: inherit; font-weight: 700; color: var(--purple-dark); margin-bottom: 8px; }
.pd-step p { font-size: 13px; line-height: 1.65; color: var(--muted); }

/* ===== TERKAIT ===== */
.pd-rel { margin-top: 56px; }
.pd-rel__head { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; flex-wrap: wrap; margin-bottom: 24px; }
.pd-rel__head small { font-size: 11px; font-weight: 700; letter-spacing: 1px; color: #6b5200; }
.pd-rel__head h2 { font-size: 34px; line-height: 1.15; color: var(--purple-dark); max-width: 560px; margin: 4px 0 6px; }
.pd-rel__head p { font-size: 14px; color: #5d5170; }
.pd-rel__all { display: inline-flex; align-items: center; gap: 6px; font-size: 15px; font-weight: 700; color: var(--purple-dark); }
.pd-rel__all:hover { color: var(--purple); }
.pd-rel__grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
.pd-card { background: #fff; border-radius: 20px; padding: 16px; box-shadow: 0 6px 18px rgba(50, 36, 112, .06); display: flex; flex-direction: column; }
.pd-card__img { position: relative; display: block; aspect-ratio: 1 / 0.95; border-radius: 14px; overflow: hidden; background: var(--beige); margin-bottom: 14px; }
.pd-card__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .35s; }
.pd-card:hover .pd-card__img img { transform: scale(1.04); }
.pd-card__st { position: absolute; right: 8px; bottom: 8px; border-radius: 6px; padding: 3px 9px; font-size: 11px; font-weight: 700; background: #d5f5e3; color: #0f7a45; }
.pd-card__st--terbatas { background: var(--yellow); color: #6b5200; }
.pd-card__over { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); background: #e5383b; color: #fff; border-radius: 8px; padding: 6px 14px; font-size: 12px; font-weight: 700; letter-spacing: .5px; }
.pd-card small { font-size: 11px; font-weight: 700; letter-spacing: .5px; color: var(--muted); margin-bottom: 4px; }
.pd-card h4 { font-family: inherit; font-weight: 700; font-size: 16px; line-height: 1.3; color: var(--purple-dark); margin-bottom: 8px; min-height: 42px; }
.pd-card__price { margin-bottom: 14px; }
.pd-card__price b { font-family: var(--serif); font-weight: 400; font-size: 24px; color: var(--purple-dark); }
.pd-card__price span { font-size: 12.5px; color: var(--muted); margin-left: 4px; }
.pd-card__act { display: flex; gap: 8px; margin-top: auto; }
.pd-card__act .pd-btn { height: 44px; flex: 1; }
.pd-card__act .pd-btn--ico { flex: 0 0 44px; padding: 0; }
.pd-card.is-habis .pd-card__img img, .pd-card.is-habis h4, .pd-card.is-habis .pd-card__price { opacity: .55; }
.pd-card.is-habis .pd-card__img img { filter: grayscale(.8); }

/* Memastikan tombol Beli Sekarang selalu terlihat */
#pdForm .pd-act button[name="beli_sekarang"] {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;

    width: 100% !important;
    min-width: 0 !important;
    height: 80px !important;
    padding: 12px 16px !important;

    background-color: #2a1d6e !important;
    color: #ffffff !important;

    border: none !important;
    border-radius: 16px !important;

    font-size: 14px !important;
    font-weight: 700 !important;
    line-height: 1.4 !important;

    opacity: 1 !important;
    visibility: visible !important;
    cursor: pointer !important;

    box-shadow: 0 8px 18px rgba(50, 36, 112, .25) !important;
}

#pdForm .pd-act button[name="beli_sekarang"]:hover {
    background-color: #49349a !important;
    color: #ffffff !important;
    transform: translateY(-2px);
}

#pdForm .pd-act button[name="beli_sekarang"] .material-symbols-outlined {
    color: #ffffff !important;
    font-size: 20px;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1000px) {
    .pd-main { grid-template-columns: 1fr; gap: 36px; }
    .pd-steps, .pd-rel__grid { grid-template-columns: repeat(2, 1fr); }
    .pd-info h1 { font-size: 38px; }
}
@media (max-width: 650px) {
    .pd-wrap { padding: 0 16px 48px; }
    .pd-info h1 { font-size: 32px; }
    .pd-price strong { font-size: 44px; }
    .pd-feats, .pd-spec { grid-template-columns: 1fr; }
    .pd-act { grid-template-columns: 1fr 50px; }
    .pd-act .pd-btn--cart { grid-column: 1 / -1; height: 56px; }
    .pd-act .pd-btn--off { grid-column: 1 / 2; }
    .pd-sop { padding: 24px 18px; }
    .pd-steps, .pd-rel__grid { grid-template-columns: 1fr; }
    .pd-rel__head h2 { font-size: 28px; }
}

</style>

<div class="pd">
    <div class="pd-wrap">

        <!-- ===== BREADCRUMB ===== -->
        <div class="pd-top">
            <nav class="pd-crumb" aria-label="Breadcrumb">
                <a href="<?= base_url('pelanggan/dashboard') ?>"><span class="material-symbols-outlined">home</span>Beranda</a>
                <span class="material-symbols-outlined">chevron_right</span>
                <a href="<?= base_url('pelanggan/katalog') ?>">Katalog Produk</a>
                <span class="material-symbols-outlined">chevron_right</span>
                <a href="<?= base_url('pelanggan/katalog?kategori=' . $p['kat_id']) ?>"><?= esc($p['kat']) ?></a>
                <span class="material-symbols-outlined">chevron_right</span>
                <b><?= esc($p['nama']) ?></b>
            </nav>
            <a href="<?= base_url('pelanggan/katalog') ?>" class="pd-btn pd-btn--beige pd-back"><span class="material-symbols-outlined">arrow_back</span>Kembali ke Katalog</a>
        </div>

        <div class="pd-badges">
            <span class="pd-pill"><span class="material-symbols-outlined">verified</span>100% Asli &amp; Alami</span>
            <span class="pd-pill pd-pill--<?= $p['status'] ?>"><i></i><?= esc($p['status_teks']) ?></span>
        </div>

        <!-- ===== UTAMA: GALERI + INFO ===== -->
        <div class="pd-main">

            <!-- Galeri -->
            <div class="pd-gal">
                <div class="pd-gal__main">
                    <img id="pdMainImg" src="<?= $img($p['galeri'][0][0]) ?>" alt="<?= esc($p['nama']) ?>">
                </div>
                <?php if (count($p['galeri']) > 1): ?>
                <div class="pd-thumbs">
                    <?php foreach ($p['galeri'] as $i => [$file, $label]): ?>
                        <button type="button" class="pd-thumb <?= $i === 0 ? 'is-on' : '' ?>" data-src="<?= $img($file) ?>" aria-label="Lihat foto <?= esc($label) ?>">
                            <img src="<?= $img($file) ?>" alt="<?= esc($label) ?>" loading="lazy">
                            <span><?= esc($label) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="pd-feats">
                    <?php foreach ($p['fitur'] as [$ikon, $judul, $teks]): ?>
                        <div class="pd-feat">
                            <span class="material-symbols-outlined"><?= $ikon ?></span>
                            <h4><?= esc($judul) ?></h4>
                            <p><?= esc($teks) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Info -->
            <div class="pd-info">
                <div class="pd-meta">
                    <span class="pd-cat"><?= esc($p['kat']) ?></span>
                    <span class="pd-sku">SKU: <?= esc($p['sku']) ?> <i></i> <b>Kategori Terverifikasi</b></span>
                </div>
                <h1><?= esc($p['nama']) ?></h1>
                <p class="pd-sub"><?= esc($p['subtitle']) ?></p>

                <?php if (! empty($p['rating'])): ?>
                <div class="pd-rate">
                    <span class="pd-stars" aria-label="Rating <?= esc($p['rating']) ?> dari 5">
                        <?php for ($i = 0; $i < 5; $i++): ?><span class="material-symbols-outlined">star</span><?php endfor; ?>
                    </span>
                    <b><?= esc($p['rating']) ?></b>
                    <span class="pd-sep"></span>
                    <a href="#"><?= esc($p['ulasan']) ?> Ulasan Nyata Pelanggan</a>
                    <span class="pd-sep"></span>
                    <span class="pd-sold"><span class="material-symbols-outlined">local_fire_department</span><?= esc($p['terjual']) ?></span>
                </div>
                <?php endif; ?>

                <!-- Harga -->
                <div class="pd-price">
                    <div class="pd-price__row">
                        <div><strong><?= $rp($p['harga']) ?></strong><span>/ <?= esc($p['satuan']) ?></span></div>
                        <em class="pd-tagprice">HARGA ECERAN TOKO</em>
                    </div>
                    <div class="pd-price__row pd-price__row--sm">
                        <?php if ($habis): ?>
                            <span class="pd-stok pd-stok--habis"><span class="material-symbols-outlined">cancel</span>Stok sedang kosong</span>
                            <span class="pd-muted">Hubungi CS untuk info restock</span>
                        <?php else: ?>
                            <span class="pd-stok"><span class="material-symbols-outlined">check_circle</span>Tersedia di Toko (Siap Diambil Hari Ini)</span>
                            <span class="pd-muted"><?= $p['status'] === 'terbatas' ? 'Stok terbatas, sisa ' . (int) $p['stok'] . ' ' . esc($p['satuan']) : 'Stok kasir aman untuk pesanan' ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Deskripsi -->
                <h2 class="pd-h2">Deskripsi Mutu &amp; Kualitas</h2>
                <p class="pd-desc"><?= esc($p['desc']) ?></p>

                <!-- Spesifikasi -->
                <div class="pd-spec">
                    <?php foreach ($p['spesifikasi'] as [$label, $nilai, $hijau]): ?>
                        <div class="pd-spec__item">
                            <span><?= esc($label) ?></span>
                            <b class="<?= $hijau ? 'is-green' : '' ?>"><?= esc($nilai) ?></b>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pesan -->
                <form method="post" action="<?= $aksiKeranjang ?>" id="pdForm" class="pd-order" data-harga="<?= (int) $p['harga'] ?>" data-maks="<?= $maks ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_barang" value="<?= (int) $p['id'] ?>">

                    <div class="pd-order__head">
                        <div>
                            <h3>Tentukan Jumlah Pesanan</h3>
                            <small>Satuan Kemasan: <?= esc($p['satuan_lengkap']) ?></small>
                        </div>
                        <div class="pd-qty">
                            <button type="button" id="pdMin" aria-label="Kurangi" <?= $habis ? 'disabled' : '' ?>><span class="material-symbols-outlined">remove</span></button>
                            <input type="number" name="jumlah" id="pdQty" value="<?= $habis ? 0 : 1 ?>" min="1" max="<?= $maks ?>" <?= $habis ? 'disabled' : '' ?> aria-label="Jumlah">
                            <button type="button" id="pdPlus" aria-label="Tambah" <?= $habis ? 'disabled' : '' ?>><span class="material-symbols-outlined">add</span></button>
                        </div>
                    </div>

                    <p class="pd-limit"><span class="material-symbols-outlined">info</span>Maksimal pemesanan online <?= (int) $p['maks_beli'] ?> <?= esc(strtolower($p['satuan'])) ?> per transaksi self pick-up.</p>

                    <div class="pd-total">
                        <div>
                            <span>Total Estimasi Pembayaran:</span>
                            <small id="pdRumus"><?= $habis ? '-' : '1 × ' . $rp($p['harga']) . ' (Harga Retail)' ?></small>
                        </div>
                        <div class="pd-total__r">
                            <strong id="pdTotal"><?= $habis ? 'Rp 0' : $rp($p['harga']) ?></strong>
                            <small>Bebas Biaya Kemas Loket</small>
                        </div>
                    </div>

                    <div class="pd-act">
                        <?php if ($habis): ?>
                            <button type="button" class="pd-btn pd-btn--off" disabled><span class="material-symbols-outlined">remove_shopping_cart</span>Stok Kosong</button>
                        <?php else: ?>
                            <button type="submit" class="pd-btn pd-btn--beige pd-btn--cart"><span class="material-symbols-outlined">add_shopping_cart</span>+ Tambah ke Keranjang</button>
                            <button type="submit" class="pd-btn pd-btn--dark" name="beli_sekarang" value="1"><span class="material-symbols-outlined">bolt</span>Beli Sekarang</button>
                        <?php endif; ?>
                        <button type="button" class="pd-btn pd-btn--beige pd-fav" id="pdFav" aria-label="Simpan ke favorit" aria-pressed="false"><span class="material-symbols-outlined">favorite</span></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===== SOP SELF PICK-UP ===== -->
        <section class="pd-sop">
            <div class="pd-sop__head">
                <span class="pd-sop__ico"><span class="material-symbols-outlined">storefront</span></span>
                <div class="pd-sop__ttl">
                    <small>STANDARD OPERATING PROCEDURE</small>
                    <h2>Ambil Pesanan Langsung di Meja Kasir Grosir Bu Dewi</h2>
                </div>
                <span class="pd-nokurir"><span class="material-symbols-outlined">no_crash</span>TIDAK Melayani Pengiriman Kurir / Ojol</span>
            </div>
            <div class="pd-steps">
                <div class="pd-step">
                    <div class="pd-step__top"><span class="pd-step__no">1</span><span class="material-symbols-outlined">timer</span></div>
                    <h4>Disiapkan Cepat</h4>
                    <p>Pesanan Anda disiapkan oleh staf gudang kami dalam waktu 15 - 30 menit setelah klik checkout.</p>
                </div>
                <div class="pd-step">
                    <div class="pd-step__top"><span class="pd-step__no">2</span><span class="material-symbols-outlined">directions_walk</span></div>
                    <h4>Loket Khusus Mandiri</h4>
                    <p>Langsung menuju meja loket Pick-up di Jl. Raya Pasar Grosir No. 42 tanpa perlu antre di kasir eceran umum.</p>
                </div>
                <div class="pd-step">
                    <div class="pd-step__top"><span class="pd-step__no">3</span><span class="material-symbols-outlined">schedule</span></div>
                    <h4>Jam Ambil Luas</h4>
                    <p>Buka setiap hari (Senin s/d Minggu) pukul 08.00 s/d 19.30 WIB. Bebas ambil barang kapan saja di jam operasional.</p>
                </div>
                <div class="pd-step">
                    <div class="pd-step__top"><span class="pd-step__no">4</span><span class="material-symbols-outlined">payments</span></div>
                    <h4>Bayar di Loket Kasir</h4>
                    <p>Fleksibel &amp; aman. Lakukan pembayaran saat cek fisik barang dengan Tunai atau scan QRIS kasir.</p>
                </div>
            </div>
        </section>

        <!-- ===== PRODUK TERKAIT ===== -->
        <?php if (! empty($terkait)): ?>
        <section class="pd-rel">
            <div class="pd-rel__head">
                <div>
                    <small>KULAKAN HEMAT SEKALIGUS</small>
                    <h2>Produk Sembako Terkait &amp; Kebutuhan Dapur</h2>
                    <p>Lengkapi stok belanja dapur dan usaha Anda dengan harga grosir terbaik kami.</p>
                </div>
                <a href="<?= base_url('pelanggan/katalog?kategori=' . $p['kat_id']) ?>" class="pd-rel__all">Lihat Semua <?= esc($p['kat']) ?> <span class="material-symbols-outlined">arrow_forward</span></a>
            </div>
            <div class="pd-rel__grid">
                <?php foreach ($terkait as $t): $tHabis = $t['status'] === 'habis'; ?>
                    <article class="pd-card <?= $tHabis ? 'is-habis' : '' ?>">
                        <a href="<?= base_url('pelanggan/produk/' . $t['id']) ?>" class="pd-card__img">
                            <img src="<?= $img($t['foto']) ?>" alt="<?= esc($t['nama']) ?>" loading="lazy">
                            <?php if ($tHabis): ?>
                                <span class="pd-card__over">STOK HABIS</span>
                            <?php else: ?>
                                <span class="pd-card__st pd-card__st--<?= $t['status'] ?>"><?= esc($t['status_teks']) ?></span>
                            <?php endif; ?>
                        </a>
                        <small>SKU: <?= esc($t['sku']) ?></small>
                        <h4><a href="<?= base_url('pelanggan/produk/' . $t['id']) ?>"><?= esc($t['nama']) ?></a></h4>
                        <div class="pd-card__price"><b><?= $rp($t['harga']) ?></b><span>/ <?= esc($t['satuan']) ?></span></div>
                        <form method="post" action="<?= $aksiKeranjang ?>" class="pd-card__act">
                            <?= csrf_field() ?>
                            <?php if ($tHabis): ?>
                                <button type="button" class="pd-btn pd-btn--off" disabled>Stok Kosong</button>
                            <?php else: ?>
                                <a href="<?= base_url('pelanggan/produk/' . $t['id']) ?>" class="pd-btn pd-btn--beige">Detail</a>
                                <button type="submit" class="pd-btn pd-btn--dark pd-btn--ico" name="id_barang" value="<?= (int) $t['id'] ?>" aria-label="Tambah ke keranjang"><span class="material-symbols-outlined">add_shopping_cart</span></button>
                            <?php endif; ?>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    </div>
</div>

<script>
/* =========================================================
   PRODUK-DETAIL.JS — Grosir Bu Dewi
   Lokasi: public/assets/js/produk-detail.js
   Hanya kenyamanan UI (galeri, jumlah, total). Validasi stok & harga
   yang sebenarnya tetap diproses di server (Keranjang.php).
   ========================================================= */
document.addEventListener('DOMContentLoaded', function () {

    // Navbar: "Katalog" tetap menyala (detail produk bagian dari katalog)
    var menu = document.querySelector('.nb__menu');
    if (menu) {
        menu.querySelectorAll(':scope > a').forEach(function (a) {
            a.classList.remove('is-on');
            a.removeAttribute('aria-current');
        });
        var link = menu.querySelector('a[href*="pelanggan/katalog"]');
        if (link) {
            link.classList.add('is-on');
            link.setAttribute('aria-current', 'page');
        }
    }

    // Galeri: klik thumbnail -> ganti foto utama
    var main = document.getElementById('pdMainImg');
    var thumbs = document.querySelectorAll('.pd-thumb');
    thumbs.forEach(function (t) {
        t.addEventListener('click', function () {
            if (main) main.src = t.getAttribute('data-src');
            thumbs.forEach(function (x) { x.classList.remove('is-on'); });
            t.classList.add('is-on');
        });
    });

    // Jumlah & total estimasi
    var form = document.getElementById('pdForm');
    if (form) {
        var qty = document.getElementById('pdQty');
        var harga = parseInt(form.getAttribute('data-harga'), 10) || 0;
        var maks = parseInt(form.getAttribute('data-maks'), 10) || 0;
        var total = document.getElementById('pdTotal');
        var rumus = document.getElementById('pdRumus');

        var rp = function (n) { return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

        var hitung = function () {
            if (!qty || qty.disabled) return;
            var n = parseInt(qty.value, 10);
            if (isNaN(n) || n < 1) n = 1;
            if (maks && n > maks) n = maks;
            qty.value = n;
            if (total) total.textContent = rp(n * harga);
            if (rumus) rumus.textContent = n + ' × ' + rp(harga) + ' (Harga Retail)';
        };

        var minus = document.getElementById('pdMin');
        var plus = document.getElementById('pdPlus');
        if (minus) minus.addEventListener('click', function () { qty.value = (parseInt(qty.value, 10) || 1) - 1; hitung(); });
        if (plus) plus.addEventListener('click', function () { qty.value = (parseInt(qty.value, 10) || 0) + 1; hitung(); });
        if (qty) {
            qty.addEventListener('change', hitung);
            qty.addEventListener('input', function () {
                var n = parseInt(qty.value, 10);
                if (!isNaN(n) && total) total.textContent = rp(Math.min(Math.max(n, 1), maks || n) * harga);
            });
        }
    }

    // Favorit: tampilan saja (belum disimpan ke database)
    var fav = document.getElementById('pdFav');
    if (fav) {
        fav.addEventListener('click', function () {
            var on = fav.classList.toggle('is-on');
            fav.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }
});

</script>
<?= $this->endSection() ?>