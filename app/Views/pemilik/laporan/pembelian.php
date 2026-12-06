<?php
$menuAktif = 'pemilik/laporan';
// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$rupiah          = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$namaPemilik     = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');
$daftarPembelian = $daftarPembelian ?? [];
$totalPembelian  = $totalPembelian ?? 0;
$totalFaktur     = $totalFaktur ?? count($daftarPembelian);
$totalBarangMasuk       = $totalBarangMasuk ?? 0;
$pembelianBelumSelesai  = $pembelianBelumSelesai ?? 0;
$daftarSupplier  = $daftarSupplier ?? [];
$pembelianTerpilih = $pembelianTerpilih ?? null;
$detailPembelian = $detailPembelian ?? [];

$fmt = static function ($n) {
    $n = (float) $n;
    return number_format($n, fmod($n, 1.0) == 0.0 ? 0 : 2, ',', '.');
};

// ---------- filter terpilih (dipertahankan setelah submit) ----------
$req = service('request');
$g = static function ($k) use ($req) {
    return (string) ($req->getGet($k) ?? '');
};
$fMulai    = $g('tanggal_mulai');
$fAkhir    = $g('tanggal_akhir');
$fSumber   = $g('sumber');
$fSupplier = $g('supplier');
$fBayar    = $g('status_pembayaran');
$idDetail  = $g('detail');

// URL ekspor mempertahankan seluruh filter yang sedang dipilih.
$parameterEkspor = $_GET ?? [];
unset($parameterEkspor['detail']);
$urlEksporCsv = site_url('pemilik/laporan/pembelian/csv') . (count($parameterEkspor) ? '?' . http_build_query($parameterEkspor) : '');
$urlCetakPdf = site_url('pemilik/laporan/pembelian/pdf') . (count($parameterEkspor) ? '?' . http_build_query($parameterEkspor) : '');


// ---------- turunan dari data nyata ----------
$perSumber   = [];   // sumber => ['total'=>, 'faktur'=>]
$perSupplier = [];   // supplier => total
$perPekan    = [];   // senin => [sumber => total]
$tanggalTerakhir = null;

foreach ($daftarPembelian as $row) {
    $sumber = trim((string) ($row['sumber_pembelian'] ?? '')) ?: 'Lainnya';
    $nilai  = (float) ($row['total_pembelian'] ?? 0);
    $sup    = trim((string) ($row['nama_supplier'] ?? '')) ?: '-';

    if (!isset($perSumber[$sumber])) $perSumber[$sumber] = ['total' => 0, 'faktur' => 0];
    $perSumber[$sumber]['total']  += $nilai;
    $perSumber[$sumber]['faktur'] += 1;
    $perSupplier[$sup] = ($perSupplier[$sup] ?? 0) + $nilai;

    if (!empty($row['tanggal_pembelian'])) {
        $ts = strtotime((string) $row['tanggal_pembelian']);
        if ($ts) {
            $senin = date('Y-m-d', strtotime('monday this week', $ts));
            $perPekan[$senin][$sumber] = ($perPekan[$senin][$sumber] ?? 0) + $nilai;
            if ($tanggalTerakhir === null || $ts > $tanggalTerakhir) $tanggalTerakhir = $ts;
        }
    }
}

uasort($perSumber, fn($a, $b) => $b['total'] <=> $a['total']);
arsort($perSupplier);
ksort($perPekan);
$perPekan = array_slice($perPekan, -6, null, true);

$warnaSumber = ['#30216f', '#f4d34f', '#d9772a', '#2f8f8a', '#a29589'];
$petaWarna = [];
$ix = 0;
foreach (array_keys($perSumber) as $s) {
    $petaWarna[$s] = $warnaSumber[min($ix, count($warnaSumber) - 1)];
    $ix++;
}

$jumlahTotalList = array_sum(array_column($perSumber, 'total'));
$maksPekan = 1;
foreach ($perPekan as $isi) {
    foreach ($isi as $v) $maksPekan = max($maksPekan, $v);
}
$rataPekan = count($perPekan) > 0 ? $jumlahTotalList / count($perPekan) : 0;
$supplierTerbesar = !empty($perSupplier) ? array_key_first($perSupplier) : null;


