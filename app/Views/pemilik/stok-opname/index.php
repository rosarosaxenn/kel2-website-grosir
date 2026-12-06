<?php
helper(['url', 'form']);

// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$barang        = $barang ?? [];
$sesi          = $sesi ?? [];
$ringkasan     = $ringkasan ?? [];
$detail        = $detail ?? null;
$statusFilter  = $statusFilter ?? '';
$keyword       = $keyword ?? '';
$tanggalFilter = $tanggalFilter ?? '';

$angka = static fn($n) => number_format((float) $n, 2, ',', '.');
$kodeSo = static fn($tgl, $id) => 'SO-' . date('Y', strtotime($tgl)) . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);

$statusClass = static function ($s) {
    if ($s === 'Menunggu Persetujuan') return 'b-wait';
    if ($s === 'Selesai') return 'b-ok';
    if ($s === 'Ditolak') return 'b-no';
    if ($s === 'Perlu Penghitungan Ulang') return 'b-warn';
    return 'b-info';
};

$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

$jmlTotal    = (int) ($ringkasan['total'] ?? 0);
$jmlDraft    = (int) ($ringkasan['draft'] ?? 0);
$jmlMenunggu = (int) ($ringkasan['menunggu'] ?? 0);
$jmlSelesai  = (int) ($ringkasan['selesai'] ?? 0);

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
$menuAktif = 'pemilik/stok-opname';

$tabs = [
    ''                     => 'Semua Sesi (' . $jmlTotal . ')',
    'Draft'                => 'Sedang Berlangsung (' . $jmlDraft . ')',
    'Menunggu Persetujuan' => 'Menunggu Persetujuan (' . $jmlMenunggu . ')',
    'Selesai'              => 'Selesai (' . $jmlSelesai . ')',
];
$urlTab = static function ($k) use ($keyword, $tanggalFilter) {
    $q = array_filter(['status' => $k, 'q' => $keyword, 'tanggal' => $tanggalFilter], fn($v) => $v !== '' && $v !== null);
    return site_url('pemilik/stok-opname') . ($q ? '?' . http_build_query($q) : '');
};

