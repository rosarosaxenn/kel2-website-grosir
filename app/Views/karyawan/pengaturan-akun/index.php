<?= $this->extend('layouts/karyawan') ?>

<?= $this->section('content') ?>
<?php
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = static function ($value) use ($bulan) {
    $time = strtotime((string) $value);
    return $time ? date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time) : 'Belum tercatat';
};
$ganti = $ganti ?? null;
if ($ganti && ! empty($ganti['waktu'])) {
    $pwTgl = $tgl($ganti['waktu']);
    $hari = max(0, (int) floor((time() - strtotime($ganti['waktu'])) / 86400));
    $pwInfo = $hari . ' hari yang lalu' . (! empty($ganti['diubah_oleh']) ? ' oleh ' . $ganti['diubah_oleh'] : '');
} else {
    $pwTgl = 'Belum tercatat';
    $pwInfo = 'Riwayat penggantian password belum tersedia';
}
$terminal = $terminal ?? [];
$galat = $galat ?? [];
$sukses = $sukses ?? null;
?>
<link rel="stylesheet" href="<?= base_url('assets/css/pengaturan-akun.css') ?>">

<div class="pa-page">
    <div class="pa-heading">
        <div>
            <h1>Pengaturan Akun</h1>
            <p>Lihat informasi akun dan pengaturan keamanan akses Karyawan. Hak akses operasional kasir dan gudang mengikuti akun yang sedang digunakan.</p>
        </div>
        <div class="pa-heading-actions">
            <a href="#sop" class="pa-btn pa-btn-outline"><span class="material-symbols-outlined">menu_book</span>Panduan SOP</a>
            <form method="post" action="<?= site_url('logout') ?>" class="pa-logout-form" onsubmit="return confirm('Keluar dari akun Karyawan pada perangkat ini?')">
                <?= csrf_field() ?>
                <button type="submit" class="pa-btn pa-btn-dark"><span class="material-symbols-outlined">logout</span>Keluar dari Akun</button>
            </form>
        </div>
    </div>

    <?php if ($sukses): ?>
        <div class="pa-alert success"><span class="material-symbols-outlined">verified</span><div><b>Password berhasil diperbarui</b><p><?= esc($sukses) ?></p></div></div>
    <?php elseif ($galat): ?>
        <div class="pa-alert error"><span class="material-symbols-outlined">error</span><div><b>Password belum diperbarui</b><p><?= esc($galat['umum'] ?? 'Periksa kembali isian password yang ditandai.') ?></p></div></div>
    <?php else: ?>
        <div class="pa-toast"><span class="material-symbols-outlined">verified_user</span><div><b>Sistem Akun Karyawan</b><p>Informasi akun ditampilkan dari data pengguna yang sedang login.</p></div></div>
    <?php endif; ?>

    <section class="pa-card pa-account">
        <div class="pa-account-head">
            <div class="pa-account-title">
                <span class="pa-key">K</span>
                <div><h2>Akun Karyawan <span class="pa-tag">AKUN OPERASIONAL</span></h2><small>Informasi akun dan hak akses pengguna</small></div>
            </div>
            <span class="pa-status <?= ! empty($statusAkun) ? 'active' : 'inactive' ?>"><i></i><?= ! empty($statusAkun) ? 'Status Akun: Aktif' : 'Status Akun: Nonaktif' ?></span>
        </div>
        <div class="pa-info-grid">
            <div class="pa-info"><span>USERNAME LOGIN</span><b><?= esc($username ?: 'Tidak tersedia') ?></b><small>Username akun yang sedang login</small></div>
            <div class="pa-info"><span>HAK PERAN (ROLE)</span><b><?= esc($peran) ?></b><small>Role dari data pengguna</small></div>
            <div class="pa-info"><span>PEMBARUAN PASSWORD</span><b><?= esc($pwTgl) ?></b><small><?= esc($pwInfo) ?></small></div>
            <div class="pa-info"><span>PERANGKAT TERDAFTAR</span><b><?= count($terminal) ?> Perangkat</b><small><?= (int) $nPos ?> POS Kasir dan <?= (int) $nTab ?> Tablet atau perangkat lain</small></div>
        </div>
        <div class="pa-note"><span class="material-symbols-outlined">info</span><div><b>CATATAN OPERASIONAL</b><p>Informasi di halaman ini diambil dari akun pengguna, riwayat perubahan password jika tersedia, dan data terminal yang tersimpan pada database. Perangkat yang belum tercatat tidak ditampilkan sebagai perangkat aktif.</p></div></div>
    </section>

    <section class="pa-security-grid">
        <div class="pa-card pa-password">
            <h2><span class="material-symbols-outlined">lock_reset</span>Keamanan Akun dan Ubah Password</h2>
            <p class="pa-lead">Ubah password akun yang sedang digunakan. Password baru disimpan dalam bentuk hash pada tabel pengguna.</p>
            <form method="post" action="<?= site_url('karyawan/pengaturan-akun/password') ?>" id="paPasswordForm" autocomplete="off" novalidate>
                <?= csrf_field() ?>
                <div class="pa-field-head"><label for="paOld">Password Saat Ini</label><small>Wajib diisi</small></div>
                <div class="pa-password-input <?= isset($galat['password_lama']) ? 'invalid' : '' ?>"><input type="password" id="paOld" name="password_lama" placeholder="Masukkan password saat ini" autocomplete="current-password" required><button type="button" data-toggle="paOld" aria-label="Tampilkan password"><span class="material-symbols-outlined">visibility</span></button></div>
                <?php if (isset($galat['password_lama'])): ?><p class="pa-error"><?= esc($galat['password_lama']) ?></p><?php else: ?><p class="pa-hint">Masukkan password akun yang sedang aktif.</p><?php endif; ?>

                <div class="pa-field-head"><label for="paNew">Password Baru</label><small>Minimal 8 karakter</small></div>
                <div class="pa-password-input <?= isset($galat['password_baru']) ? 'invalid' : '' ?>"><input type="password" id="paNew" name="password_baru" placeholder="Buat password baru yang kuat" autocomplete="new-password" minlength="8" required><button type="button" data-toggle="paNew" aria-label="Tampilkan password"><span class="material-symbols-outlined">visibility</span></button></div>
                <?php if (isset($galat['password_baru'])): ?><p class="pa-error"><?= esc($galat['password_baru']) ?></p><?php endif; ?>

                <div class="pa-meter"><div class="pa-meter-label"><span>Kekuatan Password</span><b id="paStrengthLabel">Belum diisi</b></div><div class="pa-meter-track"><i id="paStrengthBar"></i></div><div class="pa-meter-rules"><span id="paRuleLength">Minimal 8 karakter</span><span id="paRuleComplex">Huruf besar, kecil, dan angka</span></div></div>

                <div class="pa-field-head"><label for="paConfirm">Konfirmasi Password Baru</label><small>Harus sama</small></div>
                <div class="pa-password-input <?= isset($galat['password_konfirmasi']) ? 'invalid' : '' ?>"><input type="password" id="paConfirm" name="password_konfirmasi" placeholder="Ulangi password baru" autocomplete="new-password" required><button type="button" data-toggle="paConfirm" aria-label="Tampilkan password"><span class="material-symbols-outlined">visibility</span></button></div>
                <p class="pa-error" id="paConfirmError" <?= isset($galat['password_konfirmasi']) ? '' : 'hidden' ?>><?= esc($galat['password_konfirmasi'] ?? '') ?></p>

                <div class="pa-form-actions"><button type="reset" class="pa-btn pa-btn-light" id="paReset">Batal</button><button type="submit" class="pa-btn pa-btn-dark"><span class="material-symbols-outlined">lock</span>Simpan Password</button></div>
            </form>
        </div>

        <aside class="pa-security-side">
            <div class="pa-sync"><span class="material-symbols-outlined">verified_user</span><div><b>Keamanan Akun</b><p>Setelah password diubah, gunakan password baru pada proses login berikutnya. Jangan membagikan password kepada pihak yang tidak berwenang.</p></div></div>
            <div class="pa-card pa-validation">
                <div class="pa-validation-head"><b>STATUS VALIDASI FORM</b><em>Live Preview</em></div>
                <div class="pa-validation-item" id="paValid"><span class="material-symbols-outlined">check_circle</span><div><b>Persyaratan terpenuhi</b><p>Password baru memenuhi ketentuan dan konfirmasi sesuai.</p></div></div>
                <div class="pa-validation-item warning" id="paInvalid"><span class="material-symbols-outlined">error</span><div><b>Perlu pemeriksaan</b><p>Periksa password baru dan konfirmasi password.</p></div></div>
                <div class="pa-device-list">
                    <h3>Perangkat dari Database</h3>
                    <?php if ($terminal): foreach ($terminal as $device): ?>
                        <div class="pa-device"><span class="material-symbols-outlined"><?= strtolower($device['jenis']) === 'tablet' ? 'tablet' : 'desktop_windows' ?></span><div><b><?= esc($device['nama_terminal']) ?></b><small><?= esc($device['lokasi'] ?: 'Lokasi tidak dicatat') ?></small></div><em><?= esc($device['kode_terminal']) ?></em></div>
                    <?php endforeach; else: ?>
                        <p class="pa-empty">Belum ada data perangkat pada tabel terminal_pos.</p>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </section>

    <section class="pa-card pa-rbac">
        <div class="pa-rbac-head"><div><h2><span class="material-symbols-outlined">admin_panel_settings</span>Informasi Hak Akses Karyawan</h2><p class="pa-lead">Hak akses mengikuti role akun yang tercatat pada database. Pengaturan role dan izin khusus dikelola oleh Owner.</p></div><span class="pa-readonly"><span class="material-symbols-outlined">lock</span>Akses Informasi</span></div>
        <div class="pa-policy"><span class="material-symbols-outlined">policy</span><div><b>KEBIJAKAN HAK AKSES TOKO</b><p>Karyawan menggunakan fitur operasional sesuai kewenangan akun. Perubahan role, pengaturan toko, dan pengelolaan data penting dilakukan melalui akun Owner.</p></div></div>
        <div class="pa-access-grid">
            <div class="pa-module allowed"><div class="pa-module-head"><h3>Modul Operasional Karyawan</h3><span>MENU</span></div><div class="pa-module-list">
                <?php foreach ($modul as $item): ?><a href="<?= site_url($item[3]) ?>" class="pa-module-item"><span class="material-symbols-outlined"><?= esc($item[0]) ?></span><div><b><?= esc($item[1]) ?></b><p><?= esc($item[2]) ?></p></div></a><?php endforeach; ?>
            </div></div>
            <div class="pa-module restricted"><div class="pa-module-head"><h3>Modul Khusus Owner</h3><span>TERBATAS</span></div><div class="pa-module-list single">
                <?php foreach ($dibatasi as $item): ?><div class="pa-module-item"><span class="material-symbols-outlined"><?= esc($item[0]) ?></span><div><b><?= esc($item[1]) ?></b><p><?= esc($item[2]) ?></p></div></div><?php endforeach; ?>
            </div></div>
        </div>
    </section>

    <section class="pa-card pa-logout">
        <span class="pa-logout-icon material-symbols-outlined">logout</span><div><h2>Selesai Bertugas? Tutup Sesi Operasional</h2><p>Pastikan pekerjaan dan serah terima shift selesai sebelum keluar dari akun pada perangkat ini.</p></div>
        <form method="post" action="<?= site_url('logout') ?>" onsubmit="return confirm('Keluar dari akun Karyawan?')"><?= csrf_field() ?><button type="submit" class="pa-btn pa-btn-red"><span class="material-symbols-outlined">power_settings_new</span>Keluar dari Akun Sekarang</button></form>
    </section>

    <section class="pa-sop" id="sop"><div class="pa-sop-heading"><h2>4 Prinsip SOP Keamanan Akun</h2><small>STANDAR OPERASIONAL GROSIR BU DEWI</small></div><div class="pa-sop-grid">
        <article class="pa-card"><span>01</span><b>Jaga Kerahasiaan Akun</b><p>Gunakan akun sesuai tanggung jawab kerja dan jangan membagikan password kepada pihak lain.</p></article>
        <article class="pa-card"><span>02</span><b>Role Dikelola Owner</b><p>Karyawan tidak mengubah role atau memberikan izin akses kepada pengguna lain.</p></article>
        <article class="pa-card"><span>03</span><b>Gunakan Password Kuat</b><p>Gunakan kombinasi huruf besar, huruf kecil, dan angka dengan panjang minimal delapan karakter.</p></article>
        <article class="pa-card"><span>04</span><b>Keluar Setelah Bertugas</b><p>Akhiri sesi pada perangkat bersama setelah pekerjaan dan serah terima shift selesai.</p></article>
    </div></section>
