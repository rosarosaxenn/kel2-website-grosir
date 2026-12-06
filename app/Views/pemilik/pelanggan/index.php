<?php
// ===== SIDEBAR (identik dengan dashboard) =====
function rupiahPelanggan($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
function boolPelanggan($v)
{
    return in_array(strtolower(trim((string) $v)), ['1', 'true', 't', 'yes', 'on'], true);
}
function inisialPelanggan($nama)
{
    $kata = preg_split('/\s+/', trim((string) $nama));
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
    }
    return $hasil ?: '?';
}

// ===== DATA DARI CONTROLLER (database) =====
$pelanggan         = $pelanggan ?? [];
$riwayatTransaksi  = $riwayatTransaksi ?? []; // opsional: [id_pelanggan => [baris penjualan terakhir]]
$totalPelanggan    = $totalPelanggan ?? count($pelanggan);
$pelangganAktif    = $pelangganAktif ?? 0;
$mitraPlafon       = $mitraPlafon ?? 0;
$pelangganBaru     = $pelangganBaru ?? 0;

$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');

// Ringkasan yang dihitung dari data nyata $pelanggan
$jmlMitra = $jmlUmum = $melebihi = 0;
$totalPlafon = 0.0;
foreach ($pelanggan as $p) {
    if (($p['tipe_pelanggan'] ?? 'Umum') === 'Mitra Warung Grosir') {
        $jmlMitra++;
        $totalPlafon += (float) ($p['batas_utang'] ?? 0);
        if ((float) ($p['batas_utang'] ?? 0) > 1000000) $melebihi++;
    } else {
        $jmlUmum++;
    }
}
$rataPlafon = $jmlMitra ? $totalPlafon / $jmlMitra : 0;
$persenAktif = $totalPelanggan > 0 ? round($pelangganAktif / $totalPelanggan * 100, 1) : 0;

