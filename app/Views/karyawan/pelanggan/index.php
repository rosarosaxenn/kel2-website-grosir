<?php
$rp  = static fn($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
$bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tgl = static fn($s) => $s ? date('j', strtotime($s)) . ' ' . $bln[(int) date('n', strtotime($s))] . ' ' . date('Y', strtotime($s)) : '-';
$awal = static fn($s) => strtoupper(implode('', array_map(static fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string) $s)), 0, 2))));
$ya  = static fn($v) => in_array($v, [true, 't', '1', 1, 'true'], true);
$hpWa = static fn($h) => preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $h));
$url = static function (array $ubah) use ($tab, $q, $kls, $st, $urut) {
    $p = array_merge(['tab' => $tab !== 'semua' ? $tab : null, 'q' => $q, 'klasifikasi' => $kls, 'status' => $st, 'urut' => $urut !== 'terbaru' ? $urut : null], $ubah);
    return base_url('karyawan/pelanggan?' . http_build_query(array_filter($p, static fn($v) => $v !== null && $v !== '')));
};
$stat = array_merge([
    'total' => 0, 'aktif' => 0, 'b2b' => 0, 'eceran' => 0,
    'baru_bulan' => 0, 'baru_minggu' => 0, 'utang_n' => 0,
    'utang_sisa' => 0, 'nonaktif' => 0,
], $stat ?? []);
$rows = $rows ?? [];
$total = (int) ($total ?? count($rows));
$hal = max(1, (int) ($hal ?? 1));
$halaman = max(1, (int) ($halaman ?? 1));
$tab = $tab ?? 'semua';
$q = $q ?? '';
$kls = $kls ?? '';
$st = $st ?? '';
$urut = $urut ?? 'terbaru';
$kategori = $kategori ?? ['B2B' => 'Warung Mitra B2B', 'eceran' => 'Pelanggan Eceran'];
$detail = $detail ?? null;
$edit = $edit ?? null;
$kodeSaran = $kodeSaran ?? '';
$izinUtang = $izinUtang ?? false;
$retensi = $stat['total'] > 0 ? round($stat['aktif'] / $stat['total'] * 100, 1) : 0;
$v = static fn($k) => old($k, $edit[$k] ?? '');
$tabs = ['semua' => 'Semua Pelanggan (' . (int) $stat['total'] . ')', 'b2b' => 'Warung Mitra B2B (' . (int) $stat['b2b'] . ')',
         'eceran' => 'Pelanggan Eceran (' . (int) $stat['eceran'] . ')', 'utang' => 'Memiliki Utang (' . $stat['utang_n'] . ')', 'nonaktif' => 'Nonaktif (' . (int) $stat['nonaktif'] . ')'];
?>
<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>


