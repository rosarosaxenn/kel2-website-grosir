<?php
helper(['url', 'form']);

// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$barang       = $barang ?? [];
$pelanggan    = $pelanggan ?? [];
$supplier     = $supplier ?? [];
$retur        = $retur ?? [];
$ringkasan    = $ringkasan ?? [];
$detail       = $detail ?? null;
$statusFilter = $statusFilter ?? '';
$keyword      = $keyword ?? '';

$formatRupiah = static function ($angka) {
    return 'Rp ' . number_format((float) ($angka ?? 0), 0, ',', '.');
};

$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

$jmlTotal    = (int) ($ringkasan['total'] ?? 0);
$jmlMenunggu = (int) ($ringkasan['menunggu'] ?? 0);
$jmlSetuju   = (int) ($ringkasan['disetujui'] ?? 0);
$jmlTolak    = (int) ($ringkasan['ditolak'] ?? 0);

// nilai per status dari data nyata (valid hanya tanpa filter/pencarian)
$nilaiTotal = $nilaiWait = $nilaiOk = $nilaiNo = 0;
foreach ($retur as $r) {
    $n = (float) ($r['nilai_retur'] ?? 0);
    $nilaiTotal += $n;
    if ($r['status_retur'] === 'Menunggu Pemeriksaan') $nilaiWait += $n;
    elseif ($r['status_retur'] === 'Ditolak') $nilaiNo += $n;
    else $nilaiOk += $n;
}
$tanpaFilter = ($statusFilter === '' && $keyword === '');

$statusClass = static function ($s) {
    if ($s === 'Menunggu Pemeriksaan') return 'b-wait';
    if ($s === 'Ditolak') return 'b-no';
    return 'b-ok';
};

// ---------- menu sidebar (sama dengan Utang Pelanggan) ----------
$menu = [
    ['Dashboard', 'fa-table-cells-large', 'pemilik/dashboard', '', ''],
    ['Data Produk', 'fa-box', 'pemilik/produk', '', ''],
    ['Kategori Barang', 'fa-tags', 'pemilik/kategori', '', ''],
    ['Persediaan', 'fa-warehouse', 'pemilik/persediaan', '12 Menipis', 'b-red'],
    ['Pembelian', 'fa-cart-shopping', 'pemilik/pembelian', '', ''],
    ['Penjualan', 'fa-receipt', 'pemilik/penjualan', '', ''],
    ['Data Pelanggan', 'fa-users', 'pemilik/pelanggan', '', ''],
    ['Data Supplier', 'fa-truck', 'pemilik/supplier', '', ''],
    ['Utang Pelanggan', 'fa-file-invoice-dollar', 'pemilik/utang-pelanggan', '', ''],
    ['Pesanan Online', 'fa-bag-shopping', 'pemilik/pesanan-online', '5 Baru', 'b-red'],
    ['Pesanan WhatsApp', 'fa-comment-dots', 'pemilik/pesanan-whatsapp', '8 Chat', 'b-teal'],
    ['Barang Rusak & Kadaluwarsa', 'fa-triangle-exclamation', 'pemilik/barang-rusak', '', ''],
    ['Retur Barang', 'fa-rotate-left', 'pemilik/retur', '', ''],
    ['Stok Opname', 'fa-clipboard-check', 'pemilik/stok-opname', '', ''],
    ['Laporan Bisnis', 'fa-chart-column', 'pemilik/laporan', '', '']
];
$menuAktif = 'pemilik/retur';

