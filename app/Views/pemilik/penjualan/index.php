<?php
// ===== SIDEBAR (identik dengan dashboard) =====
// Data nota dan detail dikirim oleh Controller Penjualan.
$nota = $nota ?? [];
$statistik = $statistik ?? [];
$grafik = $grafik ?? [];
$metode = $metode ?? [];
$fakturTerpilih = $fakturTerpilih ?? null;
$detailTerpilih = $detailTerpilih ?? [];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Penjualan Barang') ?> - Grosir Bu Dewi</title>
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

        /* Jarak khusus bagian rekap nota dan SOP dari sisi sidebar.
           Topbar, judul, kartu ringkasan, dan grafik tetap memakai posisi asli. */
        .nota-area {
            margin-left: 24px;
        }

        .sop-area {
            margin-left: 24px;
        }

        /* Judul SOP memiliki margin inline, jadi atur khusus agar tidak menempel sidebar. */
        .content > .sec-title.sop-area {
            margin-left: 24px !important;
        }

        @media(max-width:900px) {
            .nota-area,
            .sop-area {
                margin-left: 12px;
            }
        }

        @media(max-width:650px) {
            .nota-area,
            .sop-area {
                margin-left: 0;
            }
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

        .fi {
            padding: 12px 14px 12px 38px;
            border: 1px solid #efe6dc;
            background: #fbf8f4;
            border-radius: 8px;
            font-family: inherit;
            font-size: 10px;
            outline: none
        }

        .head-actions2 {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: flex-end;
            max-width: 440px
        }

        .stat-sm {
            font-size: 9px;
            color: #6f6578
        }

        .tagc.gr {
            background: #e7f7ef;
            color: #168e68
        }

        .chart-grid {
            display: grid;
            grid-template-columns: 1.9fr 1fr;
            gap: 20px;
            margin-bottom: 22px
        }

        .cpanel {
            background: #fff;
            border: 1px solid #efe6dc;
            border-radius: 14px;
            padding: 22px
        }

        .ch-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 22px
        }

        .ch-head h3 {
            font-size: 19px
        }

        .ch-target {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
            font-size: 8px;
            font-weight: 700;
            color: #6f6578;
            line-height: 1.4
        }

        .ch-target span.pl {
            background: #e9e4fa;
            color: #49358e;
            padding: 6px 10px;
            border-radius: 14px;
            font-weight: 700
        }

        .segb {
            display: flex;
            background: #f6f1ea;
            border-radius: 8px;
            padding: 4px;
            gap: 2px
        }

        .segb span {
            padding: 8px 12px;
            font-size: 9px;
            font-weight: 700;
            color: #6f6578;
            border-radius: 6px
        }

        .segb span.on {
            background: var(--purple);
            color: #fff
        }

        .plot {
            display: flex;
            height: 200px;
            margin-bottom: 34px
        }

        .yax {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-size: 7px;
            color: #a29589;
            padding-right: 12px;
            width: 42px
        }

        .bars {
            flex: 1;
            display: flex;
            align-items: flex-end;
            gap: 22px;
            padding: 0 14px;
            position: relative;
            border-bottom: 1px solid #eee7df;
            background: repeating-linear-gradient(to bottom, #f3eee8 0, #f3eee8 1px, transparent 1px, transparent 20%)
        }

        .bcol {
            flex: 1;
            height: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            position: relative
        }

        .bcol .b {
            width: 100%;
            max-width: 38px;
            background: #55458e;
            border-radius: 4px 4px 0 0
        }

        .bcol .b.pk {
            background: #f4d34f
        }

        .bcol .b.td {
            background: #30216f;
            border-top: 3px solid #f4d34f
        }

        .bcol small {
            position: absolute;
            bottom: -22px;
            font-size: 7px;
            color: #8c8176;
            white-space: nowrap
        }

        .bcol small.pk {
            color: var(--purple);
            font-weight: 800
        }

        .tip2 {
            position: absolute;
            top: -30px;
            left: 50%;
            transform: translateX(-50%);
            background: #30216f;
            color: #fff;
            font-size: 8px;
            font-weight: 800;
            padding: 6px 9px;
            border-radius: 5px;
            white-space: nowrap
        }

        .legend2 {
            background: #faf6f1;
            border-radius: 9px;
            padding: 14px;
            font-size: 9px;
            font-weight: 700;
            color: #554b5e
        }

        .legend2 div {
            display: flex;
            gap: 18px;
            align-items: center;
            margin-bottom: 8px
        }

        .legend2 i {
            width: 9px;
            height: 9px;
            border-radius: 2px;
            display: inline-block;
            margin-right: 6px
        }

        .legend2 .ok {
            color: var(--green);
            margin: 0
        }

        .cash-list {
            display: grid;
            gap: 12px;
            margin-top: 6px
        }

        .cash {
            background: #fbf3e9;
            border-radius: 11px;
            padding: 16px
        }

        .cash-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px
        }

        .cash-top b {
            display: flex;
            gap: 9px;
            align-items: flex-start;
            font-family: 'Playfair Display', serif;
            font-size: 14px;
            color: var(--purple);
            line-height: 1.3
        }

        .cash-top b i {
            font-size: 12px;
            color: #6f6578;
            margin-top: 3px
        }

        .cash-top span {
            font-size: 10px;
            font-weight: 800;
            color: var(--purple)
        }

        .cash-bot {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin: 12px 0 10px
        }

        .cash-bot b {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            color: var(--purple)
        }

        .cash-bot small {
            font-size: 9px;
            color: #8c8176
        }

        .cash .pg {
            height: 5px;
            background: #eadfd4;
            border-radius: 5px
        }

        .cash .pg i {
            display: block;
            height: 100%;
            border-radius: 5px
        }

        .cash-note {
            background: #f6f1ea;
            border-radius: 9px;
            padding: 14px;
            font-size: 9px;
            line-height: 1.6;
            color: #554b5e;
            display: flex;
            gap: 9px;
            margin-top: 2px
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

        .f2 {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 10px
        }

        .f2 .sw.wide {
            grid-column: 1
        }

        .rst {
            width: 38px;
            height: 38px;
            border: 1px solid #efe6dc;
            background: #faf6f1;
            border-radius: 50%;
            display: grid;
            place-items: center;
            color: #6f6578;
            cursor: pointer
        }

        .row-sel td {
            background: #fffbe3 !important
        }

        .row-sel td:first-child {
            box-shadow: inset 3px 0 0 var(--yellow)
        }

        .sort {
            font-size: 9px;
            color: #6f6578
        }

        .sort b {
            color: var(--purple);
            margin-left: 4px
        }

        .kas small,
        .kas b {
            display: block
        }

        .tbl-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            font-size: 9px;
            color: #6f6578;
            border-top: 1px solid #f0e9e1
        }

        .pgn {
            display: flex;
            gap: 8px;
            align-items: center
        }

        .pgn span {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            display: grid;
            place-items: center;
            font-weight: 700;
            color: #554b5e
        }

        .pgn span.on {
            background: var(--purple);
            color: #fff
        }

        .eyeb {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: var(--purple);
            color: #fff;
            display: inline-grid;
            place-items: center;
            font-size: 11px
        }

        .prod {
            display: flex;
            gap: 12px;
            align-items: center
        }

        .thumb {
            width: 46px;
            height: 46px;
            border-radius: 8px;
            background: #f1ebe3;
            display: grid;
            place-items: center;
            color: #a27a1b;
            font-size: 18px;
            flex-shrink: 0
        }

        .neg {
            background: #ffe8e5;
            color: var(--red)
        }

        .pillx {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 8px;
            font-weight: 800
        }

        .d-sum {
            background: #fff;
            border: 1px solid #f0e9e1;
            border-radius: 11px;
            padding: 6px 20px
        }

        .d-sum .sum-line {
            font-size: 10px;
            color: #6f6578
        }

        .dampak {
            display: flex;
            flex-direction: column;
            justify-content: space-between
        }

        .pil4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px
        }

        .pil {
            background: #fff;
            border: 1px solid #efe6dc;
            border-radius: 13px;
            padding: 22px 20px;
            min-height: 200px
        }

        .pil-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            color: #6f6578
        }

        .pil-n {
            background: var(--purple);
            color: #fff;
            font-weight: 800;
            font-size: 10px;
            padding: 7px 8px;
            border-radius: 6px
        }

        .pil h4 {
            font-family: 'Playfair Display', serif;
            color: var(--purple);
            font-size: 17px;
            margin-bottom: 10px;
            line-height: 1.3
        }

        .pil p {
            font-size: 10px;
            color: #6f6578;
            line-height: 1.7
        }

        @media(max-width:1250px) {

            .chart-grid,
            .pil4 {
                grid-template-columns: 1fr 1fr
            }

            .chart-grid {
                grid-template-columns: 1fr
            }

            .f2 {
                grid-template-columns: 1fr 1fr
            }
        }

        @media(max-width:650px) {

            .pil4,
            .f2 {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/penjualan']) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Data Penjualan</b>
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
            <?php if (session()->getFlashdata('success')): ?><div style="background:#e4f6eb;color:#187b4c;padding:13px 16px;border-radius:9px;margin-bottom:15px;font-size:11px"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?><div style="background:#ffedeb;color:#b73530;padding:13px 16px;border-radius:9px;margin-bottom:15px;font-size:11px"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

            <div class="page-head">
                <div>
                    <h1>Penjualan Barang</h1>
                    <p>Pantau seluruh transaksi penjualan barang grosir & eceran, arus kas masuk harian, rekapitulasi nota sah, dan verifikasi kasir secara real-time.</p>
                </div>
                <div class="head-actions2">
                    <a href="<?= site_url('pemilik/penjualan/ekspor-pdf') ?>" class="btn btn-yellow"><i class="fa-solid fa-file-pdf"></i> Ekspor Data Penjualan</a>
                    <a href="<?= base_url('pemilik/laporan') ?>" class="btn btn-light"><i class="fa-solid fa-wallet"></i> Rekap Kas Harian</a>
                </div>
            </div>

            <section class="stats">
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">PENDAPATAN HARI INI</span><span class="stat-icon ic-p"><i class="fa-solid fa-money-bill-wave"></i></span></div>
                    <h2>Rp <?= number_format((float) ($statistik['pendapatan_hari_ini'] ?? 0), 0, ',', '.') ?></h2>
                    <div class="stat-foot"><span><?= (int) ($statistik['jumlah_hari_ini'] ?? 0) ?> transaksi hari ini</span><span class="tagc gr">↗ +8.4%</span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">TOTAL TRANSAKSI<br>(BULAN INI)</span><span class="stat-icon ic-y"><i class="fa-solid fa-receipt"></i></span></div>
                    <h2><?= number_format((int) ($statistik['transaksi_bulan'] ?? 0), 0, ',', '.') ?> Nota</h2>
                    <div class="stat-foot"><span>Transaksi bulan berjalan</span><span class="tagc gr">↗ +15%</span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">RATA-RATA TRANSAKSI<br>(BASKET SIZE)</span><span class="stat-icon ic-g"><i class="fa-solid fa-bag-shopping"></i></span></div>
                    <h2>Rp <?= number_format((float) ($statistik['rata_rata'] ?? 0), 0, ',', '.') ?></h2>
                    <div class="stat-foot"><span>Kulakan warung</span><span class="tagc">Per Transaksi</span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">PRODUK TERJUAL<br>(VOLUME)</span><span class="stat-icon ic-g"><i class="fa-solid fa-box-archive"></i></span></div>
                    <h2><?= number_format((float) ($volumeTerjual ?? 0), 0, ',', '.') ?> Unit</h2>
                    <div class="stat-foot"><span>Beras, minyak, gula</span><span class="tagc" style="background:#fff1cf;color:#a27a1b">Volume Stabil</span></div>
                </article>
            </section>

            <section class="sop">
                <div class="sop-icon"><i class="fa-solid fa-file-signature"></i></div>
                <div>
                    <h4><span class="sop-tag">PEDOMAN STANDAR OPERASIONAL TOKO</span> PRINSIP AKUNTANSI PENJUALAN SAH</h4>
                    <p>Seluruh angka omzet hanya menghitung transaksi penjualan barang POS yang sah dan terbit struk kasir resmi. Pembayaran cicilan/pelunasan utang pelanggan dicatat terpisah pada buku kas utang dan <b>TIDAK dihitung sebagai omzet penjualan barang baru</b> untuk mencegah pencatatan ganda. Tidak ada sistem diskon atau promo liar tanpa otorisasi Bu Dewi.</p>
                </div>
            </section>

            <section class="chart-grid">
                <article class="cpanel">
                    <div class="ch-head">
                        <div>
                            <h3>Tren Omzet & Volume Penjualan</h3>
                            <div class="ch-target"><span>Target<br>Realisasi:</span><span class="pl">Mei 2026 vs Target<br>Toko (Rp 400 Jt)</span></div>
                        </div>
                        <div class="segb"><span class="on">Harian</span><span>Minggu</span><span>Bulanan</span><span>Tahunan</span></div>
                    </div>
                    <?php $maksGrafik = max(1, ...array_map(static fn($g) => (float) $g['total'], $grafik ?: [['total' => 1]])); ?>
                    <div class="plot">
                        <div class="yax"><span>Nilai tertinggi</span><span>Rp 0</span></div>
                        <div class="bars">
                            <?php foreach ($grafik as $g): ?>
                                <div class="bcol">
                                    <div class="b" style="height:<?= max(2, round(((float) $g['total'] / $maksGrafik) * 100)) ?>%" title="Rp <?= number_format((float) $g['total'], 0, ',', '.') ?>"></div>
                                    <small><?= esc(date('d M', strtotime($g['tanggal']))) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="legend2">
                        <div><span><i style="background:#30216f"></i>Penjualan Regular Toko</span><span><i style="background:#f4d34f"></i>Peak Kulakan Akhir Pekan</span></div>
                        <div class="ok"><i class="fa-regular fa-circle-check"></i> 100% Selaras Mesin POS Kasir</div>
                    </div>
                </article>

                <article class="cpanel">
                    <h3 style="font-size:19px">Rincian Arus Kas Masuk</h3>
                    <p style="font-size:10px;color:#6f6578;margin:8px 0 14px;line-height:1.6">Komposisi metode pelunasan nota penjualan per hari ini (18 Mei 2026):</p>
                    <div class="cash-list">
                        <?php $totalMetode = array_sum(array_map(static fn($m) => (float) $m['total'], $metode)); ?>
                        <?php if (!empty($metode)): ?>
                            <?php foreach ($metode as $m): ?>
                                <?php $persen = $totalMetode > 0 ? round(((float) $m['total'] / $totalMetode) * 100) : 0; ?>
                                <div class="cash">
                                    <div class="cash-top"><b><i class="fa-solid fa-wallet"></i><?= esc($m['metode_pembayaran'] ?: 'Tidak dicatat') ?></b><span><?= $persen ?>%</span></div>
                                    <div class="cash-bot"><b>Rp <?= number_format((float) $m['total'], 0, ',', '.') ?></b><small><?= (int) $m['jumlah'] ?> transaksi</small></div>
                                    <div class="pg"><i style="width:<?= $persen ?>%;background:#30216f"></i></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="cash-note">Belum ada data metode pembayaran hari ini.</div>
                        <?php endif; ?>
                    </div>
                    </div>
                </article>
            </section>

            <section class="panel nota-area" style="padding:22px 20px">
                <div class="f2">
                    <div class="sw"><i class="fa-solid fa-magnifying-glass" style="color:var(--purple)"></i><input type="search" id="cariNota" class="fi" placeholder="Cari nomor nota (TRX-...), nama pelanggan..." style="width:100%"></div>
                    <div class="filters" style="display:block"><select id="fTgl">
                            <option value="">Semua Tanggal</option><option value="<?= date('Y-m-d') ?>" <?= ($filterTanggal ?? '') === date('Y-m-d') ? 'selected' : '' ?>>Hari Ini</option>
                        </select></div>
                    <div class="filters" style="display:block"><select id="fMetode">
                            <option value="">Semua Metode</option>
                            <option value="tunai" <?= strtolower($filterMetode ?? '') === 'tunai' ? 'selected' : '' ?>>Tunai (Cash)</option>
                            <option value="qris" <?= strtolower($filterMetode ?? '') === 'qris' ? 'selected' : '' ?>>QRIS</option>
                            <option value="tempo" <?= strtolower($filterMetode ?? '') === 'tempo' ? 'selected' : '' ?>>Tempo Mitra</option>
                        </select></div>
                    <div class="filters" style="display:block"><select id="fTerminal">
                            <option value="">Semua Terminal</option>
                            <option value="01">Kasir Depan 01</option>
                            <option value="02">Kasir Depan 02</option>
                        </select></div>
                    <div><span class="rst" onclick="resetFilter()" title="Reset"><i class="fa-solid fa-rotate-right"></i></span></div>
                </div>
            </section>

            <section class="panel nota-area">
                <div class="tbl-head">
                    <h3>Rekapitulasi Nota Penjualan Kasir <small><?= count($nota) ?> Transaksi</small></h3>
                    <span class="sort">Penyortiran: <b>Terbaru ke Terlama</b></span>
                </div>
                <div class="tw">
                    <table id="tabelNota">
                        <thead>
                            <tr>
                                <th style="padding-left:20px">NO. NOTA /<br>ID<br>TRANSAKSI</th>
                                <th>WAKTU &<br>TANGGAL</th>
                                <th>PELANGGAN<br>/ MITRA</th>
                                <th>KASIR BERTUGAS</th>
                                <th>BARANG<br>&<br>VOLUME</th>
                                <th>TOTAL TRANSAKSI</th>
                                <th>METODE BAYAR</th>
                                <th>STATUS NOTA</th>
                                <th style="text-align:center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($nota)): ?>
                                <?php foreach ($nota as $n): ?>
                                    <?php
                                    $terpilih = (int) $idTerpilih === (int) $n['id_penjualan'];
                                    $tanggal = strtotime($n['tanggal_penjualan']);
                                    $metodeRaw = strtolower((string) ($n['metode_pembayaran'] ?? ''));
                                    $filterMetodeBaris = str_contains($metodeRaw, 'qris') ? 'qris' : (str_contains($metodeRaw, 'tempo') ? 'tempo' : (str_contains($metodeRaw, 'tunai') ? 'tunai' : 'lainnya'));
                                    $terminal = '-';
                                    ?>
                                    <tr class="<?= $terpilih ? 'row-sel' : '' ?>"
                                        data-search="<?= esc(strtolower(($n['no_nota'] ?? '') . ' ' . ($n['nama_pelanggan'] ?? ''))) ?>"
                                        data-metode="<?= esc($filterMetodeBaris) ?>"
                                        data-terminal="<?= esc($terminal) ?>">
                                        <td style="padding-left:20px" class="po">
                                            <b><?= esc($n['no_nota']) ?></b>
                                            <?php if ($terpilih): ?><small style="color:#a27a1b">NOTA TERPILIH</small><?php endif; ?>
                                        </td>
                                        <td class="tgl"><b style="font-size:11px"><?= esc(date('H:i', $tanggal)) ?> WIB</b><small><?= esc(date('d M Y', $tanggal)) ?></small></td>
                                        <td class="sup"><b><?= esc($n['nama_pelanggan'] ?? 'Pelanggan Umum') ?></b><small>Data pelanggan</small></td>
                                        <td class="kas"><b style="font-size:10px;color:#382d50">ID Pengguna: <?= esc($n['id_pengguna'] ?? '-') ?></b><small>Kasir</small></td>
                                        <td class="tot"><b style="font-size:11px"><?= (int) $n['jumlah_sku'] ?> SKU</b><small><?= number_format((float) $n['total_qty'], 2, ',', '.') ?> unit</small></td>
                                        <td class="tot"><b style="font-size:12px">Rp <?= number_format((float) $n['total_belanja'], 0, ',', '.') ?></b><small><?= esc($n['status_pembayaran'] ?? $n['status_penjualan']) ?></small></td>
                                        <td><span class="lok"><i class="fa-solid fa-wallet"></i> <?= esc($n['metode_pembayaran'] ?? 'Tidak dicatat') ?></span></td>
                                        <td><span class="pill yellow"><?= esc($n['status_penjualan']) ?></span></td>
                                        <td style="text-align:center">
                                            <span class="acts" style="justify-content:center;gap:10px">
                                                <a href="<?= site_url('pemilik/penjualan') ?>?detail=<?= (int) $n['id_penjualan'] ?>" title="Lihat detail nota" onclick="event.stopPropagation()"><span class="eyeb"><i class="fa-regular fa-eye"></i></span></a>
                                                <a href="<?= site_url('pemilik/penjualan/struk/' . (int) $n['id_penjualan']) ?>" class="btn btn-light" style="padding:6px 8px" onclick="event.stopPropagation()" title="Unduh PDF struk" aria-label="Unduh PDF struk"><i class="fa-solid fa-file-pdf"></i></a>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="9" style="text-align:center;padding:28px">Belum ada transaksi penjualan untuk toko ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="tbl-foot">
                    <span>Menampilkan <?= count($nota) ?> transaksi dari database toko <?= esc($namaToko ?? '') ?></span>
                    <div class="pgn"><i class="fa-solid fa-chevron-left" style="color:#bbb"></i><span class="on">1</span><span>2</span><span>3</span><span>…</span><span>7</span><i class="fa-solid fa-chevron-right"></i></div>
                </div>
            </section>

            <section class="panel detail">
                <?php if (!empty($fakturTerpilih)): ?>
                    <div class="d-head">
                        <div style="display:flex;gap:14px;align-items:flex-start">
                            <span class="sop-icon" style="background:var(--purple);color:#fff;width:38px;height:38px;font-size:15px"><i class="fa-solid fa-receipt"></i></span>
                            <div>
                                <h2 style="display:block;font-size:22px;line-height:1.3">Detail Transaksi Terpilih:<br><?= esc($fakturTerpilih['no_nota'] ?? ('TRX-' . $fakturTerpilih['id_penjualan'])) ?> <span class="pill yellow" style="font-family:'DM Sans';font-size:9px;vertical-align:middle;margin-left:8px"><?= esc($fakturTerpilih['status_pembayaran'] ?? $fakturTerpilih['status_penjualan'] ?? '-') ?></span></h2>
                                <p>Rincian barang, harga saat transaksi, dan nilai penjualan berdasarkan database.</p>
                            </div>
                        </div>
                        <div class="head-actions2" style="flex-wrap:nowrap;max-width:none">
                            <a href="<?= site_url('pemilik/penjualan/struk/' . (int) $fakturTerpilih['id_penjualan']) ?>" class="btn">
                                <i class="fa-solid fa-file-pdf"></i> Unduh PDF Struk (80mm)
                            </a>
                        </div>
                    </div>
                    <div class="d-info" style="grid-template-columns:1fr 1.2fr 1fr 1fr">
                        <div><span>NAMA PELANGGAN</span><b><?= esc($fakturTerpilih['nama_pelanggan'] ?? 'Pelanggan Umum') ?></b><small>Data transaksi</small></div>
                        <div><span>WAKTU TRANSAKSI</span><b><?= esc(date('d M Y, H:i:s', strtotime($fakturTerpilih['tanggal_penjualan']))) ?></b><b class="g" style="color:#a27a1b"><?= esc($namaToko ?? '') ?></b></div>
                        <div><span>KASIR OPERASIONAL</span><b>ID Pengguna: <?= esc($fakturTerpilih['id_pengguna'] ?? '-') ?></b><small>Data pengguna transaksi</small></div>
                        <div><span>METODE PEMBAYARAN</span><b><?= esc($fakturTerpilih['metode_pembayaran'] ?? 'Tidak dicatat') ?></b><small><?= esc($fakturTerpilih['status_pembayaran'] ?? $fakturTerpilih['status_penjualan'] ?? '-') ?></small></div>
                    </div>
                    <div class="tw">
                        <table>
                            <thead><tr>
                                <th style="padding-left:20px;text-align:center">ITEM PRODUK / BARCODE SKU</th>
                                <th style="text-align:center">QTY PEMBELIAN</th>
                                <th class="r">HARGA SATUAN</th>
                                <th class="r">TOTAL SUBTOTAL</th>
                                <th style="text-align:center">DAMPAK STOK TOKO</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach (($detailTerpilih ?? []) as $it): ?>
                                    <tr style="cursor:default">
                                        <td style="padding-left:20px">
                                            <div class="prod"><span class="thumb"><i class="fa-solid fa-box"></i></span>
                                                <div class="sup"><b style="font-size:12px;margin:0 0 4px"><?= esc($it['nama_barang'] ?? 'Barang') ?></b><small style="font-size:8px;color:#8c8176;font-weight:700"><?= esc($it['kode_barang'] ?? '-') ?></small></div>
                                            </div>
                                        </td>
                                        <td style="text-align:center"><b style="font-size:11px;color:#382d50"><?= number_format((float) $it['jumlah'], 2, ',', '.') ?> <?= esc($it['singkatan'] ?? '') ?></b></td>
                                        <td class="r tot"><b style="font-size:11px">Rp <?= number_format((float) $it['harga_satuan'], 0, ',', '.') ?></b><small>per satuan</small></td>
                                        <td class="r"><b style="font-size:12px;color:var(--purple)">Rp <?= number_format((float) $it['subtotal'], 0, ',', '.') ?></b></td>
                                        <td style="text-align:center"><span class="pillx neg"><i class="fa-solid fa-arrow-down"></i> <?= number_format((float) $it['jumlah'], 2, ',', '.') ?> <?= esc($it['singkatan'] ?? 'unit') ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($detailTerpilih)): ?><tr><td colspan="5" style="text-align:center">Rincian barang tidak ditemukan.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-bottom" style="grid-template-columns:1.2fr 1fr">
                        <div class="cat-box dampak">
                            <div>
                                <h4><i class="fa-solid fa-circle" style="color:#a27a1b;font-size:8px"></i> Dampak Kartu Stok Terverifikasi</h4>
                                <p style="font-size:10px;color:#554b5e;line-height:1.8">Rincian barang ditampilkan dari detail penjualan yang tersimpan pada transaksi ini.</p>
                            </div>
                            <div class="quote" style="font-family:'DM Sans';font-style:normal;font-size:9px;display:flex;gap:9px;align-items:center;margin-top:60px;padding:14px"><i class="fa-solid fa-shield-halved" style="color:#6f6578"></i><span style="color:#6f6578">Nomor transaksi database: <b style="color:var(--purple)"><?= (int) $fakturTerpilih['id_penjualan'] ?></b></span></div>
                        </div>
                        <div class="d-sum">
                            <div class="sum-line"><span>Total Pembayaran Akhir</span><b>Rp <?= number_format((float) $fakturTerpilih['total_belanja'], 0, ',', '.') ?></b></div>
                            <div class="sum-line"><span>Status Penjualan</span><b><?= esc($fakturTerpilih['status_penjualan'] ?? '-') ?></b></div>
                            <div class="sum-line"><span>Metode Pembayaran</span><b><?= esc($fakturTerpilih['metode_pembayaran'] ?? 'Tidak dicatat') ?></b></div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="padding:30px;text-align:center">Pilih ikon mata pada salah satu nota untuk melihat detail transaksi.</div>
                <?php endif; ?>
            </section>

            <div class="sec-title sop-area" style="font-size:20px;margin:6px 0 18px;position:relative;left:32px;"><i class="fa-regular fa-circle-check"></i> SOP & 4 Pilar Transparansi Penjualan Grosir</div>
            <section class="pil4 sop-area">
                <div class="pil">
                    <div class="pil-top"><span class="pil-n">01</span><i class="fa-solid fa-barcode"></i></div>
                    <h4>Integritas Kasir POS</h4>
                    <p>Setiap barang yang keluar dari toko wajib di-scan barcode melalui sistem kasir POS dan terbit struk kasir resmi seketika.</p>
                </div>
                <div class="pil">
                    <div class="pil-top"><span class="pil-n">02</span><i class="fa-solid fa-code-branch"></i></div>
                    <h4>Pemisahan Arus Utang</h4>
                    <p>Pembayaran utang pelanggan dialokasikan langsung ke buku kas piutang, tanpa dicampur atau menggelembungkan omzet penjualan baru.</p>
                </div>
                <div class="pil">
                    <div class="pil-top"><span class="pil-n">03</span><i class="fa-solid fa-right-left"></i></div>
                    <h4>Sinkronisasi Saldo Toko</h4>
                    <p>Stok pada rak toko fisik langsung dipotong otomatis saat struk dicetak, memastikan angka stok display selalu akurat dengan gudang.</p>
                </div>
                <div class="pil">
                    <div class="pil-top"><span class="pil-n">04</span><i class="fa-solid fa-clipboard-check"></i></div>
                    <h4>Audit Tutup Kasir Harian</h4>
                    <p>Rekapitulasi fisik uang tunai di laci wajib dicocokkan sepenuhnya dengan laporan log digital kasir sebelum pergantian shift dan penutupan toko.</p>
                </div>
            </section>

        </div>
    </main>

    <script>
        const cari = document.getElementById('cariNota'),
            fM = document.getElementById('fMetode'),
            fT = document.getElementById('fTerminal');

        function filterNota() {
            const q = cari.value.toLowerCase();
            document.querySelectorAll('#tabelNota tbody tr').forEach(r => {
                const ok = r.dataset.search.includes(q) && (!fM.value || r.dataset.metode === fM.value) && (!fT.value || r.dataset.terminal === fT.value);
                r.style.display = ok ? '' : 'none';
            });
        }
        [cari, fM, fT].forEach(el => {
            el.addEventListener('input', filterNota);
            el.addEventListener('change', filterNota);
        });

        function resetFilter() {
            cari.value = '';
            fM.value = '';
            fT.value = '';
            window.location.href = '<?= site_url('pemilik/penjualan') ?>';
        }

    </script>
</body>

</html>