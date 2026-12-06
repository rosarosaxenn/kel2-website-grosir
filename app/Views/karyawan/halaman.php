<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>
<section class="hero"><div><h1><?= esc($title) ?></h1><p>Halaman ini belum dibuat. Menu sudah terhubung, tinggal diisi fiturnya.</p></div></section>
<div class="kosong">
    <p>Belum ada isi untuk halaman <?= esc($title) ?>.</p>
    <a class="tombol" href="<?= base_url('karyawan/dashboard') ?>">Kembali ke Dashboard</a>
</div>
<?= $this->endSection() ?>