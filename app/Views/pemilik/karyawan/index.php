<?php
// =====================================================
// DATA DARI CONTROLLER (tidak diubah)
// =====================================================
$statistik     = $statistik ?? ['total' => 0, 'aktif' => 0, 'login' => 0, 'izin' => 0];
$karyawan      = $karyawan ?? [];
$toko          = $toko ?? [];
$selected      = $selected ?? null;
$penugasan     = $penugasan ?? [];
$riwayat       = $riwayat ?? [];
$riwayatDetail = $riwayatDetail ?? [];
$filterStatus  = $filterStatus ?? '';
$filterPosisi  = $filterPosisi ?? '';
$keyword       = $keyword ?? '';

$tgl = static function ($t) {
    return $t ? date('d M Y', strtotime($t)) : '-';
};

$initial = static function ($nama) {
    $kata = preg_split('/\s+/', trim((string) $nama));
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
    return $hasil ?: 'K';
};

$kodeKrw = static fn($id) => 'KRW-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);

$posisiWarna = ['Kasir' => 'purple', 'Gudang' => 'orange', 'Admin' => 'blue', 'Supervisor' => 'yellow'];

$namaPemilik = session('nama') ?: (session('nama_lengkap') ?: 'Bu Dewi');

$persen = static fn($n, $t) => $t ? min(100, round(($n / $t) * 100)) : 0;
$totalK = (int) $statistik['total'];

