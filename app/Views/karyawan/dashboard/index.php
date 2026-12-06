<?php
// Pembantu tampilan saja. Semua angka berasal dari controller / database.
$hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$qty   = static fn($x) => rtrim(rtrim(number_format((float) $x, 3, ',', '.'), '0'), ',');
$jam   = static fn($x) => $x ? date('H:i', strtotime($x)) . ' WIB' : '-';
$jamD  = static fn($x) => $x ? date('H:i:s', strtotime($x)) . ' WIB' : '-';
$kelas = static fn($s) => strtolower(preg_replace('/[^a-z]+/i', '-', (string) $s));
$h     = kry_hitungan();
$nama  = session('nama') ?? 'Karyawan';
$kode  = 'KRY-' . str_pad((string) (session('id_pengguna') ?? 0), 3, '0', STR_PAD_LEFT);
$namaRentang = ['hari-ini' => 'Hari Ini', 'kemarin' => 'Kemarin', '7-hari' => '7 Hari Terakhir'][$rentang];
$adaGrafik   = $ringkas_grafik['total'] > 0;
$puncak      = $kurva['puncak'];

// Detail untuk kartu notifikasi, diambil dari data yang sudah ada
$detailMenipis = implode(', ', array_map(
    static fn($r) => esc($r['nama_barang']) . ' (' . $qty($r['stok_toko']) . ' ' . esc($r['singkatan']) . ')',
    $menipis_detail
));
$chatBaru = null;
foreach ($chat as $c) {
    if ($c['status_proses'] === 'Baru') { $chatBaru = $c; break; }
}
?>
<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>
/* Semua kelas memakai awalan kd supaya tidak bentrok dengan CSS layout lama */
.kd{--indigo:#322470;--kuning:#EDCC4D;--sand:#E5DBD1;--coklat:#623F1B;--merah:#BB240A;--hijau:#1b8a5a;--krem:#FBF7F2;--teks:#2a2342;--redup:#7a7186;
    font-family:'DM Sans',system-ui,sans-serif;color:var(--teks);display:grid;gap:22px}
.kd *{box-sizing:border-box}
.kd h1,.kd h2,.kd h3{font-family:'DM Serif Display',Georgia,serif;font-weight:400;margin:0;color:var(--indigo)}
.kd p{margin:0}
.kd a{text-decoration:none;color:inherit}
.kd .material-symbols-outlined{font-size:20px;vertical-align:middle}

