<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
/**
 * HALAMAN PEMBAYARAN QRIS DAN UNGGAH BUKTI
 * Lokasi: app/Views/pelanggan/pembayaran/index.php
 *
 * Data dari Pelanggan\Pembayaran::halaman:
 *   $pesanan, $pembayaran, $items, $toko, $sisaDetik
 */
$pesanan = $pesanan ?? [];
$pembayaran = $pembayaran ?? [];
$items = $items ?? [];
$toko = $toko ?? [];
$sisaDetik = (int) ($sisaDetik ?? 0);

$rp = static fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$kode = (string) ($pesanan['kode_pesanan'] ?? '-');
$total = (float) ($pesanan['total_pesanan'] ?? 0);
$metode = strtolower((string) ($pesanan['metode_pembayaran'] ?? 'qris'));

// Status dari tabel pembayaran_pesanan dan tabel pesanan.
$stBayar = strtolower((string) ($pembayaran['status_pembayaran'] ?? ''));
$stBayarPesanan = strtolower((string) ($pesanan['status_pembayaran'] ?? ''));
$stPesanan = strtolower((string) ($pesanan['status_pesanan'] ?? ''));

$tunai = $metode === 'tunai';
$lunas = $stBayar === 'lunas' || $stBayarPesanan === 'lunas';
$batal = $stBayar === 'kedaluwarsa' || $stPesanan === 'dibatalkan';
$verifikasi = $stBayar === 'menunggu_verifikasi';
$ditolak = $stBayar === 'ditolak';
$menunggu = $stBayar === 'menunggu_pembayaran';
$bisaUnggah = $menunggu || $ditolak;

// Gambar QRIS toko.
$qrisImg = is_file(FCPATH . 'assets/images/QRIS.jpg')
    ? base_url('assets/images/QRIS.jpg') . '?v=' . filemtime(FCPATH . 'assets/images/QRIS.jpg')
    : base_url('assets/images/qris/' . (($toko['qris_gambar'] ?? '') ?: 'qris.png'));

