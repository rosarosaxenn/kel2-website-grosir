<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
/**
 * PROFIL SAYA — Lokasi: app/Views/pelanggan/profil/index.php  (ganti nama file jadi index.php)
 * Data dari Controllers/Pelanggan/Profil.php: $user, $stat, $pref, $jam
 */
$user  = (array) ($user ?? []);
$level = strtolower((string) ($user['level'] ?? ''));
$idPl  = (int) (session('id_pelanggan') ?? session('id') ?? 0);
$wa    = preg_replace('/\D/', '', (string) ($user['whatsapp'] ?? ''));
$wa    = ltrim(str_starts_with($wa, '62') ? substr($wa, 2) : $wa, '0');
$user  = array_merge([
    'kode'      => 'GBD-PLG-' . str_pad((string) $idPl, 4, '0', STR_PAD_LEFT),
    'email'     => '-',
    'diskon'    => ['bronze' => 1, 'silver' => 2.5, 'gold' => 4, 'platinum' => 5][$level] ?? 2.5,
    'bergabung' => '-',
    'tgl_lahir' => '',
    'usaha'     => 'rumah_tangga',
    'ip'        => '-',
    'perangkat' => 'Browser',
    'masuk'     => date('H:i'),
], $user, ['whatsapp' => $wa]);
$user['diskon'] = ['bronze' => 1, 'silver' => 2.5, 'gold' => 4, 'platinum' => 5][$level] ?? 2.5;
$stat = array_merge(['total' => 0, 'aktif' => 0, 'siap' => 0, 'belanja' => 0, 'tren' => null], (array) ($stat ?? []));
$pref = array_merge(['wa' => 1, 'email' => 1, 'promo' => 0], (array) ($pref ?? []));
$jam  = $jam ?? '05:00 – 20:00 WIB';

