<?php
// ===== SIDEBAR (identik dengan dashboard) =====
?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Pembelian Barang') ?> - Grosir Bu Dewi</title>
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
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            align-items: stretch;
            min-width: 340px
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

        .items .qty-w .unit-display {
            width: 100px;
            min-width: 80px;
            font-weight: 700;
            color: #554b5e;
            background: #f3eee8;
            cursor: not-allowed;
            text-align: center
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
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/pembelian']) ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div><i class="fa-solid fa-house"></i> &nbsp;Dashboard &nbsp;›&nbsp; <b>Pembelian Barang</b></div>
            <div class="topbar-right">
                <div class="search"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari produk, transaksi, pelanggan...</div>
                <i class="fa-regular fa-bell" style="color:#7a6f86"></i>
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

            <!-- ===== HEAD ===== -->
            <div class="page-head">
                <div>
                    <h1>Pembelian Barang</h1>
                    <p>Catat barang yang Ibu beli sebagai riwayat pembelian dan pengeluaran toko.</p>
                </div>
                <div class="head-actions">
                    <a href="#form-pembelian" class="btn"><i class="fa-solid fa-circle-plus"></i> Catat Pembelian Baru</a>
                    <a href="<?= site_url('pemilik/pembelian/ekspor-pdf') ?>" class="btn btn-yellow"><i class="fa-solid fa-file-pdf"></i> Unduh Laporan PDF</a>
                </div>
            </div>
            <!-- ===== STATS ===== -->
            <section class="stats">
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">BELANJA HARI INI</span><span class="stat-icon ic-p"><i class="fa-solid fa-truck"></i></span></div>
                    <h2>Rp <?= number_format((float) ($totalHariIni ?? 0), 0, ',', '.') ?></h2>
                    <div class="stat-foot"><span><i class="dotg"></i><?= (int) ($jumlahHariIni ?? 0) ?> pembelian hari ini</span><span class="tagc"><?= date('d M Y') ?></span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">JUMLAH CATATAN BELANJA BULAN INI</span><span class="stat-icon ic-y"><i class="fa-solid fa-receipt"></i></span></div>
                    <h2><?= (int) ($jumlahBulan ?? 0) ?> Transaksi</h2>
                    <div class="stat-foot"><span><?= (int) ($jumlahSupplier ?? 0) ?> pemasok atau tempat belanja</span><span class="tagc g">Bulan ini</span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">JUMLAH UANG UNTUK BELANJA BULAN INI</span><span class="stat-icon ic-g"><i class="fa-solid fa-wallet"></i></span></div>
                    <h2>Rp <?= number_format((float) ($totalBulan ?? 0), 0, ',', '.') ?></h2>
                    <div class="stat-foot"><span>Jumlah uang yang dipakai untuk belanja bulan ini</span><span class="tagc g">Jumlah sebenarnya</span></div>
                </article>
                <article class="stat">
                    <div class="stat-head"><span class="stat-label">BELANJA YANG BELUM DIBAYAR</span><span class="stat-icon ic-r"><i class="fa-solid fa-hourglass-half"></i></span></div>
                    <h2 class="red"><?= (int) ($belumSelesai ?? 0) ?> Pembelian</h2>
                    <div class="stat-foot"><span>Belum dibayar</span><span class="tagc r">Belum dibayar</span></div>
                </article>
            </section>

            <!-- ===== SOP ===== -->
            <section class="sop">
                <div class="sop-icon"><i class="fa-solid fa-shield-halved"></i></div>
                <div>
                    <h4><span class="sop-tag">SAAT BARANG DATANG</span> Periksa Jumlah dan Kondisi Barang</h4>
                    <p>Saat barang datang, hitung jumlahnya dan periksa kondisinya. Pilih tempat menyimpan barang, yaitu <b>Toko Depan</b> atau <b>Gudang Belakang</b>. Catatan pembelian tersimpan sebagai riwayat belanja. Pengelolaan stok dilakukan melalui menu Persediaan.</p>
                </div>
                <a href="#form-pembelian" class="sop-btn">Lihat Cara Menerima Barang <i class="fa-solid fa-arrow-right"></i></a>
            </section>

            <!-- ===== FILTER + RIWAYAT ===== -->
            <section class="panel">
                <div class="filter-box">
                    <div class="filters">
                        <div class="sw"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="cariPembelian" placeholder="Cari nomor nota, nama pemasok, atau nama barang..."></div>
                        <select id="filterBulan">
                            <option value=""><?= ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][(int) date('n') - 1] ?> <?= date('Y') ?> (Bulan Ini)</option>
                        </select>
                        <select id="filterSupplier">
                            <option value="">Semua Pemasok dan Tempat Belanja</option>
                            <?php foreach (($supplier ?? []) as $s): ?><option value="<?= esc(strtolower($s['nama_supplier'])) ?>"><?= esc($s['nama_supplier']) ?></option><?php endforeach; ?>
                        </select>
                        <select id="filterStatus">
                            <option value="">Semua Status Pembayaran</option>
                            <option value="lunas">Sudah Dibayar</option>
                            <option value="tempo">Bayar Nanti</option>
                            <option value="draf">Belum Disimpan</option>
                        </select>
                    </div>
                    <div class="loc-row">
                        <span>BARANG DISIMPAN DI:</span>
                        <span class="chipf on" data-lok="">Semua</span>
                        <span class="chipf" data-lok="gudang">Gudang Belakang</span>
                        <span class="chipf" data-lok="toko">Toko Depan</span>
                        <button type="button" class="reset" onclick="resetFilter()"><i class="fa-solid fa-rotate-right"></i> Hapus Pilihan</button>
                    </div>
                </div>

                <div class="tbl-head">
                    <h3><i class="fa-solid fa-list-ul"></i> Catatan Belanja Sebelumnya <small><?= count($pembelian) ?> Pembelian</small></h3>
                    <span>Pilih salah satu catatan untuk melihat barang yang dibeli.</span>
                </div>

                <div class="tw">
                    <table id="tabelPembelian">
                        <thead>
                            <tr>
                                <th style="padding-left:20px">NOMOR<br>NOTA</th>
                                <th>NAMA PEMASOK /<br>TEMPAT BELANJA</th>
                                <th>TANGGAL<br>PEMBELIAN</th>
                                <th class="r">JUMLAH<br>PEMBELIAN</th>
                                <th>TEMPAT<br>PENYIMPANAN</th>
                                <th>STATUS<br>BARANG</th>
                                <th>STATUS<br>PEMBAYARAN</th>
                                <th class="r" style="padding-right:20px">TINDAKAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($pembelian)): ?>
                                <?php foreach ($pembelian as $i => $p): ?>
                                    <?php
                                    $lokasi = $p['lokasi_penerimaan'] ?? '';
                                    $isGudang = stripos($lokasi, 'Gudang') !== false;
                                    $statusLunas = ($p['status_pembayaran'] ?? '') === 'Lunas';
                                    $tanggalTampil = !empty($p['tanggal_pembelian']) ? date('d M Y', strtotime($p['tanggal_pembelian'])) : '';
                                    $jumlahDetail = (int) ($p['jumlah_item'] ?? 0);
                                    $kelasBayar = $statusLunas ? 'green' : 'yellow';
                                    ?>
                                    <tr class="<?= $i === 0 ? 'sel' : '' ?>"
                                        data-search="<?= esc(strtolower(($p['no_faktur'] ?? '') . ' ' . ($p['nama_supplier'] ?? 'Pasar') . ' ' . $lokasi)) ?>"
                                        data-supplier="<?= esc(strtolower($p['nama_supplier'] ?? '')) ?>"
                                        data-status="<?= esc(strtolower($p['status_pembayaran'] ?? '')) ?>"
                                        data-lok="<?= $isGudang ? 'gudang' : 'toko' ?>"
                                        onclick="window.location.href='<?= site_url('pemilik/pembelian') ?>?faktur=<?= (int) $p['id_pembelian'] ?>'">
                                        <td style="padding-left:20px" class="po"><b><?= esc($p['no_faktur']) ?></b><small><?= esc($p['sumber_pembelian']) ?></small></td>
                                        <td class="sup"><b><?= esc($p['nama_supplier'] ?? 'Pembelian Pasar') ?></b><span class="tipe <?= ($p['sumber_pembelian'] ?? '') === 'Pasar' ? 'pasar' : 'dist' ?>"><?= esc($p['sumber_pembelian']) ?></span></td>
                                        <td class="tgl"><b><?= esc($tanggalTampil) ?></b><small><?= esc(!empty($p['created_at']) ? date('H:i', strtotime($p['created_at'])) . ' WIB' : '') ?></small></td>
                                        <td class="r tot"><b>Rp <?= number_format((float) $p['total_pembelian'], 0, ',', '.') ?></b><small><?= $jumlahDetail ?> jenis barang</small></td>
                                        <td><span class="lok"><i class="fa-solid <?= $isGudang ? 'fa-warehouse' : 'fa-store' ?>"></i> <?= esc($lokasi ?: 'Belum ditentukan') ?></span></td>
                                        <td><span class="pill green"><i class="fa-regular fa-circle-check"></i> Sudah diterima</span></td>
                                        <td><span class="pill <?= $kelasBayar ?>"><?= esc($p['status_pembayaran']) ?></span></td>
                                        <td class="r" style="padding-right:20px"><span class="acts"><i class="fa-regular fa-eye"></i></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="8" style="text-align:center;padding:30px">Belum ada transaksi pembelian.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ===== DETAIL FAKTUR ===== -->
            <section class="panel detail">
                <?php if (!empty($fakturTerpilih)): ?>
                    <?php $f = $fakturTerpilih; ?>
                    <div class="d-head">
                        <div>
                            <h2>Rincian Belanja: <span style="display:contents"><?= esc($f['no_faktur']) ?></span>
                                <span class="pill <?= ($f['status_pembayaran'] ?? '') === 'Lunas' ? 'green' : 'yellow' ?>"><?= esc($f['status_pembayaran']) ?></span>
                            </h2>
                            <p>Rincian barang yang diterima dan tempat penyimpanannya.</p>
                        </div>
                        <div class="d-btns">
                            <a class="btn" href="<?= site_url('pemilik/pembelian/struk-pdf/' . (int) $f['id_pembelian']) ?>"><i class="fa-solid fa-file-pdf"></i> Unduh Bukti Pembelian PDF</a>
                        </div>
                    </div>
                    <div class="d-info">
                        <div><span>PEMASOK / TEMPAT MEMBELI</span><b><?= esc($f['nama_supplier'] ?? 'Pembelian Pasar') ?></b><small><?= esc($f['sumber_pembelian']) ?></small></div>
                        <div><span>TANGGAL BELANJA</span><b><?= esc(date('d M Y', strtotime($f['tanggal_pembelian']))) ?></b><small><?= esc($f['no_faktur']) ?></small></div>
                        <div><span>STATUS BAYAR</span><b><?= esc($f['status_pembayaran']) ?></b><small>Sesuai catatan pembelian</small></div>
                        <div><span>DISIMPAN DI</span><b class="g" style="color:var(--green)"><?= esc($f['lokasi_penerimaan'] ?? 'Belum ditentukan') ?></b><small>Lokasi penerimaan sesuai faktur</small></div>
                    </div>
                    <div class="sec-title"><i class="fa-regular fa-clipboard" style="font-size:15px"></i> Barang yang Dibeli</div>
                    <div class="tw">
                        <table>
                            <thead><tr>
                                <th style="padding-left:20px">NAMA BARANG</th>
                                <th style="text-align:center">JUMLAH</th>
                                <th class="r">HARGA SATUAN</th>
                                <th class="r">JUMLAH UANG</th>
                                <th>DISIMPAN DI</th>
                                <th>KONDISI</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach (($detailTerpilih ?? []) as $d): ?>
                                    <tr style="cursor:default">
                                        <td style="padding-left:20px" class="sup"><b><?= esc($d['nama_barang']) ?></b><small><?= esc($d['kode_barang']) ?></small></td>
                                        <td style="text-align:center"><?= esc($d['jumlah']) ?></td>
                                        <td class="r">Rp <?= number_format((float) $d['harga_beli'], 0, ',', '.') ?></td>
                                        <td class="r"><b>Rp <?= number_format((float) $d['subtotal'], 0, ',', '.') ?></b></td>
                                        <td><?= esc($d['lokasi_simpan']) ?></td>
                                        <td><?= esc($d['kondisi_barang']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="sum-box" style="max-width:380px;margin:20px 0 0 auto">
                        <div class="sum-line final"><span>Total Pembelian</span><b>Rp <?= number_format((float) $f['total_pembelian'], 0, ',', '.') ?></b></div>
                        <small><?= esc($f['catatan'] ?? 'Tidak ada catatan') ?></small>
                    </div>
                <?php else: ?>
                    <div style="padding:25px;text-align:center;color:#7a6c5c">
                        <h3 style="color:var(--purple);margin-bottom:8px">Belum Ada Catatan yang Dipilih</h3>
                        <p>Pilih salah satu catatan belanja di atas untuk melihat rinciannya.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- ===== FORM INPUT ===== -->
            <section class="panel detail" id="form-pembelian">
                <div class="f-head">
                    <div>
                        <h2><i></i> Input Pembelian / Kulakan Baru</h2>
                        <p>Isi bagian ini setiap kali Ibu membeli barang.</p>
                    </div>
                    <div class="tipe-sw">Membeli dari:
                        <div class="seg"><span class="on" data-sumber="Supplier">Pemasok</span><span data-sumber="Pasar">Pasar</span></div>
                    </div>
                </div>

                <form action="<?= site_url('pemilik/pembelian/simpan') ?>" method="post" id="formPembelian">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_toko" value="<?= (int) ($idToko ?? 0) ?>">
                    <input type="hidden" name="sumber_pembelian" id="sumber_pembelian" value="Supplier">

                    <div class="f-grid">
                        <div class="field">
                            <label>Nama Pemasok atau Tempat Belanja *</label>
                            <div class="inp"><i class="fa-regular fa-building"></i>
                                <select name="id_supplier" id="pilihSupplier" required>
                                    <option value="">Pilih nama pemasok</option>
                                    <?php foreach (($supplier ?? []) as $s): ?><option value="<?= $s['id_supplier'] ?>"><?= esc($s['nama_supplier']) ?></option><?php endforeach; ?>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                            </div>
                            <div class="inp" id="supplierLainnyaBox" style="display:none;margin-top:10px">
                                <i class="fa-solid fa-pen"></i>
                                <input type="text" name="nama_supplier_lainnya" id="namaSupplierLainnya" placeholder="Contoh: Pasar Senin" maxlength="150">
                            </div>
                            <small id="petunjukSupplier">Pilih pemasok tempat Ibu membeli barang.</small>
                        </div>
                        <div class="field">
                            <label>Tanggal Membeli *</label>
                            <div class="inp"><i class="fa-regular fa-calendar"></i><input type="date" name="tanggal_pembelian" value="<?= date('Y-m-d') ?>" required></div>
                        </div>
                        <div class="field">
                            <label>Apakah nota ada nomornya? *</label>
                            <div class="inp"><i class="fa-solid fa-list-check"></i>
                                <select name="jenis_faktur" id="jenisPembelian" required>
                                    <option value="manual" selected>Ya, ada nomor nota</option>
                                    <option value="otomatis">Tidak ada, buatkan nomor</option>
                                </select>
                            </div>
                            <small>Jika nota tidak memiliki nomor, sistem akan membuat nomor untuk catatan ini.</small>
                        </div>
                        <div class="field">
                            <label>Nomor Nota *</label>
                            <div class="inp"><i class="fa-solid fa-hashtag"></i>
                                <input type="text" name="no_faktur" id="noPembelian" placeholder="Ketik nomor yang ada di nota" maxlength="100" required>
                            </div>
                            <small id="petunjukPembelian">Ketik nomor yang ada di nota belanja.</small>
                        </div>
                    </div>

                    <div class="two-box">
                        <div class="field">
                            <label>Barang Disimpan Di Mana? *</label>
                            <div class="choices">
                                <label class="choice"><input type="radio" name="lokasi_simpan" value="Gudang" checked><span><b>Gudang Belakang</b><small>Untuk menyimpan barang persediaan</small></span></label>
                                <label class="choice"><input type="radio" name="lokasi_simpan" value="Toko"><span><b>Toko Depan</b><small>Untuk barang yang akan dijual di toko</small></span></label>
                            </div>
                        </div>
                        <div class="field">
                            <label>Nama Petugas Penerima Barang *</label>
                            <input class="petugas" type="text" name="petugas_penerima" value="Bagus Wahyudi (Kepala Gudang Belakang)">
                            <small>Petugas ini bertugas menghitung dan memeriksa kondisi barang.</small>
                        </div>
                    </div>

                    <div class="it-head">
                        <div class="sec-title" style="margin:0"><i class="fa-solid fa-basket-shopping" style="font-size:15px"></i> Barang yang Dibeli</div>
                        <span>Pilih paling sedikit satu barang</span>
                    </div>

                    <div class="tw">
                        <table class="items">
                            <thead>
                                <tr>
                                    <th style="padding-left:14px">NAMA BARANG</th>
                                    <th>JUMLAH</th>
                                    <th>HARGA SATUAN (RP)</th>
                                    <th>HARGA JUAL</th>
                                    <th>JUMLAH UANG MODAL</th>
                                    <th>TINDAKAN</th>
                                </tr>
                            </thead>
                            <tbody id="daftarBarang">
                                <tr class="item-row">
                                    <td><select name="id_barang[]" class="product-select" required>
                                            <option value="">Pilih nama barang</option>
                                            <?php foreach (($barang ?? []) as $b): ?><option
                                                value="<?= $b['id_barang'] ?>"
                                                data-harga="<?= esc($b['harga_beli']) ?>"
                                                data-satuan="<?= esc($b['nama_satuan'] ?? '') ?>"
                                                data-singkatan="<?= esc($b['singkatan'] ?? '') ?>">
                                                <?= esc($b['nama_barang']) ?> (<?= esc($b['kode_barang']) ?>)
                                            </option><?php endforeach; ?>
                                        </select></td>
                                    <td>
                                        <div class="qty-w"><input type="number" name="jumlah[]" class="qty" value="25" min="0.01" step="0.01" required>
                                            <input
                                                type="text"
                                                class="unit-display"
                                                value=""
                                                placeholder="Terisi sendiri"
                                                readonly
                                                aria-label="Satuan barang">
                                        </div>
                                    </td>
                                    <td><input type="number" name="harga_beli[]" class="price" value="115000" min="0" step="0.01" required></td>
                                    <td><input type="number" name="harga_jual[]" class="gold" value="126500" min="0" step="0.01"></td>
                                    <td class="sub subtotal">Rp 2.875.000</td>
                                    <td><button type="button" class="rm" onclick="hapusBaris(this)" title="Hapus barang ini"><i class="fa-solid fa-trash"></i></button></td>
                                </tr>
                                <tr class="item-row">
                                    <td><select name="id_barang[]" class="product-select" required>
                                            <option value="">Pilih nama barang</option>
                                            <?php foreach (($barang ?? []) as $b): ?><option
                                                value="<?= $b['id_barang'] ?>"
                                                data-harga="<?= esc($b['harga_beli']) ?>"
                                                data-satuan="<?= esc($b['nama_satuan'] ?? '') ?>"
                                                data-singkatan="<?= esc($b['singkatan'] ?? '') ?>">
                                                <?= esc($b['nama_barang']) ?> (<?= esc($b['kode_barang']) ?>)
                                            </option><?php endforeach; ?>
                                        </select></td>
                                    <td>
                                        <div class="qty-w"><input type="number" name="jumlah[]" class="qty" value="15" min="0.01" step="0.01" required>
                                            <input
                                                type="text"
                                                class="unit-display"
                                                value=""
                                                placeholder="Terisi sendiri"
                                                readonly
                                                aria-label="Satuan barang">
                                        </div>
                                    </td>
                                    <td><input type="number" name="harga_beli[]" class="price" value="195000" min="0" step="0.01" required></td>
                                    <td><input type="number" name="harga_jual[]" class="gold" value="215000" min="0" step="0.01"></td>
                                    <td class="sub subtotal">Rp 2.925.000</td>
                                    <td><button type="button" class="rm" onclick="hapusBaris(this)" title="Hapus barang ini"><i class="fa-solid fa-trash"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="add-row">
                        <button type="button" class="btn btn-light" onclick="tambahBaris()"><i class="fa-solid fa-plus"></i> Tambah Barang</button>
                        <span>Total Belanja: <b id="grandTotal">Rp 5.800.000</b></span>
                    </div>

                    <div class="f-bottom">
                        <div>
                            <div class="field">
                                <label>Cara Membayar</label>
                                <div class="pay">
                                    <label class="choice"><input type="radio" name="metode_pembayaran" value="Tunai" checked><b>Tunai</b></label>
                                    <label class="choice"><input type="radio" name="metode_pembayaran" value="Transfer"><b>Transfer</b></label>
                                    <label class="choice"><input type="radio" name="metode_pembayaran" value="Tempo"><b>Belum Dibayar</b></label>
                                </div>
                            </div>
                            <div class="field">
                                <label>Catatan</label>
                                <textarea name="catatan" placeholder="Contoh: Semua barang sudah diterima dengan baik."></textarea>
                            </div>
                        </div>
                        <div>
                            <label class="stmt"><input type="checkbox" id="pernyataan" required><span><b>Pernyataan Penerimaan Barang:</b> Saya sudah menghitung barang dan memeriksa kondisinya. Jumlah barang yang saya catat sudah sesuai.</span></label>
                            <div class="f-actions">
                                <button type="reset" class="btn btn-reset" onclick="setTimeout(hitungTotal,10)">Kosongkan Isian</button>
                                <button type="submit" class="btn"><i class="fa-regular fa-floppy-disk"></i> Simpan Catatan Belanja</button>
                            </div>
                        </div>
                    </div>
                </form>
            </section>

        </div>
    </main>

    <script>
        const rupiah = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID', {
            maximumFractionDigits: 2
        });

        const jenisPembelian = document.getElementById('jenisPembelian');
        const noPembelian = document.getElementById('noPembelian');
        const petunjukPembelian = document.getElementById('petunjukPembelian');

        function aturNomorPembelian() {
            const otomatis = jenisPembelian.value === 'otomatis';
            noPembelian.readOnly = otomatis;
            noPembelian.required = true;
            noPembelian.value = otomatis ? 'Nomor dibuat otomatis' : '';
            noPembelian.placeholder = otomatis
                ? 'Nomor dibuat otomatis'
                : 'Ketik nomor yang ada di nota';
            petunjukPembelian.textContent = otomatis
                ? 'Nomor nota akan dibuat otomatis saat disimpan.'
                : 'Ketik nomor yang ada di nota belanja.';
        }

        jenisPembelian.addEventListener('change', aturNomorPembelian);
        aturNomorPembelian();

        // Tampilkan kolom nama sumber belanja jika memilih "Lainnya".
        const pilihSupplier = document.getElementById('pilihSupplier');
        const supplierLainnyaBox = document.getElementById('supplierLainnyaBox');
        const namaSupplierLainnya = document.getElementById('namaSupplierLainnya');
        const petunjukSupplier = document.getElementById('petunjukSupplier');

        function aturSupplierLainnya() {
            const pilihLainnya = pilihSupplier.value === 'lainnya';
            supplierLainnyaBox.style.display = pilihLainnya ? 'block' : 'none';
            namaSupplierLainnya.required = pilihLainnya;
            if (!pilihLainnya) namaSupplierLainnya.value = '';
            const sumberPasar = document.getElementById('sumber_pembelian').value === 'Pasar';
            petunjukSupplier.textContent = pilihLainnya
                ? (sumberPasar
                    ? 'Tuliskan nama pasar atau tempat Ibu membeli barang.'
                    : 'Tuliskan nama supplier baru.')
                : (sumberPasar
                    ? 'Pilih tempat belanja yang sudah tersimpan atau pilih Lainnya untuk menambahkan nama pasar.'
                    : 'Pilih pemasok tempat Ibu membeli barang.');
        }

        pilihSupplier.addEventListener('change', aturSupplierLainnya);
        aturSupplierLainnya();

        function hitungTotal() {
            let total = 0;
            document.querySelectorAll('#daftarBarang .item-row').forEach(r => {
                const s = (parseFloat(r.querySelector('.qty').value) || 0) * (parseFloat(r.querySelector('.price').value) || 0);
                r.querySelector('.subtotal').textContent = rupiah(s);
                total += s;
            });
            document.getElementById('grandTotal').textContent = rupiah(total);
        }

        function tambahBaris() {
            const tb = document.getElementById('daftarBarang');
            const row = tb.querySelector('.item-row').cloneNode(true);
            row.querySelectorAll('input').forEach(i => i.value = '');
            row.querySelectorAll('select').forEach(s => s.selectedIndex = 0);
            row.querySelector('.unit-display').value = '';
            row.querySelector('.subtotal').textContent = 'Rp 0';
            tb.appendChild(row);
            hitungTotal();
        }

        function hapusBaris(btn) {
            if (document.querySelectorAll('#daftarBarang .item-row').length <= 1) {
                alert('Pilih paling sedikit satu barang.');
                return;
            }
            btn.closest('tr').remove();
            hitungTotal();
        }

        const tbody = document.getElementById('daftarBarang');
        tbody.addEventListener('input', hitungTotal);
        tbody.addEventListener('change', e => {
            if (e.target.classList.contains('product-select')) {
                const option = e.target.selectedOptions[0];
                const row = e.target.closest('tr');

                const harga = option?.dataset.harga || '';
                const namaSatuan = option?.dataset.satuan || '';
                const singkatan = option?.dataset.singkatan || '';

                const inputHarga = row.querySelector('.price');
                const inputSatuan = row.querySelector('.unit-display');

                if (harga !== '') {
                    inputHarga.value = harga;
                }

                // Gunakan nama satuan sebagai label utama.
                // Jika nama satuan kosong, gunakan singkatannya.
                inputSatuan.value = namaSatuan || singkatan || '';
                hitungTotal();
            }
        });

        document.querySelectorAll('.seg span').forEach(s => s.addEventListener('click', () => {
            document.querySelectorAll('.seg span').forEach(x => x.classList.remove('on'));
            s.classList.add('on');
            document.getElementById('sumber_pembelian').value = s.dataset.sumber;

            const dariPasar = s.dataset.sumber === 'Pasar';
            petunjukSupplier.textContent = pilihSupplier.value === 'lainnya'
                ? (dariPasar
                    ? 'Tuliskan nama pasar atau tempat Ibu membeli barang.'
                    : 'Tuliskan nama supplier baru.')
                : (dariPasar
                    ? 'Pilih tempat belanja yang sudah tersimpan atau pilih Lainnya untuk menambahkan nama pasar.'
                    : 'Pilih pemasok tempat Ibu membeli barang.');
        }));

        document.getElementById('formPembelian').addEventListener('reset', () => {
            setTimeout(aturNomorPembelian, 0);
        });

        document.getElementById('formPembelian').addEventListener('submit', e => {
            let ok = true;
            document.querySelectorAll('#daftarBarang .item-row').forEach(r => {
                const id = r.querySelector('[name="id_barang[]"]').value;
                const q = parseFloat(r.querySelector('.qty').value) || 0;
                const p = parseFloat(r.querySelector('.price').value);
                if (!id || q <= 0 || !Number.isFinite(p) || p < 0) ok = false;
            });
            if (!ok) {
                e.preventDefault();
                alert('Periksa kembali nama barang, jumlah, dan harga belinya.');
            }
        });

        // ===== Filter riwayat =====
        const cari = document.getElementById('cariPembelian'),
            fSup = document.getElementById('filterSupplier'),
            fSt = document.getElementById('filterStatus');
        let lokAktif = '';

        function filterPembelian() {
            const q = cari.value.toLowerCase();
            document.querySelectorAll('#tabelPembelian tbody tr[data-search]').forEach(r => {
                const ok = r.dataset.search.includes(q) &&
                    (!fSup.value || r.dataset.supplier === fSup.value) &&
                    (!fSt.value || r.dataset.status.includes(fSt.value)) &&
                    (!lokAktif || r.dataset.lok === lokAktif);
                r.style.display = ok ? '' : 'none';
            });
        }
        [cari, fSup, fSt].forEach(el => {
            el.addEventListener('input', filterPembelian);
            el.addEventListener('change', filterPembelian);
        });
        document.querySelectorAll('.chipf').forEach(c => c.addEventListener('click', () => {
            document.querySelectorAll('.chipf').forEach(x => x.classList.remove('on'));
            c.classList.add('on');
            lokAktif = c.dataset.lok;
            filterPembelian();
        }));

        function resetFilter() {
            cari.value = '';
            fSup.value = '';
            fSt.value = '';
            lokAktif = '';
            document.querySelectorAll('.chipf').forEach((x, i) => x.classList.toggle('on', i === 0));
            filterPembelian();
        }

        document.querySelectorAll('#tabelPembelian tbody tr').forEach(r => r.addEventListener('click', () => {
            document.querySelectorAll('#tabelPembelian tbody tr').forEach(x => x.classList.remove('sel'));
            r.classList.add('sel');
        }));
    </script>
</body>

</html>