$tabs = [
    ''                     => 'Semua Retur (' . $jmlTotal . ')',
    'Menunggu Pemeriksaan' => 'Menunggu Pemeriksaan (' . $jmlMenunggu . ')',
    'Disetujui'            => 'Disetujui (' . $jmlSetuju . ')',
    'Ditolak'              => 'Ditolak (' . $jmlTolak . ')',
    'Selesai'              => 'Selesai',
];
$urlTab = static function ($k) use ($keyword) {
    $q = array_filter(['status' => $k, 'q' => $keyword], fn($v) => $v !== '' && $v !== null);
    return site_url('pemilik/retur') . ($q ? '?' . http_build_query($q) : '');
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retur Barang | Grosir Bu Dewi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root{--purple:#30216f;--purple2:#4b3693;--yellow:#f4d34f;--ink:#30284b;--muted:#a29589;--line:#eee7df;--border:#e9dfd4;--green:#16a477;--red:#df5148;--cream:#f6f3ee}
        *{margin:0;padding:0;box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--ink);font-size:13px}
        a{text-decoration:none;color:inherit}
        button,input,select,textarea{font:inherit}
        button{cursor:pointer}
        h1,h2,h3,h4{font-family:'Playfair Display',serif;color:#35256f}

        /* SIDEBAR (sama dengan Utang Pelanggan) */
        .sidebar{position:fixed;inset:0 auto 0 0;width:260px;background:var(--purple);color:#fff;padding:18px 12px;overflow-y:auto;z-index:10;display:flex;flex-direction:column}
        .brand{display:flex;align-items:center;gap:10px;padding:2px 6px 18px;font-weight:800;font-size:13px;font-family:'Playfair Display',serif}
        .brand-icon{width:48px;height:48px;background:#fff;border-radius:12px;display:grid;place-items:center;flex-shrink:0;overflow:hidden}
        .brand-icon img{width:88%;height:88%;object-fit:contain;display:block}
        .brand small{display:block;font-family:'DM Sans';font-size:8px;color:var(--yellow);letter-spacing:1px;margin-top:3px}
        .brand .fa-angles-left{margin-left:auto;color:#a69acb;font-size:11px}
        .menu-title{font-size:8px;letter-spacing:1.5px;color:#a69acb;font-weight:800;padding:10px 8px}
        .nav{display:grid;gap:3px}
        .nav a{display:flex;align-items:center;gap:11px;padding:10px;border-radius:8px;font-size:11px;color:#ddd6ef}
        .nav a i{width:15px;text-align:center}
        .nav a:hover,.nav a.active{background:var(--yellow);color:var(--purple);font-weight:800}
        .badge-menu{margin-left:auto;padding:3px 7px;border-radius:12px;font-size:8px;color:#fff;font-weight:700}
        .b-red{background:#db483d}.b-teal{background:#2f8f8a}
        .profile-sidebar{margin-top:auto;padding-top:12px;border-top:1px solid #51458a}
        .profile-item{display:flex;align-items:center;gap:11px;padding:10px;border-radius:8px;font-size:11px;color:#ddd6ef}
        .profile-item .profile-photo{width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid var(--yellow);background:#fff;flex-shrink:0;display:block}
        .profile-item .profile-info{min-width:0;line-height:1.4}
        .profile-item b{color:#fff}.profile-item small{color:#a69acb;font-size:9px}
        .profile-item .logout-ico{margin-left:auto;color:#a69acb}
        .profile-item .logout-ico:hover{color:var(--yellow)}

        /* TOPBAR */
        .main{margin-left:260px;min-height:100vh}
        .topbar{height:62px;background:#fff;display:flex;justify-content:space-between;align-items:center;padding:0 24px;border-bottom:1px solid var(--line);font-size:11px}
        .crumb{display:flex;align-items:center;gap:9px;color:#7a6f86;font-weight:700}
        .crumb a{display:flex;align-items:center;gap:8px;color:#a29589}
        .crumb a:hover{color:var(--purple)}
        .crumb b{color:var(--purple)}
        .crumb .fa-chevron-right{font-size:8px;color:#b9aebd}
        .topbar-right{display:flex;align-items:center;gap:14px}
        .search{display:flex;align-items:center;gap:8px;width:290px;padding:9px 14px;border:1px solid var(--line);background:#faf9f7;border-radius:8px;font-size:10px;color:var(--muted)}
        .bell{position:relative;color:#7a6f86}
        .dot-r{position:absolute;top:-3px;right:-3px;width:7px;height:7px;background:var(--red);border-radius:50%}
        .who{display:flex;align-items:center;gap:10px;padding-left:16px;border-left:1px solid var(--line)}
        .who img{width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--line)}
        .who b{display:block;color:var(--purple);font-size:11px}
        .who small{color:var(--muted);font-size:9px}
        .who .fa-chevron-down{font-size:9px;color:#b9aebd}
        .content{padding:24px 26px 40px;max-width:1600px;margin:auto}

        /* HEAD */
        .page-head{display:flex;flex-direction:column;justify-content:flex-start;align-items:flex-start;gap:14px;margin-bottom:20px}
        h1{font-size:29px;margin-bottom:6px}
        .subtitle{font-size:11px;color:var(--muted);line-height:1.7;max-width:760px}
        .actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-start;align-items:center;width:100%;max-width:none}
        .btn{border:0;border-radius:8px;padding:10px 14px;font-weight:800;font-size:10px;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap}
        .btn-primary{background:var(--purple);color:#fff}.btn-primary:hover{background:var(--purple2)}
        .btn-yellow{background:var(--yellow);color:var(--purple)}
        .btn-light{background:#fff;color:var(--purple);border:1px solid var(--border)}
        .btn-soft{background:#f3efe9;color:var(--purple)}
        .btn-green{background:#d9f5e9;color:#08764e}
        .btn-small{padding:7px 11px;font-size:9px}
        .alert{padding:12px 15px;border-radius:9px;margin-bottom:14px;font-size:11px}
        .alert-success{background:#e7f7ee;color:#16734e}
        .alert-error{background:#fff0ef;color:#c43b3b}

        /* STATS */
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}
        .stat{background:#fff;border:1px solid var(--border);border-radius:14px;padding:18px;min-height:130px;display:flex;flex-direction:column}
        .stat-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;font-size:9px;color:#927d68;font-weight:800;letter-spacing:.5px;line-height:1.5}
        .stat-icon{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex-shrink:0}
        .stat:nth-child(1) .stat-icon{background:#f0edfc;color:var(--purple)}
        .stat:nth-child(2) .stat-icon{background:#fff3cf;color:#a17b12}
        .stat:nth-child(3) .stat-icon{background:#e7f7f0;color:#159b72}
        .stat:nth-child(4) .stat-icon{background:#fff0ed;color:#d84d43}
        .stat:nth-child(2){border-color:#f1dfa5}
        .stat-value{font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:#39266f;margin-top:10px}
        .stat-value small{font-family:'DM Sans';font-size:12px;font-weight:500;color:#766957;margin-left:4px}
        .stat-foot{display:flex;justify-content:space-between;gap:8px;margin-top:auto;padding-top:12px;border-top:1px solid var(--line);font-size:9px;color:var(--muted)}
        .stat-foot b{color:#35256f;font-size:10px}

        /* PRINSIP */
        .policy{background:linear-gradient(110deg,#30216f,#4b3693);border-radius:14px;padding:20px 22px;color:#fff;display:flex;align-items:center;gap:16px;margin-bottom:18px}
        .policy-icon{width:44px;height:44px;flex-shrink:0;border-radius:10px;background:var(--yellow);color:var(--purple);display:grid;place-items:center;font-size:18px}
        .policy h3{color:var(--yellow);font-family:'DM Sans',sans-serif;font-size:14px;margin-bottom:7px}
        .policy p{color:#eee9ff;font-size:10px;line-height:1.8}
        .policy p b{color:#fff}

        /* LIST */
        .list-panel{background:#fbf6ef;border:1px solid var(--border);border-radius:14px;padding:18px;margin-bottom:18px}
        .tabs{display:inline-flex;gap:4px;background:#fff;border:1px solid var(--border);padding:4px;border-radius:9px;flex-wrap:wrap;margin-bottom:12px}
        .tab{padding:9px 14px;border-radius:6px;color:#927c63;font-size:10px;font-weight:700;white-space:nowrap}
        .tab.active{background:var(--purple);color:#fff;font-weight:800}
        .tools{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
        .field{width:100%;padding:11px 12px;border:1px solid var(--border);border-radius:8px;background:#fcf9f6;color:var(--purple);outline:none;font-size:10px}
        .field:focus{border-color:var(--purple2);box-shadow:0 0 0 3px #49358e15}
        .field[readonly]{background:#f1eee9;color:#6f6578}
        .tools .sbox{flex:1 1 280px;position:relative}
        .tools .sbox i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#a29589;font-size:11px}
        .tools .sbox .field{padding-left:32px;background:#fff}
        .tools select.field{flex:0 0 190px;width:190px;background:#fff}
        .list-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px;flex-wrap:wrap}
        .list-head h2{font-size:18px}
        .list-head p{font-size:10px;color:var(--muted);margin-top:4px}
        .table-wrap{overflow-x:auto;border-radius:11px}
        table{width:100%;border-collapse:collapse;min-width:1050px}
        thead{background:#f3e9dd}
        th{text-align:left;padding:13px 12px;font-size:9px;color:#78695b;text-transform:uppercase;letter-spacing:.4px}
        td{padding:15px 12px;border-top:1px solid #f0e6da;font-size:10px;vertical-align:top;color:#685f70;background:#fff}
        tbody tr:hover td{background:#fffaf4}
        tr.selected td{background:#fff6d6}
        .kode{font-weight:800;color:var(--purple);font-size:10px}
        .nm{font-family:'Playfair Display',serif;font-size:13px;font-weight:700;color:#35256f}
        .muted{font-size:9px;color:var(--muted);line-height:1.5;margin-top:3px}
        .amount{font-weight:800;color:#35256f;font-size:10px;margin-top:4px}
        .badge{display:inline-block;padding:6px 11px;border-radius:20px;font-size:9px;font-weight:800;white-space:normal;text-align:center}
        .b-wait{background:#fff0b7;color:#6e540c}
        .b-ok{background:#d9f5e9;color:#08764e}
        .b-no{background:#ffe0dd;color:#c33737}
        .b-info{background:#eee9fa;color:var(--purple)}
        .keputusan{background:#f3efe9;border-radius:8px;padding:7px 10px;font-size:9px;color:#766957;display:inline-block}
        .row-actions{display:flex;flex-direction:column;gap:6px;align-items:stretch}
        .empty{text-align:center;color:var(--muted);padding:36px 15px}
        .empty i{font-size:28px;color:#c7bfdc;margin-bottom:8px}
        .table-foot{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:14px;font-size:10px;color:#766957;flex-wrap:wrap}
        .pager{display:flex;gap:5px;align-items:center}
        .pager button{min-width:30px;height:30px;padding:0 10px;border:1px solid var(--border);background:#fff;color:var(--purple);border-radius:7px;font-size:10px;font-weight:700}
        .pager button.active{background:var(--purple);color:#fff;border-color:var(--purple)}
        .pager button:disabled{color:#c9c0b8;cursor:default}

        /* DETAIL */
        .detail{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:18px}
        .detail-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap}
        .detail-head .t{display:flex;align-items:center;gap:12px}
        .detail-head .t>i{width:38px;height:38px;border-radius:10px;background:var(--yellow);color:var(--purple);display:grid;place-items:center}
        .detail-head small{display:block;font-size:9px;font-weight:800;letter-spacing:.8px;color:#a27a1b;margin-bottom:4px}
        .detail-head h2{font-size:19px}
        .detail-head p{font-size:10px;color:var(--muted);margin-top:4px}
        .detail-grid{display:grid;grid-template-columns:1fr 1.25fr;gap:16px;align-items:start}
        .box{background:#fbf6ef;border:1px solid var(--border);border-radius:12px;padding:16px;margin-bottom:14px}
        .box h3{font-size:14px;margin-bottom:12px}
        .line{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #efe5d9;font-size:10px}
        .line:last-of-type{border-bottom:0}
        .line span{color:var(--muted)}
        .line strong{text-align:right;color:#35256f}
        .quote{background:#fff;border:1px solid var(--border);border-radius:9px;padding:13px;font-size:10px;line-height:1.8;color:#554c60;margin-top:10px}
        .quote b{display:block;color:#35256f;margin-bottom:4px;font-size:10px}
        .form-title{font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:#35256f;margin:2px 0 6px}
        .form-sub{font-size:10px;color:var(--muted);line-height:1.6;margin-bottom:14px}
        .choice{display:flex;gap:11px;align-items:flex-start;padding:14px;background:#fff;border:1px solid var(--border);border-radius:10px;margin-bottom:9px;cursor:pointer}
        .choice:has(input:checked){border-color:var(--purple);background:#f3f0fb}
        .choice input{margin-top:3px}
        .choice strong{font-size:12px;color:var(--purple)}
        .choice p{font-size:10px;color:var(--muted);line-height:1.6;margin-top:4px}
        .lbl{display:block;font-size:9px;font-weight:800;letter-spacing:.4px;color:#766957;margin:14px 0 7px}
        textarea.field{min-height:75px;resize:vertical}
        .verify{display:flex;gap:10px;align-items:flex-start;background:#fff9e8;border:1px solid #f1dfa5;border-radius:9px;padding:12px;font-size:10px;line-height:1.6;color:#6e540c;margin-top:12px}
        .verify input{margin-top:3px}
        .detail-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}

        /* FORM */
        .panel{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:18px}
        .panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:18px}
        .panel-head .t{display:flex;align-items:center;gap:12px}
        .panel-head .t>i{width:38px;height:38px;border-radius:10px;background:var(--purple);color:#fff;display:grid;place-items:center}
        .panel-head h2{font-size:20px}
        .panel-head p{font-size:10px;color:var(--muted);margin-top:4px}
        .form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
        .form-grid .full{grid-column:1/-1}
        .form-grid .lbl{margin-top:0}
        .form-btns{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}

        /* SOP */
        .sop{background:#efe5da;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:18px}
        .sop h2{font-size:19px;margin-bottom:4px;display:flex;align-items:center;gap:10px}
        .sop h2 i{color:var(--green)}
        .sop>p{font-size:10px;color:var(--muted);margin-bottom:16px}
        .sop-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
        .sop-card{background:#fff;border-radius:12px;padding:16px}
        .sop-card .n{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#f0edfc;color:var(--purple);font-family:'Playfair Display',serif;font-weight:700}
        .sop-card h4{font-family:'DM Sans',sans-serif;font-size:13px;font-weight:800;color:var(--purple);margin:12px 0 7px}
        .sop-card p{color:#786c7d;font-size:10px;line-height:1.7}
        .footer{text-align:center;padding:10px;color:var(--muted);font-size:10px}

        @media(max-width:1250px){.stats{grid-template-columns:repeat(2,1fr)}.detail-grid{grid-template-columns:1fr}.sop-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:900px){.sidebar{width:210px}.main{margin-left:210px}.search{display:none}.form-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:650px){.sidebar{position:relative;width:100%;max-height:400px}.main{margin-left:0}.topbar{height:auto;padding:12px;flex-wrap:wrap;gap:10px}.stats,.form-grid,.sop-grid{grid-template-columns:1fr}.page-head,.policy{display:block}.actions{margin-top:12px;justify-content:flex-start}.content{padding:16px 11px}}
        @media print{.sidebar,.topbar,.actions,.tools,.pager,.tabs,.row-actions,#formRetur,.sop,.detail-actions,.footer{display:none!important}.main{margin:0}body{background:#fff}.detail-grid{grid-template-columns:1fr}}
    </style>
</head>

<body><?php
$menuAktif = 'pemilik/retur';
echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]);
?>


    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Retur Barang</b>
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
            <div class="page-head">
                <div>
                    <h1>Retur Barang</h1>
                    <div class="subtitle">Pencatatan, pemeriksaan fisik ketat, dan otorisasi pengembalian barang dari pelanggan maupun klaim retur ke supplier sembako. Stok barang tidak otomatis bertambah hingga verifikasi fisik disetujui resmi oleh Owner.</div>
                </div>
                <div class="actions">
                    <a href="#formRetur" class="btn btn-primary"><i class="fa-solid fa-circle-plus"></i> Catat Retur Baru</a>
                    <?php if (!empty($detail['id_retur'])): ?>
                        <a href="<?= site_url('pemilik/retur/cetak/' . (int) $detail['id_retur']) ?>" target="_blank" class="btn btn-light">
                            <i class="fa-solid fa-file-pdf"></i> Berita Acara Retur (PDF)
                        </a>
                    <?php else: ?>
                        <a href="#daftarRetur" class="btn btn-light">
                            <i class="fa-solid fa-file-lines"></i> Pilih Retur untuk BAR
                        </a>
                    <?php endif; ?>
                    <a href="<?= site_url('pemilik/retur/ekspor') ?>" class="btn btn-yellow"><i class="fa-solid fa-download"></i> Ekspor Laporan Retur</a>
                </div>
            </div>

            <?php if ($msg = session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= esc($msg) ?></div>
            <?php endif; ?>

            <!-- ===== STATISTIK ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">TOTAL RETUR BULAN INI <span class="stat-icon"><i class="fa-solid fa-rotate-left"></i></span></div>
                    <div class="stat-value"><?= $jmlTotal ?> <small>Kasus</small></div>
                    <div class="stat-foot"><span>Kasus tercatat</span><?php if ($tanpaFilter): ?><b><?= $formatRupiah($nilaiTotal) ?></b><?php endif; ?></div>
                </div>
                <div class="stat">
                    <div class="stat-top">MENUNGGU PEMERIKSAAN <span class="stat-icon"><i class="fa-solid fa-hourglass-half"></i></span></div>
                    <div class="stat-value"><?= $jmlMenunggu ?> <small>Kasus</small></div>
                    <div class="stat-foot"><span>Perlu pemeriksaan Owner</span><?php if ($tanpaFilter): ?><b><?= $formatRupiah($nilaiWait) ?></b><?php endif; ?></div>
                </div>
                <div class="stat">
                    <div class="stat-top">RETUR DISETUJUI <span class="stat-icon"><i class="fa-solid fa-circle-check"></i></span></div>
                    <div class="stat-value"><?= $jmlSetuju ?> <small>Kasus</small></div>
                    <div class="stat-foot"><span>Disetujui / selesai</span><?php if ($tanpaFilter): ?><b><?= $formatRupiah($nilaiOk) ?></b><?php endif; ?></div>
                </div>
                <div class="stat">
                    <div class="stat-top">RETUR DITOLAK <span class="stat-icon"><i class="fa-solid fa-circle-xmark"></i></span></div>
                    <div class="stat-value"><?= $jmlTolak ?> <small>Kasus</small></div>
                    <div class="stat-foot"><span>Kasus ditolak</span><?php if ($tanpaFilter): ?><b style="color:var(--red)"><?= $formatRupiah($nilaiNo) ?></b><?php endif; ?></div>
                </div>
            </section>

            <!-- ===== PRINSIP ===== -->
            <section class="policy">
                <div class="policy-icon"><i class="fa-solid fa-gavel"></i></div>
                <div>
                    <h3>Prinsip Otorisasi & Pencegahan Distorsi Stok Grosir Bu Dewi</h3>
                    <p>Persetujuan retur <b>TIDAK otomatis menambah atau mengurangi stok.</b> Pemeriksaan fisik harus dilakukan terlebih dahulu. Keputusan Owner menjadi dasar tindak lanjut. Setiap perubahan stok harus diverifikasi dan dicatat melalui prosedur persediaan yang berlaku.</p>
                </div>
            </section>

            <!-- ===== DAFTAR RETUR ===== -->
            <section class="list-panel" id="daftarRetur">
                <div class="tabs">
                    <?php foreach ($tabs as $key => $label): ?>
                        <a class="tab <?= $statusFilter === $key ? 'active' : '' ?>" href="<?= $urlTab($key) ?>"><?= esc($label) ?></a>
                    <?php endforeach; ?>
                </div>

                <form class="tools" method="get" action="<?= site_url('pemilik/retur') ?>">
                    <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= esc($statusFilter) ?>"><?php endif; ?>
                    <div class="sbox"><i class="fa-solid fa-magnifying-glass"></i><input class="field" type="text" name="q" value="<?= esc($keyword) ?>" placeholder="Cari nomor retur, nama barang, nomor transaksi..."></div>
                    <select id="sumberFilter" class="field" onchange="halaman=1;terapkan()">
                        <option value="">Sumber Retur: Semua</option>
                        <option value="Retur Pelanggan">Retur Pelanggan</option>
                        <option value="Retur Supplier">Retur Supplier</option>
                    </select>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                    <a href="<?= site_url('pemilik/retur') ?>" class="btn btn-light"><i class="fa-solid fa-filter-circle-xmark"></i> Reset Filter</a>
                </form>

                <div class="list-head">
                    <div>
                        <h2><i class="fa-solid fa-clipboard-list"></i> Daftar Audit Retur & Klaim Sembako</h2>
                        <p>Daftar pengajuan retur yang telah tercatat di sistem.</p>
                    </div>
                    <span class="badge b-info">Total <?= count($retur) ?> Kasus</span>
                </div>

                <div class="table-wrap">
                    <table id="tableRetur">
                        <thead>
                            <tr>
                                <th>ID Retur & Tgl</th>
                                <th>No. Transaksi Asal</th>
                                <th>Pihak & Sumber</th>
                                <th>Komoditas & Qty</th>
                                <th>Alasan Retur</th>
                                <th>Status Cek</th>
                                <th>Keputusan Stok</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($retur)): ?>
                                <?php foreach ($retur as $r): ?>
                                    <?php $terpilih = $detail && (string) $detail['id_retur'] === (string) $r['id_retur']; ?>
                                    <tr class="retur-row <?= $terpilih ? 'selected' : '' ?>" data-jenis="<?= esc($r['jenis_retur'], 'attr') ?>">
                                        <td>
                                            <div class="kode"><?= esc($r['kode_retur']) ?></div>
                                            <div class="muted"><?= !empty($r['tanggal_retur']) ? date('d M Y, H:i', strtotime($r['tanggal_retur'])) : '-' ?></div>
                                        </td>
                                        <td><?= esc($r['nomor_transaksi'] ?: '-') ?></td>
                                        <td>
                                            <strong style="color:#35256f"><?= esc($r['pihak_terkait']) ?></strong>
                                            <div class="muted"><?= esc($r['jenis_retur']) ?></div>
                                        </td>
                                        <td>
                                            <div class="nm"><?= esc($r['nama_barang']) ?></div>
                                            <div class="muted"><?= esc($r['jumlah']) ?> <?= esc($r['satuan'] ?? '') ?></div>
                                            <div class="amount">Nilai: <?= $formatRupiah($r['nilai_retur']) ?></div>
                                        </td>
                                        <td><?= esc(mb_strimwidth((string) $r['alasan_retur'], 0, 85, '...')) ?></td>
                                        <td><span class="badge <?= $statusClass($r['status_retur']) ?>"><?= esc($r['status_retur']) ?></span></td>
                                        <td>
                                            <?php if (!empty($r['keputusan_owner'])): ?>
                                                <span class="keputusan"><?= esc($r['keputusan_owner']) ?></span>
                                            <?php else: ?>
                                                <span class="muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="row-actions">
                                                <?php if ($r['status_retur'] === 'Menunggu Pemeriksaan'): ?>
                                                    <a class="btn btn-primary btn-small" href="<?= site_url('pemilik/retur?detail=' . $r['id_retur'] . (($r['jenis_retur'] ?? '') === 'Retur Supplier' ? '&jenis_detail=supplier' : '&jenis_detail=pelanggan')) ?>#detailRetur"><i class="fa-solid fa-eye"></i> Periksa Fisik</a>
                                                <?php else: ?>
                                                    <a class="btn btn-light btn-small" href="<?= site_url('pemilik/retur?detail=' . $r['id_retur'] . (($r['jenis_retur'] ?? '') === 'Retur Supplier' ? '&jenis_detail=supplier' : '&jenis_detail=pelanggan')) ?>#detailRetur"><i class="fa-solid fa-circle-info"></i> Detail</a>
                                                <?php endif; ?>
                                                <a class="btn btn-soft btn-small" href="<?= site_url('pemilik/retur/cetak/' . $r['id_retur']) ?>" target="_blank"><i class="fa-solid fa-print"></i> Cetak BAR</a>
                                                <?php if ($r['status_retur'] === 'Disetujui'): ?>
                                                    <form method="post" action="<?= site_url('pemilik/retur/selesai/' . $r['id_retur']) ?>" onsubmit="return confirm('Tandai retur ini sudah selesai?')">
                                                        <?= csrf_field() ?>
                                                        <button class="btn btn-green btn-small" type="submit" style="width:100%"><i class="fa-solid fa-check"></i> Selesai</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="barisKosong" style="display:none"><td colspan="8" class="empty">Tidak ada retur yang cocok.</td></tr>
                            <?php else: ?>
                                <tr><td colspan="8" class="empty"><i class="fa-solid fa-box-open"></i><p>Belum ada laporan retur barang.</p></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="infoHalaman">Menampilkan 0 data retur barang</div>
                    <div class="pager" id="pager"></div>
                </div>
            </section>

            <!-- ===== INVESTIGASI & KEPUTUSAN ===== -->
            <?php if ($detail): ?>
                <?php $menungguD = $detail['status_retur'] === 'Menunggu Pemeriksaan'; ?>
                <section class="detail" id="detailRetur">
                    <div class="detail-head">
                        <div class="t">
                            <i class="fa-solid fa-magnifying-glass-chart"></i>
                            <div>
                                <small>STUDI KASUS PEMERIKSAAN AKTIF · <?= esc($detail['kode_retur']) ?></small>
                                <h2>Investigasi Fisik & Keputusan Otorisasi Owner</h2>
                                <p>Keputusan Owner menjadi dasar tindak lanjut retur pelanggan maupun klaim kepada supplier.</p>
                            </div>
                        </div>
                        <span class="badge <?= $statusClass($detail['status_retur']) ?>">Status: <?= esc($detail['status_retur']) ?></span>
                    </div>

                    <div class="detail-grid">
                        <div>
                            <div class="box">
                                <h3><i class="fa-solid fa-file-invoice"></i> Data Transaksi Asal & Pihak Terkait</h3>
                                <div class="line"><span>Nomor retur</span><strong><?= esc($detail['kode_retur']) ?></strong></div>
                                <div class="line"><span>Jenis retur</span><strong><?= esc($detail['jenis_retur']) ?></strong></div>
                                <div class="line"><span>No. transaksi / nota</span><strong><?= esc($detail['nomor_transaksi'] ?: '-') ?></strong></div>
                                <div class="line"><span>Pihak terkait</span><strong><?= esc($detail['pihak_terkait']) ?></strong></div>
                                <div class="line"><span>Waktu retur</span><strong><?= !empty($detail['tanggal_retur']) ? date('d M Y, H:i', strtotime($detail['tanggal_retur'])) . ' WIB' : '-' ?></strong></div>
                                <div class="line"><span>Petugas pencatat</span><strong><?= esc($detail['nama_lengkap'] ?? '-') ?></strong></div>
                            </div>

                            <div class="box">
                                <h3><i class="fa-solid fa-box"></i> Barang yang Dikembalikan</h3>
                                <div class="line"><span>Komoditas</span><strong><?= esc($detail['nama_barang']) ?></strong></div>
                                <div class="line"><span>Kode barang (SKU)</span><strong><?= esc($detail['kode_barang']) ?></strong></div>
                                <div class="line"><span>Kuantitas</span><strong><?= esc($detail['jumlah']) ?> <?= esc($detail['satuan'] ?? '') ?></strong></div>
                                <div class="line"><span>Lokasi</span><strong><?= esc($detail['lokasi']) ?></strong></div>
                                <div class="line"><span>Estimasi nilai</span><strong><?= $formatRupiah($detail['nilai_retur']) ?></strong></div>
                                <div class="quote"><b>Alasan retur:</b><?= nl2br(esc($detail['alasan_retur'])) ?></div>
                                <div class="quote"><b>Hasil verifikasi / kondisi barang:</b><?= nl2br(esc($detail['kondisi_barang'] ?? '-')) ?></div>
                            </div>
                        </div>

                        <div class="box" style="background:#fff;margin:0">
                            <div class="form-title"><i class="fa-solid fa-circle-check" style="color:var(--purple)"></i> Otorisasi Keputusan Bu Dewi</div>
                            <div class="form-sub">Pilih tindakan resmi terhadap komoditas retur ini. Keputusan Owner tidak otomatis mengubah stok.</div>

                            <?php if ($menungguD): ?>
                                <form method="post" action="<?= site_url('pemilik/retur/keputusan/' . $detail['id_retur']) ?>" onsubmit="return confirm('Simpan keputusan Owner untuk retur ini?')">
                                    <?= csrf_field() ?>

                                    <label class="choice">
                                        <input type="radio" name="keputusan_owner" value="Restok & Jual Ulang" required>
                                        <div><strong>Disetujui – Restok & Jual Ulang</strong><p>Barang layak jual kembali setelah pemeriksaan fisik dan verifikasi petugas.</p></div>
                                    </label>
                                    <label class="choice">
                                        <input type="radio" name="keputusan_owner" value="Tukar Barang dari Supplier" required>
                                        <div><strong>Disetujui – Tukar Barang dari Supplier</strong><p>Barang diproses untuk penggantian sesuai kesepakatan supplier.</p></div>
                                    </label>
                                    <label class="choice">
                                        <input type="radio" name="keputusan_owner" value="Potong Nilai Tagihan" required>
                                        <div><strong>Disetujui – Potong Nilai Tagihan</strong><p>Nilai retur menjadi dasar penyesuaian tagihan setelah diverifikasi.</p></div>
                                    </label>
                                    <label class="choice">
                                        <input type="radio" name="keputusan_owner" value="Tolak Retur" required>
                                        <div><strong>Tolak Retur</strong><p>Pengajuan tidak memenuhi ketentuan retur toko.</p></div>
                                    </label>

                                    <label class="lbl">INSTRUKSI & CATATAN KHUSUS BU DEWI (OWNER)</label>
                                    <textarea class="field" name="catatan_owner" placeholder="Tuliskan alasan dan instruksi keputusan Owner..."></textarea>

                                    <label class="verify">
                                        <input type="checkbox" required>
                                        <span><b>Otorisasi Pembaruan Stok Sah:</b> Saya mengonfirmasi bahwa kondisi fisik barang telah diverifikasi langsung dan perubahan kartu stok hanya dilakukan sesuai keputusan di atas.</span>
                                    </label>

                                    <div class="detail-actions">
                                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-circle-check"></i> Konfirmasi Keputusan & Perbarui Status</button>
                                        <a class="btn btn-soft" target="_blank" href="<?= site_url('pemilik/retur/cetak/' . $detail['id_retur']) ?>"><i class="fa-solid fa-print"></i> Cetak Form Pemeriksaan</a>
                                        <a class="btn btn-light" href="<?= site_url('pemilik/retur') ?>"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="verify" style="background:#e7f7ee;border-color:#bfe7d0;color:#16734e;display:block">
                                    <b>Keputusan Owner:</b> <?= esc($detail['keputusan_owner'] ?? '-') ?><br><br>
                                    <b>Catatan:</b> <?= nl2br(esc($detail['catatan_owner'] ?? '-')) ?>
                                </div>
                                <div class="detail-actions">
                                    <?php if ($detail['status_retur'] === 'Disetujui' && ($detail['jenis_retur'] ?? '') === 'Retur Pelanggan'): ?>
                                        <div class="verify" style="background:#fff8e5;border-color:#f1dda0;color:#705817;display:block;margin-top:14px">
                                            <b>Pengembalian dana pelanggan</b><br>
                                            Serahkan uang tunai kepada pelanggan terlebih dahulu. Setelah itu catat pengembaliannya di bawah ini. Status berubah menjadi Selesai setelah pencatatan berhasil.
                                        </div>
                                        <form method="post" action="<?= site_url('pemilik/retur/pengembalian-tunai/' . $detail['id_retur']) ?>" onsubmit="return confirm('Pastikan uang tunai sudah diserahkan kepada pelanggan. Simpan pengembalian ini?')">
                                            <?= csrf_field() ?>
                                            <label class="lbl">NOMINAL UANG TUNAI DIKEMBALIKAN (RP)</label>
                                            <input class="field" type="number" name="jumlah_pengembalian" min="0.01" step="0.01" value="<?= esc((string) ($detail['total_retur'] ?? 0)) ?>" required>
                                            <label class="lbl" style="margin-top:10px">CATATAN PENGEMBALIAN</label>
                                            <textarea class="field" name="catatan_pengembalian" rows="2" placeholder="Contoh: Uang tunai telah diserahkan kepada pelanggan."></textarea>
                                            <button class="btn btn-green" type="submit" style="margin-top:12px"><i class="fa-solid fa-money-bill-wave"></i> Catat Pengembalian Tunai</button>
                                        </form>
                                    <?php elseif ($detail['status_retur'] === 'Disetujui' && ($detail['jenis_retur'] ?? '') === 'Retur Supplier'): ?>
                                        <div class="verify" style="background:#fff8e5;border-color:#f1dda0;color:#705817;display:block;margin-top:14px">
                                            <b>Penyelesaian retur supplier</b><br>
                                            Pilih hasil kesepakatan dengan supplier. Status hanya berubah menjadi Selesai setelah dana diterima atau barang pengganti benar-benar diterima dan dicatat.
                                        </div>
                                        <form method="post" action="<?= site_url('pemilik/retur/penyelesaian-supplier/' . $detail['id_retur']) ?>" onsubmit="return confirm('Pastikan dana sudah diterima atau barang pengganti sudah diterima. Simpan penyelesaian retur supplier?')">
                                            <?= csrf_field() ?>
                                            <label class="lbl">JENIS PENYELESAIAN</label>
                                            <select class="field" name="jenis_penyelesaian" id="jenisPenyelesaianSupplier" required>
                                                <option value="">Pilih penyelesaian</option>
                                                <option value="Pengembalian Dana">Pengembalian Dana dari Supplier</option>
                                                <option value="Penggantian Barang">Penggantian Barang dari Supplier</option>
                                            </select>
                                            <div id="formDanaSupplier" style="display:none">
                                                <label class="lbl" style="margin-top:10px">NOMINAL DANA DITERIMA (RP)</label>
                                                <input class="field" type="number" name="jumlah_dana" min="0.01" step="0.01" value="<?= esc((string) ($detail['total_retur'] ?? 0)) ?>">
                                            </div>
                                            <div id="formBarangSupplier" style="display:none">
                                                <label class="lbl" style="margin-top:10px">JUMLAH BARANG PENGGANTI DITERIMA</label>
                                                <input class="field" type="number" name="jumlah_barang_pengganti" min="0.001" step="0.001" value="<?= esc((string) ($detail['jumlah'] ?? 0)) ?>">
                                            </div>
                                            <label class="lbl" style="margin-top:10px">NOMOR REFERENSI / BUKTI</label>
                                            <input class="field" type="text" name="nomor_referensi" placeholder="Nomor bukti transfer atau surat jalan barang pengganti">
                                            <label class="lbl" style="margin-top:10px">CATATAN PENYELESAIAN</label>
                                            <textarea class="field" name="catatan_penyelesaian" rows="2" placeholder="Catatan penerimaan dana atau barang pengganti"></textarea>
                                            <button class="btn btn-green" type="submit" style="margin-top:12px"><i class="fa-solid fa-check"></i> Simpan Penyelesaian Supplier</button>
                                        </form>
                                        <script>
                                        (function () {
                                            const select = document.getElementById('jenisPenyelesaianSupplier');
                                            const dana = document.getElementById('formDanaSupplier');
                                            const barang = document.getElementById('formBarangSupplier');
                                            if (!select || !dana || !barang) return;
                                            function toggleForm() {
                                                const isDana = select.value === 'Pengembalian Dana';
                                                const isBarang = select.value === 'Penggantian Barang';
                                                dana.style.display = isDana ? 'block' : 'none';
                                                barang.style.display = isBarang ? 'block' : 'none';
                                                dana.querySelector('input').required = isDana;
                                                barang.querySelector('input').required = isBarang;
                                            }
                                            select.addEventListener('change', toggleForm);
                                            toggleForm();
                                        })();
                                        </script>
                                    <?php elseif (!empty($detail['penyelesaian_supplier'])): ?>
                                        <div class="verify" style="background:#e7f7ee;border-color:#bfe7d0;color:#16734e;display:block;margin-top:14px">
                                            <b><i class="fa-solid fa-circle-check"></i> Penyelesaian supplier tercatat</b><br>
                                            Jenis: <?= esc($detail['penyelesaian_supplier']['jenis_penyelesaian']) ?><br>
                                            <?php if ($detail['penyelesaian_supplier']['jenis_penyelesaian'] === 'Pengembalian Dana'): ?>
                                                Dana diterima: Rp <?= number_format((float) $detail['penyelesaian_supplier']['jumlah_dana'], 0, ',', '.') ?><br>
                                            <?php else: ?>
                                                Barang pengganti diterima: <?= number_format((float) $detail['penyelesaian_supplier']['jumlah_barang_pengganti'], 3, ',', '.') ?><br>
                                            <?php endif; ?>
                                            Tanggal: <?= esc($detail['penyelesaian_supplier']['tanggal_penyelesaian']) ?><br>
                                            Referensi: <?= esc($detail['penyelesaian_supplier']['nomor_referensi'] ?? '-') ?><br>
                                            Catatan: <?= esc($detail['penyelesaian_supplier']['catatan'] ?? '-') ?>
                                        </div>
                                    <?php elseif (!empty($detail['pengembalian_tunai'])): ?>
                                        <div class="verify" style="background:#e7f7ee;border-color:#bfe7d0;color:#16734e;display:block;margin-top:14px">
                                            <b><i class="fa-solid fa-circle-check"></i> Pengembalian tunai tercatat</b><br>
                                            Nominal: Rp <?= number_format((float) $detail['pengembalian_tunai']['jumlah_pengembalian'], 0, ',', '.') ?><br>
                                            Metode: Tunai<br>
                                            Tanggal: <?= esc($detail['pengembalian_tunai']['tanggal_pengembalian']) ?><br>
                                            Catatan: <?= esc($detail['pengembalian_tunai']['catatan'] ?? '-') ?>
                                        </div>
                                    <?php endif; ?>
                                    <a class="btn btn-soft" target="_blank" href="<?= site_url('pemilik/retur/cetak/' . $detail['id_retur']) ?>"><i class="fa-solid fa-print"></i> Cetak Berita Acara</a>
                                    <a class="btn btn-light" href="<?= site_url('pemilik/retur') ?>"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- ===== FORMULIR RETUR BARU ===== -->
            <section class="panel" id="formRetur">
                <div class="panel-head">
                    <div class="t">
                        <i class="fa-solid fa-clipboard-list"></i>
                        <div>
                            <h2>Formulir Pencatatan Retur Barang Baru</h2>
                            <p>Isi saat barang pertama kali diserahkan oleh pelanggan di kasir atau klaim ke supplier distributor.</p>
                        </div>
                    </div>
                    <span class="badge b-info">Form Standar Kasir & Gudang</span>
                </div>

                <form method="post" action="<?= site_url('pemilik/retur/simpan') ?>" id="formReturBaru">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div>
                            <label class="lbl">SUMBER PENGEMBALIAN *</label>
                            <select class="field" name="jenis_retur" id="jenisRetur" required>
                                <option value="">Pilih sumber retur</option>
                                <option value="Retur Pelanggan">Pelanggan / Warga Toko</option>
                                <option value="Retur Supplier">Supplier / Pemasok</option>
                            </select>
                        </div>
                        <div id="wrapPelanggan">
                            <label class="lbl">PILIH PELANGGAN *</label>
                            <select class="field" id="idPelanggan">
                                <option value="">Pilih pelanggan</option>
                                <?php foreach ($pelanggan as $p): ?>
                                    <option value="<?= (int) $p['id_pelanggan'] ?>"><?= esc($p['nama_pelanggan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div id="wrapSupplier" style="display:none">
                            <label class="lbl">PILIH SUPPLIER *</label>
                            <select class="field" id="idSupplier">
                                <option value="">Pilih supplier</option>
                                <?php foreach ($supplier as $s): ?>
                                    <option value="<?= (int) $s['id_supplier'] ?>"><?= esc($s['nama_supplier']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="full">
                            <label class="lbl">PILIH STRUK PENJUALAN / NOTA PEMBELIAN *</label>
                            <select class="field" id="idTransaksi" disabled>
                                <option value="">Pilih pelanggan atau supplier terlebih dahulu</option>
                            </select>
                            <small id="statusTransaksi" style="display:block;margin-top:6px;color:#928879;font-size:10px">Daftar transaksi akan dimuat otomatis setelah pihak terkait dipilih.</small>
                        </div>
                        <div class="full">
                            <label class="lbl">PILIH BARANG DARI TRANSAKSI *</label>
                            <select class="field" name="id_barang" id="barangRetur" required disabled>
                                <option value="">Pilih transaksi terlebih dahulu</option>
                            </select>
                            <small id="infoBarangRetur" style="display:block;margin-top:6px;color:#928879;font-size:10px">Barang hanya dapat dipilih dari rincian transaksi asal.</small>
                        </div>
                        <div>
                            <label class="lbl">JUMLAH BARANG DIRETUR *</label>
                            <input class="field" type="number" name="jumlah" id="jumlahRetur" min="0.001" step="0.001" placeholder="Contoh: 1" required disabled>
                            <small id="batasJumlah" style="display:block;margin-top:5px;color:#928879;font-size:10px"></small>
                        </div>
                        <div>
                            <label class="lbl">SATUAN</label>
                            <input class="field" type="text" id="satuanRetur" placeholder="Otomatis dari data barang" readonly>
                        </div>
                        <div>
                            <label class="lbl">HARGA SATUAN TRANSAKSI (RP)</label>
                            <input class="field" type="text" id="hargaRetur" placeholder="Otomatis dari nota" readonly>
                        </div>
                        <div>
                            <label class="lbl">ESTIMASI NILAI RETUR (RP) *</label>
                            <input class="field" type="number" name="nilai_retur" id="nilaiRetur" min="0" step="0.01" value="0" required readonly>
                        </div>
                        <div>
                            <label class="lbl">LOKASI BARANG *</label>
                            <select class="field" name="lokasi" required>
                                <option value="">Pilih lokasi</option>
                                <option value="Toko">Toko</option>
                                <option value="Gudang">Gudang</option>
                                <option value="Meja Retur">Meja Retur</option>
                            </select>
                        </div>
                        <div>
                            <label class="lbl">TGL. & JAM PENERIMAAN</label>
                            <input class="field" type="text" value="<?= date('d/m/Y H:i') ?>" readonly>
                        </div>
                        <div class="full">
                            <label class="lbl">ALASAN PENGEMBALIAN *</label>
                            <textarea class="field" name="alasan_retur" placeholder="Contoh: Barang rusak saat diterima, kemasan bocor, jumlah tidak sesuai..." required></textarea>
                        </div>
                        <div class="full">
                            <label class="lbl">KONDISI FISIK BARANG SAAT DITERIMA</label>
                            <textarea class="field" name="kondisi_barang" placeholder="Jelaskan kondisi fisik barang, kemasan, segel, dan hasil pemeriksaan awal..."></textarea>
                        </div>
                    </div>
                    <input type="hidden" name="id_pelanggan" id="postIdPelanggan">
                    <input type="hidden" name="id_supplier" id="postIdSupplier">
                    <input type="hidden" name="id_penjualan" id="postIdPenjualan">
                    <input type="hidden" name="id_pembelian" id="postIdPembelian">
                    <label class="verify">
                        <input type="checkbox" required>
                        <span><b>Pernyataan Integritas Stok:</b> Saya menyatakan barang telah diperiksa dan data retur sesuai kondisi sebenarnya. Barang fisik <b>belum ditambahkan atau dikurangi dari stok</b> hingga proses verifikasi dan keputusan Owner selesai.</span>
                    </label>
                    <div class="form-btns">
                        <button type="reset" class="btn btn-soft" id="resetFormRetur">Reset Formulir</button>
                        <button type="submit" class="btn btn-primary" id="simpanRetur" disabled><i class="fa-solid fa-floppy-disk"></i> Simpan Laporan Pengajuan Retur</button>
                    </div>
                </form>
            </section>

            <!-- ===== SOP ===== -->
            <section class="sop">
                <h2><i class="fa-solid fa-shield-halved"></i> Standar Operasional Prosedur (SOP) 4 Pilar Retur Grosir Bu Dewi</h2>
                <p>Audit dan kontrol mutu toko.</p>
                <div class="sop-grid">
                    <div class="sop-card"><span class="n">01</span><h4>Batas Klaim 24 Jam</h4><p>Pengajuan retur diperiksa berdasarkan ketentuan transaksi dan kebijakan toko.</p></div>
                    <div class="sop-card"><span class="n">02</span><h4>Pemeriksaan Segel Fisik</h4><p>Petugas wajib memeriksa kondisi segel, kemasan, jumlah, dan kondisi barang.</p></div>
                    <div class="sop-card"><span class="n">03</span><h4>Stok Tidak Otomatis Tambah</h4><p>Barang retur tidak langsung masuk persediaan sebelum verifikasi dan keputusan Owner.</p></div>
                    <div class="sop-card"><span class="n">04</span><h4>Transparansi Saldo & Bon</h4><p>Setiap nilai retur dicatat sebagai dokumentasi untuk proses penyesuaian yang sah.</p></div>
                </div>
            </section>

            <footer class="footer">© <?= date('Y') ?> Grosir Bu Dewi · Sistem Manajemen Persediaan</footer>
        </div>
    </main>

    <script>
        // ===== FORM RETUR OTOMATIS BERDASARKAN NOTA ASAL =====
        (() => {
            const form = document.getElementById('formReturBaru');
            if (!form) return;

            const jenis = document.getElementById('jenisRetur');
            const pelanggan = document.getElementById('idPelanggan');
            const supplier = document.getElementById('idSupplier');
            const transaksi = document.getElementById('idTransaksi');
            const barang = document.getElementById('barangRetur');
            const jumlah = document.getElementById('jumlahRetur');
            const nilai = document.getElementById('nilaiRetur');
            const satuan = document.getElementById('satuanRetur');
            const harga = document.getElementById('hargaRetur');
            const tombolSimpan = document.getElementById('simpanRetur');
            const status = document.getElementById('statusTransaksi');
            const infoBarang = document.getElementById('infoBarangRetur');
            const batasJumlah = document.getElementById('batasJumlah');
            const base = <?= json_encode(rtrim(site_url('pemilik/retur'), '/')) ?>;

            let barangAktif = null;
            let requestCounter = 0;

            const formatAngka = n => new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(Number(n || 0));

            function kosongkanBarang() {
                barangAktif = null;
                barang.innerHTML = '<option value="">Pilih transaksi terlebih dahulu</option>';
                barang.disabled = true;
                jumlah.value = '';
                jumlah.disabled = true;
                jumlah.removeAttribute('max');
                satuan.value = '';
                harga.value = '';
                nilai.value = '0';
                batasJumlah.textContent = '';
                infoBarang.textContent = 'Barang hanya dapat dipilih dari rincian transaksi asal.';
                tombolSimpan.disabled = true;
            }

            function kosongkanTransaksi(teks = 'Pilih pihak terkait terlebih dahulu') {
                transaksi.innerHTML = `<option value="">${teks}</option>`;
                transaksi.disabled = true;
                kosongkanBarang();
                document.getElementById('postIdPenjualan').value = '';
                document.getElementById('postIdPembelian').value = '';
            }

            function ubahJenis() {
                const isSupplier = jenis.value === 'Retur Supplier';
                document.getElementById('wrapSupplier').style.display = isSupplier ? '' : 'none';
                document.getElementById('wrapPelanggan').style.display = isSupplier ? 'none' : '';
                pelanggan.required = !isSupplier && jenis.value !== '';
                supplier.required = isSupplier;
                pelanggan.value = '';
                supplier.value = '';
                document.getElementById('postIdPelanggan').value = '';
                document.getElementById('postIdSupplier').value = '';
                kosongkanTransaksi();
                status.textContent = 'Pilih pihak terkait untuk memuat transaksi yang pernah tercatat.';
            }

            async function muatTransaksi() {
                const isSupplier = jenis.value === 'Retur Supplier';
                const pihakId = isSupplier ? supplier.value : pelanggan.value;
                const thisRequest = ++requestCounter;
                document.getElementById('postIdPelanggan').value = isSupplier ? '' : pihakId;
                document.getElementById('postIdSupplier').value = isSupplier ? pihakId : '';
                kosongkanTransaksi('Memuat daftar transaksi...');
                if (!jenis.value || !pihakId) return;

                status.textContent = 'Sedang mengambil transaksi dari database...';
                try {
                    const url = isSupplier
                        ? `${base}/ajax/supplier/${encodeURIComponent(pihakId)}/nota`
                        : `${base}/ajax/pelanggan/${encodeURIComponent(pihakId)}/struk`;
                    const response = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const result = await response.json();
                    if (thisRequest !== requestCounter) return;
                    if (!result.success) throw new Error(result.message || 'Gagal memuat transaksi.');

                    transaksi.innerHTML = '<option value="">Pilih nota transaksi</option>';
                    (result.data || []).forEach(row => {
                        const opt = document.createElement('option');
                        opt.value = isSupplier ? row.id_pembelian : row.id_penjualan;
                        const nomor = isSupplier ? (row.no_faktur || row.kode_pembelian || ('Pembelian #' + row.id_pembelian)) : (row.no_nota || ('Penjualan #' + row.id_penjualan));
                        const tanggalRow = isSupplier ? row.tanggal_pembelian : row.tanggal_penjualan;
                        opt.textContent = `${nomor} · ${tanggalRow || ''}`;
                        transaksi.appendChild(opt);
                    });
                    transaksi.disabled = false;
                    status.textContent = (result.data || []).length
                        ? `${result.data.length} transaksi ditemukan. Pilih nota asal barang retur.`
                        : 'Tidak ada transaksi untuk pihak ini pada toko yang dipilih.';
                    if (!(result.data || []).length) transaksi.innerHTML = '<option value="">Tidak ada transaksi ditemukan</option>';
                } catch (error) {
                    kosongkanTransaksi('Gagal memuat transaksi');
                    status.textContent = error.message;
                }
            }

            async function muatDetailTransaksi() {
                const isSupplier = jenis.value === 'Retur Supplier';
                const pihakId = isSupplier ? supplier.value : pelanggan.value;
                const transaksiId = transaksi.value;
                const thisRequest = ++requestCounter;
                kosongkanBarang();
                if (!pihakId || !transaksiId) return;

                status.textContent = 'Memuat rincian barang dari nota...';
                try {
                    const url = isSupplier
                        ? `${base}/ajax/supplier/${encodeURIComponent(pihakId)}/nota/${encodeURIComponent(transaksiId)}`
                        : `${base}/ajax/pelanggan/${encodeURIComponent(pihakId)}/struk/${encodeURIComponent(transaksiId)}`;
                    const response = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const result = await response.json();
                    if (thisRequest !== requestCounter) return;
                    if (!result.success) throw new Error(result.message || 'Gagal memuat rincian nota.');

                    const items = result.data?.items || [];
                    barang.innerHTML = '<option value="">Pilih barang dari nota</option>';
                    items.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = item.id_barang;
                        opt.textContent = `${item.kode_barang || ''} · ${item.nama_barang || 'Barang'} · jumlah nota: ${formatAngka(item.jumlah)}`;
                        opt.dataset.max = item.jumlah;
                        opt.dataset.price = isSupplier ? item.harga_beli : item.harga_satuan;
                        opt.dataset.unit = item.singkatan || item.nama_satuan || '';
                        opt.dataset.name = item.nama_barang || '';
                        barang.appendChild(opt);
                    });
                    barang.disabled = items.length === 0;
                    if (isSupplier) document.getElementById('postIdPembelian').value = transaksiId;
                    else document.getElementById('postIdPenjualan').value = transaksiId;
                    status.textContent = items.length ? 'Rincian nota berhasil dimuat. Pilih barang yang akan diretur.' : 'Nota ini tidak memiliki rincian barang.';
                } catch (error) {
                    status.textContent = error.message;
                    kosongkanBarang();
                }
            }

            function hitungNilai() {
                if (!barangAktif) {
                    nilai.value = '0';
                    tombolSimpan.disabled = true;
                    return;
                }
                const qty = Number(jumlah.value || 0);
                const max = Number(barangAktif.max || 0);
                jumlah.setCustomValidity(qty > max ? `Jumlah retur tidak boleh melebihi ${formatAngka(max)}.` : '');
                const estimasi = Number(barangAktif.price || 0) * qty;
                nilai.value = estimasi.toFixed(2);
                tombolSimpan.disabled = !(qty > 0 && qty <= max && Number.isFinite(qty));
            }

            jenis.addEventListener('change', ubahJenis);
            pelanggan.addEventListener('change', muatTransaksi);
            supplier.addEventListener('change', muatTransaksi);
            transaksi.addEventListener('change', muatDetailTransaksi);

            barang.addEventListener('change', () => {
                const opt = barang.selectedOptions[0];
                if (!opt || !opt.value) {
                    kosongkanBarang();
                    return;
                }
                barangAktif = {max: Number(opt.dataset.max || 0), price: Number(opt.dataset.price || 0)};
                jumlah.disabled = false;

                // Default jumlah retur mengikuti jumlah barang pada nota asal.
                // Pengguna masih dapat mengurangi jumlahnya, tetapi tidak boleh melebihi nota.
                jumlah.min = '0.001';
                jumlah.max = String(barangAktif.max);
                jumlah.value = String(barangAktif.max);

                satuan.value = opt.dataset.unit || '';
                harga.value = formatAngka(barangAktif.price);
                batasJumlah.textContent = `Jumlah pada nota: ${formatAngka(barangAktif.max)} ${opt.dataset.unit || ''}. Jumlah retur otomatis diisi sesuai nota dan dapat dikurangi.`;
                infoBarang.textContent = `Barang terpilih: ${opt.dataset.name}. Estimasi dihitung dari harga transaksi produk × jumlah retur.`;
                hitungNilai();
            });

            jumlah.addEventListener('input', hitungNilai);
            form.addEventListener('reset', () => setTimeout(() => {
                jenis.value = '';
                ubahJenis();
                status.textContent = 'Daftar transaksi akan dimuat otomatis setelah pihak terkait dipilih.';
            }, 0));

            form.addEventListener('submit', event => {
                const isSupplier = jenis.value === 'Retur Supplier';
                const pihakId = isSupplier ? supplier.value : pelanggan.value;
                if (!jenis.value || !pihakId || !transaksi.value || !barang.value || !barangAktif) {
                    event.preventDefault();
                    alert('Lengkapi sumber retur, pihak terkait, nota transaksi, dan barang dari nota.');
                    return;
                }
                if (!(Number(jumlah.value) > 0) || Number(jumlah.value) > barangAktif.max) {
                    event.preventDefault();
                    alert('Jumlah retur harus lebih dari nol dan tidak boleh melebihi jumlah pada nota asal.');
                    jumlah.focus();
                }
            });

            ubahJenis();
        })();

        // ===== FILTER SUMBER + PAGINASI (sisi browser, dari data yang sama) =====
        const pager = document.getElementById('pager');
        const infoHalaman = document.getElementById('infoHalaman');
        const barisKosong = document.getElementById('barisKosong');
        const sumber = document.getElementById('sumberFilter');
        let halaman = 1, perHalaman = 6;

        function terapkan() {
            const rows = Array.from(document.querySelectorAll('.retur-row'));
            const cocok = rows.filter(r => !sumber.value || r.dataset.jenis === sumber.value);
            const jumlah = cocok.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rows.forEach(r => r.style.display = 'none');
            cocok.slice(awal, akhir).forEach(r => r.style.display = '');
            if (barisKosong) barisKosong.style.display = jumlah === 0 ? '' : 'none';

            if (infoHalaman) {
                infoHalaman.innerHTML = jumlah === 0 ? 'Menampilkan 0 data retur barang'
                    : 'Menampilkan <b>' + (awal + 1) + ' - ' + akhir + '</b> dari <b>' + jumlah + '</b> data retur barang';
            }

            pager.innerHTML = '';
            if (totalHal <= 1) return;
            const tombol = (label, hal, aktif, mati) => {
                const b = document.createElement('button');
                b.type = 'button'; b.textContent = label;
                if (aktif) b.classList.add('active');
                if (mati) b.disabled = true;
                b.addEventListener('click', () => { halaman = hal; terapkan(); });
                pager.appendChild(b);
            };
            tombol('‹', halaman - 1, false, halaman === 1);
            for (let i = 1; i <= totalHal; i++) tombol(String(i), i, i === halaman, false);
            tombol('›', halaman + 1, false, halaman === totalHal);
        }

        if (sumber) {
            window.addEventListener('beforeprint', () => { perHalaman = 100000; terapkan(); });
            window.addEventListener('afterprint', () => { perHalaman = 6; terapkan(); });
            terapkan();
        }

        <?php if ($detail): ?>
            document.getElementById('detailRetur')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        <?php endif; ?>
    </script>
</body>

</html>