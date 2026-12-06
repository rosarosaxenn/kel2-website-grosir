<?php
// =====================================================
// DATA DARI CONTROLLER (variabel tidak diubah)
// $ringkasan, $pesanan, $pesananAktif, $detailPesanan, $statusFilter, $keyword
// =====================================================
$ringkasan      = $ringkasan ?? [];
$pesanan        = $pesanan ?? [];
$pesananAktif   = $pesananAktif ?? null;
$detailPesanan  = $detailPesanan ?? [];
$statusFilter   = $statusFilter ?? '';
$keyword        = $keyword ?? '';

$rupiah = static function ($angka) {
    return 'Rp ' . number_format((float) ($angka ?? 0), 0, ',', '.');
};

// Tanggal lengkap dan jam, misal: 18 Mei 2026, 14:20 WIB
$tanggal = static function ($value) {
    return $value ? date('d M Y, H:i', strtotime($value)) . ' WIB' : '-';
};

$esc = static function ($value) {
    return esc((string) (($value === null || $value === '') ? '-' : $value));
};

// Angka jumlah: buang nol di belakang koma (2,00 menjadi 2)
$qty = static function ($angka) {
    return rtrim(rtrim(number_format((float) $angka, 2, ',', '.'), '0'), ',');
};

// Kelas warna badge status
$statusClass = static function ($status) {
    $status = strtolower((string) $status);
    if (str_contains($status, 'menunggu')) return 'waiting';
    if (str_contains($status, 'proses'))   return 'process';
    if (str_contains($status, 'siap'))     return 'ready';
    if (str_contains($status, 'selesai'))  return 'done';
    if (str_contains($status, 'batal'))    return 'cancel';
    return 'waiting';
};

// Inisial pelanggan untuk avatar bulat
$inisial = static function ($nama) {
    $kata = preg_split('/\s+/', trim((string) $nama));
    $awalan = ['ibu', 'bu', 'bapak', 'pak', 'mas', 'mbak', 'h.', 'hj.', 'haji', 'hajjah', 'toko', 'warung'];
    $f = array_values(array_filter($kata, fn($k) => !in_array(mb_strtolower($k), $awalan, true)));
    if (empty($f)) $f = $kata;
    $i = mb_substr($f[0] ?? '', 0, 1);
    if (isset($f[1])) $i .= mb_substr($f[1], 0, 1);
    return mb_strtoupper($i ?: '?');
};

// Normalisasi nomor HP menjadi format wa.me (62...)
$nomorWa = static function ($hp) {
    $n = preg_replace('/\D/', '', (string) $hp);
    if ($n !== '' && $n[0] === '0') $n = '62' . substr($n, 1);
    elseif ($n !== '' && $n[0] === '8') $n = '62' . $n;
    return $n;
};

$selectedId   = $pesananAktif['id_pesanan'] ?? null;
$namaPemilik  = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

// Angka ringkasan (kartu atas dan badge sidebar)
$nBaru     = (int) ($ringkasan['baru'] ?? 0);
$nMenunggu = (int) ($ringkasan['menunggu'] ?? 0);
$nProses   = (int) ($ringkasan['proses'] ?? 0);
$nSiap     = (int) ($ringkasan['siap'] ?? 0);

// ---------- menu sidebar (sama dengan halaman Utang Pelanggan) ----------
// Badge hanya muncul bila ada data nyata dari controller
$menu = [
    ['Dashboard', 'fa-table-cells-large', 'pemilik/dashboard', '', ''],
    ['Data Produk', 'fa-box', 'pemilik/produk', '', ''],
    ['Kategori Barang', 'fa-tags', 'pemilik/kategori', '', ''],
    ['Persediaan', 'fa-warehouse', 'pemilik/persediaan', '', ''],
    ['Pembelian', 'fa-cart-shopping', 'pemilik/pembelian', '', ''],
    ['Penjualan', 'fa-receipt', 'pemilik/penjualan', '', ''],
    ['Data Pelanggan', 'fa-users', 'pemilik/pelanggan', '', ''],
    ['Data Supplier', 'fa-truck', 'pemilik/supplier', '', ''],
    ['Utang Pelanggan', 'fa-file-invoice-dollar', 'pemilik/utang-pelanggan', '', ''],
    ['Pesanan Online', 'fa-bag-shopping', 'pemilik/pesanan-online', $nMenunggu > 0 ? $nMenunggu . ' Baru' : '', 'b-red'],
    ['Pesanan WhatsApp', 'fa-comment-dots', 'pemilik/pesanan-whatsapp', '', 'b-teal'],
    ['Barang Rusak & Kadaluwarsa', 'fa-triangle-exclamation', 'pemilik/barang-rusak', '', ''],
    ['Retur Barang', 'fa-rotate-left', 'pemilik/retur', '', ''],
    ['Stok Opname', 'fa-clipboard-check', 'pemilik/stok-opname', '', ''],
    ['Laporan Bisnis', 'fa-chart-column', 'pemilik/laporan', '', '']
];
$menuAktif = 'pemilik/pesanan-online';

// URL tab filter status (mempertahankan kata kunci pencarian)
$tabUrl = static function ($status) use ($keyword) {
    $q = array_filter(['q' => $keyword, 'status' => $status], fn($v) => $v !== '' && $v !== null);
    return site_url('pemilik/pesanan-online') . ($q ? '?' . http_build_query($q) : '');
};

// Pesanan Menunggu Konfirmasi pertama, dipakai tombol "Buka Antrean"
$antreanPertama = null;
foreach ($pesanan as $p) {
    if (($p['status_pesanan'] ?? '') === 'Menunggu Konfirmasi') { $antreanPertama = $p; break; }
}