<style>
.pl{--ungu:#30206f;--ungu2:#402a86;--kuning:#ffdc4f;--krem:#fff8f2;--krem2:#fbf0e6;--garis:#f0e2d7;--teks:#30245f;--muted:#827a99;--hijau:#168653;--merah:#c83b45;color:var(--teks);font-family:inherit;width:100%;max-width:100%;padding:24px 26px 38px;box-sizing:border-box;background:var(--krem);min-height:100vh}
.pl *{box-sizing:border-box}.pl a{color:inherit;text-decoration:none}
.pl-kepala{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin:0 0 22px}
.pl-kepala h1{font-size:clamp(25px,2.2vw,36px);line-height:1.12;margin:0 0 8px;color:var(--ungu);font-weight:800}
.pl-kepala p{max-width:720px;margin:0;color:#665d83;font-size:13px;line-height:1.65}
.pl-grup{display:flex;flex-direction:column;gap:7px;min-width:190px}
.pl .tombol{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid var(--ungu);border-radius:9px;background:var(--ungu);color:#fff;padding:10px 14px;font:600 12px inherit;cursor:pointer;white-space:normal;text-align:center;transition:.18s}
.pl .tombol:hover{background:#241657;transform:translateY(-1px)}.pl .tombol.garis{background:#fff5eb;color:var(--ungu);border-color:#efdfd0}.pl .tombol.garis:hover{background:#f7e9dc}.pl .tombol.kuning{background:var(--kuning);border-color:var(--kuning);color:var(--ungu)}
.pl-stat{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:0 0 18px}
.pl-s{position:relative;min-height:108px;background:#fff;border:1px solid #f0e8e2;border-radius:13px;padding:16px 15px;box-shadow:0 4px 14px #38245f08}
.pl-s:after{content:"";position:absolute;right:14px;top:14px;width:27px;height:27px;border-radius:9px;background:#eee8ff}.pl-s:nth-child(2):after{background:#f8efd8}.pl-s:nth-child(3):after{background:#ffead9}.pl-s:nth-child(4):after{background:#ffe5e5}
.pl-s small{display:block;color:#827b92;font-size:9px;font-weight:800;letter-spacing:.55px;margin-bottom:9px}.pl-s strong{display:block;color:var(--ungu);font-size:21px;line-height:1.15;font-weight:800}.pl-s strong span{font-size:11px;font-weight:600}
.pl-chip{display:inline-flex;align-items:center;gap:7px;margin-top:11px;padding:5px 8px;background:#fbf1e6;border-radius:6px;color:#716681;font-size:9px}.pl-kuning{color:#9a7400!important}
.pl-banner{background:var(--ungu);color:#fff;border-radius:13px;padding:20px 18px;margin:0 0 18px;box-shadow:0 5px 14px #30206f18;position:relative;overflow:hidden}.pl-banner:after{content:"";position:absolute;right:-24px;bottom:-60px;width:140px;height:140px;border:15px solid #ffffff0c;border-radius:50%}
.pl-banner-h{display:flex;justify-content:space-between;gap:15px;align-items:center;padding-bottom:15px;border-bottom:1px solid #ffffff20}.pl-banner-h small{font-size:8px;letter-spacing:1px;color:#f6d95a;font-weight:800}.pl-banner-h h3{font-size:15px;margin:5px 0;color:#fff}.pl-banner-h p{font-size:10px;line-height:1.55;color:#ded8f3;max-width:700px;margin:0}.pl-audit{font-size:9px;color:#ffe16a;background:#241657;padding:7px 10px;border-radius:20px;white-space:nowrap}
.pl-pilar{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin-top:14px}.pl-pilar>div{background:#241657;border:1px solid #ffffff12;border-radius:9px;padding:12px 11px}.pl-pilar b{font-size:10px;color:#ffe16a}.pl-pilar p{font-size:9px;line-height:1.55;color:#e0dbef;margin:7px 0 0}
.pl-card{background:#fff;border:1px solid #f0e6df;border-radius:14px;padding:15px;margin:0 0 18px;box-shadow:0 3px 12px #38245f08;min-width:0}
.pl-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}.pl-tabs a{background:#f8eee5;color:#655a7b;border-radius:20px;padding:7px 11px;font-size:10px;font-weight:700;border:1px solid #f0e4d9}.pl-tabs a.on{background:var(--ungu);color:#fff;border-color:var(--ungu)}
.pl-filter{display:grid;grid-template-columns:minmax(180px,2fr) repeat(3,minmax(110px,.8fr)) auto auto;gap:8px;margin-bottom:11px}
.pl-filter input,.pl-filter select,.pl .field input,.pl .field select,.pl .field textarea{width:100%;min-width:0;border:1px solid #eee0d4;border-radius:8px;background:#fffaf6;padding:10px 11px;color:#44386b;font:inherit;font-size:11px;outline:none}
.pl-filter input:focus,.pl-filter select:focus,.pl .field input:focus,.pl .field select:focus,.pl .field textarea:focus{border-color:#927fd0;box-shadow:0 0 0 3px #927fd01a}
.pl-info{display:flex;justify-content:space-between;gap:10px;align-items:center;padding:7px 2px 10px;color:#776d8b;font-size:9px}.pl-info>span:first-child:before{content:"";display:inline-block;width:6px;height:6px;background:#a88900;border-radius:50%;margin-right:7px}
.pl .tabel{width:100%;overflow-x:auto;border-radius:8px}.pl table{width:100%;border-collapse:collapse;min-width:850px;font-size:10px}.pl thead{background:#f8eee5}.pl th{padding:12px 9px;text-align:left;color:#594d72;font-size:8px;letter-spacing:.4px;font-weight:800}.pl td{padding:12px 9px;border-bottom:1px solid #f1e9e3;vertical-align:middle;color:#423762}.pl tbody tr:hover{background:#fffaf4}.pl tbody tr.terpilih{background:#fff8e7}.pl tbody tr.nonaktif{opacity:.65}.pl td b{font-size:10px}.pl td small{display:block;font-size:8px;color:#92899e;line-height:1.5;margin-top:3px}
.pl-id{display:inline-block;background:#eee8ff;color:var(--ungu);border-radius:5px;padding:5px 6px;font-size:8px;font-weight:800}.pl-wa{display:inline-block;background:#fff1d2;color:#795c00;padding:5px 7px;border-radius:14px;font-size:9px}
.pl .merah{color:var(--merah)!important}.pl .hijau{color:var(--hijau)!important}.pl .pill{display:inline-block;font-style:normal;font-size:8px;font-weight:700;border-radius:20px;padding:5px 7px;white-space:nowrap}.pl .pill.ungu{background:#e9e2ff;color:#49318f}.pl .pill.pudar{background:#f2eee9;color:#756b61}.pl .pill.kuning{background:#fff0a8;color:#775d00}.pl .pill.merah{background:#ffe1e1;color:#b32935}
.pl-aksi{display:flex;align-items:center;gap:4px;flex-wrap:wrap}.pl .mini{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:6px;padding:6px 8px;background:#f5e9de;color:#54436f;font-size:8px;font-weight:700;cursor:pointer;white-space:nowrap}.pl .mini.gelap{background:var(--ungu);color:#fff}.pl .mini.pudar{background:#f5eee8;color:#6d6259}.pl .mini:hover{filter:brightness(.96)}.pl-aksi form{display:inline-flex;margin:0}
.pl .pager{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding-top:12px;font-size:9px;color:#81778f}.pl .mini.mati{opacity:.4;pointer-events:none}.pl .kosong{padding:28px 12px;text-align:center;color:#887e98;font-size:11px}
.pl-detail{padding:18px}.pl-d-kepala{display:flex;align-items:center;gap:13px;padding-bottom:16px;border-bottom:1px solid #eee5df}.pl-avatar{width:48px;height:48px;display:grid;place-items:center;flex:0 0 48px;background:var(--ungu);color:#fff;border-radius:12px;font-weight:800;font-size:17px}.pl-d-judul{flex:1;min-width:0}.pl-d-judul h3{font-size:17px;color:var(--ungu);margin:6px 0 3px}.pl-d-judul small{display:block;color:#857b96;font-size:9px;margin-top:4px}.pl-d-aksi{display:flex;gap:7px;flex-wrap:wrap}
.pl-d-stat{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:15px 0}.pl-d-stat>div,.pl-kotak{background:#fbf1e7;border-radius:10px;padding:13px}.pl-d-stat small,.pl-kotak p small{display:block;color:#81768d;font-size:8px;font-weight:700;letter-spacing:.3px}.pl-d-stat strong{display:block;color:var(--ungu);font-size:18px;margin:7px 0}.pl-d-stat p{font-size:9px;color:#766c83;margin:0;line-height:1.5}
.pl-d-grid{display:grid;grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr);gap:12px}.pl-kotak{background:#fbf1e7;min-width:0}.pl-kotak h4{font-size:11px;color:var(--ungu);margin:0 0 12px}.pl-kotak>p{margin:0 0 10px}.pl-kotak p b{display:block;font-size:10px;color:#40365e;margin-top:3px;overflow-wrap:anywhere}.pl-catatan{padding:10px;background:#fff;border-radius:8px;font-size:9px;line-height:1.5}.pl-catatan small{display:block;color:#8b7b5b;font-weight:700}
.pl-kolom{display:grid;gap:10px}.pl-kotak-h{display:flex;justify-content:space-between;align-items:center;gap:8px}.pl-kotak-h a{font-size:8px;color:#5d469c}.pl-trx{display:flex;justify-content:space-between;align-items:center;gap:8px;background:#fff;border-radius:8px;padding:9px;margin-top:6px}.pl-trx b{font-size:9px;color:var(--ungu)}.pl-trx small{display:block;font-size:8px;color:#837991;margin-top:3px}.pl-trx .kanan{text-align:right;white-space:nowrap}
.pl-utang{display:grid;grid-template-columns:1.2fr repeat(4,1fr);gap:7px;padding:9px 0;border-bottom:1px solid #eadfd5}.pl-utang small{display:block;font-size:8px;color:#887e90}.pl-utang b{font-size:9px;display:block;margin-top:3px}.pl .kode{color:var(--ungu)}.pl-d-aksi.bawah{margin-top:12px}
.pl-form-box{padding:18px}.pl-badge{display:inline-block;background:#fff0ad;color:#735800;border-radius:20px;padding:6px 9px;font-size:8px;font-weight:800}.pl-form-box h3{font-size:17px;color:var(--ungu);margin:10px 0 5px}.pl-sub{font-size:10px;color:#847a91;margin:0 0 15px}.pl-grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.pl .field{min-width:0}.pl .field label{display:block;color:#50446c;font-size:9px;font-weight:800;margin:0 0 6px}.pl .field small{display:block;color:#8b8196;font-size:8px;line-height:1.45;margin-top:5px}.pl .field textarea{resize:vertical;min-height:72px}
.pl-konfirm{display:flex;align-items:flex-start;gap:9px;padding:12px;background:#fff7d9;border-radius:9px;margin:15px 0;font-size:9px;line-height:1.5;color:#66572d}.pl-konfirm input{margin-top:2px;accent-color:var(--ungu)}.pl-form-aksi{display:flex;justify-content:flex-end;gap:8px}
.pl-sop-judul{font-size:14px;color:var(--ungu);margin:22px 0 10px}.pl-sop{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.pl-sop>div{background:#fff;border:1px solid #f0e8e2;border-radius:11px;padding:13px}.pl-sop span{display:grid;place-items:center;width:25px;height:25px;background:#eee8ff;border-radius:7px;color:var(--ungu);font-size:9px;font-weight:800;margin-bottom:9px}.pl-sop b{display:block;color:var(--ungu);font-size:10px}.pl-sop p{font-size:9px;line-height:1.55;color:#81778e;margin:7px 0}.pl-sop em{font-size:8px;font-style:normal;color:#8a6b00;font-weight:700}
@media(max-width:1100px){.pl{padding:18px}.pl-stat{grid-template-columns:repeat(2,minmax(0,1fr))}.pl-filter{grid-template-columns:repeat(3,minmax(0,1fr))}.pl-filter input{grid-column:span 2}.pl-pilar,.pl-sop{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){.pl{padding:14px 10px 28px}.pl-kepala{display:block}.pl-grup{display:grid;grid-template-columns:1fr;margin-top:13px}.pl-stat{gap:8px}.pl-s{padding:12px;min-height:100px}.pl-s strong{font-size:18px}.pl-banner{padding:15px}.pl-banner-h{display:block}.pl-audit{display:inline-block;margin-top:9px}.pl-pilar,.pl-sop{grid-template-columns:1fr 1fr}.pl-filter{grid-template-columns:1fr 1fr}.pl-filter input{grid-column:1/-1}.pl-d-kepala{align-items:flex-start;flex-wrap:wrap}.pl-d-aksi{width:100%}.pl-d-stat{grid-template-columns:1fr}.pl-d-grid{grid-template-columns:1fr}.pl-grid3{grid-template-columns:1fr}.pl-utang{grid-template-columns:repeat(2,minmax(0,1fr))}.pl-form-aksi{flex-wrap:wrap}.pl-form-aksi>*{flex:1}}
@media(max-width:420px){.pl-stat{grid-template-columns:1fr 1fr}.pl-pilar,.pl-sop{grid-template-columns:1fr}.pl-filter{grid-template-columns:1fr}.pl-filter input{grid-column:auto}.pl-d-aksi .tombol{flex:1}.pl-tabs{gap:4px}.pl-tabs a{font-size:9px;padding:6px 8px}}
</style>


<div class="pl">
    <div class="pl-kepala">
        <div>
            <h1>Data Pelanggan</h1>
            <p>Lihat dan catat informasi pelanggan untuk mendukung kegiatan transaksi kasir POS, pesanan WhatsApp, serta pencatatan utang tersinkronisasi.</p>
        </div>
        <div class="pl-grup">
            <a class="tombol garis" href="#sop">Panduan SOP Mitra</a>
            <button type="button" class="tombol garis" id="fokusCari">Cari Pelanggan Cepat</button>
            <a class="tombol" href="<?= $url(['ubah' => null]) ?>#form">+ Tambah Pelanggan</a>
        </div>
    </div>

    <div class="pl-stat">
        <div class="pl-s"><small>TOTAL PELANGGAN</small><strong><?= (int) $stat['total'] ?> <span>Pelanggan</span></strong>
            <div class="pl-chip"><?= (int) $stat['b2b'] ?> Warung B2B + <?= (int) $stat['eceran'] ?> Eceran</div></div>
        <div class="pl-s"><small>PELANGGAN AKTIF</small><strong><?= (int) $stat['aktif'] ?> <span>Aktif</span></strong>
            <div class="pl-chip">Belanja &lt; 30 Hari <b class="pl-kuning"><?= $retensi ?>% Retensi</b></div></div>
        <div class="pl-s"><small>PELANGGAN BARU</small><strong><?= (int) $stat['baru_bulan'] ?> <span>Pelanggan</span></strong>
            <div class="pl-chip">Bulan <?= $bln[(int) date('n')] . ' ' . date('Y') ?> <b class="pl-kuning">+<?= (int) $stat['baru_minggu'] ?> Minggu ini</b></div></div>
        <div class="pl-s"><small>PELANGGAN UTANG</small><strong><?= $stat['utang_n'] ?> <span>Pelanggan</span></strong>
            <div class="pl-chip">Sisa <?= $rp($stat['utang_sisa']) ?></div></div>
    </div>

    <section class="pl-banner">
        <div class="pl-banner-h">
            <div><small>SISTEM TATA KELOLA DATABASE TOKO</small><h3>Ketentuan Bisnis &amp; Integritas Data Pelanggan Grosir Bu Dewi</h3>
                <p>Data pelanggan, transaksi, dan utang ditampilkan berdasarkan catatan yang tersimpan di database Grosir Bu Dewi. Gunakan ketentuan berikut saat mencatat atau memperbarui data pelanggan.</p></div>
            <span class="pl-audit">Data Database</span>
        </div>
        <div class="pl-pilar">
            <div><b>1. Otorisasi Kasir Aktif</b><p>Staf kasir shift berjalan berwenang mendaftar &amp; memperbarui profil mitra untuk kelancaran transaksi harian.</p></div>
            <div><b>2. Terhubung Riil ke POS</b><p>Setiap faktur kasir dan pesanan WhatsApp otomatis memperbarui akumulasi belanja &amp; kuota diskon mitra.</p></div>
            <div><b>3. Sinkronisasi Buku Utang</b><p>Tagihan tempo dan riwayat cicilan kasir terhubung langsung secara real-time ke modul Utang Pelanggan.</p></div>
            <div><b>4. Proteksi Anti-Hapus Data</b><p>Pelanggan dengan riwayat faktur DILARANG dihapus guna menjaga jejak audit fiskal toko Bu Dewi.</p></div>
        </div>
    </section>

    <section class="pl-card">
        <div class="pl-tabs">
            <?php foreach ($tabs as $k => $lb): ?>
                <a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= $url(['tab' => $k === 'semua' ? null : $k, 'hal' => null, 'id' => null, 'klasifikasi' => null, 'status' => null]) ?>"><?= esc($lb) ?></a>
            <?php endforeach; ?>
        </div>

        <form class="pl-filter" method="get" action="<?= base_url('karyawan/pelanggan') ?>">
            <?php if ($tab !== 'semua'): ?><input type="hidden" name="tab" value="<?= esc($tab) ?>"><?php endif; ?>
            <input type="search" id="cariPl" name="q" value="<?= esc($q) ?>" placeholder="Cari nama warung, nama pemilik, ID (PLG-...), atau no. WhatsApp">
            <select name="klasifikasi" aria-label="Klasifikasi"><option value="">Semua Klasifikasi</option>
                <?php foreach ($kategori as $k => $lb): ?><option value="<?= $k ?>" <?= $kls === $k ? 'selected' : '' ?>><?= esc($lb) ?></option><?php endforeach; ?></select>
            <select name="status" aria-label="Status"><option value="">Status: Semua</option>
                <option value="aktif" <?= $st === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $st === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select>
            <select name="urut" aria-label="Urutan">
                <option value="terbaru" <?= $urut === 'terbaru' ? 'selected' : '' ?>>Urutan: Terbaru</option>
                <option value="nama" <?= $urut === 'nama' ? 'selected' : '' ?>>Nama A-Z</option>
                <option value="utang" <?= $urut === 'utang' ? 'selected' : '' ?>>Utang Terbesar</option>
                <option value="transaksi" <?= $urut === 'transaksi' ? 'selected' : '' ?>>Belanja Terbanyak</option></select>
            <button class="tombol" type="submit">Cari</button>
            <a class="tombol garis" href="<?= base_url('karyawan/pelanggan') ?>" title="Reset" aria-label="Reset">&#8635;</a>
        </form>
        <div class="pl-info"><span>Menampilkan <?= count($rows) ?> dari <?= $total ?> pelanggan terdaftar di sistem.</span><span class="pl-kuning">TAMPILAN: <?= 5 ?> Baris / Halaman</span></div>

        <?php if ($rows): ?>
        <div class="tabel"><table>
            <thead><tr><th>ID MITRA</th><th>NAMA &amp; USAHA</th><th>KONTAK WHATSAPP</th><th>EMAIL TERDAFTAR</th><th>TOTAL TRANSAKSI</th><th>SISA UTANG</th><th>KLASIFIKASI</th><th>AKSI KASIR</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $pilih  = $detail && (int) $detail['p']['id_pelanggan'] === (int) $r['id_pelanggan'];
                $aktifR = $ya($r['status_aktif']);
                $sisa   = (float) $r['sisa_utang'];
                $hari   = $r['tempo'] ? (int) floor((strtotime($r['tempo']) - strtotime(date('Y-m-d'))) / 86400) : null;
            ?>
                <tr class="<?= $pilih ? 'terpilih' : '' ?> <?= $aktifR ? '' : 'nonaktif' ?>">
                    <td><span class="pl-id"><?= esc($r['kode_pelanggan']) ?></span></td>
                    <td><b><?= esc($r['nama_pelanggan']) ?></b><small><?= esc($r['nama_usaha'] ?: 'Pembeli individu') ?></small></td>
                    <td><span class="pl-wa"><?= esc($r['no_hp'] ?? '-') ?></span></td>
                    <td><?= esc($r['email'] ?: '-') ?></td>
                    <td><b><?= (int) $r['jml_trx'] ?> Transaksi</b><small><?= $rp($r['total_belanja']) ?></small></td>
                    <td><?php if ($sisa > 0): ?><b class="merah"><?= $rp($sisa) ?></b>
                        <small class="<?= $hari !== null && $hari < 0 ? 'merah' : '' ?>"><?= $hari === null ? 'Berjalan' : ($hari < 0 ? 'Lewat tempo ' . abs($hari) . ' hari' : 'Tempo ' . $hari . ' hari lagi') ?></small>
                        <?php else: ?><b>Rp0</b><small class="hijau">Lunas / Bersih</small><?php endif; ?></td>
                    <td><i class="pill <?= ($r['kategori'] ?? (($r['jenis_usaha'] ?? '') === 'warung' ? 'B2B' : 'eceran')) === 'B2B' ? 'ungu' : 'pudar' ?>"><?= ($r['kategori'] ?? (($r['jenis_usaha'] ?? '') === 'warung' ? 'B2B' : 'eceran')) === 'B2B' ? 'Mitra B2B' : 'Pelanggan Eceran' ?></i>
                        <?php if (! $aktifR): ?><i class="pill merah">Nonaktif</i><?php endif; ?></td>
                    <td class="pl-aksi">
                        <a class="mini gelap" href="<?= $url(['id' => $r['id_pelanggan']]) ?>">Detail</a>
                        <a class="mini" href="<?= $url(['ubah' => $r['id_pelanggan']]) ?>#form">Ubah</a>
                        <form method="post" action="<?= base_url('karyawan/pelanggan/status/' . $r['id_pelanggan']) ?>" onsubmit="return confirm('<?= $aktifR ? 'Nonaktifkan' : 'Aktifkan kembali' ?> pelanggan ini?')">
                            <?= csrf_field() ?><button class="mini pudar" type="submit"><?= $aktifR ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <div class="pager">
            <a class="mini <?= $hal <= 1 ? 'mati' : '' ?>" href="<?= $url(['hal' => max(1, $hal - 1)]) ?>">Sebelumnya</a>
            <span>Halaman <?= $hal ?> dari <?= $halaman ?></span>
            <a class="mini <?= $hal >= $halaman ? 'mati' : '' ?>" href="<?= $url(['hal' => min($halaman, $hal + 1)]) ?>">Berikutnya</a>
        </div>
        <?php else: ?><div class="kosong">Tidak ada pelanggan yang cocok. <a href="#form">Tambah pelanggan baru</a>.</div><?php endif; ?>
    </section>

    <?php if ($detail):
        $p = $detail['p']; $sisaD = $detail['sisa'];
        $nonaktif = ! $ya($p['status_aktif']);
    ?>
    <section class="pl-card pl-detail">
        <div class="pl-d-kepala">
            <div class="pl-avatar"><?= esc($awal($p['nama_pelanggan'])) ?></div>
            <div class="pl-d-judul">
                <span class="pl-id"><?= esc($p['kode_pelanggan']) ?></span>
                <i class="pill <?= ($p['kategori'] ?? (($p['jenis_usaha'] ?? '') === 'warung' ? 'B2B' : 'eceran')) === 'B2B' ? 'kuning' : 'pudar' ?>"><?= esc($kategori[$p['kategori']] ?? $p['kategori']) ?><?= $nonaktif ? ' · Nonaktif' : '' ?></i>
                <small>Terdaftar sejak <?= $tgl($p['created_at']) ?></small>
                <h3><?= esc($p['nama_pelanggan']) ?><?= $p['nama_usaha'] ? ' — ' . esc($p['nama_usaha']) : '' ?></h3>
                <?php if ($p['alamat']): ?><small><?= esc($p['alamat']) ?></small><?php endif; ?>
            </div>
            <div class="pl-d-aksi">
                <a class="tombol kuning" target="_blank" rel="noopener" href="https://wa.me/<?= $hpWa($p['no_hp']) ?>">Chat WhatsApp (<?= esc($p['no_hp']) ?>)</a>
                <a class="tombol garis" href="tel:<?= esc($p['no_hp']) ?>">Telepon Seluler</a>
            </div>
        </div>

        <div class="pl-d-stat">
            <div><small>TOTAL AKUMULASI PEMBELIAN</small><strong><?= $rp($detail['total']) ?></strong><p>Terakumulasi dari <b><?= $detail['n'] ?> Faktur Penjualan</b> sejak bergabung.</p></div>
            <div><small>SALDO UTANG BERJALAN</small><strong class="<?= $sisaD > 0 ? 'merah' : '' ?>"><?= $rp($sisaD) ?></strong>
                <p>Plafon Maks: <?= $rp($detail['batas']) ?> · Sisa Plafon: <?= $rp($detail['sisa_plafon']) ?></p></div>
            <div><small>PEMBAYARAN TERAKHIR</small>
                <?php if ($detail['terakhir']): ?><strong><?= $rp($detail['terakhir']['jumlah_bayar']) ?></strong><p>Diterima <?= $tgl($detail['terakhir']['tanggal_bayar']) ?> via <?= esc($detail['terakhir']['metode_bayar']) ?>.</p>
                <?php else: ?><strong>-</strong><p>Belum ada pembayaran utang.</p><?php endif; ?></div>
        </div>

        <div class="pl-d-grid">
            <div class="pl-kotak">
                <h4>Informasi Profil &amp; Kemitraan</h4>
                <p><small>Nama Lengkap</small><b><?= esc($p['nama_pelanggan']) ?></b></p>
                <p><small>No. WhatsApp Aktif</small><b><?= esc($p['no_hp']) ?></b></p>
                <p><small>Alamat Email</small><b><?= esc($p['email'] ?: '-') ?></b></p>
                <p><small>Alamat</small><b><?= esc($p['alamat'] ?: '-') ?></b></p>
                <?php if (! empty($p['catatan_kasir'])): ?><div class="pl-catatan"><small>Catatan Khusus Karyawan Kasir</small>“<?= esc($p['catatan_kasir']) ?>”</div><?php endif; ?>
            </div>
            <div class="pl-kolom">
                <div class="pl-kotak">
                    <div class="pl-kotak-h"><h4>Riwayat Transaksi Terakhir</h4><a href="<?= base_url('karyawan/riwayat-transaksi') ?>">Lihat Semua Nota</a></div>
                    <?php foreach ($detail['riwayat'] as $h): ?>
                        <a class="pl-trx" href="<?= base_url('karyawan/penjualan/nota/' . $h['id_penjualan']) ?>">
                            <div><b>#<?= esc($h['no_nota']) ?></b> <small><?= $tgl($h['tanggal_penjualan']) ?></small>
                                <small><?= (int) $h['jml'] ?> SKU (<?= esc(mb_strimwidth((string) $h['barang'], 0, 46, '...')) ?>)</small></div>
                            <div class="kanan"><b><?= $rp($h['total_belanja']) ?></b><i class="pill pudar"><?= esc($h['metode_pembayaran']) ?></i></div>
                        </a>
                    <?php endforeach; ?>
                    <?php if (! $detail['riwayat']): ?><div class="kosong">Belum ada transaksi.</div><?php endif; ?>
                </div>
                <div class="pl-kotak">
                    <div class="pl-kotak-h"><h4>Status Buku Utang Berjalan</h4><?php if ($detail['utang']): ?><i class="pill merah">Tagihan Aktif</i><?php endif; ?></div>
                    <?php foreach ($detail['utang'] as $u): ?>
                        <div class="pl-utang">
                            <div><b class="kode">Nota <?= esc($u['no_nota']) ?></b><small>Faktur: <?= $tgl($u['tanggal_utang']) ?></small></div>
                            <div><small>Nominal Awal</small><b><?= $rp($u['total_utang']) ?></b></div>
                            <div><small>Cicilan Masuk</small><b><?= $rp($u['total_dibayar']) ?></b></div>
                            <div><small>Sisa Tagihan</small><b class="merah"><?= $rp($u['sisa_utang']) ?></b></div>
                            <div><small>Jatuh Tempo</small><b><?= $tgl($u['jatuh_tempo']) ?></b></div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (! $detail['utang']): ?><div class="kosong">Tidak ada utang berjalan.</div><?php endif; ?>
                    <?php if ($izinUtang): ?>
                    <div class="pl-d-aksi bawah">
                        <a class="tombol" href="<?= base_url('karyawan/utang?pelanggan=' . $p['id_pelanggan']) ?>">Catat Pembayaran Utang Kasir</a>
                        <a class="tombol garis" href="<?= base_url('karyawan/utang') ?>">Buku Pembantu Utang</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="pl-card pl-form-box" id="form">
        <span class="pl-badge">PENCATATAN MANDIRI KASIR — OTORISASI ROLE KARYAWAN</span>
        <h3><?= $edit ? 'Ubah Data Mitra Pelanggan' : 'Formulir Tambah / Edit Mitra Pelanggan' ?></h3>
        <p class="pl-sub">Lengkapi data identitas warung mitra atau pembeli eceran agar faktur belanja tercatat resmi dalam sistem Grosir Bu Dewi.</p>
        <form method="post" action="<?= $edit ? base_url('karyawan/pelanggan/update/' . $edit['id_pelanggan']) : base_url('karyawan/pelanggan/simpan') ?>">
            <?= csrf_field() ?>
            <div class="pl-grid3">
                <div class="field"><label>ID Pelanggan (Otomatis)</label><input value="<?= esc($edit['kode_pelanggan'] ?? $kodeSaran) ?>" readonly><small>Diterbitkan berurutan oleh sistem</small></div>
                <div class="field"><label for="fNama">Nama Lengkap Pelanggan / Pemilik *</label><input id="fNama" name="nama_pelanggan" value="<?= esc($v('nama_pelanggan')) ?>" placeholder="contoh: Ibu Hj. Nurhayati" maxlength="100" required></div>
                <div class="field"><label for="fUsaha">Nama Toko / Warung Kelontong</label><input id="fUsaha" name="nama_usaha" value="<?= esc($v('nama_usaha')) ?>" placeholder="contoh: Toko Kelontong Berkah 2" maxlength="100"><small>Kosongkan jika pembeli individu eceran</small></div>
                <div class="field"><label for="fHp">No. Telepon / WhatsApp Aktif *</label><input id="fHp" name="no_hp" inputmode="tel" value="<?= esc($v('no_hp')) ?>" placeholder="08xxxxxxxxxx" required><small class="kuning-teks">Wajib nomor WA aktif untuk konfirmasi pick-up pesanan</small></div>
                <div class="field"><label for="fEmail">Alamat Email (Opsional)</label><input id="fEmail" name="email" type="email" value="<?= esc($v('email')) ?>" placeholder="contoh: nurhayati@gmail.com" maxlength="100"><small>Untuk pengiriman invoice elektronik bulanan</small></div>
                <div class="field"><label for="fKat">Kategori Pelanggan *</label><select id="fKat" name="kategori" required>
                    <?php foreach ($kategori as $k => $lb): ?><option value="<?= $k ?>" <?= $v('kategori') === $k ? 'selected' : '' ?>><?= esc($lb) ?></option><?php endforeach; ?></select>
                    <small>Menentukan tier harga grosir kartonan di POS</small></div>
                <div class="field"><label for="fAlamat">Alamat Lengkap &amp; Patokan Warung</label><textarea id="fAlamat" name="alamat" rows="3" placeholder="Nama jalan, RT/RW, nomor rumah, kelurahan, dan ciri-ciri fisik warung kelontong..."><?= esc($v('alamat')) ?></textarea></div>
                <div class="field"><label>Plafon Kredit / Utang Awal</label><input value="<?= $edit ? $rp($edit['batas_utang']) : 'Rp 0 (Hanya Pembayaran Tunai / POS)' ?>" readonly>
                    <small class="merah">Plafon di atas Rp 0 WAJIB persetujuan Owner Bu Dewi</small></div>
                <div class="field"><label for="fCat">Catatan Khusus Operasional Shift</label><textarea id="fCat" name="catatan_kasir" rows="3" maxlength="255" placeholder="Catatan kebiasaan belanja, hari pick-up rutin, nama supir / pengambil barang, dll."><?= esc($v('catatan_kasir')) ?></textarea><small>Terbaca oleh kasir saat memproses transaksi</small></div>
            </div>
            <label class="pl-konfirm"><input type="checkbox" name="konfirmasi" value="1" required> <span><b>Konfirmasi Validitas Data:</b> Saya menyatakan bahwa nomor WhatsApp dan identitas pelanggan ini telah diverifikasi benar oleh staf kasir saat bertransaksi di toko Grosir Bu Dewi, dan siap dipertanggungjawabkan dalam shift berjalan.</span></label>
            <div class="pl-form-aksi">
                <?php if ($edit): ?><a class="tombol garis" href="<?= base_url('karyawan/pelanggan') ?>">Batal</a><?php else: ?><button type="reset" class="tombol garis">Reset Formulir</button><?php endif; ?>
                <button class="tombol" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan Data Pelanggan Baru' ?></button>
            </div>
        </form>
    </section>

    <section id="sop">
        <h3 class="pl-sop-judul">4 Standar Operasional Prosedur (SOP) Data Pelanggan Karyawan</h3>
        <div class="pl-sop">
            <div><span>01</span><b>Validasi Nomor Kontak</b><p>Pastikan nomor WhatsApp pelanggan aktif dengan melakukan tes panggil atau kirim pesan notifikasi pick-up guna mencegah salah alamat kirim barang sembako.</p><em>Wajib Nomor WA Riil</em></div>
            <div><span>02</span><b>Keterkaitan Transaksi POS</b><p>Selalu cari dan pilih akun mitra terdaftar saat kasir memulai struk baru agar poin loyalitas, akumulasi tonase belanja, dan diskon grosir tercatat akurat.</p><em>Tercatat Otomatis di Nota</em></div>
            <div><span>03</span><b>Pengawasan Batas Kredit</b><p>Dilarang memberikan fasilitas kasir tempo / utang kepada pembeli baru tanpa persetujuan tertulis langsung dari Ibu Dewi sebagai pemilik toko.</p><em>Otorisasi Khusus Pemilik</em></div>
            <div><span>04</span><b>Perlindungan Data Privasi</b><p>Data pribadi, rekap omzet belanja warung mitra, dan nomor kontak dijaga ketat kerahasiaannya dan dilarang disebarluaskan ke pihak luar manapun.</p><em>Kerahasiaan Dijamin 100%</em></div>
        </div>
    </section>
</div>

<script>
document.getElementById('fokusCari').addEventListener('click', function () {
    var c = document.getElementById('cariPl'); c.scrollIntoView({ behavior: 'smooth', block: 'center' }); c.focus({ preventScroll: true });
});
</script>

<?= $this->endSection() ?>