$byId = [];
foreach ($pelanggan as $p) {
    $byId[$p['id_pelanggan']] = $p;
}
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Data Pelanggan') ?> - Grosir Bu Dewi</title>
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
            background: #fdf8f3;
            color: var(--ink);
            font-size: 13px
        }

        a {
            text-decoration: none;
            color: inherit
        }

        h3 {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            color: #35256f
        }

        .avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--yellow);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 10px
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
            font-size: 11px;
            font-weight: 400;
            color: #8c8176
        }

        .topbar b {
            color: var(--purple)
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px
        }

        .search {
            padding: 9px 14px;
            width: 290px;
            border: 1px solid var(--line);
            background: #faf9f7;
            border-radius: 8px;
            font-size: 10px;
            color: var(--muted)
        }

        .top-user {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 10px;
            line-height: 1.3
        }

        .top-user small {
            display: block;
            color: var(--muted);
            font-size: 8px
        }

        .top-user img {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--yellow)
        }

        .content {
            padding: 28px 26px
        }

        /* ===== HEAD ===== */
        .page-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 22px
        }

        .page-head h1 {
            font-family: 'Playfair Display', serif;
            font-size: 34px;
            color: var(--purple);
            margin-bottom: 10px
        }

        .page-head p {
            font-size: 11px;
            color: #6f6578;
            line-height: 1.7;
            max-width: 560px
        }

        .head-actions {
            display: grid;
            grid-template-columns: auto auto;
            gap: 10px;
            justify-items: stretch
        }

        .btn {
            border: 0;
            cursor: pointer;
            font-family: inherit;
            padding: 12px 16px;
            background: var(--purple);
            color: #fff;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            display: inline-flex;
            gap: 8px;
            align-items: center;
            justify-content: center;
            white-space: nowrap
        }

        .btn-light {
            background: #fff;
            color: var(--purple);
            border: 1px solid #ddd3c8
        }

        .btn-yellow {
            background: var(--yellow);
            color: var(--purple)
        }

        .head-actions .btn:first-child {
            grid-column: 1/3;
            justify-self: end
        }

        /* ===== STATS ===== */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px
        }

        .stat {
            background: #fff;
            border: 1px solid #efe6dc;
            border-radius: 12px;
            padding: 16px 18px;
            min-height: 140px;
            display: flex;
            flex-direction: column
        }

        .stat-head {
            display: flex;
            justify-content: space-between;
            gap: 8px
        }

        .stat-label {
            font-size: 9px;
            color: #5f5470;
            font-weight: 800;
            line-height: 1.5;
            letter-spacing: .3px
        }

        .stat-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            font-size: 12px;
            flex-shrink: 0
        }

        .ic-p {
            background: #f0edfc;
            color: #49358e
        }

        .ic-y {
            background: #fff5d9;
            color: #c99417
        }

        .ic-g {
            background: #f1ebe3;
            color: #6b5a47
        }

        .ic-r {
            background: #ffe8e5;
            color: #d84d43
        }

        .stat h2 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: #39266f;
            margin: 10px 0 auto;
            line-height: 1.25
        }

        .stat h2.red {
            color: var(--red)
        }

        .stat-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 9px;
            color: #6f6578;
            margin-top: 12px
        }

        .tagc {
            background: #f6f1ea;
            color: #7a6c5c;
            font-size: 8px;
            font-weight: 700;
            padding: 6px 9px;
            border-radius: 5px;
            text-align: center
        }

        .tagc.r {
            background: #ffe8e5;
            color: var(--red)
        }

        .tagc.g {
            background: transparent;
            color: #39266f;
            font-weight: 800;
            font-size: 9px;
            padding: 0
        }

        .dotg {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--green);
            display: inline-block;
            margin-right: 6px
        }

        .bar-pg {
            height: 5px;
            background: #eee8e0;
            border-radius: 5px;
            margin-top: 8px
        }

        .bar-pg i {
            display: block;
            height: 100%;
            border-radius: 5px;
            background: var(--green)
        }

        /* ===== SOP ===== */
        .sop {
            display: flex;
            align-items: center;
            gap: 16px;
            background: linear-gradient(110deg, #30216f, #3c2a85);
            color: #fff;
            padding: 20px 22px;
            border-radius: 14px;
            margin-bottom: 22px;
            overflow: hidden;
            position: relative
        }

        .sop-icon {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            background: var(--yellow);
            color: var(--purple);
            display: grid;
            place-items: center;
            border-radius: 11px;
            font-size: 18px
        }

        .sop-tag {
            background: var(--yellow);
            color: var(--purple);
            font-size: 8px;
            font-weight: 800;
            padding: 3px 7px;
            border-radius: 4px;
            margin-right: 8px
        }

        .sop h4 {
            font-size: 11px;
            margin-bottom: 7px;
            display: flex;
            align-items: center
        }

        .sop p {
            font-size: 10px;
            line-height: 1.7;
            color: #ded8ef;
            max-width: 760px
        }

        .sop p b {
            color: var(--yellow)
        }

        .sop .sop-btn {
            margin-left: auto;
            flex-shrink: 0;
            background: #ffffff18;
            border: 1px solid #ffffff30;
            padding: 11px 14px;
            border-radius: 7px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap
        }

        /* ===== PANEL ===== */
        .panel {
            background: #fff;
            border: 1px solid #efe6dc;
            border-radius: 14px;
            margin-bottom: 22px;
            overflow: hidden
        }

        .filter-box {
            padding: 20px 20px 16px
        }

        .filters {
            display: grid;
            grid-template-columns: 2.2fr 1fr 1fr 1fr;
            gap: 10px
        }

        .filters input,
        .filters select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #efe6dc;
            background: #fbf8f4;
            border-radius: 8px;
            font-family: inherit;
            font-size: 10px;
            color: #554b5e;
            font-weight: 700;
            outline: none
        }

        .filters input {
            font-weight: 400;
            padding-left: 38px
        }

        .sw {
            position: relative
        }

        .sw i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #8c8176;
            font-size: 12px
        }

        .loc-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            font-size: 9px;
            font-weight: 800;
            color: #5f5470
        }

        .loc-row .chipf {
            padding: 6px 12px;
            border-radius: 20px;
            background: #f6f1ea;
            color: #7a6c5c;
            font-weight: 700;
            cursor: pointer
        }

        .loc-row .chipf.on {
            background: var(--purple);
            color: #fff
        }

        .loc-row .reset {
            margin-left: auto;
            font-weight: 700;
            color: #6f6578;
            cursor: pointer;
            background: none;
            border: 0;
            font-family: inherit;
            font-size: 9px
        }

        .tbl-head {
            background: #fcf7f1;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .tbl-head h3 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 19px
        }

        .tbl-head h3 small {
            font-family: 'DM Sans';
            font-size: 9px;
            background: #f1e9df;
            color: #7a6c5c;
            padding: 4px 9px;
            border-radius: 5px;
            font-weight: 700
        }

        .tbl-head span {
            font-size: 9px;
            color: #7a6c5c
        }

        .tw {
            overflow-x: auto
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th {
            background: #f8f1e8;
            color: #7a6c5c;
            font-size: 8px;
            text-align: left;
            padding: 14px 10px;
            letter-spacing: .3px;
            font-weight: 800
        }

        th.r,
        td.r {
            text-align: right
        }

        td {
            border-top: 1px solid #f0e9e1;
            padding: 16px 10px;
            font-size: 9px;
            color: #6f6578;
            vertical-align: middle
        }

        tbody tr.sel td {
            background: #fcf7f1
        }

        tbody tr {
            cursor: pointer
        }

        .po b {
            display: block;
            font-size: 11px;
            color: var(--purple);
            font-weight: 800
        }

        .po small {
            font-size: 8px;
            color: #8c8176;
            font-weight: 700
        }

        .sup b {
            display: block;
            font-size: 11px;
            color: #382d50;
            margin-bottom: 5px
        }

        .tipe {
            font-size: 8px;
            font-weight: 800;
            padding: 3px 7px;
            border-radius: 4px;
            display: inline-block
        }

        .tipe.dist {
            background: #e9e4fa;
            color: #49358e
        }

        .tipe.pasar {
            background: var(--yellow);
            color: #5a4410
        }

        .tipe.gula {
            background: #f1e9df;
            color: #7a6c5c
        }

        .tgl b {
            display: block;
            font-size: 10px;
            color: #382d50
        }

        .tgl small {
            font-size: 8px;
            color: #8c8176
        }

        .tot b {
            display: block;
            font-size: 12px;
            color: #382d50
        }

        .tot small {
            font-size: 8px;
            color: #8c8176
        }

        .lok {
            background: #f1ebe3;
            color: #5f5470;
            font-weight: 700;
            font-size: 8px;
            padding: 8px 10px;
            border-radius: 6px;
            display: inline-flex;
            gap: 7px;
            align-items: center
        }

        .pill {
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 8px;
            font-weight: 800;
            display: inline-flex;
            gap: 6px;
            align-items: center
        }

        .pill.green {
            background: #dcf5e9;
            color: #13835b
        }

        .pill.yellow {
            background: #fff1cf;
            color: #a27a1b
        }

        .pill.gray {
            background: #eee9e4;
            color: #7a6c5c
        }

        .acts {
            display: flex;
            gap: 14px;
            color: #6f6578;
            font-size: 13px
        }

        /* ===== DETAIL ===== */
        .detail {
            padding: 28px 26px
        }

        .d-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 22px
        }

        .d-head h2 {
            font-family: 'Playfair Display', serif;
            color: var(--purple);
            font-size: 26px;
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap
        }

        .d-head h2 .pill {
            font-family: 'DM Sans'
        }

        .d-head p {
            font-size: 10px;
            color: #6f6578;
            margin-top: 8px
        }

        .d-btns {
            display: grid;
            gap: 8px
        }

        .d-info {
            background: #fcf7f1;
            border: 1px solid #f3eadf;
            border-radius: 11px;
            padding: 20px;
            display: grid;
            grid-template-columns: 1.3fr 1fr 1fr 1fr;
            gap: 18px;
            margin-bottom: 26px
        }

        .d-info span {
            display: block;
            font-size: 8px;
            font-weight: 800;
            color: #6f6578;
            margin-bottom: 7px;
            letter-spacing: .3px
        }

        .d-info b {
            display: block;
            font-size: 12px;
            color: #382d50;
            margin-bottom: 3px
        }

        .d-info b.g {
            color: var(--green);
            font-size: 11px
        }

        .d-info small {
            font-size: 9px;
            color: #8c8176;
            line-height: 1.5
        }

        .sec-title {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            color: var(--purple);
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 9px
        }

        .d-bottom {
            display: grid;
            grid-template-columns: 1.7fr 1fr;
            gap: 18px;
            margin-top: 22px
        }

        .cat-box {
            background: #fcf7f1;
            border: 1px solid #f3eadf;
            border-radius: 11px;
            padding: 18px
        }

        .cat-box h4 {
            color: var(--purple);
            font-size: 12px;
            margin-bottom: 12px;
            display: flex;
            gap: 8px;
            align-items: center
        }

        .quote {
            background: #fff;
            border: 1px solid #f0e9e1;
            border-radius: 9px;
            padding: 18px;
            font-family: 'Playfair Display', serif;
            font-style: italic;
            font-size: 12px;
            line-height: 1.8;
            color: #554b5e
        }

        .cat-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 14px;
            font-size: 8px;
            color: #6f6578;
            font-weight: 700
        }

        .cat-foot .ok {
            color: var(--green);
            text-align: right;
            font-weight: 800
        }

        .sum-box {
            background: #f8eee3;
            border-radius: 11px;
            padding: 20px
        }

        .sum-line {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 11px;
            padding: 8px 0;
            color: #554b5e
        }

        .sum-line b {
            color: #382d50
        }

        .sum-line.g {
            color: var(--green);
            font-size: 10px
        }

        .sum-line.final {
            border-top: 1px solid #e6d6c5;
            margin-top: 8px;
            padding-top: 16px;
            align-items: center
        }

        .sum-line.final span {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            color: var(--purple);
            font-weight: 700
        }

        .sum-line.final b {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: var(--purple)
        }

        .sum-box small {
            font-size: 8px;
            color: #8c8176;
            letter-spacing: .3px;
            font-weight: 700
        }

        /* ===== FORM ===== */
        .f-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 22px
        }

        .f-head h2 {
            font-family: 'Playfair Display', serif;
            color: var(--purple);
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px
        }

        .f-head h2 i {
            width: 10px;
            height: 10px;
            background: var(--yellow);
            border-radius: 50%;
            display: inline-block
        }

        .f-head p {
            font-size: 11px;
            color: #6f6578;
            margin-top: 8px;
            max-width: 480px;
            line-height: 1.6
        }

        .tipe-sw {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 9px;
            font-weight: 700;
            color: #6f6578
        }

        .seg {
            display: flex;
            background: #f6f1ea;
            border-radius: 8px;
            padding: 4px;
            gap: 3px
        }

        .seg span {
            padding: 10px 14px;
            font-size: 9px;
            font-weight: 700;
            color: #6f6578;
            border-radius: 6px;
            text-align: center;
            cursor: pointer;
            line-height: 1.4
        }

        .seg span.on {
            background: var(--purple);
            color: #fff;
            font-weight: 800
        }

        .f-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 22px
        }

        .field label {
            display: block;
            font-size: 10px;
            font-weight: 800;
            color: #382d50;
            margin-bottom: 8px
        }

        .field small {
            display: block;
            font-size: 9px;
            color: #8c8176;
            margin-top: 8px;
            line-height: 1.5
        }

        .inp {
            position: relative
        }

        .inp>i {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #8c8176;
            font-size: 12px;
            pointer-events: none
        }

        .inp input,
        .inp select,
        .field textarea,
        .petugas {
            width: 100%;
            padding: 13px 14px 13px 38px;
            border: 1px solid #efe6dc;
            background: #faf6f1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11px;
            color: #382d50;
            outline: none;
            appearance: none
        }

        .field textarea {
            padding-left: 14px;
            min-height: 76px;
            resize: vertical
        }

        .petugas {
            padding-left: 14px;
            background: #fff
        }

        .two-box {
            display: grid;
            grid-template-columns: 1.3fr 1fr;
            gap: 14px;
            background: #faf1e6;
            border-radius: 11px;
            padding: 18px;
            margin-bottom: 26px
        }

        .choices {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px
        }

        .choice {
            background: #fff;
            border: 1px solid #efe6dc;
            border-radius: 9px;
            padding: 14px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
            cursor: pointer
        }

        .choice input {
            accent-color: var(--purple);
            margin-top: 4px
        }

        .choice b {
            display: block;
            font-size: 12px;
            color: var(--purple);
            margin-bottom: 4px
        }

        .choice small {
            font-size: 9px;
            color: #8c8176;
            margin: 0
        }

        .choice:has(input:checked) {
            border-color: var(--purple)
        }

        .it-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px
        }

        .it-head span {
            font-size: 9px;
            color: #6f6578;
            font-weight: 700
        }

        .items th {
            background: #f8f1e8
        }

        .items td {
            padding: 9px 8px;
            border-top: 0
        }

        .items input,
        .items select {
            width: 100%;
            padding: 12px 11px;
            border: 1px solid #efe6dc;
            background: #faf6f1;
            border-radius: 7px;
            font-family: inherit;
            font-size: 11px;
            color: #382d50;
            outline: none;
            appearance: none
        }

        .items .gold {
            color: #c39316;
            font-weight: 700
        }

        .items .qty-w {
            display: flex;
            gap: 6px
        }

        .items .qty-w input {
            width: 60px;
            font-weight: 800;
            text-align: center
        }

        .items .qty-w select {
            width: 80px;
            font-weight: 700
        }

        .sub {
            font-size: 12px;
            font-weight: 800;
            color: #382d50;
            white-space: nowrap
        }

        .rm {
            border: 0;
            background: #ffe8e5;
            color: var(--red);
            border-radius: 6px;
            padding: 8px 10px;
            cursor: pointer
        }

        .add-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 14px 0 26px;
            font-size: 11px;
            color: #6f6578
        }

        .add-row b {
            color: var(--purple);
            font-size: 15px
        }

        .f-bottom {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 22px
        }

        .pay {
            display: flex;
            gap: 10px;
            margin-bottom: 20px
        }

        .pay .choice {
            padding: 11px 14px;
            align-items: center
        }

        .pay .choice b {
            margin: 0;
            font-size: 10px;
            color: #382d50
        }

        .stmt {
            background: #fff6dc;
            border: 1px solid #f3e3a8;
            border-radius: 11px;
            padding: 18px;
            display: flex;
            gap: 11px;
            font-size: 10px;
            line-height: 1.7;
            color: #5a4410;
            margin-bottom: 16px
        }

        .stmt input {
            accent-color: var(--purple);
            margin-top: 3px;
            flex-shrink: 0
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

        .f-actions {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 12px
        }

        .f-actions .btn {
            padding: 18px;
            font-size: 11px
        }

        .btn-reset {
            background: #f1ebe3;
            color: #5f5470
        }

        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .d-info,
            .f-grid,
            .d-bottom,
            .f-bottom,
            .two-box {
                grid-template-columns: 1fr
            }

            .filters {
                grid-template-columns: 1fr 1fr
            }
        }

        @media(max-width:900px) {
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

            .page-head,
            .sop,
            .f-head,
            .d-head {
                flex-direction: column;
                align-items: flex-start
            }

            .stats {
                grid-template-columns: 1fr
            }
        }

        .hd-act {
            display: flex;
            flex-wrap: nowrap;
            gap: 8px;
            justify-content: flex-end;
            align-items: center;
            max-width: none;
            flex-shrink: 0
        }

        .hd-act .btn {
            padding: 11px 12px;
            font-size: 9px;
            min-height: 42px
        }

        @media(max-width:1150px) {
            .page-head {
                align-items: flex-start
            }

            .hd-act {
                flex-wrap: wrap;
                max-width: 520px
            }
        }

        .stat-sub {
            font-size: 9px;
            color: #6f6578;
            line-height: 1.5
        }

        .stat h2.big {
            font-size: 30px
        }

        .tagc.pu {
            background: #30216f;
            color: #fff
        }

        .tagc.yl {
            background: #fff1cf;
            color: #a27a1b
        }

        .pl-filter {
            padding: 22px 20px
        }

        .pl-top {
            display: grid;
            grid-template-columns: 1.6fr 1.4fr;
            gap: 16px;
            align-items: center
        }

        .pl-tabs {
            display: flex;
            background: #f6f1ea;
            border-radius: 9px;
            padding: 4px;
            gap: 2px
        }

        .pl-tabs span {
            flex: 1;
            text-align: center;
            padding: 10px 8px;
            font-size: 9px;
            font-weight: 700;
            color: #6f6578;
            border-radius: 6px;
            cursor: pointer;
            white-space: nowrap
        }

        .pl-tabs span.on {
            background: var(--purple);
            color: #fff;
            font-weight: 800
        }

        .pl-row2 {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 18px;
            font-size: 9px;
            font-weight: 800;
            color: #6f6578
        }

        .pl-row2 select {
            padding: 9px 12px;
            border: 1px solid #efe6dc;
            background: #fbf8f4;
            border-radius: 7px;
            font-family: inherit;
            font-size: 10px;
            color: #554b5e;
            font-weight: 600;
            outline: none
        }

        .pl-row2 .reset {
            margin-left: auto;
            font-weight: 700;
            cursor: pointer;
            background: none;
            border: 0;
            font-family: inherit;
            font-size: 9px;
            color: #6f6578
        }

        .pl-head {
            padding: 22px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px
        }

        .pl-head h3 {
            font-size: 19px;
            display: flex;
            align-items: center;
            gap: 10px
        }

        .pl-head p {
            font-size: 9px;
            color: #6f6578;
            margin-top: 5px
        }

        .pl-pill {
            background: #fff1cf;
            color: #6b5210;
            font-size: 9px;
            font-weight: 800;
            padding: 8px 12px;
            border-radius: 16px
        }

        .pl-code {
            background: #eee9e3;
            color: #6f6578;
            font-size: 9px;
            font-weight: 800;
            padding: 6px 8px;
            border-radius: 5px;
            font-family: monospace;
            white-space: nowrap
        }

        .pl-av {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #eee9e3;
            color: var(--purple);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 10px;
            flex-shrink: 0
        }

        .pl-nm {
            display: flex;
            gap: 10px;
            align-items: center
        }

        .pl-nm b {
            display: block;
            font-size: 12px;
            color: var(--purple)
        }

        .pl-nm small {
            font-size: 9px;
            color: #8c8176
        }

        .pl-wa {
            font-family: monospace;
            font-size: 10px;
            color: #382d50;
            white-space: nowrap
        }

        .pl-wa i {
            color: #6f6578;
            margin-right: 6px
        }

        .pl-tp {
            display: inline-block;
            background: #fff1cf;
            color: #6b5210;
            font-size: 8px;
            font-weight: 800;
            padding: 7px 10px;
            border-radius: 14px
        }

        .pl-tp.um {
            background: #eee9e3;
            color: #6f6578
        }

        .pl-tot b {
            display: block;
            font-size: 12px;
            color: var(--purple)
        }

        .pl-tot small {
            font-size: 9px;
            color: #8c8176
        }

        .pl-ut {
            min-width: 150px
        }

        .pl-ut .l1 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 10px;
            font-weight: 700;
            color: #382d50
        }

        .pl-ut .bar {
            height: 4px;
            background: #eee8e0;
            border-radius: 4px;
            margin: 6px 0 5px
        }

        .pl-ut .bar i {
            display: block;
            height: 100%;
            border-radius: 4px;
            background: #f0b429
        }

        .pl-ut small {
            font-size: 8px;
            font-weight: 700;
            color: #7a6c5c
        }

        .pl-bd {
            font-size: 8px;
            font-weight: 800;
            padding: 4px 8px;
            border-radius: 12px;
            background: #fff1cf;
            color: #a27a1b;
            white-space: nowrap
        }

        .pl-bd.g {
            background: #fff1cf;
            color: #a27a1b
        }

        .pl-bd.r {
            background: #ffe8e5;
            color: var(--red)
        }

        .pl-bd.n {
            background: #eee9e3;
            color: #7a6c5c
        }

        .pl-st {
            font-size: 8px;
            font-weight: 800;
            padding: 7px 10px;
            border-radius: 14px;
            background: #fff1cf;
            color: #a27a1b;
            white-space: nowrap
        }

        .pl-st.off {
            background: #ffe8e5;
            color: var(--red)
        }

        .pl-ac {
            display: flex;
            gap: 12px;
            align-items: center;
            justify-content: center;
            color: #6f6578;
            font-size: 13px;
            position: relative
        }

        .pl-ac button {
            border: 0;
            background: none;
            color: inherit;
            cursor: pointer;
            font-size: 13px;
            padding: 4px
        }

        .pl-ac .eyeb {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: var(--purple);
            color: #fff
        }

        .pl-pop {
            display: none;
            position: absolute;
            right: 0;
            top: 30px;
            background: #fff;
            border: 1px solid #efe6dc;
            border-radius: 9px;
            box-shadow: 0 8px 24px rgba(48, 33, 111, .15);
            padding: 6px;
            z-index: 20;
            min-width: 140px
        }

        .pl-pop.show {
            display: block
        }

        .pl-pop button {
            display: block;
            width: 100%;
            text-align: left;
            padding: 9px 10px;
            font-size: 10px;
            font-family: inherit;
            border-radius: 6px;
            color: #382d50;
            font-weight: 700
        }

        .pl-pop button:hover {
            background: #f6f1ea
        }

        .pl-pop button.dg {
            color: var(--red)
        }

        .pl-tr {
            cursor: pointer
        }

        .pl-tr.sel td {
            background: #fcf7f1
        }

        .pl-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            font-size: 9px;
            color: #6f6578;
            border-top: 1px solid #f0e9e1
        }

        .pl-pg {
            display: flex;
            gap: 6px;
            align-items: center
        }

        .pl-pg span {
            min-width: 26px;
            height: 26px;
            padding: 0 6px;
            border-radius: 6px;
            display: grid;
            place-items: center;
            font-weight: 700;
            color: #554b5e;
            cursor: pointer
        }

        .pl-pg span.on {
            background: var(--purple);
            color: #fff
        }

        .pl-pg span.dis {
            opacity: .35;
            cursor: default
        }

        .dt-eyebrow {
            font-size: 8px;
            font-weight: 800;
            letter-spacing: .8px;
            color: #a27a1b;
            margin-bottom: 6px
        }

        .dt-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 10px
        }

        .dt-head h3 {
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px
        }

        .dt-ok {
            background: #fff1cf;
            color: #6b5210;
            font-size: 9px;
            font-weight: 800;
            padding: 8px 12px;
            border-radius: 16px
        }

        .dt-grid {
            display: grid;
            grid-template-columns: 1fr 1.7fr;
            gap: 22px
        }

        .dt-card {
            background: #fbf3ea;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 12px
        }

        .dt-prof {
            display: flex;
            gap: 14px;
            align-items: center
        }

        .dt-ini {
            width: 62px;
            height: 62px;
            border-radius: 11px;
            background: var(--purple);
            color: #fff;
            display: grid;
            place-items: center;
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            flex-shrink: 0
        }

        .dt-prof h4 {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            color: var(--purple);
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap
        }

        .dt-prof h4 span {
            font-family: 'DM Sans';
            font-size: 8px;
            background: var(--purple);
            color: #fff;
            padding: 4px 7px;
            border-radius: 4px
        }

        .dt-prof b {
            display: block;
            font-size: 11px;
            color: #382d50;
            margin: 4px 0 2px
        }

        .dt-prof small {
            font-size: 9px;
            color: #8c8176
        }

        .dt-info {
            display: grid;
            gap: 14px
        }

        .dt-it {
            display: flex;
            gap: 10px
        }

        .dt-it>i {
            color: #6f6578;
            font-size: 13px;
            margin-top: 2px;
            width: 16px
        }

        .dt-it span {
            display: block;
            font-size: 8px;
            font-weight: 800;
            color: #6f6578;
            letter-spacing: .3px;
            margin-bottom: 4px
        }

        .dt-it b {
            font-size: 11px;
            color: #382d50;
            line-height: 1.6;
            display: block;
            font-weight: 600
        }

        .dt-it b.ph {
            font-family: monospace;
            font-size: 13px;
            font-weight: 800;
            color: var(--purple)
        }

        .dt-lim h5 {
            display: flex;
            justify-content: space-between;
            font-size: 8px;
            font-weight: 800;
            color: #6f6578;
            letter-spacing: .3px;
            margin-bottom: 10px
        }

        .dt-lim h5 em {
            font-style: normal;
            color: var(--purple)
        }

        .dt-lim .nums {
            display: flex;
            justify-content: space-between;
            align-items: flex-end
        }

        .dt-lim .nums b {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--purple);
            display: block
        }

        .dt-lim .nums small {
            font-size: 9px;
            color: #8c8176
        }

        .dt-lim .nums div:last-child {
            text-align: right
        }

        .dt-lim .nums div:last-child b {
            font-family: 'DM Sans';
            font-size: 12px;
            font-weight: 700;
            color: #382d50
        }

        .dt-lim .nums div:last-child small {
            color: #a27a1b;
            font-weight: 800
        }

        .dt-lim .bar {
            height: 6px;
            background: #eadfd4;
            border-radius: 5px;
            margin: 12px 0 8px
        }

        .dt-lim .bar i {
            display: block;
            height: 100%;
            background: #f0b429;
            border-radius: 5px
        }

        .dt-lim .ft {
            display: flex;
            justify-content: space-between;
            font-size: 8px;
            font-weight: 700;
            color: #6f6578
        }

        .dt-btns {
            display: grid;
            grid-template-columns: 1.1fr 1.1fr auto;
            gap: 8px
        }

        .dt-btns .btn {
            padding: 13px
        }

        .dt-btns .sq {
            width: 44px;
            border: 1px solid #ddd3c8;
            background: #fff;
            color: #6f6578;
            border-radius: 8px;
            cursor: pointer
        }

        .dt-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-bottom: 1px solid #efe6dc;
            margin-bottom: 16px
        }

        .dt-tabs div {
            padding: 14px;
            text-align: center;
            font-family: 'Playfair Display', serif;
            font-size: 14px;
            color: #8c8176;
            cursor: pointer;
            display: flex;
            gap: 10px;
            justify-content: center;
            align-items: center
        }

        .dt-tabs div.on {
            color: var(--purple);
            font-weight: 700;
            border-bottom: 2px solid var(--purple)
        }

        .dt-tx {
            background: #fbf3ea;
            border-radius: 11px;
            padding: 16px 18px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: center
        }

        .dt-tx .no {
            font-family: monospace;
            font-size: 9px;
            font-weight: 800;
            color: var(--purple);
            display: flex;
            gap: 8px;
            align-items: center;
            margin-bottom: 7px;
            flex-wrap: wrap
        }

        .dt-tx .no span {
            font-family: 'DM Sans';
            background: #fff1cf;
            color: #a27a1b;
            padding: 3px 7px;
            border-radius: 5px;
            font-size: 8px
        }

        .dt-tx p {
            font-size: 9px;
            color: #6f6578;
            line-height: 1.5
        }

        .dt-tx .mt {
            font-size: 9px;
            font-weight: 800;
            color: #382d50;
            margin-top: 6px
        }

        .dt-tx .am {
            text-align: right;
            white-space: nowrap
        }

        .dt-tx .am b {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            color: var(--purple);
            display: block
        }

        .dt-tx .am small {
            font-size: 8px;
            font-weight: 800;
            color: #a27a1b
        }

        .dt-empty {
            padding: 30px;
            text-align: center;
            color: #8c8176;
            font-size: 10px;
            line-height: 1.7;
            background: #fbf3ea;
            border-radius: 11px
        }

        .fm-wrap {
            padding: 24px 22px
        }

        .reg-ic {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--purple);
            color: #fff;
            display: grid;
            place-items: center;
            flex-shrink: 0
        }

        .f2g {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px
        }

        .f2g .span2 {
            grid-column: span 2
        }

        .plf {
            background: #fcf3e9;
            border-radius: 11px;
            padding: 18px;
            margin-top: 6px;
            margin-bottom: 22px
        }

        .plf-h {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px
        }

        .plf-h label {
            display: flex;
            gap: 10px;
            align-items: center;
            font-weight: 800;
            font-size: 12px;
            color: var(--purple);
            cursor: pointer
        }

        .plf-h label input {
            accent-color: var(--purple);
            width: 15px;
            height: 15px
        }

        .plf-h span {
            background: #fff1cf;
            color: #6b5210;
            font-size: 8px;
            font-weight: 800;
            padding: 6px 10px;
            border-radius: 12px
        }

        .plf .g2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px
        }

        .rp {
            position: relative
        }

        .rp em {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-style: normal;
            font-size: 11px;
            color: #6f6578
        }

        .rp input {
            padding-left: 38px !important
        }

        .fld input,
        .fld select,
        .fld textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #efe6dc;
            background: #faf6f1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11px;
            color: #382d50;
            outline: none
        }

        .fld label {
            display: block;
            font-size: 9px;
            font-weight: 800;
            color: #6f6578;
            margin-bottom: 8px;
            letter-spacing: .2px
        }

        .fld small {
            display: block;
            font-size: 9px;
            color: #6f6578;
            margin-top: 8px;
            line-height: 1.5
        }

        .pl-opt .choice {
            padding: 16px
        }

        .pl-opt .choice:has(input:checked) {
            border: 2px solid var(--purple)
        }

        .pl-opt .choice b {
            font-size: 12px
        }

        .pl-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px
        }

        .pl-actions .btn {
            padding: 16px 20px;
            font-size: 11px
        }

        .cards4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 6px
        }

        .cards4>div {
            background: #fff;
            border: 1px solid #efe6dc;
            border-radius: 13px;
            padding: 26px 22px
        }

        .cards4 .n {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            color: #e1d6b8;
            margin-bottom: 14px;
            display: block
        }

        .cards4 h4 {
            font-size: 13px;
            color: var(--purple);
            margin-bottom: 10px
        }

        .cards4 p {
            font-size: 10px;
            color: #6f6578;
            line-height: 1.7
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

        @media(max-width:1250px) {

            .pl-top,
            .dt-grid,
            .cards4 {
                grid-template-columns: 1fr 1fr
            }

            .pl-top,
            .dt-grid {
                grid-template-columns: 1fr
            }

            .f2g {
                grid-template-columns: 1fr 1fr
            }
        }

        @media(max-width:650px) {

            .cards4,
            .f2g,
            .plf .g2 {
                grid-template-columns: 1fr
            }

            .f2g .span2 {
                grid-column: auto
            }
        }
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/pelanggan']) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Data Pelanggan</b>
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
            <?php if ($success): ?><div style="background:#e4f6eb;color:#187b4c;padding:13px 16px;border-radius:9px;margin-bottom:15px;font-size:11px"><i class="fa-solid fa-circle-check"></i> <?= esc($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div style="background:#ffedeb;color:#b73530;padding:13px 16px;border-radius:9px;margin-bottom:15px;font-size:11px"><i class="fa-solid fa-circle-exclamation"></i> <?= esc($error) ?></div><?php endif; ?>

            <div class="page-head">
                <div>
                    <h1>Data Pelanggan</h1>
                    <p>Kelola arsip direktori mitra pelanggan dan pembeli grosir, pantau utang, frekuensi pembelian, dan riwayat pembayaran</p>
                </div>
                <div class="hd-act">
                    <button type="button" class="btn" onclick="bukaTambah()"><i class="fa-solid fa-user-plus"></i> Tambah Pelanggan Baru</button>
                    <a href="<?= site_url('pemilik/pelanggan/ekspor-pdf') ?>" class="btn btn-yellow"><i class="fa-solid fa-file-pdf"></i> Ekspor Data Pelanggan (PDF)</a>
                    <button type="button" class="btn btn-light" onclick="bukaTambah('plafon')"><i class="fa-solid fa-sliders"></i> &nbsp;Atur Plafon & Kebijakan</button>
                </div>
            </div>

            <section class="stats">
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">TOTAL<br>PELANGGAN</span><span class="stat-icon ic-p"><i class="fa-solid fa-users"></i></span></div>
                    <h2 class="big"><?= number_format($totalPelanggan, 0, ',', '.') ?></h2>
                    <div class="stat-foot"><span><?= number_format($jmlMitra, 0, ',', '.') ?> Warung B2B •<br><?= number_format($jmlUmum, 0, ',', '.') ?> Eceran</span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">PELANGGAN<br>AKTIF</span><span class="stat-icon ic-y"><i class="fa-solid fa-store"></i></span></div>
                    <h2 class="big"><?= number_format($pelangganAktif, 0, ',', '.') ?></h2>
                    <div class="stat-foot"><span>Status pelanggan<br>aktif</span><span class="tagc yl">Aktif<br><?= $persenAktif ?>%</span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">MITRA WARUNG GROSIR</span><span class="stat-icon ic-g"><i class="fa-solid fa-shop"></i></span></div>
                    <h2 class="big"><?= number_format($mitraPlafon, 0, ',', '.') ?></h2>
                    <div class="stat-foot" style="align-items:flex-start"><span style="font-weight:800;color:#382d50">Total Plafon<br>Rp <?= number_format($totalPlafon, 0, ',', '.') ?></span><span style="text-align:right">Rata-rata<br><?= rupiahPelanggan($rataPlafon) ?></span></div>
                    <div class="stat-sub" style="margin-top:6px;font-weight:700;color:<?= $melebihi ? 'var(--red)' : '#6b5210' ?>"><i class="dotg" style="background:<?= $melebihi ? 'var(--red)' : 'var(--green)' ?>"></i><?= $melebihi ? $melebihi . ' mitra melebihi Rp 1 Jt' : 'Plafon Aman (≤ Rp 1 Jt)' ?></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">PELANGGAN BARU<br>BULAN INI</span><span class="stat-icon ic-p"><i class="fa-solid fa-user-check"></i></span></div>
                    <h2 class="big"><?= number_format($pelangganBaru, 0, ',', '.') ?></h2>
                    <div class="stat-foot"><span>Pelanggan yang<br>baru mendaftar</span><span class="tagc pu">Bulan Ini</span></div>
                </article>
            </section>

            <section class="sop">
                <div class="sop-icon"><i class="fa-solid fa-shield-halved"></i></div>
                <div>
                    <h4 style="font-size:13px"><span style="color:var(--yellow);font-family:'Playfair Display',serif;font-size:14px;margin-right:10px">KEBIJAKAN PENGAMBILAN & PLAFON UTANG TOKO</span><span class="sop-tag" style="background:#ffffff18;color:#fff;margin:0">Standar SOP Bu Dewi</span></h4>
                    <p style="font-size:11px;line-height:1.8;max-width:900px">Seluruh pelanggan Grosir Bu Dewi mengambil barang belanjaan langsung secara mandiri di toko fisik (<b style="color:#fff">Self Pick-up</b>). Toko tidak menyediakan armada kirim eksternal. Fasilitas utang tempo maksimal <b>Rp 1.000.000</b> hanya diberikan kepada mitra warung kelontong B2B terverifikasi fisik atas persetujuan khusus Bu Dewi. Pesanan melalui katalog online dilarang berutang (wajib lunas sebelum barang dibawa).</p>
                </div>
            </section>

            <section class="panel pl-filter">
                <div class="pl-top">
                    <div class="sw"><i class="fa-solid fa-magnifying-glass" style="color:var(--purple)"></i><input type="search" id="cariPelanggan" class="fi" placeholder="Cari nama warung/pemilik, nomor WhatsApp, atau kode pelanggan (PLG-...)" style="width:100%;padding:13px 14px 13px 40px;border:1px solid #efe6dc;background:#fbf8f4;border-radius:8px;font-family:inherit;font-size:10px;outline:none"></div>
                    <div class="pl-tabs" id="tabTipe">
                        <span class="on" data-tipe="">Semua Tipe (<?= count($pelanggan) ?>)</span>
                        <span data-tipe="Mitra Warung Grosir">Mitra Warung Grosir (<?= $jmlMitra ?>)</span>
                        <span data-tipe="Umum">Pembeli Eceran Tetap (<?= $jmlUmum ?>)</span>
                    </div>
                </div>
                <div class="pl-row2">
                    <span>FILTER:</span>
                    <select id="filterStatus">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                    <select id="urutan">
                        <option value="belanja">Urutan: Transaksi Tertinggi</option>
                        <option value="transaksi">Urutan: Jumlah Transaksi</option>
                        <option value="nama">Urutan: Nama A–Z</option>
                        <option value="kode">Urutan: Kode Pelanggan</option>
                    </select>
                    <button type="button" class="reset" onclick="resetFilter()"><i class="fa-solid fa-rotate-right"></i> Reset Filter</button>
                </div>
            </section>

            <section class="panel">
                <div class="pl-head">
                    <div>
                        <h3><i class="fa-regular fa-address-card"></i> Direktori Mitra & Pelanggan</h3>
                        <p>Daftar buku induk profil mitra berizin kulakan & pembeli eceran terdaftar.</p>
                    </div>
                    <span class="pl-pill"><i class="dotg" style="background:#a27a1b"></i>Maksimal Plafon Utang Resmi: Rp 1.000.000</span>
                </div>
                <div class="tw">
                    <table id="tabelPelanggan">
                        <thead>
                            <tr>
                                <th style="padding-left:20px">KODE</th>
                                <th>PELANGGAN &<br>WARUNG</th>
                                <th>WHATSAPP / KONTAK</th>
                                <th>TIPE & KATEGORI</th>
                                <th>TOTAL TRANSAKSI</th>
                                <th>SISA UTANG & PLAFON</th>
                                <th>STATUS</th>
                                <th style="text-align:center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyPelanggan">
                            <?php if (empty($pelanggan)): ?>
                                <tr>
                                    <td colspan="8" style="text-align:center;padding:36px;color:#8c8176;cursor:default">Belum ada data pelanggan. Klik <b>Tambah Pelanggan Baru</b> untuk mendaftarkan pelanggan pertama.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($pelanggan as $p):
                                $aktif   = boolPelanggan($p['status_aktif'] ?? false);
                                $tipe    = $p['tipe_pelanggan'] ?? 'Umum';
                                $isMitra = $tipe === 'Mitra Warung Grosir';
                                $nama    = ($p['nama_toko'] ?? '') ?: ($p['nama_pelanggan'] ?? '');
                                $batas   = (float) ($p['batas_utang'] ?? 0);
                                $pakai   = isset($p['sisa_utang']) ? (float) $p['sisa_utang'] : null;
                                $persen  = ($pakai !== null && $batas > 0) ? min(100, round($pakai / $batas * 100)) : 0;
                                $tempo   = (int) ($p['jatuh_tempo_hari'] ?? 0);
                            ?>
                                <tr class="pl-tr"
                                    data-id="<?= esc($p['id_pelanggan'], 'attr') ?>"
                                    data-search="<?= esc(strtolower(($p['kode_pelanggan'] ?? '') . ' ' . ($p['nama_pelanggan'] ?? '') . ' ' . ($p['nama_toko'] ?? '') . ' ' . ($p['no_hp'] ?? '')), 'attr') ?>"
                                    data-tipe="<?= esc($tipe, 'attr') ?>"
                                    data-status="<?= $aktif ? 'aktif' : 'nonaktif' ?>"
                                    data-belanja="<?= (float) ($p['total_belanja'] ?? 0) ?>"
                                    data-transaksi="<?= (int) ($p['total_transaksi'] ?? 0) ?>"
                                    data-nama="<?= esc(strtolower($nama), 'attr') ?>"
                                    data-kode="<?= esc(strtolower($p['kode_pelanggan'] ?? ''), 'attr') ?>">
                                    <td style="padding-left:20px"><span class="pl-code"><?= esc($p['kode_pelanggan'] ?? '-') ?></span></td>
                                    <td>
                                        <div class="pl-nm"><span class="pl-av"><?= esc(inisialPelanggan($nama)) ?></span>
                                            <div><b><?= esc($nama) ?></b><small><?= esc($p['nama_pelanggan'] ?? '') ?></small></div>
                                        </div>
                                    </td>
                                    <td class="pl-wa"><i class="fa-regular fa-comment-dots"></i><?= esc($p['no_hp'] ?? '-') ?></td>
                                    <td><span class="pl-tp <?= $isMitra ? '' : 'um' ?>"><?= $isMitra ? 'Mitra Grosir Utama' : 'Eceran Terdaftar' ?></span></td>
                                    <td class="pl-tot"><b><?= rupiahPelanggan($p['total_belanja'] ?? 0) ?></b><small><?= number_format((int) ($p['total_transaksi'] ?? 0), 0, ',', '.') ?>x Belanja Toko</small></td>
                                    <td class="pl-ut">
                                        <?php if (!$isMitra): ?>
                                            <div class="l1"><span>Rp 0</span><span class="pl-bd n">Non-Utang (Tunai)</span></div>
                                        <?php elseif ($pakai === null): ?>
                                            <div class="l1"><span><?= rupiahPelanggan($batas) ?></span><span class="pl-bd n">Plafon</span></div>
                                            <small>Tempo <?= $tempo ?> hari</small>
                                        <?php else: ?>
                                            <?php $warna = $persen >= 90 ? 'r' : ($pakai > 0 ? 'g' : 'n'); ?>
                                            <div class="l1"><span style="<?= $persen >= 90 ? 'color:var(--red)' : '' ?>"><?= rupiahPelanggan($pakai) ?></span><span class="pl-bd <?= $warna ?>"><?= $pakai <= 0 ? 'Lunas Kasir' : ($persen >= 90 ? 'Dekat Plafon' : 'Tempo ' . $tempo . ' Hari') ?></span></div>
                                            <?php if ($pakai > 0): ?><div class="bar"><i style="width:<?= $persen ?>%;<?= $persen >= 90 ? 'background:var(--red)' : '' ?>"></i></div><small style="<?= $persen >= 90 ? 'color:var(--red)' : '' ?>">Sisa Plafon: <?= rupiahPelanggan(max(0, $batas - $pakai)) ?><?= $persen >= 90 ? ' (Waspada)' : '' ?></small><?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="pl-st <?= $aktif ? '' : 'off' ?>"><i class="dotg" style="background:currentColor"></i><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></td>
                                    <td>
                                        <div class="pl-ac">
                                            <button type="button" class="eyeb" title="Lihat detail" onclick="pilihBaris(<?= (int) $p['id_pelanggan'] ?>, true, event)"><i class="fa-regular fa-eye"></i></button>
                                            <button type="button" title="Edit" onclick="editPelanggan(<?= (int) $p['id_pelanggan'] ?>, event)"><i class="fa-solid fa-pen"></i></button>
                                            <button type="button" title="Menu lainnya" onclick="togglePop(this, event)"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                            <div class="pl-pop">
                                                <button type="button" onclick="ubahStatus(<?= (int) $p['id_pelanggan'] ?>, event)"><i class="fa-solid fa-power-off"></i> &nbsp;<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                                <button type="button" class="dg" onclick="hapusPelanggan(<?= (int) $p['id_pelanggan'] ?>, event)"><i class="fa-solid fa-trash"></i> &nbsp;Hapus</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="pl-foot">
                    <span id="infoHal">Menampilkan <b>0</b> mitra terdaftar</span>
                    <div class="pl-pg" id="pager"></div>
                </div>
            </section>

            <?php if (!empty($pelanggan)): ?>
                <section class="panel detail" id="detailPelanggan">
                    <div class="dt-head">
                        <div>
                            <div class="dt-eyebrow">TAMPILAN PROFIL TERPILIH</div>
                            <h3><span class="reg-ic" style="background:var(--purple)"><i class="fa-regular fa-id-badge"></i></span> Detail Rekam Jejak Mitra Warung</h3>
                        </div>
                        <span class="dt-ok" id="dtStatus"></span>
                    </div>
                    <div class="dt-grid">
                        <div>
                            <div class="dt-card dt-prof">
                                <div class="dt-ini" id="dtIni"></div>
                                <div>
                                    <h4><span id="dtNama" style="all:unset"></span> <span id="dtKode"></span></h4><b id="dtPemilik"></b><small id="dtSejak"></small>
                                </div>
                            </div>
                            <div class="dt-card dt-info">
                                <div class="dt-it"><i class="fa-solid fa-mobile-screen"></i>
                                    <div><span>NOMOR KONTAK WHATSAPP</span><b class="ph" id="dtHp"></b></div>
                                </div>
                                <div class="dt-it"><i class="fa-solid fa-location-dot"></i>
                                    <div><span>ALAMAT FISIK WARUNG</span><b id="dtAlamat"></b></div>
                                </div>
                                <div class="dt-it"><i class="fa-solid fa-bars-staggered"></i>
                                    <div><span>CATATAN KHUSUS / POLA KULAKAN</span><b id="dtCatatan"></b></div>
                                </div>
                            </div>
                            <div class="dt-card dt-lim">
                                <h5><span>STATUS PLAFON UTANG TEMPO</span><em>PERSETUJUAN SAH BU DEWI</em></h5>
                                <div class="nums">
                                    <div><b id="dtPakai"></b><small>Terpakai Saat Ini</small></div>
                                    <div><b id="dtSisa"></b><small>Sisa Plafon Tersedia</small></div>
                                </div>
                                <div class="bar"><i id="dtBar" style="width:0"></i></div>
                                <div class="ft"><span>Rp 0</span><span id="dtMax"></span></div>
                            </div>
                            <div class="dt-btns">
                                <button type="button" class="btn" onclick="editPelanggan(selId)"><i class="fa-solid fa-pen"></i> Edit Data</button>
                                <a class="btn btn-yellow" id="dtWa" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Tagih via<br>WhatsApp</a>
                                <button type="button" class="sq" title="Aktifkan / nonaktifkan" onclick="ubahStatus(selId)"><i class="fa-solid fa-ban"></i></button>
                            </div>
                        </div>
                        <div>
                            <div class="dt-tabs">
                                <div class="on" data-tab="trx"><i class="fa-solid fa-table-list"></i> 3 Transaksi Belanja Terakhir</div>
                                <div data-tab="utang"><i class="fa-solid fa-wallet"></i> Buku Catatan Utang & Setoran</div>
                            </div>
                            <div id="dtTrx"></div>
                            <div id="dtUtang" style="display:none"></div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="panel fm-wrap" id="formPelanggan">
                <div class="f-head" style="margin-bottom:24px">
                    <div style="display:flex;gap:12px;align-items:flex-start">
                        <span class="reg-ic"><i class="fa-regular fa-file-lines"></i></span>
                        <div>
                            <h2 id="judulForm" style="font-family:'Playfair Display',serif;font-size:21px;color:var(--purple)">Formulir Registrasi Mitra / Pelanggan Baru</h2>
                            <p style="margin-top:5px;font-size:10px">Isi data identitas fisik mitra warung grosir atau pembeli reguler Grosir Bu Dewi.</p>
                        </div>
                    </div>
                    <span style="font-size:8px;font-weight:800;color:#a27a1b">* WAJIB DIISI UNTUK PENGAJUAN LIMIT UTANG</span>
                </div>

                <form id="formDataPelanggan" action="<?= site_url('pemilik/pelanggan/simpan') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="email" id="email" value="">

                    <div style="font-size:9px;font-weight:800;color:#6f6578;margin-bottom:10px">KATEGORI / TIPE PELANGGAN</div>
                    <div class="choices pl-opt" style="margin-bottom:22px">
                        <label class="choice"><input type="radio" name="tipe_pelanggan" value="Mitra Warung Grosir" checked><span><b>Mitra Warung Grosir (B2B Kulakan)</b><small>Memiliki toko fisik, berhak mengajukan harga grosir kartonan & plafon tempo.</small></span></label>
                        <label class="choice"><input type="radio" name="tipe_pelanggan" value="Umum"><span><b>Pembeli Umum / Eceran Terdaftar</b><small>Pembeli eceran rumah tangga atau konsumsi mandiri (Wajib bayar tunai/QRIS langsung).</small></span></label>
                    </div>

                    <div class="f2g">
                        <div class="fld"><label>NAMA LENGKAP PEMILIK WARUNG *</label><input type="text" name="nama_pelanggan" id="namaPelanggan" required maxlength="150" placeholder="Contoh: Ibu Siti Rahma"></div>
                        <div class="fld" id="groupNamaToko"><label>NAMA TOKO / WARUNG KELONTONG *</label><input type="text" name="nama_toko" id="namaToko" maxlength="150" placeholder="Contoh: Warung Bu Siti"></div>
                        <div class="fld"><label>NOMOR WHATSAPP *</label><input type="text" name="no_hp" id="noHp" required maxlength="30" placeholder="+62 812 3456 7890"></div>
                        <div class="fld"><label>NIK / NOMOR KTP (UNTUK VERIFIKASI PLAFON)</label><input type="text" name="nik" id="nik" maxlength="16" placeholder="16 digit NIK pemilik warung"></div>
                        <div class="fld span2"><label>ALAMAT FISIK WARUNG (SURVEI LOKASI TOKO NYATA) *</label><input type="text" name="alamat" id="alamat" required placeholder="Jl. Melati No. 14 RT/RW, Kelurahan, Kecamatan (Bukan alamat pengiriman paket!)"></div>
                    </div>

                    <div class="plf" id="bagianPlafon">
                        <div class="plf-h"><label><input type="checkbox" id="aktifPlafon" checked> Aktifkan Fasilitas Plafon Utang Tempo</label><span>Persetujuan Hak Eksklusif Bu Dewi</span></div>
                        <div class="g2">
                            <div class="fld rp"><label>BATAS MAKSIMUM PLAFON UTANG</label><em>Rp</em><input type="number" min="0" step="1000" name="batas_utang" id="batasUtang" value="1000000"><small>Batas standar perlindungan kas toko: Rp 1.000.000.</small></div>
                            <div class="fld"><label>BATAS JATUH TEMPO PELUNASAN</label><select name="jatuh_tempo_hari" id="jatuhTempo">
                                    <option value="7">7 Hari</option>
                                    <option value="14" selected>14 Hari (Standar Grosir Bu Dewi)</option>
                                    <option value="21">21 Hari</option>
                                    <option value="30">30 Hari</option>
                                </select><small>Mitra wajib melunasi sebelum boleh mengambil bon kulakan berikutnya.</small></div>
                        </div>
                        <div class="fld" style="margin-top:16px"><label>CATATAN KHUSUS OPERASIONAL MITRA</label><input type="text" name="catatan" id="catatan" placeholder="Contoh: Jadwal rutin kulakan tiap Selasa/Jumat, sering memesan beras Rojolele 5 karung..."></div>
                    </div>

                    <div class="pl-actions">
                        <button type="button" class="btn btn-reset" onclick="resetForm()">Reset / Batal</button>
                        <button type="submit" class="btn" id="tombolSimpan"><i class="fa-regular fa-floppy-disk"></i> Simpan Data Mitra Pelanggan</button>
                    </div>
                </form>
            </section>

            <section class="cards4">
                <div><span class="n">01</span>
                    <h4>Verifikasi Fisik Warung</h4>
                    <p>Pendaftaran mitra grosir tempo wajib melalui pembuktian warung fisik nyata demi mencegah piutang macet dan data fiktif.</p>
                </div>
                <div><span class="n">02</span>
                    <h4>Transparansi Plafon</h4>
                    <p>Batas utang Rp 1.000.000 diterapkan secara ketat tanpa pengecualian agar perputaran modal kulakan sembako tetap likuid.</p>
                </div>
                <div><span class="n">03</span>
                    <h4>Tanpa Kurir Eksternal</h4>
                    <p>Seluruh mitra mengambil mandiri di toko grosir (Self Pick-up). Hal ini memangkas biaya ongkir dan mempermudah inspeksi fisik barang.</p>
                </div>
                <div><span class="n">04</span>
                    <h4>Isolasi Catatan Piutang</h4>
                    <p>Rekap setoran cicilan utang disetor di kasir dan dipisahkan murni dari omzet harian POS untuk akurasi pembukuan laba rugi toko.</p>
                </div>
            </section>

            <form id="formAksi" method="post" style="display:none"><?= csrf_field() ?></form>

        </div>
    </main>

    <script>
        const DATA = <?= json_encode($byId, $jsonFlags) ?>;
        const RIW = <?= json_encode($riwayatTransaksi, $jsonFlags) ?>;
        const UTANG = <?= json_encode($riwayatUtang ?? [], $jsonFlags) ?>;
        const URL_STATUS = "<?= site_url('pemilik/pelanggan/status') ?>/";
        const URL_HAPUS = "<?= site_url('pemilik/pelanggan/hapus') ?>/";
        const URL_UPDATE = "<?= site_url('pemilik/pelanggan/update') ?>/";
        const URL_SIMPAN = "<?= site_url('pemilik/pelanggan/simpan') ?>";
        const PER = 6;
        let selId = null,
            hal = 1,
            tipeAktif = '';

        const $ = id => document.getElementById(id);
        const rupiah = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[c]);
        const aktifP = v => ['1', 'true', 't', 'yes', 'on'].includes(String(v).toLowerCase());
        const inisial = n => String(n || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();
        const semuaBaris = () => Array.from(document.querySelectorAll('#tbodyPelanggan tr.pl-tr'));

        /* ===== FILTER + URUTAN + PAGINASI ===== */
        function terapkan() {
            const q = $('cariPelanggan').value.toLowerCase().trim(),
                st = $('filterStatus').value,
                urut = $('urutan').value;
            const tb = $('tbodyPelanggan');
            let rows = semuaBaris();
            rows.sort((a, b) => {
                if (urut === 'nama') return a.dataset.nama.localeCompare(b.dataset.nama);
                if (urut === 'kode') return a.dataset.kode.localeCompare(b.dataset.kode, undefined, {
                    numeric: true
                });
                if (urut === 'transaksi') return b.dataset.transaksi - a.dataset.transaksi;
                return b.dataset.belanja - a.dataset.belanja;
            }).forEach(r => tb.appendChild(r));
            const cocok = rows.filter(r => r.dataset.search.includes(q) && (!tipeAktif || r.dataset.tipe === tipeAktif) && (!st || r.dataset.status === st));
            const hal_total = Math.max(1, Math.ceil(cocok.length / PER));
            if (hal > hal_total) hal = hal_total;
            rows.forEach(r => r.style.display = 'none');
            cocok.slice((hal - 1) * PER, hal * PER).forEach(r => r.style.display = '');
            const dari = cocok.length ? (hal - 1) * PER + 1 : 0,
                sampai = Math.min(hal * PER, cocok.length);
            $('infoHal').innerHTML = 'Menampilkan <b>' + dari + ' – ' + sampai + '</b> dari <b>' + cocok.length + '</b> mitra terdaftar';
            bangunPager(hal_total);
        }

        function bangunPager(total) {
            const p = $('pager');
            p.innerHTML = '';
            const tambah = (txt, hl, aktif, dis) => {
                const s = document.createElement('span');
                s.innerHTML = txt;
                if (aktif) s.className = 'on';
                if (dis) s.className = 'dis';
                else if (hl) s.onclick = () => {
                    hal = hl;
                    terapkan();
                };
                p.appendChild(s);
            };
            tambah('<i class="fa-solid fa-chevron-left"></i>', hal - 1, false, hal <= 1);
            const set = new Set([1, total, hal - 1, hal, hal + 1].filter(n => n >= 1 && n <= total));
            let prev = 0;
            [...set].sort((a, b) => a - b).forEach(n => {
                if (n - prev > 1) tambah('…', 0, false, true);
                tambah(n, n, n === hal);
                prev = n;
            });
            tambah('<i class="fa-solid fa-chevron-right"></i>', hal + 1, false, hal >= total);
        }
        $('cariPelanggan').addEventListener('input', () => {
            hal = 1;
            terapkan();
        });
        $('filterStatus').addEventListener('change', () => {
            hal = 1;
            terapkan();
        });
        $('urutan').addEventListener('change', () => {
            hal = 1;
            terapkan();
        });
        document.querySelectorAll('#tabTipe span').forEach(s => s.addEventListener('click', () => {
            document.querySelectorAll('#tabTipe span').forEach(x => x.classList.remove('on'));
            s.classList.add('on');
            tipeAktif = s.dataset.tipe;
            hal = 1;
            terapkan();
        }));

        function resetFilter() {
            $('cariPelanggan').value = '';
            $('filterStatus').value = '';
            $('urutan').value = 'belanja';
            tipeAktif = '';
            hal = 1;
            document.querySelectorAll('#tabTipe span').forEach((x, i) => x.classList.toggle('on', i === 0));
            terapkan();
        }

        /* ===== DETAIL PROFIL ===== */
        function pilihBaris(id, scroll, ev) {
            if (ev) ev.stopPropagation();
            const p = DATA[id];
            if (!p || !$('dtNama')) return;
            selId = id;
            semuaBaris().forEach(r => r.classList.toggle('sel', r.dataset.id == id));
            const nama = p.nama_toko || p.nama_pelanggan,
                mitra = p.tipe_pelanggan === 'Mitra Warung Grosir';
            const batas = Number(p.batas_utang || 0),
                pakai = (p.sisa_utang !== undefined && p.sisa_utang !== null) ? Number(p.sisa_utang) : null;
            $('dtIni').textContent = inisial(nama);
            $('dtNama').textContent = nama;
            $('dtKode').textContent = p.kode_pelanggan || '';
            $('dtPemilik').textContent = p.nama_pelanggan || '';
            $('dtSejak').textContent = p.created_at ? 'Terdaftar sejak: ' + new Date(p.created_at).toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }) : (mitra ? 'Mitra Warung Grosir' : 'Pembeli Eceran Terdaftar');
            $('dtStatus').innerHTML = aktifP(p.status_aktif) ? '<i class="fa-regular fa-circle-check"></i> Pelanggan Aktif' : '<i class="fa-solid fa-ban"></i> Nonaktif';
            $('dtHp').textContent = p.no_hp || '-';
            $('dtAlamat').textContent = p.alamat || '-';
            $('dtCatatan').textContent = p.catatan || '-';
            $('dtPakai').textContent = pakai === null ? (mitra ? 'Plafon ' + rupiah(batas) : 'Rp 0') : rupiah(pakai);
            $('dtSisa').textContent = pakai === null ? (mitra ? 'Tempo ' + Number(p.jatuh_tempo_hari || 0) + ' hari' : '-') : rupiah(Math.max(0, batas - pakai));
            $('dtBar').style.width = (pakai !== null && batas > 0 ? Math.min(100, pakai / batas * 100) : 0) + '%';
            $('dtMax').textContent = 'Batas Maksimum: ' + rupiah(batas);
            let hp = String(p.no_hp || '').replace(/\D/g, '');
            if (hp.startsWith('0')) hp = '62' + hp.slice(1);
            const pesan = 'Halo ' + (p.nama_pelanggan || '') + ', kami dari Grosir Bu Dewi.' + (pakai > 0 ? ' Mengingatkan sisa tagihan sebesar ' + rupiah(pakai) + '.' : '');
            $('dtWa').href = hp ? 'https://wa.me/' + hp + '?text=' + encodeURIComponent(pesan) : '#';
            // transaksi terakhir
            const tx = (RIW[id] || []).slice(0, 3);
            $('dtTrx').innerHTML = tx.length ? tx.map(t => {
                const tgl = t.tanggal_penjualan ? new Date(t.tanggal_penjualan.replace(' ', 'T')).toLocaleString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                }) : '-';
                return '<div class="dt-tx"><div><div class="no">' + esc(t.no_nota) + '<span>' + esc(t.status_penjualan || '') + '</span></div><p>' + esc(tgl) + '</p><div class="mt">Metode: ' + esc(t.metode_pembayaran || '-') + '</div></div><div class="am"><b>' + rupiah(t.total_belanja) + '</b><small>Self Pick-up (Mandiri)</small></div></div>';
            }).join('') : '<div class="dt-empty"><i class="fa-solid fa-receipt" style="font-size:22px"></i><br>Belum ada riwayat transaksi untuk pelanggan ini.<br>(Controller perlu mengirim <code>$riwayatTransaksi[id_pelanggan]</code> dari tabel penjualan.)</div>';
            const daftarUtang = UTANG[id] || [];
            $('dtUtang').innerHTML = daftarUtang.length ? daftarUtang.map(u => {
                const setoran = (u.setoran || []).map(s => {
                    const tglSetor = s.tanggal_bayar ? new Date(String(s.tanggal_bayar).replace(' ', 'T')).toLocaleString('id-ID') : '-';
                    return '<div class="dt-tx"><div><div class="no">Setoran <span>' + esc(s.metode_bayar || '-') + '</span></div><p>' + esc(tglSetor) + '</p><div class="mt">' + esc(s.catatan || '') + '</div></div><div class="am"><b>' + rupiah(s.jumlah_bayar) + '</b><small>Pembayaran disetujui</small></div></div>';
                }).join('');
                return '<div class="dt-tx"><div><div class="no">Utang #' + esc(u.id_utang) + '<span>' + esc(u.status_utang || '') + '</span></div><p>Tanggal: ' + esc(u.tanggal_utang || '-') + ' · Jatuh tempo: ' + esc(u.jatuh_tempo || '-') + '</p><div class="mt">Total utang: ' + rupiah(u.total_utang) + ' · Sudah dibayar: ' + rupiah(u.total_dibayar) + '</div><div class="mt">Sisa utang: ' + rupiah(u.sisa_utang) + '</div></div></div>' + (setoran || '<div class="dt-empty">Belum ada setoran tercatat untuk utang ini.</div>');
            }).join('') : '<div class="dt-empty"><i class="fa-solid fa-wallet" style="font-size:22px"></i><br>Belum ada riwayat utang atau setoran untuk pelanggan ini.</div>';
            if (scroll) $('detailPelanggan').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
        semuaBaris().forEach(r => r.addEventListener('click', () => pilihBaris(r.dataset.id)));
        document.querySelectorAll('.dt-tabs div').forEach(t => t.addEventListener('click', () => {
            document.querySelectorAll('.dt-tabs div').forEach(x => x.classList.remove('on'));
            t.classList.add('on');
            $('dtTrx').style.display = t.dataset.tab === 'trx' ? '' : 'none';
            $('dtUtang').style.display = t.dataset.tab === 'utang' ? '' : 'none';
        }));

        /* ===== MENU TITIK TIGA, STATUS, HAPUS ===== */
        function togglePop(btn, ev) {
            ev.stopPropagation();
            const pop = btn.parentElement.querySelector('.pl-pop'),
                buka = !pop.classList.contains('show');
            document.querySelectorAll('.pl-pop').forEach(x => x.classList.remove('show'));
            if (buka) pop.classList.add('show');
        }
        document.addEventListener('click', () => document.querySelectorAll('.pl-pop').forEach(x => x.classList.remove('show')));

        function kirimAksi(url, pesan) {
            if (!confirm(pesan)) return;
            const f = $('formAksi');
            f.action = url;
            f.submit();
        }

        function ubahStatus(id, ev) {
            if (ev) ev.stopPropagation();
            if (id) kirimAksi(URL_STATUS + id, 'Ubah status pelanggan ini?');
        }

        function hapusPelanggan(id, ev) {
            if (ev) ev.stopPropagation();
            kirimAksi(URL_HAPUS + id, 'Yakin ingin menghapus pelanggan ini?');
        }

        /* ===== FORM ===== */
        function aturTipe() {
            const mitra = document.querySelector('input[name="tipe_pelanggan"]:checked').value === 'Mitra Warung Grosir';
            $('bagianPlafon').style.display = mitra ? '' : 'none';
            $('groupNamaToko').style.display = mitra ? '' : 'none';
            if (!mitra) {
                $('namaToko').value = '';
                $('batasUtang').value = 0;
                $('jatuhTempo').value = 7;
            }
            aturPlafon();
        }

        function aturPlafon() {
            const on = $('aktifPlafon').checked;
            $('batasUtang').disabled = !on;
            $('jatuhTempo').disabled = !on;
            $('bagianPlafon').style.opacity = on ? 1 : .6;
        }
        document.querySelectorAll('input[name="tipe_pelanggan"]').forEach(r => r.addEventListener('change', aturTipe));
        $('aktifPlafon').addEventListener('change', aturPlafon);
        $('formDataPelanggan').addEventListener('submit', () => {
            if (!$('aktifPlafon').checked || document.querySelector('input[name="tipe_pelanggan"]:checked').value !== 'Mitra Warung Grosir') {
                $('batasUtang').disabled = false;
                $('jatuhTempo').disabled = false;
                $('batasUtang').value = 0;
                const o = document.createElement('option');
                o.value = 0;
                o.text = '0';
                $('jatuhTempo').add(o);
                $('jatuhTempo').value = 0;
            }
        });

        function resetForm() {
            const f = $('formDataPelanggan');
            f.reset();
            f.action = URL_SIMPAN;
            $('email').value = '';
            $('judulForm').textContent = 'Formulir Registrasi Mitra / Pelanggan Baru';
            $('tombolSimpan').innerHTML = '<i class="fa-regular fa-floppy-disk"></i> Simpan Data Mitra Pelanggan';
            aturTipe();
        }

        function bukaTambah(bagian) {
            resetForm();
            $(bagian === 'plafon' ? 'bagianPlafon' : 'formPelanggan').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        function editPelanggan(id, ev) {
            if (ev) ev.stopPropagation();
            const p = DATA[id];
            if (!p) return;
            $('formDataPelanggan').action = URL_UPDATE + id;
            $('namaPelanggan').value = p.nama_pelanggan || '';
            $('namaToko').value = p.nama_toko || '';
            $('noHp').value = p.no_hp || '';
            $('email').value = p.email || '';
            $('nik').value = p.nik || '';
            $('alamat').value = p.alamat || '';
            $('catatan').value = p.catatan || '';
            document.querySelector('input[name="tipe_pelanggan"][value="' + (p.tipe_pelanggan || 'Umum') + '"]').checked = true;
            aturTipe();
            const batas = Number(p.batas_utang || 0),
                tempo = String(Number(p.jatuh_tempo_hari || 0));
            $('batasUtang').value = batas;
            if (![...$('jatuhTempo').options].some(o => o.value === tempo)) {
                const o = document.createElement('option');
                o.value = tempo;
                o.text = tempo + ' Hari';
                $('jatuhTempo').add(o);
            }
            $('jatuhTempo').value = tempo;
            $('aktifPlafon').checked = batas > 0;
            aturPlafon();
            $('judulForm').textContent = 'Edit Data Pelanggan';
            $('tombolSimpan').innerHTML = '<i class="fa-regular fa-floppy-disk"></i> Simpan Perubahan';
            $('formPelanggan').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        /* ===== INISIALISASI ===== */
        aturTipe();
        terapkan();
        const barisPertama = semuaBaris().find(r => r.style.display !== 'none');
        if (barisPertama) pilihBaris(barisPertama.dataset.id);
    </script>
</body>

</html>