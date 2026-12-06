<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
/**
 * BUAT PESANAN PELANGGAN
 * Lokasi: app/Views/pelanggan/pesanan/buat-pesanan.php
 *
 * Data dari controller (Pelanggan\Pesanan::buat):
 *   $items       : [['id','nama','kategori','keterangan','satuan','harga','qty','foto'], ...]
 *   $user        : ['nama','email','whatsapp','level']
 *   $pesananBaru : (opsional) data pesanan yang baru dibuat -> tampil panel sukses
 *   $demo        : (opsional) true -> tampil panel "Simulasi" seperti di Figma
 *   $toko        : (opsional) override info toko
 */
$rp = static fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

$items = $items ?? [];
$user  = $user ?? [];
$demo  = ! empty($demo);

$namaP   = trim((string) ($user['nama'] ?? session('nama') ?? 'Pelanggan'));
$email   = (string) ($user['email'] ?? session('email') ?? '-');
$wa      = (string) ($user['whatsapp'] ?? session('whatsapp') ?? '-');
$level   = strtolower((string) ($user['level'] ?? session('level') ?? ''));
$tier    = in_array($level, ['bronze', 'silver', 'gold', 'platinum'], true) ? ucfirst($level) : 'Silver';

$toko = array_merge([
    'alamat'   => 'Jl. Karya Gang Cimacan Ujung No. 14',
    'kota'     => 'Kota Bandung',
    'buka'     => '05:00',
    'tutup'    => '20:00',
    'wa_admin' => '6283851730071',
], $toko ?? []);

$totalJenis = count($items);
$totalQty   = 0;
$subtotal   = 0;
foreach ($items as $it) {
    $totalQty += (int) $it['qty'];
    $subtotal += (float) $it['harga'] * (int) $it['qty'];
}
$poin = intdiv((int) $subtotal, 10000); // 1 poin tiap kelipatan Rp 10.000 (sama dengan keranjang)