// ringkasan selisih untuk sesi terpilih (dari item nyata)
$bisaEdit = false; $sumKurang = 0; $sumLebih = 0;
if ($detail) {
    $bisaEdit = in_array($detail['status_opname'], ['Draft', 'Perlu Penghitungan Ulang'], true);
    foreach (($detail['items'] ?? []) as $it) {
        $s = (float) $it['selisih'];
        if ($s < 0) $sumKurang += $s; elseif ($s > 0) $sumLebih += $s;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Opname | Grosir Bu Dewi</title>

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
        .page-head{display:flex;flex-direction:column;justify-content:flex-start;align-items:flex-start;gap:12px;margin-bottom:20px}
        .page-head>div:first-child{width:100%}
        .page-head .actions{width:100%;justify-content:flex-start;align-items:center}
        h1{font-size:29px;margin-bottom:6px}
        .subtitle{font-size:11px;color:var(--muted);line-height:1.7;max-width:640px}
        .actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end}
        .btn{border:0;border-radius:8px;padding:10px 14px;font-weight:800;font-size:10px;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap}
        .btn-primary{background:var(--purple);color:#fff}.btn-primary:hover{background:var(--purple2)}
        .btn-yellow{background:var(--yellow);color:var(--purple)}
        .btn-light{background:#fff;color:var(--purple);border:1px solid var(--border)}
        .btn-soft{background:#f3efe9;color:var(--purple)}
        .btn-red{background:#ffe0dd;color:#c33737}
        .btn-small{padding:7px 11px;font-size:9px}
        .alert{padding:12px 15px;border-radius:9px;margin-bottom:14px;font-size:11px}
        .alert-success{background:#e7f7ee;color:#16734e}
        .alert-error{background:#fff0ef;color:#c43b3b}

        /* STATS */
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}
        .stat{background:#fff;border:1px solid var(--border);border-radius:14px;padding:18px;min-height:120px}
        .stat-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;font-size:9px;color:#927d68;font-weight:800;letter-spacing:.5px;line-height:1.5}
        .stat-icon{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex-shrink:0}
        .stat:nth-child(1) .stat-icon{background:#f0edfc;color:var(--purple)}
        .stat:nth-child(2) .stat-icon{background:#fff3cf;color:#a17b12}
        .stat:nth-child(3) .stat-icon{background:#fff0ed;color:#d84d43}
        .stat:nth-child(4) .stat-icon{background:#e7f7f0;color:#159b72}
        .stat-value{font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:#39266f;margin-top:12px}
        .stat-desc{font-size:9px;color:var(--muted);margin-top:8px;line-height:1.5}

        /* PRINSIP */
        .principle{background:linear-gradient(110deg,#30216f,#4b3693);border-radius:14px;padding:20px 22px;color:#fff;margin-bottom:18px}
        .principle-top{display:flex;align-items:center;gap:12px;margin-bottom:14px}
        .principle-icon{width:40px;height:40px;background:var(--yellow);color:var(--purple);border-radius:10px;display:grid;place-items:center}
        .principle-top small{display:inline-block;background:var(--yellow);color:var(--purple);font-size:8px;font-weight:800;padding:3px 8px;border-radius:5px}
        .principle h3{color:var(--yellow);font-family:'DM Sans',sans-serif;font-size:13px;margin-top:4px}
        .principle-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
        .principle-item{background:#ffffff14;border:1px solid #ffffff1c;border-radius:10px;padding:14px}
        .principle-item strong{display:flex;align-items:center;gap:8px;color:#fff;font-size:12px;margin-bottom:8px}
        .principle-item .num{width:20px;height:20px;border-radius:50%;background:var(--yellow);color:var(--purple);display:grid;place-items:center;font-size:10px;font-weight:800}
        .principle-item p{font-size:10px;color:#e6e0f3;line-height:1.7}

        /* LIST */
        .list-panel{background:#fbf6ef;border:1px solid var(--border);border-radius:14px;padding:18px;margin-bottom:18px}
        .tabs{display:inline-flex;gap:4px;background:#fff;border:1px solid var(--border);padding:4px;border-radius:9px;flex-wrap:wrap;margin-bottom:10px}
        .tab{padding:9px 14px;border-radius:6px;color:#927c63;font-size:10px;font-weight:700;white-space:nowrap}
        .tab.active{background:var(--purple);color:#fff;font-weight:800}
        .sync{font-size:9px;color:#766957;font-weight:700;margin-bottom:12px}
        .tools{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
        .field{width:100%;padding:11px 12px;border:1px solid var(--border);border-radius:8px;background:#fcf9f6;color:var(--purple);outline:none;font-size:10px}
        .field:focus{border-color:var(--purple2);box-shadow:0 0 0 3px #49358e15}
        .field[readonly]{background:#f1eee9;color:#6f6578}
        .tools .sbox{flex:1 1 280px;position:relative}
        .tools .sbox i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#a29589;font-size:11px}
        .tools .sbox .field{padding-left:32px;background:#fff}
        .tools input[type=date].field{flex:0 0 170px;width:170px;background:#fff}
        .list-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px;flex-wrap:wrap}
        .list-head h2{font-size:18px}
        .list-head p{font-size:10px;color:var(--muted);margin-top:4px}
        .table-wrap{overflow-x:auto;border-radius:11px}
        table{width:100%;border-collapse:collapse;min-width:900px}
        thead{background:#f3e9dd}
        th{text-align:left;padding:13px 12px;font-size:9px;color:#78695b;text-transform:uppercase;letter-spacing:.4px}
        td{padding:15px 12px;border-top:1px solid #f0e6da;font-size:10px;vertical-align:top;color:#685f70;background:#fff}
        tbody tr:hover td{background:#fffaf4}
        tr.selected td{background:#fff6d6}
        .kode{font-weight:800;color:var(--purple);font-size:10px}
        .muted{font-size:9px;color:var(--muted);line-height:1.5;margin-top:3px}
        .nm{font-family:'Playfair Display',serif;font-size:13px;font-weight:700;color:#35256f}
        .badge{display:inline-block;padding:6px 11px;border-radius:20px;font-size:9px;font-weight:800;white-space:normal;text-align:center}
        .b-wait{background:#fff0b7;color:#6e540c}
        .b-ok{background:#d9f5e9;color:#08764e}
        .b-no{background:#ffe0dd;color:#c33737}
        .b-warn{background:#ffe9cf;color:#a65c13}
        .b-info{background:#eee9fa;color:var(--purple)}
        .row-actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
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
        .detail-head small{display:block;font-size:9px;font-weight:800;letter-spacing:.8px;color:#a27a1b;margin-bottom:4px}
        .detail-head h2{font-size:19px}
        .info{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;background:#fbf6ef;border:1px solid var(--border);border-radius:12px;padding:16px;margin-bottom:16px}
        .info span{display:block;font-size:9px;color:var(--muted);margin-bottom:5px}
        .info strong{font-size:11px;color:#35256f;line-height:1.5}
        .sum3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:16px 0}
        .sum-card{background:#fbf6ef;border:1px solid var(--border);border-radius:12px;padding:16px}
        .sum-card span{display:block;font-size:9px;font-weight:800;color:#766957;margin-bottom:6px}
        .sum-card strong{font-family:'Playfair Display',serif;font-size:22px}
        .neg{color:#c43d4b}.pos{color:#23815a}
        .note{background:#fff3d7;color:#705a17;padding:12px;border-radius:8px;font-size:10px;line-height:1.7;margin-top:12px}
        .box{background:#fbf6ef;border:1px solid var(--border);border-radius:12px;padding:18px;margin-top:16px}
        .box h3{font-size:16px;margin-bottom:14px}
        .choice{display:flex;gap:11px;align-items:flex-start;padding:14px;background:#fff;border:1px solid var(--border);border-radius:10px;margin-bottom:9px;cursor:pointer}
        .choice:has(input:checked){border-color:var(--purple);background:#f3f0fb}
        .choice input{margin-top:3px}
        .choice strong{font-size:12px;color:var(--purple)}
        .choice p{font-size:10px;color:var(--muted);line-height:1.6;margin-top:4px}
        .lbl{display:block;font-size:9px;font-weight:800;letter-spacing:.4px;color:#766957;margin:14px 0 7px}
        textarea.field{min-height:75px;resize:vertical}
        .verify{display:flex;gap:10px;align-items:flex-start;background:#fff9e8;border:1px solid #f1dfa5;border-radius:9px;padding:12px;font-size:10px;line-height:1.6;color:#6e540c;margin-top:12px}
        .verify input{margin-top:3px}
        .detail-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;align-items:center}
        .form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
        .form-grid .full{grid-column:1/-1}
        .form-grid .lbl{margin-top:0}

        /* FORM */
        .panel{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:18px}
        .panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:18px}
        .panel-head small{display:block;font-size:9px;font-weight:800;letter-spacing:.8px;color:#a27a1b;margin-bottom:4px}
        .panel-head h2{font-size:20px}
        .panel-head p{font-size:10px;color:var(--muted);margin-top:4px}
        .form-btns{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}

        /* SOP */
        .sop{margin-bottom:18px}
        .sop small{display:block;font-size:9px;font-weight:800;letter-spacing:.8px;color:#766957;margin-bottom:4px}
        .sop h2{font-size:20px;margin-bottom:14px}
        .sop-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
        .sop-card{background:#fff;border:1px solid var(--border);border-radius:12px;padding:16px}
        .sop-card .n{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#f0edfc;color:var(--purple);font-family:'Playfair Display',serif;font-weight:700}
        .sop-card h4{font-family:'DM Sans',sans-serif;font-size:13px;font-weight:800;color:var(--purple);margin:12px 0 7px}
        .sop-card p{color:#786c7d;font-size:10px;line-height:1.7}
        .footer{text-align:center;padding:10px;color:var(--muted);font-size:10px}

        @media(max-width:1250px){.stats{grid-template-columns:repeat(2,1fr)}.sop-grid{grid-template-columns:repeat(2,1fr)}.info{grid-template-columns:1fr 1fr}}
        @media(max-width:900px){.sidebar{width:210px}.main{margin-left:210px}.search{display:none}.principle-grid,.sum3{grid-template-columns:1fr}.form-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:650px){.sidebar{position:relative;width:100%;max-height:400px}.main{margin-left:0}.topbar{height:auto;padding:12px;flex-wrap:wrap;gap:10px}.stats,.form-grid,.sop-grid,.info{grid-template-columns:1fr}.page-head{display:flex;flex-direction:column;align-items:flex-start}.actions{width:100%;margin-top:0;justify-content:flex-start}.content{padding:16px 11px}}
        @media print{.sidebar,.topbar,.actions,.tools,.pager,.tabs,.sync,.row-actions,#formSesiBaru,.sop,.detail-actions,.box form,.footer{display:none!important}.main{margin:0}body{background:#fff}}
    </style>
</head>

<body><?php
$menuAktif = 'pemilik/stok-opname';
echo view('partials/pemilik/sidebar', ['menuAktif' => $menuAktif]);
?>


    <main class="main">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Stok Opname</b>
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
                    <h1>Stok Opname Persediaan</h1>
                    <div class="subtitle">Audit fisik berkala untuk membandingkan jumlah fisik di rak toko dan gudang dengan saldo sistem. Setiap selisih harus diperiksa, dan perubahan saldo stok hanya terjadi setelah verifikasi resmi Owner.</div>
                </div>
                <div class="actions">
                    <?php if ($detail): ?>
                        <a href="<?= site_url('pemilik/stok-opname/cetak/' . $detail['id_opname']) ?>" class="btn btn-light">
                            <i class="fa-solid fa-file-lines"></i> Berita Acara PDF
                        </a>
                    <?php else: ?>
                        <a href="#daftarSesi" class="btn btn-light">
                            <i class="fa-solid fa-file-lines"></i> Pilih Sesi untuk BAO
                        </a>
                    <?php endif; ?>
                    <a href="<?= site_url('pemilik/stok-opname/ekspor') ?>" class="btn btn-yellow"><i class="fa-solid fa-download"></i> Ekspor Laporan</a>
                    <button type="button" class="btn btn-primary" onclick="bukaSesiBaru()"><i class="fa-solid fa-plus"></i> Sesi Baru</button>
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
                    <div class="stat-top">TOTAL SESI OPNAME <span class="stat-icon"><i class="fa-solid fa-clipboard-list"></i></span></div>
                    <div class="stat-value"><?= $jmlTotal ?> Sesi</div>
                    <div class="stat-desc">Seluruh sesi audit</div>
                </div>
                <div class="stat">
                    <div class="stat-top">SEDANG BERLANGSUNG <span class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></span></div>
                    <div class="stat-value"><?= $jmlDraft ?> Sesi</div>
                    <div class="stat-desc">Input hasil penghitungan</div>
                </div>
                <div class="stat">
                    <div class="stat-top">MENUNGGU PERSETUJUAN <span class="stat-icon"><i class="fa-solid fa-hourglass-half"></i></span></div>
                    <div class="stat-value"><?= $jmlMenunggu ?> Sesi</div>
                    <div class="stat-desc">Perlu keputusan Owner</div>
                </div>
                <div class="stat">
                    <div class="stat-top">SELESAI & DISAHKAN <span class="stat-icon"><i class="fa-solid fa-circle-check"></i></span></div>
                    <div class="stat-value"><?= $jmlSelesai ?> Sesi</div>
                    <div class="stat-desc">Sudah diverifikasi</div>
                </div>
            </section>

            <!-- ===== PRINSIP ===== -->
            <section class="principle">
                <div class="principle-top">
                    <div class="principle-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <small>SOP OWNER & KASIR GUDANG</small>
                        <h3>Prinsip Audit & Kontrol Stok</h3>
                    </div>
                </div>
                <div class="principle-grid">
                    <div class="principle-item"><strong><span class="num">1</span> Isolasi Transaksi</strong><p>Pastikan transaksi penjualan dan pembelian terkendali selama penghitungan agar angka fisik tidak berubah tanpa pencatatan.</p></div>
                    <div class="principle-item"><strong><span class="num">2</span> Fisik Riil Tanpa Asumsi</strong><p>Hitung jumlah barang secara nyata, periksa kemasan, satuan, dan lokasi penyimpanan.</p></div>
                    <div class="principle-item"><strong><span class="num">3</span> Otorisasi Tunggal Pemilik</strong><p>Hasil selisih tidak langsung mengubah saldo. Penyesuaian dilakukan setelah keputusan resmi Owner.</p></div>
                </div>
            </section>

            <!-- ===== DAFTAR SESI ===== -->
            <section class="list-panel" id="daftarSesi">
                <div class="tabs">
                    <?php foreach ($tabs as $key => $label): ?>
                        <a class="tab <?= $statusFilter === $key ? 'active' : '' ?>" href="<?= $urlTab($key) ?>"><?= esc($label) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="sync">Database Audit Sinkron · <?= date('d M Y H:i') ?> WIB</div>

                <form class="tools" method="get" action="<?= site_url('pemilik/stok-opname') ?>">
                    <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= esc($statusFilter) ?>"><?php endif; ?>
                    <div class="sbox"><i class="fa-solid fa-magnifying-glass"></i><input class="field" name="q" value="<?= esc($keyword) ?>" placeholder="Cari ID opname, nama petugas, catatan..."></div>
                    <input class="field" type="date" name="tanggal" value="<?= esc($tanggalFilter) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                    <a href="<?= site_url('pemilik/stok-opname') ?>" class="btn btn-light"><i class="fa-solid fa-rotate"></i> Reset Filter</a>
                </form>

                <div class="list-head">
                    <div>
                        <h2>Daftar Sesi Audit Persediaan</h2>
                        <p>Klik salah satu sesi untuk meninjau rincian selisih dan memutuskan eksekusi buku.</p>
                    </div>
                    <?php if ($detail): ?><span class="badge b-wait">Sesi Aktif Diinvestigasi: <?= $kodeSo($detail['tanggal_opname'], $detail['id_opname']) ?></span><?php endif; ?>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID & Tanggal</th>
                                <th>Lokasi / Rak</th>
                                <th>Petugas Pemeriksa</th>
                                <th>Jumlah Item</th>
                                <th>Status Selisih</th>
                                <th>Status Opname</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($sesi)): ?>
                                <?php foreach ($sesi as $row): ?>
                                    <?php $terpilih = $detail && (string) $detail['id_opname'] === (string) $row['id_opname']; ?>
                                    <tr class="sesi-row <?= $terpilih ? 'selected' : '' ?>">
                                        <td>
                                            <div class="kode"><?= $kodeSo($row['tanggal_opname'], $row['id_opname']) ?></div>
                                            <div class="muted"><?= date('d M Y', strtotime($row['tanggal_opname'])) ?></div>
                                        </td>
                                        <td><div class="nm" style="font-size:12px">Gudang / Toko</div></td>
                                        <td><?= esc($row['nama_petugas']) ?></td>
                                        <td><strong style="color:#35256f"><?= (int) $row['jumlah_item'] ?> Item</strong></td>
                                        <td>
                                            <strong style="color:#35256f"><?= $angka($row['total_selisih_item']) ?></strong>
                                            <div class="muted">Kurang: <?= $angka($row['total_kurang']) ?> · Lebih: <?= $angka($row['total_lebih']) ?></div>
                                        </td>
                                        <td><span class="badge <?= $statusClass($row['status_opname']) ?>"><?= esc($row['status_opname']) ?></span></td>
                                        <td>
                                            <div class="row-actions">
                                                <a class="btn btn-primary btn-small" href="<?= site_url('pemilik/stok-opname?detail=' . $row['id_opname']) ?>#detailSesi"><i class="fa-solid fa-eye"></i> Lihat BAO</a>
                                                <?php if (in_array($row['status_opname'], ['Draft', 'Perlu Penghitungan Ulang'], true)): ?>
                                                    <a class="btn btn-yellow btn-small" href="<?= site_url('pemilik/stok-opname?detail=' . $row['id_opname']) ?>#detailSesi"><i class="fa-solid fa-pen"></i> Lanjutkan Input</a>
                                                <?php endif; ?>
                                                <a class="btn btn-soft btn-small" target="_blank" href="<?= site_url('pemilik/stok-opname/cetak/' . $row['id_opname']) ?>" title="Cetak"><i class="fa-solid fa-print"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="empty"><i class="fa-solid fa-clipboard-check"></i><p>Belum ada sesi stok opname.</p></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-foot">
                    <div id="infoHalaman">Menampilkan 0 riwayat sesi opname</div>
                    <div class="pager" id="pager"></div>
                </div>
            </section>

            <!-- ===== TINJAUAN SELISIH & KEPUTUSAN ===== -->
            <?php if ($detail): ?>
                <section class="detail" id="detailSesi">
                    <div class="detail-head">
                        <div>
                            <small>INVESTIGASI AKTIF: SESI <?= $kodeSo($detail['tanggal_opname'], $detail['id_opname']) ?></small>
                            <h2>Tinjauan Selisih Fisik & Eksekusi Jurnal Stok</h2>
                        </div>
                        <span class="badge <?= $statusClass($detail['status_opname']) ?>"><?= esc($detail['status_opname']) ?></span>
                    </div>

                    <div class="info">
                        <div><span>Tanggal Audit</span><strong><?= date('d M Y', strtotime($detail['tanggal_opname'])) ?></strong></div>
                        <div><span>Petugas Pelaksana</span><strong><?= esc($detail['nama_petugas'] ?? '-') ?></strong></div>
                        <div><span>Catatan Sesi</span><strong><?= esc($detail['catatan'] ?? '-') ?: '-' ?></strong></div>
                        <div><span>Keputusan Owner</span><strong><?= esc($detail['keputusan_owner'] ?? 'Belum diputuskan') ?></strong></div>
                    </div>

                    <div class="table-wrap">
                        <table style="min-width:820px">
                            <thead>
                                <tr>
                                    <th>Kode & Nama Komoditas</th>
                                    <th>Lokasi</th>
                                    <th>Stok Sistem</th>
                                    <th>Stok Fisik</th>
                                    <th>Selisih</th>
                                    <th>Keterangan Lapangan</th>
                                    <?php if ($bisaEdit): ?><th>Aksi</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($detail['items'])): ?>
                                    <tr><td colspan="<?= $bisaEdit ? 7 : 6 ?>" class="empty">Belum ada barang yang dihitung.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($detail['items'] as $item): ?>
                                        <?php $sel = (float) $item['selisih']; ?>
                                        <tr>
                                            <td><span class="kode"><?= esc($item['kode_barang']) ?></span><div class="nm" style="font-size:12px"><?= esc($item['nama_barang']) ?></div></td>
                                            <td><?= esc($item['lokasi']) ?></td>
                                            <td><?= $angka($item['stok_sistem']) ?></td>
                                            <td><?= $angka($item['stok_fisik']) ?></td>
                                            <td><strong class="<?= $sel < 0 ? 'neg' : ($sel > 0 ? 'pos' : '') ?>"><?= $sel > 0 ? '+' : '' ?><?= $angka($sel) ?></strong></td>
                                            <td><?= esc($item['keterangan'] ?? '-') ?: '-' ?></td>
                                            <?php if ($bisaEdit): ?>
                                                <td>
                                                    <form method="post" action="<?= site_url('pemilik/stok-opname/item/hapus/' . $item['id_detail_opname']) ?>" onsubmit="return confirm('Hapus item ini?')">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id_opname" value="<?= $detail['id_opname'] ?>">
                                                        <button class="btn btn-red btn-small" type="submit"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="sum3">
                        <div class="sum-card"><span>TOTAL DEFISIT (KURANG FISIK)</span><strong class="neg"><?= $angka($sumKurang) ?></strong></div>
                        <div class="sum-card"><span>TOTAL SURPLUS (LEBIH FISIK)</span><strong class="pos">+<?= $angka($sumLebih) ?></strong></div>
                        <div class="sum-card"><span>NETTO SELISIH (UNIT)</span><strong><?= $angka($sumKurang + $sumLebih) ?></strong></div>
                    </div>

                    <div class="note"><strong>Kontrol selisih:</strong> Selisih negatif menunjukkan stok fisik lebih sedikit daripada saldo sistem. Selisih positif menunjukkan stok fisik lebih banyak. Perubahan saldo hanya dilakukan setelah keputusan Owner.</div>

                    <?php if ($bisaEdit): ?>
                        <div class="box">
                            <h3><i class="fa-solid fa-calculator"></i> Input Hasil Penghitungan Fisik</h3>
                            <form method="post" action="<?= site_url('pemilik/stok-opname/item/simpan') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_opname" value="<?= $detail['id_opname'] ?>">
                                <div class="form-grid">
                                    <div>
                                        <label class="lbl">PILIH BARANG *</label>
                                        <select class="field" name="id_barang" required>
                                            <option value="">Pilih komoditas</option>
                                            <?php foreach ($barang as $b): ?>
                                                <option value="<?= $b['id_barang'] ?>"><?= esc($b['kode_barang'] . ' - ' . $b['nama_barang']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="lbl">LOKASI RAK *</label>
                                        <select class="field" name="lokasi" required>
                                            <option value="Toko">Toko</option>
                                            <option value="Gudang">Gudang</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="lbl">STOK FISIK *</label>
                                        <input class="field" type="number" name="stok_fisik" min="0" step="0.001" required placeholder="Jumlah hasil hitung">
                                    </div>
                                    <div class="full">
                                        <label class="lbl">KETERANGAN LAPANGAN</label>
                                        <textarea class="field" name="keterangan" placeholder="Catatan kondisi barang atau hasil pemeriksaan..."></textarea>
                                    </div>
                                </div>
                                <div class="form-btns">
                                    <button type="reset" class="btn btn-soft"><i class="fa-solid fa-rotate-left"></i> Reset Form</button>
                                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah Hasil Hitung</button>
                                </div>
                            </form>
                        </div>

                        <form method="post" action="<?= site_url('pemilik/stok-opname/ajukan/' . $detail['id_opname']) ?>" style="margin-top:12px" onsubmit="return confirm('Ajukan hasil opname kepada Owner?')">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-paper-plane"></i> Ajukan Hasil ke Persetujuan Owner</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($detail['status_opname'] === 'Menunggu Persetujuan'): ?>
                        <div class="box">
                            <h3><i class="fa-solid fa-user-shield"></i> Lembar Otorisasi & Keputusan Pemilik (Bu Dewi)</h3>

                            <form method="post" action="<?= site_url('pemilik/stok-opname/keputusan/' . $detail['id_opname']) ?>" onsubmit="return confirm('Konfirmasi keputusan Owner?')">
                                <?= csrf_field() ?>

                                <label class="choice">
                                    <input type="radio" name="keputusan_owner" value="Setujui Penyesuaian Saldo Stok" required>
                                    <div><strong>Setujui Penyesuaian Saldo Stok & Sinkronkan ke Buku Aktif</strong><p>Setujui hasil penghitungan fisik. Sistem akan menyesuaikan saldo stok dengan jumlah fisik yang telah dicatat.</p></div>
                                </label>
                                <label class="choice">
                                    <input type="radio" name="keputusan_owner" value="Instruksikan Hitung Ulang Fisik" required>
                                    <div><strong>Instruksikan Hitung Ulang Fisik Bersama Supervisor</strong><p>Tim melakukan penghitungan ulang pada item yang memiliki selisih.</p></div>
                                </label>
                                <label class="choice">
                                    <input type="radio" name="keputusan_owner" value="Tolak Penyesuaian" required>
                                    <div><strong>Tolak Penyesuaian – Bebankan Selisih sebagai Kesalahan Staf</strong><p>Pengajuan ditolak dan saldo stok sistem tidak diubah.</p></div>
                                </label>

                                <label class="lbl">CATATAN & INSTRUKSI KHUSUS BU DEWI</label>
                                <textarea class="field" name="catatan_owner" placeholder="Tuliskan alasan dan instruksi keputusan Owner..."></textarea>

                                <label class="verify">
                                    <input type="checkbox" required>
                                    <span>Saya selaku Pemilik mengonfirmasi bahwa selisih ini sah dan secara sadar mengizinkan pembaruan kartu stok sistem secara permanen.</span>
                                </label>

                                <div class="detail-actions">
                                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-circle-check"></i> Konfirmasi & Eksekusi Keputusan</button>
                                </div>
                            </form>

                            <div class="detail-actions">
                                <a href="<?= site_url('pemilik/stok-opname/cetak/' . $detail['id_opname']) ?>" target="_blank" class="btn btn-light"><i class="fa-solid fa-print"></i> Cetak Draft BAO</a>
                                <form method="post" action="<?= site_url('pemilik/stok-opname/hitung-ulang/' . $detail['id_opname']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="catatan_owner" value="Mohon lakukan penghitungan ulang fisik.">
                                    <button class="btn btn-soft" type="submit"><i class="fa-solid fa-rotate"></i> Minta Hitung Ulang</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array($detail['status_opname'], ['Selesai', 'Ditolak', 'Perlu Penghitungan Ulang'], true)): ?>
                        <div class="note">
                            <strong>Keputusan Owner:</strong> <?= esc($detail['keputusan_owner'] ?? '-') ?><br>
                            <strong>Catatan:</strong> <?= esc($detail['catatan_owner'] ?? '-') ?>
                        </div>
                        <div class="detail-actions">
                            <a href="<?= site_url('pemilik/stok-opname/cetak/' . $detail['id_opname']) ?>" target="_blank" class="btn btn-light"><i class="fa-solid fa-print"></i> Cetak Berita Acara</a>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <!-- ===== FORM SESI BARU ===== -->
            <section class="panel" id="formSesiBaru">
                <div class="panel-head">
                    <div>
                        <small>FORMAT AUDIT STANDAR</small>
                        <h2>Formulir Audit Standar</h2>
                        <p>Buat sesi penghitungan stok fisik baru sebelum memasukkan detail barang.</p>
                    </div>
                    <span class="badge b-info">FORM SESI BARU</span>
                </div>

                <form method="post" action="<?= site_url('pemilik/stok-opname/sesi-baru') ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div>
                            <label class="lbl">TANGGAL PENGHITUNGAN *</label>
                            <input class="field" type="date" name="tanggal_opname" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div>
                            <label class="lbl">PETUGAS AUDIT</label>
                            <input class="field" value="<?= esc($namaPemilik) ?>" readonly>
                        </div>
                        <div>
                            <label class="lbl">STATUS AWAL</label>
                            <input class="field" value="Draft - Menunggu Input Fisik" readonly>
                        </div>
                        <div class="full">
                            <label class="lbl">CATATAN SESI OPNAME</label>
                            <textarea class="field" name="catatan" placeholder="Contoh: Audit stok gudang dan rak toko..."></textarea>
                        </div>
                    </div>
                    <div class="form-btns">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Buat Sesi Stok Opname</button>
                    </div>
                </form>
            </section>

            <!-- ===== SOP ===== -->
            <section class="sop">
                <small>TATA KELOLA GUDANG & TOKO</small>
                <h2>4 Pilar Standar Operasional Prosedur (SOP) Stok Opname</h2>
                <div class="sop-grid">
                    <div class="sop-card"><span class="n">01</span><h4>Jadwal Rutin Berkala</h4><p>Penghitungan stok dilakukan berkala agar selisih dapat diketahui lebih awal.</p></div>
                    <div class="sop-card"><span class="n">02</span><h4>Fisik Riil & Saksi Kasir</h4><p>Penghitungan fisik wajib dilakukan minimal dua petugas untuk menjaga akurasi.</p></div>
                    <div class="sop-card"><span class="n">03</span><h4>Tidak Otomatis Ubah Sistem</h4><p>Angka fisik tidak langsung mengubah saldo sebelum ada persetujuan Owner.</p></div>
                    <div class="sop-card"><span class="n">04</span><h4>Transparansi Berita Acara</h4><p>Setiap penyesuaian wajib disertai catatan dan berita acara audit.</p></div>
                </div>
            </section>

            <footer class="footer">© <?= date('Y') ?> Grosir Bu Dewi · Sistem Manajemen Persediaan</footer>
        </div>
    </main>

    <script>
        function bukaSesiBaru() {
            document.getElementById('formSesiBaru').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // ===== PAGINASI TABEL (sisi browser, dari data yang sama) =====
        const pager = document.getElementById('pager');
        const infoHalaman = document.getElementById('infoHalaman');
        let halaman = 1, perHalaman = 6;

        function terapkan() {
            const rows = Array.from(document.querySelectorAll('.sesi-row'));
            const jumlah = rows.length;
            const totalHal = Math.max(1, Math.ceil(jumlah / perHalaman));
            if (halaman > totalHal) halaman = totalHal;
            const awal = (halaman - 1) * perHalaman;
            const akhir = Math.min(awal + perHalaman, jumlah);

            rows.forEach((r, i) => r.style.display = (i >= awal && i < akhir) ? '' : 'none');

            infoHalaman.innerHTML = jumlah === 0 ? 'Menampilkan 0 riwayat sesi opname'
                : 'Menampilkan <b>' + (awal + 1) + ' - ' + akhir + '</b> dari <b>' + jumlah + '</b> riwayat sesi opname';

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

        window.addEventListener('beforeprint', () => { perHalaman = 100000; terapkan(); });
        window.addEventListener('afterprint', () => { perHalaman = 6; terapkan(); });
        terapkan();

        <?php if ($detail): ?>
            document.getElementById('detailSesi')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        <?php endif; ?>
    </script>
</body>

</html>