// ---------- menu sidebar (sama dengan Utang Pelanggan) ----------
$urlTab = static function ($status) use ($keyword, $filterPosisi) {
    $q = array_filter(['status' => $status, 'q' => $keyword, 'posisi' => $filterPosisi], fn($v) => $v !== '' && $v !== null);
    return site_url('pemilik/manajemen-karyawan') . ($q ? '?' . http_build_query($q) : '');
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Manajemen Karyawan') ?> | Grosir Bu Dewi</title>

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

        /* TOPBAR */
        .main-content{margin-left:260px;min-height:100vh}
        .topbar{height:62px;background:#fff;display:flex;justify-content:space-between;align-items:center;padding:0 24px;border-bottom:1px solid var(--line);font-size:11px}
        .crumb{display:flex;align-items:center;gap:9px;color:#7a6f86;font-weight:700}
        .crumb a{display:flex;align-items:center;gap:8px;color:#a29589}
        .crumb a:hover{color:var(--purple)}
        .crumb b{color:var(--purple)}
        .crumb .fa-chevron-right{font-size:8px;color:#b9aebd}
        .topbar-right{display:flex;align-items:center;gap:14px}
        .search-top{display:flex;align-items:center;gap:8px;width:290px;padding:9px 14px;border:1px solid var(--line);background:#faf9f7;border-radius:8px;font-size:10px;color:var(--muted)}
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
        h1{font-size:29px;margin-bottom:6px}
        .subtitle{font-size:11px;color:var(--muted);line-height:1.7;max-width:620px}
        .actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-start;align-items:center;width:100%;max-width:none}
        .btn{border:0;border-radius:8px;padding:10px 14px;font-weight:800;font-size:10px;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap}
        .btn-primary{background:var(--purple);color:#fff}.btn-primary:hover{background:var(--purple2)}
        .btn-yellow{background:var(--yellow);color:var(--purple)}
        .btn-light{background:#fff;color:var(--purple);border:1px solid var(--border)}
        .btn-soft{background:#f3efe9;color:var(--purple)}
        .btn-red{background:#ffe0dd;color:#c33737}
        .alert{padding:12px 15px;border-radius:9px;margin-bottom:14px;font-size:11px}
        .alert-success{background:#e7f7ee;color:#16734e}
        .alert-error{background:#fff0ef;color:#c43b3b}

        /* STATS */
        .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}
        .stat{background:#fff;border:1px solid var(--border);border-radius:14px;padding:18px;min-height:130px}
        .stat-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;font-size:9px;color:#927d68;font-weight:800;letter-spacing:.5px;line-height:1.5}
        .stat-icon{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex-shrink:0}
        .stat:nth-child(1) .stat-icon{background:#f0edfc;color:var(--purple)}
        .stat:nth-child(2) .stat-icon{background:#fff3cf;color:#a17b12}
        .stat:nth-child(3) .stat-icon{background:#f3e9df;color:#7a5a3a}
        .stat:nth-child(4) .stat-icon{background:#ffe8e5;color:#c33}
        .stat-value{font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:#39266f;margin-top:10px}
        .stat-value small{font-family:'DM Sans';font-size:11px;font-weight:500;color:#766957;margin-left:4px}
        .stat-desc{font-size:9px;color:var(--muted);margin-top:4px}
        .bar{height:4px;border-radius:10px;background:#eee8e0;margin-top:12px;overflow:hidden}
        .bar span{display:block;height:100%;background:var(--purple);border-radius:10px}
        .stat:nth-child(2) .bar span{background:var(--yellow)}

        /* PANEL */
        .panel{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:18px}
        .panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:18px}
        .panel-head .t{display:flex;align-items:center;gap:12px}
        .panel-head .t>i{width:38px;height:38px;border-radius:10px;background:var(--yellow);color:var(--purple);display:grid;place-items:center}
        .panel-head h2{font-size:19px}
        .panel-head p{font-size:10px;color:var(--muted);margin-top:4px}
        .pill{padding:7px 12px;border-radius:20px;font-size:9px;font-weight:800;background:#f3efe9;color:#766957;white-space:nowrap}
        .list-panel{background:#fbf6ef;border:1px solid var(--border);border-radius:14px;padding:18px;margin-bottom:18px}
        .tabs{display:inline-flex;gap:4px;background:#fff;border:1px solid var(--border);padding:4px;border-radius:9px;flex-wrap:wrap;margin-bottom:12px}
        .tab{padding:9px 14px;border-radius:6px;color:#927c63;font-size:10px;font-weight:700;white-space:nowrap}
        .tab.active{background:var(--purple);color:#fff;font-weight:800}
        .filters{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
        .field,.filters input,.filters select,.field-wrap input,.field-wrap select,.field-wrap textarea{width:100%;padding:11px 12px;border:1px solid var(--border);border-radius:8px;background:#fcf9f6;color:var(--purple);outline:none;font-size:10px}
        .field:focus,.filters input:focus,.field-wrap input:focus,.field-wrap select:focus,.field-wrap textarea:focus{border-color:var(--purple2);box-shadow:0 0 0 3px #49358e15}
        .filters .sbox{flex:1 1 280px;position:relative}
        .filters .sbox i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#a29589;font-size:11px}
        .filters .sbox input{padding-left:32px;background:#fff}
        .filters select{flex:0 0 170px;width:170px;background:#fff}
        .list-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px;flex-wrap:wrap}
        .list-head h2{font-size:18px}
        .list-head p{font-size:10px;color:var(--muted);margin-top:4px}
        .table-wrap{overflow-x:auto;border-radius:11px}
        table{width:100%;border-collapse:collapse;min-width:860px}
        /* Tabel karyawan mengikuti lebar isi agar kolom Aksi tidak terdorong ke ujung kanan */
        .employee-table{width:max-content;min-width:0;max-width:100%;table-layout:auto}
        .employee-table th:last-child,.employee-table td:last-child{width:1%;white-space:nowrap;padding-left:8px;padding-right:8px}
        .employee-table .row-actions{margin:0}
        thead{background:#f3e9dd}
        th{text-align:left;padding:13px 12px;font-size:9px;color:#78695b;text-transform:uppercase;letter-spacing:.4px}
        td{padding:14px 12px;border-top:1px solid #f0e6da;font-size:10px;vertical-align:middle;color:#685f70;background:#fff}
        tbody tr:hover td{background:#fffaf4}
        tr.selected td{background:#fff6d6}
        .person{display:flex;align-items:center;gap:10px}
        .av{width:34px;height:34px;border-radius:50%;background:#eee8ff;color:var(--purple);display:grid;place-items:center;font-size:10px;font-weight:800;flex-shrink:0}
        .kode{font-weight:800;color:var(--purple);font-size:10px}
        .nm{font-family:'Playfair Display',serif;font-size:13px;font-weight:700;color:#35256f}
        .muted{font-size:9px;color:var(--muted);line-height:1.5;margin-top:3px}
        .tag{display:inline-block;border-radius:6px;padding:6px 9px;font-size:9px;font-weight:800}
        .tag.purple{background:#eee8ff;color:#49358e}
        .tag.orange{background:#ffeadb;color:#9a5420}
        .tag.blue{background:#e5f1ff;color:#275c9b}
        .tag.yellow{background:#fff0b7;color:#6e540c}
        .tag.green{background:#fff0b7;color:#6e540c;border-radius:20px}
        .tag.red{background:#ffe0dd;color:#c33737;border-radius:20px}
        .row-actions{display:inline-flex;gap:0;align-items:center;justify-content:flex-start;width:max-content;white-space:nowrap;flex-wrap:nowrap}
        .row-actions .ico + .ico{margin-left:1px}
        .ico{width:25px;height:25px;border:0;border-radius:6px;background:#f3efe9;color:var(--purple);display:inline-grid;place-items:center}
        .ico:hover{background:var(--yellow)}
        .ico.main{background:var(--purple);color:#fff}
        .empty{text-align:center;color:var(--muted);padding:36px 15px}
        .empty i{font-size:28px;color:#c7bfdc;display:block;margin-bottom:8px}

        /* DETAIL PROFIL */
        .banner{display:flex;align-items:center;gap:14px;background:#fbf1e7;border:1px solid var(--border);padding:16px;border-radius:12px;margin-bottom:14px}
        .banner .pa{width:56px;height:56px;border-radius:12px;background:var(--purple);color:var(--yellow);display:grid;place-items:center;font-size:19px;font-weight:800;font-family:'Playfair Display',serif}
        .banner h3{font-size:19px;margin-bottom:4px}
        .banner p{font-size:10px;color:var(--muted);margin-bottom:6px}
        .detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 28px}
        .line{display:flex;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px solid #f1eae4;font-size:10px}
        .line span{color:var(--muted)}
        .line b{text-align:right;color:#35256f}
        .note{background:#fff3d7;color:#705a17;padding:14px;border-radius:10px;font-size:10px;line-height:1.7;margin-top:14px}
        .sub-title{font-family:'Playfair Display',serif;font-size:16px;color:#35256f;margin:20px 0 8px}
        .detail-actions{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:16px}
        hr{border:0;border-top:1px solid var(--line);margin:18px 0}

        /* FORM */
        .form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
        .field-wrap label{display:block;font-size:9px;font-weight:800;letter-spacing:.4px;color:#35256f;margin-bottom:7px}
        .field-wrap.full{grid-column:1/-1}
        .field-wrap textarea{min-height:75px;resize:vertical}
        .field-wrap input[readonly]{background:#f1eee9;color:#6f6578}
        .verify{display:flex;gap:10px;align-items:flex-start;background:#fff9e8;border:1px solid #f1dfa5;border-radius:9px;padding:12px;font-size:10px;line-height:1.6;color:#6e540c;margin-top:14px}
        .verify input{margin-top:3px;width:auto}
        .form-btns{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}

        /* MATRIKS */
        .bottom-grid{display:grid;grid-template-columns:1.5fr 1fr;gap:18px;margin-bottom:18px;align-items:start}
        .bottom-grid .panel{margin-bottom:0}
        .tagline{display:inline-block;background:#fff0b7;color:#6e540c;font-size:8px;font-weight:800;letter-spacing:.6px;padding:4px 9px;border-radius:5px;margin-bottom:8px}
        .module-title{font-size:9px;font-weight:800;letter-spacing:.5px;color:#766957;margin:16px 0 10px}
        .module-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
        .module{display:flex;gap:11px;align-items:center;border:1px solid var(--border);border-radius:10px;padding:13px;background:#fffaf5;cursor:pointer}
        .module i{width:32px;height:32px;border-radius:8px;background:#eee8ff;color:var(--purple);display:grid;place-items:center;flex-shrink:0}
        .module b{display:block;font-size:11px;color:#35256f}
        .module small{color:var(--muted);font-size:9px}
        .module input{width:17px;margin-left:auto;accent-color:var(--purple)}
        .module:has(input:checked){border-color:var(--purple);background:#f3f0fb}
        .module.restricted{background:#fff1ee;border-color:#f6d9d4;cursor:default}
        .module.restricted i{background:#ffe1dc;color:#c13c32}
        .side-card{background:#fbf6ef;border:1px solid var(--border);border-radius:14px;padding:20px;margin-bottom:16px}
        .side-card.dark{background:var(--purple);color:#fff;border-color:var(--purple);margin-bottom:0}
        .side-card h3{font-size:17px;margin-bottom:8px;display:flex;align-items:center;gap:8px}
        .side-card.dark h3{color:#fff}
        .side-card p{font-size:10px;line-height:1.7;color:#786c7d;margin-bottom:12px}
        .side-card.dark p{color:#e6e0f3}
        .side-card label{display:block;font-size:9px;font-weight:800;color:#766957;margin:12px 0 6px}
        .side-card input{width:100%;padding:11px 12px;border:1px solid var(--border);border-radius:8px;background:#fff;font-size:10px;outline:none;color:var(--purple)}
        .side-card input[readonly]{background:#f1eee9}

        /* PILAR */
        .pilar{background:#efe5da;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:18px}
        .pilar h2{font-size:19px;margin-bottom:4px}
        .pilar>p{font-size:10px;color:var(--muted);margin-bottom:16px}
        .pilar-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
        .pilar-card{background:#fff;border-radius:12px;padding:16px}
        .pilar-card strong{font-family:'Playfair Display',serif;font-size:24px;color:#c9b27a}
        .pilar-card h4{font-family:'DM Sans',sans-serif;font-size:13px;font-weight:800;color:var(--purple);margin:6px 0 7px}
        .pilar-card p{color:#786c7d;font-size:10px;line-height:1.7}
        .footer{text-align:center;padding:10px;color:var(--muted);font-size:10px}

        @media(max-width:1250px){.stats{grid-template-columns:repeat(2,1fr)}.bottom-grid{grid-template-columns:1fr}.pilar-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:900px){.sidebar{width:210px}.main-content{margin-left:210px}.search-top{display:none}.form-grid{grid-template-columns:1fr 1fr}.detail-grid{grid-template-columns:1fr}}
        @media(max-width:650px){.sidebar{position:relative;width:100%;max-height:400px}.main{margin-left:0}.topbar{height:auto;padding:12px;flex-wrap:wrap;gap:10px}.stats,.form-grid,.pilar-grid,.module-grid{grid-template-columns:1fr}.page-head{display:flex;flex-direction:column;align-items:flex-start}.actions{width:100%;margin-top:0;justify-content:flex-start}.content{padding:16px 11px}}
        @media print{.sidebar,.topbar,.actions,.filters,.tabs,.row-actions,.footer{display:none!important}.main{margin:0}body{background:#fff}}
    </style>
</head>

<body>

    <?= view('partials/pemilik/sidebar', ['menuAktif' => 'pemilik/manajemen-karyawan']) ?>

    <main class="main-content">

        <!-- ===== TOPBAR ===== -->
        <header class="topbar">
            <div class="crumb">
                <a href="<?= site_url('pemilik/dashboard') ?>"><i class="fa-solid fa-house"></i> Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <b>Manajemen Karyawan</b>
            </div>
            <div class="topbar-right">
                <div class="search-top"><i class="fa-solid fa-magnifying-glass"></i> &nbsp;Cari produk, transaksi, pelanggan...</div>
                <div class="bell"><i class="fa-regular fa-bell"></i><span class="dot-r"></span></div>
                <div class="who">
                    <img src="<?= base_url('assets/images/pemilik/foto-bu-dewi.jpg') ?>" alt="Bu Dewi" onerror="this.style.visibility='hidden'">
                    <div><b>Bu Dewi</b><small>Pemilik</small></div>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
            </div>
        </header>

        <div class="content">

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('errors')): ?>
                <div class="alert alert-error">
                    <?php foreach ((array) session()->getFlashdata('errors') as $error): ?><div><?= esc($error) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- ===== JUDUL ===== -->
            <div class="page-head">
                <div>
                    <h1>Manajemen Karyawan</h1>
                    <div class="subtitle">Pantau dan kelola tenaga kerja toko grosir, tata kelola akun bersama, serta hak akses operasional. Sistem ini mengelola akun dengan role Karyawan tanpa mengubah role Pemilik dan Pelanggan.</div>
                </div>
                <div class="actions">
                    <a class="btn btn-primary" href="#form-karyawan"><i class="fa-solid fa-user-plus"></i> Tambah Data Karyawan</a>
                    <a class="btn btn-light" href="#riwayat-sesi"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Sesi</a>
                    <a class="btn btn-yellow" href="#matriks-izin"><i class="fa-solid fa-lock"></i> Kunci Izin Role</a>
                </div>
            </div>

            <!-- ===== STATISTIK ===== -->
            <section class="stats">
                <div class="stat">
                    <div class="stat-top">TOTAL KARYAWAN <span class="stat-icon"><i class="fa-solid fa-users"></i></span></div>
                    <div class="stat-value"><?= $totalK ?> <small>Orang</small></div>
                    <div class="stat-desc">Seluruh akun dengan role Karyawan</div>
                    <div class="bar"><span style="width:100%"></span></div>
                </div>
                <div class="stat">
                    <div class="stat-top">KARYAWAN AKTIF <span class="stat-icon"><i class="fa-solid fa-user-check"></i></span></div>
                    <div class="stat-value"><?= (int) $statistik['aktif'] ?> <small>Staf Aktif</small></div>
                    <div class="stat-desc">Akun yang masih dapat digunakan</div>
                    <div class="bar"><span style="width:<?= $persen($statistik['aktif'], $totalK) ?>%"></span></div>
                </div>
                <div class="stat">
                    <div class="stat-top">AKUN LOGIN BERSAMA <span class="stat-icon"><i class="fa-solid fa-desktop"></i></span></div>
                    <div class="stat-value"><?= (int) $statistik['login'] ?> <small>Akun</small></div>
                    <div class="stat-desc">Karyawan yang pernah login</div>
                    <div class="bar"><span style="width:<?= $persen($statistik['login'], $totalK) ?>%"></span></div>
                </div>
                <div class="stat">
                    <div class="stat-top">HAK AKSES MODUL <span class="stat-icon"><i class="fa-solid fa-shield-halved"></i></span></div>
                    <div class="stat-value"><?= (int) $statistik['izin'] ?> <small>Akun</small></div>
                    <div class="stat-desc">Memiliki minimal satu izin modul</div>
                    <div class="bar"><span style="width:<?= $persen($statistik['izin'], $totalK) ?>%"></span></div>
                </div>
            </section>

            <!-- ===== DAFTAR KARYAWAN ===== -->
            <section class="list-panel">
                <div class="tabs">
                    <a class="tab <?= $filterStatus === '' ? 'active' : '' ?>" href="<?= $urlTab('') ?>">Semua Karyawan (<?= $totalK ?>)</a>
                    <a class="tab <?= $filterStatus === 'aktif' ? 'active' : '' ?>" href="<?= $urlTab('aktif') ?>">Karyawan Aktif (<?= (int) $statistik['aktif'] ?>)</a>
                    <a class="tab <?= $filterStatus === 'nonaktif' ? 'active' : '' ?>" href="<?= $urlTab('nonaktif') ?>">Nonaktif</a>
                </div>

                <form method="get" action="<?= site_url('pemilik/manajemen-karyawan') ?>" class="filters">
                    <div class="sbox"><i class="fa-solid fa-magnifying-glass"></i><input type="text" name="q" value="<?= esc($keyword) ?>" placeholder="Cari nama, username, WhatsApp, atau NIK..."></div>
                    <select name="posisi">
                        <option value="">Semua Posisi</option>
                        <?php foreach (['Kasir', 'Gudang', 'Admin', 'Supervisor'] as $p): ?>
                            <option value="<?= esc($p) ?>" <?= $filterPosisi === $p ? 'selected' : '' ?>><?= esc($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Terapkan</button>
                    <a class="btn btn-light" href="<?= site_url('pemilik/manajemen-karyawan') ?>">Reset</a>
                </form>

                <div class="list-head">
                    <div>
                        <h2>Master Data Karyawan Grosir</h2>
                        <p>Daftar akun Karyawan yang terdaftar pada sistem Grosir Bu Dewi</p>
                    </div>
                    <span class="pill">Total: <?= count($karyawan) ?> karyawan</span>
                </div>

                <div class="table-wrap">
                    <table class="employee-table">
                        <thead>
                            <tr>
                                <th>ID & Avatar</th>
                                <th>Nama & Username</th>
                                <th>Kontak WhatsApp</th>
                                <th>Tugas & Posisi</th>
                                <th>Shift Kerja</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$karyawan): ?>
                                <tr><td colspan="7" class="empty"><i class="fa-solid fa-users"></i>Belum ada data karyawan.<br><small>Gunakan tombol Tambah Data Karyawan untuk memulai.</small></td></tr>
                            <?php else: ?>
                                <?php foreach ($karyawan as $item): ?>
                                    <?php
                                    $warna = $posisiWarna[$item['posisi'] ?? ''] ?? 'purple';
                                    $aktif = (bool) $item['status_aktif'];
                                    $terpilih = $selected && (string) $selected['id_pengguna'] === (string) $item['id_pengguna'];
                                    ?>
                                    <tr class="<?= $terpilih ? 'selected' : '' ?>">
                                        <td>
                                            <div class="person">
                                                <span class="av"><?= esc($initial($item['nama_lengkap'])) ?></span>
                                                <div><div class="kode"><?= $kodeKrw($item['id_pengguna']) ?></div><div class="muted">#<?= (int) $item['id_pengguna'] ?></div></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="nm"><?= esc($item['nama_lengkap']) ?></div>
                                            <div class="muted">@<?= esc($item['username']) ?><?php if (!empty($item['nik'])): ?> · <?= esc($item['nik']) ?><?php endif; ?></div>
                                        </td>
                                        <td><?= esc($item['no_whatsapp'] ?: '-') ?><?php if (!empty($item['email'])): ?><div class="muted"><?= esc($item['email']) ?></div><?php endif; ?></td>
                                        <td><span class="tag <?= esc($warna) ?>"><?= esc($item['posisi'] ?: 'Karyawan') ?></span></td>
                                        <td><?= esc($item['shift_kerja'] ?: '-') ?></td>
                                        <td><span class="tag <?= $aktif ? 'green' : 'red' ?>"><?= $aktif ? 'Aktif Bekerja' : 'Nonaktif' ?></span></td>
                                        <td>
                                            <div class="row-actions">
                                                <a class="ico main" title="Lihat detail" href="<?= site_url('pemilik/manajemen-karyawan?detail=' . $item['id_pengguna']) ?>#detail-profil"><i class="fa-solid fa-eye"></i></a>
                                                <a class="ico" title="Edit profil" href="<?= site_url('pemilik/manajemen-karyawan?detail=' . $item['id_pengguna']) ?>#edit-form"><i class="fa-solid fa-pen"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="muted" style="margin-top:14px">Menampilkan <?= count($karyawan) ?> data karyawan. Role Pemilik dan Pelanggan tidak ditampilkan pada daftar ini.</div>
            </section>

            <!-- ===== DETAIL PROFIL ===== -->
            <section class="panel" id="detail-profil">
                <div class="panel-head">
                    <div class="t">
                        <i class="fa-regular fa-id-card"></i>
                        <div><h2>Detail Profil Terpilih</h2><p>Informasi profil, status, dan penugasan karyawan</p></div>
                    </div>
                    <span class="pill"><?= $selected ? $kodeKrw($selected['id_pengguna']) : 'Belum dipilih' ?></span>
                </div>

                <?php if (!$selected): ?>
                    <div class="empty"><i class="fa-regular fa-id-card"></i>Pilih tombol detail pada salah satu karyawan untuk melihat profil.</div>
                <?php else: ?>
                    <div class="banner">
                        <div class="pa"><?= esc($initial($selected['nama_lengkap'])) ?></div>
                        <div>
                            <h3><?= esc($selected['nama_lengkap']) ?></h3>
                            <p>@<?= esc($selected['username']) ?> · <?= esc($selected['posisi'] ?: 'Karyawan') ?></p>
                            <span class="tag <?= $selected['status_aktif'] ? 'green' : 'red' ?>"><?= $selected['status_aktif'] ? 'Karyawan Aktif' : 'Akun Nonaktif' ?></span>
                        </div>
                    </div>

                    <div class="detail-grid">
                        <div>
                            <div class="line"><span>Role Akun</span><b><?= esc($selected['role']) ?></b></div>
                            <div class="line"><span>Username</span><b><?= esc($selected['username']) ?></b></div>
                            <div class="line"><span>Email</span><b><?= esc($selected['email'] ?: '-') ?></b></div>
                            <div class="line"><span>Nomor WhatsApp</span><b><?= esc($selected['no_whatsapp'] ?: '-') ?></b></div>
                            <div class="line"><span>NIK / Identitas</span><b><?= esc($selected['nik'] ?: '-') ?></b></div>
                            <div class="line"><span>Tanggal Mulai Bekerja</span><b><?= esc($tgl($selected['tanggal_mulai_kerja'] ?? null)) ?></b></div>
                            <div class="line"><span>Terakhir Login</span><b><?= esc($selected['terakhir_login'] ?: 'Belum pernah login') ?></b></div>
                        </div>
                        <div>
                            <div class="line"><span>Posisi</span><b><?= esc($selected['posisi'] ?: '-') ?></b></div>
                            <div class="line"><span>Shift Kerja</span><b><?= esc($selected['shift_kerja'] ?: '-') ?></b></div>
                            <div class="line"><span>Kontak Darurat</span><b><?= esc($selected['kontak_darurat'] ?: '-') ?></b></div>
                            <div class="line"><span>Alamat Domisili</span><b><?= esc($selected['alamat'] ?: '-') ?></b></div>
                            <div class="line"><span>Terdaftar</span><b><?= esc($tgl($selected['created_at'] ?? null)) ?></b></div>
                            <div class="line"><span>Penugasan Toko</span><b><?= count($penugasan) ?> penugasan</b></div>
                        </div>
                    </div>

                    <div class="sub-title">Riwayat Penugasan Toko</div>
                    <?php if ($penugasan): ?>
                        <?php foreach ($penugasan as $t): ?>
                            <div class="line">
                                <span><?= esc($t['nama_toko'] ?? ('Toko #' . $t['id_toko'])) ?></span>
                                <b><?= !empty($t['status_aktif']) ? 'Aktif' : 'Tidak aktif' ?> · <?= esc($tgl($t['tanggal_mulai'] ?? null)) ?></b>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="muted">Belum ada penugasan toko.</div>
                    <?php endif; ?>

                    <div class="note">
                        <b><i class="fa-solid fa-shield-halved"></i> Catatan Khusus Bu Dewi</b><br>
                        <?= nl2br(esc($selected['catatan_khusus'] ?: 'Belum ada catatan khusus untuk karyawan ini.')) ?>
                    </div>

                    <div class="detail-actions">
                        <button class="btn btn-primary" type="button" style="flex:1" onclick="document.getElementById('edit-form').scrollIntoView({behavior:'smooth'})"><i class="fa-solid fa-pen"></i> Edit Profil Karyawan</button>
                        <form method="post" action="<?= site_url('pemilik/manajemen-karyawan/status/' . $selected['id_pengguna']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="status_aktif" value="<?= $selected['status_aktif'] ? '0' : '1' ?>">
                            <button class="btn <?= $selected['status_aktif'] ? 'btn-red' : 'btn-yellow' ?>" type="submit" onclick="return confirm('Yakin ingin mengubah status akun karyawan ini?')">
                                <i class="fa-solid fa-power-off"></i> <?= $selected['status_aktif'] ? 'Nonaktifkan' : 'Aktifkan Kembali' ?>
                            </button>
                        </form>
                    </div>

                    <hr>
                    <div class="sub-title" style="margin-top:0">Edit Profil Karyawan</div>
                    <form id="edit-form" method="post" action="<?= site_url('pemilik/manajemen-karyawan/update/' . $selected['id_pengguna']) ?>">
                        <?= csrf_field() ?>
                        <div class="form-grid">
                            <div class="field-wrap"><label>NAMA LENGKAP</label><input name="nama_lengkap" required value="<?= esc($selected['nama_lengkap']) ?>"></div>
                            <div class="field-wrap"><label>USERNAME</label><input name="username" required value="<?= esc($selected['username']) ?>"></div>
                            <div class="field-wrap"><label>EMAIL</label><input type="email" name="email" value="<?= esc($selected['email'] ?? '') ?>"></div>
                            <div class="field-wrap"><label>NOMOR WHATSAPP</label><input name="no_whatsapp" value="<?= esc($selected['no_whatsapp'] ?? '') ?>"></div>
                            <div class="field-wrap"><label>NIK</label><input name="nik" value="<?= esc($selected['nik'] ?? '') ?>"></div>
                            <div class="field-wrap"><label>POSISI</label>
                                <select name="posisi">
                                    <?php foreach (['Kasir', 'Gudang', 'Admin', 'Supervisor'] as $p): ?>
                                        <option value="<?= esc($p) ?>" <?= ($selected['posisi'] ?? '') === $p ? 'selected' : '' ?>><?= esc($p) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field-wrap"><label>SHIFT KERJA</label><input name="shift_kerja" value="<?= esc($selected['shift_kerja'] ?? '') ?>"></div>
                            <div class="field-wrap"><label>TANGGAL MULAI KERJA</label><input type="date" name="tanggal_mulai_kerja" value="<?= esc($selected['tanggal_mulai_kerja'] ?? '') ?>"></div>
                            <div class="field-wrap"><label>KONTAK DARURAT</label><input name="kontak_darurat" value="<?= esc($selected['kontak_darurat'] ?? '') ?>"></div>
                            <div class="field-wrap full"><label>ALAMAT</label><textarea name="alamat"><?= esc($selected['alamat'] ?? '') ?></textarea></div>
                            <div class="field-wrap full"><label>CATATAN KHUSUS</label><textarea name="catatan_khusus"><?= esc($selected['catatan_khusus'] ?? '') ?></textarea></div>
                            <div class="field-wrap full"><label>PASSWORD BARU (KOSONGKAN JIKA TIDAK DIGANTI)</label><input type="password" name="password" minlength="8" placeholder="Minimal 8 karakter"></div>
                        </div>
                        <div class="form-btns"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan Profil</button></div>
                    </form>
                <?php endif; ?>
            </section>

            <!-- ===== FORM TAMBAH KARYAWAN ===== -->
            <section class="panel" id="form-karyawan">
                <div class="panel-head">
                    <div class="t">
                        <i class="fa-solid fa-user-plus"></i>
                        <div><h2>Formulir Tambah Data Karyawan Baru</h2><p>Registrasi akun staf toko serta pencatatan keterangan operasional Grosir Bu Dewi</p></div>
                    </div>
                    <span class="pill">Otorisasi Superadmin: Bu Dewi</span>
                </div>

                <form method="post" action="<?= site_url('pemilik/manajemen-karyawan/simpan') ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="field-wrap"><label>NAMA LENGKAP KARYAWAN *</label><input name="nama_lengkap" required value="<?= esc(old('nama_lengkap')) ?>" placeholder="Contoh: Siti Aminah"></div>
                        <div class="field-wrap"><label>NOMOR WHATSAPP AKTIF *</label><input name="no_whatsapp" value="<?= esc(old('no_whatsapp')) ?>" placeholder="08xxxxxxxxxx"></div>
                        <div class="field-wrap"><label>NOMOR INDUK KEPENDUDUKAN (NIK)</label><input name="nik" value="<?= esc(old('nik')) ?>" placeholder="Masukkan NIK"></div>
                        <div class="field-wrap"><label>USERNAME AKUN *</label><input name="username" required value="<?= esc(old('username')) ?>" placeholder="username_karyawan"></div>
                        <div class="field-wrap"><label>PASSWORD AWAL *</label><input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"></div>
                        <div class="field-wrap"><label>EMAIL</label><input type="email" name="email" value="<?= esc(old('email')) ?>" placeholder="email@contoh.com"></div>
                        <div class="field-wrap"><label>POSISI / JABATAN TOKO *</label>
                            <select name="posisi" required>
                                <option value="">Pilih Posisi</option>
                                <?php foreach (['Kasir', 'Gudang', 'Admin', 'Supervisor'] as $p): ?>
                                    <option value="<?= esc($p) ?>" <?= old('posisi') === $p ? 'selected' : '' ?>><?= esc($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field-wrap"><label>PENEMPATAN TOKO *</label>
                            <select name="id_toko" required>
                                <option value="">Pilih Toko</option>
                                <?php foreach ($toko as $it): ?>
                                    <option value="<?= (int) $it['id_toko'] ?>"><?= esc($it['nama_toko']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field-wrap"><label>POLA SHIFT KERJA</label>
                            <select name="shift_kerja">
                                <option value="">Pilih Shift</option>
                                <option value="Pagi (07:00 - 15:00)">Pagi (07:00 - 15:00)</option>
                                <option value="Siang (12:00 - 20:00)">Siang (12:00 - 20:00)</option>
                                <option value="Full Time">Full Time</option>
                            </select>
                        </div>
                        <div class="field-wrap"><label>TANGGAL MULAI BEKERJA</label><input type="date" name="tanggal_mulai_kerja" value="<?= esc(old('tanggal_mulai_kerja')) ?>"></div>
                        <div class="field-wrap"><label>KONTAK DARURAT KELUARGA</label><input name="kontak_darurat" value="<?= esc(old('kontak_darurat')) ?>" placeholder="Nomor keluarga"></div>
                        <div class="field-wrap full"><label>ALAMAT TEMPAT TINGGAL (DOMISILI)</label><textarea name="alamat" placeholder="Alamat lengkap karyawan"><?= esc(old('alamat')) ?></textarea></div>
                        <div class="field-wrap full"><label>CATATAN KHUSUS DARI PEMILIK (BU DEWI)</label><textarea name="catatan_khusus" placeholder="Catatan untuk kebutuhan internal toko"><?= esc(old('catatan_khusus')) ?></textarea></div>
                    </div>

                    <label class="verify">
                        <input type="checkbox" required>
                        <span>Saya memastikan data karyawan sudah benar dan pembuatan akun ini telah mendapat persetujuan Pemilik.</span>
                    </label>

                    <div class="form-btns">
                        <button type="reset" class="btn btn-soft">Reset Formulir</button>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Data Karyawan</button>
                    </div>
                </form>
            </section>

            <!-- ===== MATRIKS IZIN + KREDENSIAL ===== -->
            <div class="bottom-grid">
                <section class="panel" id="matriks-izin">
                    <span class="tagline">KONTROL AKSES ROLE KARYAWAN</span>
                    <h2 style="font-size:20px">Matriks Otorisasi Modul Toko</h2>
                    <p class="muted" style="margin-bottom:6px">Atur izin operasional yang tersimpan pada akun karyawan.</p>

                    <?php if ($selected): ?>
                        <form method="post" action="<?= site_url('pemilik/manajemen-karyawan/izin/' . $selected['id_pengguna']) ?>">
                            <?= csrf_field() ?>
                            <div class="muted">Pengaturan izin untuk: <b style="color:#35256f"><?= esc($selected['nama_lengkap']) ?></b></div>

                            <div class="module-title"><i class="fa-solid fa-lock-open"></i> MODUL OPERASIONAL YANG DAPAT DIIZINKAN</div>
                            <div class="module-grid">
                                <label class="module"><i class="fa-solid fa-boxes-stacked"></i><span><b>Data Barang</b><small>Kelola barang toko</small></span>
                                    <input type="checkbox" name="izin_kelola_barang" value="1" <?= !empty($selected['izin_kelola_barang']) ? 'checked' : '' ?>></label>
                                <label class="module"><i class="fa-solid fa-chart-column"></i><span><b>Laporan</b><small>Lihat laporan bisnis</small></span>
                                    <input type="checkbox" name="izin_lihat_laporan" value="1" <?= !empty($selected['izin_lihat_laporan']) ? 'checked' : '' ?>></label>
                                <label class="module"><i class="fa-solid fa-wallet"></i><span><b>Utang Pelanggan</b><small>Catat transaksi utang</small></span>
                                    <input type="checkbox" name="izin_catat_utang" value="1" <?= !empty($selected['izin_catat_utang']) ? 'checked' : '' ?>></label>
                            </div>

                            <div class="module-title"><i class="fa-solid fa-lock"></i> MODUL SENSITIF TERKUNCI MUTLAK (HANYA AKSES BU DEWI)</div>
                            <div class="module-grid">
                                <div class="module restricted"><i class="fa-solid fa-user-shield"></i><span><b>Manajemen Karyawan</b><small>Khusus Pemilik</small></span><span class="tag red" style="margin-left:auto">TERKUNCI</span></div>
                                <div class="module restricted"><i class="fa-solid fa-gear"></i><span><b>Pengaturan Toko</b><small>Khusus Pemilik</small></span><span class="tag red" style="margin-left:auto">TERKUNCI</span></div>
                                <div class="module restricted"><i class="fa-solid fa-shield-halved"></i><span><b>Dashboard Owner</b><small>Khusus Pemilik</small></span><span class="tag red" style="margin-left:auto">TERKUNCI</span></div>
                            </div>

                            <div class="form-btns" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-shield-halved"></i> Simpan Pembaruan Matriks Hak Akses</button></div>
                        </form>
                    <?php else: ?>
                        <div class="empty"><i class="fa-solid fa-lock"></i>Pilih karyawan dari tabel untuk mengatur hak aksesnya.</div>
                    <?php endif; ?>
                </section>

                <aside>
                    <div class="side-card">
                        <h3><i class="fa-solid fa-key"></i> Kredensial Akun Karyawan</h3>
                        <p>Atur ulang password akun karyawan yang dipilih. Password tersimpan dalam bentuk hash dan tidak ditampilkan kembali.</p>
                        <?php if ($selected): ?>
                            <form method="post" action="<?= site_url('pemilik/manajemen-karyawan/password/' . $selected['id_pengguna']) ?>">
                                <?= csrf_field() ?>
                                <label>AKUN TERPILIH</label>
                                <input value="<?= esc($selected['username']) ?>" readonly>
                                <label>PASSWORD BARU / PIN TERMINAL</label>
                                <input type="password" name="password_baru" minlength="8" required placeholder="Minimal 8 karakter">
                                <button class="btn btn-yellow" type="submit" style="width:100%;margin-top:14px"><i class="fa-solid fa-key"></i> Ubah Kata Sandi Akun</button>
                            </form>
                        <?php else: ?>
                            <p style="margin:0">Pilih karyawan pada tabel untuk mengatur ulang password akun.</p>
                        <?php endif; ?>
                    </div>

                    <div class="side-card dark">
                        <h3><i class="fa-solid fa-shield-halved"></i> Proteksi Total Pemilik</h3>
                        <p>Menu pengelolaan karyawan, pengaturan toko, dan hak akses Pemilik tidak diberikan kepada akun Karyawan. Pengaturan role utama tetap dikendalikan oleh Pemilik.</p>
                        <span class="tag yellow">SUPERADMIN: BU DEWI</span>
                    </div>
                </aside>
            </div>

            <!-- ===== RIWAYAT SESI ===== -->
            <section class="list-panel" id="riwayat-sesi" style="background:#fff;margin-top:18px">
                <div class="list-head">
                    <div><h2><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas & Sesi</h2><p>Aktivitas terakhir yang tercatat di sistem.</p></div>
                    <span class="pill">Log Aktivitas</span>
                </div>
                <div class="table-wrap">
                    <table style="min-width:640px">
                        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Tabel</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            <?php if (!$riwayat): ?>
                                <tr><td colspan="5" class="empty">Belum ada riwayat aktivitas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($riwayat as $log): ?>
                                    <tr>
                                        <td><?= esc($log['created_at'] ?? '-') ?></td>
                                        <td><?= esc($log['nama_lengkap'] ?? 'Pengguna sistem') ?></td>
                                        <td><b style="color:#35256f"><?= esc($log['aksi'] ?? '-') ?></b></td>
                                        <td><?= esc($log['nama_tabel'] ?? '-') ?></td>
                                        <td><?= esc($log['keterangan'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ===== 4 PILAR ===== -->
            <section class="pilar">
                <h2>4 Pilar Manajemen SDM & Keamanan Grosir Bu Dewi</h2>
                <p>Prinsip pengelolaan tenaga kerja dan keamanan akses operasional toko.</p>
                <div class="pilar-grid">
                    <div class="pilar-card"><strong>01</strong><h4>Akun Bersama Tertib</h4><p>Setiap karyawan menggunakan akun masing-masing agar aktivitas dapat ditelusuri.</p></div>
                    <div class="pilar-card"><strong>02</strong><h4>Isolasi Hak Pemilik</h4><p>Menu khusus Pemilik hanya dapat dikelola oleh akun dengan role Pemilik.</p></div>
                    <div class="pilar-card"><strong>03</strong><h4>Pengawasan Fisik Langsung</h4><p>Pemilik melakukan pengawasan operasional, penugasan, dan aktivitas staf.</p></div>
                    <div class="pilar-card"><strong>04</strong><h4>Pembaruan Rutin PIN</h4><p>Password akun perlu dijaga dan diperbarui secara berkala untuk keamanan.</p></div>
                </div>
            </section>

            <footer class="footer">© <?= date('Y') ?> Grosir Bu Dewi · Sistem Manajemen Persediaan</footer>
        </div>
    </main>

    <script>
        <?php if ($selected): ?>
            if (location.hash === '#detail-profil' || location.hash === '#edit-form' || location.search.indexOf('detail=') > -1) {
                document.getElementById(location.hash === '#edit-form' ? 'edit-form' : 'detail-profil')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        <?php endif; ?>
    </script>
</body>

</html>