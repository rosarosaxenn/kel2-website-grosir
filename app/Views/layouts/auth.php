<?php
/**
 * LAYOUT AUTH
 * Lokasi: app/Views/layouts/auth.php
 * CSS dan JS sudah ditanam di file ini (tidak perlu auth.css / auth.js).
 * Dipakai oleh: auth/register, auth/login, auth/lupa-password, auth/konfirmasi-pemulihan
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Grosir Bu Dewi | Sembako & Kebutuhan Harian') ?></title>

    <link rel="icon" href="<?= base_url('favicon.ico') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">

    <style>
/* =========================================
   GROSIR BU DEWI
   AUTH PAGES (Daftar, Masuk, Lupa Sandi, Konfirmasi)
   Lokasi: public/assets/css/auth.css
========================================= */

* { margin: 0; padding: 0; box-sizing: border-box; }

:root {
    --ink: #2A1A6B;
    --primary: #2F2270;
    --primary-dark: #1C0A5B;
    --secondary: #FDDB5A;
    --brown: #7A5A33;
    --brown-soft: #8B6B43;
    --text: #3F3858;
    --muted: #8E8478;
    --line: #EEE6DD;
    --field-bg: #FFFCF9;
    --field-border: #E9DDD0;
    --soft: #FBEFE3;
    --bg: #FAF6F2;
    --danger: #C21807;
    --ok: #2E9E5B;
    --shadow: 0 30px 60px rgba(47, 34, 112, .08);
}

html { scroll-behavior: smooth; }

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    line-height: 1.6;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
}

img { display: block; max-width: 100%; }
a { color: inherit; text-decoration: none; }
button, input { font: inherit; }
button { cursor: pointer; }

.ic { width: 1.1em; height: 1.1em; flex-shrink: 0; }
.center { text-align: center; }
[hidden] { display: none !important; }

/* ---------- HEADER ---------- */
.auth-header {
    padding: 14px clamp(20px, 4.2vw, 96px);
    background: rgba(255, 255, 255, .96);
    border-bottom: 1px solid var(--line);
}
.auth-brand { display: inline-flex; align-items: center; gap: 18px; }
.auth-brand img { width: auto; height: 56px; object-fit: contain; }
.auth-brand strong {
    display: block; color: var(--ink);
    font-family: 'DM Serif Display', serif; font-size: 30px; font-weight: 400; line-height: 1.1;
}
.auth-brand span {
    display: block; margin-top: 4px; color: var(--brown-soft);
    font-size: 13px; font-weight: 600; letter-spacing: 2.2px;
}

/* ---------- LAYOUT ---------- */
.auth-main { padding: 32px clamp(16px, 3.2vw, 70px) 56px; }

.auth-split {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.44fr);
    gap: clamp(24px, 4vw, 85px);
    align-items: stretch;
    max-width: 1700px; margin: 0 auto;
}
.auth-split--help { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); }

