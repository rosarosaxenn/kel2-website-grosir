<?php
$edit = $barang !== null;
$v    = static fn($k, $d = '') => old($k, $barang[$k] ?? $d);
$ya   = static fn($x) => in_array($x, [true, 't', '1', 1, 'true', 'on'], true);
$qty  = static fn($x) => rtrim(rtrim(number_format((float) $x, 3, '.', ''), '0'), '.');
?>
<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<div class="kepala">
    <div>
        <h1><?= $edit ? 'Ubah Barang' : 'Tambah Barang' ?></h1>
        <p><?= $edit ? 'Perbarui harga dan data barang ' . esc($barang['kode_barang']) . '.' : 'Isi data barang baru beserta stok awalnya.' ?></p>
    </div>
    <a class="tombol garis" href="<?= base_url('karyawan/barang') ?>">Kembali</a>
</div>

<form class="panel" method="post" action="<?= $edit ? base_url('karyawan/barang/update/' . $barang['id_barang']) : base_url('karyawan/barang/simpan') ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label for="kode_barang">Kode barang</label>
            <input id="kode_barang" name="kode_barang" value="<?= esc($v('kode_barang', $kode_saran ?? '')) ?>" maxlength="30" <?= $edit ? 'readonly' : 'required' ?>>
            <?php if ($edit): ?><small>Kode tidak bisa diubah.</small><?php endif; ?>
        </div>
        <div class="field">
            <label for="nama_barang">Nama barang</label>
            <input id="nama_barang" name="nama_barang" value="<?= esc($v('nama_barang')) ?>" maxlength="150" required>
        </div>
        <div class="field">
            <label for="id_kategori">Kategori</label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= $k['id_kategori'] ?>" <?= $v('id_kategori') == $k['id_kategori'] ? 'selected' : '' ?>><?= esc($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="id_satuan">Satuan</label>
            <?php if ($edit): ?>
                <input value="<?= esc($barang['nama_satuan']) ?>" readonly>
                <small>Satuan tidak bisa diubah setelah barang dibuat.</small>
            <?php else: ?>
                <select id="id_satuan" name="id_satuan" required>
                    <option value="">Pilih satuan</option>
                    <?php foreach ($satuan as $s): ?>
                        <option value="<?= $s['id_satuan'] ?>" <?= $v('id_satuan') == $s['id_satuan'] ? 'selected' : '' ?>><?= esc($s['nama_satuan']) ?> (<?= esc($s['singkatan']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="field">
            <label for="harga_beli">Harga modal (Rp)</label>
            <input id="harga_beli" name="harga_beli" type="number" min="0" step="1" value="<?= esc($v('harga_beli', 0)) ?>" required>
        </div>
        <div class="field">
            <label for="harga_jual">Harga jual (Rp)</label>
            <input id="harga_jual" name="harga_jual" type="number" min="0" step="1" value="<?= esc($v('harga_jual', 0)) ?>" required>
        </div>
        <div class="field">
            <label for="stok_minimum">Batas stok minimum</label>
            <input id="stok_minimum" name="stok_minimum" type="number" min="0" step="any" value="<?= esc($qty($v('stok_minimum', 0))) ?>">
            <small>Dipakai untuk peringatan stok menipis.</small>
        </div>
        <?php if (! $edit): ?>
            <div class="field">
                <label for="stok_toko">Stok awal di rak toko</label>
                <input id="stok_toko" name="stok_toko" type="number" min="0" step="any" value="<?= esc($v('stok_toko', 0)) ?>">
            </div>
            <div class="field">
                <label for="stok_gudang">Stok awal di gudang</label>
                <input id="stok_gudang" name="stok_gudang" type="number" min="0" step="any" value="<?= esc($v('stok_gudang', 0)) ?>">
            </div>
        <?php endif; ?>
        <div class="field penuh">
            <label for="deskripsi">Deskripsi (opsional)</label>
            <textarea id="deskripsi" name="deskripsi" rows="3"><?= esc($v('deskripsi')) ?></textarea>
        </div>
        <div class="field penuh">
            <label class="cek"><input type="checkbox" name="tampil_di_katalog" value="1" <?= $ya($v('tampil_di_katalog', $edit ? false : true)) ? 'checked' : '' ?>> Tampilkan di katalog pelanggan</label>
            <label class="cek"><input type="checkbox" name="punya_kedaluwarsa" value="1" <?= $ya($v('punya_kedaluwarsa', false)) ? 'checked' : '' ?>> Barang punya tanggal kedaluwarsa</label>
        </div>
    </div>
    <div class="baris-tombol">
        <button class="tombol" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan Barang' ?></button>
        <a class="tombol garis" href="<?= base_url('karyawan/barang') ?>">Batal</a>
    </div>
</form>

<?= $this->endSection() ?>