// Panel sukses: data asli (setelah submit) atau contoh Figma (mode demo)
$sukses = $pesananBaru ?? null;
if ($sukses === null && $demo) {
    $sukses = [
        'kode'     => 'ORD-2026-0842',
        'waktu'    => '18 Mei 2026, 09:30 WIB',
        'total'    => $subtotal,
        'metode'   => 'QRIS / Tunai di Kasir',
        'whatsapp' => $wa,
        'alamat'   => $toko['alamat'],
        'tutup'    => $toko['tutup'],
    ];
}
$tampilForm = empty($pesananBaru);
$langkah    = $tampilForm ? 2 : 3;
$metodeLama = old('metode_bayar', 'qris');
$mapsUrl    = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($toko['alamat'] . ', ' . $toko['kota']);
$waAdmin    = 'https://wa.me/' . preg_replace('/\D/', '', $toko['wa_admin']);
?>
<style>
/* BUAT PESANAN — semua class berawalan .bp */
.bp { --ink: var(--purple-dark, #2a1d6e); --mut: #5d5170; --line: #ebe1d7; --tile: #f7efe6; --gold: #6b5200; --yel: var(--yellow, #ffd93d); --grn: #0b7a4b; font-family: var(--sans, 'DM Sans', sans-serif); color: var(--ink); background: #fef6f0; }
.bp *, .bp *::before, .bp *::after { box-sizing: border-box; }
.bp a { color: inherit; }
.bp .material-symbols-outlined { font-size: 20px; }
.bp-wrap { max-width: 1280px; margin: 0 auto; padding: 0 48px; }

/* Bar info */
.bp-bar { background: #fdf0c2; border-bottom: 1px solid #f4e3a6; }
.bp-bar__in { max-width: 1280px; margin: 0 auto; padding: 12px 48px; display: flex; align-items: center; justify-content: space-between; gap: 16px; font-size: 13px; color: #5d4a00; }
.bp-bar__l { display: flex; align-items: center; gap: 10px; }
.bp-bar__l .material-symbols-outlined { color: var(--gold); font-size: 20px; }
.bp-bar__l b { color: var(--ink); }
.bp-bar__r { display: inline-flex; align-items: center; gap: 8px; background: #fff; border-radius: 999px; padding: 6px 14px; font-weight: 600; color: var(--ink); white-space: nowrap; }
.bp-dot { width: 8px; height: 8px; border-radius: 50%; background: #16a34a; display: inline-block; }

/* Hero */
.bp-hero { background: #fbf1e7; padding: 28px 0 40px; }
.bp-hero__row { display: flex; justify-content: space-between; align-items: flex-end; gap: 32px; flex-wrap: wrap; }
.bp-crumb { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: var(--mut); margin-bottom: 18px; }
.bp-crumb a { text-decoration: none; }
.bp-crumb a:hover { color: var(--ink); }
.bp-crumb .material-symbols-outlined { font-size: 16px; }
.bp-crumb b { color: var(--ink); }
.bp-tag { display: inline-flex; align-items: center; gap: 6px; background: #f0e4d8; border-radius: 8px; padding: 4px 10px; font-size: 11px; font-weight: 700; letter-spacing: .3px; margin-bottom: 10px; }
.bp-tag .material-symbols-outlined { font-size: 15px; }
.bp-title { font-family: var(--serif, 'DM Serif Display', serif); font-size: 40px; font-weight: 400; line-height: 1.1; margin: 0 0 10px; }
.bp-lead { margin: 0; max-width: 520px; font-size: 14.5px; line-height: 1.55; color: var(--mut); }

/* Stepper */
.bp-steps { display: flex; align-items: center; gap: 8px; list-style: none; margin: 0; padding: 10px; background: rgba(255, 255, 255, .7); border-radius: 20px; }
.bp-steps li { display: flex; align-items: center; gap: 8px; }
.bp-steps li + li::before { content: '–'; color: #cdbfb1; }
.bp-step { display: flex; align-items: center; gap: 10px; border-radius: 14px; padding: 10px 14px; font-size: 12px; font-weight: 700; letter-spacing: .4px; background: var(--tile); color: var(--ink); }
.bp-step__n { width: 26px; height: 26px; border-radius: 50%; display: grid; place-items: center; font-size: 12px; font-weight: 800; background: #fff; color: var(--mut); flex-shrink: 0; }
.bp-step__n .material-symbols-outlined { font-size: 16px; }
.bp-step small { display: block; margin-top: 2px; font-size: 9px; letter-spacing: 1px; color: var(--yel); }
.bp-step.is-done .bp-step__n { background: #16a34a; color: #fff; }
.bp-step.is-now { background: var(--ink); color: #fff; box-shadow: 0 6px 16px rgba(50, 36, 112, .25); }
.bp-step.is-now .bp-step__n { background: var(--yel); color: var(--ink); }
.bp-step.is-next { background: transparent; color: #b8aca0; }

/* Layout utama */
.bp-main { padding: 32px 0 56px; }
.bp-grid { display: grid; grid-template-columns: minmax(0, 1fr) 372px; gap: 32px; align-items: start; }
.bp-aside { position: sticky; top: 100px; }
.bp-card { background: #fff; border: 1px solid #f1e6db; border-radius: 24px; padding: 28px; box-shadow: 0 6px 24px rgba(50, 36, 112, .05); margin-bottom: 24px; }
.bp-head { display: flex; align-items: center; gap: 14px; }
.bp-ico { width: 48px; height: 48px; border-radius: 14px; background: var(--tile); display: grid; place-items: center; color: var(--ink); flex-shrink: 0; }
.bp-ico .material-symbols-outlined { font-size: 24px; }
.bp-ico--y { background: #fff3c4; color: var(--gold); }
.bp-h { font-size: 20px; font-weight: 700; margin: 0; line-height: 1.2; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.bp-h small { font-size: 13px; font-weight: 500; color: var(--mut); }
.bp-sub { margin: 4px 0 0; font-size: 13px; color: var(--mut); line-height: 1.4; }
.bp-head__r { margin-left: auto; }
.bp-link { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: var(--ink); text-decoration: none; white-space: nowrap; }
.bp-link .material-symbols-outlined { font-size: 16px; }
.bp-link:hover { text-decoration: underline; }
.bp-hr { border: 0; border-top: 1px solid var(--line); margin: 18px 0; }
.bp-chip { display: inline-flex; align-items: center; gap: 5px; border-radius: 999px; padding: 3px 10px; font-size: 10.5px; font-weight: 800; letter-spacing: .3px; }
.bp-chip .material-symbols-outlined { font-size: 13px; }
.bp-chip--g { background: #d9f6e6; color: var(--grn); }
.bp-chip--y { background: var(--yel); color: var(--ink); }
.bp-chip--o { border: 1px solid #b7e4cc; background: #f1fbf6; color: var(--grn); }

/* Flash error */
.bp-alert { background: #fdeceb; border: 1px solid #f6cfcb; color: #a3281d; border-radius: 14px; padding: 12px 16px; font-size: 13px; font-weight: 600; margin-bottom: 20px; display: flex; gap: 10px; align-items: center; }

/* Informasi pelanggan */
.bp-tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 20px; }
.bp-tile { background: var(--tile); border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 8px; min-height: 118px; min-width: 0; }
.bp-tile label { font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--mut); }
.bp-tile strong { font-size: 16px; font-weight: 700; word-break: break-word; line-height: 1.3; }
.bp-tile small { margin-top: auto; font-size: 11px; color: var(--mut); }
.bp-tile small.g { color: var(--grn); font-weight: 600; }
.bp-tile small.b { color: var(--gold); font-weight: 600; }
.bp-tile .m { display: flex; align-items: center; gap: 6px; }
.bp-tile .m .material-symbols-outlined { color: var(--gold); font-size: 20px; }

/* Rincian barang */
.bp-mint { background: #e7f8ef; border: 1px solid #cdeedd; border-radius: 14px; padding: 14px 16px; display: flex; gap: 12px; font-size: 13px; line-height: 1.5; color: #0b5c3a; margin-bottom: 14px; }
.bp-mint .material-symbols-outlined { color: var(--grn); flex-shrink: 0; }
.bp-it { display: grid; grid-template-columns: 56px minmax(0, 1fr) 150px 110px; gap: 16px; align-items: center; padding: 8px 0; }
.bp-it + .bp-it { border-top: 1px solid #f5ece3; }
.bp-thumb { position: relative; width: 56px; height: 56px; border-radius: 12px; overflow: hidden; background: var(--tile); display: grid; place-items: center; color: #c9b9a8; }
.bp-thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.bp-cat { display: inline-block; background: var(--tile); border-radius: 6px; padding: 2px 8px; font-size: 9px; font-weight: 800; letter-spacing: .8px; color: var(--gold); text-transform: uppercase; }
.bp-it__name { margin: 4px 0 2px; font-size: 16px; font-weight: 700; line-height: 1.25; }
.bp-it__desc { margin: 0; font-size: 12px; color: var(--mut); }
.bp-it__q { text-align: right; font-size: 12px; color: var(--mut); }
.bp-it__q b { display: block; margin-top: 6px; font-size: 12px; letter-spacing: .3px; color: var(--ink); }
.bp-it__s { text-align: right; }
.bp-it__s small { display: block; font-size: 10px; font-weight: 700; letter-spacing: 1px; color: var(--mut); text-transform: uppercase; }
.bp-it__s b { display: block; margin-top: 4px; font-size: 16px; }
.bp-more { margin-top: 14px; background: var(--tile); border-radius: 14px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 12.5px; color: var(--mut); }
.bp-more span { display: inline-flex; align-items: center; gap: 8px; }
.bp-more .material-symbols-outlined { font-size: 18px; }
.bp-more a { font-weight: 800; color: var(--ink); text-decoration: none; font-size: 12px; white-space: nowrap; }
.bp-more a:hover { text-decoration: underline; }
.bp-empty { text-align: center; padding: 28px 0; color: var(--mut); font-size: 14px; }

/* Metode pengambilan */
.bp-opt { background: var(--tile); border-radius: 20px; padding: 22px; margin-top: 20px; }
.bp-opt__top { display: flex; gap: 14px; align-items: flex-start; }
.bp-opt__ck { width: 28px; height: 28px; border-radius: 50%; background: var(--ink); color: #fff; display: grid; place-items: center; flex-shrink: 0; margin-top: 2px; }
.bp-opt__ck .material-symbols-outlined { font-size: 18px; }
.bp-opt__t { font-size: 17px; font-weight: 700; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 0 0 8px; }
.bp-opt__p { margin: 0; font-size: 13px; line-height: 1.6; color: var(--mut); }
.bp-opt__r { margin-left: auto; }
.bp-info2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 20px; }
.bp-box { background: #fff; border-radius: 16px; padding: 16px; display: flex; gap: 12px; font-size: 13px; line-height: 1.5; }
.bp-box > .material-symbols-outlined { color: var(--ink); flex-shrink: 0; margin-top: 1px; }
.bp-box small { display: block; font-size: 10px; font-weight: 800; letter-spacing: .8px; text-transform: uppercase; margin-bottom: 6px; }
.bp-box b { display: block; font-size: 14px; font-weight: 600; color: var(--ink); }
.bp-box span.s { color: var(--mut); display: block; }
.bp-box .bp-link { color: var(--gold); margin-top: 6px; }
.bp-box .lim { display: inline-block; margin-top: 8px; background: var(--tile); border-radius: 6px; padding: 4px 10px; font-size: 11px; color: var(--mut); }
.bp-note { margin-top: 14px; background: #f1e8df; border-radius: 14px; padding: 14px 16px; display: flex; gap: 12px; font-size: 12.5px; line-height: 1.55; color: var(--mut); }
.bp-note .material-symbols-outlined { flex-shrink: 0; }
.bp-note b { color: var(--ink); }

/* Pembayaran */
.bp-pay { display: block; position: relative; margin-top: 14px; cursor: pointer; }
.bp-pay:first-of-type { margin-top: 20px; }
.bp-pay__in { position: absolute; opacity: 0; pointer-events: none; }
.bp-pay__box { display: flex; gap: 14px; background: #fff; border: 2px solid transparent; border-radius: 16px; padding: 14px 16px; transition: border-color .2s, background .2s; }
.bp-pay__dot { width: 20px; height: 20px; border-radius: 50%; border: 2px solid #9d92b0; flex-shrink: 0; margin-top: 2px; background: #fff; }
.bp-pay__in:checked + .bp-pay__box { border-color: var(--gold); background: #fffdf7; }
.bp-pay__in:checked + .bp-pay__box .bp-pay__dot { border-color: var(--ink); background: var(--ink); box-shadow: inset 0 0 0 3px #fff; }
.bp-pay__in:focus-visible + .bp-pay__box { outline: 3px solid rgba(50, 36, 112, .3); outline-offset: 2px; }
.bp-pay__c { flex: 1; min-width: 0; }
.bp-pay__row { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.bp-pay__t { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.bp-pay__w { display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 600; color: var(--mut); }
.bp-pay__w .material-symbols-outlined { font-size: 18px; }
.bp-pay__d { margin: 8px 0 0; font-size: 13px; line-height: 1.55; color: var(--mut); }
.bp-pay__ok { display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; font-size: 11px; font-weight: 600; color: var(--grn); }
.bp-pay__ok .material-symbols-outlined { font-size: 16px; }
.bp-warn { margin-top: 20px; background: #fdeceb; border-radius: 14px; padding: 14px 16px; display: flex; gap: 12px; font-size: 13px; line-height: 1.55; color: #7a2a24; }
.bp-warn .material-symbols-outlined { color: #c0392b; flex-shrink: 0; }
.bp-warn b { color: #a3281d; }
.bp-warn u { color: #c0392b; font-weight: 600; text-decoration-thickness: 1px; }

/* Catatan */
.bp-ta { width: 100%; min-height: 96px; margin-top: 14px; border: 1px solid transparent; border-radius: 14px; background: var(--tile); padding: 14px 16px; font: inherit; font-size: 13.5px; color: var(--ink); resize: vertical; }
.bp-ta::placeholder { color: #aa9fb2; }
.bp-ta:focus { outline: 2px solid rgba(50, 36, 112, .35); background: #fff; border-color: var(--line); }
.bp-cnt { display: flex; justify-content: space-between; margin-top: 12px; font-size: 11px; font-weight: 700; color: var(--mut); }

/* Ringkasan */
.bp-sum { margin-bottom: 20px; }
.bp-sum .bp-h { justify-content: space-between; width: 100%; font-size: 20px; }
.bp-sum__s { display: block; margin-top: 6px; font-size: 11px; font-weight: 800; color: var(--gold); }
.bp-rows { margin-top: 18px; }
.bp-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 7px 0; font-size: 13.5px; color: var(--mut); }
.bp-row b { color: var(--ink); font-weight: 700; text-align: right; }
.bp-row .g { color: var(--grn); font-size: 11.5px; letter-spacing: .5px; }
.bp-row .y { color: var(--gold); }
.bp-row .material-symbols-outlined { font-size: 15px; vertical-align: -3px; margin-left: 2px; }
.bp-total { background: var(--tile); border-radius: 16px; padding: 18px; margin: 14px 0 18px; }
.bp-total__r { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
.bp-total__r span { font-size: 14px; font-weight: 700; }
.bp-total__r strong { font-family: var(--serif, 'DM Serif Display', serif); font-size: 28px; font-weight: 400; }
.bp-total small { display: block; margin-top: 8px; text-align: right; font-size: 11.5px; color: var(--mut); }
.bp-total small b { color: var(--gold); }
.bp-btn { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; height: 48px; border-radius: 12px; border: 0; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; text-decoration: none; transition: transform .15s, box-shadow .2s, opacity .2s; }
.bp-btn--p { background: var(--ink); color: #fff !important; box-shadow: 0 8px 18px rgba(50, 36, 112, .28); }
.bp-btn--p:hover { transform: translateY(-1px); }
.bp-btn--p[disabled] { opacity: .6; cursor: wait; transform: none; }
.bp-btn--g { height: 42px; margin-top: 10px; background: var(--tile); color: var(--ink) !important; font-size: 12.5px; }
.bp-btn--g:hover { background: #efe3d6; }
.bp-perks { margin-top: 18px; padding-top: 18px; border-top: 1px solid var(--line); display: flex; flex-direction: column; gap: 14px; }
.bp-perk { display: flex; gap: 10px; font-size: 12px; line-height: 1.5; color: var(--mut); }
.bp-perk .material-symbols-outlined { font-size: 20px; flex-shrink: 0; }
.bp-perk b { color: var(--ink); }
.bp-help { background: #f8eee4; border-radius: 20px; padding: 16px 18px; display: flex; align-items: center; gap: 12px; }
.bp-help__i { width: 40px; height: 40px; border-radius: 50%; background: #fff; display: grid; place-items: center; flex-shrink: 0; }
.bp-help p { margin: 0; font-size: 12px; line-height: 1.4; color: var(--mut); flex: 1; }
.bp-help p b { display: block; font-size: 13px; color: var(--ink); font-weight: 600; }
.bp-help a { background: #fff; border-radius: 8px; padding: 8px 14px; font-size: 12px; font-weight: 800; text-decoration: none; color: var(--ink); white-space: nowrap; }
.bp-help a:hover { background: var(--yel); }

/* Panel sukses */
.bp-simh { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin: 8px 0 20px; flex-wrap: wrap; }
.bp-simh small { display: block; font-size: 13px; font-weight: 800; letter-spacing: 1px; color: var(--gold); text-transform: uppercase; }
.bp-simh h2 { margin: 4px 0 0; font-family: var(--serif, 'DM Serif Display', serif); font-size: 26px; font-weight: 400; }
.bp-simh button { display: inline-flex; align-items: center; gap: 8px; border: 0; background: var(--tile); color: var(--ink); border-radius: 999px; padding: 8px 16px; font: inherit; font-size: 11.5px; font-weight: 800; letter-spacing: .3px; cursor: pointer; }
.bp-simh button .material-symbols-outlined { font-size: 16px; }
.bp-ok { background: #fff; border: 2px solid #b9e6d2; border-radius: 28px; padding: 36px 32px 28px; box-shadow: 0 8px 28px rgba(11, 122, 75, .08); }
.bp-ok.is-hidden { display: none; }
.bp-ok__top { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; padding: 0 12px 28px; border-bottom: 1px solid var(--line); }
.bp-ok__ico { width: 56px; height: 56px; border-radius: 16px; background: #d9f6e6; color: var(--grn); display: grid; place-items: center; flex-shrink: 0; }
.bp-ok__ico .material-symbols-outlined { font-size: 32px; }
.bp-ok__ttl { flex: 1; min-width: 260px; }
.bp-ok__ttl h2 { margin: 0 0 6px; font-family: var(--serif, 'DM Serif Display', serif); font-size: 30px; font-weight: 400; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.bp-ok__ttl p { margin: 0; font-size: 14px; color: var(--mut); }
.bp-ok__ref { background: var(--tile); border-radius: 16px; padding: 16px 22px; text-align: right; }
.bp-ok__ref small { display: block; font-size: 10px; font-weight: 800; letter-spacing: 1px; color: var(--mut); }
.bp-ok__ref strong { display: block; margin: 4px 0; font-family: var(--serif, 'DM Serif Display', serif); font-size: 26px; font-weight: 400; letter-spacing: 1px; }
.bp-ok__ref span { font-size: 11.5px; color: var(--mut); }
.bp-ok__g { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; padding: 26px 12px; }
.bp-ok__g small { display: block; font-size: 10px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--mut); margin-bottom: 10px; }
.bp-ok__g b { display: block; font-size: 16px; font-weight: 700; }
.bp-ok__g b.big { font-family: var(--serif, 'DM Serif Display', serif); font-size: 26px; font-weight: 400; }
.bp-ok__g b.wa { color: var(--grn); display: flex; align-items: center; gap: 6px; }
.bp-ok__g span { display: block; margin-top: 6px; font-size: 12px; color: var(--mut); }
.bp-ok__g span.y { color: var(--gold); }
.bp-ok__n { margin: 0 12px; background: #fbf0e5; border-radius: 14px; padding: 16px 18px; display: flex; gap: 12px; font-size: 13px; line-height: 1.6; color: var(--mut); }
.bp-ok__n b { color: var(--ink); }
.bp-ok__a { display: flex; justify-content: flex-end; gap: 12px; flex-wrap: wrap; margin: 22px 12px 0; }
.bp-ok__a a { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 20px; border-radius: 10px; background: var(--tile); font-size: 12px; font-weight: 800; letter-spacing: .3px; text-decoration: none; color: var(--ink); }
.bp-ok__a a:hover { background: #efe3d6; }
.bp-ok__a a.p { background: var(--ink); color: #fff; }



/* Responsif */
@media (max-width: 1100px) {
    .bp-wrap, .bp-bar__in { padding-left: 28px; padding-right: 28px; }
    .bp-grid { grid-template-columns: minmax(0, 1fr); }
    .bp-aside { position: static; }
    .bp-tiles { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 720px) {
    .bp-wrap, .bp-bar__in { padding-left: 16px; padding-right: 16px; }
    .bp-bar__in { flex-direction: column; align-items: flex-start; }
    .bp-title { font-size: 30px; }
    .bp-steps { overflow-x: auto; max-width: 100%; }
    .bp-card { padding: 20px; border-radius: 20px; }
    .bp-it { grid-template-columns: 56px 1fr; }
    .bp-it__q, .bp-it__s { grid-column: 2; text-align: left; }
    .bp-it__q b { display: inline; margin-left: 8px; }
    .bp-info2, .bp-ok__g { grid-template-columns: 1fr; }
    .bp-opt__top { flex-wrap: wrap; }
    .bp-opt__r { margin-left: 42px; }
    .bp-head { flex-wrap: wrap; }
    .bp-ok { padding: 24px 16px; }
    .bp-ok__top, .bp-ok__g, .bp-ok__n, .bp-ok__a { margin-left: 0; margin-right: 0; padding-left: 0; padding-right: 0; }
    .bp-ok__a { justify-content: stretch; }
    .bp-ok__a a { flex: 1; justify-content: center; }
}
</style>

<div class="bp">

    <!-- BAR INFO -->
    <div class="bp-bar">
        <div class="bp-bar__in">
            <div class="bp-bar__l">
                <span class="material-symbols-outlined">storefront</span>
                <span><b>Mode Belanja Mandiri (Self Pick-up):</b> Ambil pesanan langsung di Toko <?= esc($toko['alamat']) ?>, bebas biaya antre &amp; ongkir.</span>
            </div>
            <span class="bp-bar__r"><span class="bp-dot"></span>Loket Kasir Buka: <?= esc($toko['buka']) ?> – <?= esc($toko['tutup']) ?></span>
        </div>
    </div>

    <!-- HERO -->
    <section class="bp-hero">
        <div class="bp-wrap bp-hero__row">
            <div>
                <nav class="bp-crumb" aria-label="Breadcrumb">
                    <a href="<?= base_url('pelanggan/dashboard') ?>">Beranda</a>
                    <span class="material-symbols-outlined">chevron_right</span>
                    <a href="<?= base_url('pelanggan/keranjang') ?>">Keranjang Belanja</a>
                    <span class="material-symbols-outlined">chevron_right</span>
                    <b>Buat Pesanan</b>
                </nav>
                <span class="bp-tag"><span class="material-symbols-outlined">receipt_long</span>Langkah Terakhir Menuju Loket Ambil</span>
                <h1 class="bp-title">Buat Pesanan Pelanggan</h1>
                <p class="bp-lead">Periksa kembali detail produk sembako, identitas akun, serta metode pelunasan kasir Anda sebelum konfirmasi dikirimkan ke tim Grosir Bu Dewi.</p>
            </div>

            <ol class="bp-steps" aria-label="Langkah pemesanan">
                <?php
                $stepList = [1 => ['1. Keranjang', ''], 2 => ['Buat Pesanan', 'SEDANG BERJALAN'], 3 => ['Konfirmasi Kasir', '']];
                foreach ($stepList as $no => [$lbl, $subl]):
                    $st = $no < $langkah ? 'is-done' : ($no === $langkah ? 'is-now' : 'is-next');
                    if ($no === 3 && $langkah === 3) { $st = 'is-now'; $subl = 'SELESAI'; }
                    if ($no === 2 && $langkah === 3) { $subl = ''; }
                ?>
                    <li>
                        <div class="bp-step <?= $st ?>">
                            <span class="bp-step__n">
                                <?php if ($st === 'is-done'): ?><span class="material-symbols-outlined">check</span><?php else: ?><?= $no ?><?php endif; ?>
                            </span>
                            <span><?= esc($lbl) ?><?php if ($subl !== '' && $st === 'is-now'): ?><small><?= esc($subl) ?></small><?php endif; ?></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <!-- ISI -->
    <div class="bp-main">
        <div class="bp-wrap">

            <?php if (session()->getFlashdata('error')): ?>
                <div class="bp-alert"><span class="material-symbols-outlined">error</span><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <?php if ($tampilForm): ?>
            <form method="post" action="<?= site_url('pelanggan/pesanan/simpan') ?>" id="bpForm">
                <?= csrf_field() ?>
                <div class="bp-grid">

                    <!-- KOLOM KIRI -->
                    <div>

                        <!-- Informasi Pelanggan -->
                        <section class="bp-card">
                            <div class="bp-head">
                                <span class="bp-ico"><span class="material-symbols-outlined">badge</span></span>
                                <div>
                                    <h2 class="bp-h">Informasi Pelanggan <span class="bp-chip bp-chip--g"><span class="material-symbols-outlined">verified</span>Terverifikasi</span></h2>
                                    <p class="bp-sub">Data kontak otomatis disinkronkan dari profil akun anggota aktif <?= esc($namaP) ?>.</p>
                                </div>
                                <a href="<?= base_url('pelanggan/profil') ?>" class="bp-link bp-head__r"><span class="material-symbols-outlined">edit_square</span>Edit Profil</a>
                            </div>
                            <div class="bp-tiles">
                                <div class="bp-tile"><label>Nama Lengkap</label><strong><?= esc($namaP) ?></strong><small class="b">Akun Utama</small></div>
                                <div class="bp-tile"><label>Nomor WhatsApp</label><strong><?= esc($wa) ?></strong><small class="g">● Aktif Notifikasi</small></div>
                                <div class="bp-tile"><label>Alamat Email</label><strong><?= esc($email) ?></strong><small>E-Nota Otomatis</small></div>
                                <div class="bp-tile"><label>Status Keanggotaan</label><strong class="m"><span class="material-symbols-outlined">workspace_premium</span>Member <?= esc($tier) ?></strong><small class="b">+<?= number_format($poin, 0, ',', '.') ?> Poin Loyalitas</small></div>
                            </div>
                        </section>

                        <!-- Rincian Barang -->
                        <section class="bp-card">
                            <div class="bp-head">
                                <div>
                                    <h2 class="bp-h">Rincian Barang Belanjaan</h2>
                                    <p class="bp-sub"><?= $totalJenis ?> Jenis Komoditas Grosir &amp; Eceran • Total <?= $totalQty ?> Kuantitas Barang</p>
                                </div>
                                <a href="<?= base_url('pelanggan/keranjang') ?>" class="bp-link bp-head__r"><span class="material-symbols-outlined">shopping_bag</span>Ubah di Keranjang</a>
                            </div>
                            <hr class="bp-hr">

                            <div class="bp-mint">
                                <span class="material-symbols-outlined">inventory</span>
                                <span><b>Seluruh stok telah diperiksa real-time:</b> 100% item dalam daftar tersedia langsung di Rak &amp; Gudang Utama Cimacan, siap dikemas staf loket segera setelah konfirmasi dikirim.</span>
                            </div>

                            <?php if (! $items): ?>
                                <div class="bp-empty">Keranjang masih kosong.</div>
                            <?php endif; ?>

                            <?php foreach ($items as $it):
                                $sub  = (float) $it['harga'] * (int) $it['qty'];
                                $sat  = (string) ($it['satuan'] ?? '');
                                $foto = (string) ($it['foto'] ?? '');
                                $fUrl = $foto === '' ? '' : (preg_match('#^https?://#', $foto) ? $foto : base_url('assets/images/produk/' . ltrim($foto, '/')));
                            ?>
                                <div class="bp-it">
                                    <span class="bp-thumb">
                                        <span class="material-symbols-outlined">inventory_2</span>
                                        <?php if ($fUrl): ?><img src="<?= esc($fUrl, 'attr') ?>" alt="<?= esc($it['nama'], 'attr') ?>" loading="lazy" onerror="this.remove()"><?php endif; ?>
                                    </span>
                                    <div>
                                        <?php if (! empty($it['kategori'])): ?><span class="bp-cat"><?= esc($it['kategori']) ?></span><?php endif; ?>
                                        <h3 class="bp-it__name"><?= esc($it['nama']) ?></h3>
                                        <?php if (! empty($it['keterangan'])): ?><p class="bp-it__desc"><?= esc($it['keterangan']) ?></p><?php endif; ?>
                                    </div>
                                    <div class="bp-it__q"><?= $rp($it['harga']) ?><?= $sat !== '' ? ' / ' . esc(mb_strtolower($sat)) : '' ?><b>Qty: <?= (int) $it['qty'] ?> <?= esc($sat) ?></b></div>
                                    <div class="bp-it__s"><small>Subtotal</small><b><?= $rp($sub) ?></b></div>
                                </div>
                            <?php endforeach; ?>

                            <div class="bp-more">
                                <span><span class="material-symbols-outlined">info</span>Butuh kuantitas karungan / kartonan lebih banyak?</span>
                                <a href="<?= esc($waAdmin, 'attr') ?>" target="_blank" rel="noopener">Buka Hubungi Admin Grosir</a>
                            </div>
                        </section>

                        <!-- Metode Pengambilan -->
                        <section class="bp-card">
                            <div class="bp-head">
                                <span class="bp-ico bp-ico--y"><span class="material-symbols-outlined">storefront</span></span>
                                <div>
                                    <h2 class="bp-h">Metode Pengambilan Barang</h2>
                                    <p class="bp-sub">Sistem belanja terpusat mandiri langsung di loket fisik toko</p>
                                </div>
                            </div>
                            <div class="bp-opt">
                                <div class="bp-opt__top">
                                    <span class="bp-opt__ck"><span class="material-symbols-outlined">check</span></span>
                                    <div>
                                        <h3 class="bp-opt__t">Ambil Mandiri di Toko (Self Pick-up) <span class="bp-chip bp-chip--y">Aktif &amp; Terpilih</span></h3>
                                        <p class="bp-opt__p">Pesanan Anda disiapkan, ditimbang, dan dikemas rapi oleh staf kami. Begitu notifikasi selesai diterima via WhatsApp, Anda cukup datang ke Loket Kasir Khusus Grosir Bu Dewi tanpa perlu antre berkeliling memilih barang.</p>
                                    </div>
                                    <span class="bp-opt__r bp-chip bp-chip--o">ONGKIR: RP 0</span>
                                </div>
                                <div class="bp-info2">
                                    <div class="bp-box">
                                        <span class="material-symbols-outlined">location_on</span>
                                        <div>
                                            <small>Lokasi Loket Utama:</small>
                                            <b>Toko Grosir Bu Dewi (Gudang Utama)</b>
                                            <span class="s"><?= esc($toko['alamat']) ?>, <?= esc($toko['kota']) ?></span>
                                            <a href="<?= esc($mapsUrl, 'attr') ?>" target="_blank" rel="noopener" class="bp-link">Lihat di Peta Lokasi <span class="material-symbols-outlined">open_in_new</span></a>
                                        </div>
                                    </div>
                                    <div class="bp-box">
                                        <span class="material-symbols-outlined">schedule</span>
                                        <div>
                                            <small>Waktu Pengambilan:</small>
                                            <b>Buka Setiap Hari (Senin - Minggu)</b>
                                            <span class="s">Pukul <?= esc(str_replace(':', '.', $toko['buka'])) ?> - <?= esc(str_replace(':', '.', $toko['tutup'])) ?> WIB</span>
                                            <span class="lim">Batas Ambil: 1x24 jam sejak konfirmasi</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="bp-note">
                                    <span class="material-symbols-outlined">local_shipping</span>
                                    <span><b>Catatan Pengiriman:</b> Grosir Bu Dewi tidak melayani kurir antar ke alamat rumah. Sistem ini dirancang agar mitra mendapatkan harga grosir terendah tanpa beban ongkos kirim.</span>
                                </div>
                            </div>
                        </section>

                        <!-- Metode Pembayaran -->
                        <section class="bp-card">
                            <div class="bp-head">
                                <span class="bp-ico"><span class="material-symbols-outlined">payments</span></span>
                                <div>
                                    <h2 class="bp-h">Pilih Metode Pembayaran</h2>
                                    <p class="bp-sub">Pilih metode pembayaran. Untuk QRIS, sistem akan membuat pesanan terlebih dahulu lalu mengarahkan Anda ke halaman pembayaran.</p>
                                </div>
                            </div>

                            <label class="bp-pay">
                                <input type="radio" name="metode_bayar" value="qris" class="bp-pay__in" <?= $metodeLama === 'qris' ? 'checked' : '' ?>>
                                <span class="bp-pay__box">
                                    <span class="bp-pay__dot"></span>
                                    <span class="bp-pay__c">
                                        <span class="bp-pay__row">
                                            <span class="bp-pay__t">QRIS Resmi Toko (Instan &amp; Praktis) <span class="bp-chip bp-chip--y">DISARANKAN</span></span>
                                            <span class="bp-pay__w"><span class="material-symbols-outlined">qr_code_2</span>Semua Aplikasi e-Wallet &amp; Bank</span>
                                        </span>
                                        <span class="bp-pay__d" style="display:block">Setelah pesanan dibuat, Anda akan diarahkan ke halaman QRIS. Selesaikan pembayaran dan unggah bukti dalam waktu 60 detik.</span>
                                        <span class="bp-pay__ok"><span class="material-symbols-outlined">check_circle</span>Bukti pembayaran akan diperiksa oleh kasir sebelum dinyatakan sah</span>
                                    </span>
                                </span>
                            </label>

                            <label class="bp-pay">
                                <input type="radio" name="metode_bayar" value="tunai" class="bp-pay__in" <?= $metodeLama === 'tunai' ? 'checked' : '' ?>>
                                <span class="bp-pay__box">
                                    <span class="bp-pay__dot"></span>
                                    <span class="bp-pay__c">
                                        <span class="bp-pay__row">
                                            <span class="bp-pay__t">Tunai di Kasir (Cash on Pick-up)</span>
                                            <span class="bp-pay__w"><span class="material-symbols-outlined">universal_currency_alt</span>Uang Fisik / Tunai</span>
                                        </span>
                                        <span class="bp-pay__d" style="display:block">Bayar tunai langsung saat mengambil pesanan di kasir. Siapkan uang sesuai total tagihan (<b><?= $rp($subtotal) ?></b>).</span>
                                    </span>
                                </span>
                            </label>

                            <div class="bp-warn">
                                <span class="material-symbols-outlined">gpp_maybe</span>
                                <span><b>Kebijakan Kasir Grosir Bu Dewi:</b> Toko kami memberlakukan sistem transaksi tunai &amp; non-tunai lunas di loket. <u>Sistem bon / utang / tempo tidak berlaku</u> untuk pesanan online maupun eceran demi kelancaran pasokan rantai sembako bersama.</span>
                            </div>
                        </section>


                        <!-- Catatan -->
                        <section class="bp-card">
                            <h2 class="bp-h" style="font-size:17px"><span class="material-symbols-outlined">notes</span>Catatan Tambahan untuk Petugas Penyiap Toko <small>(Opsional)</small></h2>
                            <p class="bp-sub" style="margin-top:10px">Tuliskan preferensi khusus barang sembako atau permintaan pengemasan khusus sebelum staf kami mengikat barang.</p>
                            <textarea name="catatan" id="bpCatatan" class="bp-ta" maxlength="250" placeholder="Contoh: 'Mohon pisang ambon dipilih yang mengkal/belum terlalu matang ranum', atau 'Minyak tolong dilapisi kresek terpisah agar tidak kena gula.'"><?= esc(old('catatan') ?? ($catatan ?? '')) ?></textarea>
                            <div class="bp-cnt"><span>Maksimal 250 karakter</span><span id="bpCnt">0 / 250</span></div>
                        </section>
                    </div>

                    <!-- KOLOM KANAN -->
                    <aside class="bp-aside">
                        <section class="bp-card bp-sum">
                            <div class="bp-head" style="align-items:flex-start">
                                <div style="flex:1">
                                    <h2 class="bp-h" style="justify-content:space-between;width:100%">Ringkasan Pembayaran <span class="material-symbols-outlined" style="font-size:26px">receipt_long</span></h2>
                                    <span class="bp-sum__s">Loket Kasir Mandiri</span>
                                </div>
                            </div>

                            <div class="bp-rows">
                                <div class="bp-row"><span>Total Jenis Produk</span><b><?= $totalJenis ?> Macam Komoditas</b></div>
                                <div class="bp-row"><span>Total Jumlah Barang (Qty)</span><b><?= $totalQty ?> Item Fisik</b></div>
                                <div class="bp-row"><span>Subtotal Harga Barang</span><b><?= $rp($subtotal) ?></b></div>
                                <div class="bp-row"><span>Biaya Ambil di Toko <span class="material-symbols-outlined" title="Tidak ada biaya ambil di toko">help</span></span><b class="g">GRATIS (RP 0)</b></div>
                                <div class="bp-row"><span>Biaya Pengemasan &amp; Kantong</span><b class="g">GRATIS (RP 0)</b></div>
                                <div class="bp-row"><span>Diskon Member <?= esc($tier) ?> <span class="material-symbols-outlined" style="color:var(--gold)">stars</span></span><b class="y">Poin +<?= number_format($poin, 0, ',', '.') ?> GBD</b></div>
                            </div>

                            <div class="bp-total">
                                <div class="bp-total__r"><span>Total Tagihan:</span><strong><?= $rp($subtotal) ?></strong></div>
                                <small>Pelunasan di Loket: <b>Tunai atau QRIS</b></small>
                            </div>

                            <button type="submit" class="bp-btn bp-btn--p" id="bpSubmit" <?= $items ? '' : 'disabled' ?>>Buat Pesanan dan Lanjutkan <span class="material-symbols-outlined">arrow_forward</span></button>
                            <a href="<?= base_url('pelanggan/keranjang') ?>" class="bp-btn bp-btn--g">← Kembali ke Keranjang Belanja</a>

                            <div class="bp-perks">
                                <div class="bp-perk"><span class="material-symbols-outlined" style="color:var(--gold)">timer</span><span><b>Siap 15–30 Menit:</b> Pesanan langsung dirapikan staf komoditas setelah dikonfirmasi owner.</span></div>
                                <div class="bp-perk"><span class="material-symbols-outlined" style="color:var(--grn)">verified_user</span><span><b>Timbangan Akurat:</b> Garansi timbangan komoditas pas dan bermutu tinggi.</span></div>
                                <div class="bp-perk"><span class="material-symbols-outlined" style="color:var(--grn)">notifications_active</span><span><b>Notifikasi WhatsApp:</b> Pemberitahuan real-time otomatis saat siap diambil.</span></div>
                            </div>
                        </section>

                        <div class="bp-help">
                            <span class="bp-help__i"><span class="material-symbols-outlined">support_agent</span></span>
                            <p><b>Ada Kendala Pesanan?</b>Hubungi WhatsApp Kasir Bu Dewi</p>
                            <a href="<?= esc($waAdmin, 'attr') ?>" target="_blank" rel="noopener">Chat WA</a>
                        </div>
                    </aside>

                </div>
            </form>
            <?php endif; ?>

            <!-- PANEL SUKSES -->
            <?php if ($sukses): ?>
                <?php if ($demo && $tampilForm): ?>
                    <div class="bp-simh">
                        <div><small>Simulasi Alur Pengguna</small><h2>Tampilan Status Setelah Konfirmasi Pesanan</h2></div>
                        <button type="button" id="bpSim"><span class="material-symbols-outlined">visibility</span>Buka / Sembunyikan Simulasi Sukses</button>
                    </div>
                <?php endif; ?>

                <section class="bp-ok" id="bpOk">
                    <div class="bp-ok__top">
                        <span class="bp-ok__ico"><span class="material-symbols-outlined">task_alt</span></span>
                        <div class="bp-ok__ttl">
                            <h2>Pesanan Berhasil Dibuat! <span class="bp-chip bp-chip--y"><span class="material-symbols-outlined" style="font-size:11px">fiber_manual_record</span>Pesanan Diproses</span></h2>
                            <p>Terima kasih, <b><?= esc($namaP) ?></b>! Data belanja Anda telah dicatat oleh sistem pusat Grosir Bu Dewi.</p>
                        </div>
                        <div class="bp-ok__ref">
                            <small>NOMOR REFERENSI PESANAN</small>
                            <strong>#<?= esc($sukses['kode']) ?></strong>
                            <span><?= esc($sukses['waktu']) ?></span>
                        </div>
                    </div>

                    <div class="bp-ok__g">
                        <div><small>Total Pembayaran</small><b class="big"><?= $rp($sukses['total']) ?></b><span class="y">Metode: <?= esc($sukses['metode']) ?></span></div>
                        <div><small>Titik Pengambilan</small><b><?= esc($sukses['alamat']) ?></b><span>Buka s.d pukul <?= esc(str_replace(':', '.', $sukses['tutup'])) ?> WIB hari ini</span></div>
                        <div><small>Status Notifikasi</small><b class="wa"><span class="material-symbols-outlined">chat</span>WhatsApp <?= esc($sukses['whatsapp']) ?></b><span>Pesan otomatis dikirim saat belanjaan siap</span></div>
                    </div>

                    <div class="bp-ok__n">
                        <span class="material-symbols-outlined">info</span>
                        <span><b>PENTING:</b> Pesanan Anda sudah tercatat dan masuk ke tahap diproses. Tunggu informasi berikutnya ketika pesanan sudah siap diambil.</span>
                    </div>

                    <div class="bp-ok__a">
                        <a href="<?= base_url('pelanggan/dashboard') ?>">Kembali ke Beranda</a>
                        <a href="<?= base_url('pelanggan/pesanan?lihat=' . urlencode($sukses['kode'])) ?>">Lihat Nota Pesanan</a>
                        <a href="<?= base_url('pelanggan/pesanan') ?>" class="p"><span class="material-symbols-outlined" style="font-size:18px">receipt_long</span>Buka Halaman Pesanan Saya</a>
                    </div>
                </section>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
(function () {
    const catatan = document.getElementById('bpCatatan');
    const penghitung = document.getElementById('bpCnt');
    const form = document.getElementById('bpForm');
    const tombol = document.getElementById('bpSubmit');

    if (catatan && penghitung) {
        const perbaruiPenghitung = function () {
            penghitung.textContent = catatan.value.length + ' / 250';
        };
        catatan.addEventListener('input', perbaruiPenghitung);
        perbaruiPenghitung();
    }

    if (form && tombol) {
        form.addEventListener('submit', function (event) {
            const metode = form.querySelector('input[name="metode_bayar"]:checked');

            if (!metode) {
                event.preventDefault();
                alert('Pilih metode pembayaran terlebih dahulu.');
                return;
            }

            tombol.disabled = true;
            tombol.textContent = 'Memproses pesanan...';
        });
    }

    const simulasi = document.getElementById('bpSim');
    const panelSukses = document.getElementById('bpOk');

    if (simulasi && panelSukses) {
        simulasi.addEventListener('click', function () {
            panelSukses.classList.toggle('is-hidden');
        });
    }
})();
</script>
<?= $this->endSection() ?>