// pembantu tampilan
$tglWaktu = static function ($v) {
    if (empty($v)) return '-';
    $ts = strtotime((string) $v);
    if (!$ts) return esc((string) $v);
    $s = date('d M Y', $ts);
    if (strlen((string) $v) > 10 && date('H:i', $ts) !== '00:00') $s .= ' · ' . date('H:i', $ts) . ' WIB';
    return $s;
};
$kelasBayar = static function ($s) {
    $s = (string) $s;
    if ($s === 'Lunas') return 'good';
    if ($s === '' || $s === '-') return '';
    return stripos($s, 'belum') !== false || stripos($s, 'tempo') !== false ? 'bad' : 'warn';
};
$subtotalRincian = 0;
foreach ($detailPembelian as $d) $subtotalRincian += (float) ($d['subtotal'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pembelian | Grosir Bu Dewi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --purple: #30216f;
            --purple2: #4b3693;
            --yellow: #f4d34f;
            --ink: #30284b;
            --muted: #a29589;
            --line: #eee7df;
            --border: #e9dfd4;
            --green: #16a477;
            --red: #df5148;
            --cream: #fff8f1
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--ink);
            font-size: 13px
        }

        a {
            text-decoration: none;
            color: inherit
        }

        button,
        input,
        select {
            font: inherit
        }

        button {
            cursor: pointer
        }

        h1,
        h2,
        h3,
        h4 {
            font-family: 'Playfair Display', serif;
            color: #35256f
        }

        /* ===== SIDEBAR (sama dengan Utang Pelanggan) ===== */
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 260px;
            background: var(--purple);
            color: #fff;
            padding: 18px 12px;
            overflow-y: auto;
            z-index: 10;
            display: flex;
            flex-direction: column
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 2px 6px 18px;
            font-weight: 800;
            font-size: 13px;
            font-family: 'Playfair Display', serif
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: #fff;
            border-radius: 12px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            overflow: hidden
        }

        .brand-icon img {
            width: 88%;
            height: 88%;
            object-fit: contain;
            display: block
        }

        .brand small {
            display: block;
            font-family: 'DM Sans';
            font-size: 8px;
            color: var(--yellow);
            letter-spacing: 1px;
            margin-top: 3px
        }

        .brand .fa-angles-left {
            margin-left: auto;
            color: #a69acb;
            font-size: 11px
        }

        .menu-title {
            font-size: 8px;
            letter-spacing: 1.5px;
            color: #a69acb;
            font-weight: 800;
            padding: 10px 8px
        }

        .nav {
            display: grid;
            gap: 3px
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px;
            border-radius: 8px;
            font-size: 11px;
            color: #ddd6ef
        }

        .nav a i {
            width: 15px;
            text-align: center
        }

        .nav a:hover,
        .nav a.active {
            background: var(--yellow);
            color: var(--purple);
            font-weight: 800
        }

        .badge-menu {
            margin-left: auto;
            padding: 3px 7px;
            border-radius: 12px;
            font-size: 8px;
            color: #fff;
            font-weight: 700
        }

        .b-red {
            background: #db483d
        }

        .b-teal {
            background: #2f8f8a
        }

        .profile-sidebar {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #51458a
        }

        .profile-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px;
            border-radius: 8px;
            font-size: 11px;
            color: #ddd6ef
        }

        .profile-item .profile-photo {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            object-position: center;
            border: 2px solid var(--yellow);
            background: #fff;
            flex-shrink: 0;
            display: block
        }

        .profile-item .profile-info {
            min-width: 0;
            line-height: 1.4
        }

        .profile-item b {
            color: #fff
        }

        .profile-item small {
            color: #a69acb;
            font-size: 9px
        }

        .profile-item .logout-ico {
            margin-left: auto;
            color: #a69acb
        }

        .profile-item .logout-ico:hover {
            color: var(--yellow)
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

        .crumb a {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .crumb a:hover {
            color: var(--purple)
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
            gap: 12px
        }

        .search-top {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 290px;
            padding: 9px 14px;
            border: 1px solid var(--line);
            background: #faf9f7;
            border-radius: 8px;
            font-size: 10px;
            color: var(--muted)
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
            padding: 24px 26px 40px;
            max-width: 1600px;
            margin: auto
        }

        /* ===== HEAD ===== */
        .page-head {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap
        }

        h1 {
            font-size: 29px;
            margin-bottom: 6px
        }

        .subtitle {
            font-size: 11px;
            color: var(--muted);
            line-height: 1.7;
            max-width: 660px
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end
        }

        .btn {
            border: 0;
            border-radius: 8px;
            padding: 10px 14px;
            font-weight: 800;
            font-size: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap
        }

        .btn-primary {
            background: var(--purple);
            color: #fff
        }

        .btn-primary:hover {
            background: var(--purple2)
        }

        .btn-yellow {
            background: var(--yellow);
            color: var(--purple)
        }

        .btn-light {
            background: #f6efe6;
            color: var(--purple);
            border: 1px solid var(--border)
        }

        .btn-small {
            padding: 7px 11px;
            font-size: 9px
        }

        /* ===== FILTER ===== */
        .filters {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 18px;
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap
        }

        .fg {
            display: flex;
            flex-direction: column;
            gap: 7px;
            flex: 1;
            min-width: 140px
        }

        .fg.range {
            flex: 2;
            min-width: 280px
        }

        .fg label {
            font-size: 9px;
            font-weight: 800;
            color: #35256f;
            letter-spacing: .3px
        }

        .fg select,
        .fg input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: #fcf9f6;
            font-size: 11px;
            color: var(--ink);
            outline: none
        }

        .fg select:focus,
        .fg input:focus {
            border-color: var(--purple2)
        }

        .range-box {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .range-box span {
            font-size: 10px;
            font-weight: 800;
            color: var(--muted)
        }

        /* ===== STATISTIK ===== */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px
        }

        .stat {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            min-height: 150px
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px
        }

        .stat-label {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c;
            letter-spacing: .5px;
            text-transform: uppercase;
            line-height: 1.5
        }

        .stat-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: #fff1bd;
            color: #c99417;
            flex-shrink: 0
        }

        .stat:nth-child(2) .stat-icon {
            background: #eee8ff;
            color: var(--purple)
        }

        .stat:nth-child(3) .stat-icon {
            background: #ffe9d6;
            color: #d9772a
        }

        .stat:nth-child(4) .stat-icon {
            background: #ffe0dd;
            color: #c62828
        }

        .stat-value {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            font-weight: 700;
            color: #39266f;
            margin: 12px 0 8px;
            line-height: 1.25
        }

        .stat-value small {
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            color: #6d6179
        }

        .stat:nth-child(4) .stat-value {
            color: var(--red)
        }

        .stat-desc {
            font-size: 10px;
            color: #766957;
            line-height: 1.6;
            margin-top: auto
        }

        /* ===== GRAFIK + CATATAN ===== */
        .split {
            display: grid;
            grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
            gap: 16px;
            margin-bottom: 18px
        }

        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            min-width: 0
        }

        .panel h2 {
            font-size: 21px;
            margin-bottom: 4px
        }

        .panel .sub {
            font-size: 10px;
            color: var(--muted);
            line-height: 1.6
        }

        .chart {
            height: 210px;
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            gap: 14px;
            border-bottom: 1px solid #e9dfd7;
            margin: 26px 4px 0;
            padding: 0 8px;
            background: repeating-linear-gradient(to top, transparent 0, transparent 51px, #f3ede6 51px, #f3ede6 52px)
        }

        .grp {
            flex: 1;
            height: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 5px;
            position: relative
        }

        .grp i {
            display: block;
            width: 22px;
            max-width: 30%;
            border-radius: 5px 5px 0 0;
            min-height: 3px
        }

        .xlab {
            display: flex;
            justify-content: space-around;
            gap: 14px;
            padding: 8px 12px 0;
            font-size: 9px;
            font-weight: 800;
            color: #6d6179
        }

        .xlab span {
            flex: 1;
            text-align: center
        }

        .chart-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--line);
            font-size: 10px;
            font-weight: 800
        }

        .legend {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            color: #5c4d3c
        }

        .legend i {
            display: inline-block;
            width: 11px;
            height: 11px;
            border-radius: 3px;
            margin-right: 7px
        }

        .chart-foot .avg {
            color: var(--purple)
        }

        .note-dark {
            background: linear-gradient(160deg, #30216f, #3a2a82);
            border-radius: 14px;
            padding: 22px;
            color: #fff;
            display: flex;
            flex-direction: column
        }

        .note-dark .eyebrow {
            font-size: 9px;
            font-weight: 800;
            color: var(--yellow);
            letter-spacing: .6px;
            display: flex;
            justify-content: space-between
        }

        .note-dark h3 {
            color: #fff;
            font-size: 22px;
            margin: 10px 0 8px
        }

        .note-dark p {
            font-size: 10px;
            color: #d7cef7;
            line-height: 1.8;
            margin-bottom: 14px
        }

        .kv {
            background: #ffffff14;
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
            font-size: 10px
        }

        .kv span:first-child {
            color: #d7cef7
        }

        .kv b {
            color: var(--yellow);
            text-align: right;
            font-size: 10px
        }

        .note-foot {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #ffffff22;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            font-weight: 800;
            color: #d7cef7
        }

        /* ===== TABEL ===== */
        .list-panel {
            background: #fbf6ef;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 18px
        }

        .list-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 14px
        }

        .list-head h2 {
            font-size: 21px
        }

        .list-head p {
            font-size: 10px;
            color: var(--muted);
            margin-top: 4px
        }

        .list-head .cnt {
            font-size: 9px;
            font-weight: 800;
            color: #5c4d3c
        }

        .table-wrap {
            overflow-x: auto;
            border-radius: 11px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px
        }

        thead {
            background: #f3e9dd
        }

        th {
            text-align: left;
            padding: 13px 12px;
            font-size: 9px;
            color: #78695b;
            text-transform: uppercase;
            letter-spacing: .4px
        }

        th.r,
        td.r {
            text-align: right
        }

        td {
            padding: 15px 12px;
            border-top: 1px solid #f0e6da;
            font-size: 10px;
            color: #685f70;
            vertical-align: middle;
            background: #fff
        }

        tbody tr:hover td {
            background: #fffaf4
        }

        tr.selected td {
            background: #fff6d6
        }

        .nofak {
            font-weight: 800;
            color: #35256f;
            font-size: 11px
        }

        .sup {
            font-weight: 800;
            color: #35256f;
            font-size: 11px
        }

        .money {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 13px;
            color: #35256f
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
            background: #e6e0fb;
            color: var(--purple);
            white-space: nowrap
        }

        .badge.good {
            background: #fff0b7;
            color: #6e540c
        }

        .badge.warn {
            background: #f3efe9;
            color: #5c4d3c
        }

        .badge.bad {
            background: #ffe0dd;
            color: #c33737
        }

        .badge.src2 {
            background: #ffe3cc;
            color: #a1561a
        }

        .empty {
            text-align: center;
            color: var(--muted);
            padding: 36px 15px
        }

        .table-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 14px;
            font-size: 10px;
            color: #766957;
            font-weight: 700;
            flex-wrap: wrap
        }

        .pager {
            display: flex;
            gap: 5px;
            align-items: center
        }

        .pager button {
            min-width: 30px;
            height: 30px;
            padding: 0 10px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--purple);
            border-radius: 7px;
            font-size: 10px;
            font-weight: 700
        }

        .pager button.active {
            background: var(--purple);
            color: #fff;
            border-color: var(--purple)
        }

        .pager button:disabled {
            color: #c9c0b8;
            cursor: default
        }

        /* ===== PRATINJAU FAKTUR ===== */
        .preview {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 18px
        }

        .pv-head {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            align-items: flex-start
        }

        .pv-head .eyebrow {
            font-size: 9px;
            font-weight: 800;
            color: #a27a1b;
            letter-spacing: .6px;
            display: flex;
            gap: 8px;
            align-items: center
        }

        .pv-head h2 {
            font-size: 26px;
            margin: 6px 0
        }

        .pv-head p {
            font-size: 10px;
            color: #766957;
            line-height: 1.8
        }

        .pv-head p b {
            color: #35256f
        }

        .sect {
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 800;
            color: #35256f;
            margin: 22px 0 12px
        }

        .pv-bottom {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-top: 20px
        }

        .box {
            background: #fbf1e6;
            border-radius: 12px;
            padding: 18px;
            font-size: 10px;
            color: #766957;
            line-height: 1.8
        }

        .box h4 {
            font-family: 'DM Sans', sans-serif;
            font-size: 10px;
            font-weight: 800;
            color: #35256f;
            letter-spacing: .4px;
            margin-bottom: 8px
        }

        .tot {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 5px 0
        }

        .tot.big {
            border-top: 1px solid #e6d9c6;
            margin-top: 8px;
            padding-top: 12px;
            color: #35256f;
            font-weight: 800;
            font-size: 13px;
            align-items: center
        }

        .tot.big b {
            font-family: 'Playfair Display', serif;
            font-size: 20px
        }

        .hint-panel {
            background: #fff;
            border: 1px dashed var(--border);
            border-radius: 14px;
            padding: 24px;
            text-align: center;
            color: var(--muted);
            font-size: 11px;
            margin-bottom: 18px;
            line-height: 1.7
        }

        .footer-link {
            margin-top: 6px
        }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats {
                grid-template-columns: repeat(2, 1fr)
            }

            .split,
            .pv-bottom {
                grid-template-columns: 1fr
            }
        }

        @media(max-width:900px) {
            .sidebar {
                width: 210px
            }

            .main {
                margin-left: 210px
            }

            .search-top {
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

            .topbar {
                height: auto;
                padding: 12px;
                flex-wrap: wrap;
                gap: 10px
            }

            .stats {
                grid-template-columns: 1fr
            }

            .page-head {
                display: block
            }

            .actions {
                margin-top: 12px;
                justify-content: flex-start
            }

            .content {
                padding: 16px 11px
            }
        }

        @media print {

            .sidebar,
            .topbar,
            .no-print {
                display: none !important
            }

            .main {
                margin: 0
            }

            body {
                background: #fff
            }

            .split,
            .pv-bottom {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body>

<?php echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]); ?>

    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="<?= site_url('pemilik/laporan') ?>">Laporan</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Laporan Pembelian</b>
            </div>
            <div class="topbar-right">
                <div class="search-top"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari produk, transaksi, pelanggan...</div>
                <div class="bell"><i class="fa-regular fa-bell"></i></div>
                <div class="who">
                    <img src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>" alt="Bu Dewi" onerror="this.style.visibility='hidden'">
                    <div><b>Bu Dewi</b><small>Pemilik</small></div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
            </div>
        </header>

        <div class="content">

            <!-- ===== JUDUL ===== -->
            <div class="page-head">
                <div>
                    <h1>Laporan Pembelian</h1>
                    <div class="subtitle">
                        Pantau pengeluaran persediaan, histori kulakan barang ke supplier resmi dan pembelian di pasar induk,
                        serta status penerimaan fisik barang.
                    </div>
                </div>
                <div class="actions no-print">
                    <a class="btn btn-light" href="<?= esc($urlEksporCsv, 'attr') ?>"><i class="fa-solid fa-file-csv"></i> Ekspor CSV</a>
                    <a class="btn btn-light" href="<?= esc($urlCetakPdf, 'attr') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> Cetak Laporan</a>
                </div>
            </div>

            <!-- ===== FILTER ===== -->
            <form class="filters no-print" method="get" action="<?= current_url() ?>">
                <div class="fg range">
                    <label>RENTANG TANGGAL</label>
                    <div class="range-box">
                        <input type="date" name="tanggal_mulai" value="<?= esc($fMulai) ?>">
                        <span>s/d</span>
                        <input type="date" name="tanggal_akhir" value="<?= esc($fAkhir) ?>">
                    </div>
                </div>

                <div class="fg">
                    <label>SUMBER PEMBELIAN</label>
                    <select name="sumber">
                        <option value="">Semua Sumber</option>
                        <option value="Distributor Resmi" <?= $fSumber === 'Distributor Resmi' ? 'selected' : '' ?>>Distributor Resmi</option>
                        <option value="Pasar Induk" <?= $fSumber === 'Pasar Induk' ? 'selected' : '' ?>>Pasar Induk</option>
                    </select>
                </div>

                <div class="fg">
                    <label>NAMA SUPPLIER</label>
                    <select name="supplier">
                        <option value="">Semua Supplier</option>
                        <?php foreach ($daftarSupplier as $supplier): ?>
                            <?php $ids = (string) ($supplier['id_supplier'] ?? ''); ?>
                            <option value="<?= esc($ids, 'attr') ?>" <?= $fSupplier !== '' && $fSupplier === $ids ? 'selected' : '' ?>><?= esc($supplier['nama_supplier'] ?? '-') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fg">
                    <label>STATUS PEMBAYARAN</label>
                    <select name="status_pembayaran">
                        <option value="">Semua Status</option>
                        <option value="Lunas" <?= $fBayar === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="Belum Lunas" <?= $fBayar === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                        <option value="Tempo" <?= $fBayar === 'Tempo' ? 'selected' : '' ?>>Tempo</option>
                    </select>
                </div>

                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Terapkan Filter</button>
                <a class="btn btn-light" href="<?= site_url('pemilik/laporan/pembelian') ?>" title="Reset Filter"><i class="fa-solid fa-rotate"></i></a>
            </form>

            <!-- ===== STATISTIK ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Total Nilai Pembelian</span>
                        <span class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></span>
                    </div>
                    <div class="stat-value"><?= $rupiah($totalPembelian) ?></div>
                    <div class="stat-desc">Akumulasi biaya kulakan</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Faktur Pembelian</span>
                        <span class="stat-icon"><i class="fa-solid fa-file-invoice"></i></span>
                    </div>
                    <div class="stat-value"><?= number_format((int) $totalFaktur, 0, ',', '.') ?> <small>Faktur</small></div>
                    <div class="stat-desc">
                        <?php if (!empty($perSumber)): ?>
                            <?php
                            $ket = [];
                            foreach ($perSumber as $nm => $v) $ket[] = number_format($v['faktur'], 0, ',', '.') . ' ' . esc($nm);
                            echo implode(' · ', $ket);
                            ?>
                        <?php else: ?>
                            Jumlah transaksi pembelian
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Total Barang Masuk</span>
                        <span class="stat-icon"><i class="fa-solid fa-dolly"></i></span>
                    </div>
                    <div class="stat-value"><?= number_format((float) $totalBarangMasuk, 0, ',', '.') ?> <small>Unit</small></div>
                    <div class="stat-desc">Barang yang tercatat masuk</div>
                </div>

                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Pembelian Belum Selesai</span>
                        <span class="stat-icon"><i class="fa-solid fa-clipboard-question"></i></span>
                    </div>
                    <div class="stat-value"><?= number_format((int) $pembelianBelumSelesai, 0, ',', '.') ?> <small style="color:#6d6179">Pesanan</small></div>
                    <div class="stat-desc">Perlu pemeriksaan lebih lanjut</div>
                </div>
            </section>

            <!-- ===== GRAFIK + CATATAN ===== -->
            <section class="split">
                <div class="panel">
                    <h2>Grafik Pengeluaran Kulakan</h2>
                    <div class="sub">Komparasi nilai belanja per sumber pembelian, dikelompokkan per pekan dari faktur yang tampil.</div>

                    <?php if (!empty($perPekan)): ?>
                        <div class="chart">
                            <?php foreach ($perPekan as $senin => $isi): ?>
                                <div class="grp">
                                    <?php foreach ($perSumber as $nm => $v): ?>
                                        <?php $nilai = (float) ($isi[$nm] ?? 0); ?>
                                        <i style="height:<?= max(1, ($nilai / $maksPekan) * 100) ?>%;background:<?= $petaWarna[$nm] ?>" title="<?= esc($nm) ?>: <?= $rupiah($nilai) ?>"></i>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="xlab">
                            <?php foreach ($perPekan as $senin => $isi): ?>
                                <span><?= date('d M', strtotime($senin)) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="chart-foot">
                            <div class="legend">
                                <?php foreach ($perSumber as $nm => $v): ?>
                                    <?php $pc = $jumlahTotalList > 0 ? round(($v['total'] / $jumlahTotalList) * 100) : 0; ?>
                                    <span><i style="background:<?= $petaWarna[$nm] ?>"></i><?= esc($nm) ?> (<?= $pc ?>%)</span>
                                <?php endforeach; ?>
                            </div>
                            <span class="avg">Rata-rata: <?= $rupiah($rataPekan) ?> / Pekan</span>
                        </div>
                    <?php else: ?>
                        <div class="empty">Belum ada data pembelian untuk digrafikkan.</div>
                    <?php endif; ?>
                </div>

                <div class="note-dark">
                    <span class="eyebrow">CATATAN KASIR & GUDANG <i class="fa-regular fa-lightbulb"></i></span>
                    <h3>Pemeriksaan Penerimaan</h3>
                    <p>Pastikan setiap pembelian telah diperiksa kondisi fisik barang, jumlah yang diterima, dan kesesuaian faktur supplier sebelum data dianggap selesai.</p>

                    <?php if ($supplierTerbesar !== null): ?>
                        <div class="kv"><span>Supplier Nilai Terbesar</span><b><?= esc($supplierTerbesar) ?></b></div>
                    <?php endif; ?>
                    <?php if ($tanggalTerakhir !== null): ?>
                        <div class="kv"><span>Faktur Terakhir</span><b><?= date('d M Y', $tanggalTerakhir) ?></b></div>
                    <?php endif; ?>

                    <div class="note-foot">
                        <span>Pembelian Belum Selesai:</span>
                        <span><?= number_format((int) $pembelianBelumSelesai, 0, ',', '.') ?> Pesanan</span>
                    </div>
                </div>
            </section>

            <!-- ===== HISTORI FAKTUR ===== -->
            <section class="list-panel">
                <div class="list-head">
                    <div>
                        <h2>Histori Faktur Pembelian (Kulakan)</h2>
                        <p>Daftar transaksi penerimaan barang dan status pembayaran gudang.</p>
                    </div>
                    <span class="cnt" id="cntInfo">Menampilkan <?= count($daftarPembelian) ?> transaksi</span>
                </div>

                <div class="table-wrap">
                    <table id="tabelPembelian">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Faktur / PO</th>
                                <th>Tanggal Pembelian</th>
                                <th>Nama Supplier</th>
                                <th>Sumber</th>
                                <th>Jumlah Item</th>
                                <th class="r">Total Pembelian</th>
                                <th>Penerimaan</th>
                                <th>Pembayaran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="isiPembelian">
                            <?php if (!empty($daftarPembelian)): ?>
                                <?php foreach ($daftarPembelian as $i => $row): ?>
                                    <?php
                                    $dipilih = $idDetail !== '' && (string) ($row['id_pembelian'] ?? '') === $idDetail;
                                    $sumberRow = (string) ($row['sumber_pembelian'] ?? '-');
                                    $penerimaan = (string) ($row['status_penerimaan'] ?? 'Belum Diverifikasi');
                                    $pembayaran = (string) ($row['status_pembayaran'] ?? '-');
                                    ?>
                                    <tr class="fak-row <?= $dipilih ? 'selected' : '' ?>">
                                        <td><?= $i + 1 ?></td>
                                        <td><span class="nofak"><?= esc($row['no_faktur'] ?? '-') ?></span></td>
                                        <td><?= $tglWaktu($row['tanggal_pembelian'] ?? null) ?></td>
                                        <td><span class="sup"><?= esc($row['nama_supplier'] ?? '-') ?></span></td>
                                        <td><span class="badge <?= isset($perSumber[$sumberRow]) && array_key_first($perSumber) !== $sumberRow ? 'src2' : '' ?>"><?= esc($sumberRow) ?></span></td>
                                        <td><?= number_format((float) ($row['jumlah_item'] ?? 0), 0, ',', '.') ?></td>
                                        <td class="r"><span class="money"><?= $rupiah($row['total_pembelian'] ?? 0) ?></span></td>
                                        <td><span class="badge <?= $penerimaan === 'Diterima Lengkap' ? 'good' : 'warn' ?>"><?= esc($penerimaan) ?></span></td>
                                        <td><span class="badge <?= $kelasBayar($pembayaran) ?>"><?= esc($pembayaran) ?></span></td>
                                        <td>
                                            <?php if (!empty($row['id_pembelian'])): ?>
                                                <a class="btn btn-light btn-small no-print" href="<?= site_url('pemilik/laporan/pembelian?detail=' . $row['id_pembelian']) ?>#pratinjau"><i class="fa-solid fa-eye"></i> Detail</a>
                                            <?php else: ?>-<?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10">
                                        <div class="empty"><i class="fa-solid fa-box-open" style="font-size:30px"></i>
                                            <p style="margin-top:8px">Belum ada data pembelian untuk ditampilkan.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="infoHalaman">Menampilkan <?= count($daftarPembelian) ?> faktur pembelian</div>
                    <div class="pager no-print" id="pager"></div>
                </div>
            </section>

            <!-- ===== PRATINJAU FAKTUR AKTIF ===== -->
            <?php if (!empty($pembelianTerpilih)): ?>
                <section class="preview" id="pratinjau">
                    <div class="pv-head">
                        <div>
                            <span class="eyebrow">PRATINJAU FAKTUR AKTIF <span class="badge good">Faktur Terpilih</span></span>
                            <h2><?= esc($pembelianTerpilih['no_faktur'] ?? '-') ?></h2>
                            <p>
                                Supplier: <b><?= esc($pembelianTerpilih['nama_supplier'] ?? '-') ?></b>
                                (<?= esc($pembelianTerpilih['sumber_pembelian'] ?? '-') ?>)
                                • Tanggal: <b><?= $tglWaktu($pembelianTerpilih['tanggal_pembelian'] ?? null) ?></b><br>
                                Status Pembayaran: <b><?= esc($pembelianTerpilih['status_pembayaran'] ?? '-') ?></b>
                            </p>
                        </div>
                        <div class="no-print" style="display:flex;gap:8px;flex-wrap:wrap">
                            <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Bukti</button>
                            <a class="btn btn-light" href="<?= site_url('pemilik/laporan/pembelian') ?>"><i class="fa-solid fa-xmark"></i> Tutup</a>
                        </div>
                    </div>

                    <h3 class="sect">Rincian Barang Dibeli</h3>
                    <div class="table-wrap">
                        <table style="min-width:720px">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Produk</th>
                                    <th>Kuantitas</th>
                                    <th class="r">Harga Beli</th>
                                    <th class="r">Subtotal</th>
                                    <th>Kondisi Barang</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detailPembelian as $i => $d): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td><span class="sup"><?= esc($d['nama_barang'] ?? '-') ?></span></td>
                                        <td><b style="color:var(--purple)"><?= $fmt($d['jumlah'] ?? 0) ?></b></td>
                                        <td class="r"><?= $rupiah($d['harga_beli'] ?? 0) ?></td>
                                        <td class="r"><b style="color:#35256f"><?= $rupiah($d['subtotal'] ?? 0) ?></b></td>
                                        <td><span class="badge good"><?= esc($d['kondisi_barang'] ?? '-') ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($detailPembelian)): ?>
                                    <tr>
                                        <td colspan="6" class="empty">Rincian barang belum tersedia.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="pv-bottom">
                        <div class="box">
                            <h4><i class="fa-regular fa-note-sticky"></i> CATATAN</h4>
                            <?= esc($pembelianTerpilih['catatan'] ?? '-') ?: '-' ?>
                        </div>
                        <div class="box">
                            <?php if (!empty($detailPembelian)): ?>
                                <div class="tot"><span>Subtotal Rincian Barang</span><span><?= $rupiah($subtotalRincian) ?></span></div>
                            <?php endif; ?>
                            <div class="tot big"><span>Total Faktur</span><b><?= $rupiah($pembelianTerpilih['total_pembelian'] ?? 0) ?></b></div>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <div class="hint-panel no-print">
                    <i class="fa-regular fa-file-lines" style="font-size:22px"></i>
                    <p style="margin-top:8px">Klik <b>Detail</b> pada salah satu faktur di atas untuk melihat pratinjau dan rincian barang yang dibeli.</p>
                </div>
            <?php endif; ?>

            <a class="btn btn-light no-print footer-link" href="<?= site_url('pemilik/laporan') ?>"><i class="fa-solid fa-arrow-left"></i> Kembali ke Laporan Bisnis</a>
        </div>
    </main>

    <script>
        // ===== PAGINASI TABEL (sisi browser, dari data yang sama) =====
        const rowsAll = Array.from(document.querySelectorAll('.fak-row'));
        const pager = document.getElementById('pager');
        const info = document.getElementById('infoHalaman');
        let halaman = 1;
        let perHalaman = 6;

        // buka halaman yang memuat faktur terpilih
        const idxTerpilih = rowsAll.findIndex(r => r.classList.contains('selected'));
        if (idxTerpilih >= 0) halaman = Math.floor(idxTerpilih / perHalaman) + 1;

        function terapkan() {
            const jumlah = rowsAll.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rowsAll.forEach((r, i) => r.style.display = (i >= awal && i < akhir) ? '' : 'none');

            if (info && jumlah > 0) {
                info.innerHTML = 'Menampilkan <b>' + (awal + 1) + ' – ' + akhir + '</b> dari <b>' + jumlah + '</b> faktur pembelian';
            }

            if (!pager) return;
            pager.innerHTML = '';
            if (totalHal <= 1) return;
            const tombol = (label, hal, aktif, mati) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = label;
                if (aktif) b.classList.add('active');
                if (mati) b.disabled = true;
                b.addEventListener('click', () => {
                    halaman = hal;
                    terapkan();
                });
                pager.appendChild(b);
            };
            tombol('‹', halaman - 1, false, halaman === 1);
            for (let i = 1; i <= totalHal; i++) tombol(String(i), i, i === halaman, false);
            tombol('›', halaman + 1, false, halaman === totalHal);
        }

        if (rowsAll.length) {
            window.addEventListener('beforeprint', () => {
                perHalaman = 100000;
                terapkan();
            });
            window.addEventListener('afterprint', () => {
                perHalaman = 6;
                terapkan();
            });
            terapkan();
        }

        // ===== EKSPOR CSV (semua baris) =====
        function exportPembelian() {
            const table = document.getElementById('tabelPembelian');
            const rows = Array.from(table.querySelectorAll('tr')).map(tr =>
                Array.from(tr.querySelectorAll('th,td')).slice(0, 9)
                .map(td => '"' + td.textContent.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"').join(','));
            const blob = new Blob(['\uFEFF' + rows.join('\n')], {
                type: 'text/csv;charset=utf-8;'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'laporan-pembelian.csv';
            link.click();
            URL.revokeObjectURL(link.href);
        }

        <?php if (!empty($pembelianTerpilih)): ?>
            document.getElementById('pratinjau').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        <?php endif; ?>
    </script>
</body>

</html>