/* ---------- PANEL KIRI ---------- */
.auth-panel {
    position: relative; display: flex; flex-direction: column;
    padding: clamp(28px, 3.2vw, 70px) clamp(24px, 3.1vw, 70px) clamp(28px, 3vw, 56px);
    border: 1px solid #EBDFD2; border-radius: 36px; overflow: hidden;
    background:
        radial-gradient(circle at 0% 0%, #F6E8C0 0%, transparent 46%),
        linear-gradient(150deg, #F5EBDD 0%, #F2E8E0 50%, #DDD3D6 100%);
    box-shadow: var(--shadow);
}
.auth-panel--plain { border: none; background: transparent; box-shadow: none; padding-top: 12px; padding-left: clamp(8px, 1.6vw, 30px); overflow: visible; }

.panel-copy h1 {
    margin-bottom: 22px; color: var(--ink);
    font-family: 'DM Serif Display', serif; font-size: clamp(40px, 3.9vw, 60px);
    font-weight: 400; line-height: 1.1;
}
.panel-copy h1 em { color: #5A3A17; font-style: italic; }
.auth-help .panel-copy h1 em { color: #5A3A17; }
.panel-copy p { max-width: 640px; color: var(--brown); font-size: clamp(16px, 1.3vw, 19px); line-height: 1.75; }
.auth-panel--plain .panel-copy p { color: #5B4A2E; }

.pill-soft {
    display: inline-flex; align-items: center; gap: 8px; align-self: flex-start;
    margin-bottom: 22px; padding: 8px 16px; border-radius: 999px;
    background: rgba(237, 224, 210, .75); color: #5A4A2A;
    font-size: 12px; font-weight: 800; letter-spacing: 1.2px;
}
.pill-soft--center { align-self: center; margin-bottom: 12px; background: #F1E6D8; color: #6B5A00; }

/* visual */
.panel-visual { position: relative; margin-top: auto; padding: 56px 9% 28px 9%; }
.panel-visual img {
    width: 100%; height: clamp(320px, 36vw, 520px); object-fit: cover;
    border-radius: 6px 6px 36px 6px; box-shadow: 0 24px 50px rgba(47, 34, 112, .14);
}
.panel-visual--wide { padding: 40px 0 34px; }
.panel-visual--wide img { height: clamp(260px, 26vw, 380px); border-radius: 36px; }
.panel-visual--framed { padding: 40px 6% 40px; }
.panel-visual--framed img { height: clamp(260px, 26vw, 360px); border-radius: 32px; }

.blob {
    position: absolute; top: 18px; right: -8%; width: clamp(180px, 20vw, 300px); aspect-ratio: 1;
    border-radius: 50%; background: #EFE0A8; opacity: .85; z-index: 0;
}
.panel-visual img { position: relative; z-index: 1; }

/* chips */
.chip {
    position: absolute; z-index: 2; display: flex; align-items: center; gap: 14px;
    padding: 12px 20px 12px 14px; border-radius: 20px;
    background: rgba(255, 255, 255, .96); border: 1px solid #F0E6DA;
    box-shadow: 0 14px 30px rgba(47, 34, 112, .12);
}
.chip b { display: block; color: var(--ink); font-size: 16px; font-weight: 800; line-height: 1.3; }
.chip small { display: block; color: var(--text); font-size: 13px; }
.chip-top { top: 22px; right: 4%; }
.chip-bottom { bottom: 0; left: 2%; }
.chip-top-left { top: 14px; left: 0; }
.chip-bottom-right { bottom: 16px; right: 0; }
.auth-panel--plain .chip-top { right: 0; top: 14px; }
.auth-panel--plain .chip-bottom { left: -4px; bottom: 6px; }

.chip-icon {
    width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;
    border-radius: 14px; font-size: 22px;
}
.chip-icon.is-soft { background: #F6E9C8; color: var(--ink); }
.chip-icon.is-dark { background: var(--primary); color: var(--secondary); }
.chip-icon.is-yellow { background: #FDE690; color: var(--primary); border-radius: 50%; }
.chip-kicker { color: var(--ink) !important; font-size: 12px !important; font-weight: 800; letter-spacing: 1.2px; }
.chip-line { display: block; color: var(--text); font-size: 14px; line-height: 1.35; max-width: 170px; }
.chip-big { font-size: 19px !important; }

/* tiles */
.tiles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 8px; }
.tile {
    padding: 18px 16px; border-radius: 20px;
    background: rgba(251, 239, 227, .92); color: var(--text);
}
.tile b { display: flex; align-items: center; gap: 8px; color: var(--ink); font-size: 14px; font-weight: 800; letter-spacing: .4px; }
.tile small { display: block; margin-top: 4px; font-size: 14px; line-height: 1.5; color: var(--text); }
.tiles--center .tile { text-align: center; }
.tiles--center .tile b { flex-direction: column; gap: 6px; }
.tiles--center .tile .ic { width: 24px; height: 24px; color: var(--ink); }
.tiles--center .tile { display: flex; flex-direction: column; align-items: center; }
.tiles--left .tile { background: rgba(255, 255, 255, .85); }
.tiles--left .tile .ic { color: var(--ink); }

/* ---------- KARTU KANAN ---------- */
.auth-card {
    position: relative; padding: clamp(28px, 3.4vw, 64px) clamp(24px, 3.5vw, 76px) clamp(28px, 3vw, 56px);
    border-radius: 44px; background: #fff; box-shadow: var(--shadow); border: 1px solid #F3ECE4;
}
.auth-card--center { align-self: center; padding: clamp(28px, 3vw, 52px) clamp(24px, 3.2vw, 56px); border-radius: 40px; }
.auth-card--accent { overflow: hidden; }
.auth-card--accent::before {
    content: ""; position: absolute; top: 0; left: 0; right: 0; height: 8px;
    background: linear-gradient(90deg, var(--primary), var(--secondary), var(--primary));
}

.card-head {
    display: flex; align-items: flex-end; justify-content: space-between; gap: 20px;
    padding-bottom: 20px; border-bottom: 1px solid var(--line);
}
.eyebrow { display: block; margin-bottom: 4px; color: var(--brown-soft); font-size: 14px; font-weight: 700; letter-spacing: 2.2px; }
.auth-card h2, .card-head h2 {
    color: var(--ink); font-family: 'DM Serif Display', serif;
    font-size: clamp(30px, 2.6vw, 42px); font-weight: 400; line-height: 1.2;
}
.auth-card--center h2 { margin: 12px 0 14px; font-size: clamp(30px, 2.6vw, 40px); }

.badge-verified {
    display: inline-flex; align-items: center; gap: 10px; flex-shrink: 0;
    padding: 12px 22px; border-radius: 999px;
    background: #FFF4C9; border: 1px solid #F1DE8B; color: var(--ink);
    font-size: 15px; font-weight: 800;
}
.badge-verified .ic { width: 20px; height: 20px; }

.lead { margin: 24px 0 28px; color: var(--brown); font-size: clamp(16px, 1.25vw, 19px); line-height: 1.8; }
.lead--dark { margin-top: 0; color: var(--text); }

.pill-yellow {
    display: inline-flex; align-items: center; gap: 8px; margin-bottom: 4px;
    padding: 8px 16px; border-radius: 999px; background: #FDE16B; color: #3A2E00;
    font-size: 13px; font-weight: 800; letter-spacing: 1px;
}

/* ---------- FORM ---------- */
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.field { display: block; margin-bottom: 20px; border: none; min-width: 0; }
.field label, .field legend { display: block; margin-bottom: 10px; color: var(--ink); font-size: 16px; font-weight: 700; }
.req { color: var(--danger); font-style: normal; }
.label-row { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 10px; }
.label-row label, .label-row legend { margin-bottom: 0; }
.label-note { color: var(--muted); font-size: 14px; }

.input-wrap { position: relative; }
.input-icon {
    position: absolute; top: 50%; left: 24px; transform: translateY(-50%);
    display: flex; color: var(--brown-soft); font-size: 22px; pointer-events: none;
}
.input-wrap input {
    width: 100%; height: 62px; padding: 0 60px 0 62px;
    border: 1.5px solid var(--field-border); border-radius: 999px;
    background: var(--field-bg); color: var(--ink); font-size: 17px; outline: none;
    transition: border-color .2s, box-shadow .2s, background .2s;
}
.input-wrap input::placeholder { color: #A99D91; }
.input-wrap input:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(47, 34, 112, .09); }
.input-wrap input.invalid { border-color: var(--danger); box-shadow: 0 0 0 4px rgba(194, 24, 7, .08); }
.input-wrap input.valid { border-color: var(--ok); }
.input-wrap--soft input { border-radius: 20px; border-color: transparent; background: var(--soft); }

.eye {
    position: absolute; top: 50%; right: 18px; transform: translateY(-50%);
    width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;
    border: none; border-radius: 50%; background: transparent; color: var(--brown-soft); font-size: 22px;
}
.eye:hover { background: rgba(47, 34, 112, .06); color: var(--ink); }

.field-msg { margin-top: 8px; color: var(--muted); font-size: 14px; min-height: 0; }
.field-msg:empty { display: none; }
.field-msg.is-error { color: var(--danger); font-weight: 600; }
.field-msg.is-ok { color: var(--ok); font-weight: 600; }

/* strength */
.strength { margin-top: 14px; }
.strength-row { display: flex; justify-content: space-between; color: var(--text); font-size: 14px; }
.strength-row b { color: var(--brown-soft); font-weight: 800; }
.strength-bar { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin: 8px 0 10px; }
.strength-bar i { height: 10px; border-radius: 999px; background: #E8E2DD; transition: background .25s; }
.hint { color: var(--brown-soft); font-size: 14px; }
.strength[data-level="1"] .strength-bar i:nth-child(1) { background: #E5484D; }
.strength[data-level="2"] .strength-bar i:nth-child(-n+2) { background: #F5B301; }
.strength[data-level="3"] .strength-bar i { background: var(--ok); }
.strength[data-level="1"] .strength-row b { color: #E5484D; }
.strength[data-level="2"] .strength-row b { color: #C98A00; }
.strength[data-level="3"] .strength-row b { color: var(--ok); }

/* checkbox */
.check { display: flex; align-items: flex-start; gap: 14px; margin: 8px 0 28px; cursor: pointer; color: var(--text); font-size: 17px; }
.check input { position: absolute; opacity: 0; pointer-events: none; }
.check-box {
    width: 26px; height: 26px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;
    margin-top: 2px; border: 2px solid #8E8478; border-radius: 7px; background: #fff; color: transparent; transition: .2s;
}
.check-box .ic { width: 16px; height: 16px; stroke-width: 3; }
.check input:checked + .check-box { background: var(--primary); border-color: var(--primary); color: #fff; }
.check input:focus-visible + .check-box { box-shadow: 0 0 0 4px rgba(47, 34, 112, .18); }
.row-between { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 26px; flex-wrap: wrap; }
.row-between .check { margin: 0; }

/* links */
.link-strong { color: var(--ink); font-weight: 800; border-bottom: 2px solid #F3D86A; }
.link-strong:hover { border-bottom-color: var(--ink); }
.link-underline { color: var(--ink); font-weight: 800; border-bottom: 2px solid var(--secondary); padding-bottom: 1px; }
.link-underline:hover { border-bottom-color: var(--ink); }
.link-btn { border: none; background: none; padding: 0; color: var(--ink); font-weight: 800; border-bottom: 2px solid var(--ink); }
.link-btn:disabled { color: #A99D91; border-color: transparent; cursor: not-allowed; }

/* submit */
.btn-submit {
    width: 100%; height: 66px; display: flex; align-items: center; justify-content: center; gap: 12px;
    border: none; border-radius: 26px;
    background: var(--primary); color: #fff; font-size: 19px; font-weight: 700;
    box-shadow: 0 16px 30px rgba(47, 34, 112, .26); transition: transform .2s, background .2s, box-shadow .2s;
}
.btn-submit:hover { background: var(--primary-dark); transform: translateY(-2px); }
.btn-submit:disabled { opacity: .7; cursor: progress; transform: none; }
.btn-submit .ic { width: 22px; height: 22px; }
.btn-submit--dark { background: var(--primary-dark); height: 62px; border-radius: 20px; font-size: 18px; }
.btn-submit--link { height: 58px; border-radius: 18px; font-size: 17px; margin: 24px 0 0; }

.switch { margin-top: 28px; text-align: center; color: var(--text); font-size: 18px; }
.switch--small { margin-top: 26px; font-size: 16px; }
.switch--back { margin-top: 12px; font-size: 16px; }
.switch--back a { display: inline-flex; align-items: center; gap: 8px; color: var(--brown); }
.switch--back a:hover { color: var(--ink); }

/* alerts */
.alert { margin-bottom: 20px; padding: 14px 18px; border-radius: 16px; font-size: 15px; font-weight: 600; }
.alert-error { background: #FDECEA; border: 1px solid #F5C2BC; color: #9A1B10; }
.alert-success { background: #E8F6EE; border: 1px solid #BFE5CD; color: #1F6B3F; }

/* ---------- ROLE CARDS ---------- */
.roles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
.role { position: relative; display: block; cursor: pointer; }
.role input { position: absolute; opacity: 0; pointer-events: none; }
.role-card {
    position: relative; display: flex; flex-direction: column; align-items: center; text-align: center;
    height: 100%; padding: 24px 12px 20px;
    border: 2px solid #E9DACB; border-radius: 26px; background: var(--field-bg); transition: .2s;
}
.role-card b { color: var(--ink); font-size: 18px; font-weight: 800; }
.role-card small { color: var(--muted); font-size: 14px; }
.role-icon {
    width: 62px; height: 62px; display: flex; align-items: center; justify-content: center;
    margin-bottom: 12px; border-radius: 18px; background: #F1E4D8; color: var(--brown); font-size: 28px; transition: .2s;
}
.role-tick {
    position: absolute; top: -10px; right: -8px; width: 30px; height: 30px;
    display: none; align-items: center; justify-content: center;
    border-radius: 50%; background: var(--primary); color: #fff; border: 3px solid #fff;
}
.role-tick .ic { width: 14px; height: 14px; stroke-width: 3.2; }
.role:hover .role-card { border-color: #CDBBA8; }
.role input:checked + .role-card { border-color: var(--primary); background: #F6F4FF; box-shadow: 0 8px 20px rgba(47, 34, 112, .1); }
.role input:checked + .role-card .role-icon { background: var(--primary); color: var(--secondary); }
.role input:checked + .role-card .role-tick { display: flex; }
.role input:focus-visible + .role-card { box-shadow: 0 0 0 4px rgba(47, 34, 112, .2); }

/* ---------- LUPA SANDI / KONFIRMASI ---------- */
.quick-test {
    display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    margin-bottom: 24px; padding: 14px 20px; border-radius: 18px; background: var(--soft);
}
.quick-test > span { color: var(--brown); font-size: 14px; font-weight: 700; letter-spacing: .4px; }
.chip-btn { padding: 7px 14px; border: none; border-radius: 8px; background: #F3EAE0; color: var(--ink); font-size: 14px; font-weight: 800; }
.chip-btn.is-yellow { background: var(--secondary); }

.seal { position: relative; width: 112px; margin: 14px auto 18px; }
.seal-outer { display: flex; width: 112px; height: 112px; align-items: center; justify-content: center; border-radius: 50%; background: #F6E8DA; }
.seal-inner { display: flex; width: 78px; height: 78px; align-items: center; justify-content: center; border-radius: 50%; background: var(--primary); color: var(--secondary); font-size: 36px; }
.seal-badge {
    position: absolute; right: 0; bottom: 6px; width: 36px; height: 36px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 50%; background: var(--secondary); color: var(--primary-dark); border: 3px solid #fff;
}
.seal-badge .ic { width: 16px; height: 16px; stroke-width: 3.2; }

.info-box {
    display: flex; gap: 16px; align-items: flex-start; margin-top: 8px; padding: 22px 24px;
    border-radius: 22px; background: var(--soft);
}
.info-icon { display: flex; width: 48px; height: 48px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 14px; background: #fff; color: var(--ink); font-size: 22px; }
.info-box b { color: var(--ink); font-size: 19px; font-weight: 800; }
.info-box p { margin-top: 4px; color: var(--text); font-size: 16px; line-height: 1.7; }
.info-box p b { font-size: inherit; }

.resend { display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap; margin-top: 22px; color: var(--text); font-size: 17px; }
.resend-timer { color: #6B5A00; font-weight: 800; }

.or { position: relative; margin: 22px 0; text-align: center; }
.or::before { content: ""; position: absolute; top: 50%; left: 0; right: 0; height: 1px; background: var(--line); }
.or span { position: relative; padding: 0 16px; background: #fff; color: var(--muted); font-size: 13px; font-weight: 700; letter-spacing: 2px; }

.note-box {
    display: flex; align-items: center; gap: 14px; margin-top: 18px; padding: 16px 20px;
    border-radius: 16px; background: var(--soft); color: var(--text);
}
.note-box .ic { width: 22px; height: 22px; color: var(--brown-soft); }
.note-box p { font-size: 15px; line-height: 1.5; }

/* ---------- RESPONSIVE ---------- */
@media (max-width: 1100px) {
    .auth-split, .auth-split--help { grid-template-columns: 1fr; }
    .auth-card, .auth-card--center { order: 1; align-self: stretch; }
    .auth-panel { order: 2; }
    .panel-visual { padding-left: 4%; padding-right: 4%; }
}

@media (max-width: 720px) {
    .auth-header { padding: 12px 18px; }
    .auth-brand img { height: 46px; }
    .auth-brand strong { font-size: 22px; }
    .auth-brand span { font-size: 10px; letter-spacing: 1.4px; }
    .auth-main { padding: 20px 14px 40px; }
    .auth-card { border-radius: 30px; padding: 28px 20px; }
    .form-row { grid-template-columns: 1fr; gap: 0; }
    .card-head { flex-direction: column; align-items: flex-start; }
    .roles { gap: 10px; }
    .role-card { padding: 18px 6px 14px; border-radius: 20px; }
    .role-card b { font-size: 15px; }
    .role-card small { font-size: 12px; }
    .role-icon { width: 48px; height: 48px; font-size: 22px; }
    .input-wrap input { height: 56px; font-size: 16px; }
    .btn-submit { height: 60px; font-size: 17px; }
    .panel-visual, .panel-visual--wide, .panel-visual--framed { display: none; }
    .tiles { grid-template-columns: 1fr; }
    .auth-panel { border-radius: 28px; padding: 28px 22px; }
    .info-box { padding: 18px; }
    .switch { font-size: 16px; }
}

    </style>
</head>
<body class="auth-body <?= $this->renderSection('bodyClass') ?>">

<header class="auth-header">
    <a href="<?= base_url('/') ?>" class="auth-brand" aria-label="Grosir Bu Dewi, ke beranda">
        <img src="<?= base_url('assets/images/logo/logo-grosir-bu-dewi.png') ?>" alt="">
        <div>
            <strong>GROSIR BU DEWI</strong>
            <span>SEMBAKO &amp; KEBUTUHAN HARIAN</span>
        </div>
    </a>
</header>

<main class="auth-main">
    <?= $this->renderSection('content') ?>
</main>

<script>
/* =========================================
   GROSIR BU DEWI
   AUTH PAGES JAVASCRIPT
   Lokasi: public/assets/js/auth.js
   Catatan: validasi di sini hanya untuk kenyamanan pengguna.
   Validasi yang sebenarnya tetap dilakukan di server (CodeIgniter).
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    var EYE_ON  = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var EYE_OFF = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0 1 12 5c6 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6C3.7 8.4 2 12 2 12s4 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    var PHONE_RE = /^(\+?62|0)8[0-9]{7,12}$/;

    function showError(el, message) {
        if (!el) return;
        el.textContent = message;
        el.hidden = !message;
    }

    function setValidity(input, state) {
        input.classList.toggle('invalid', state === 'invalid');
        input.classList.toggle('valid', state === 'valid');
    }

    // 1. TAMPILKAN / SEMBUNYIKAN KATA SANDI
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!input) return;

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? EYE_OFF : EYE_ON;
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });


    // 2. HALAMAN DAFTAR
    var registerForm = document.getElementById('registerForm');

    if (registerForm) {
        var pass = registerForm.querySelector('#password');
        var confirm = registerForm.querySelector('#password_confirm');
        var strength = document.getElementById('strength');
        var strengthLabel = document.getElementById('strengthLabel');
        var matchMsg = document.getElementById('matchMsg');
        var labels = ['Belum diisi', 'Lemah', 'Sedang', 'Kuat'];

        function scorePassword(value) {
            if (!value) return 0;
            var score = 0;
            if (value.length >= 8) score++;
            if (/[A-Za-z]/.test(value) && /\d/.test(value)) score++;
            if (value.length >= 12 || (/[a-z]/.test(value) && /[A-Z]/.test(value) && /[^A-Za-z0-9]/.test(value))) score++;
            return Math.max(score, 1);
        }

        function updateMatch() {
            if (!confirm.value) {
                matchMsg.textContent = '';
                matchMsg.className = 'field-msg';
                setValidity(confirm, '');
                return;
            }
            var same = confirm.value === pass.value;
            matchMsg.textContent = same ? 'Kata sandi cocok.' : 'Kata sandi tidak sama.';
            matchMsg.className = 'field-msg ' + (same ? 'is-ok' : 'is-error');
            setValidity(confirm, same ? 'valid' : 'invalid');
        }

        pass.addEventListener('input', function () {
            var level = scorePassword(pass.value);
            strength.setAttribute('data-level', String(level));
            strengthLabel.textContent = labels[level];
            updateMatch();
        });
        confirm.addEventListener('input', updateMatch);

        registerForm.addEventListener('submit', function (event) {
            var errorBox = document.getElementById('formError');
            var nama = registerForm.querySelector('#nama');
            var nomor = registerForm.querySelector('#nomor_whatsapp');
            var email = registerForm.querySelector('#email');
            var terms = registerForm.querySelector('#terms');
            var message = '';

            [nama, nomor, email, pass, confirm].forEach(function (el) { setValidity(el, ''); });

            if (!nama.value.trim()) { setValidity(nama, 'invalid'); message = 'Nama lengkap wajib diisi.'; }
            else if (!PHONE_RE.test(nomor.value.replace(/[\s-]/g, ''))) { setValidity(nomor, 'invalid'); message = 'Nomor WhatsApp tidak valid. Contoh: 081234567890'; }
            else if (!EMAIL_RE.test(email.value.trim())) { setValidity(email, 'invalid'); message = 'Alamat email tidak valid.'; }
            else if (pass.value.length < 8 || !/[A-Za-z]/.test(pass.value) || !/\d/.test(pass.value)) { setValidity(pass, 'invalid'); message = 'Kata sandi minimal 8 karakter dengan kombinasi huruf dan angka.'; }
            else if (pass.value !== confirm.value) { setValidity(confirm, 'invalid'); message = 'Konfirmasi kata sandi tidak sama.'; }
            else if (!terms.checked) { message = 'Anda harus menyetujui Syarat dan Ketentuan serta Kebijakan Privasi.'; }

            if (message) {
                event.preventDefault();
                showError(errorBox, message);
                return;
            }

            showError(errorBox, '');
            lockSubmit(registerForm, 'Memproses...');
        });
    }


    // 3. HALAMAN MASUK
    var loginForm = document.getElementById('loginForm');

    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            var errorBox = document.getElementById('formError');
            var email = loginForm.querySelector('#email');
            var pass = loginForm.querySelector('#password');
            var message = '';

            setValidity(email, '');
            setValidity(pass, '');

            if (!EMAIL_RE.test(email.value.trim())) { setValidity(email, 'invalid'); message = 'Masukkan alamat email yang valid.'; }
            else if (!pass.value) { setValidity(pass, 'invalid'); message = 'Kata sandi wajib diisi.'; }

            if (message) {
                event.preventDefault();
                showError(errorBox, message);
                return;
            }

            showError(errorBox, '');
            lockSubmit(loginForm, 'Memproses...');
        });
    }


    // 4. HALAMAN LUPA KATA SANDI
    var recoveryForm = document.getElementById('recoveryForm');

    if (recoveryForm) {
        var recEmail = recoveryForm.querySelector('#email');
        var emailMsg = document.getElementById('emailMsg');

        function checkEmail(live) {
            var value = recEmail.value.trim();

            if (!value) {
                emailMsg.textContent = live ? '' : 'Alamat email wajib diisi.';
                emailMsg.className = 'field-msg' + (live ? '' : ' is-error');
                setValidity(recEmail, live ? '' : 'invalid');
                return false;
            }
            if (!EMAIL_RE.test(value)) {
                emailMsg.textContent = 'Format email belum benar. Contoh: nama@email.com';
                emailMsg.className = 'field-msg is-error';
                setValidity(recEmail, 'invalid');
                return false;
            }
            emailMsg.textContent = 'Format email sudah benar.';
            emailMsg.className = 'field-msg is-ok';
            setValidity(recEmail, 'valid');
            return true;
        }

        recEmail.addEventListener('input', function () { checkEmail(true); });

        recoveryForm.addEventListener('submit', function (event) {
            if (!checkEmail(false)) {
                event.preventDefault();
                recEmail.focus();
                return;
            }
            lockSubmit(recoveryForm, 'Mengirim...');
        });

        // Hanya muncul bila $showQuickTest = true di view (prototyping)
        document.querySelectorAll('[data-fill]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                recEmail.value = btn.getAttribute('data-fill');
                checkEmail(true);
            });
        });
    }


    // 5. HALAMAN KONFIRMASI: HITUNG MUNDUR KIRIM ULANG
    var resendForm = document.getElementById('resendForm');

    if (resendForm) {
        var resendBtn = document.getElementById('resendBtn');
        var resendTimer = document.getElementById('resendTimer');
        var remaining = parseInt(resendForm.getAttribute('data-seconds'), 10) || 60;

        function renderTimer() {
            if (remaining > 0) {
                resendTimer.textContent = '(' + remaining + 's)';
                resendBtn.disabled = true;
            } else {
                resendTimer.textContent = '';
                resendBtn.disabled = false;
            }
        }

        renderTimer();

        var interval = setInterval(function () {
            remaining--;
            renderTimer();
            if (remaining <= 0) clearInterval(interval);
        }, 1000);
    }


    // HELPER: cegah klik ganda saat form dikirim
    function lockSubmit(form, text) {
        var btn = form.querySelector('button[type="submit"].btn-submit');
        if (!btn) return;
        setTimeout(function () {
            btn.disabled = true;
            var label = btn.querySelector('span');
            if (label) label.textContent = text;
        }, 0);
    }

});

</script>
</body>
</html>