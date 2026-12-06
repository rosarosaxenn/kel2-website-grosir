<?php
$rp   = static fn($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
$bln  = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tgl  = static fn($s) => $s ? date('j', strtotime($s)) . ' ' . $bln[(int) date('n', strtotime($s))] . ' ' . date('Y', strtotime($s)) : '-';
$jam  = static fn($s) => $s ? date('H:i', strtotime($s)) . ' WIB' : '';
$ya   = static fn($v) => in_array($v, [true, 't', '1', 1, 'true'], true);
$hpWa = static fn($h) => preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $h));
$url  = static function (array $ubah) use ($tab, $q, $st, $urut) {
    $p = array_merge(['tab' => $tab !== 'semua' ? $tab : null, 'q' => $q, 'status' => $st, 'urut' => $urut !== 'sisa' ? $urut : null], $ubah);
    return base_url('karyawan/utang?' . http_build_query(array_filter($p, static fn($v) => $v !== null && $v !== '')));
};
$pctToko = $c['plafon'] > 0 ? min(100, round($c['sisa'] / $c['plafon'] * 100)) : 0;
$kls = ['Lancar' => 'hijau', 'Mendekati Batas' => 'merah', 'Kunci Kasir' => 'merah-tua'];
$tabs = ['semua' => 'Semua Pelanggan Berutang (' . (int) $c['total'] . ')', 'batas' => 'Mendekati Batas (' . (int) $c['batas'] . ')',
         'lewat' => 'Lewat Tempo (' . (int) $c['lewat'] . ')', 'lancar' => 'Lancar (' . (int) $c['lancar'] . ')'];
