<?php
$dataJson = json_encode(
    ['barang' => $barang, 'riwayat' => $riwayat, 'izin' => $izinKelola],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
?>
<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/persediaan.css?v=20261129-sop-panel2') ?>">

<div class="psd-wrap">
    <div class="ps-kepala">
        <div>
            <h1>Persediaan Barang</h1>
            <p>Pantau ketersediaan barang di toko dan gudang untuk memastikan kebutuhan operasional Grosir Bu Dewi tetap terpenuhi.</p>
        </div>
        <div class="ps-grup">
            <button type="button" class="ps-btn krem" id="btnRiwayat">Riwayat Perubahan</button>
            <button type="button" class="ps-btn krem" id="btnPeriksa">Periksa Stok Fisik</button>
            <button type="button" class="ps-btn kuning" id="btnCatat">+ Catat Penyesuaian Stok</button>
        </div>
    </div>

    <div class="ps-stat" id="stat"></div>

    <div class="ps-dua">
        <section class="ps-kartu" id="panelToko"></section>
        <section class="ps-kartu" id="panelGudang"></section>
    </div>

    <section class="ps-kritis" id="kritis" hidden></section>

    <div class="ps-filter">
        <input type="search" id="cari" placeholder="Cari nama barang (Beras, Minyak, Gula...) atau kode SKU" autocomplete="off">
        <select id="fKategori" aria-label="Filter kategori">
            <option value="">Semua Kategori</option>
        </select>
        <select id="fLokasi">
            <option value="">Semua Lokasi</option>
            <option value="toko">Display Toko</option>
            <option value="gudang">Gudang Utama</option>
        </select>
        <select id="fStatus">
            <option value="">Semua Status Stok</option>
            <option value="aman">Aman</option>
            <option value="menipis">Menipis</option>
            <option value="habis">Habis / Kosong</option>
            <option value="perlu">Perlu Penanganan</option>
        </select>
        <button type="button" class="ps-btn krem ikon" id="btnMuat" title="Muat ulang" aria-label="Muat ulang">&#8635;</button>
    </div>
    <div class="ps-baris-info">
        <div class="ps-chips" id="chips"></div>
        <small id="infoTampil"></small>
    </div>

    <div class="ps-tabel-area">
        <section class="ps-kartu ps-tabel-kartu">
            <div class="ps-tabel-kepala">
                <b>&bull; Daftar Stok Produk Grosir</b>
                <span><button type="button" class="ps-ikon" id="btnUnduh" title="Unduh CSV" aria-label="Unduh CSV">&#8681;</button><button type="button" class="ps-ikon" id="btnCetak" title="Cetak" aria-label="Cetak">&#9113;</button></span>
            </div>
            <div class="ps-scroll">
                <table class="ps-tabel">
                    <thead><tr><th>NO.</th><th>PRODUK</th><th>KATEGORI</th><th>SATUAN</th><th class="kol-toko">STOK TOKO</th><th class="kol-gudang">STOK GUDANG</th><th>MIN</th><th>STATUS</th><th>AKSI</th></tr></thead>
                    <tbody id="isiTabel"></tbody>
                </table>
            </div>
            <div class="ps-halaman"><small id="infoHalaman"></small><div id="nomor"></div></div>
        </section>

        <aside>
            <section class="ps-kartu ps-detail" id="detail"></section>
            <section class="ps-sop">
                <b>&#9432; Ketentuan SOP Stok Kasir</b>
                <p>Jika barang di display kasir bersisa mendekati batas minimum, petugas kasir wajib mengajukan pemindahan stok dari gudang menggunakan formulir mutasi internal sebelum jam istirahat.</p>
            </section>
        </aside>
    </div>

    <section class="ps-kartu ps-riwayat" id="riwayat">
        <div class="ps-riwayat-kepala">
            <div><h3>Riwayat Perubahan &amp; Mutasi Stok Terkini</h3><small>Log audit setiap pergerakan barang kasir, kulakan gudang, dan penyesuaian staf.</small></div>
            <div class="ps-grup">
                <input type="date" id="rwTanggal" aria-label="Filter tanggal">
                <select id="rwJenis"><option value="">Semua Jenis Aktivitas</option></select>
                <button type="button" class="ps-btn krem ikon" id="rwReset" title="Reset filter" aria-label="Reset filter">&#8635;</button>
            </div>
        </div>
        <div class="ps-scroll">
            <table class="ps-tabel ps-tabel-rw">
                <thead><tr><th>WAKTU &amp; TANGGAL</th><th>SKU &amp; BARANG</th><th>JENIS TRANSAKSI / AKTIVITAS</th><th>LOKASI</th><th>PERUBAHAN</th><th>SEBELUM</th><th>SESUDAH</th><th>PETUGAS PENANGGUNG JAWAB</th></tr></thead>
                <tbody id="isiRiwayat"></tbody>
            </table>
        </div>
        <div class="ps-halaman"><small id="infoRiwayat"></small><button type="button" class="ps-link" id="btnUnduhRw">Unduh Laporan Audit (.CSV)</button></div>
    </section>

    <section class="ps-kartu ps-form" id="formAdj">
        <h3>Formulir Catat Penyesuaian Stok Barang</h3>
        <small>Digunakan untuk koreksi opname fisik, retur pemasok, atau selisih hitung. Barang rusak atau kedaluwarsa dicatat di menu Barang Rusak.</small>
        <?php if (! $izinKelola): ?>
            <div class="ps-peringatan">Akun kamu belum punya izin kelola barang, jadi formulir ini tidak bisa disimpan. Minta Pemilik memberi izin.</div>
        <?php endif; ?>
        <div class="ps-form-grid">
            <label>Pilih Produk (SKU)<select id="adjBarang"></select></label>
            <fieldset>
                <legend>Lokasi Persediaan Target</legend>
                <label class="opsi on"><input type="radio" name="adjLok" value="Toko" checked> Display Toko (Rak)</label>
                <label class="opsi"><input type="radio" name="adjLok" value="Gudang"> Gudang Belakang</label>
            </fieldset>
            <fieldset>
                <legend>Arah Penyesuaian</legend>
                <label class="opsi"><input type="radio" name="adjArah" value="tambah"> + Penambahan</label>
                <label class="opsi on kurang"><input type="radio" name="adjArah" value="kurang" checked> &minus; Pengurangan</label>
            </fieldset>
            <label>Jumlah Perubahan Satuan (<span id="adjLabelSatuan">-</span>)
                <span class="ps-bungkus"><input type="text" id="adjJml" inputmode="decimal" placeholder="0" autocomplete="off"><em id="adjSatuan"></em></span>
            </label>
            <label>Alasan / Dasar Penyesuaian
                <select id="adjAlasan"><?php foreach ($alasan as $a): ?><option><?= esc($a) ?></option><?php endforeach; ?></select>
            </label>
            <label>Keterangan / Memo Staf<input type="text" id="adjMemo" maxlength="150" placeholder="Contoh: koreksi setelah hitung fisik rak kasir shift pagi." autocomplete="off"></label>
        </div>
        <div class="ps-err" id="adjErr" hidden></div>
        <div class="ps-hitung">
            <div><small>KALKULASI OTOMATIS SISTEM</small><div id="adjHitung">Pilih produk dan isi jumlah.</div></div>
            <div class="ps-grup">
                <button type="button" class="ps-btn krem" id="adjBatal">Batal</button>
                <button type="button" class="ps-btn ungu" id="adjSimpan"<?= $izinKelola ? '' : ' disabled' ?>>Simpan Penyesuaian Stok</button>
            </div>
        </div>
    </section>
</div>

<dialog class="ps-dialog" id="dlgPindah">
    <h3>Pindahkan Stok</h3>
    <p id="pindNama"></p>
    <label>Arah pemindahan
        <select id="pindArah"><option value="ke_toko">Gudang &rarr; Display Toko</option><option value="ke_gudang">Display Toko &rarr; Gudang</option></select>
    </label>
    <label>Jumlah <span class="ps-bungkus"><input type="text" id="pindJml" inputmode="decimal" autocomplete="off"><em id="pindSatuan"></em></span></label>
    <small id="pindInfo"></small>
    <label>Catatan (opsional)<input type="text" id="pindCatatan" maxlength="200" autocomplete="off"></label>
    <div class="ps-err" id="pindErr" hidden></div>
    <div class="ps-grup ujung">
        <button type="button" class="ps-btn krem" id="pindBatal">Batal</button>
        <button type="button" class="ps-btn ungu" id="pindKirim">Pindahkan</button>
    </div>
</dialog>

<div class="ps-toast" id="toast" <?= $flash ? '' : 'hidden' ?>><?= esc((string) $flash) ?></div>

<script>
(function () {
    'use strict';
    const D = <?= $dataJson ?>;
    const BARANG = D.barang, RIWAYAT = D.riwayat;
    const URL_PINDAH = '<?= base_url('karyawan/persediaan/pindah') ?>';
    const URL_ADJ = '<?= base_url('karyawan/persediaan/penyesuaian') ?>';
    const URL_BELI = '<?= base_url('karyawan/pembelian') ?>';
    const IMG_ROOT = '<?= rtrim(base_url('assets/images/produk'), '/') ?>/';
    const IMG_PART2 = '<?= base_url('assets/images/produk/part 2') ?>/';

    // Alias nama produk ke nama file yang terlihat pada folder part 2.
    // Nilai barang tetap diambil dari database. Alias hanya menentukan file gambar.
    const PETA_GAMBAR = [
        [/^aqua\s*besar/i, 'AQUA BESAR.webp'],
        [/^aqua\s*sedang/i, 'AQUA SEDANG.webp'],
        [/^bawang\s*merah/i, 'BAWANG MERAH.webp'],
        [/^beras/i, 'BERAS.jpg'],
        [/^better/i, 'BETTER.webp'],
        [/^cabe\s*hijau/i, 'CABE HIJAU.webp'],
        [/^cabe\s*merah/i, 'CABE MERAH.webp'],
        [/^cabe\s*rawit/i, 'CABE RAWIT.webp'],
        [/^downy/i, 'DOWNY.webp'],
        [/^floridina/i, 'FLORIDINA.webp'],
        [/^garam/i, 'GARAM.jpg'],
        [/^good\s*day/i, 'GOOD DAY.webp'],
        [/^gula/i, 'GULA.jpg'],
        [/^hello\s*panda/i, 'HELLO PANDA.webp']
    ];

    function encodePathProduk(path) {
        return String(path).split('/').map((bagian) => encodeURIComponent(bagian)).join('/');
    }

    function daftarSumberGambar(barang) {
        const kandidat = [];
        const tambah = (url) => {
            if (url && !kandidat.includes(url)) kandidat.push(url);
        };

        // Ambil nilai gambar dari beberapa nama kolom yang mungkin dipakai query controller.
        const nilaiGambar =
            barang.gambar ??
            barang.foto ??
            barang.foto_barang ??
            barang.gambar_barang ??
            barang.foto_produk ??
            barang.image ??
            barang.image_url ??
            '';

        let pathDb = String(nilaiGambar).trim().replace(/\\/g, '/');

        if (pathDb) {
            if (/^(https?:)?\/\//i.test(pathDb) || /^(data:|blob:)/i.test(pathDb)) {
                tambah(pathDb);
            } else {
                pathDb = pathDb.replace(/^\.\/+/, '').replace(/^\/+/, '');

                if (/^assets\//i.test(pathDb)) {
                    tambah('<?= rtrim(base_url(), '/') ?>/' + encodePathProduk(pathDb));
                } else if (/^produk\//i.test(pathDb)) {
                    tambah('<?= base_url('assets/images') ?>/' + encodePathProduk(pathDb));
                } else if (/^images\//i.test(pathDb)) {
                    tambah('<?= base_url('assets') ?>/' + encodePathProduk(pathDb));
                } else if (/^part\s*2\//i.test(pathDb)) {
                    tambah(IMG_ROOT + encodePathProduk(pathDb));
                } else {
                    // Nama file yang disimpan database dianggap berada di folder part 2.
                    tambah(IMG_PART2 + encodePathProduk(pathDb));
                    // Coba juga folder produk utama jika struktur database lama memakai lokasi itu.
                    tambah(IMG_ROOT + encodePathProduk(pathDb));
                }
            }
        }

        const nama = String(barang.nama_barang ?? '').trim();
        const alias = PETA_GAMBAR.find(([pola]) => pola.test(nama));

        if (alias) {
            tambah(IMG_PART2 + encodeURIComponent(alias[1]));
        }

        // Fallback nama produk otomatis, untuk file yang namanya mengikuti nama barang.
        // Mencoba ekstensi yang memang umum dipakai pada folder gambar produk.
        if (nama) {
            const namaFile = nama.toUpperCase().replace(/[\\\\/:*?""<>|]/g, ' ').replace(/\s+/g, ' ').trim();
            ['.webp', '.jpg', '.jpeg', '.png'].forEach((ext) => {
                tambah(IMG_PART2 + encodeURIComponent(namaFile + ext));
            });
        }

        return kandidat;
    }

    function pasangFallbackGambar() {
        document.querySelectorAll('#isiTabel img[data-fallbacks]').forEach((img) => {
            let kandidat = [];
            try {
                kandidat = JSON.parse(img.dataset.fallbacks || '[]');
            } catch (e) {
                kandidat = [];
            }

            img.addEventListener('error', function cobaSumberBerikutnya() {
                if (kandidat.length) {
                    this.src = kandidat.shift();
                    return;
                }

                this.removeEventListener('error', cobaSumberBerikutnya);
                this.style.display = 'none';
                this.parentElement.textContent = this.dataset.huruf || '?';
            });
        });
    }
    const CSRF = { nama: '<?= csrf_header() ?>', nilai: '<?= csrf_hash() ?>' };
    const PER = 8;

    const $ = (s) => document.querySelector(s);
    const $$ = (s) => [...document.querySelectorAll(s)];
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 3 });
    const rp = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const pad = (n) => String(n).padStart(2, '0');
    const BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const tgl = (s) => (s ? new Date(String(s).replace(' ', 'T')) : null);
    const fTgl = (s) => { const d = tgl(s); return d && !isNaN(d) ? d.getDate() + ' ' + BLN[d.getMonth()] + ' ' + d.getFullYear() + ', ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) : '-'; };
    const lalu = (s) => {
        const d = tgl(s); if (!d || isNaN(d)) return '-';
        const m = Math.max(0, Math.round((Date.now() - d.getTime()) / 60000));
        return m < 1 ? 'baru saja' : m < 60 ? m + ' menit lalu' : m < 1440 ? Math.floor(m / 60) + ' jam lalu' : Math.floor(m / 1440) + ' hari lalu';
    };
    const awal = (s) => String(s || '?').trim().split(/\s+/).slice(0, 2).map((x) => x[0].toUpperCase()).join('');

    // Normalisasi tipe data dari PostgreSQL. Nilai tetap berasal dari database.
    BARANG.forEach((b) => {
        b.id_barang = Number(b.id_barang);
        b.id_kategori = Number(b.id_kategori);
        b.toko = Number(b.toko) || 0;
        b.gudang = Number(b.gudang) || 0;
        b.stok_minimum = Number(b.stok_minimum) || 0;
        b.harga_jual = Number(b.harga_jual) || 0;
        b.masuk = Number(b.masuk) || 0;
        b.keluar = Number(b.keluar) || 0;
        b.bisa_desimal = b.bisa_desimal === true || b.bisa_desimal === 1 || b.bisa_desimal === '1' || b.bisa_desimal === 't';
    });

    RIWAYAT.forEach((r) => {
        r.delta = Number(r.delta) || 0;
        r.sebelum = Number(r.sebelum) || 0;
        r.sesudah = Number(r.sesudah) || 0;
    });

    const byId = new Map(BARANG.map((b) => [Number(b.id_barang), b]));

    // ---------- Status stok ----------
    function status(b) {
        const t = b.toko, g = b.gudang, m = b.stok_minimum;
        if (t <= 0) return g > 0 ? 'habis' : 'kosong';
        if (m > 0 && t + g <= m) return 'global';
        if (m > 0 && t <= m) return 'rak';
        return 'aman';
    }
    const LABEL = { habis: 'Habis di Toko', kosong: 'Kosong Total', global: 'Menipis Global', rak: 'Menipis di Rak', aman: 'Aman' };
    const URUT = { kosong: 0, habis: 1, global: 2, rak: 3, aman: 4 };
    BARANG.forEach((b) => { b.st = status(b); });
    const kritis = BARANG.filter((b) => b.st !== 'aman').sort((a, b) => URUT[a.st] - URUT[b.st] || a.nama_barang.localeCompare(b.nama_barang));
    const butuh = (b) => {
        const n = b.stok_minimum - b.toko;
        let q = Math.min(b.gudang, n > 0 ? n : (b.stok_minimum > 0 ? b.stok_minimum : b.gudang));
        q = b.bisa_desimal ? Math.round(q * 1000) / 1000 : Math.floor(q);
        return q;
    };

    // ---------- Kartu ringkasan ----------
    function renderStat() {
        const n = BARANG.length || 1;
        const sTotal = BARANG.reduce((s, b) => s + b.toko, 0), gTotal = BARANG.reduce((s, b) => s + b.gudang, 0);
        const aman = BARANG.filter((b) => b.st === 'aman').length;
        const menipis = BARANG.filter((b) => b.st === 'rak' || b.st === 'global').length;
        const habis = BARANG.filter((b) => b.st === 'habis' || b.st === 'kosong').length;
        const sum = (sTotal + gTotal) || 1;
        const k = [
            ['TOTAL JENIS PRODUK', '▦', BARANG.length, 'SKU', 'Jenis produk aktif terdaftar', 'ungu', 100],
            ['TOTAL STOK TOKO', '▤', fmt(sTotal), 'Unit', 'Display rak & etalase kasir', 'zaitun', sTotal / sum * 100],
            ['TOTAL STOK GUDANG', '⌂', fmt(gTotal), 'Unit', 'Stok cadangan palet belakang', 'gelap', gTotal / sum * 100],
            ['STOK AMAN', '✓', aman, 'SKU', 'Di atas batas minimum order', 'hijau', aman / n * 100],
            ['STOK MENIPIS', '▲', menipis, 'SKU', 'Perlu dipindah / kulakan', 'oranye', menipis / n * 100],
            ['STOK HABIS', '✕', habis, 'SKU', '0 unit di display toko', 'merah', habis / n * 100],
        ];
        $('#stat').innerHTML = k.map((x) => `<div class="ps-kartu st-${x[5]}"><div class="st-atas"><small>${x[0]}</small><i>${x[1]}</i></div>
            <div class="st-nilai"><strong>${x[2]}</strong> <span>${x[3]}</span></div><small>${x[4]}</small><div class="bar"><u style="width:${Math.min(100, x[6]).toFixed(0)}%"></u></div></div>`).join('');
    }

    // ---------- Panel Toko dan Gudang ----------
    function renderPanel() {
        const skuT = BARANG.filter((b) => b.toko > 0).length, qT = BARANG.reduce((s, b) => s + b.toko, 0);
        const tipisT = BARANG.filter((b) => b.toko > 0 && b.stok_minimum > 0 && b.toko <= b.stok_minimum).length;
        const kosT = BARANG.filter((b) => b.toko <= 0).length;
        const skuG = BARANG.filter((b) => b.gudang > 0).length, qG = BARANG.reduce((s, b) => s + b.gudang, 0);
        const tipisG = BARANG.filter((b) => b.gudang > 0 && b.stok_minimum > 0 && b.gudang <= b.stok_minimum).length;
        const kosG = BARANG.filter((b) => b.gudang <= 0).length;
        const sinkron = BARANG.map((b) => b.sinkron).filter(Boolean).sort().pop();
        const mini = (a, v, u, c) => `<div class="mini ${c}"><small>${a}</small><b>${v}</b> <span>${u}</span></div>`;
        $('#panelToko').innerHTML = `<div class="pn-kepala"><div class="pn-judul"><i class="kuning">▤</i><div><h3>Persediaan Display Toko</h3><small>Rak kasir, rak gondola depan, &amp; etalase</small></div></div><span class="pil kuning">Prioritas Layanan Kasir</span></div>
            <div class="pn-grid">${mini('Total SKU di Rak', skuT, 'SKU', '')}${mini('Total Kuantitas', fmt(qT), 'Unit', '')}${mini('Menipis di Rak', tipisT, 'Produk', 'kuning')}${mini('Kosong di Rak', kosT, 'Produk', 'merah')}</div>
            <div class="pn-catatan"><span>Stok toko dialokasikan langsung untuk transaksi POS kasir walk-in.</span><b>Update Real-time</b></div>
            <div class="pn-kaki"><small>Terakhir disinkronkan: ${lalu(sinkron)}</small><button type="button" class="ps-btn krem" data-fl="toko">Filter Stok Toko Saja →</button></div>`;
        $('#panelGudang').innerHTML = `<div class="pn-kepala"><div class="pn-judul"><i class="ungu">⌂</i><div><h3>Persediaan Gudang Utama</h3><small>Palet susun belakang &amp; ruang kering cadangan</small></div></div><span class="pil ungu">Sumber Suplai &amp; Restock</span></div>
            <div class="pn-grid">${mini('Total SKU Gudang', skuG, 'SKU', '')}${mini('Total Kuantitas', fmt(qG), 'Unit', '')}${mini('Menipis Cadangan', tipisG, 'Produk', 'kuning')}${mini('Kosong Total', kosG, 'Produk', 'merah')}</div>
            <div class="pn-catatan"><span>Dikelola terpisah untuk akurasi audit opname dan pemesanan kulakan.</span></div>
            <div class="pn-kaki"><small>Lokasi: gudang belakang</small><button type="button" class="ps-btn krem" data-fl="gudang">Filter Stok Gudang Saja →</button></div>`;
    }

    // ---------- Penanganan segera ----------
    function renderKritis() {
        const box = $('#kritis');
        if (!kritis.length) { box.hidden = true; return; }
        box.hidden = false;
        const kartu = kritis.slice(0, 4).map((b) => {
            const lencana = { kosong: ['Kritis Total', 'm-merah'], habis: ['Habis di Toko', 'm-pink'], global: ['Menipis Global', 'm-kuning'], rak: ['Sisa ' + fmt(b.toko) + ' di Rak', 'm-kuning'] }[b.st];
            const q = butuh(b);
            let aksi;
            if (b.gudang > 0 && (b.st === 'habis' || b.st === 'rak') && q > 0) aksi = `<button type="button" class="ak kuning" data-pindah="${b.id_barang}" data-qty="${q}">⇄ Pindahkan ${fmt(q)} ${esc(b.singkatan)} ke Rak</button>`;
            else if (b.st === 'kosong') aksi = `<a class="ak merah" href="${URL_BELI}">! Pesan Mendesak</a>`;
            else aksi = `<a class="ak krem" href="${URL_BELI}">Ajukan Kulakan Baru</a>`;
            return `<div class="kr-kartu"><div class="kr-atas"><small>${esc(b.kode_barang)}</small><span class="lencana ${lencana[1]}">${lencana[0]}</span></div>
                <b>${esc(b.nama_barang)}</b><div class="kr-stok"><span>Toko: <em class="${b.toko <= 0 ? 'm' : 'o'}">${fmt(b.toko)} ${esc(b.singkatan)}</em></span><span>Gudang: <em class="${b.gudang > 0 ? 'h' : 'm'}">${fmt(b.gudang)} ${esc(b.singkatan)}</em></span></div>${aksi}</div>`;
        }).join('');
        box.innerHTML = `<div class="kr-kepala"><div><b>${kritis.length} Produk Membutuhkan Penanganan Segera</b> <span class="pil kuning">Prioritas Shift Pagi</span><br><small>Barang kosong di rak kasir namun masih ada stok cadangan di gudang belakang yang siap dipindahkan.</small></div>
            <button type="button" class="ps-link" id="lihatKritis">Lihat Semua ${kritis.length} Item Kritis ↗</button></div><div class="kr-grid">${kartu}</div>`;
    }

    // ---------- Filter dan tabel ----------
    const F = { q: '', kat: 0, lok: '', st: '', hal: 1, sel: BARANG.length ? BARANG[0].id_barang : 0 };

    // Opsi kategori dibuat dari kategori barang yang benar benar dikirim controller.
    const kategoriUnik = new Map();
    BARANG.forEach((b) => {
        if (b.id_kategori && b.nama_kategori) {
            kategoriUnik.set(Number(b.id_kategori), String(b.nama_kategori));
        }
    });
    $('#fKategori').innerHTML += [...kategoriUnik.entries()]
        .sort((a, b) => a[1].localeCompare(b[1], 'id'))
        .map(([id, nama]) => `<option value="${id}">${esc(nama)}</option>`)
        .join('');
    const sesuai = (b) => {
        const kw = F.q.trim().toLowerCase();
        if (kw && !(b.nama_barang.toLowerCase().includes(kw) || b.kode_barang.toLowerCase().includes(kw))) return false;
        if (F.kat && Number(b.id_kategori) !== Number(F.kat)) return false;
        if (F.lok === 'toko' && b.toko <= 0) return false;
        if (F.lok === 'gudang' && b.gudang <= 0) return false;
        if (F.st === 'aman' && b.st !== 'aman') return false;
        if (F.st === 'menipis' && !(b.st === 'rak' || b.st === 'global')) return false;
        if (F.st === 'habis' && !(b.st === 'habis' || b.st === 'kosong')) return false;
        if (F.st === 'perlu' && b.st === 'aman') return false;
        return true;
    };
    const IKON = {
        mata: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>',
        tukar: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3l4 4-4 4M21 7H7M7 21l-4-4 4-4M3 17h14"/></svg>',
    };
    function renderChips() {
        const hit = new Map();
        BARANG.forEach((b) => hit.set(b.id_kategori, { nama: b.nama_kategori, n: (hit.get(b.id_kategori)?.n || 0) + 1 }));
        const daftar = [...hit.entries()].sort((a, b) => b[1].n - a[1].n);
        $('#chips').innerHTML = '<small>Kategori Populer:</small><button type="button" data-kat="0" class="' + (F.kat === 0 ? 'on' : '') + '">Semua (' + BARANG.length + ')</button>'
            + daftar.map(([id, v]) => `<button type="button" data-kat="${id}" class="${F.kat === id ? 'on' : ''}">${esc(v.nama)} (${v.n})</button>`).join('');
    }
    function renderTabel() {
        const list = BARANG.filter(sesuai);
        const hal = Math.max(1, Math.ceil(list.length / PER));
        if (F.hal > hal) F.hal = hal;
        const mulai = (F.hal - 1) * PER, tampil = list.slice(mulai, mulai + PER);
        $('#isiTabel').innerHTML = tampil.length ? tampil.map((b, i) => {
            const sumberGambar = daftarSumberGambar(b);
            const hurufAwal = esc(String(b.nama_barang ?? '?').charAt(0));
            const foto = sumberGambar.length
                ? `<img src="${esc(sumberGambar[0])}"
                    data-fallbacks="${esc(JSON.stringify(sumberGambar.slice(1)))}"
                    data-huruf="${hurufAwal}"
                    alt="${esc(b.nama_barang)}"
                    loading="lazy">`
                : `<span>${hurufAwal}</span>`;
            return `<tr class="${Number(b.id_barang) === Number(F.sel) ? 'terpilih' : ''}" data-id="${b.id_barang}"><td class="no">${mulai + i + 1}</td>
                <td><div class="prod"><div class="foto">${foto}</div><div><b>${esc(b.nama_barang)}</b><small>SKU: ${esc(b.kode_barang)}</small></div></div></td>
                <td><i class="tag">${esc(b.nama_kategori)}</i></td><td>${esc(b.nama_satuan)}</td>
                <td class="kol-toko"><b class="${b.toko <= b.stok_minimum ? 'o' : ''}">${fmt(b.toko)}</b></td><td class="kol-gudang"><b>${fmt(b.gudang)}</b></td>
                <td class="min">${fmt(b.stok_minimum)}</td><td><span class="lencana s-${b.st}">${LABEL[b.st]}</span></td>
                <td class="aksi"><button type="button" class="ps-ikon" data-lihat="${b.id_barang}" title="Lihat detail" aria-label="Lihat detail">${IKON.mata}</button><button type="button" class="ps-ikon" data-pindah="${b.id_barang}" title="Pindah stok" aria-label="Pindah stok">${IKON.tukar}</button></td></tr>`;
        }).join('') : '<tr><td colspan="9" class="kosong">Barang tidak ditemukan.</td></tr>';
        pasangFallbackGambar();
        $('#infoTampil').textContent = 'Menampilkan ' + list.length + ' dari ' + BARANG.length + ' SKU terdata';
        $('#infoHalaman').innerHTML = list.length ? 'Menampilkan <b>' + (mulai + 1) + ' - ' + (mulai + tampil.length) + '</b> dari <b>' + list.length + '</b> Produk | Halaman ' + F.hal + ' dari ' + hal : 'Tidak ada data';
        const nomor = [];
        for (let p = 1; p <= hal; p++) if (p === 1 || p === hal || Math.abs(p - F.hal) <= 1) nomor.push(p);
        let h = '<button type="button" data-hal="' + (F.hal - 1) + '"' + (F.hal === 1 ? ' disabled' : '') + '>Sebelumnya</button>';
        nomor.forEach((p, i) => { if (i && p - nomor[i - 1] > 1) h += '<span>…</span>'; h += '<button type="button" data-hal="' + p + '" class="' + (p === F.hal ? 'on' : '') + '">' + p + '</button>'; });
        h += '<button type="button" data-hal="' + (F.hal + 1) + '"' + (F.hal === hal ? ' disabled' : '') + '>Selanjutnya</button>';
        $('#nomor').innerHTML = h;
    }
    function renderDetail() {
        const b = byId.get(F.sel), box = $('#detail');
        if (!b) { box.innerHTML = '<div class="kosong">Pilih barang untuk melihat detail.</div>'; return; }
        const tot = (b.toko + b.gudang) || 1;
        const awalHari = b.toko + b.gudang - b.masuk + b.keluar;
        box.innerHTML = `<i class="tag">${esc(b.nama_kategori)}</i><h3>${esc(b.nama_barang)}</h3><small>KODE SKU: ${esc(b.kode_barang)}</small>
            <div class="dt-harga"><div><small>Harga Jual / Satuan</small><b>${rp(b.harga_jual)}</b> <span>/ ${esc(b.nama_satuan)}</span></div><div><small>Batas Minimum</small><b class="o">${fmt(b.stok_minimum)} ${esc(b.singkatan)}</b></div></div>
            <small class="judul">SEBARAN LOKASI FISIK</small>
            <div class="dt-lok"><span>Display Toko (Rak Kasir)</span><b class="o">${fmt(b.toko)} ${esc(b.singkatan)}</b></div><div class="bar kuning"><u style="width:${(b.toko / tot * 100).toFixed(0)}%"></u></div>
            <div class="dt-lok"><span>Gudang Utama (Palet Belakang)</span><b>${fmt(b.gudang)} ${esc(b.singkatan)}</b></div><div class="bar ungu"><u style="width:${(b.gudang / tot * 100).toFixed(0)}%"></u></div>
            <div class="dt-siklus"><small>SIKLUS MUTASI HARI INI</small><div><span>Stok Awal<b>${fmt(awalHari)}</b></span><span class="h">Masuk<b>+${fmt(b.masuk)}</b></span><span class="m">Keluar<b>-${fmt(b.keluar)}</b></span><span>Sisa<b>${fmt(b.toko + b.gudang)}</b></span></div>
              <small>Terakhir bergerak: ${fTgl(b.terakhir)}</small></div>
            <button type="button" class="ps-btn kuning penuh" id="dtAdj">Buat Penyesuaian SKU Ini</button>
            <button type="button" class="ps-btn krem penuh" id="dtLog">Lihat Log Mutasi Lengkap</button>`;
    }

    // ---------- Riwayat ----------
    const RW = { tgl: '', jenis: '', sku: '' };
    function renderRiwayat() {
        const list = RIWAYAT.filter((r) => (!RW.tgl || String(r.created_at).slice(0, 10) === RW.tgl) && (!RW.jenis || r.jenis_mutasi === RW.jenis) && (!RW.sku || r.kode_barang === RW.sku));
        const tampil = list.slice(0, 10);
        const warna = (j) => (j === 'Penjualan' ? 'kuning' : j.startsWith('Pemindahan') ? 'ungu' : j.startsWith('Penyesuaian') || j === 'Barang Rusak' || j === 'Kedaluwarsa' ? 'merah' : 'hijau');
        $('#isiRiwayat').innerHTML = tampil.length ? tampil.map((r) => `<tr><td class="waktu">${fTgl(r.created_at)}</td>
            <td><small class="sku">${esc(r.kode_barang)}</small><b>${esc(r.nama_barang)}</b></td>
            <td><span class="jenis ${warna(r.jenis_mutasi)}">${esc(r.jenis_mutasi)}</span></td>
            <td>${r.lokasi === 'Toko' ? 'Display Toko' : 'Gudang Utama'}</td>
            <td class="${r.delta < 0 ? 'm' : 'h'}"><b>${r.delta < 0 ? '-' : '+'}${fmt(Math.abs(r.delta))} ${esc(r.singkatan)}</b></td>
            <td class="min">${fmt(r.sebelum)}</td><td><b>${fmt(r.sesudah)}</b></td>
            <td><span class="pet"><i>${esc(awal(r.petugas))}</i>${esc(r.petugas || '-')}</span></td></tr>`).join('')
            : '<tr><td colspan="8" class="kosong">Belum ada riwayat mutasi untuk filter ini.</td></tr>';
        $('#infoRiwayat').textContent = 'Menampilkan ' + tampil.length + ' dari ' + list.length + ' aktivitas mutasi terakhir' + (RW.sku ? ' (SKU ' + RW.sku + ')' : '');
    }
    [...new Set(RIWAYAT.map((r) => r.jenis_mutasi))].forEach((j) => { const o = document.createElement('option'); o.textContent = j; o.value = j; $('#rwJenis').appendChild(o); });

    // ---------- Unduh CSV ----------
    function unduh(nama, baris) {
        const csv = baris.map((r) => r.map((c) => '"' + String(c ?? '').replace(/"/g, '""') + '"').join(',')).join('\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }));
        a.download = nama; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(a.href);
    }

    // ---------- Toast ----------
    let tt;
    function toast(t) { const el = $('#toast'); el.textContent = t; el.hidden = false; clearTimeout(tt); tt = setTimeout(() => { el.hidden = true; }, 5000); }
    if (!$('#toast').hidden) tt = setTimeout(() => { $('#toast').hidden = true; }, 5000);

    // ---------- Kirim ke server ----------
    async function kirim(url, data) {
        const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', [CSRF.nama]: CSRF.nilai }, body: JSON.stringify(data) });
        let j;
        try { j = await res.json(); } catch (e) { throw new Error('Sesi habis. Muat ulang halaman lalu coba lagi.'); }
        if (j.token) CSRF.nilai = j.token;
        if (!j.ok) throw new Error(j.pesan || 'Gagal menyimpan.');
        return j;
    }
    const angka = (s) => parseFloat(String(s || '').replace(',', '.')) || 0;

    // ---------- Dialog pindah ----------
    let pindId = 0;
    function infoPindah() {
        const b = byId.get(pindId); if (!b) return;
        const ke = $('#pindArah').value === 'ke_toko';
        $('#pindInfo').textContent = 'Tersedia di ' + (ke ? 'Gudang: ' + fmt(b.gudang) : 'Toko: ' + fmt(b.toko)) + ' ' + b.singkatan;
    }
    function bukaPindah(id, qty) {
        const b = byId.get(id); if (!b) return;
        pindId = id;
        $('#pindNama').textContent = b.kode_barang + ' • ' + b.nama_barang;
        $('#pindArah').value = 'ke_toko';
        $('#pindJml').value = qty ? String(qty).replace('.', ',') : '';
        $('#pindSatuan').textContent = b.singkatan;
        $('#pindCatatan').value = ''; $('#pindErr').hidden = true;
        infoPindah();
        $('#dlgPindah').showModal();
    }
    $('#pindArah').addEventListener('change', infoPindah);
    $('#pindBatal').addEventListener('click', () => $('#dlgPindah').close());
    $('#pindKirim').addEventListener('click', async () => {
        const t = $('#pindKirim'); t.disabled = true; $('#pindErr').hidden = true;
        try {
            await kirim(URL_PINDAH, { id_barang: pindId, arah: $('#pindArah').value, jumlah: angka($('#pindJml').value), catatan: $('#pindCatatan').value });
            location.reload();
        } catch (e) { $('#pindErr').textContent = e.message; $('#pindErr').hidden = false; t.disabled = false; }
    });

    // ---------- Formulir penyesuaian ----------
    $('#adjBarang').innerHTML = BARANG.map((b) => `<option value="${b.id_barang}">${esc(b.kode_barang)} - ${esc(b.nama_barang)}</option>`).join('');
    function hitungAdj() {
        const b = byId.get(Number($('#adjBarang').value));
        $$('.opsi').forEach((l) => l.classList.toggle('on', l.querySelector('input').checked));
        if (!b) { $('#adjHitung').textContent = 'Pilih produk dan isi jumlah.'; return; }
        $('#adjLabelSatuan').textContent = b.nama_satuan; $('#adjSatuan').textContent = b.singkatan.toUpperCase();
        const lok = $('input[name=adjLok]:checked').value, arah = $('input[name=adjArah]:checked').value;
        const sebelum = lok === 'Toko' ? b.toko : b.gudang, jml = angka($('#adjJml').value);
        const delta = arah === 'tambah' ? jml : -jml, akhir = sebelum + delta;
        $('#adjHitung').innerHTML = 'Stok Sebelum: <b>' + fmt(sebelum) + ' ' + esc(b.singkatan) + '</b> → <span class="' + (delta < 0 ? 'm' : 'h') + '">' + (delta < 0 ? '-' : '+') + fmt(Math.abs(delta)) + ' ' + esc(b.singkatan) + '</span> → Stok Akhir Baru: <b class="' + (akhir < 0 ? 'm' : '') + '">' + fmt(akhir) + ' ' + esc(b.singkatan) + '</b>';
    }
    ['#adjBarang', '#adjJml', '#adjAlasan'].forEach((s) => $(s).addEventListener('input', hitungAdj));
    $$('input[name=adjLok], input[name=adjArah]').forEach((r) => r.addEventListener('change', hitungAdj));
    function aturAdj(id) { if (id) $('#adjBarang').value = String(id); hitungAdj(); $('#formAdj').scrollIntoView({ behavior: 'smooth', block: 'start' }); $('#adjJml').focus({ preventScroll: true }); }
    $('#adjBatal').addEventListener('click', () => { $('#adjJml').value = ''; $('#adjMemo').value = ''; $('#adjErr').hidden = true; hitungAdj(); });
    $('#adjSimpan').addEventListener('click', async () => {
        const t = $('#adjSimpan'); t.disabled = true; $('#adjErr').hidden = true;
        try {
            await kirim(URL_ADJ, { id_barang: Number($('#adjBarang').value), lokasi: $('input[name=adjLok]:checked').value, arah: $('input[name=adjArah]:checked').value, jumlah: angka($('#adjJml').value), alasan: $('#adjAlasan').value, memo: $('#adjMemo').value });
            location.reload();
        } catch (e) { $('#adjErr').textContent = e.message; $('#adjErr').hidden = false; t.disabled = !D.izin; }
    });

    // ---------- Event ----------
    $('#cari').addEventListener('input', (e) => { F.q = e.target.value; F.hal = 1; renderTabel(); });
    $('#fKategori').addEventListener('change', (e) => {
        F.kat = Number(e.target.value) || 0;
        F.hal = 1;
        renderChips();
        renderTabel();
    });
    $('#fLokasi').addEventListener('change', (e) => { F.lok = e.target.value; F.hal = 1; renderTabel(); });
    $('#fStatus').addEventListener('change', (e) => { F.st = e.target.value; F.hal = 1; renderTabel(); });
    $('#btnMuat').addEventListener('click', () => location.reload());
    $('#chips').addEventListener('click', (e) => { const b = e.target.closest('button[data-kat]'); if (!b) return; F.kat = Number(b.dataset.kat); $('#fKategori').value = F.kat ? String(F.kat) : ''; F.hal = 1; renderChips(); renderTabel(); });
    $('#nomor').addEventListener('click', (e) => { const b = e.target.closest('button[data-hal]'); if (!b || b.disabled) return; F.hal = Number(b.dataset.hal); renderTabel(); });
    $('#isiTabel').addEventListener('click', (e) => {
        const p = e.target.closest('[data-pindah]'); if (p) { bukaPindah(Number(p.dataset.pindah), 0); return; }
        const tr = e.target.closest('tr[data-id]'); if (!tr) return;
        F.sel = Number(tr.dataset.id); renderTabel(); renderDetail();
    });
    document.addEventListener('click', (e) => {
        const f = e.target.closest('[data-fl]');
        if (f) { F.lok = f.dataset.fl; $('#fLokasi').value = F.lok; F.hal = 1; renderTabel(); $('.ps-filter').scrollIntoView({ behavior: 'smooth' }); return; }
        const k = e.target.closest('#kritis [data-pindah]'); if (k) bukaPindah(Number(k.dataset.pindah), Number(k.dataset.qty));
        if (e.target.closest('#lihatKritis')) { F.st = 'perlu'; $('#fStatus').value = 'perlu'; F.hal = 1; renderTabel(); $('.ps-filter').scrollIntoView({ behavior: 'smooth' }); }
        if (e.target.closest('#dtAdj')) aturAdj(F.sel);
        if (e.target.closest('#dtLog')) { const b = byId.get(F.sel); RW.sku = b ? b.kode_barang : ''; renderRiwayat(); $('#riwayat').scrollIntoView({ behavior: 'smooth' }); }
    });
    $('#btnRiwayat').addEventListener('click', () => { RW.sku = ''; renderRiwayat(); $('#riwayat').scrollIntoView({ behavior: 'smooth' }); });
    $('#btnPeriksa').addEventListener('click', () => { $('#adjAlasan').value = 'Koreksi selisih stok opname fisik'; aturAdj(F.sel); });
    $('#btnCatat').addEventListener('click', () => aturAdj(F.sel));
    $('#rwTanggal').addEventListener('change', (e) => { RW.tgl = e.target.value; renderRiwayat(); });
    $('#rwJenis').addEventListener('change', (e) => { RW.jenis = e.target.value; renderRiwayat(); });
    $('#rwReset').addEventListener('click', () => { RW.tgl = ''; RW.jenis = ''; RW.sku = ''; $('#rwTanggal').value = ''; $('#rwJenis').value = ''; renderRiwayat(); });
    $('#btnCetak').addEventListener('click', () => window.print());
    $('#btnUnduh').addEventListener('click', () => unduh('stok-' + new Date().toISOString().slice(0, 10) + '.csv',
        [['Kode', 'Barang', 'Kategori', 'Satuan', 'Stok Toko', 'Stok Gudang', 'Minimum', 'Status']].concat(BARANG.filter(sesuai).map((b) => [b.kode_barang, b.nama_barang, b.nama_kategori, b.nama_satuan, b.toko, b.gudang, b.stok_minimum, LABEL[b.st]]))));
    $('#btnUnduhRw').addEventListener('click', () => unduh('mutasi-stok-' + new Date().toISOString().slice(0, 10) + '.csv',
        [['Waktu', 'Kode', 'Barang', 'Jenis', 'Lokasi', 'Perubahan', 'Sebelum', 'Sesudah', 'Petugas', 'Keterangan']].concat(RIWAYAT.map((r) => [r.created_at, r.kode_barang, r.nama_barang, r.jenis_mutasi, r.lokasi, r.delta, r.sebelum, r.sesudah, r.petugas, r.keterangan]))));

    renderStat(); renderPanel(); renderKritis(); renderChips(); renderTabel(); renderDetail(); renderRiwayat(); hitungAdj();
})();
</script>

<?= $this->endSection() ?>