$urlPesananSaya = base_url('pelanggan/pesanan?lihat=' . rawurlencode($kode));
?>
<link rel="stylesheet" href="<?= base_url('assets/css/pembayaran.css') ?>">
<style>
.pay-sim{max-width:1080px;margin:28px auto;padding:0 18px;color:#2b216e}
.pay-card{background:#fff;border:1px solid #eee4dc;border-radius:22px;padding:26px;margin-bottom:18px;box-shadow:0 8px 28px rgba(40,25,70,.05)}
.pay-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(280px,.8fr);gap:20px}
.pay-qr{max-width:320px;width:100%;display:block;margin:16px auto;border-radius:12px}
.pay-timer{font-size:42px;font-weight:800;letter-spacing:2px;text-align:center;color:#23734b;margin:12px 0}
.pay-timer.is-danger{color:#dc2626}
.pay-progress{height:9px;border-radius:99px;background:#e9e7ef;overflow:hidden}
.pay-progress span{height:100%;display:block;width:100%;background:#24965e;transition:width .3s linear}
.pay-progress.is-danger span{background:#dc2626}
.pay-btn{display:block;width:100%;border:0;border-radius:12px;padding:15px;background:#302174;color:#fff;font-weight:700;font-size:15px;cursor:pointer;text-align:center;text-decoration:none}
.pay-btn:disabled{opacity:.55;cursor:not-allowed}
.pay-muted{color:#716b7c;line-height:1.6}
.pay-alert{padding:14px 16px;border-radius:12px;background:#fff4d7;color:#79520a;margin:14px 0}
.pay-alert.danger{background:#fee2e2;color:#991b1b}
.pay-alert.ok{background:#dcfce7;color:#166534}
.pay-alert.info{background:#e0ecff;color:#1e3a8a}
.pay-drop{display:block;border:2px dashed #c9bfe8;border-radius:14px;padding:20px 14px;text-align:center;cursor:pointer;background:#faf8ff;margin:12px 0;transition:border-color .2s,background .2s}
.pay-drop:hover,.pay-drop:focus-within{border-color:#302174;background:#f3efff}
.pay-drop input{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden}
.pay-drop b{display:block;margin-bottom:4px}
.pay-preview{display:none;margin:10px 0;text-align:center}
.pay-preview img{max-width:100%;max-height:240px;border-radius:12px;border:1px solid #eee4dc}
.pay-preview small{display:block;margin-top:6px;color:#716b7c}
@media(max-width:760px){.pay-grid{grid-template-columns:1fr}.pay-card{padding:19px}.pay-timer{font-size:36px}}
</style>

<main class="pay-sim">
    <!-- Breadcrumb -->
    <nav class="pay-muted" style="margin-bottom:18px">
        <a href="<?= base_url('pelanggan/dashboard') ?>">Beranda</a> /
        <a href="<?= base_url('pelanggan/pesanan') ?>">Pesanan Saya</a> /
        <b>Pembayaran</b>
    </nav>

    <!-- Pesan sukses atau gagal dari controller -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="pay-alert ok"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="pay-alert danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif ?>

    <section class="pay-card">
        <h1 style="margin:0 0 8px"><?= $tunai ? 'Pembayaran Tunai' : 'Pembayaran QRIS' ?></h1>
        <p class="pay-muted">Pesanan <b>#<?= esc($kode) ?></b></p>

        <div class="pay-grid">
            <!-- KOLOM KIRI: QRIS -->
            <div>
                <?php if ($tunai): ?>
                    <div class="pay-alert info">
                        Pesanan ini dibayar tunai di kasir saat mengambil barang. Tidak perlu mengunggah bukti.
                    </div>
                <?php else: ?>
                    <h3>QRIS Grosir Bu Dewi</h3>
                    <img class="pay-qr" src="<?= esc($qrisImg, 'attr') ?>" alt="QRIS Grosir Bu Dewi">
                    <p class="pay-muted" style="text-align:center">
                        Scan kode QRIS, bayar sesuai total, lalu unggah tangkapan layar bukti pembayaran.
                    </p>
                <?php endif ?>
            </div>

            <!-- KOLOM KANAN: total, status, dan form unggah -->
            <div>
                <div class="pay-alert">
                    <b>Total pembayaran</b>
                    <div style="font-size:30px;font-weight:800;margin-top:5px"><?= $rp($total) ?></div>
                </div>

                <?php if ($tunai): ?>
                    <a class="pay-btn" href="<?= esc($urlPesananSaya, 'attr') ?>">Lihat Pesanan Saya</a>

                <?php elseif ($lunas): ?>
                    <div class="pay-alert ok"><b>Pembayaran terverifikasi.</b><br>Terima kasih, pesanan Anda sedang diproses.</div>
                    <a class="pay-btn" href="<?= esc($urlPesananSaya, 'attr') ?>">Lihat Pesanan</a>

                <?php elseif ($batal): ?>
                    <div class="pay-alert danger"><b>Waktu pembayaran telah habis.</b><br>Pesanan ini dibatalkan dan tidak dapat dilanjutkan.</div>
                    <a class="pay-btn" href="<?= base_url('pelanggan/keranjang') ?>">Kembali ke Keranjang</a>

                <?php elseif ($verifikasi): ?>
                    <div class="pay-alert info">
                        <b>Bukti pembayaran sudah terkirim.</b><br>
                        Kasir sedang memeriksa. Anda akan menerima pemberitahuan setelah pembayaran disetujui.
                    </div>
                    <a class="pay-btn" href="<?= esc($urlPesananSaya, 'attr') ?>">Lihat Pesanan Saya</a>

                <?php elseif ($bisaUnggah): ?>
                    <?php if ($ditolak): ?>
                        <div class="pay-alert danger">
                            <b>Bukti pembayaran ditolak.</b><br>
                            <?= esc($pembayaran['alasan_penolakan'] ?? 'Silakan unggah bukti yang lebih jelas.') ?>
                        </div>
                    <?php else: ?>
                        <p class="pay-muted" style="text-align:center;margin-bottom:4px">Sisa waktu unggah bukti</p>
                        <div id="payTimer" class="pay-timer">--:--</div>
                        <div id="payProgress" class="pay-progress"><span id="payProgressBar"></span></div>
                    <?php endif ?>

                    <!-- FORM UNGGAH BUKTI PEMBAYARAN -->
                    <form id="payForm" method="post" enctype="multipart/form-data"
                          action="<?= base_url('pelanggan/pembayaran/unggah/' . rawurlencode($kode)) ?>">
                        <?= csrf_field() ?>

                        <label class="pay-drop" for="payFile">
                            <input type="file" id="payFile" name="bukti_pembayaran"
                                   accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                            <b>Pilih file bukti pembayaran</b>
                            <span class="pay-muted">Format JPG atau PNG, maksimal 5 MB</span>
                        </label>

                        <div id="payPreview" class="pay-preview">
                            <img id="payPreviewImg" alt="Pratinjau bukti pembayaran">
                            <small id="payPreviewInfo"></small>
                        </div>

                        <p id="payError" class="pay-alert danger" style="display:none"></p>

                        <button id="payBtn" class="pay-btn" type="submit" disabled>Kirim Bukti Pembayaran</button>
                    </form>

                <?php else: ?>
                    <div class="pay-alert">Status pembayaran: <b><?= esc($stBayar ?: 'belum tersedia') ?></b></div>
                    <a class="pay-btn" href="<?= base_url('pelanggan/pesanan') ?>">Kembali ke Pesanan Saya</a>
                <?php endif ?>
            </div>
        </div>
    </section>

    <!-- RINCIAN PESANAN -->
    <section class="pay-card">
        <h3>Rincian Pesanan</h3>
        <?php foreach ($items as $it): ?>
            <div style="display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #eee">
                <span><?= esc($it['nama_barang'] ?? '-') ?> × <?= esc($it['qty'] ?? 0) ?> <?= esc($it['satuan'] ?? '') ?></span>
                <b><?= $rp($it['subtotal'] ?? 0) ?></b>
            </div>
        <?php endforeach ?>
        <p class="pay-muted" style="margin-bottom:0">Status pesanan: <b><?= esc($pesanan['status_pesanan'] ?? '-') ?></b></p>
    </section>
</main>

<?php if ($bisaUnggah): ?>
<script>
(function () {
    const MAKS = 5 * 1024 * 1024;
    const TIPE = ['image/jpeg', 'image/png'];

    const input = document.getElementById('payFile');
    const btn = document.getElementById('payBtn');
    const form = document.getElementById('payForm');
    const pesanError = document.getElementById('payError');
    const wadah = document.getElementById('payPreview');
    const gambar = document.getElementById('payPreviewImg');
    const info = document.getElementById('payPreviewInfo');

    function tampilError(teks) {
        pesanError.textContent = teks;
        pesanError.style.display = teks ? 'block' : 'none';
    }

    // Validasi cepat di browser. Validasi sebenarnya tetap dilakukan di server.
    input.addEventListener('change', function () {
        const file = input.files[0];
        tampilError('');
        btn.disabled = true;
        wadah.style.display = 'none';

        if (!file) return;

        if (TIPE.indexOf(file.type) === -1) {
            tampilError('Format file harus JPG atau PNG.');
            input.value = '';
            return;
        }
        if (file.size > MAKS) {
            tampilError('Ukuran file maksimal 5 MB.');
            input.value = '';
            return;
        }

        gambar.src = URL.createObjectURL(file);
        info.textContent = file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
        wadah.style.display = 'block';
        btn.disabled = false;
    });

    // Cegah klik ganda saat file sedang dikirim.
    form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.textContent = 'Mengirim bukti...';
    });

    // Timer hanya tampil jika status masih menunggu_pembayaran.
    const timer = document.getElementById('payTimer');
    if (!timer) return;

    const bar = document.getElementById('payProgressBar');
    const progress = document.getElementById('payProgress');
    const total = <?= (int) max($sisaDetik, 1) ?>;
    const akhir = Date.now() + <?= $sisaDetik ?> * 1000;
    const urlStatus = <?= json_encode(base_url('pelanggan/pembayaran/status/' . rawurlencode($kode))) ?>;
    let selesai = false;

    function tick() {
        const sisa = Math.max(0, Math.ceil((akhir - Date.now()) / 1000));
        const mm = String(Math.floor(sisa / 60)).padStart(2, '0');
        const ss = String(sisa % 60).padStart(2, '0');
        timer.textContent = mm + ':' + ss;
        bar.style.width = (sisa / total * 100) + '%';

        // Warna merah muncul pada 10 detik terakhir.
        if (sisa <= 10) {
            timer.classList.add('is-danger');
            progress.classList.add('is-danger');
        }

        if (sisa <= 0 && !selesai) {
            selesai = true;
            btn.disabled = true;
            // Minta server menandai kedaluwarsa, lalu muat ulang halaman.
            fetch(urlStatus, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .finally(function () { location.reload(); });
            return;
        }
        if (!selesai) window.setTimeout(tick, 500);
    }
    tick();
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>