$nama    = trim((string) ($user['nama'] ?? 'Pelanggan'));
$tier    = ucfirst($level !== '' ? $level : 'silver');
$inisial = strtoupper(mb_substr($nama, 0, 1));
$foto    = (string) ($user['foto'] ?? '');
$fotoUrl = $foto === '' ? '' : (preg_match('#^(https?:)?//#', $foto) ? $foto : base_url('uploads/profil/' . ltrim($foto, '/')));
$rp      = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$sukses  = session()->getFlashdata('sukses');
$errors  = (array) (session()->getFlashdata('errors') ?? []);
$usaha   = ['rumah_tangga' => 'Rumah Tangga & Warung Sembako Kecil', 'warung' => 'Warung / Kios Sembako', 'restoran' => 'Restoran / Rumah Makan', 'katering' => 'Katering & Acara', 'toko' => 'Toko / Reseller'];
$pilihUsaha = old('jenis_usaha', $user['usaha']);
?>
<style>
.pf{--ink:var(--purple-dark,#211454);--navy:var(--purple,#322470);--mut:#5d5170;--line:#ece3d9;--tile:#fbf0e6;--ol:#6b5200;--yel:#ffd84a;font-family:var(--sans,'DM Sans',sans-serif);color:var(--ink);background:#fff6ef;padding-bottom:56px}
.pf *,.pf *::before,.pf *::after{box-sizing:border-box}
.pf .material-symbols-outlined{font-size:20px;flex:none}
.pf-wrap{max-width:1232px;margin:0 auto;padding:0 24px}
.pf-flash{margin-top:24px;background:#fbf0e6;border-radius:16px;padding:18px 22px;display:flex;align-items:center;gap:14px}
.pf-flash>.ck{width:34px;height:34px;border-radius:50%;background:var(--yel);color:var(--navy);display:grid;place-items:center}
.pf-flash b{display:block;font-size:16px;color:var(--navy)}.pf-flash p{font-size:13.5px;color:#4a4258}.pf-flash div{flex:1}
.pf-flash button{border:0;background:none;color:var(--navy);cursor:pointer;display:grid}
.pf-flash--err{background:#fdecea}.pf-flash--err .ck{background:#c0392b;color:#fff}
.pf-crumb{display:flex;align-items:center;gap:6px;font-size:13px;margin:26px 0 14px}.pf-crumb .material-symbols-outlined{font-size:16px;color:#9a8c7c}.pf-crumb a{display:flex;align-items:center;gap:4px}
.pf-head{display:flex;justify-content:space-between;align-items:flex-start;gap:30px;margin-bottom:34px}
.pf-head h1{font-size:40px;line-height:1.15;margin-bottom:8px;color:var(--navy)}.pf-head p{max-width:560px;font-size:15.5px;color:var(--mut);line-height:1.6}
.pf-tags{display:flex;flex-wrap:wrap;gap:10px;max-width:470px;padding-top:30px}
.pf-tag{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;letter-spacing:.6px;padding:7px 14px;border-radius:999px;background:#efe6dd;color:var(--navy)}
.pf-tag--y{background:var(--yel)}.pf-tag .material-symbols-outlined{font-size:16px}.pf-tag--g{color:#4a4258}
.pf-grid{display:grid;grid-template-columns:376px minmax(0,1fr);gap:24px;align-items:start}
.pf-col{display:grid;gap:24px}
.pf-card{background:#fff;border-radius:24px;padding:28px 30px;box-shadow:0 4px 20px rgba(50,36,112,.05)}
.pf-me{text-align:center}
.pf-av{position:relative;width:96px;height:96px;margin:0 auto 16px;border-radius:50%;background:var(--navy);color:var(--yel);display:grid;place-items:center;font-size:38px;font-weight:800}
.pf-av img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;border-radius:50%}
.pf-cam{position:absolute;right:-2px;bottom:2px;width:30px;height:30px;border-radius:50%;background:var(--yel);border:3px solid #fff;display:grid;place-items:center;color:var(--navy);cursor:pointer;z-index:2}
.pf-cam .material-symbols-outlined{font-size:15px}
.pf-me h2{font-size:24px;color:var(--navy);margin-bottom:6px}
.pf-memb{display:flex;align-items:center;justify-content:center;gap:8px;font-size:13.5px;color:#4a4258;padding-bottom:22px;border-bottom:1px solid var(--line)}
.pf-memb b{background:var(--yel);color:var(--navy);font-size:11.5px;letter-spacing:.8px;padding:4px 12px;border-radius:999px}
.pf-info{text-align:left;padding:20px 0 6px;display:grid;gap:14px}
.pf-info div{display:flex;gap:12px;align-items:flex-start}.pf-info .material-symbols-outlined{color:#7a6e86;margin-top:2px}
.pf-info small{display:block;font-size:11.5px;font-weight:700;letter-spacing:.8px;color:#4a4258}.pf-info span.v{font-size:15px;color:var(--navy);word-break:break-all}
.pf-ver{display:flex;align-items:center;gap:10px;background:var(--tile);border-radius:12px;padding:13px 16px;font-size:13px;font-weight:700;margin:12px 0 20px;text-align:left}
.pf-ver .material-symbols-outlined{color:var(--ol);font-variation-settings:'FILL' 1}
.pf-btn{display:flex;align-items:center;justify-content:center;gap:8px;height:50px;border-radius:12px;border:0;font:inherit;font-size:16px;font-weight:700;cursor:pointer;width:100%;background:#f3ebe3;color:var(--navy)}
.pf-btn:hover{background:#ebe1d6}.pf-btn--d{background:var(--navy);color:#fff;width:auto;padding:0 24px}.pf-btn--d:hover{background:var(--ink)}
.pf-btn--r{background:#fdecee;color:#c0392b}.pf-btn--r:hover{background:#fbdcdf}
.pf-h3{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
.pf-h3 h3{font-family:var(--sans,'DM Sans');font-weight:700;font-size:22px;color:var(--navy);display:flex;align-items:center;gap:10px}
.pf-yr{font-size:11.5px;font-weight:700;letter-spacing:.8px;background:#efe6dd;padding:4px 12px;border-radius:999px}
.pf-st{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px}
.pf-st div{background:var(--tile);border-radius:12px;padding:16px}.pf-st small{display:block;font-size:12px;font-weight:700;letter-spacing:1px}.pf-st b{display:block;font-family:var(--serif);font-weight:400;font-size:26px;margin:4px 0 0}.pf-st span{font-size:12.5px;color:#4a4258}
.pf-st .y{background:#fdf0bd}.pf-st .y small{color:#6b5200}
.pf-tot{background:#f3ebe3;border-radius:16px;padding:18px 20px;margin-bottom:18px}
.pf-tot small{display:flex;justify-content:space-between;font-size:11.5px;font-weight:700;letter-spacing:.8px}.pf-tot small em{font-style:normal;color:var(--ol)}
.pf-tot b{display:block;font-family:var(--serif);font-weight:400;font-size:32px;margin:6px 0 2px;color:var(--navy)}.pf-tot svg{display:block;margin:0 auto;width:80%}
.pf-link{display:flex;justify-content:center;align-items:center;gap:6px;font-size:15px;color:var(--navy);padding:8px}
.pf-sec{padding:24px 30px}.pf-sec h3{font-family:var(--sans,'DM Sans');font-weight:500;font-size:17px;display:flex;align-items:center;gap:8px;margin-bottom:16px}
.pf-row{display:flex;justify-content:space-between;font-size:14.5px;margin-bottom:10px}.pf-row span:last-child{color:#7a6e86}.pf-row .ok{color:var(--ol)}
.pf-last{font-size:12.5px;color:#7a6e86;line-height:1.7;margin:16px 0 22px}.pf-last b{color:var(--ink);font-weight:500}
.pf-sh{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;padding-bottom:22px;border-bottom:1px solid var(--line);margin-bottom:24px}
.pf-sh>div{display:flex;gap:16px}.pf-sh .ic{width:48px;height:48px;border-radius:14px;background:var(--tile);color:var(--navy);display:grid;place-items:center;flex:none}
.pf-sh h2{font-size:26px;margin-bottom:2px}.pf-sh p{font-size:14px;color:var(--mut);max-width:200px;line-height:1.55}
.pf-role{background:#f3ebe3;font-size:12px;letter-spacing:.8px;font-weight:700;padding:8px 10px;border-radius:6px;line-height:1.5}
.pf-f{display:grid;grid-template-columns:1fr 1fr;gap:18px 22px}.pf-f .full{grid-column:1/-1}
.pf-f label{display:flex;justify-content:space-between;font-size:15.5px;margin-bottom:8px}.pf-f label i{color:#c0392b;font-style:normal}.pf-f label em{font-style:normal;font-size:13px;color:#7a6e86}
.pf-f label .t{font-size:12px;font-weight:700;color:var(--ol)}.pf-f label a.t{color:var(--navy);letter-spacing:.5px}
.pf-in{width:100%;height:52px;background:#fbf0e6;border:2px solid transparent;border-radius:12px;padding:0 18px;font:inherit;font-size:16px;color:var(--navy);outline:0;display:flex;align-items:center}
.pf-in:focus,.pf-wrapin:focus-within{border-color:var(--navy);background:#fff}
.pf-in[readonly]{background:#f3ece5;color:#5d5170}
select.pf-in{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%23322470' stroke-width='2'%3E%3Cpath d='m3 6 5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 16px center;padding-right:44px}
.pf-wrapin{position:relative;display:flex;align-items:center;background:#fbf0e6;border:2px solid transparent;border-radius:12px;height:52px}
.pf-wrapin .pre{padding-left:18px;color:#8a7e96;font-size:15px}.pf-wrapin .pf-in{border:0;background:none;height:100%}.pf-wrapin .pf-in:focus{background:none}
.pf-wrapin button{border:0;background:none;color:#7a6e86;cursor:pointer;padding:0 16px;display:grid}
.pf-hint{font-size:13px;color:#4a4258;line-height:1.8;margin-top:8px}.pf-hint--m{color:#7a6e86}
.pf-box{display:flex;gap:12px;background:#f3ebe3;border-radius:14px;padding:18px 20px;font-size:14px;line-height:1.55;margin-top:24px}.pf-box .material-symbols-outlined{color:var(--navy)}
.pf-act{display:flex;justify-content:flex-end;gap:12px;border-top:1px solid var(--line);margin-top:24px;padding-top:22px}
.pf-act .pf-btn{width:auto;padding:0 28px;height:52px}
.pf-str{background:#fbf0e6;border-radius:14px;padding:20px 22px;margin-top:22px}
.pf-str .t{display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:12px}.pf-str .t b{color:var(--ol)}
.pf-bar{height:6px;border-radius:99px;background:#e8dfd5;overflow:hidden;margin-bottom:18px}.pf-bar i{display:block;height:100%;width:0;background:#6b5a00;transition:width .25s}
.pf-chk{display:flex;justify-content:space-between;font-size:13.5px;flex-wrap:wrap;gap:10px}.pf-chk span{display:flex;align-items:center;gap:6px;color:#7a6e86}.pf-chk span.on{color:var(--ink)}.pf-chk .material-symbols-outlined{font-size:18px}.pf-chk span.on .material-symbols-outlined{color:var(--ol);font-variation-settings:'FILL' 1}
.pf-n{display:flex;gap:16px;background:#f3ebe3;border-radius:16px;padding:22px 24px;margin-bottom:18px;cursor:pointer}
.pf-n input{appearance:none;width:24px;height:24px;border:2px solid #9a8c9a;border-radius:5px;background:#fff;flex:none;margin-top:2px;cursor:pointer;display:grid;place-items:center}
.pf-n input:checked{background:var(--navy);border-color:var(--navy)}
.pf-n input:checked::after{content:'';width:9px;height:5px;border-left:2px solid #fff;border-bottom:2px solid #fff;transform:rotate(-45deg) translate(1px,-1px)}
.pf-n b{font-weight:500;font-size:17px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}.pf-n b em{font-style:normal;font-size:11px;font-weight:700;background:var(--yel);padding:4px 10px;border-radius:999px}
.pf-n p{font-size:14px;color:#4a4258;line-height:1.55;margin-top:4px;max-width:340px}.pf-n p strong{color:var(--navy)}
.pf-out{background:#f3ebe3;border-radius:20px;padding:22px 24px;display:flex;align-items:center;gap:16px}
.pf-out .ic{width:46px;height:46px;border-radius:50%;background:#fbdcdf;color:#c0392b;display:grid;place-items:center;flex:none}
.pf-out div{flex:1}.pf-out b{font-size:17px;display:block}.pf-out p{font-size:14px;color:#4a4258}
.pf-out button{background:#fff;color:#c0392b;font-weight:700;font-size:15.5px;border:0;border-radius:12px;height:48px;padding:0 22px;display:flex;align-items:center;gap:8px;cursor:pointer;font-family:inherit}
@media(max-width:1000px){.pf-grid{grid-template-columns:1fr}.pf-head{flex-direction:column}.pf-tags{padding-top:0}}
@media(max-width:620px){.pf-f{grid-template-columns:1fr}.pf-head h1{font-size:32px}.pf-sh{flex-direction:column}.pf-out{flex-wrap:wrap}.pf-card{padding:22px 18px}}
</style>

<div class="pf"><div class="pf-wrap">
    <?php if ($sukses): $sukses = (array) $sukses; ?>
    <div class="pf-flash" id="pfFlash" role="status"><span class="ck"><span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1">check_circle</span></span>
        <div><b><?= esc($sukses[0] ?? 'Berhasil') ?></b><p><?= esc($sukses[1] ?? '') ?></p></div>
        <button type="button" aria-label="Tutup" onclick="document.getElementById('pfFlash').remove()"><span class="material-symbols-outlined">close</span></button></div>
    <?php endif ?>
    <?php if ($errors): ?>
    <div class="pf-flash pf-flash--err" role="alert"><span class="ck"><span class="material-symbols-outlined">priority_high</span></span>
        <div><b>Perubahan belum tersimpan</b><?php foreach ($errors as $e): ?><p><?= esc($e) ?></p><?php endforeach ?></div></div>
    <?php endif ?>

    <nav class="pf-crumb"><a href="<?= base_url('pelanggan/dashboard') ?>"><span class="material-symbols-outlined">home</span>Beranda</a><span class="material-symbols-outlined">chevron_right</span><span>Profil Saya</span></nav>

    <div class="pf-head">
        <div><h1>Profil Saya</h1><p>Kelola informasi akun dan data pribadimu untuk kelancaran transaksi belanja dan pengambilan pesanan di Grosir Bu Dewi.</p></div>
        <div class="pf-tags">
            <span class="pf-tag pf-tag--g"><span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1">verified</span>Akun Terverifikasi</span>
            <span class="pf-tag pf-tag--y"><span class="material-symbols-outlined">workspace_premium</span>Member <?= esc($tier) ?> (Pelanggan Grosir)</span>
            <span class="pf-tag pf-tag--g">ID: <?= esc($user['kode']) ?></span>
        </div>
    </div>

    <div class="pf-grid">
        <div class="pf-col">
            <aside class="pf-card pf-me">
                <div class="pf-av"><?= esc($inisial) ?><?php if ($fotoUrl): ?><img src="<?= esc($fotoUrl, 'attr') ?>" alt="Foto <?= esc($nama, 'attr') ?>" onerror="this.remove()"><?php endif ?>
                    <form method="post" action="<?= base_url('pelanggan/profil/foto') ?>" enctype="multipart/form-data" style="display:contents"><?= csrf_field() ?>
                        <label class="pf-cam" title="Ganti foto profil"><input type="file" name="foto" accept="image/png,image/jpeg,image/webp" hidden onchange="this.form.submit()"><span class="material-symbols-outlined">photo_camera</span></label>
                    </form>
                </div>
                <h2><?= esc($nama) ?></h2>
                <div class="pf-memb"><b>MEMBER <?= strtoupper(esc($tier)) ?></b>• Pembelian <?= rtrim(rtrim(number_format($user['diskon'], 1, '.', ''), '0'), '.') ?>%</div>
                <div class="pf-info">
                    <div><span class="material-symbols-outlined">mail</span><span><small>ALAMAT EMAIL</small><span class="v"><?= esc($user['email']) ?></span></span></div>
                    <div><span class="material-symbols-outlined">call</span><span><small>NOMOR WHATSAPP TOKO</small><span class="v"><?= $user['whatsapp'] === '' ? '-' : '+62 ' . esc($user['whatsapp']) ?></span></span></div>
                    <div><span class="material-symbols-outlined">calendar_month</span><span><small>KEANGGOTAAN</small><span class="v">Bergabung sejak <?= esc($user['bergabung']) ?></span></span></div>
                </div>
                <div class="pf-ver"><span class="material-symbols-outlined">check_circle</span>Email &amp; WhatsApp Terverifikasi</div>
                <button type="button" class="pf-btn" onclick="var f=document.getElementById('f-nama');f.focus();f.scrollIntoView({behavior:'smooth',block:'center'})"><span class="material-symbols-outlined">edit_note</span>Edit Data Diri</button>
            </aside>

            <section class="pf-card">
                <div class="pf-h3"><h3><span class="material-symbols-outlined">shopping_bag</span>Aktivitas Belanja</h3><span class="pf-yr">Tahun <?= date('Y') ?></span></div>
                <div class="pf-st">
                    <div><small>TOTAL PESANAN</small><b><?= (int) $stat['total'] ?></b><span>Transaksi Kulakan</span></div>
                    <div class="y"><small>PESANAN AKTIF</small><b><?= (int) $stat['aktif'] ?></b><span><?= (int) $stat['siap'] ?> Siap di Loket</span></div>
                </div>
                <div class="pf-tot"><small>TOTAL AKUMULASI BELANJA <?php if ($stat['tren'] !== null): ?><em><?= $stat['tren'] >= 0 ? '+' : '' ?><?= (int) $stat['tren'] ?>% bln ini</em><?php endif ?></small><b><?= $rp($stat['belanja']) ?></b>
                    <svg viewBox="0 0 220 50" fill="none" stroke="#8b7fc0" stroke-width="2" stroke-linecap="round"><path d="M4 36c20-8 40-10 60-4s30 4 50 0 40 12 58 10 28-20 44-14"/><circle cx="200" cy="14" r="3.5" fill="#322470" stroke="none"/></svg></div>
                <a class="pf-link" href="<?= base_url('pelanggan/pesanan') ?>">Lihat Riwayat Pesanan <span class="material-symbols-outlined">arrow_forward</span></a>
            </section>

            <section class="pf-card pf-sec">
                <h3><span class="material-symbols-outlined">shield</span>Status Keamanan Akun</h3>
                <div class="pf-row"><span>Tingkat Keamanan:</span><span class="ok">Sangat Baik</span></div>
                <div class="pf-row"><span>Verifikasi 2FA:</span><span>Belum Aktif</span></div>
                <p class="pf-last">Terakhir masuk sistem: <b>Hari ini, <?= esc($user['masuk']) ?> WIB</b> via <?= esc($user['perangkat']) ?> (IP: <?= esc($user['ip']) ?>)</p>
                <form method="post" action="<?= base_url('logout') ?>"><?= csrf_field() ?><button class="pf-btn pf-btn--r" type="submit"><span class="material-symbols-outlined">logout</span>Keluar dari Akun</button></form>
            </section>
        </div>

        <div class="pf-col">
            <section class="pf-card">
                <div class="pf-sh"><div><span class="ic"><span class="material-symbols-outlined">person</span></span><div><h2>Informasi Pribadi</h2><p>Perbarui data kontak agar tim kasir dapat mengonfirmasi penyiapan barang pesananmu sebelum kamu ambil.</p></div></div><span class="pf-role">Role:<br>Pelanggan</span></div>
                <form method="post" action="<?= base_url('pelanggan/profil/simpan') ?>" id="formProfil"><?= csrf_field() ?>
                    <div class="pf-f">
                        <div class="full"><label for="f-nama">Nama Lengkap <i>*</i></label><input class="pf-in" id="f-nama" name="nama" value="<?= esc(old('nama', $nama), 'attr') ?>" required maxlength="100"><p class="pf-hint">Nama ini akan dicantumkan pada label kantong/dus belanjaan loket.</p></div>
                        <div><label for="f-wa">Nomor WhatsApp <i>*</i></label><div class="pf-wrapin"><span class="pre">+62</span><input class="pf-in" id="f-wa" name="whatsapp" value="<?= esc(old('whatsapp', $user['whatsapp']), 'attr') ?>" inputmode="tel" required></div><p class="pf-hint">Penting: Digunakan untuk notifikasi status pesanan siap diambil di kasir.</p></div>
                        <div><label for="f-em">Alamat Email <i>*</i> <span class="t">Terverifikasi</span></label><input class="pf-in" id="f-em" value="<?= esc($user['email'], 'attr') ?>" readonly><p class="pf-hint pf-hint--m">Email akun tidak dapat diubah sembarangan demi keamanan faktur belanja.</p></div>
                        <div><label for="f-tgl">Tanggal Lahir <em>(Opsional)</em></label><input class="pf-in" type="date" id="f-tgl" name="tgl_lahir" max="<?= date('Y-m-d') ?>" value="<?= esc(old('tgl_lahir', $user['tgl_lahir']), 'attr') ?>"><p class="pf-hint">Dapatkan kejutan voucher diskon kulakan pada bulan ulang tahunmu.</p></div>
                        <div><label for="f-us">Jenis Usaha / Kebutuhan</label><select class="pf-in" id="f-us" name="jenis_usaha"><?php foreach ($usaha as $k => $v): ?><option value="<?= $k ?>" <?= $pilihUsaha === $k ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach ?></select><p class="pf-hint">Membantu kami merekomendasikan harga kuantiti kartonan yang relevan.</p></div>
                    </div>
                    <div class="pf-box"><span class="material-symbols-outlined">storefront</span><p><b>Sistem Ambil Mandiri:</b> Grosir Bu Dewi tidak membagikan data pribadimu. Pesanan yang telah dikonfirmasi siap dapat diambil langsung di kasir toko sesuai jam operasional (<?= esc($jam) ?>).</p></div>
                    <div class="pf-act"><button type="reset" class="pf-btn">Batal</button><button type="submit" class="pf-btn pf-btn--d"><span class="material-symbols-outlined">save</span>Simpan Perubahan</button></div>
                </form>
            </section>

            <section class="pf-card" id="keamanan">
                <div class="pf-sh"><div><span class="ic"><span class="material-symbols-outlined">lock_reset</span></span><div><h2>Keamanan Akun &amp; Kata Sandi</h2><p>Pastikan akunmu terlindungi dengan kata sandi yang kuat dan unik untuk menjaga transaksi grosirmu tetap aman.</p></div></div></div>
                <form method="post" action="<?= base_url('pelanggan/profil/password') ?>" id="formSandi"><?= csrf_field() ?>
                    <div class="pf-f">
                        <div class="full"><label for="s-lama">Kata Sandi Saat Ini <i>*</i> <a class="t" href="<?= base_url('lupa-password') ?>">Lupa Password?</a></label><div class="pf-wrapin"><input class="pf-in" type="password" id="s-lama" name="sandi_lama" autocomplete="current-password" required><button type="button" data-eye="s-lama" aria-label="Tampilkan"><span class="material-symbols-outlined">visibility</span></button></div></div>
                        <div><label for="s-baru">Kata Sandi Baru <i>*</i></label><div class="pf-wrapin"><input class="pf-in" type="password" id="s-baru" name="sandi_baru" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required><button type="button" data-eye="s-baru" aria-label="Tampilkan"><span class="material-symbols-outlined">visibility</span></button></div></div>
                        <div><label for="s-ulang">Konfirmasi Sandi Baru <i>*</i></label><div class="pf-wrapin"><input class="pf-in" type="password" id="s-ulang" name="sandi_ulang" placeholder="Ketik ulang sandi baru" autocomplete="new-password" required><button type="button" data-eye="s-ulang" aria-label="Tampilkan"><span class="material-symbols-outlined">visibility</span></button></div></div>
                    </div>
                    <div class="pf-str"><div class="t"><span>Kekuatan Kata Sandi:</span><b id="strLbl">Kuat</b></div><div class="pf-bar"><i id="strBar" style="width:75%"></i></div>
                        <div class="pf-chk"><span id="c1" class="on"><span class="material-symbols-outlined">check_circle</span>Min. 8 karakter</span><span id="c2" class="on"><span class="material-symbols-outlined">check_circle</span>Angka &amp; simbol</span><span id="c3" class="on"><span class="material-symbols-outlined">check_circle</span>Huruf besar/kecil</span></div></div>
                    <div class="pf-act"><button type="submit" class="pf-btn pf-btn--d"><span class="material-symbols-outlined">key</span>Ubah Password</button></div>
                </form>
            </section>

            <section class="pf-card">
                <div class="pf-sh"><div><span class="ic"><span class="material-symbols-outlined">notifications</span></span><div><h2>Preferensi Notifikasi Toko</h2><p>Atur bagaimana kami mengabari ketersediaan barang kulakan dan status nota pembelianmu.</p></div></div></div>
                <form method="post" action="<?= base_url('pelanggan/profil/notifikasi') ?>"><?= csrf_field() ?>
                    <label class="pf-n"><input type="checkbox" name="pref_wa" value="1" <?= $pref['wa'] ? 'checked' : '' ?>><span><b>Notifikasi WhatsApp Pesanan Loket <em>Disarankan</em></b><p>Menerima pesan otomatis segera saat barang sembako pesananmu selesai dikemas dan siap di loket kasir Grosir Bu Dewi.</p></span></label>
                    <label class="pf-n"><input type="checkbox" name="pref_email" value="1" <?= $pref['email'] ? 'checked' : '' ?>><span><b>Kirim Nota &amp; Rincian Faktur Belanja via Email</b><p>Salinan rincian item, PPN, dan tanda terima pembayaran sah dikirimkan ke <strong><?= esc($user['email']) ?></strong>.</p></span></label>
                    <label class="pf-n"><input type="checkbox" name="pref_promo" value="1" <?= $pref['promo'] ? 'checked' : '' ?>><span><b>Katalog Diskon Sembako Mingguan</b><p>Update harga komoditas (minyak goreng, beras ramos, gula pasir) dan promo tebus murah hari Jumat via WhatsApp/Email.</p></span></label>
                    <div class="pf-act"><button type="submit" class="pf-btn"><span class="material-symbols-outlined">check</span>Simpan Preferensi Notifikasi</button></div>
                </form>
            </section>

            <section class="pf-out">
                <span class="ic"><span class="material-symbols-outlined">power_settings_new</span></span>
                <div><b>Keluar dari Sesi Ini?</b><p>Amankan tokomu jika menggunakan komputer bersama atau gawai umum.</p></div>
                <form method="post" action="<?= base_url('logout') ?>"><?= csrf_field() ?><button type="submit"><span class="material-symbols-outlined">logout</span>Keluar Akun</button></form>
            </section>
        </div>
    </div>
</div></div>

<script>
(() => {
    document.querySelectorAll('[data-eye]').forEach(b => b.addEventListener('click', () => {
        const i = document.getElementById(b.dataset.eye), show = i.type === 'password';
        i.type = show ? 'text' : 'password';
        b.firstElementChild.textContent = show ? 'visibility_off' : 'visibility';
    }));
    const p = document.getElementById('s-baru'), bar = document.getElementById('strBar'), lbl = document.getElementById('strLbl');
    p.addEventListener('input', () => {
        const v = p.value, c = [v.length >= 8, /[0-9\W_]/.test(v), /[a-z]/.test(v) && /[A-Z]/.test(v)];
        c.forEach((ok, i) => document.getElementById('c' + (i + 1)).classList.toggle('on', v ? ok : true));
        const n = c.filter(Boolean).length;
        bar.style.width = (v ? [10, 30, 60, 100][n] : 75) + '%';
        lbl.textContent = v ? ['Lemah', 'Lemah', 'Sedang', 'Kuat'][n] : 'Kuat';
    });
    document.getElementById('formSandi').addEventListener('submit', e => {
        if (p.value !== document.getElementById('s-ulang').value) {
            e.preventDefault();
            alert('Konfirmasi kata sandi baru belum sama.');
        }
    });
    if (location.hash === '#keamanan') document.getElementById('keamanan').scrollIntoView();
})();
</script>
<?= $this->endSection() ?>