// Data pesanan aktif untuk panel detail
$waAktif = null;
$itemKurang = [];
$totalItemAktif = 0;
if ($pesananAktif) {
    $nomorAktif = $nomorWa($pesananAktif['no_hp'] ?? '');
    $waAktif = $nomorAktif !== '' ? [
        'nomor' => $nomorAktif,
        'pesan' => 'Halo ' . ($pesananAktif['nama_pelanggan'] ?? '') . ', pesanan ' . ($pesananAktif['kode_pesanan'] ?? '') .
            ' dari Grosir Bu Dewi saat ini berstatus ' . ($pesananAktif['status_pesanan'] ?? '') . '. Terima kasih.',
    ] : null;

    // Barang yang stok fisiknya kurang dari jumlah dipesan
    foreach ($detailPesanan as $it) {
        $totalItemAktif += (float) $it['jumlah'];
        if ((float) $it['stok_tersedia'] < (float) $it['jumlah']) $itemKurang[] = $it;
    }
}

// Posisi alur pesanan (1 sampai 4) berdasarkan status nyata
$posisiAlur = 0;
if ($pesananAktif) {
    switch ($pesananAktif['status_pesanan'] ?? '') {
        case 'Menunggu Konfirmasi': $posisiAlur = 2; break;
        case 'Sedang Diproses':     $posisiAlur = 3; break;
        case 'Siap Diambil':        $posisiAlur = 4; break;
        case 'Selesai':             $posisiAlur = 5; break; // semua langkah selesai
        default:                    $posisiAlur = 0;        // dibatalkan
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Online | Grosir Bu Dewi</title>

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
            --cream: #f6f3ee
        }

        * { margin: 0; padding: 0; box-sizing: border-box }
        html { scroll-behavior: smooth }
        body { font-family: 'DM Sans', sans-serif; background: var(--cream); color: var(--ink); font-size: 13px }
        a { text-decoration: none; color: inherit }
        button, input, select, textarea { font: inherit }
        button { cursor: pointer }
        h1, h2, h3, h4 { font-family: 'Playfair Display', serif; color: #35256f }

        /* ===== SIDEBAR (sama dengan halaman Utang Pelanggan) ===== */
        .sidebar { position: fixed; inset: 0 auto 0 0; width: 260px; background: var(--purple); color: #fff; padding: 18px 12px; overflow-y: auto; z-index: 10; display: flex; flex-direction: column }
        .brand { display: flex; align-items: center; gap: 10px; padding: 2px 6px 18px; font-weight: 800; font-size: 13px; font-family: 'Playfair Display', serif }
        .brand-icon { width: 48px; height: 48px; background: #fff; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; overflow: hidden }
        .brand-icon img { width: 88%; height: 88%; object-fit: contain; display: block }
        .brand small { display: block; font-family: 'DM Sans'; font-size: 8px; color: var(--yellow); letter-spacing: 1px; margin-top: 3px }
        .brand .fa-angles-left { margin-left: auto; color: #a69acb; font-size: 11px }
        .menu-title { font-size: 8px; letter-spacing: 1.5px; color: #a69acb; font-weight: 800; padding: 10px 8px }
        .nav { display: grid; gap: 3px }
        .nav a { display: flex; align-items: center; gap: 11px; padding: 10px; border-radius: 8px; font-size: 11px; color: #ddd6ef }
        .nav a i { width: 15px; text-align: center }
        .nav a:hover, .nav a.active { background: var(--yellow); color: var(--purple); font-weight: 800 }
        .badge-menu { margin-left: auto; padding: 3px 7px; border-radius: 12px; font-size: 8px; color: #fff; font-weight: 700 }
        .b-red { background: #db483d }
        .b-teal { background: #2f8f8a }
        .profile-sidebar { margin-top: auto; padding-top: 12px; border-top: 1px solid #51458a }
        .profile-item { display: flex; align-items: center; gap: 11px; padding: 10px; border-radius: 8px; font-size: 11px; color: #ddd6ef }
        .profile-item .profile-photo { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; object-position: center; border: 2px solid var(--yellow); background: #fff; flex-shrink: 0; display: block }
        .profile-item .profile-info { min-width: 0; line-height: 1.4 }
        .profile-item b { color: #fff }
        .profile-item small { color: #a69acb; font-size: 9px }
        .profile-item .logout-ico { margin-left: auto; color: #a69acb }
        .profile-item .logout-ico:hover { color: var(--yellow) }

        /* ===== TOPBAR ===== */
        .main { margin-left: 260px; min-height: 100vh }
        .topbar { height: 62px; background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 24px; border-bottom: 1px solid var(--line); font-size: 11px }
        .crumb { display: flex; align-items: center; gap: 9px; color: #7a6f86 }
        .crumb a { display: flex; align-items: center; gap: 8px; color: #a29589 }
        .crumb a:hover { color: var(--purple) }
        .crumb b { color: var(--purple) }
        .crumb .fa-chevron-right { font-size: 8px; color: #b9aebd }
        .topbar-right { display: flex; align-items: center; gap: 12px }
        .search { display: flex; align-items: center; gap: 8px; width: 290px; padding: 9px 14px; border: 1px solid var(--line); background: #faf9f7; border-radius: 8px; font-size: 10px; color: var(--muted) }
        .bell { position: relative; color: #7a6f86; padding: 0 6px }
        .dot-r { position: absolute; top: -3px; right: 3px; width: 7px; height: 7px; background: var(--red); border-radius: 50% }
        .who { display: flex; align-items: center; gap: 10px; padding-left: 16px; border-left: 1px solid var(--line) }
        .who img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid var(--line) }
        .who b { display: block; color: var(--purple); font-size: 11px }
        .who small { color: var(--muted); font-size: 9px }
        .who .fa-chevron-down { font-size: 9px; color: #b9aebd }

        .content { padding: 24px 26px 40px; max-width: 1600px; margin: auto }

        /* ===== JUDUL HALAMAN ===== */
        .page-head { display: flex; justify-content: space-between; gap: 16px; align-items: center; margin-bottom: 20px }
        .page-head > div:first-child { flex: 1 1 auto; min-width: 0 }
        .page-head .actions { flex: 0 0 auto; display: flex; flex-wrap: nowrap; align-items: center; justify-content: flex-end; gap: 8px }
        .page-head .actions .btn { flex: 0 0 auto }
        h1 { font-size: 29px; margin-bottom: 6px }
        .subtitle { font-size: 11px; color: var(--muted); line-height: 1.7; max-width: 560px }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end }
        .btn { border: 0; border-radius: 8px; padding: 10px 14px; font-weight: 800; font-size: 10px; display: inline-flex; align-items: center; justify-content: center; gap: 7px; white-space: nowrap }
        .btn-primary { background: var(--purple); color: #fff }
        .btn-primary:hover { background: var(--purple2) }
        .btn-yellow { background: var(--yellow); color: var(--purple) }
        .btn-light { background: #fff; color: var(--purple); border: 1px solid var(--border) }
        .btn-green { background: #25d366; color: #fff }
        .btn-red { background: #ffe2df; color: #c43b36 }
        .btn-small { padding: 8px 11px; font-size: 9px }
        .btn:hover { filter: brightness(.97) }

        .alert { padding: 12px 15px; border-radius: 9px; margin-bottom: 14px; font-size: 11px }
        .alert-success { background: #e7f7ee; color: #16734e }
        .alert-error { background: #fff0ef; color: #c43b3b }

        /* ===== KARTU RINGKASAN ===== */
        .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px }
        .stat { background: #fff; border: 1px solid var(--border); border-radius: 14px; padding: 18px; min-height: 120px }
        .stat-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; font-size: 9px; color: #927d68; font-weight: 800; letter-spacing: .5px; line-height: 1.5 }
        .stat-icon { width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; background: #f0edfc; color: var(--purple); flex-shrink: 0 }
        .stat:nth-child(2) .stat-icon { background: #fff5d9; color: #c99417 }
        .stat:nth-child(4) .stat-icon { background: #e7f7f0; color: #159b72 }
        .stat-value { font-family: 'Playfair Display', serif; font-size: 25px; font-weight: 700; color: #39266f; margin-top: 12px }
        .stat-value small { font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 600; color: #6d6379; margin-left: 4px }
        .stat-desc { font-size: 9px; color: var(--muted); margin-top: 6px; line-height: 1.5 }

        /* ===== BANNER KEBIJAKAN ===== */
        .policy { background: linear-gradient(110deg, #30216f, #4b3693); border-radius: 14px; padding: 22px; color: #fff; margin-bottom: 18px }
        .policy-head { display: flex; align-items: center; gap: 14px; margin-bottom: 16px }
        .policy-icon { width: 44px; height: 44px; flex-shrink: 0; border-radius: 10px; background: rgba(255,255,255,.12); color: var(--yellow); display: grid; place-items: center; font-size: 18px }
        .policy-head small { display: block; color: var(--yellow); font-size: 8px; letter-spacing: 1.2px; font-weight: 800; margin-bottom: 5px }
        .policy-head h3 { color: #fff; font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 800 }
        .policy-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px }
        .policy-item { background: rgba(255,255,255,.08); border-radius: 10px; padding: 14px; font-size: 10px; line-height: 1.8; color: #e7e1f3 }
        .policy-item strong { display: block; color: var(--yellow); margin-bottom: 5px; font-size: 10px }

        /* ===== TAB + PENCARIAN ===== */
        .panel { background: #fff; border: 1px solid var(--border); border-radius: 14px; padding: 16px; margin-bottom: 18px }
        .tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px }
        .tab { display: inline-flex; align-items: center; gap: 7px; padding: 10px 14px; border-radius: 9px; color: #6b6178; font-size: 10px; font-weight: 700; background: #fff; border: 1px solid var(--border) }
        .tab span { background: rgba(48,33,111,.1); padding: 2px 7px; border-radius: 10px; font-size: 9px }
        .tab.active { background: var(--yellow); border-color: var(--yellow); color: var(--purple); font-weight: 800 }
        .search-form { display: flex; gap: 8px; flex-wrap: wrap }
        .field { flex: 1; min-width: 220px; padding: 11px 12px; border: 1px solid var(--border); border-radius: 8px; background: #fcf9f6; color: var(--purple); outline: none; font-size: 10px }
        .field:focus { border-color: var(--purple2); box-shadow: 0 0 0 3px #49358e15 }

        /* ===== TABEL ===== */
        .list-panel { background: #fbf6ef; border: 1px solid var(--border); border-radius: 14px; padding: 18px; margin-bottom: 18px }
        .list-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px; flex-wrap: wrap }
        .list-head h2 { font-size: 16px; display: flex; gap: 9px; align-items: center }
        .list-head small { font-size: 9px; color: #766957; font-weight: 800 }
        .table-wrap { overflow-x: auto; border-radius: 11px }
        table { width: 100%; border-collapse: collapse; min-width: 900px }
        thead { background: #f3e9dd }
        th { text-align: left; padding: 13px 12px; font-size: 9px; color: #78695b; text-transform: uppercase; letter-spacing: .4px }
        td { padding: 15px 12px; border-top: 1px solid #f0e6da; font-size: 10px; vertical-align: middle; color: #685f70; background: #fff }
        tbody tr:hover td { background: #fffaf4 }
        tr.selected td { background: #fff6d6 }
        tr.batal .order-code { text-decoration: line-through; color: #a29589 }
        .order-code { color: var(--purple); font-weight: 800; font-size: 11px; line-height: 1.6; display: block }
        .person { display: flex; align-items: center; gap: 10px }
        .av { width: 30px; height: 30px; border-radius: 50%; background: #eee8ff; color: var(--purple); display: grid; place-items: center; font-size: 9px; font-weight: 800; flex-shrink: 0 }
        .customer-name { font-weight: 800; color: #35256f; font-size: 11px }
        .muted { display: block; font-size: 9px; color: var(--muted); line-height: 1.5; margin-top: 3px }
        .amount { font-family: 'Playfair Display', serif; font-weight: 800; color: #35256f; font-size: 14px }
        .status { display: inline-block; padding: 6px 11px; border-radius: 20px; font-size: 9px; font-weight: 800; white-space: nowrap }
        .status.waiting { background: #fff0ae; color: #806000 }
        .status.process { background: #e7ddff; color: #51389c }
        .status.ready { background: #d9f5e9; color: #08764e }
        .status.done { background: #eee8e2; color: #62574d }
        .status.cancel { background: #ffe0dd; color: #bb3932 }
        .row-actions { display: flex; gap: 6px; flex-wrap: wrap }
        .empty { text-align: center; color: var(--muted); padding: 36px 15px; font-size: 11px }
        .empty i { display: block; font-size: 27px; margin-bottom: 10px; color: #c7bddb }

        /* ===== DETAIL PESANAN ===== */
        .detail { background: #fbf6ef; border: 1px solid var(--border); border-radius: 14px; padding: 20px; margin-bottom: 18px }
        .detail-top { display: flex; justify-content: space-between; gap: 14px; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap }
        .detail-top small.k { font-size: 8px; font-weight: 800; letter-spacing: 1px; color: #78695b }
        .detail-top h2 { font-size: 20px; margin: 6px 0 9px }
        .detail-top p { font-size: 10px; color: #766957; margin-top: 8px; line-height: 1.6 }
        .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; background: #fff; border: 1px solid var(--border); border-radius: 11px; padding: 14px; margin-bottom: 18px }
        .meta-box small { display: block; color: var(--muted); font-size: 8px; font-weight: 800; letter-spacing: .5px; text-transform: uppercase; margin-bottom: 6px }
        .meta-box strong { font-size: 11px; color: var(--purple); overflow-wrap: anywhere }
        .detail h4.sub { font-size: 15px; margin-bottom: 4px }
        .detail p.sub-note { font-size: 10px; color: #766957; margin-bottom: 12px }
        .stock-ok { color: #16814d; font-weight: 800 }
        .stock-low { color: #c73d35; font-weight: 800 }
        tr.kurang td { background: #fff6d6 }
        .warn { background: #fff0ed; border: 1px solid #f5cbc6; border-radius: 11px; padding: 14px 16px; margin: 16px 0; font-size: 10px; line-height: 1.7; color: #9c3029 }
        .warn strong { display: block; font-size: 11px; margin-bottom: 4px }
        .bottom-grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 12px; margin-top: 16px }
        .box { background: #fff; border: 1px solid var(--border); border-radius: 11px; padding: 14px 16px; font-size: 10px; line-height: 1.9; color: #685f70 }
        .box .t { font-size: 8px; font-weight: 800; letter-spacing: 1px; color: #78695b; margin-bottom: 6px }
        .box .ck i { color: var(--green); margin-right: 6px }
        .sum-line { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px }
        .sum-line.final { border-top: 1px solid #efe4d6; padding-top: 10px; margin-top: 8px; font-weight: 800; color: var(--purple); font-size: 14px; font-family: 'Playfair Display', serif }
        .notice { background: #f4eee6; color: #74644e; border-radius: 9px; padding: 12px 14px; font-size: 10px; line-height: 1.7; margin-top: 12px }
        .action-area { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 16px }
        .action-area form { display: inline-flex }

        /* ===== ALUR PESANAN ===== */
        .flow-grid { display: grid; grid-template-columns: 1.7fr 1fr; gap: 14px; margin-bottom: 18px }
        .flow-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; flex-wrap: wrap }
        .flow-head h3 { font-size: 14px }
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px }
        .step { border-radius: 11px; padding: 14px 10px; background: #f6f2ec; text-align: center; font-size: 9px; line-height: 1.6; color: #766957 }
        .step .n { width: 30px; height: 30px; border-radius: 50%; background: #fff; color: var(--purple); display: grid; place-items: center; margin: 0 auto 8px; font-weight: 800; font-size: 11px }
        .step strong { display: block; color: #35256f; font-size: 10px; margin-bottom: 4px }
        .step.done { background: #fff6d6 }
        .step.done .n { background: var(--yellow) }
        .step.now { background: #e7ddff }
        .step.now .n { background: var(--purple); color: #fff }
        .protocol { background: #fff; border: 1px solid var(--border); border-radius: 14px; padding: 18px; font-size: 10px; line-height: 1.8; color: #685f70 }
        .protocol h3 { font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 800; margin-bottom: 8px }

        /* ===== SOP ===== */
        .sop-title { font-size: 18px; margin: 4px 0 14px }
        .sop-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px }
        .sop-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 16px; min-height: 150px }
        .sop-card .ic { width: 32px; height: 32px; border-radius: 9px; display: grid; place-items: center; background: #f0edfc; color: var(--purple); margin-bottom: 12px }
        .sop-card h4 { font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 800; margin-bottom: 7px }
        .sop-card p { color: #786c7d; font-size: 10px; line-height: 1.7 }

        /* ===== RESPONSIF ===== */
        @media(max-width:1250px) {
            .stats { grid-template-columns: repeat(2, 1fr) }
            .sop-grid { grid-template-columns: repeat(2, 1fr) }
            .flow-grid, .bottom-grid { grid-template-columns: 1fr }
        }
        @media(max-width:1150px) {
            .page-head { align-items: flex-start }
            .page-head .actions { flex-wrap: wrap }
        }
        @media(max-width:900px) {
            .sidebar { width: 210px }
            .main { margin-left: 210px }
            .search { display: none }
            .policy-grid, .meta { grid-template-columns: 1fr }
        }
        @media(max-width:650px) {
            .sidebar { position: relative; width: 100%; max-height: 400px }
            .main { margin-left: 0 }
            .topbar { height: auto; padding: 12px; flex-wrap: wrap; gap: 10px }
            .stats, .sop-grid, .steps { grid-template-columns: 1fr }
            .page-head { display: block }
            .actions { margin-top: 12px; justify-content: flex-start }
            .content { padding: 16px 11px }
        }
        @media print {
            .sidebar, .topbar, .actions, .tabs, .search-form, .action-area, .row-actions { display: none !important }
            .main { margin: 0 }
            body { background: #fff }
        }
    </style>
</head>

<body><?php
$menuAktif = 'pemilik/pesanan-online';
echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]);
?>


    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Pesanan Online</b>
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

            <!-- ===== PESAN FLASH ===== -->
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <!-- ===== JUDUL + TOMBOL AKSI ===== -->
            <div class="page-head">
                <div>
                    <h1>Pesanan Online</h1>
                    <div class="subtitle">
                        Pantau dan verifikasi pesanan pelanggan dari katalog website, validasi ketersediaan stok fisik toko
                        sebelum konfirmasi, dan kelola antrean pengambilan mandiri (Self Pick-up).
                    </div>
                </div>

                <div class="actions">
                    <a href="<?= $antreanPertama ? site_url('pemilik/pesanan-online') . '?detail=' . $antreanPertama['id_pesanan'] . '#detailPesanan' : '#daftarPesanan' ?>" class="btn btn-primary">
                        <i class="fa-solid fa-cart-flatbed"></i> + Buka Antrean Ambil
                    </a>
                    <a href="<?= site_url('pemilik/pesanan-online/ekspor') . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . esc($_SERVER['QUERY_STRING']) : '') ?>"
                       class="btn btn-light">
                        <i class="fa-solid fa-file-pdf"></i> Ekspor Data Pesanan
                    </a>
                    <a href="<?= site_url('pemilik/pesanan-online') . '?status=' . urlencode('Siap Diambil') ?>#daftarPesanan" class="btn btn-yellow">
                        <i class="fa-brands fa-whatsapp"></i> Kirim Notifikasi WA Siap Ambil
                    </a>
                </div>
            </div>

            <!-- ===== KARTU RINGKASAN ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">PESANAN BARU <span class="stat-icon"><i class="fa-solid fa-bag-shopping"></i></span></div>
                    <div class="stat-value"><?= $nBaru ?><small>Pesanan</small></div>
                    <div class="stat-desc">Menunggu pemeriksaan stok</div>
                </div>

                <div class="stat">
                    <div class="stat-top">MENUNGGU KONFIRMASI <span class="stat-icon"><i class="fa-solid fa-clipboard-check"></i></span></div>
                    <div class="stat-value"><?= $nMenunggu ?><small>Pesanan</small></div>
                    <div class="stat-desc">Perlu validasi stok fisik toko</div>
                </div>

                <div class="stat">
                    <div class="stat-top">SEDANG DIPROSES <span class="stat-icon"><i class="fa-solid fa-box"></i></span></div>
                    <div class="stat-value"><?= $nProses ?><small>Pesanan</small></div>
                    <div class="stat-desc">Pesanan sedang disiapkan</div>
                </div>

                <div class="stat">
                    <div class="stat-top">SIAP DIAMBIL <span class="stat-icon"><i class="fa-solid fa-circle-check"></i></span></div>
                    <div class="stat-value"><?= $nSiap ?><small>Pesanan</small></div>
                    <div class="stat-desc">Menunggu pengambilan pelanggan</div>
                </div>
            </section>

            <!-- ===== BANNER KEBIJAKAN ===== -->
            <section class="policy">
                <div class="policy-head">
                    <div class="policy-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <small>PRINSIP INTEGRITAS STOK & LOGISTIK</small>
                        <h3>KEBIJAKAN VALIDASI STOK & PENGAMBILAN MANDIRI GROSIR BU DEWI</h3>
                    </div>
                </div>

                <div class="policy-grid">
                    <div class="policy-item">
                        <strong><i class="fa-solid fa-clipboard-check"></i> 1. Validasi Fisik Rak</strong>
                        Pesanan katalog website TIDAK otomatis memotong stok. Stok divalidasi terlebih dahulu oleh Pemilik sebelum pesanan diproses.
                    </div>
                    <div class="policy-item">
                        <strong><i class="fa-solid fa-store"></i> 2. Wajib Self Pick-up</strong>
                        Pesanan hanya diambil langsung di toko. Tidak tersedia layanan pengantaran.
                    </div>
                    <div class="policy-item">
                        <strong><i class="fa-solid fa-cash-register"></i> 3. Kasir Tunai / QRIS</strong>
                        Pembayaran dilakukan saat pengambilan di kasir. Pesanan website tidak dapat menggunakan pembayaran utang.
                    </div>
                </div>
            </section>

            <!-- ===== TAB STATUS + PENCARIAN ===== -->
            <section class="panel">
                <div class="tabs">
                    <a class="tab <?= $statusFilter === '' ? 'active' : '' ?>" href="<?= $tabUrl('') ?>">
                        Semua Pesanan <?php if ($statusFilter === ''): ?><span><?= count($pesanan) ?></span><?php endif; ?>
                    </a>
                    <a class="tab <?= $statusFilter === 'Menunggu Konfirmasi' ? 'active' : '' ?>" href="<?= $tabUrl('Menunggu Konfirmasi') ?>">
                        Menunggu Konfirmasi <span><?= $nMenunggu ?></span>
                    </a>
                    <a class="tab <?= $statusFilter === 'Sedang Diproses' ? 'active' : '' ?>" href="<?= $tabUrl('Sedang Diproses') ?>">
                        Sedang Diproses <span><?= $nProses ?></span>
                    </a>
                    <a class="tab <?= $statusFilter === 'Siap Diambil' ? 'active' : '' ?>" href="<?= $tabUrl('Siap Diambil') ?>">
                        Siap Diambil <span><?= $nSiap ?></span>
                    </a>
                    <a class="tab <?= $statusFilter === 'Selesai' ? 'active' : '' ?>" href="<?= $tabUrl('Selesai') ?>">
                        Selesai <?php if (isset($ringkasan['selesai'])): ?><span><?= (int) $ringkasan['selesai'] ?></span><?php endif; ?>
                    </a>
                    <a class="tab <?= $statusFilter === 'Dibatalkan' ? 'active' : '' ?>" href="<?= $tabUrl('Dibatalkan') ?>">
                        Dibatalkan <?php if (isset($ringkasan['dibatalkan'])): ?><span><?= (int) $ringkasan['dibatalkan'] ?></span><?php endif; ?>
                    </a>
                </div>

                <form class="search-form" action="<?= site_url('pemilik/pesanan-online') ?>" method="get">
                    <input type="text" class="field" name="q" value="<?= esc($keyword) ?>" placeholder="Cari nomor pesanan, nama pelanggan, atau nomor WhatsApp...">
                    <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= esc($statusFilter) ?>"><?php endif; ?>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                    <a class="btn btn-light" href="<?= site_url('pemilik/pesanan-online') ?>"><i class="fa-solid fa-filter-circle-xmark"></i> Reset</a>
                </form>
            </section>

            <!-- ===== DAFTAR PESANAN ===== -->
            <section class="list-panel" id="daftarPesanan">
                <div class="list-head">
                    <h2><i class="fa-solid fa-list"></i> Daftar Seluruh Pesanan Masuk Katalog Website</h2>
                    <small>Menampilkan <?= count($pesanan) ?> transaksi</small>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Pesanan & Jam</th>
                                <th>Pelanggan & WhatsApp</th>
                                <th>Rencana Ambil</th>
                                <th>Total</th>
                                <th>Metode Bayar</th>
                                <th>Status Pesanan</th>
                                <th>Pembayaran</th>
                                <th>Aksi Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pesanan)): ?>
                                <tr>
                                    <td colspan="8" class="empty"><i class="fa-solid fa-inbox"></i> Belum ada pesanan online.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pesanan as $row): ?>
                                    <?php
                                    $statusRow = $row['status_pesanan'] ?? '';
                                    $waRow = $nomorWa($row['no_hp'] ?? '');
                                    $pesanWA = 'Halo ' . ($row['nama_pelanggan'] ?? '') . ', kami dari Grosir Bu Dewi ingin menginformasikan status pesanan ' .
                                        ($row['kode_pesanan'] ?? '') . ' saat ini: ' . $statusRow . '. Terima kasih.';
                                    $urlDetail = site_url('pemilik/pesanan-online') . '?detail=' . $row['id_pesanan'] . '#detailPesanan';
                                    $lunas = strtolower($row['status_pembayaran'] ?? '') === 'lunas';
                                    ?>
                                    <tr class="<?= (string) $selectedId === (string) $row['id_pesanan'] ? 'selected' : '' ?> <?= $statusRow === 'Dibatalkan' ? 'batal' : '' ?>">

                                        <td>
                                            <a class="order-code" href="<?= $urlDetail ?>"><?= $esc($row['kode_pesanan']) ?></a>
                                            <span class="muted"><?= $tanggal($row['tanggal_pesanan']) ?></span>
                                        </td>

                                        <td>
                                            <div class="person">
                                                <span class="av"><?= esc($inisial($row['nama_pelanggan'] ?? '')) ?></span>
                                                <div>
                                                    <div class="customer-name"><?= $esc($row['nama_pelanggan']) ?></div>
                                                    <span class="muted"><?= $esc($row['no_hp']) ?></span>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <b style="color:#382d50"><?= $statusRow === 'Dibatalkan' ? '-' : ((!empty($row['rencana_ambil'])) ? $tanggal($row['rencana_ambil']) : $tanggal($row['tanggal_pesanan'])) ?></b>
                                            <span class="muted">Ambil langsung di toko</span>
                                        </td>

                                        <td><div class="amount"><?= $rupiah($row['total_pesanan']) ?></div></td>

                                        <td><?= $esc($row['metode_pembayaran']) ?></td>

                                        <td><span class="status <?= $statusClass($statusRow) ?>"><?= $esc($statusRow) ?></span></td>

                                        <td><span class="status <?= $lunas ? 'done' : 'waiting' ?>"><?= $esc($row['status_pembayaran']) ?></span></td>

                                        <td>
                                            <div class="row-actions">
                                                <?php if ($statusRow === 'Menunggu Konfirmasi'): ?>
                                                    <a href="<?= $urlDetail ?>" class="btn btn-primary btn-small">Periksa & Konfirmasi</a>
                                                <?php else: ?>
                                                    <a href="<?= $urlDetail ?>" class="btn btn-light btn-small">Detail</a>
                                                <?php endif; ?>

                                                <?php if ($waRow !== '' && in_array($statusRow, ['Sedang Diproses', 'Siap Diambil'], true)): ?>
                                                    <a target="_blank" rel="noopener" class="btn btn-green btn-small"
                                                        href="https://wa.me/<?= esc($waRow) ?>?text=<?= rawurlencode($pesanWA) ?>">
                                                        <i class="fa-brands fa-whatsapp"></i> WA
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ===== PANEL DETAIL PESANAN ===== -->
            <?php if (!empty($pesananAktif)): ?>
                <section class="detail" id="detailPesanan">

                    <div class="detail-top">
                        <div>
                            <small class="k">PANEL TINDAKAN OWNER</small>
                            <h2>Detail Pesanan: <?= $esc($pesananAktif['kode_pesanan']) ?></h2>
                            <span class="status <?= $statusClass($pesananAktif['status_pesanan']) ?>"><?= $esc($pesananAktif['status_pesanan']) ?></span>
                            <p>
                                Masuk melalui <?= $esc($pesananAktif['sumber_pesanan']) ?>: <b><?= $tanggal($pesananAktif['tanggal_pesanan']) ?></b>
                            </p>
                        </div>

                        <div class="row-actions">
                            <?php if ($waAktif): ?>
                                <a class="btn btn-yellow" target="_blank" rel="noopener"
                                    href="https://wa.me/<?= esc($waAktif['nomor']) ?>?text=<?= rawurlencode($waAktif['pesan']) ?>">
                                    <i class="fa-brands fa-whatsapp"></i> Hubungi Pelanggan (WA)
                                </a>
                            <?php endif; ?>
                            <a class="btn btn-light"
                               href="<?= site_url('pemilik/pesanan-online/cetak-lembar-ambil/' . $pesananAktif['id_pesanan']) ?>"
                               target="_blank" rel="noopener">
                                <i class="fa-solid fa-receipt"></i> Cetak Lembar Ambil
                            </a>
                            <a class="btn btn-light" href="<?= $tabUrl($statusFilter) ?>"><i class="fa-solid fa-xmark"></i> Tutup</a>
                        </div>
                    </div>

                    <!-- Identitas pemesan -->
                    <div class="meta">
                        <div class="meta-box"><small>Identitas Pemesan</small><strong><?= $esc($pesananAktif['nama_pelanggan']) ?></strong></div>
                        <div class="meta-box"><small>Kontak WhatsApp</small><strong><?= $esc($pesananAktif['no_hp']) ?></strong></div>
                        <div class="meta-box"><small>Metode Pembayaran</small><strong><?= $esc($pesananAktif['metode_pembayaran']) ?></strong></div>
                        <div class="meta-box"><small>Tanggal Pesanan</small><strong><?= $tanggal($pesananAktif['tanggal_pesanan']) ?></strong></div>
                        <div class="meta-box"><small>Status Pembayaran</small><strong><?= $esc($pesananAktif['status_pembayaran']) ?></strong></div>
                        <div class="meta-box"><small>Sumber Pesanan</small><strong><?= $esc($pesananAktif['sumber_pesanan']) ?></strong></div>
                    </div>

                    <?php if (!empty($pesananAktif['catatan_pelanggan'])): ?>
                        <div class="notice" style="margin:-6px 0 18px">
                            <strong><i class="fa-regular fa-note-sticky"></i> Catatan Pelanggan</strong><br>
                            <?= nl2br(esc($pesananAktif['catatan_pelanggan'])) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Verifikasi stok fisik per barang -->
                    <h4 class="sub">Verifikasi Ketersediaan Stok Fisik Sebelum Alokasi</h4>
                    <p class="sub-note">Lakukan konfirmasi visual rak toko untuk memastikan stok fisik mencukupi sebelum memotong kuota inventori.</p>

                    <div class="table-wrap">
                        <table style="min-width:760px">
                            <thead>
                                <tr>
                                    <th>Nama Produk & SKU</th>
                                    <th>Jumlah Dipesan</th>
                                    <th>Harga Satuan</th>
                                    <th>Total Harga</th>
                                    <th>Stok Fisik Toko Saat Ini</th>
                                    <th>Status Kesiapan Fisik</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($detailPesanan)): ?>
                                    <tr><td colspan="6" class="empty">Detail barang tidak ditemukan.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($detailPesanan as $item): ?>
                                        <?php $cukup = (float) $item['stok_tersedia'] >= (float) $item['jumlah']; ?>
                                        <tr class="<?= $cukup ? '' : 'kurang' ?>">
                                            <td>
                                                <strong style="color:#35256f;font-size:11px"><?= $esc($item['nama_barang']) ?></strong>
                                                <span class="muted">SKU: <?= $esc($item['kode_barang']) ?></span>
                                            </td>
                                            <td><?= $qty($item['jumlah']) ?></td>
                                            <td><?= $rupiah($item['harga_satuan']) ?></td>
                                            <td><strong style="color:#35256f"><?= $rupiah($item['subtotal']) ?></strong></td>
                                            <td>
                                                <strong class="<?= $cukup ? 'stock-ok' : 'stock-low' ?>"><?= $qty($item['stok_tersedia']) ?></strong>
                                                <?php if (!$cukup): ?>
                                                    <span class="muted stock-low">KURANG <?= $qty((float) $item['jumlah'] - (float) $item['stok_tersedia']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($cukup): ?>
                                                    <span class="status ready"><i class="fa-solid fa-check"></i> Stok Aman, Siap Alokasi</span>
                                                <?php else: ?>
                                                    <span class="status cancel"><i class="fa-solid fa-triangle-exclamation"></i> Stok Kurang</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Peringatan hanya muncul bila ada barang dengan stok kurang (dihitung dari data) -->
                    <?php if (!empty($itemKurang)): ?>
                        <div class="warn">
                            <strong><i class="fa-solid fa-triangle-exclamation"></i> Tindakan Cepat: stok fisik tidak mencukupi</strong>
                            <?php foreach ($itemKurang as $k): ?>
                                <?= $esc($k['nama_barang']) ?>: dipesan <?= $qty($k['jumlah']) ?>, tersedia <?= $qty($k['stok_tersedia']) ?> (kurang <?= $qty((float) $k['jumlah'] - (float) $k['stok_tersedia']) ?>).<br>
                            <?php endforeach; ?>
                            Hubungi pelanggan lebih dulu sebelum memproses nota agar mereka bisa menentukan pilihan (substitusi atau kurangi jumlah).
                        </div>
                    <?php endif; ?>

                    <!-- Ketentuan transaksi + total tagihan -->
                    <div class="bottom-grid">
                        <div class="box">
                            <div class="t">KETENTUAN TRANSAKSI & KASIR</div>
                            <div class="ck"><i class="fa-solid fa-check"></i>Metode: <b><?= $esc($pesananAktif['metode_pembayaran']) ?></b></div>
                            <div class="ck"><i class="fa-solid fa-check"></i>Pengambilan langsung di toko (Self Pick-up)</div>
                            <div class="ck"><i class="fa-solid fa-check"></i>Pesanan online tidak dapat menggunakan utang</div>
                        </div>

                        <div class="box">
                            <div class="sum-line"><span>Subtotal Barang (<?= count($detailPesanan) ?> SKU):</span><b><?= $rupiah($pesananAktif['total_pesanan']) ?></b></div>
                            <div class="sum-line"><span>Biaya Pengiriman:</span><b>Rp 0 (Self Pick-up Mandiri)</b></div>
                            <div class="sum-line final"><span>Total Tagihan Kasir:</span><span><?= $rupiah($pesananAktif['total_pesanan']) ?></span></div>
                        </div>
                    </div>

                    <!-- Tombol aksi sesuai status (route lama tidak diubah) -->
                    <div class="action-area">
                        <?php if ($pesananAktif['status_pesanan'] === 'Menunggu Konfirmasi'): ?>
                            <form action="<?= site_url('pemilik/pesanan-online/konfirmasi/' . $pesananAktif['id_pesanan']) ?>" method="post"
                                onsubmit="return confirm('Konfirmasi pesanan dan alokasikan stok sekarang?')">
                                <?= csrf_field() ?>
                                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-check-double"></i> Konfirmasi Pesanan & Alokasikan Stok</button>
                            </form>

                            <form action="<?= site_url('pemilik/pesanan-online/batalkan/' . $pesananAktif['id_pesanan']) ?>" method="post"
                                onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="alasan" value="Dibatalkan oleh Pemilik">
                                <button class="btn btn-red" type="submit"><i class="fa-solid fa-ban"></i> Tolak / Batalkan Pesanan</button>
                            </form>

                        <?php elseif ($pesananAktif['status_pesanan'] === 'Sedang Diproses'): ?>
                            <form action="<?= site_url('pemilik/pesanan-online/siap-diambil/' . $pesananAktif['id_pesanan']) ?>" method="post"
                                onsubmit="return confirm('Tandai pesanan sudah siap diambil?')">
                                <?= csrf_field() ?>
                                <button class="btn btn-yellow" type="submit"><i class="fa-solid fa-bell"></i> Tandai Siap Diambil</button>
                            </form>

                        <?php elseif ($pesananAktif['status_pesanan'] === 'Siap Diambil'): ?>
                            <form action="<?= site_url('pemilik/pesanan-online/selesaikan/' . $pesananAktif['id_pesanan']) ?>" method="post"
                                onsubmit="return confirm('Pastikan barang sudah diserahkan dan pembayaran sudah diterima. Catat pembayaran serta buat nota?')">
                                <?= csrf_field() ?>
                                <label style="display:block;width:100%;font-size:10px;font-weight:800;margin-bottom:6px;color:#35256f">METODE PEMBAYARAN</label>
                                <select name="metode" required style="min-width:180px;padding:10px;border:1px solid #e9dfd4;border-radius:8px;background:#fff;color:#30284b">
                                    <option value="">Pilih metode</option>
                                    <option value="Tunai">Tunai</option>
                                    <option value="QRIS">QRIS</option>
                                </select>
                                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-check-circle"></i> Catat Pembayaran &amp; Selesaikan Pesanan</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- ===== ALUR PESANAN (posisi dari status nyata) ===== -->
                <?php
                $langkah = [
                    ['Pesanan Diterima', $tanggal($pesananAktif['tanggal_pesanan'])],
                    ['Cek Fisik Stok', 'Verifikasi rak & stok gudang'],
                    ['Pengemasan', 'Pengepakan di rak pick-up'],
                    ['Pick-up di Kasir', 'Pelanggan bayar & bawa barang'],
                ];
                ?>
                <section class="flow-grid">
                    <div class="panel" style="margin:0">
                        <div class="flow-head">
                            <h3>Alur Pesanan Web (<?= $esc($pesananAktif['kode_pesanan']) ?>)</h3>
                        </div>
                        <?php if ($posisiAlur === 0): ?>
                            <div class="notice">Pesanan ini berstatus <b><?= $esc($pesananAktif['status_pesanan']) ?></b>, sehingga alur tidak dilanjutkan.</div>
                        <?php else: ?>
                            <div class="steps">
                                <?php foreach ($langkah as $i => $l): ?>
                                    <?php $no = $i + 1; $kelas = $no < $posisiAlur ? 'done' : ($no === $posisiAlur ? 'now' : ''); ?>
                                    <div class="step <?= $kelas ?>">
                                        <div class="n"><?= $kelas === 'done' ? '<i class="fa-solid fa-check"></i>' : $no ?></div>
                                        <strong><?= $no ?>. <?= esc($l[0]) ?></strong>
                                        <?= esc($l[1]) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="protocol">
                        <h3><i class="fa-solid fa-store"></i> Protokol Meja Kasir Pick-up</h3>
                        Barang yang telah dikonfirmasi dan dikemas akan diletakkan di rak khusus pick-up. Pelanggan wajib menunjukkan kode
                        <b><?= $esc($pesananAktif['kode_pesanan']) ?></b> kepada kasir bertugas untuk pembayaran dan serah terima barang fisik.
                    </div>
                </section>
            <?php endif; ?>

            <!-- ===== SOP 4 PILAR ===== -->
            <h3 class="sop-title"><i class="fa-solid fa-shield-halved"></i> SOP 4 Pilar Operasional Pesanan Online Grosir Bu Dewi</h3>
            <section class="sop-grid">
                <div class="sop-card">
                    <div class="ic"><i class="fa-solid fa-clipboard-check"></i></div>
                    <h4>1. Validasi Fisik Rak</h4>
                    <p>Tidak ada pemotongan otomatis tanpa pemeriksaan fisik langsung di rak dan gudang untuk menjaga keakuratan stok harian.</p>
                </div>
                <div class="sop-card">
                    <div class="ic"><i class="fa-solid fa-store"></i></div>
                    <h4>2. Mandiri Tanpa Kirim</h4>
                    <p>Meniadakan risiko ongkos kirim dan komplain kurir eksternal. Semua pelanggan mengambil sendiri di konter toko.</p>
                </div>
                <div class="sop-card">
                    <div class="ic"><i class="fa-solid fa-arrows-rotate"></i></div>
                    <h4>3. Transparansi Substitusi</h4>
                    <p>Jika stok kurang, wajib menawarkan alternatif produk sejenis lewat WhatsApp resmi sebelum pesanan dimasukkan ke nota.</p>
                </div>
                <div class="sop-card">
                    <div class="ic"><i class="fa-solid fa-ban"></i></div>
                    <h4>4. Batas Pick-up</h4>
                    <p>Pesanan diselesaikan setelah barang benar benar diambil pelanggan dan pembayaran diterima di kasir.</p>
                </div>
            </section>

        </div>
    </main>

    <script>
        // Setelah membuka detail, gulir otomatis ke panel detail pesanan
        <?php if (!empty($pesananAktif)): ?>
            document.getElementById('detailPesanan').scrollIntoView({ behavior: 'smooth', block: 'start' });
        <?php endif; ?>
    </script>
</body>

</html>