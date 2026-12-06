<?php
$barangJson = json_encode($barang, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/kasir.css') ?>">

<div class="kasir-wrap">
    <div class="ks-kepala">
        <div>
            <h1>Penjualan</h1>
            <p>Catat transaksi penjualan langsung kepada pelanggan di toko secara cepat, akurat, dan otomatis memotong stok rak toko.</p>
        </div>
        <div class="ks-grup">
            <a class="ks-btn putih" href="<?= base_url('karyawan/penjualan/terakhir') ?>">Lihat Struk Terakhir</a>
            <button type="button" class="ks-btn kuning" id="btnBaru">+ Transaksi Baru (F4)</button>
        </div>
    </div>

    <div class="ks-grid">
        <section>
            <div class="ks-cari">
                <input type="search" id="cari" placeholder="Ketik nama barang atau scan barcode" autocomplete="off">
                <kbd>F2</kbd>
                <button type="button" class="ks-btn ungu" id="btnCariCepat">Cari Cepat</button>
            </div>

            <div class="ks-chips" id="chips">
                <button type="button" class="on" data-kat="0">Semua Kategori (<?= count($barang) ?>)</button>
                <?php foreach ($kategori as $k): ?>
                    <button type="button" data-kat="<?= (int) $k['id_kategori'] ?>"><?= esc($k['nama_kategori']) ?> (<?= (int) $k['jumlah'] ?>)</button>
                <?php endforeach; ?>
            </div>

            <div class="ks-info">
                <span>Hanya memotong stok rak toko. Barang stok kosong otomatis dinonaktifkan.</span>
                <span class="ks-live">Pembaruan Real-Time: Aktif</span>
            </div>

            <div class="ks-produk" id="grid"></div>
        </section>

        <aside class="ks-kanan">
            <div class="ks-kepala-kanan">
                <div>
                    <h3>Keranjang Belanja</h3><small id="ringkas">0 Item (0 Jenis Barang)</small>
                </div>
                <button type="button" class="ks-link" id="btnKosong">Kosongkan</button>
            </div>

            <div class="ks-label">TIPE PELANGGAN:</div>
            <div class="ks-seg">
                <button type="button" id="tipeUmum" class="on">Umum / Anonim</button>
                <button type="button" id="tipeMember">Member / Langganan</button>
            </div>
            <div id="boxMember" hidden>
                <input type="search" id="cariPel" class="ks-input" placeholder="Cari nama, kode, atau no HP pelanggan" autocomplete="off">
                <div class="ks-hasil" id="hasilPel" hidden></div>
                <div class="ks-kartu" id="kartuPel" hidden></div>
            </div>

            <div id="daftar"></div>

            <div class="ks-total">
                <div class="r"><span id="lblSub">Subtotal (0 Item)</span><b id="subtotal">Rp0</b></div>
                <div class="r pudar"><span>Diskon Grosir / Kupon</span><span>Rp0</span></div>
                <div class="besar">
                    <div><small>TOTAL TAGIHAN</small><small class="pudar">Sudah termasuk PPN jika berlaku</small></div><strong id="total">Rp0</strong>
                </div>
            </div>

            <div class="ks-label">METODE PEMBAYARAN</div>
            <div class="ks-metode" id="metode">
                <button type="button" class="on" data-m="Tunai">Tunai</button>
                <button type="button" data-m="QRIS">QRIS</button>
                <?php if ($izinUtang): ?><button type="button" data-m="Utang">Kasbon/Utang</button><?php endif; ?>
            </div>

            <div class="ks-bayar" id="panelTunai">
                <label for="bayar">NOMINAL UANG DITERIMA (RP)</label>
                <input type="text" id="bayar" class="ks-input" inputmode="numeric" placeholder="0" autocomplete="off">
                <div class="ks-cepat" id="cepat"></div>
                <div class="ks-kembali" id="hasilBayar"><span>Kembalian Pelanggan:</span><b>Rp0</b></div>
            </div>
            <div class="ks-bayar" id="panelQris" hidden>
                <p>Minta pelanggan scan QRIS toko, lalu pastikan uangnya sudah masuk sebelum menyimpan.</p>
                <label class="cek"><input type="checkbox" id="qrisOk"> Pembayaran QRIS sudah diterima</label>
            </div>
            <div class="ks-bayar" id="panelUtang" hidden>
                <p id="infoUtang">Pilih pelanggan member untuk mencatat utang.</p>
                <label for="tempo">JATUH TEMPO</label>
                <input type="date" id="tempo" class="ks-input">
            </div>

            <div class="ks-err" id="pesan" hidden></div>

            <button type="button" class="ks-btn ungu penuh" id="btnCetak">Simpan &amp; Cetak Struk (F9)</button>
            <div class="ks-dua">
                <button type="button" class="ks-btn kuning" id="btnSimpan">Simpan Transaksi Saja</button>
                <button type="button" class="ks-btn merah" id="btnBatal">Batal Transaksi</button>
            </div>
        </aside>
    </div>
</div>
<div class="ks-toast" id="toast" hidden></div>

<script>
    (function() {
        'use strict';
        const BARANG = <?= $barangJson ?>;
        const URL_PEL = '<?= base_url('karyawan/penjualan/pelanggan') ?>';
        const URL_SIMPAN = '<?= base_url('karyawan/penjualan/simpan') ?>';
        const BASE_IMG = '<?= base_url('assets/images/produk') ?>/';
        const BASE_UPLOAD = '<?= base_url('uploads/produk') ?>/';

        // Fungsi untuk membentuk alamat gambar produk.
        // Mendukung foto upload baru dan foto lama.
        function urlGambar(gambar) {
            let path = String(gambar ?? '').trim();

            if (!path) {
                return '';
            }

            // Mengubah garis miring Windows menjadi garis miring URL.
            path = path.replace(/\\/g, '/');

            // Foto baru dari public/uploads/produk/.
            const penandaUpload = 'uploads/produk/';
            const posisiUpload = path.toLowerCase().lastIndexOf(penandaUpload);

            if (posisiUpload !== -1) {
                path = path.substring(posisiUpload + penandaUpload.length);
                return BASE_UPLOAD + path.split('/').map(encodeURIComponent).join('/');
            }

            // Jika controller mengirim nama file upload saja.
            if (!path.includes('/') && /\.(jpe?g|png|webp|gif)$/i.test(path)) {
                return BASE_UPLOAD + encodeURIComponent(path);
            }

            // Foto lama dari assets/images/produk/.
            const penanda = 'assets/images/produk/';
            const posisi = path.toLowerCase().lastIndexOf(penanda);

            if (posisi !== -1) {
                path = path.substring(posisi + penanda.length);
            }

            // Menghilangkan awalan folder produk jika ada.
            if (path.toLowerCase().startsWith('produk/')) {
                path = path.substring(7);
            }

            // Menghilangkan garis miring di awal.
            path = path.replace(/^\/+/, '');

            // Jika database hanya menyimpan nama file foto lama.
            if (!path.includes('/')) {
                path = 'part 2/' + path;
            }

            // Mengamankan nama file yang mengandung spasi.
            const bagian = path.split('/').map(encodeURIComponent);

            return BASE_IMG + bagian.join('/');
        }
        const CSRF = {
            nama: '<?= csrf_header() ?>',
            nilai: '<?= csrf_hash() ?>'
        };

        const $ = (s) => document.querySelector(s);
        const rp = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
        const fmt = (n) => Number(n).toLocaleString('id-ID', {
            maximumFractionDigits: 3
        });
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const angka = (s) => Number(String(s).replace(/[^\d]/g, '')) || 0;
        const naik = (n, k) => Math.ceil(n / k) * k;
        const byId = new Map(BARANG.map((b) => [b.id_barang, b]));
        const cart = new Map();
        let kat = 0,
            kata = '',
            metode = 'Tunai',
            member = null,
            hasil = [],
            menyimpan = false;

        // ---------- Daftar barang ----------
        function kartu(b) {
            const habis = b.stok <= 0;
            const tipis = !habis && b.stok_minimum > 0 && b.stok <= b.stok_minimum;
            const foto = b.gambar ?
                `
        <img
            src="${urlGambar(b.gambar)}"
            alt="${esc(b.nama_barang)}"
            loading="lazy"
            onerror="
                this.style.display='none';
                this.nextElementSibling.style.display='grid';
            "
        >

        <span style="display:none">
            ${esc(b.nama_barang.charAt(0))}
        </span>
    ` :
                `
        <span>
            ${esc(b.nama_barang.charAt(0))}
        </span>
    `;
            const status = habis ? '<i class="tag merah">HABIS DI RAK</i>' :
                `<small class="stok ${tipis ? 'tipis' : 'aman'}">${tipis ? 'Stok Menipis' : 'Stok Rak'}: ${fmt(b.stok)} ${esc(b.singkatan)}</small>`;
            return `<div class="pc ${habis ? 'habis' : ''}">
            <div class="pc-atas"><div class="pc-foto">${foto}</div>
              <div class="pc-info"><div class="pc-meta"><i class="tag">${esc(b.nama_kategori)}</i><small>${esc(b.kode_barang)}</small></div>
                <b>${esc(b.nama_barang)}</b><small>Satuan: ${esc(b.nama_satuan)}</small>${status}</div></div>
            <div class="pc-harga"><div><small>Harga Jual</small><strong>${rp(b.harga_jual)}</strong></div>
              <button type="button" data-add="${b.id_barang}" ${habis ? 'disabled' : ''}>${habis ? 'Habis di Rak' : '+ Tambah'}</button></div></div>`;
        }

        function renderGrid() {
            const kw = kata.trim().toLowerCase();
            const list = BARANG.filter((b) => (!kat || b.id_kategori === kat) &&
                (!kw || b.nama_barang.toLowerCase().includes(kw) || b.kode_barang.toLowerCase().includes(kw)));
            $('#grid').innerHTML = list.length ? list.map(kartu).join('') : '<div class="kosong">Barang tidak ditemukan.</div>';
        }

        // ---------- Keranjang ----------
        const langkah = (b) => (b.bisa_desimal ? 0.5 : 1);
        const total = () => [...cart].reduce((s, [id, j]) => s + Math.round(j * byId.get(id).harga_jual), 0);
        const jumlahItem = () => [...cart.values()].reduce((s, j) => s + j, 0);

        function setJumlah(id, jml) {
            const b = byId.get(id);
            jml = b.bisa_desimal ? Math.round(jml * 1000) / 1000 : Math.round(jml);
            if (jml > b.stok) {
                jml = b.stok;
                toast('Stok rak ' + esc(b.nama_barang) + ' hanya ' + fmt(b.stok) + ' ' + esc(b.singkatan) + '.');
            }
            if (jml <= 0) cart.delete(id);
            else cart.set(id, jml);
            renderCart();
        }

        function renderCart() {
            const rows = [...cart].map(([id, jml]) => {
                const b = byId.get(id);
                return `<div class="ci" data-id="${id}">
                <div><b>${esc(b.nama_barang)}</b><small>${rp(b.harga_jual)} × ${fmt(jml)} ${esc(b.singkatan)}</small></div>
                <div class="step"><button type="button" data-aksi="kurang">−</button><input value="${jml}" inputmode="decimal" data-aksi="ketik" aria-label="Jumlah"><button type="button" data-aksi="tambah">+</button></div>
                <div class="cs"><b>${rp(Math.round(jml * b.harga_jual))}</b><button type="button" class="x" data-aksi="hapus" aria-label="Hapus">×</button></div></div>`;
            });
            $('#daftar').innerHTML = rows.length ? rows.join('') : '<div class="kosong">Keranjang kosong. Klik “+ Tambah” pada barang.</div>';
            $('#ringkas').textContent = fmt(jumlahItem()) + ' Item (' + cart.size + ' Jenis Barang)';
            $('#lblSub').textContent = 'Subtotal (' + fmt(jumlahItem()) + ' Item)';
            $('#subtotal').textContent = rp(total());
            $('#total').textContent = rp(total());
            updateBayar();
        }

        // ---------- Pembayaran ----------
        function updateBayar() {
            const t = total();
            $('#panelTunai').hidden = metode !== 'Tunai';
            $('#panelQris').hidden = metode !== 'QRIS';
            $('#panelUtang').hidden = metode !== 'Utang';
            document.querySelectorAll('#metode button').forEach((x) => x.classList.toggle('on', x.dataset.m === metode));

            let bisa = cart.size > 0;
            if (metode === 'Tunai') {
                const saran = [...new Set([naik(t, 10000), naik(t, 50000), naik(t, 100000)])].filter((n) => n > t && t > 0).slice(0, 3);
                $('#cepat').innerHTML = (t > 0 ? '<button type="button" data-uang="' + t + '">Uang Pas (' + rp(t) + ')</button>' : '') +
                    saran.map((n) => '<button type="button" data-uang="' + n + '">' + rp(n) + '</button>').join('');
                const sel = angka($('#bayar').value) - t;
                $('#hasilBayar').className = 'ks-kembali' + (sel < 0 ? ' kurang' : '');
                $('#hasilBayar').innerHTML = '<span>' + (sel < 0 ? 'Kurang:' : 'Kembalian Pelanggan:') + '</span><b>' + rp(Math.abs(sel)) + '</b>';
                if (sel < 0) bisa = false;
            } else if (metode === 'QRIS') {
                if (!$('#qrisOk').checked) bisa = false;
            } else {
                if (!member) {
                    bisa = false;
                    $('#infoUtang').textContent = 'Pilih pelanggan member untuk mencatat utang.';
                } else if (t > member.tersedia) {
                    bisa = false;
                    $('#infoUtang').innerHTML = '<b class="merah-t">Melebihi plafon utang.</b> Sisa plafon ' + rp(member.tersedia) + '.';
                } else {
                    $('#infoUtang').textContent = 'Sisa plafon ' + rp(member.tersedia) + ' (aman untuk kasbon).';
                }
                if (!$('#tempo').value) bisa = false;
            }
            $('#btnCetak').disabled = !bisa || menyimpan;
            $('#btnSimpan').disabled = !bisa || menyimpan;
        }

        // ---------- Pelanggan member ----------
        function kartuPel() {
            const box = $('#kartuPel');
            if (!member) {
                box.hidden = true;
                return;
            }
            const pakai = member.batas > 0 ? Math.min(100, Math.round(member.terpakai / member.batas * 100)) : 100;
            box.hidden = false;
            box.innerHTML = '<div class="nm"><b>' + esc(member.nama_pelanggan) + '</b><i class="tag kuning">Langganan Tetap</i></div>' +
                '<small>' + esc(member.no_hp || '-') + (member.alamat ? ' • ' + esc(member.alamat) : '') + '</small>' +
                '<small>Limit Utang Tersedia: <b>' + rp(member.tersedia) + '</b> / ' + rp(member.batas) + '</small>' +
                '<div class="bar"><i style="width:' + pakai + '%"></i></div>' +
                '<small>Terpakai: ' + rp(member.terpakai) + ' • Sisa Plafon: ' + rp(member.tersedia) + '</small>';
        }

        function setTipe(m) {
            $('#tipeUmum').classList.toggle('on', !m);
            $('#tipeMember').classList.toggle('on', m);
            $('#boxMember').hidden = !m;
            if (!m) {
                member = null;
                kartuPel();
                if (metode === 'Utang') metode = 'Tunai';
            }
            updateBayar();
        }
        let timer;
        $('#cariPel').addEventListener('input', (e) => {
            clearTimeout(timer);
            const v = e.target.value.trim();
            timer = setTimeout(async () => {
                if (!v) {
                    $('#hasilPel').hidden = true;
                    return;
                }
                try {
                    hasil = (await (await fetch(URL_PEL + '?q=' + encodeURIComponent(v), {
                        headers: {
                            Accept: 'application/json'
                        }
                    })).json()).data || [];
                } catch (err) {
                    hasil = [];
                }
                $('#hasilPel').innerHTML = hasil.length ?
                    hasil.map((p, i) => '<button type="button" data-i="' + i + '"><b>' + esc(p.nama_pelanggan) + '</b><small>' + esc(p.no_hp || '-') + ' • sisa plafon ' + rp(p.tersedia) + '</small></button>').join('') :
                    '<div class="kosong">Pelanggan tidak ditemukan.</div>';
                $('#hasilPel').hidden = false;
            }, 250);
        });
        $('#hasilPel').addEventListener('click', (e) => {
            const b = e.target.closest('button[data-i]');
            if (!b) return;
            member = hasil[Number(b.dataset.i)];
            $('#hasilPel').hidden = true;
            $('#cariPel').value = '';
            kartuPel();
            updateBayar();
        });

        // ---------- Simpan ----------
        async function simpan(cetak) {
            if (menyimpan || cart.size === 0) return;
            menyimpan = true;
            updateBayar();
            $('#pesan').hidden = true;
            const payload = {
                items: [...cart].map(([id, jumlah]) => ({
                    id_barang: id,
                    jumlah
                })),
                metode,
                id_pelanggan: member ? member.id_pelanggan : null,
                jumlah_bayar: metode === 'Tunai' ? angka($('#bayar').value) : 0,
                jatuh_tempo: $('#tempo').value,
            };
            try {
                const res = await fetch(URL_SIMPAN, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        [CSRF.nama]: CSRF.nilai
                    },
                    body: JSON.stringify(payload),
                });
                let data;
                try {
                    data = await res.json();
                } catch (e) {
                    throw new Error('Sesi habis. Muat ulang halaman lalu coba lagi.');
                }
                if (data.token) CSRF.nilai = data.token;
                if (!data.ok) throw new Error(data.pesan || 'Transaksi gagal disimpan.');
                cart.forEach((jml, id) => {
                    const b = byId.get(id);
                    b.stok = Math.max(0, b.stok - jml);
                });
                if (cetak) {
                    window.location.href = data.nota_url + '?cetak=1';
                    return;
                }
                reset();
                toast('Transaksi ' + esc(data.no_nota) + ' tersimpan. <a href="' + data.nota_url + '">Lihat struk</a>');
            } catch (err) {
                $('#pesan').textContent = err.message;
                $('#pesan').hidden = false;
            } finally {
                menyimpan = false;
                updateBayar();
            }
        }

        function reset() {
            cart.clear();
            member = null;
            metode = 'Tunai';
            $('#bayar').value = '';
            $('#qrisOk').checked = false;
            $('#pesan').hidden = true;
            kartuPel();
            setTipe(false);
            renderGrid();
            renderCart();
        }
        const konfirmasiBaru = () => {
            if (cart.size === 0 || confirm('Kosongkan keranjang dan mulai transaksi baru?')) reset();
        };
        let tt;

        function toast(html) {
            const t = $('#toast');
            t.innerHTML = html;
            t.hidden = false;
            clearTimeout(tt);
            tt = setTimeout(() => {
                t.hidden = true;
            }, 5000);
        }

        // ---------- Event ----------
        $('#cari').addEventListener('input', (e) => {
            kata = e.target.value;
            renderGrid();
        });
        $('#btnCariCepat').addEventListener('click', () => $('#cari').focus());
        $('#chips').addEventListener('click', (e) => {
            const b = e.target.closest('button[data-kat]');
            if (!b) return;
            kat = Number(b.dataset.kat);
            document.querySelectorAll('#chips button').forEach((x) => x.classList.toggle('on', x === b));
            renderGrid();
        });
        $('#grid').addEventListener('click', (e) => {
            const b = e.target.closest('[data-add]');
            if (!b) return;
            const id = Number(b.dataset.add);
            setJumlah(id, (cart.get(id) || 0) + 1);
        });
        $('#daftar').addEventListener('click', (e) => {
            const b = e.target.closest('button[data-aksi]');
            if (!b) return;
            const id = Number(b.closest('.ci').dataset.id),
                brg = byId.get(id),
                now = cart.get(id);
            if (b.dataset.aksi === 'tambah') setJumlah(id, now + langkah(brg));
            if (b.dataset.aksi === 'kurang') setJumlah(id, now - langkah(brg));
            if (b.dataset.aksi === 'hapus') {
                cart.delete(id);
                renderCart();
            }
        });
        $('#daftar').addEventListener('change', (e) => {
            if (e.target.dataset.aksi !== 'ketik') return;
            setJumlah(Number(e.target.closest('.ci').dataset.id), parseFloat(String(e.target.value).replace(',', '.')) || 0);
        });
        $('#metode').addEventListener('click', (e) => {
            const b = e.target.closest('button[data-m]');
            if (!b) return;
            metode = b.dataset.m;
            if (metode === 'Utang' && !member) setTipe(true);
            updateBayar();
        });
        $('#cepat').addEventListener('click', (e) => {
            const b = e.target.closest('[data-uang]');
            if (!b) return;
            $('#bayar').value = Number(b.dataset.uang).toLocaleString('id-ID');
            updateBayar();
        });
        $('#bayar').addEventListener('input', (e) => {
            const n = angka(e.target.value);
            e.target.value = n ? n.toLocaleString('id-ID') : '';
            updateBayar();
        });
        $('#qrisOk').addEventListener('change', updateBayar);
        $('#tempo').addEventListener('change', updateBayar);
        $('#tipeUmum').addEventListener('click', () => setTipe(false));
        $('#tipeMember').addEventListener('click', () => setTipe(true));
        $('#btnKosong').addEventListener('click', () => {
            if (cart.size && confirm('Kosongkan keranjang?')) {
                cart.clear();
                renderCart();
            }
        });
        $('#btnBatal').addEventListener('click', () => {
            if (cart.size === 0 || confirm('Batalkan transaksi ini?')) reset();
        });
        $('#btnBaru').addEventListener('click', konfirmasiBaru);
        $('#btnCetak').addEventListener('click', () => simpan(true));
        $('#btnSimpan').addEventListener('click', () => simpan(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F2') {
                e.preventDefault();
                $('#cari').focus();
            }
            if (e.key === 'F4') {
                e.preventDefault();
                konfirmasiBaru();
            }
            if (e.key === 'F9') {
                e.preventDefault();
                if (!$('#btnCetak').disabled) simpan(true);
            }
        });

        // Jatuh tempo bawaan 3 hari (pelanggan biasanya melunasi dalam 2-3 hari)
        const d = new Date();
        d.setDate(d.getDate() + 3);
        $('#tempo').value = d.toISOString().slice(0, 10);
        $('#tempo').min = new Date().toISOString().slice(0, 10);

        renderGrid();
        renderCart();
    })();
</script>

<?= $this->endSection() ?>