</div>

<script>
(function () {
    const form = document.getElementById('paPasswordForm');
    if (!form) return;

    document.querySelectorAll('[data-toggle]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.toggle);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.querySelector('span').textContent = show ? 'visibility_off' : 'visibility';
        });
    });

    const oldInput = document.getElementById('paOld');
    const newInput = document.getElementById('paNew');
    const confirmInput = document.getElementById('paConfirm');
    const bar = document.getElementById('paStrengthBar');
    const label = document.getElementById('paStrengthLabel');
    const valid = document.getElementById('paValid');
    const invalid = document.getElementById('paInvalid');
    const confirmError = document.getElementById('paConfirmError');

    function validate() {
        const value = newInput.value;
        const lengthOk = value.length >= 8;
        const complexOk = /[a-z]/.test(value) && /[A-Z]/.test(value) && /\d/.test(value);
        const same = confirmInput.value === value && value !== '';
        let score = 0;
        if (lengthOk) score++;
        if (/[a-z]/.test(value)) score++;
        if (/[A-Z]/.test(value)) score++;
        if (/\d/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;

        bar.style.width = value ? (score * 20) + '%' : '0';
        label.textContent = !value ? 'Belum diisi' : score <= 2 ? 'Lemah' : score <= 4 ? 'Sedang' : 'Kuat';
        document.getElementById('paRuleLength').classList.toggle('passed', lengthOk);
        document.getElementById('paRuleComplex').classList.toggle('passed', complexOk);

        const allOk = oldInput.value !== '' && lengthOk && complexOk && same;
        valid.classList.toggle('show', allOk);
        invalid.classList.toggle('show', value !== '' && (!lengthOk || !complexOk || (confirmInput.value !== '' && !same)));
        confirmError.hidden = confirmInput.value === '' || same;
        if (!same && confirmInput.value !== '') confirmError.textContent = 'Konfirmasi password tidak sama dengan password baru.';
    }

    [oldInput, newInput, confirmInput].forEach(input => input.addEventListener('input', validate));
    form.addEventListener('submit', event => {
        const ok = oldInput.value !== '' && newInput.value.length >= 8 &&
            /[a-z]/.test(newInput.value) && /[A-Z]/.test(newInput.value) &&
            /\d/.test(newInput.value) && confirmInput.value === newInput.value;
        if (!ok) {
            event.preventDefault();
            validate();
            (oldInput.value === '' ? oldInput : (newInput.value.length < 8 ? newInput : confirmInput)).focus();
        }
    });
    document.getElementById('paReset').addEventListener('click', () => setTimeout(validate, 0));
    validate();
})();
</script>
<?= $this->endSection() ?>