/* Header halaman */
/* Header dashboard ringkas mengikuti gambar referensi */
.kd-hero{
    display:grid;
    grid-template-columns:minmax(250px,1fr) auto;
    align-items:center;
    gap:18px;
    min-height:90px;
    padding:15px 18px;
    border-radius:16px;
    background:linear-gradient(110deg,#F7EBDD,#FFF9F0);
    border:1px solid #F0E2D4;
}
.kd-hero h1{font-size:23px;line-height:1.15}
.kd-hero p{
    color:var(--redup);
    margin-top:5px;
    max-width:390px;
    font-size:10px;
    line-height:1.45;
}
.kd-info{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:7px;
    flex-wrap:nowrap;
}
.kd-info>div{
    display:flex;
    gap:8px;
    align-items:center;
    min-height:48px;
    background:#fff;
    border:1px solid #F0E7DF;
    border-radius:9px;
    padding:7px 9px;
}
.kd-info>div:nth-child(1){width:158px}
.kd-info>div:nth-child(2){width:150px}
.kd-info>div:nth-child(3){
    width:112px;
    background:#EAF8F0;
    border-color:#D9F0E2;
}
.kd-info .material-symbols-outlined{
    flex:none;
    display:grid;
    place-items:center;
    width:27px;
    height:27px;
    padding:0;
    background:#F7F1EA;
    border-radius:7px;
    color:var(--indigo);
    font-size:16px;
}
.kd-info>div:nth-child(3) .material-symbols-outlined{
    background:#D8F1E3;
    color:#16865B;
}
.kd-info p{min-width:0}
.kd-info small{
    display:block;
    margin-bottom:2px;
    font-size:7px;
    line-height:1.2;
    letter-spacing:.06em;
    text-transform:uppercase;
    color:var(--redup);
}
.kd-info b{
    display:block;
    font-size:9px;
    line-height:1.3;
    color:var(--indigo);
}
.kd-info>div:nth-child(3) b{color:#16865B}
.kd-info>div:nth-child(3) small{color:#5B9A78}

.kd-judul h2{font-size:22px}
.kd-judul p{font-size:13px;color:var(--redup);margin-top:2px}

/* Kartu ringkasan */
.kd-stat-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px}
.kd-stat{display:flex;flex-direction:column;gap:6px;background:#fff;border:1px solid var(--sand);border-radius:18px;padding:16px;transition:.15s}
.kd-stat:hover{box-shadow:0 8px 22px rgba(50,36,112,.12);transform:translateY(-2px)}
.kd-stat-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.kd-stat-top small{font-size:10px;letter-spacing:.07em;text-transform:uppercase;color:var(--redup);font-weight:600}
.kd-ico{flex:none;width:34px;height:34px;border-radius:10px;display:grid;place-items:center;background:#ECE8F7;color:var(--indigo)}
.kd-ico.kuning{background:#FBF1C8;color:var(--coklat)}.kd-ico.merah{background:#FCE3DD;color:var(--merah)}.kd-ico.hijau{background:#DDF3E8;color:var(--hijau)}
.kd-stat strong{font-family:'DM Serif Display',Georgia,serif;font-weight:400;font-size:27px;color:var(--indigo);display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.kd-stat strong span{font-family:'DM Sans',sans-serif;font-size:13px;color:var(--redup)}
.kd-stat strong.merah{color:var(--merah)}.kd-stat strong.hijau{color:var(--hijau)}
.kd-stat>p{font-size:12px;color:var(--redup);flex:1}
.kd-chip{display:flex;justify-content:space-between;gap:8px;background:var(--krem);border-radius:10px;padding:8px 10px;font-size:10.5px;color:var(--redup)}
.kd-chip b{color:var(--indigo);text-align:right}
.kd-chip.merah{
    background:#C92C2C !important;
    border:1px solid #C92C2C !important;
    color:#FFFFFF !important;
}
.kd-chip.merah span,
.kd-chip.merah b{
    color:#FFFFFF !important;
}

/* Pil status */
.kd-pill{display:inline-block;font-style:normal;font-family:'DM Sans',sans-serif;font-size:10.5px;font-weight:700;padding:3px 10px;border-radius:999px;background:var(--sand);color:var(--coklat);white-space:nowrap}
.kd-pill.kuning,.kd-pill.s-menunggu,.kd-pill.s-menunggu-konfirmasi{background:var(--kuning);color:#4a3a05}
.kd-pill.kuning-muda{background:#FBF1C8;color:#6b5400}
.kd-pill.merah,.kd-pill.s-baru,.kd-pill.s-dibatalkan,.kd-pill.s-ditolak{background:var(--merah);color:#fff}
.kd-pill.merah-tua{background:#8f1b07;color:#fff}
.kd-pill.hijau,.kd-pill.s-siap-diambil{background:#CFF0DF;color:#0f6a43}
.kd-pill.s-diproses,.kd-pill.s-sedang-diproses{background:#DCD6F2;color:var(--indigo)}
.kd-pill.s-selesai,.kd-pill.pudar{background:#EFEAE4;color:#6f655d}

/* Aksi cepat */
.kd-aksi-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px}
.kd-aksi{display:flex;flex-direction:column;gap:6px;background:#fff;border:1px solid var(--sand);border-radius:18px;padding:16px;transition:.15s}
.kd-aksi:hover{border-color:var(--indigo);box-shadow:0 8px 22px rgba(50,36,112,.12)}
.kd-aksi .kd-ico{width:42px;height:42px;margin-bottom:10px;background:var(--sand);color:var(--coklat)}
.kd-aksi .kd-ico.utama{background:var(--indigo);color:#fff}
.kd-aksi b{font-size:14px;color:var(--indigo)}
.kd-aksi p{font-size:12px;color:var(--redup);flex:1}
.kd-aksi em{font-style:normal;font-size:12px;font-weight:700;color:var(--indigo);display:flex;align-items:center;gap:4px;margin-top:10px}
.kd-aksi em .material-symbols-outlined{font-size:16px}

/* Panel umum */
.kd-panel{background:#fff;border:1px solid var(--sand);border-radius:22px;padding:24px}
.kd-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:16px}
.kd-head h3{font-size:21px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.kd-head p{font-size:12.5px;color:var(--redup);margin-top:3px}
.kd-dua{display:grid;grid-template-columns:1fr 1fr;gap:22px}
.kd-dua.rapat{gap:14px;margin-bottom:16px}
.kd-tab{display:inline-flex;background:var(--krem);border-radius:12px;padding:4px;gap:2px}
.kd-tab a{padding:7px 14px;border-radius:9px;font-size:12px;font-weight:600;color:var(--redup)}
.kd-tab a.on{background:var(--indigo);color:#fff}
.kd-tombol{display:inline-flex;align-items:center;gap:6px;background:var(--indigo);color:#fff!important;border-radius:11px;padding:9px 14px;font-size:12px;font-weight:700}
.kd-tombol.hijau{background:var(--hijau)}
.kd-lebar{display:block;text-align:center;background:var(--krem);border-radius:12px;padding:12px;font-size:12.5px;font-weight:700;color:var(--indigo);margin-top:14px}
.kd-lebar:hover{background:var(--sand)}
.kd-kosong{text-align:center;color:var(--redup);font-size:13px;padding:28px 10px;background:var(--krem);border-radius:14px}

/* Grafik */
.kd-ringkas{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;background:var(--krem);border-radius:16px;padding:14px;margin-bottom:18px}
.kd-ringkas>div{display:flex;gap:12px;align-items:center}
.kd-ringkas small{display:block;font-size:10px;letter-spacing:.06em;text-transform:uppercase;color:var(--redup)}
.kd-ringkas b{font-family:'DM Serif Display',Georgia,serif;font-weight:400;font-size:22px;color:var(--indigo)}
.kd-ringkas b span{font-family:'DM Sans',sans-serif;font-size:12px;color:var(--redup)}
.kd-chart{position:relative;height:250px;margin:0 22px}
.kd-chart svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
.kd-dot{position:absolute;width:10px;height:10px;margin:-5px 0 0 -5px;border-radius:50%;background:#fff;border:2px solid var(--indigo)}
.kd-dot.puncak{width:14px;height:14px;margin:-7px 0 0 -7px;background:var(--kuning);border-color:var(--indigo)}
.kd-tip{position:absolute;transform:translate(-50%,-135%);background:var(--indigo);color:#fff;border-radius:10px;padding:8px 14px;font-size:12px;font-weight:700;white-space:nowrap;box-shadow:0 6px 16px rgba(50,36,112,.3)}
.kd-tip small{display:block;font-size:10px;font-weight:500;color:var(--kuning)}
.kd-sumbu{position:relative;height:22px;margin:10px 22px 0}
.kd-sumbu span{position:absolute;transform:translateX(-50%);font-size:11px;color:var(--redup)}
.kd-catatan{display:flex;gap:8px;align-items:center;background:var(--krem);border-radius:12px;padding:10px 14px;font-size:12px;color:var(--redup);margin-top:14px}

/* Tabel */
.kd-tabel{overflow-x:auto;border-radius:14px}
.kd table{width:100%;border-collapse:collapse;font-size:13px}
.kd th{background:var(--krem);text-align:left;font-size:10.5px;letter-spacing:.05em;text-transform:uppercase;color:var(--redup);padding:12px 14px;white-space:nowrap}
.kd td{padding:14px;border-bottom:1px solid #F1EAE2;vertical-align:middle}
.kd tr:last-child td{border-bottom:0}
.kd tr.baris-habis td{background:#FDF3F0}
.kd td small{display:block;color:var(--redup);font-size:11px;margin-top:2px}
.kd .kode{font-weight:700;color:var(--indigo)}
.kd .kode.merah,.kd .merah{color:var(--merah)}
.kd .oranye{color:#c26a07}.kd .hijau{color:var(--hijau)}
.kd-mini{display:inline-flex;align-items:center;gap:5px;white-space:nowrap;background:#fff;border:1px solid var(--sand);border-radius:9px;padding:7px 12px;font-size:11.5px;font-weight:700;color:var(--indigo)}
.kd-mini.gelap{background:var(--indigo);border-color:var(--indigo);color:#fff}
.kd-mini.pudar{background:transparent;border-color:transparent;color:var(--redup);font-weight:500}
.kd-mini .material-symbols-outlined{font-size:16px}
.kd-status{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:var(--redup)}
.kd-status.ok{color:var(--hijau)}.kd-status::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}

/* Pesan WhatsApp */
.kd-chat{display:flex;justify-content:space-between;align-items:center;gap:12px;background:var(--krem);border-radius:14px;padding:14px 16px;margin-bottom:10px}
.kd-chat b{color:var(--indigo)}
.kd-chat small{color:var(--redup);margin-left:8px;font-size:11px}
.kd-chat p{font-size:12.5px;color:var(--redup);margin-top:4px}

/* Ringkasan persediaan */
.kd-rk{background:var(--krem);border-radius:16px;padding:16px}
.kd-rk h4{margin:0 0 12px;font-size:14px;color:var(--indigo);display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.kd-rk h4 em{margin-left:auto;font-style:normal;font-size:11px;background:#fff;border-radius:999px;padding:3px 10px;color:var(--redup);font-weight:600}
.kd-rk>div{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px}
.kd-rk>div p{background:#fff;border-radius:12px;padding:10px 14px}
.kd-rk>div small{display:block;font-size:10px;letter-spacing:.05em;text-transform:uppercase;color:var(--redup)}
.kd-rk>div b{font-family:'DM Serif Display',Georgia,serif;font-weight:400;font-size:22px}
.kd-rk>small{font-size:12px;color:var(--redup)}

/* Notifikasi dan SOP */
.kd-notif{display:flex;justify-content:space-between;align-items:center;gap:12px;border-radius:14px;padding:14px 16px;margin-bottom:10px;background:#FDF3F0;border:1px solid #F6D5CD}
.kd-notif.kuning{background:#FCF6DC;border-color:#F1E3A2}
.kd-notif small{display:block;font-size:10px;letter-spacing:.06em;text-transform:uppercase;font-weight:700;color:var(--merah)}
.kd-notif.kuning small{color:#8a6a00}
.kd-notif b{display:block;color:var(--indigo);font-size:14px;margin-top:3px}
.kd-notif p{font-size:12px;color:var(--redup);margin-top:3px}
.kd-sop{display:flex;gap:14px;background:var(--krem);border-radius:14px;padding:14px 16px;margin-bottom:10px}
.kd-sop>span{flex:none;width:28px;height:28px;border-radius:50%;background:var(--indigo);color:#fff;display:grid;place-items:center;font-size:12px;font-weight:700}
.kd-sop b{color:var(--indigo);font-size:14px}
.kd-sop p{font-size:12.5px;color:var(--redup);margin-top:3px}

@media(max-width:1400px){.kd-stat-grid,.kd-aksi-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.kd-dua{grid-template-columns:1fr}.kd-ringkas{grid-template-columns:1fr}}
@media(max-width:600px){.kd-stat-grid,.kd-aksi-grid{grid-template-columns:repeat(2,1fr)}.kd-hero{padding:20px}.kd-chart,.kd-sumbu{margin-left:8px;margin-right:8px}}

/* Header tetap rapi pada layar tablet dan ponsel */
@media(max-width:1100px){
    .kd-hero{grid-template-columns:1fr;gap:12px}
    .kd-info{justify-content:flex-start;flex-wrap:wrap}
}
@media(max-width:600px){
    .kd-hero{padding:16px}
    .kd-hero h1{font-size:21px}
    .kd-info{display:grid;grid-template-columns:1fr 1fr;width:100%}
    .kd-info>div,
    .kd-info>div:nth-child(1),
    .kd-info>div:nth-child(2),
    .kd-info>div:nth-child(3){width:100%}
    .kd-info>div:nth-child(3){grid-column:1 / -1}
}
</style>

<div class="kd">

<!-- Header halaman -->
<section class="kd-hero">
    <div>
        <h1>Dashboard Karyawan</h1>
        <p>Pantau aktivitas operasional dan kelola pekerjaan harian Grosir Bu Dewi.</p>
    </div>
    <div class="kd-info">
        <div>
            <span class="material-symbols-outlined">calendar_month</span>
            <p>
                <small>Hari &amp; Tanggal</small>
                <b id="kdTanggalWib"><?= $hari[(int) date('w')] ?>, <?= date('j') . ' ' . $bulan[(int) date('n')] . ' ' . date('Y') ?></b>
            </p>
        </div>

        <div>
            <span class="material-symbols-outlined">badge</span>
            <p>
                <small>Akun Login</small>
                <b><?= esc($nama) ?> (<?= $kode ?>)</b>
            </p>
        </div>

        <div>
            <span class="material-symbols-outlined">storefront</span>
            <p>
                <small>Status Toko</small>
                <b id="kdStatusToko">Memuat status...</b>
                <small id="kdShiftToko">Memeriksa waktu WIB</small>
            </p>
        </div>
    </div>
</section>

<!-- Ringkasan operasional -->
<div class="kd-judul"><h2>Ringkasan Operasional Hari Ini</h2><p>Metrik transaksi dan alur pesanan real time shift aktif</p></div>
<section class="kd-stat-grid">
    <a class="kd-stat" href="<?= base_url('karyawan/riwayat-transaksi') ?>">
        <div class="kd-stat-top"><small>Total Penjualan</small><span class="kd-ico"><span class="material-symbols-outlined">payments</span></span></div>
        <strong><?= kry_rp($jual['total']) ?></strong><p>Total nilai transaksi tercatat hari ini</p>
        <div class="kd-chip"><span>Metode Kasir</span><b><?= $metode ? esc(str_replace('QRIS Statis', 'QRIS', implode(', ', $metode)))
            : '-' ?></b></div>
    </a>
    <a class="kd-stat" href="<?= base_url('karyawan/riwayat-transaksi') ?>">
        <div class="kd-stat-top"><small>Jumlah Transaksi</small><span class="kd-ico"><span class="material-symbols-outlined">receipt_long</span></span></div>
        <strong><?= (int) $jual['jumlah'] ?> <span>transaksi</span></strong><p>Struk penjualan kasir shift berjalan</p>
        <div class="kd-chip"><span>Rata rata/Jam</span><b>~<?= str_replace('.', ',', (string) $per_jam) ?> trx</b></div>
    </a>
    <a class="kd-stat" href="<?= base_url('karyawan/pesanan-online') ?>">
        <div class="kd-stat-top"><small>Pesanan Online</small><span class="kd-ico kuning"><span class="material-symbols-outlined">shopping_bag</span></span></div>
        <strong><?= $h['online'] ?> <i class="kd-pill kuning">Menunggu</i></strong><p>Perlu konfirmasi &amp; siapkan item rak</p>
        <div class="kd-chip"><span>Masuk Hari Ini</span><b><?= $online_hari_ini ?> pesanan</b></div>
    </a>
    <a class="kd-stat" href="<?= base_url('karyawan/persediaan') ?>">
        <div class="kd-stat-top"><small>Stok Menipis</small><span class="kd-ico merah"><span class="material-symbols-outlined">warning</span></span></div>
        <strong class="merah"><?= $h['menipis'] ?> <i class="kd-pill merah">Perhatian</i></strong><p>Produk di bawah batas minimum rak</p>
        <div class="kd-chip merah"><span>Stok Kosong</span><b><?= $h['kosong'] ?> SKU</b></div>
    </a>
    <a class="kd-stat" href="<?= base_url('karyawan/pesanan-whatsapp') ?>">
        <div class="kd-stat-top"><small>Pesanan WhatsApp</small><span class="kd-ico hijau"><span class="material-symbols-outlined">chat</span></span></div>
        <strong class="hijau"><?= $h['wa'] ?> <i class="kd-pill hijau">Chat Baru</i></strong><p>Perlu pencatatan nota kasir manual</p>
        <div class="kd-chip"><span>Masuk Hari Ini</span><b><?= $wa_hari_ini ?> chat</b></div>
    </a>
    <a class="kd-stat" href="<?= base_url('karyawan/riwayat-transaksi') ?>">
        <div class="kd-stat-top"><small>Kasir Terakhir</small><span class="kd-ico"><span class="material-symbols-outlined">schedule</span></span></div>
        <strong><?= $jual['terakhir'] ? date('H:i', strtotime($jual['terakhir'])) : '--:--' ?> <span>WIB</span></strong>
        <p><?= $transaksi ? '#' . esc($transaksi[0]['no_nota']) : 'Belum ada transaksi hari ini' ?></p>
        <?php if ($transaksi): ?><div class="kd-chip"><span>Nilai Nota</span><b><?= kry_rp($transaksi[0]['total_belanja']) ?></b></div><?php endif; ?>
    </a>
</section>

<!-- Aksi cepat -->
<div class="kd-judul"><h2>Aksi Cepat Operasional</h2><p>Pintasan fitur harian untuk mempercepat pelayanan kasir &amp; logistik toko</p></div>
<section class="kd-aksi-grid">
    <?php foreach ([
        ['penjualan', 'shopping_cart', 'Catat Penjualan', 'Buka kasir POS tunai/QRIS', 'Buka Kasir', true],
        ['barang', 'search', 'Cari Barang', 'Cek harga modal, jual & rak SKU', 'Cari SKU', false],
        ['persediaan', 'inventory', 'Periksa Stok', 'Lihat fisik rak toko & gudang palet', 'Cek Stok', false],
        ['pembelian', 'shopping_bag', 'Catat Pembelian', 'Input kulakan masuk dari supplier', 'Input Masuk', false],
        ['pesanan-online', 'description', 'Pesanan Online', 'Buka antrean & verifikasi item', 'Antrean Masuk', false],
        ['utang', 'account_balance_wallet', 'Catat Utang', 'Nota utang khusus mitra terdaftar', 'Buku Utang', false],
    ] as [$slug, $ikon, $nm, $ket, $cta, $utama]): ?>
        <a class="kd-aksi" href="<?= base_url('karyawan/' . $slug) ?>">
            <span class="kd-ico <?= $utama ? 'utama' : '' ?>"><span class="material-symbols-outlined"><?= $ikon ?></span></span>
            <b><?= $nm ?></b><p><?= $ket ?></p><em><?= $cta ?> <span class="material-symbols-outlined">arrow_forward</span></em>
        </a>
    <?php endforeach; ?>
</section>

<!-- Aktivitas penjualan -->
<section class="kd-panel">
    <div class="kd-head">
        <div><h3>Aktivitas Penjualan <?= esc($namaRentang) ?></h3><p>Kurva volume transaksi kasir per <?= $rentang === '7-hari' ? 'hari' : 'jam' ?> operasional toko</p></div>
        <div class="kd-tab">
            <?php foreach (['hari-ini' => 'Hari Ini', 'kemarin' => 'Kemarin', '7-hari' => '7 Hari Terakhir'] as $k => $v): ?>
                <a href="<?= base_url('karyawan/dashboard?rentang=' . $k) ?>" class="<?= $rentang === $k ? 'on' : '' ?>"><?= $v ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="kd-ringkas">
        <div><span class="kd-ico"><span class="material-symbols-outlined">payments</span></span>
            <p><small>Total Penjualan <?= esc($namaRentang) ?></small><b><?= kry_rp($ringkas_grafik['total']) ?></b></p></div>
        <div><span class="kd-ico"><span class="material-symbols-outlined">receipt_long</span></span>
            <p><small>Jumlah Transaksi</small><b><?= (int) $ringkas_grafik['trx'] ?> <span>Struk Kasir</span></b></p></div>
        <div><span class="kd-ico kuning"><span class="material-symbols-outlined">calculate</span></span>
            <p><small>Rata rata Nilai Transaksi</small><b><?= kry_rp($ringkas_grafik['rata']) ?> <span>/transaksi</span></b></p></div>
    </div>

    <?php if ($adaGrafik): ?>
        <div class="kd-chart">
            <svg viewBox="0 0 1000 240" preserveAspectRatio="none" aria-hidden="true">
                <defs><linearGradient id="kdArea" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#322470" stop-opacity=".22"/><stop offset="1" stop-color="#322470" stop-opacity="0"/>
                </linearGradient></defs>
                <?php foreach ([40, 110, 180] as $gy): ?>
                    <line x1="0" x2="1000" y1="<?= $gy ?>" y2="<?= $gy ?>" stroke="#E5DBD1" stroke-dasharray="5 6" vector-effect="non-scaling-stroke"/>
                <?php endforeach; ?>
                <line x1="0" x2="1000" y1="225" y2="225" stroke="#E5DBD1" vector-effect="non-scaling-stroke"/>
                <?php if ($kurva['area']): ?><path d="<?= $kurva['area'] ?>" fill="url(#kdArea)"/><?php endif; ?>
                <path d="<?= $kurva['garis'] ?>" fill="none" stroke="#322470" stroke-width="3" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
            </svg>
            <?php foreach ($kurva['titik'] as $i => $p): ?>
                <span class="kd-dot <?= $i === $puncak ? 'puncak' : '' ?>" style="left:<?= $p['kiri'] ?>%;top:<?= $p['atas'] ?>%"
                      title="<?= esc($grafik[$i]['label']) ?>: <?= (int) $grafik[$i]['trx'] ?> transaksi (<?= kry_rp($grafik[$i]['total']) ?>)"></span>
            <?php endforeach; ?>
            <?php if ($puncak !== null): $pt = $kurva['titik'][$puncak]; $g = $grafik[$puncak]; ?>
                <div class="kd-tip" style="left:<?= min(max($pt['kiri'], 12), 88) ?>%;top:<?= $pt['atas'] ?>%">
                    <small><?= $rentang === '7-hari' ? 'Tanggal' : 'Pukul' ?> <?= esc($g['label']) ?> (Puncak)</small>
                    <?= (int) $g['trx'] ?> Transaksi (<?= kry_rp($g['total']) ?>)
                </div>
            <?php endif; ?>
        </div>
        <div class="kd-sumbu">
            <?php foreach ($grafik as $i => $g): if ($i % $kurva['langkah'] === 0): ?>
                <span style="left:<?= $kurva['titik'][$i]['kiri'] ?>%"><?= esc($g['label']) ?></span>
            <?php endif; endforeach; ?>
        </div>
        <div class="kd-catatan"><span class="material-symbols-outlined">info</span>Grafik hanya menampilkan nilai penjualan kasir, tanpa margin laba atau data keuangan pemilik.</div>
    <?php else: ?>
        <div class="kd-kosong">Belum ada penjualan pada rentang ini.</div>
    <?php endif; ?>
</section>

<!-- Pesanan online dan WhatsApp -->
<section class="kd-dua">
    <div class="kd-panel">
        <div class="kd-head">
            <div><h3>Pesanan Online Terbaru <i class="kd-pill kuning"><?= $h['online'] ?> Menunggu</i></h3><p>Antrean pesanan website yang perlu diproses</p></div>
        </div>
        <?php if ($online): ?>
        <div class="kd-tabel"><table>
            <thead><tr><th>No. Pesanan</th><th>Pelanggan</th><th>Item</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($online as $o): ?>
                <tr>
                    <td><b class="kode"><?= esc($o['kode_pesanan']) ?></b><small><?= $jam($o['tanggal_pesanan']) ?></small></td>
                    <td><b><?= esc($o['nama_pelanggan']) ?></b></td>
                    <td><?= (int) $o['item'] ?> Produk</td>
                    <td><b class="kode"><?= kry_rp($o['total_pesanan']) ?></b></td>
                    <td><i class="kd-pill s-<?= $kelas($o['status_pesanan']) ?>"><?= esc($o['status_pesanan']) ?></i></td>
                    <td><a class="kd-mini gelap" href="<?= base_url('karyawan/pesanan-online') ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?><div class="kd-kosong">Belum ada pesanan online.</div><?php endif; ?>
        <a class="kd-lebar" href="<?= base_url('karyawan/pesanan-online') ?>">Lihat Semua Pesanan Online (<?= $h['online'] ?> Menunggu)</a>
    </div>

    <div class="kd-panel">
        <div class="kd-head">
            <div><h3>Pesanan WhatsApp <i class="kd-pill hijau"><?= $h['wa'] ?> Chat</i></h3><p>Input manual chat WhatsApp pelanggan ke sistem kasir</p></div>
            <a class="kd-tombol hijau" href="<?= base_url('karyawan/pesanan-whatsapp') ?>"><span class="material-symbols-outlined">add</span> Catat Pesanan WA</a>
        </div>
        <?php foreach ($chat as $c): ?>
            <div class="kd-chat">
                <div><b><?= esc($c['nomor_wa']) ?></b><small><?= $jam($c['waktu_pesan']) ?></small>
                    <p><?= esc(mb_strimwidth($c['isi_pesan'], 0, 80, '...')) ?></p>
                    <p><i class="kd-pill s-<?= $kelas($c['status_proses']) ?>"><?= esc($c['status_proses']) ?></i></p></div>
                <a class="kd-mini <?= $c['status_proses'] === 'Baru' ? 'gelap' : '' ?>" href="<?= base_url('karyawan/pesanan-whatsapp') ?>"><?= $c['status_proses'] === 'Baru' ? 'Catat Nota' : 'Detail' ?></a>
            </div>
        <?php endforeach; ?>
        <?php if (! $chat): ?><div class="kd-kosong">Belum ada pesan WhatsApp masuk.</div><?php endif; ?>
        <a class="kd-lebar" href="<?= base_url('karyawan/pesanan-whatsapp') ?>">Buka Riwayat Catatan Pesanan Chat</a>
    </div>
</section>

<!-- Informasi persediaan -->
<section class="kd-panel">
    <div class="kd-head">
        <div><h3>Informasi Persediaan Barang</h3><p>Monitoring sinkronisasi stok antara rak display toko dan gudang palet</p></div>
        <a class="kd-tombol" href="<?= base_url('karyawan/persediaan') ?>"><span class="material-symbols-outlined">inventory</span> Lihat Persediaan Lengkap</a>
    </div>
    <div class="kd-dua rapat">
        <div class="kd-rk">
            <h4><span class="material-symbols-outlined">storefront</span> Stok Toko (Rak Display &amp; Kasir) <em><?= $jenis_toko ?> Jenis Produk</em></h4>
            <div>
                <p class="<?= $h['menipis'] > 0 ? 'merah' : 'hijau' ?>"><small>Stok menipis di rak</small><b><?= $h['menipis'] ?> SKU</b></p>
                <p class="<?= $h['kosong'] > 0 ? 'merah' : 'hijau' ?>"><small>Stok rak kosong</small><b><?= $h['kosong'] ?> SKU</b></p>
            </div>
            <small>Segera pindahkan unit barang dari gudang palet jika stok rak menipis.</small>
        </div>
        <div class="kd-rk">
            <h4><span class="material-symbols-outlined">warehouse</span> Stok Gudang (Palet &amp; Penyimpanan) <em><?= $jenis_gudang ?> Jenis Produk</em></h4>
            <div>
                <p class="<?= $gudang_menipis > 0 ? 'oranye' : 'hijau' ?>"><small>Stok menipis global</small><b><?= $gudang_menipis ?> SKU</b></p>
                <p class="<?= $gudang_kosong > 0 ? 'merah' : 'hijau' ?>"><small>Stok gudang kosong</small><b><?= $gudang_kosong ?> SKU</b></p>
            </div>
            <small>Pantau cadangan gudang dan jadwalkan pengadaan kulakan.</small>
        </div>
    </div>
    <?php if ($stok): ?>
    <div class="kd-tabel"><table>
        <thead><tr><th>Kode SKU</th><th>Nama Produk</th><th>Kategori</th><th>Stok Toko (Rak)</th><th>Stok Gudang</th><th>Batas Min.</th><th>Status</th><th>Tindakan Cepat</th></tr></thead>
        <tbody>
        <?php foreach ($stok as $s):
            $habis = (float) $s['stok_toko'] <= 0;
            $tipis = (float) $s['stok_toko'] <= (float) $s['stok_minimum'] && (float) $s['stok_minimum'] > 0;
            $global = $tipis && (float) $s['stok_gudang'] <= (float) $s['stok_minimum'];
            if ($habis)       { $st = ['Stok Toko Habis', 'merah-tua']; $aksi = $s['stok_gudang'] > 0 ? ['Pindahkan dari Gudang', 'gelap', 'persediaan'] : ['Pengajuan Kulakan', '', 'pembelian']; }
            elseif ($global)  { $st = ['Menipis Global', 'kuning-muda']; $aksi = ['Pengajuan Kulakan', '', 'pembelian']; }
            elseif ($tipis)   { $st = ['Stok Menipis', 'kuning']; $aksi = ['Ajukan Restock Rak', '', 'persediaan']; }
            else              { $st = ['Stok Aman', 'hijau']; $aksi = ['Normal', 'pudar', 'persediaan']; }
        ?>
            <tr class="<?= $habis ? 'baris-habis' : '' ?>">
                <td><b class="kode <?= $habis ? 'merah' : '' ?>"><?= esc($s['kode_barang']) ?></b></td>
                <td><b><?= esc($s['nama_barang']) ?></b></td>
                <td><?= esc($s['nama_kategori']) ?></td>
                <td><b class="<?= $habis ? 'merah' : ($tipis ? 'oranye' : 'hijau') ?>"><?= $qty($s['stok_toko']) . ' ' . esc($s['singkatan']) ?></b></td>
                <td><?= $qty($s['stok_gudang']) . ' ' . esc($s['singkatan']) ?></td>
                <td>Min. <?= $qty($s['stok_minimum']) ?></td>
                <td><i class="kd-pill <?= $st[1] ?>"><?= $st[0] ?></i></td>
                <td><a class="kd-mini <?= $aksi[1] ?>" href="<?= base_url('karyawan/' . $aksi[2]) ?>"><?= $aksi[0] ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?><div class="kd-kosong">Belum ada data stok barang.</div><?php endif; ?>
</section>

<!-- Transaksi kasir terbaru -->
<section class="kd-panel">
    <div class="kd-head">
        <div><h3>Transaksi Kasir Terbaru <i class="kd-pill pudar">Menampilkan <?= count($transaksi) ?> dari <?= (int) $jual['jumlah'] ?> transaksi hari ini</i></h3>
            <p>Daftar struk transaksi langsung kasir fisik Grosir Bu Dewi hari ini</p></div>
    </div>
    <?php if ($transaksi): ?>
    <div class="kd-tabel"><table>
        <thead><tr><th>ID Struk</th><th>Waktu Kasir</th><th>Nama Pelanggan</th><th>Jumlah Item</th><th>Total Bayar</th><th>Metode Bayar</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($transaksi as $x): ?>
            <tr>
                <td><b class="kode"><?= esc($x['no_nota']) ?></b></td>
                <td><?= $jamD($x['tanggal_penjualan']) ?></td>
                <td><b><?= esc($x['nama']) ?></b></td>
                <td><?= (int) $x['item'] ?> item</td>
                <td><b class="kode"><?= kry_rp($x['total_belanja']) ?></b></td>
                <td><i class="kd-pill pudar"><?= esc($x['metode_pembayaran']) ?></i></td>
                <td><span class="kd-status <?= $x['status_penjualan'] === 'Selesai' ? 'ok' : '' ?>"><?= esc($x['status_penjualan']) ?></span></td>
                <td><a class="kd-mini" href="<?= base_url('karyawan/riwayat-transaksi') ?>"><span class="material-symbols-outlined">print</span> Lihat Struk</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?><div class="kd-kosong">Belum ada transaksi kasir.</div><?php endif; ?>
    <a class="kd-lebar" href="<?= base_url('karyawan/riwayat-transaksi') ?>">Lihat Semua Riwayat Transaksi Kasir Lengkap</a>
</section>

<!-- Notifikasi dan panduan -->
<section class="kd-dua">
    <div class="kd-panel">
        <div class="kd-head"><div><h3>Notifikasi &amp; Peringatan Operasional</h3></div>
            <span class="kd-pill merah"><?= (int) ($h['menipis'] > 0) + (int) ($h['online'] > 0) + (int) ($h['wa'] > 0) + (int) ($h['kosong'] > 0) ?> Perlu Ditindak</span></div>
        <?php foreach ([
            [$h['menipis'], 'persediaan', 'Prioritas Tinggi', $h['menipis'] . ' produk memiliki stok di bawah batas minimum', $detailMenipis, 'Periksa Stok', ''],
            [$h['kosong'], 'persediaan', 'Stok Kosong', $h['kosong'] . ' produk stok rak toko habis', '', 'Periksa Stok', ''],
            [$h['online'], 'pesanan-online', 'Pesanan Baru', $h['online'] . ' pesanan online menunggu konfirmasi', '', 'Proses Pesanan', 'kuning'],
            [$h['wa'], 'pesanan-whatsapp', 'Chat Masuk', $h['wa'] . ' pesan WhatsApp belum dicatat jadi nota',
                $chatBaru ? 'Terbaru dari ' . esc($chatBaru['nomor_wa']) . ' (' . $jam($chatBaru['waktu_pesan']) . ')' : '', 'Buka Form', 'kuning'],
        ] as [$n, $slug, $tag, $teks, $detail, $tombol, $warna]): if ($n > 0): ?>
            <a class="kd-notif <?= $warna ?>" href="<?= base_url('karyawan/' . $slug) ?>">
                <div><small><?= $tag ?></small><b><?= esc($teks) ?></b><?php if ($detail): ?><p><?= $detail ?></p><?php endif; ?></div>
                <span class="kd-mini gelap"><?= $tombol ?></span>
            </a>
        <?php endif; endforeach; ?>
        <?php if (! ($h['menipis'] || $h['kosong'] || $h['online'] || $h['wa'])): ?><div class="kd-kosong">Tidak ada peringatan. Semua aman.</div><?php endif; ?>
    </div>
    <div class="kd-panel">
        <div class="kd-head"><div><h3>Panduan Operasional Karyawan</h3><p>Standar Prosedur (SOP) wajib dipatuhi seluruh staf kasir dan gudang Grosir Bu Dewi:</p></div></div>
        <?php foreach ([
            ['Pencatatan Struk Mutlak', 'Setiap penjualan wajib dicatat di kasir, termasuk pesanan lewat WhatsApp.'],
            ['Verifikasi Stok Fisik', 'Cocokkan stok rak dengan sistem sebelum konfirmasi pesanan online.'],
            ['Utang Hanya untuk Mitra Terdaftar', 'Periksa batas utang pelanggan sebelum mencatat nota utang.'],
        ] as $i => [$jdl, $ket]): ?>
            <div class="kd-sop"><span><?= $i + 1 ?></span><div><b><?= $jdl ?></b><p><?= $ket ?></p></div></div>
        <?php endforeach; ?>
    </div>
</section>

</div>

<script>
(() => {
    const zonaWaktu = 'Asia/Jakarta';
    const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const namaBulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    function ambilWaktuWib() {
        const bagian = new Intl.DateTimeFormat('en-GB', {
            timeZone: zonaWaktu,
            weekday: 'short',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23'
        }).formatToParts(new Date());

        const nilai = {};
        bagian.forEach(item => nilai[item.type] = item.value);

        const indeksHari = {
            Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6
        }[nilai.weekday];

        return {
            jam: Number(nilai.hour),
            hari: indeksHari,
            tanggal: Number(nilai.day),
            bulan: Number(nilai.month),
            tahun: Number(nilai.year)
        };
    }

    function perbaruiStatusToko() {
        const status = document.getElementById('kdStatusToko');
        const shift = document.getElementById('kdShiftToko');
        const tanggal = document.getElementById('kdTanggalWib');

        if (!status || !shift) return;

        const waktu = ambilWaktuWib();
        let namaStatus;
        let namaShift;
        let rentangJam;

        if (waktu.jam >= 5 && waktu.jam < 10) {
            namaStatus = 'Toko Buka';
            namaShift = 'Shift Pagi';
            rentangJam = '05:00–10:00';
        } else if (waktu.jam >= 10 && waktu.jam < 15) {
            namaStatus = 'Toko Buka';
            namaShift = 'Shift Siang';
            rentangJam = '10:00–15:00';
        } else if (waktu.jam >= 15 && waktu.jam < 20) {
            namaStatus = 'Toko Buka';
            namaShift = 'Shift Sore';
            rentangJam = '15:00–20:00';
        } else {
            namaStatus = 'Toko Tutup';
            namaShift = 'Di Luar Jam Operasional';
            rentangJam = '20:00–05:00';
        }

        status.textContent = namaStatus;
        shift.textContent = namaShift + ' ' + rentangJam + ' WIB';

        if (tanggal) {
            tanggal.textContent =
                namaHari[waktu.hari] + ', ' +
                waktu.tanggal + ' ' +
                namaBulan[waktu.bulan - 1] + ' ' +
                waktu.tahun;
        }
    }

    perbaruiStatusToko();
    window.setInterval(perbaruiStatusToko, 30000);
})();
</script>

<?= $this->endSection() ?>