$dataJson = json_encode(['pilihan' => $pilihan, 'pre' => $pre ?: ($detail['p']['id_pelanggan'] ?? 0)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/utang-pelanggan.css?v=1') ?>">

<div class="ut">
    <div class="ut-kepala">
        <div>
            <h1>Utang Pelanggan</h1>
            <p>Catat dan pantau transaksi utang serta pembayaran sesuai ketetapan toko.</p>
        </div>
        <div class="ut-grup">
            <?php if ($izinUtang): ?>
                <a class="tombol" href="#form">Catat Pembayaran Utang</a>
            <?php endif; ?>
            <a class="tombol garis" href="#sop">Panduan SOP Piutang</a>
            <a class="tombol garis"
               href="<?= base_url('karyawan/utang/rekap') ?>"
               target="_blank"
               rel="noopener">Cetak Rekap Kasir</a>
        </div>
    </div>

    <div class="ut-stat">
        <div class="ut-s"><small>TOTAL PELANGGAN BERUTANG</small><strong><?= (int) $c['total'] ?></strong>
            <p><?= (int) $c['b2b'] ?> Mitra Warung B2B + <?= (int) $c['eceran'] ?> Eceran</p><div class="ut-bar"><i style="width:<?= $c['total'] > 0 ? 100 : 0 ?>%"></i></div></div>
        <div class="ut-s"><small>TOTAL SALDO UTANG</small><strong><?= $rp($c['sisa']) ?></strong>
            <p class="kuning-t"><?= $pctToko ?>% dari total plafon terpakai</p><div class="ut-bar kuning"><i style="width:<?= $pctToko ?>%"></i></div></div>
        <div class="ut-s"><small>UTANG BARU HARI INI</small><strong><?= $rp($baru['nilai']) ?></strong><p><?= (int) $baru['n'] ?> Trx Belanja Fisik Toko</p></div>
        <div class="ut-s"><small>PEMBAYARAN HARI INI</small><strong class="kuning-t"><?= $rp($hari['nilai']) ?></strong><p><?= (int) $hari['n'] ?> Cicilan Kasir Diterima</p></div>
        <div class="ut-s"><small>MENDEKATI BATAS PLAFON</small><strong class="merah"><?= (int) $c['batas'] ?> <span>Mitra</span></strong><p>Saldo 80% ke atas dari plafon</p></div>
    </div>

    <section class="ut-banner ut-no-print">
        <div class="ut-banner-h"><span class="ut-ikon">@</span><div><h3>Ketentuan Pokok Piutang &amp; Integritas Operasional Kasir</h3><p>Wajib ditaati seluruh petugas kasir meja 01 &amp; operasional gudang Grosir Bu Dewi</p></div></div>
        <div class="ut-pilar">
            <div><b>Batas Plafon Per Pelanggan</b><p>Setiap pelanggan memiliki batas plafon tetap yang ditetapkan Owner. Karyawan dilarang keras menaikkan limit tanpa persetujuan langsung Owner.</p></div>
            <div><b>Hanya Belanja di Toko</b><p>Utang hanya berlaku untuk transaksi fisik langsung di meja kasir. Pesanan online &amp; WhatsApp mutlak cash/lunas di muka.</p></div>
            <div><b>Murni Pelunasan Piutang</b><p>Pembayaran utang mengurangi saldo piutang buku pelanggan, BUKAN dihitung ganda sebagai omset penjualan kasir harian baru.</p></div>
            <div><b>Audit Trail &amp; Kuitansi</b><p>Seluruh cicilan tunai kasir wajib dicetak kuitansinya rangkap dua (1 untuk pelanggan, 1 untuk arsip laci kasir).</p></div>
        </div>
    </section>

    <section class="ut-card">
        <div class="ut-judul"><div><h3>Daftar Rekap Utang Pelanggan</h3><small>Monitoring saldo piutang berjalan dan persentase penggunaan plafon kredit tiap pelanggan.</small></div></div>
        <div class="ut-tabs">
            <?php foreach ($tabs as $k => $lb): ?>
                <a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= $url(['tab' => $k === 'semua' ? null : $k, 'hal' => null, 'status' => null]) ?>"><?= esc($lb) ?></a>
            <?php endforeach; ?>
        </div>
        <form class="ut-filter" method="get" action="<?= base_url('karyawan/utang') ?>">
            <?php if ($tab !== 'semua'): ?><input type="hidden" name="tab" value="<?= esc($tab) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari nama warung, pelanggan, ID (PLG-...), atau no. WhatsApp">
            <select name="status" aria-label="Status"><option value="">Semua Status Kolektibilitas</option>
                <?php foreach (['Lancar', 'Mendekati Batas', 'Kunci Kasir', 'Lewat Tempo'] as $o): ?><option <?= $st === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select>
            <select name="urut" aria-label="Urutan">
                <option value="sisa" <?= $urut === 'sisa' ? 'selected' : '' ?>>Urutan: Sisa Terbesar</option>
                <option value="persen" <?= $urut === 'persen' ? 'selected' : '' ?>>Plafon Terpakai Terbesar</option>
                <option value="tempo" <?= $urut === 'tempo' ? 'selected' : '' ?>>Jatuh Tempo Terdekat</option>
                <option value="nama" <?= $urut === 'nama' ? 'selected' : '' ?>>Nama A-Z</option></select>
            <button class="tombol" type="submit">Cari</button>
            <a class="tombol garis" href="<?= base_url('karyawan/utang') ?>">Reset Filter</a>
        </form>

        <?php if ($rows): ?>
        <div class="tabel"><table>
            <thead><tr><th>ID</th><th>NAMA PELANGGAN &amp; USAHA</th><th>KONTAK WA</th><th>UTANG AWAL</th><th>PEMBAYARAN MASUK</th><th>SISA UTANG</th><th>BATAS UTANG (PLAFON)</th><th>STATUS</th><th>AKSI KASIR</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $pilih = $detail && (int) $detail['p']['id_pelanggan'] === (int) $r['id_pelanggan'];
                $persen = (int) $r['persen'];
                $sisaPl = max(0, (float) $r['batas_utang'] - (float) $r['sisa']);
            ?>
                <tr class="<?= $pilih ? 'terpilih' : '' ?>">
                    <td><span class="ut-id"><?= esc($r['kode_pelanggan']) ?></span></td>
                    <td><b><?= esc($r['nama_pelanggan']) ?></b><?php if ($pilih): ?> <i class="pill kuning">TERPILIH</i><?php endif; ?><small><?= esc($r['nama_toko'] ?: 'Pembeli individu') ?></small></td>
                    <td><span class="ut-wa"><?= esc($r['no_hp'] ?? '-') ?></span></td>
                    <td><?= $rp($r['awal']) ?></td>
                    <td><?= (float) $r['bayar'] > 0 ? '<b class="kuning-t">' . $rp($r['bayar']) . '</b>' : 'Rp0' ?></td>
                    <td><span class="ut-sisa"><?= $rp($r['sisa']) ?></span><?php if ($r['tempo']): ?><small class="<?= $ya($r['lewat']) ? 'merah' : '' ?>">Tempo <?= $tgl($r['tempo']) ?></small><?php endif; ?></td>
                    <td class="ut-plafon"><small>Terpakai: <b><?= $persen ?>%</b> · Sisa <?= $rp($sisaPl) ?></small>
                        <div class="ut-bar <?= $persen >= 80 ? 'merah' : 'kuning' ?>"><i style="width:<?= $persen ?>%"></i></div></td>
                    <td><i class="pill <?= $kls[$r['status']] ?? 'pudar' ?>"><?= esc($r['status']) ?></i><?php if ($ya($r['lewat'])): ?><i class="pill merah">Lewat Tempo</i><?php endif; ?></td>
                    <td class="ut-aksi">
                        <a class="mini" href="<?= $url(['id' => $r['id_pelanggan']]) ?>">Detail</a>
                        <?php if ($izinUtang): ?><a class="mini gelap" href="<?= base_url('karyawan/utang?pelanggan=' . $r['id_pelanggan']) ?>#form">Bayar</a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <div class="ut-pager">
            <small>Menampilkan <?= count($rows) ?> dari <?= $total ?> pelanggan berutang</small>
            <div><a class="mini <?= $hal <= 1 ? 'mati' : '' ?>" href="<?= $url(['hal' => max(1, $hal - 1)]) ?>">Sebelumnya</a>
                <span>Halaman <?= $hal ?> / <?= $halaman ?></span>
                <a class="mini <?= $hal >= $halaman ? 'mati' : '' ?>" href="<?= $url(['hal' => min($halaman, $hal + 1)]) ?>">Berikutnya</a></div>
        </div>
        <?php else: ?><div class="kosong">Tidak ada pelanggan berutang yang cocok.</div><?php endif; ?>
    </section>

    <?php if ($detail): $p = $detail['p']; ?>
    <section class="ut-card">
        <div class="ut-d-kepala">
            <div class="ut-d-judul"><span class="ut-avatar">&#9635;</span>
                <div><h3><?= esc($p['nama_pelanggan']) ?> <span class="ut-id"><?= esc($p['kode_pelanggan']) ?></span> <i class="pill merah"><?= $detail['persen'] ?>% Plafon Terpakai</i></h3>
                    <small><?= esc($p['nama_toko'] ?: 'Pembeli individu') ?><?= $p['alamat'] ? ' · ' . esc($p['alamat']) : '' ?> · WA: <?= esc($p['no_hp'] ?? '-') ?></small></div></div>
            <div class="ut-grup ut-no-print">
                <a class="tombol garis" target="_blank" href="<?= base_url('karyawan/utang/buku/' . $p['id_pelanggan'] . '?cetak=1') ?>">Cetak Buku Utang</a>
                <a class="tombol kuning" target="_blank" rel="noopener" href="https://wa.me/<?= $hpWa($p['no_hp']) ?>">Hubungi via WhatsApp</a>
            </div>
        </div>
        <div class="ut-d-stat">
            <div><small>TOTAL UTANG BERJALAN</small><strong class="merah"><?= $rp($detail['sisa']) ?></strong><p>Dari batas maksimal <?= $rp($detail['batas']) ?></p></div>
            <div><small>SISA PLAFON TERSEDIA</small><strong><?= $rp($detail['sisa_plafon']) ?></strong><p class="merah">Peringatan: tidak bisa tambah utang melebihi <?= $rp($detail['sisa_plafon']) ?></p></div>
            <div><small>TOTAL CICILAN DITERIMA</small><strong class="kuning-t"><?= $rp($detail['bayar']) ?></strong><p><?= $detail['n_bayar'] ?>x pembayaran kasir<?= $detail['terakhir'] ? ', terakhir ' . $tgl($detail['terakhir']) : '' ?></p></div>
        </div>
        <div class="ut-judul kecil"><h4>Daftar Transaksi Utang Toko Fisik (<?= esc($p['nama_pelanggan']) ?>)</h4><small>Hanya transaksi fisik kasir meja depan</small></div>
        <?php if ($detail['nota']): ?>
        <div class="tabel"><table>
            <thead><tr><th>NO. NOTA UTANG</th><th>TANGGAL &amp; JAM</th><th>RINCIAN BARANG DIAMBIL</th><th>KASIR PETUGAS</th><th>NILAI NOTA</th><th>TERBAYAR</th><th>SISA NOTA</th></tr></thead>
            <tbody>
            <?php foreach ($detail['nota'] as $n): ?>
                <tr><td><b class="kode"><?= esc($n['no_nota']) ?></b><small>Tempo <?= $tgl($n['jatuh_tempo']) ?></small></td>
                    <td><?= $tgl($n['tanggal_penjualan']) ?><small><?= $jam($n['tanggal_penjualan']) ?></small></td>
                    <td><?= esc(mb_strimwidth($n['rincian'], 0, 70, '...')) ?></td><td><?= esc($n['kasir'] ?? '-') ?></td>
                    <td><?= $rp($n['total_utang']) ?></td><td class="kuning-t"><?= $rp($n['total_dibayar']) ?></td><td><b class="merah"><?= $rp($n['sisa_utang']) ?></b></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?><div class="kosong">Pelanggan ini tidak punya utang berjalan.</div><?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="ut-card ut-no-print" id="form">
        <div class="ut-judul"><div><h3>Formulir Catat Pembayaran Utang</h3><small>Input penerimaan uang pembayaran utang dari pelanggan. Pembayaran ini akan mengurangi saldo utang pelanggan dan tercatat pada buku kas kasir hari ini.</small></div></div>
        <?php if (! $izinUtang): ?>
            <div class="ut-peringatan">Akun kamu belum punya izin mencatat utang. Minta Pemilik memberi izin catat utang.</div>
        <?php elseif (! $pilihan): ?>
            <div class="kosong">Belum ada pelanggan yang berutang, jadi tidak ada pembayaran yang bisa dicatat.</div>
        <?php else: ?>
        <form method="post" enctype="multipart/form-data" action="<?= base_url('karyawan/utang/bayar') ?>" id="frmBayar">
            <?= csrf_field() ?>
            <div class="ut-form-grid">
                <div class="ut-form-kiri">
                    <div class="field"><label for="uPel">Pilih Pelanggan Terdaftar</label>
                        <select id="uPel" name="id_pelanggan" required><option value="">Pilih pelanggan...</option>
                            <?php foreach ($pilihan as $o): ?><option value="<?= $o['id_pelanggan'] ?>" <?= (int) old('id_pelanggan', $pre) === $o['id_pelanggan'] ? 'selected' : '' ?>>
                                <?= esc($o['kode_pelanggan']) ?> - <?= esc($o['nama_pelanggan']) ?><?= $o['nama_toko'] ? ' (' . esc($o['nama_toko']) . ')' : '' ?> — Sisa <?= $rp($o['sisa']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="ut-dua">
                        <div class="field"><label>Sisa Utang Saat Ini</label><input id="uSisa" value="Rp0" readonly><small id="uPlafon">Pilih pelanggan terlebih dahulu.</small></div>
                        <div class="field"><label>Tanggal &amp; Waktu Penerimaan</label><input value="<?= esc($sekarang) ?> WIB" readonly><small>Otomatis sinkron dengan waktu sistem kasir</small></div>
                        <div class="field"><label for="uJml">Nominal Pembayaran (Rp)</label><input id="uJml" name="jumlah" inputmode="numeric" placeholder="0" value="<?= esc(old('jumlah')) ?>" autocomplete="off" required>
                            <small><button type="button" class="ut-link" id="uPas">Gunakan uang pas (lunasi semua)</button></small></div>
                        <div class="field"><label for="uMet">Metode Pembayaran</label><select id="uMet" name="metode"><?php foreach ($metode as $m): ?><option <?= old('metode', 'Cash') === $m ? 'selected' : '' ?>><?= esc($m) ?></option><?php endforeach; ?></select>
                            <small id="uMetInfo">Cash langsung dicatat. QRIS menunggu verifikasi Karyawan.</small></div>
                    </div>
                    <div class="field"><label for="uCat">Catatan Pembayaran / Keterangan</label><input id="uCat" name="catatan" maxlength="255" value="<?= esc(old('catatan')) ?>" placeholder="Contoh: Titipan pembayaran kasir shift pagi oleh Mas Joko sopir pikap"></div>
                    <div class="ut-err" id="uErr" hidden></div>
                    <div id="qrisPanel" hidden style="border:1px solid #dbe2ea;border-radius:12px;padding:16px;margin-top:12px">
                        <h4>Scan QRIS Grosir Bu Dewi</h4>
                        <img src="<?= base_url('assets/images/QRIS.jpg') ?>" alt="Kode QRIS Grosir Bu Dewi" style="display:block;width:min(280px,100%);height:auto;margin:10px auto" onerror="this.style.display='none';this.insertAdjacentHTML('afterend','<p>File QRIS.jpg belum ditemukan di public/assets/images/. Letakkan gambar QRIS di lokasi tersebut.</p>')">
                        <p>Selesaikan pembayaran dan unggah bukti sebelum waktu habis.</p>
                        <strong id="qrisTimer">60 detik</strong>
                        <div class="field"><label for="buktiQris">Bukti Pembayaran (JPG, PNG, WEBP, maksimal 5 MB)</label><input id="buktiQris" type="file" name="bukti_qris" accept="image/jpeg,image/png,image/webp"><input type="hidden" name="waktu_mulai_qris" id="waktuMulaiQris"></div>
                    </div>
                </div>
                <aside class="ut-sim">
                    <h4>Simulasi Perhitungan Saldo Utang</h4>
                    <div class="baris"><span>Saldo Sebelum Pembayaran:</span><b id="sSebelum">Rp0</b></div>
                    <div class="baris"><span>Nominal Pembayaran Masuk:</span><b id="sMasuk">- Rp0</b></div>
                    <div class="ut-sim-akhir"><span>Estimasi Saldo Setelah Bayar:<small id="sPlafon">Plafon kembali longgar Rp0</small></span><strong id="sAkhir">Rp0</strong></div>
                    <div class="ut-sim-note"><b>Catatan Kebijakan Akuntansi:</b> pembayaran utang tidak dicatat sebagai omset penjualan baru di laporan laba rugi, melainkan sebagai penerimaan pelunasan piutang kas kasir.</div>
                    <div class="ut-grup"><button class="tombol besar" type="submit" id="uKirim">Simpan Pembayaran Utang</button><a class="tombol garis" href="<?= base_url('karyawan/utang') ?>">Batal</a></div>
                </aside>
            </div>
        </form>
        <?php endif; ?>
    </section>

    <section class="ut-card ut-riwayat">
        <div class="ut-judul"><div><h3>Riwayat Penerimaan Pembayaran Utang Hari Ini</h3><small>Seluruh penerimaan cicilan pelunasan piutang yang telah masuk ke meja kasir shift aktif.</small></div>
            <span class="pill kuning">Total Terkumpul: <?= $rp($hari['nilai']) ?> (<?= (int) $hari['n'] ?> Transaksi)</span></div>
        <?php if ($riwayat): ?>
        <div class="tabel"><table>
            <thead><tr><th>NO. BUKTI KUITANSI</th><th>TANGGAL &amp; WAKTU</th><th>NAMA PELANGGAN / WARUNG</th><th>JUMLAH DIBAYAR</th><th>METODE BAYAR</th><th>SISA UTANG TERKINI</th><th>KASIR &amp; CETAK</th></tr></thead>
            <tbody>
            <?php foreach ($riwayat as $r): ?>
                <tr><td><b class="kode"><?= esc($r['kode']) ?></b></td><td><?= $tgl($r['waktu']) ?><small><?= $jam($r['waktu']) ?></small></td>
                    <td><b><?= esc($r['nama_pelanggan']) ?></b><small><?= esc($r['nama_toko'] ?: '') ?></small></td>
                    <td><b class="kuning-t"><?= $rp($r['jumlah']) ?></b></td><td><i class="pill pudar"><?= esc($r['metode']) ?></i></td>
                    <td><?= $rp($r['sisa_kini']) ?></td>
                    <td><?= esc($r['kasir'] ?? '-') ?> <a class="mini" target="_blank" href="<?= base_url('karyawan/utang/kuitansi/' . rawurlencode($r['kode']) . '?cetak=1') ?>">Cetak</a></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?><div class="kosong">Belum ada pembayaran utang yang diterima hari ini.</div><?php endif; ?>
    </section>

    <section id="sop" class="ut-no-print">
        <small class="ut-eyebrow">STANDAR OPERASIONAL PROSEDUR</small>
        <h3 class="ut-sop-judul">SOP 4 Pilar Piutang Pelanggan Karyawan Toko</h3>
        <p class="ut-sop-sub">Panduan wajib bagi petugas kasir, bagian persediaan barang, dan admin pembukuan toko.</p>
        <div class="ut-sop">
            <div><span>01</span><b>Batas Plafon Mutlak</b><p>Sistem kasir otomatis menolak transaksi utang jika nilai nota membuat utang pelanggan melampaui batas plafon yang ditetapkan Owner.</p></div>
            <div><span>02</span><b>Fisik Meja Depan</b><p>Hanya berlaku untuk transaksi belanja fisik langsung di kasir toko. Pesanan melalui aplikasi, online, dan delivery WhatsApp dilarang berutang.</p></div>
            <div><span>03</span><b>Pengurangan Buku Utang</b><p>Uang masuk pelunasan otomatis memotong buku piutang pelanggan dan menambah uang kas fisik shift, tidak diakui ganda sebagai omset harian.</p></div>
            <div><span>04</span><b>Cetak Kuitansi Pelunasan</b><p>Setiap pembayaran wajib dicetak kuitansinya, ditandatangani kasir, dan dibubuhi stempel Lunas / Cicil Grosir Bu Dewi.</p></div>
        </div>
    </section>


</div>

<script>
(function () {
    var D = <?= $dataJson ?>, byId = {};
    D.pilihan.forEach(function (p) { byId[p.id_pelanggan] = p; });
    var el = function (i) { return document.getElementById(i); };
    var rp = function (n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
    var angka = function (s) { return Number(String(s || '').replace(/\D/g, '')) || 0; };
    if (!el('uPel')) return;

    function hitung() {
        var p = byId[Number(el('uPel').value)], sisa = p ? p.sisa : 0, jml = angka(el('uJml').value);
        var sesudah = sisa - jml, err = '';
        el('uSisa').value = rp(sisa);
        el('uPlafon').textContent = p ? 'Plafon pelanggan ' + rp(p.batas_utang) + ' (terpakai ' + (p.batas_utang > 0 ? Math.min(100, Math.round(sisa / p.batas_utang * 100)) : 100) + '%).' : 'Pilih pelanggan terlebih dahulu.';
        el('sSebelum').textContent = rp(sisa);
        el('sMasuk').textContent = '- ' + rp(jml);
        el('sAkhir').textContent = rp(Math.max(0, sesudah));
        el('sPlafon').textContent = p ? 'Plafon kembali longgar ' + rp(Math.max(0, p.batas_utang - Math.max(0, sesudah))) : '';
        if (!p) err = 'Pilih pelanggan terlebih dahulu.';
        else if (jml > sisa) err = 'Nominal melebihi sisa utang pelanggan (' + rp(sisa) + ').';
        el('uErr').textContent = err; el('uErr').hidden = !err || !jml && !p;
        el('uKirim').disabled = !p || jml <= 0 || jml > sisa || (el('uMet').value === 'QRIS' && qrisSisa <= 0);
    }
    var qrisInterval = null, qrisSisa = 60;
    function metodeBerubah() {
        var qris = el('uMet').value === 'QRIS';
        el('qrisPanel').hidden = !qris;
        el('buktiQris').required = qris;
        el('uMetInfo').textContent = qris ? 'QRIS akan menunggu verifikasi Karyawan.' : 'Cash langsung dicatat dan mengurangi saldo utang.';
        if (qris && !qrisInterval) {
            qrisSisa = 60;
            el('waktuMulaiQris').value = Math.floor(Date.now() / 1000);
            el('qrisTimer').textContent = qrisSisa + ' detik';
            qrisInterval = setInterval(function () {
                qrisSisa--;
                el('qrisTimer').textContent = qrisSisa + ' detik';
                if (qrisSisa <= 0) {
                    clearInterval(qrisInterval); qrisInterval = null;
                    el('buktiQris').value = '';
                    el('uKirim').disabled = true;
                    el('uErr').textContent = 'Waktu QRIS habis. Pilih ulang QRIS untuk memulai kembali.';
                    el('uErr').hidden = false;
                }
            }, 1000);
        } else if (!qris && qrisInterval) {
            clearInterval(qrisInterval); qrisInterval = null;
            el('waktuMulaiQris').value = '';
        }
        hitung();
    }
    el('uMet').addEventListener('change', metodeBerubah);
    el('frmBayar').addEventListener('submit', function (e) {
        if (el('uMet').value === 'QRIS' && (qrisSisa <= 0 || !el('buktiQris').files.length)) {
            e.preventDefault(); alert('Unggah bukti QRIS sebelum waktu 60 detik habis.');
        }
    });
    el('uPel').addEventListener('change', hitung);
    el('uJml').addEventListener('input', function (e) { var n = angka(e.target.value); e.target.value = n ? n.toLocaleString('id-ID') : ''; hitung(); });
    el('uPas').addEventListener('click', function () {
        var p = byId[Number(el('uPel').value)]; if (!p) return;
        el('uJml').value = Math.round(p.sisa).toLocaleString('id-ID'); hitung();
    });
    var a = angka(el('uJml').value); if (a) el('uJml').value = a.toLocaleString('id-ID');
    metodeBerubah();
    hitung();
})();

</script>

<?= $this->endSection() ?>