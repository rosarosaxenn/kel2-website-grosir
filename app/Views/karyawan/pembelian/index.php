<?php
$dataJson = json_encode(
    ['pembelian' => $pembelian, 'barang' => $barang, 'supplier' => $supplier],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
$qty  = static fn($x) => rtrim(rtrim(number_format((float) $x, 3, ',', '.'), '0'), ',');
$nama = session('nama') ?? 'Karyawan';
$kode = 'KRY-' . str_pad((string) (session('id_pengguna') ?? 0), 3, '0', STR_PAD_LEFT);
?>
<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/pembelian.css?v=20261203-layout-tombol') ?>">

<div class="pb">
    <div class="pb-kepala">
        <div>
            <h1>Pembelian Barang</h1>
            <p>Catat barang yang dibeli untuk menambah persediaan Grosir Bu Dewi. Mendukung kulakan supplier distributor resmi dan belanja langsung pasar induk secara akurat dan transparan.</p>
            <small>Petugas: <?= esc($nama) ?> (<?= $kode ?>)</small>
        </div>
        <div class="pb-grup">
            <button type="button" class="pb-btn krem" id="btnRiwayat">Riwayat Pembelian</button>
            <button type="button" class="pb-btn krem" id="btnSop">Panduan SOP</button>
            <button type="button" class="pb-btn gelap" id="btnBaru">+ Catat Pembelian Baru</button>
        </div>
    </div>

    <div class="pb-stat">
        <div class="pb-card"><small>PEMBELIAN HARI INI</small><strong><?= kry_rp($hariIni['total']) ?></strong><span><?= (int) $hariIni['n'] ?> faktur tercatat hari ini</span></div>
        <div class="pb-card"><small>JUMLAH TRANSAKSI</small><strong><?= (int) $hariIni['n'] ?> <em>Transaksi</em></strong><span><?= (int) $hariIni['supplier'] ?> Distributor · <?= (int) $hariIni['pasar'] ?> Pasar Induk</span></div>
        <div class="pb-card"><small>KUANTITAS MASUK</small><strong><?= $qty($masukHariIni) ?> <em>Unit</em></strong><span>Total barang masuk hari ini</span></div>
        <div class="pb-card <?= (int) $hutang['n'] > 0 ? 'peringatan' : '' ?>"><small>HUTANG SUPPLIER</small><strong><?= (int) $hutang['n'] ?> <em>Pembelian</em></strong><span>Sisa <?= kry_rp($hutang['sisa']) ?></span></div>
    </div>

    <section class="pb-card pb-sop" id="sop">
        <h3>SOP &amp; Integritas Pencatatan Karyawan</h3>
        <p>Setiap staf kasir dan operasional gudang Grosir Bu Dewi wajib mematuhi 4 pilar verifikasi sebelum faktur disinkronkan ke sistem persediaan:</p>
        <div class="pb-pilar">
            <div><b>1. Otorisasi Pembelian</b><p>Pencatatan kulakan harian sesuai platform operasional shift. Nilai transaksi besar wajib dikonfirmasi Bu Dewi.</p></div>
            <div><b>2. Dua Jalur Kulakan</b><p>Bedakan faktur resmi distributor (tempo / pajak) dan bon tunai belanja langsung di pasar induk.</p></div>
            <div><b>3. Alokasi Lokasi Fisik</b><p>Stok HANYA bertambah setelah barang selesai dibongkar, dihitung utuh, dan lokasi rak/gudang ditentukan.</p></div>
            <div><b>4. Transaksi Terkunci</b><p>Nomor PO dibuat otomatis berurutan. Transaksi yang telah disimpan tidak dapat dihapus staf kasir.</p></div>
        </div>
    </section>

    <section class="pb-card pb-daftar" id="daftar">
        <div class="pb-tabs" id="tabs">
            <button type="button" class="on" data-tab="semua">Semua Pembelian (<span id="nSemua">0</span>)</button>
            <button type="button" data-tab="lunas">Lunas (<span id="nLunas">0</span>)</button>
            <button type="button" data-tab="belum">Belum Lunas (<span id="nBelum">0</span>)</button>
        </div>
        <div class="pb-filter">
            <input type="search" id="cari" placeholder="Cari nomor PO, faktur, supplier, atau nama barang" autocomplete="off">
            <select id="fSumber"><option value="">Semua Sumber Kulakan</option><option value="Supplier">Supplier Distributor</option><option value="Pasar">Pasar Induk</option></select>
            <select id="fLokasi"><option value="">Semua Lokasi</option><option value="Toko">Display Toko</option><option value="Gudang">Gudang</option></select>
            <input type="date" id="fTanggal" aria-label="Filter tanggal">
        </div>
        <div class="pb-judul-tabel"><div><h3>Daftar Transaksi Pembelian Barang</h3><small>Data sinkronisasi gudang dan pembayaran supplier Grosir Bu Dewi</small></div>
            <button type="button" class="pb-ikon" id="btnMuat" title="Muat ulang" aria-label="Muat ulang">&#8635;</button></div>
        <div class="pb-scroll">
            <table class="pb-tabel">
                <thead><tr><th>NO. PEMBELIAN</th><th>WAKTU</th><th>SUMBER &amp; SUPPLIER</th><th>KOMODITAS / ITEM</th><th>TOTAL NILAI</th><th>LOKASI SIMPAN</th><th>STATUS VERIFIKASI</th><th>AKSI</th></tr></thead>
                <tbody id="isiTabel"></tbody>
            </table>
        </div>
        <div class="pb-halaman"><small id="infoHalaman"></small><div id="nomor"></div></div>
    </section>

    <section class="pb-card pb-detail" id="detail"></section>

    <section class="pb-card pb-form" id="formBaru">
        <div class="pb-form-kepala"><div><h3>Formulir Catat Pembelian Baru</h3><small>Mode input staf kasir &amp; operasional gudang. Pastikan barang rill telah tiba di toko.</small></div><span class="pb-b kuning">AUTO ID GENERATOR AKTIF</span></div>

        <div class="pb-grid3">
            <label>Nomor Pembelian (Sistem)<input type="text" id="fKode" value="<?= esc($kodeBerikut) ?>" readonly><small>Kode unik otomatis, terhubung ke kartu stok</small></label>
            <label>Tanggal Pembelian<input type="date" id="fTgl"><small>Tanggal barang diterima</small></label>
            <label>Sumber Kulakan<select id="fSumberBaru"><option value="Supplier">Supplier Distributor Resmi (Faktur &amp; TOP)</option><option value="Pasar">Pasar Induk / Beli Langsung</option></select></label>
            <label id="boxSupplier">Nama Supplier Resmi
                <select id="fSupplier"><?php if (! $supplier): ?><option value="">Belum ada supplier</option><?php endif; ?>
                    <?php foreach ($supplier as $s): ?><option value="<?= (int) $s['id_supplier'] ?>"><?= esc($s['nama_supplier']) ?></option><?php endforeach; ?></select>
                <?php if (! $supplier): ?><small class="m">Data supplier diisi oleh Pemilik. Pilih sumber Pasar jika belanja langsung.</small><?php endif; ?></label>
            <label class="pb-faktur-field">
                <span id="lblFaktur">Nomor Faktur / Nota</span>
                <input type="text" id="fFaktur" maxlength="50" placeholder="Masukkan nomor faktur/nota jika tersedia" autocomplete="off">
                <small id="hintFaktur">Jika ada faktur atau nota fisik, ketik nomor yang tertera. Jika tidak ada, kosongkan kolom dan sistem akan membuat nomor otomatis.</small>
            </label>
            <label>Target Lokasi Penerimaan (Wajib)<select id="fLokTarget"><option value="Gudang">Gudang Utama</option><option value="Toko">Display Toko (Rak)</option></select></label>
        </div>

        <h4>Daftar Produk Kulakan yang Masuk</h4>
        <div class="pb-baris-judul"><small>Tambahkan item sembako yang dibeli sesuai kuantitas faktur</small><button type="button" class="pb-btn krem" id="btnTambah">+ Tambah Baris Produk</button></div>
        <div class="pb-rows-box">
            <div class="pb-row kepala"><span>Pilih Produk Sembako</span><span>Jumlah</span><span>Satuan</span><span>Harga Beli Satuan (Rp)</span><span>Simpan di</span><span>Kedaluwarsa</span><span>Subtotal (Rp)</span><span>Hapus</span></div>
            <div id="rows"></div>
        </div>

        <div class="pb-bayar">
            <h4>Metode Pembayaran &amp; Validasi Pelunasan</h4>
            <div class="pb-bayar-grid">
                <div><small>TOTAL NILAI PEMBELIAN</small><strong id="tTotal">Rp0</strong><small id="tSku">Dari 0 SKU</small></div>
                <label>Metode Bayar<select id="fMetode"><option>Tunai</option><option>Transfer Bank</option><option>QRIS</option><option>Belum Dibayar</option></select></label>
                <label>Nominal Dibayar (Rp)<input type="text" id="fBayar" inputmode="numeric" placeholder="0" autocomplete="off"><small id="hintBayar"></small></label>
                <label>Sisa Tempo / Hutang<input type="text" id="fSisa" value="Rp0" readonly><span id="boxTempo" hidden><small>Jatuh tempo</small><input type="date" id="fTempo"></span></label>
            </div>
            <label class="pb-lebar">Catatan Kondisi Penerimaan &amp; Pengiriman<input type="text" id="fCatatan" maxlength="255" placeholder="Contoh: Truk tiba pukul 14.05 WIB, kemasan kering dan aman." autocomplete="off"></label>
        </div>

        <label class="pb-konfirm"><input type="checkbox" id="fKonfirm"> <span><b>Konfirmasi Fisik &amp; Integritas Data Persediaan</b><br>Saya selaku staf karyawan menyatakan bahwa barang kulakan telah dihitung fisik riil, nomor pembelian valid, dan lokasi penyimpanan telah ditentukan sesuai SOP Grosir Bu Dewi.</span></label>
        <label class="pb-cek"><input type="checkbox" id="fUpdateHarga" <?= $izinKelola ? 'checked' : 'disabled' ?>> Perbarui harga modal di Data Barang bila berbeda<?= $izinKelola ? '' : ' (butuh izin kelola barang)' ?></label>

        <div class="pb-err" id="pesan" hidden></div>
        <div class="pb-aksi-form"><button type="button" class="pb-btn krem" id="btnReset">Reset Formulir</button><button type="button" class="pb-btn gelap" id="btnSimpan">Simpan Pembelian &amp; Perbarui Stok Toko</button></div>
    </section>

    <section class="pb-pedoman" id="pedoman">
        <h3>Pedoman Mutu Kulakan Grosir Bu Dewi</h3>
        <div class="pb-pilar">
            <div><span>1</span><b>Verifikasi Fisik &amp; Sak</b><p>Periksa jahitan sak beras dan segel karton minyak goreng. Tolak barang bocor atau kedaluwarsa &lt; 6 bulan.</p></div>
            <div><span>2</span><b>Alokasi Rak &amp; Palet</b><p>Beras wajib langsung dinaikkan ke palet kayu Gudang, berjarak 10cm dari lantai dan dinding demi sirkulasi udara.</p></div>
            <div><span>3</span><b>Validasi Faktur Supplier</b><p>Nomor PO distributor dicocokkan dengan surat jalan sopir. Untuk belanja pasar induk, simpan bon basah di laci kasir.</p></div>
            <div><span>4</span><b>Sinkronisasi Instan</b><p>Setiap klik “Simpan Pembelian” langsung mengupdate stok kasir POS secara nyata tanpa jeda waktu.</p></div>
        </div>
    </section>
</div>

<div class="pb-toast" id="toast" <?= $flash ? '' : 'hidden' ?>><?= esc((string) $flash) ?></div>

<script>
(function () {
    'use strict';
    const D = <?= $dataJson ?>;
    const P = D.pembelian, BRG = D.barang;
    const URL_SIMPAN = '<?= base_url('karyawan/pembelian/simpan') ?>';
    const URL_BUKTI = '<?= base_url('karyawan/pembelian/bukti') ?>/';
    const CSRF = { nama: '<?= csrf_header() ?>', nilai: '<?= csrf_hash() ?>' };
    const PER = 5;

    const $ = (s) => document.querySelector(s);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 3 });
    const rp = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const pad = (n) => String(n).padStart(2, '0');
    const BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const fTglSaja = (s) => { if (!s) return '-'; const d = new Date(String(s).slice(0, 10) + 'T00:00:00'); return isNaN(d) ? '-' : d.getDate() + ' ' + BLN[d.getMonth()] + ' ' + d.getFullYear(); };
    const fJam = (s) => { const d = new Date(String(s || '').replace(' ', 'T')); return isNaN(d) ? '' : pad(d.getHours()) + ':' + pad(d.getMinutes()) + ' WIB'; };
    const angka = (s) => Number(String(s ?? '').replace(/[^\d]/g, '')) || 0;
    const desimal = (s) => parseFloat(String(s ?? '').replace(',', '.')) || 0;
    const byBarang = new Map(BRG.map((b) => [b.id_barang, b]));
    const byId = new Map(P.map((p) => [p.id_pembelian, p]));

    // ---------- Tabel ----------
    const F = { q: '', sumber: '', lok: '', tgl: '', tab: 'semua', hal: 1, sel: P.length ? P[0].id_pembelian : 0 };
    const lunas = (p) => p.status_pembayaran === 'Lunas';
    function sesuai(p) {
        const kw = F.q.trim().toLowerCase();
        if (kw && !([p.kode_pembelian, p.no_faktur, p.nama_supplier, ...p.items.map((i) => i.nama_barang)].join(' ').toLowerCase().includes(kw))) return false;
        if (F.sumber && p.sumber_pembelian !== F.sumber) return false;
        if (F.lok && !p.items.some((i) => i.lokasi_simpan === F.lok)) return false;
        if (F.tgl && String(p.tanggal_pembelian).slice(0, 10) !== F.tgl) return false;
        if (F.tab === 'lunas' && !lunas(p)) return false;
        if (F.tab === 'belum' && lunas(p)) return false;
        return true;
    }
    function ringkasItem(p) {
        const it = p.items; if (!it.length) return '<b>-</b>';
        const sat = [...new Set(it.map((i) => i.singkatan))];
        const jml = it.reduce((s, i) => s + i.jumlah, 0);
        const nama = it.slice(0, 2).map((i) => i.nama_barang).join(' &amp; ');
        return '<b>' + (sat.length === 1 ? fmt(jml) + ' ' + esc(sat[0]) + ' (' + it.length + ' SKU)' : it.length + ' Jenis Barang') + '</b><small>' + esc(nama).replace(/&amp;amp;/g, '&amp;') + (it.length > 2 ? ' dll.' : '') + '</small>';
    }
    const lokasiText = (p) => { const l = [...new Set(p.items.map((i) => i.lokasi_simpan))]; return l.length === 2 ? 'Toko &amp; Gudang' : l[0] === 'Toko' ? 'Display Toko' : l[0] === 'Gudang' ? 'Gudang' : '-'; };
    function statusBadge(p) {
        if (lunas(p)) return '<span class="pb-b hijau">Diterima + Lunas</span>';
        if (p.status_pembayaran === 'Sebagian') return '<span class="pb-b kuning">Diterima + Sebagian</span>';
        return '<span class="pb-b biru">Diterima + Tempo' + (p.jatuh_tempo ? ' ' + fTglSaja(p.jatuh_tempo) : '') + '</span>';
    }
    const sumberBadge = (p) => p.sumber_pembelian === 'Supplier' ? '<span class="pb-b ungu">Distributor Resmi</span>' : '<span class="pb-b kuning">Pasar Induk Langsung</span>';
    const IKON = {
        mata: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>',
        cetak: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>',
    };
    function renderTabel() {
        $('#nSemua').textContent = P.length; $('#nLunas').textContent = P.filter(lunas).length; $('#nBelum').textContent = P.filter((p) => !lunas(p)).length;
        const list = P.filter(sesuai), hal = Math.max(1, Math.ceil(list.length / PER));
        if (F.hal > hal) F.hal = hal;
        const mulai = (F.hal - 1) * PER, tampil = list.slice(mulai, mulai + PER);
        $('#isiTabel').innerHTML = tampil.length ? tampil.map((p) => `<tr class="${p.id_pembelian === F.sel ? 'terpilih' : ''}" data-id="${p.id_pembelian}">
            <td><b class="kode">${esc(p.kode_pembelian)}</b><small>${p.no_faktur ? (p.sumber_pembelian === 'Supplier' ? 'Faktur: ' : 'Nota: ') + esc(p.no_faktur) : '-'}</small></td>
            <td><b>${fTglSaja(p.tanggal_pembelian)}</b><small>${fJam(p.created_at)}</small></td>
            <td><b>${esc(p.nama_supplier || 'Pasar Induk / Langsung')}</b>${sumberBadge(p)}</td>
            <td>${ringkasItem(p)}</td><td><b class="kode">${rp(p.total_pembelian)}</b></td>
            <td><span class="pb-b krem">${lokasiText(p)}</span></td><td>${statusBadge(p)}</td>
            <td class="aksi"><button type="button" class="pb-ikon" data-lihat="${p.id_pembelian}" title="Lihat rincian" aria-label="Lihat rincian">${IKON.mata}</button><button type="button" class="pb-ikon" data-cetak="${p.id_pembelian}" title="Cetak bukti" aria-label="Cetak bukti">${IKON.cetak}</button></td></tr>`).join('')
            : '<tr><td colspan="8" class="pb-kosong">Belum ada pembelian yang cocok.</td></tr>';
        $('#infoHalaman').innerHTML = list.length ? 'Menampilkan <b>' + (mulai + 1) + ' - ' + (mulai + tampil.length) + '</b> dari <b>' + list.length + '</b> transaksi pembelian kulakan' : 'Tidak ada data';
        const nomor = []; for (let i = 1; i <= hal; i++) if (i === 1 || i === hal || Math.abs(i - F.hal) <= 1) nomor.push(i);
        let h = '<button type="button" data-hal="' + (F.hal - 1) + '"' + (F.hal === 1 ? ' disabled' : '') + '>Sebelumnya</button>';
        nomor.forEach((i, k) => { if (k && i - nomor[k - 1] > 1) h += '<span>…</span>'; h += '<button type="button" data-hal="' + i + '" class="' + (i === F.hal ? 'on' : '') + '">' + i + '</button>'; });
        $('#nomor').innerHTML = h + '<button type="button" data-hal="' + (F.hal + 1) + '"' + (F.hal === hal ? ' disabled' : '') + '>Berikutnya</button>';
    }

    // ---------- Rincian dokumen ----------
    function renderDetail() {
        const p = byId.get(F.sel), box = $('#detail');
        if (!p) { box.innerHTML = '<div class="pb-kosong">Belum ada pembelian tercatat. Catat pembelian pertama lewat formulir di bawah.</div>'; return; }
        const sisa = Math.max(0, p.total_pembelian - p.jumlah_dibayar);
        box.innerHTML = `<div class="pb-detail-kepala"><div><h3>Rincian Dokumen: ${esc(p.kode_pembelian)}</h3>
            <span class="pb-b hijau">Selesai Diterima &amp; Disinkronkan ke Stok</span>
            <small>Dicatat oleh: <b>${esc(p.petugas || '-')}</b> · Waktu input: ${fTglSaja(p.created_at)}, ${fJam(p.created_at)}</small></div>
            <button type="button" class="pb-btn gelap" data-cetak="${p.id_pembelian}">Cetak Bukti Penerimaan</button></div>
            <div class="pb-kotak3">
              <div><small>IDENTITAS SUPPLIER</small><b>${esc(p.nama_supplier || 'Pasar Induk / Beli Langsung')}</b><p>${p.nama_kontak ? 'Kontak: ' + esc(p.nama_kontak) + (p.no_telepon ? ' (' + esc(p.no_telepon) + ')' : '') : 'Tanpa kontak supplier'}<br>${p.no_faktur ? 'No. Faktur/Nota: <b>' + esc(p.no_faktur) + '</b>' : 'Tanpa nomor faktur'}</p></div>
              <div><small>LOKASI PENERIMAAN</small><b>${lokasiText(p)}</b><p>Stok sudah ditambahkan ke lokasi tersebut saat pembelian disimpan.${p.catatan ? '<br>Catatan: ' + esc(p.catatan) : ''}</p></div>
              <div><small>STATUS PEMBAYARAN KAS</small><b>${lunas(p) ? 'Lunas Terverifikasi' : esc(p.status_pembayaran)}</b><p>${esc(p.metode_bayar || '-')}${p.jatuh_tempo && sisa > 0 ? '<br>Jatuh tempo: <b>' + fTglSaja(p.jatuh_tempo) + '</b>' : ''}</p></div>
            </div>
            <h4>Rincian Komoditas Diterima &amp; Dicek Fisik</h4>
            <div class="pb-scroll"><table class="pb-tabel kecil"><thead><tr><th>NAMA KOMODITAS / SKU</th><th>KUANTITAS</th><th>HARGA BELI SATUAN</th><th>TOTAL NILAI</th><th>KONDISI</th><th>STATUS STOK</th></tr></thead><tbody>
            ${p.items.map((i) => `<tr><td><b>${esc(i.nama_barang)}</b><small>SKU: ${esc(i.kode_barang)}</small></td><td><b>${fmt(i.jumlah)} ${esc(i.singkatan)}</b></td><td>${rp(i.harga_beli)} / ${esc(i.singkatan)}</td><td><b class="kode">${rp(i.subtotal)}</b></td>
              <td>${esc(i.kondisi_barang || 'Baik')}${i.tanggal_kedaluwarsa ? '<small>Exp: ' + fTglSaja(i.tanggal_kedaluwarsa) + '</small>' : ''}</td><td><span class="pb-b hijau">+${fmt(i.jumlah)} Ditambahkan (${i.lokasi_simpan === 'Toko' ? 'Toko' : 'Gudang'})</span></td></tr>`).join('')}
            </tbody></table></div>
            <div class="pb-total-bar"><div><b>Total Pembelian: ${rp(p.total_pembelian)}</b><small>Tercatat di riwayat mutasi stok dan log aktivitas</small></div>
              <div><small>Jumlah Terbayar</small><b>${rp(p.jumlah_dibayar)}</b></div><div><small>Sisa Hutang (Tempo)</small><b class="${sisa > 0 ? 'm' : ''}">${rp(sisa)}${sisa <= 0 ? ' (Lunas)' : ''}</b></div></div>`;
    }

    // ---------- Formulir ----------
    let rows = [], bayarManual = false, menyimpan = false;
    const barisBaru = () => ({ id: 0, jumlah: '', harga: '', lokasi: $('#fLokTarget').value, exp: '' });
    function rowHtml(r, i) {
        const b = byBarang.get(r.id);
        const opsi = '<option value="0">Pilih produk...</option>' + BRG.map((x) => `<option value="${x.id_barang}" ${x.id_barang === r.id ? 'selected' : ''}>${esc(x.kode_barang)} - ${esc(x.nama_barang)}</option>`).join('');
        return `<div class="pb-row" data-i="${i}"><select data-f="id" aria-label="Produk">${opsi}</select>
            <input data-f="jumlah" inputmode="decimal" placeholder="0" value="${esc(r.jumlah)}" aria-label="Jumlah">
            <span class="sat">${b ? esc(b.nama_satuan) : '-'}</span>
            <input data-f="harga" inputmode="numeric" placeholder="0" value="${r.harga ? Number(angka(r.harga)).toLocaleString('id-ID') : ''}" aria-label="Harga beli">
            <select data-f="lokasi" aria-label="Lokasi simpan"><option value="Gudang" ${r.lokasi === 'Gudang' ? 'selected' : ''}>Gudang</option><option value="Toko" ${r.lokasi === 'Toko' ? 'selected' : ''}>Toko</option></select>
            ${b && b.punya_kedaluwarsa ? `<input type="date" data-f="exp" value="${esc(r.exp)}" aria-label="Kedaluwarsa">` : '<span class="sat">-</span>'}
            <b class="sub">${rp(Math.round(desimal(r.jumlah) * angka(r.harga)))}</b>
            <button type="button" class="pb-ikon" data-f="hapus" aria-label="Hapus baris">&#128465;</button></div>`;
    }
    function renderRows() { $('#rows').innerHTML = rows.map(rowHtml).join(''); hitung(); }
    function hitung() {
        let total = 0;
        rows.forEach((r, i) => {
            const sub = Math.round(desimal(r.jumlah) * angka(r.harga)); total += sub;
            const el = document.querySelector('.pb-row[data-i="' + i + '"] .sub'); if (el) el.textContent = rp(sub);
        });
        const sku = rows.filter((r) => r.id).length;
        $('#tTotal').textContent = rp(total); $('#tSku').textContent = 'Dari ' + sku + ' SKU';
        const belum = $('#fMetode').value === 'Belum Dibayar';
        $('#fBayar').disabled = belum;
        if (belum) $('#fBayar').value = '0'; else if (!bayarManual) $('#fBayar').value = total ? total.toLocaleString('id-ID') : '';
        const bayar = belum ? 0 : angka($('#fBayar').value), sisa = total - bayar;
        $('#fSisa').value = rp(Math.max(0, sisa));
        $('#boxTempo').hidden = !(sisa > 0 && total > 0);
        const hint = $('#hintBayar');
        if (total > 0 && bayar > total) { hint.textContent = 'Melebihi total pembelian'; hint.className = 'm'; }
        else if (total > 0 && sisa === 0) { hint.textContent = 'Lunas Penuh'; hint.className = 'h'; }
        else { hint.textContent = sisa > 0 ? 'Sisa dicatat sebagai hutang ke supplier' : ''; hint.className = ''; }
        $('#btnSimpan').disabled = menyimpan || !$('#fKonfirm').checked || !rows.some((r) => r.id);
    }
    function aturSumber() {
        const pasar = $('#fSumberBaru').value === 'Pasar';
        $('#boxSupplier').hidden = pasar;
        $('#lblFaktur').textContent = pasar ? 'Nomor Nota / Bon Pasar' : 'Nomor Faktur Supplier';
        if (pasar) { $('#fMetode').value = 'Tunai'; bayarManual = false; }
        hitung();
    }
    function resetForm() {
        rows = [barisBaru()]; bayarManual = false;
        ['#fFaktur', '#fCatatan', '#fBayar'].forEach((s) => { $(s).value = ''; });
        $('#fMetode').value = 'Tunai'; $('#fKonfirm').checked = false; $('#pesan').hidden = true;
        $('#fTgl').value = new Date().toISOString().slice(0, 10); $('#fTgl').max = $('#fTgl').value;
        const t = new Date(); t.setDate(t.getDate() + 7); $('#fTempo').value = t.toISOString().slice(0, 10);
        renderRows();
    }
    $('#rows').addEventListener('input', (e) => {
        const f = e.target.dataset.f, i = Number(e.target.closest('.pb-row')?.dataset.i); if (f === undefined || isNaN(i)) return;
        if (f === 'harga') { const n = angka(e.target.value); e.target.value = n ? n.toLocaleString('id-ID') : ''; rows[i].harga = String(n); }
        else if (f === 'jumlah' || f === 'exp') rows[i][f] = e.target.value;
        hitung();
    });
    $('#rows').addEventListener('change', (e) => {
        const f = e.target.dataset.f, i = Number(e.target.closest('.pb-row')?.dataset.i);
        if (f === 'id') { const b = byBarang.get(Number(e.target.value)); rows[i].id = b ? b.id_barang : 0; if (b && !rows[i].harga) rows[i].harga = String(Math.round(b.harga_beli)); bayarManual = false; renderRows(); }
        if (f === 'lokasi') rows[i].lokasi = e.target.value;
    });
    $('#rows').addEventListener('click', (e) => {
        const b = e.target.closest('[data-f="hapus"]'); if (!b) return;
        rows.splice(Number(b.closest('.pb-row').dataset.i), 1); if (!rows.length) rows.push(barisBaru()); bayarManual = false; renderRows();
    });
    $('#btnTambah').addEventListener('click', () => { rows.push(barisBaru()); renderRows(); });
    $('#fLokTarget').addEventListener('change', (e) => { rows.forEach((r) => { r.lokasi = e.target.value; }); renderRows(); });
    $('#fSumberBaru').addEventListener('change', aturSumber);
    $('#fMetode').addEventListener('change', () => { bayarManual = false; hitung(); });
    $('#fBayar').addEventListener('input', (e) => { bayarManual = true; const n = angka(e.target.value); e.target.value = n ? n.toLocaleString('id-ID') : ''; hitung(); });
    $('#fKonfirm').addEventListener('change', hitung);
    $('#btnReset').addEventListener('click', () => { if (confirm('Kosongkan seluruh isian formulir?')) resetForm(); });

    $('#btnSimpan').addEventListener('click', async () => {
        if (menyimpan) return;
        menyimpan = true; hitung(); $('#pesan').hidden = true;
        const payload = {
            sumber: $('#fSumberBaru').value, id_supplier: Number($('#fSupplier').value) || null, no_faktur: ($('#fFaktur').value.trim() || ('FS-PO' + $('#fKode').value)), tanggal: $('#fTgl').value,
            items: rows.filter((r) => r.id).map((r) => ({ id_barang: r.id, jumlah: desimal(r.jumlah), harga: angka(r.harga), lokasi: r.lokasi, kedaluwarsa: r.exp })),
            metode: $('#fMetode').value, dibayar: angka($('#fBayar').value), jatuh_tempo: $('#fTempo').value, catatan: $('#fCatatan').value,
            konfirmasi: $('#fKonfirm').checked, update_harga: $('#fUpdateHarga').checked,
        };
        try {
            const res = await fetch(URL_SIMPAN, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', [CSRF.nama]: CSRF.nilai }, body: JSON.stringify(payload) });
            let j; try { j = await res.json(); } catch (e) { throw new Error('Sesi habis. Muat ulang halaman lalu coba lagi.'); }
            if (j.token) CSRF.nilai = j.token;
            if (!j.ok) throw new Error(j.pesan || 'Pembelian gagal disimpan.');
            location.reload();
        } catch (err) { $('#pesan').textContent = err.message; $('#pesan').hidden = false; menyimpan = false; hitung(); }
    });

    // ---------- Event umum ----------
    $('#cari').addEventListener('input', (e) => { F.q = e.target.value; F.hal = 1; renderTabel(); });
    $('#fSumber').addEventListener('change', (e) => { F.sumber = e.target.value; F.hal = 1; renderTabel(); });
    $('#fLokasi').addEventListener('change', (e) => { F.lok = e.target.value; F.hal = 1; renderTabel(); });
    $('#fTanggal').addEventListener('change', (e) => { F.tgl = e.target.value; F.hal = 1; renderTabel(); });
    $('#tabs').addEventListener('click', (e) => { const b = e.target.closest('button[data-tab]'); if (!b) return; F.tab = b.dataset.tab; F.hal = 1; document.querySelectorAll('#tabs button').forEach((x) => x.classList.toggle('on', x === b)); renderTabel(); });
    $('#nomor').addEventListener('click', (e) => { const b = e.target.closest('button[data-hal]'); if (!b || b.disabled) return; F.hal = Number(b.dataset.hal); renderTabel(); });
    $('#btnMuat').addEventListener('click', () => location.reload());
    document.addEventListener('click', (e) => {
        const c = e.target.closest('[data-cetak]'); if (c) { window.open(URL_BUKTI + c.dataset.cetak + '?cetak=1', '_blank'); return; }
        const l = e.target.closest('[data-lihat]'); if (l) { F.sel = Number(l.dataset.lihat); renderTabel(); renderDetail(); $('#detail').scrollIntoView({ behavior: 'smooth' }); return; }
        const tr = e.target.closest('#isiTabel tr[data-id]'); if (tr) { F.sel = Number(tr.dataset.id); renderTabel(); renderDetail(); }
    });
    $('#btnRiwayat').addEventListener('click', () => $('#daftar').scrollIntoView({ behavior: 'smooth' }));
    $('#btnSop').addEventListener('click', () => $('#sop').scrollIntoView({ behavior: 'smooth' }));
    $('#btnBaru').addEventListener('click', () => { $('#formBaru').scrollIntoView({ behavior: 'smooth' }); $('#fFaktur').focus({ preventScroll: true }); });
    if (!$('#toast').hidden) setTimeout(() => { $('#toast').hidden = true; }, 5000);

    renderTabel(); renderDetail(); resetForm(); aturSumber();
})();
</script>

<?= $this->endSection() ?>