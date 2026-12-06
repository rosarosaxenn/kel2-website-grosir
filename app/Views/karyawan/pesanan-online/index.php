<?= $this->extend('layouts/karyawan') ?>

<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pesanan-online.css?v=1') ?>">

<style>
/* Samakan ukuran tombol utama pada panel detail pesanan */
.po-detail-actions > form {
    width: 100%;
    margin: 0;
}

.po-detail-actions > form .po-btn {
    width: 100%;
    min-height: 44px;
    box-sizing: border-box;
    padding: 11px 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 1.35;
}

.po-detail-actions > form .po-btn .material-symbols-outlined {
    flex: 0 0 auto;
    font-size: 17px;
}

.po-detail-actions > form .po-btn-primary,
.po-detail-actions > form .po-action-ready {
    width: 100%;
    min-height: 44px;
}
</style>

<?php
$rupiah = static fn($angka) => 'Rp' . number_format((float) $angka, 0, ',', '.');
$jumlah = static fn($angka) => rtrim(rtrim(number_format((float) $angka, 3, ',', '.'), '0'), ',');
$detailId = (int) ($detail['id_pesanan'] ?? 0);
$statusAktif = (string) ($detail['status_pesanan'] ?? '');
$alurAktif = $alur[$statusAktif] ?? null;
$flashSukses = session()->getFlashdata('sukses');
$flashError = session()->getFlashdata('error');
$queryDasar = [
    'q' => $q ?? '',
    'tanggal' => $tgl ?? '',
    'status' => $status ?? '',
    'sumber' => $sumber ?? '',
    'tab' => $tab ?? 'web',
];
?>

<div class="po-page">
    <header class="po-heading">
        <div>
            <div class="po-eyebrow">Dashboard <span>/</span> Operasional Toko</div>
            <h1>Pesanan Online</h1>
            <p>Kelola pesanan pelanggan dari website dan WhatsApp, periksa ketersediaan stok fisik di rak toko, dan koordinasikan pengambilan pesanan langsung <strong>(Self Pick-up)</strong>.</p>
        </div>
        <div class="po-heading-actions">
            <button type="button" class="po-btn po-btn-yellow" onclick="poBukaModal()">
                <span class="material-symbols-outlined">add_comment</span>
                Catat Pesanan WhatsApp (Manual)
            </button>
            <a class="po-btn po-btn-light" href="<?= site_url('karyawan/pesanan-online?' . http_build_query($queryDasar)) ?>">
                <span class="material-symbols-outlined">sync</span>
                Perbarui Status Real-Time
            </a>
        </div>
    </header>

    <?php if ($flashSukses): ?>
        <div class="po-alert po-alert-success"><?= esc($flashSukses) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="po-alert po-alert-error"><?= esc($flashError) ?></div>
    <?php endif; ?>

    <section class="po-switch-row">
        <nav class="po-tabs" aria-label="Sumber pesanan">
            <a class="<?= ($tab ?? 'web') === 'web' ? 'active' : '' ?>" href="<?= site_url('karyawan/pesanan-online?tab=web') ?>">
                <span class="material-symbols-outlined">language</span>
                <span><b>Pesanan Online</b><small>Website</small></span>
                <em><?= number_format((int) ($stat['web_menunggu'] ?? 0), 0, ',', '.') ?> Menunggu</em>
            </a>
            <a class="<?= ($tab ?? '') === 'wa' ? 'active' : '' ?>" href="<?= site_url('karyawan/pesanan-online?tab=wa') ?>">
                <span class="material-symbols-outlined">chat</span>
                <span><b>Pesanan WhatsApp</b><small>Catat Manual</small></span>
                <em><?= number_format((int) ($stat['wa_masuk'] ?? 0), 0, ',', '.') ?> Chat Masuk</em>
            </a>
        </nav>
        <div class="po-info-strip">
            <span class="material-symbols-outlined">info</span>
            <span>Pesanan website masuk otomatis, WhatsApp dicatat manual. <strong>Wajib Self Pick-up</strong> di kasir toko.</span>
        </div>
    </section>

    <section class="po-stats">
        <article class="po-stat po-stat-purple">
            <div class="po-stat-top"><span>TOTAL HARI INI</span><i class="material-symbols-outlined">shopping_bag</i></div>
            <strong><?= number_format((int) ($stat['jml'] ?? 0), 0, ',', '.') ?> Pesanan</strong>
            <small>Nilai: <?= $rupiah($stat['nilai'] ?? 0) ?></small>
        </article>
        <article class="po-stat po-stat-yellow">
            <div class="po-stat-top"><span>PEMERIKSAAN STOK</span><i class="material-symbols-outlined">inventory</i></div>
            <strong><?= number_format((int) ($stat['periksa'] ?? 0), 0, ',', '.') ?> Pesanan</strong>
            <small>Perlu cek fisik di rak toko</small>
        </article>
        <article class="po-stat po-stat-lilac">
            <div class="po-stat-top"><span>SEDANG DISIAPKAN</span><i class="material-symbols-outlined">inventory_2</i></div>
            <strong><?= number_format((int) ($stat['disiapkan'] ?? 0), 0, ',', '.') ?> Pesanan</strong>
            <small>Staf sedang packing keranjang</small>
        </article>
        <article class="po-stat po-stat-green">
            <div class="po-stat-top"><span>SIAP DIAMBIL</span><i class="material-symbols-outlined">storefront</i></div>
            <strong><?= number_format((int) ($stat['siap'] ?? 0), 0, ',', '.') ?> Pesanan</strong>
            <small>Menunggu diambil di kasir</small>
        </article>
        <article class="po-stat po-stat-gray">
            <div class="po-stat-top"><span>SELESAI HARI INI</span><i class="material-symbols-outlined">task_alt</i></div>
            <strong><?= number_format((int) ($stat['selesai'] ?? 0), 0, ',', '.') ?> Pesanan</strong>
            <small>Lunas &amp; serah terima toko</small>
        </article>
    </section>

    <form class="po-filter" method="get" action="<?= site_url('karyawan/pesanan-online') ?>">
        <input type="hidden" name="tab" value="<?= esc($tab ?? 'web') ?>">
        <label class="po-search">
            <span class="material-symbols-outlined">search</span>
            <input type="search" name="q" value="<?= esc($q ?? '') ?>" placeholder="Cari ID Pesanan (ORD-xxx), nama pelanggan, atau nomor HP">
        </label>
        <label class="po-filter-control">
            <span class="material-symbols-outlined">calendar_today</span>
            <input type="date" name="tanggal" value="<?= esc($tgl ?? '') ?>">
        </label>
        <select name="sumber" aria-label="Sumber pesanan">
            <option value="">Semua Sumber</option>
            <option value="Website" <?= ($sumber ?? '') === 'Website' ? 'selected' : '' ?>>Website</option>
            <option value="WhatsApp" <?= ($sumber ?? '') === 'WhatsApp' ? 'selected' : '' ?>>WhatsApp</option>
        </select>
        <select name="status" aria-label="Status pesanan">
            <option value="">Semua Status</option>
            <?php foreach (($statusMap ?? []) as $key => $meta): ?>
                <option value="<?= esc($key) ?>" <?= ($status ?? '') === $key ? 'selected' : '' ?>><?= esc($meta[0]) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="po-btn po-btn-filter" type="submit"><span class="material-symbols-outlined">filter_alt</span> Terapkan</button>
        <a class="po-reset" href="<?= site_url('karyawan/pesanan-online?tab=' . esc($tab ?? 'web')) ?>" title="Reset filter"><span class="material-symbols-outlined">restart_alt</span></a>
    </form>

    <div class="po-workspace">
        <section class="po-queue">
            <div class="po-section-title">
                <div><span class="material-symbols-outlined">view_list</span><h2>Daftar Antrean Pesanan</h2><b class="po-count"><?= number_format((int) ($total ?? 0), 0, ',', '.') ?> Terdata</b></div>
                <small>Urutkan: Waktu Masuk (Terbaru)</small>
            </div>

            <?php if (! empty($daftar)): ?>
                <div class="po-order-list">
                    <?php foreach ($daftar as $row):
                        $rowId = (int) $row['id_pesanan'];
                        $isSelected = $rowId === $detailId;
                        $rowStatus = $row['status_pesanan'] ?? '';
                        $rowMeta = $statusMap[$rowStatus] ?? [$rowStatus, 'gray'];
                        $sumberWA = ($row['sumber_pesanan'] ?? '') === 'WhatsApp';
                    ?>
                        <a class="po-order <?= $isSelected ? 'selected' : '' ?>" href="<?= site_url('karyawan/pesanan-online?' . http_build_query(array_merge($queryDasar, ['id' => $rowId, 'hal' => $hal ?? 1]))) ?>">
                            <div class="po-order-code">
                                <b><?= esc($row['kode_pesanan']) ?></b>
                                <span class="po-source <?= $sumberWA ? 'wa' : 'web' ?>"><span class="material-symbols-outlined"><?= $sumberWA ? 'chat' : 'language' ?></span><?= $sumberWA ? 'WA Manual' : 'Web' ?></span>
                                <small><?= esc(date('H:i', strtotime((string) $row['created_at']))) ?> WIB</small>
                            </div>
                            <div class="po-order-customer">
                                <b><?= esc($row['nama_pelanggan']) ?></b>
                                <small><?= esc($row['no_hp'] ?? 'Nomor tidak tersedia') ?></small>
                                <span><?= (int) ($row['jml_item'] ?? 0) ?> Produk</span>
                            </div>
                            <div class="po-order-total">
                                <b><?= $rupiah($row['total_pesanan'] ?? 0) ?></b>
                                <small><?= esc($row['nama_pertama'] ?? 'Rincian produk') ?></small>
                            </div>
                            <div class="po-order-status">
                                <span class="po-badge <?= esc($rowMeta[1]) ?>"><?= esc($rowMeta[0]) ?></span>
                                <small class="po-payment"><?= esc($row['status_pembayaran'] ?? 'Belum Dibayar') ?></small>
                            </div>
                            <div class="po-order-action">
                                <?php if (isset($alur[$rowStatus])): ?>
                                    <span class="po-mini-action"><?= esc($alur[$rowStatus][1]) ?></span>
                                <?php elseif ($rowStatus === 'Selesai'): ?>
                                    <span class="po-mini-action done">Selesai</span>
                                <?php else: ?>
                                    <span class="po-mini-action muted">Lihat</span>
                                <?php endif; ?>
                                <small>Detail →</small>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="po-empty">
                    <span class="material-symbols-outlined">inbox</span>
                    <b>Belum ada pesanan untuk filter ini</b>
                    <small>Ubah filter atau periksa kembali sumber pesanan.</small>
                </div>
            <?php endif; ?>

            <footer class="po-pagination">
                <span>Menampilkan <?= $total ? (($hal - 1) * 6 + 1) : 0 ?> sampai <?= min((int) ($hal ?? 1) * 6, (int) ($total ?? 0)) ?> dari <?= number_format((int) ($total ?? 0), 0, ',', '.') ?> pesanan</span>
                <div>
                    <?php
                    $baseQuery = array_filter($queryDasar, static fn($v) => $v !== '');
                    $lastPage = max(1, (int) ($halaman ?? 1));
                    ?>
                    <a class="<?= ($hal ?? 1) <= 1 ? 'disabled' : '' ?>" href="<?= site_url('karyawan/pesanan-online?' . http_build_query(array_merge($baseQuery, ['hal' => max(1, ($hal ?? 1) - 1)]))) ?>">‹</a>
                    <?php for ($p = 1; $p <= $lastPage; $p++): ?>
                        <?php if ($p <= 3 || $p === $lastPage || abs($p - ($hal ?? 1)) <= 1): ?>
                            <a class="<?= ($hal ?? 1) === $p ? 'active' : '' ?>" href="<?= site_url('karyawan/pesanan-online?' . http_build_query(array_merge($baseQuery, ['hal' => $p]))) ?>"><?= $p ?></a>
                        <?php elseif ($p === 4 && $lastPage > 5): ?>
                            <span>…</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <a class="<?= ($hal ?? 1) >= $lastPage ? 'disabled' : '' ?>" href="<?= site_url('karyawan/pesanan-online?' . http_build_query(array_merge($baseQuery, ['hal' => min($lastPage, ($hal ?? 1) + 1)]))) ?>">›</a>
                </div>
            </footer>

            <aside class="po-sop">
                <div><span class="material-symbols-outlined">verified_user</span><b>Standar Prosedur Operasional (SOP) Self Pick-up</b></div>
                <ol>
                    <li>Pastikan pemeriksaan fisik barang di rak kasir sebelum klik “Verifikasi Stok”.</li>
                    <li>Jika barang rak kosong tetapi stok gudang tersedia, ambil stok dari palet belakang toko terlebih dahulu.</li>
                    <li>Pesanan tidak boleh dibawa pulang sebelum pelanggan menunjukkan bukti bayar atau menyelesaikan tunai di kasir utama. Pesanan tidak boleh dibawa pulang sebelum diselesaikan Bu Dewi.</li>
                </ol>
            </aside>
        </section>

        <aside class="po-detail-panel">
            <?php if ($detail): ?>
                <?php
                $detailMeta = $statusMap[$statusAktif] ?? [$statusAktif, 'gray'];
                $nama = (string) ($detail['nama_pelanggan'] ?? 'Pelanggan');
                $hpWa = preg_replace('/\D/', '', (string) ($detail['no_hp'] ?? ''));
                if (str_starts_with($hpWa, '0')) $hpWa = '62' . substr($hpWa, 1);
                ?>
                <div class="po-detail-head">
                    <div class="po-detail-tags"><span><?= esc($detail['sumber_pesanan'] ?? 'Website') ?></span><span>Perlu Tindakan Karyawan</span></div>
                    <small>ID: <?= esc($detail['kode_pesanan']) ?></small>
                    <h2>Verifikasi &amp; Siapkan Barang</h2>
                    <p>Diterima <?= esc(date('d M Y, H.i', strtotime((string) $detail['created_at']))) ?> WIB</p>
                </div>

                <div class="po-timeline">
                    <h3><span class="material-symbols-outlined">timeline</span> Alur Proses Pesanan</h3>
                    <?php
                    $steps = [
                        ['Pesanan Diterima', 'Pesanan masuk dan checkout berhasil'],
                        ['Pemeriksaan Stok Rak Toko (Tahap Ini)', 'Sedang diperiksa oleh petugas toko'],
                        ['Konfirmasi & Disiapkan ke Keranjang', 'Staf menyiapkan pesanan'],
                        ['Siap Diambil di Meja Kasir', 'Pelanggan menerima notifikasi'],
                        ['Selesai (Serah Terima & Pelunasan Kasir)', 'Cetak struk resmi kasir'],
                    ];
                    $stepIndex = match ($statusAktif) {
                        'Menunggu Konfirmasi' => 0,
                        'Pemeriksaan Stok' => 1,
                        'Diproses' => 2,
                        'Siap Diambil' => 3,
                        'Selesai' => 4,
                        default => -1,
                    };
                    ?>
                    <?php foreach ($steps as $idx => $step): ?>
                        <div class="po-step <?= $idx < $stepIndex ? 'complete' : ($idx === $stepIndex ? 'current' : '') ?>">
                            <i><?= $idx < $stepIndex ? '✓' : $idx + 1 ?></i>
                            <div><b><?= esc($step[0]) ?></b><small><?= esc($step[1]) ?></small></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <section class="po-customer-card">
                    <div class="po-card-heading"><h3><span class="material-symbols-outlined">person</span> Informasi Pelanggan</h3>
                        <?php if ($hpWa): ?><a target="_blank" rel="noopener" href="https://wa.me/<?= esc($hpWa) ?>">Chat WA</a><?php endif; ?>
                    </div>
                    <div class="po-customer-grid">
                        <div><small>Nama Pelanggan</small><b><?= esc($nama) ?></b></div>
                        <div><small>No. WhatsApp</small><b><?= esc($detail['no_hp'] ?? 'Tidak tersedia') ?></b></div>
                        <div><small>Metode Pengambilan</small><b>Self Pick-up (Kasir Toko)</b></div>
                        <div><small>Status Pembayaran</small><b><?= esc($detail['status_pembayaran'] ?? 'Belum Dibayar') ?></b></div>
                    </div>
                    <?php if (! empty($detail['catatan_pelanggan'])): ?>
                        <div class="po-note"><b>Catatan dari Pembeli:</b><p><?= esc($detail['catatan_pelanggan']) ?></p></div>
                    <?php endif; ?>
                </section>

                <section class="po-stock-check">
                    <div class="po-card-heading"><h3><span class="material-symbols-outlined">inventory</span> Pemeriksaan Fisik Barang (Rak vs Gudang)</h3><b><?= count($detail['items'] ?? []) ?> Item</b></div>
                    <?php foreach (($detail['items'] ?? []) as $item):
                        $rak = (float) $item['rak'];
                        $gudang = (float) $item['gudang'];
                        $qty = (float) $item['jumlah'];
                        $cukupRak = $rak >= $qty;
                        $cukupTotal = ($rak + $gudang) >= $qty;
                    ?>
                        <article class="po-stock-item <?= $cukupRak ? 'stock-ok' : ($cukupTotal ? 'stock-warning' : 'stock-empty') ?>">
                            <div class="po-stock-item-title"><b><?= esc($item['nama_barang']) ?></b><small>SKU: <?= esc($item['kode_barang']) ?> · Pesan: <?= $jumlah($qty) ?> <?= esc($item['singkatan']) ?></small></div>
                            <span class="po-stock-state"><?= $cukupRak ? 'Tersedia Aman' : ($cukupTotal ? 'Stok Menipis di Rak' : 'Stok Tidak Cukup') ?></span>
                            <div class="po-stock-values">
                                <span>Stok Rak Toko: <b><?= $jumlah($rak) ?> <?= esc($item['singkatan']) ?></b></span>
                                <span>Gudang: <b><?= $jumlah($gudang) ?> <?= esc($item['singkatan']) ?></b></span>
                                <strong><?= $rupiah($item['subtotal']) ?></strong>
                            </div>
                            <?php if (! $cukupRak): ?>
                                <div class="po-recommendation"><b>Rekomendasi Tindakan:</b> <?= $cukupTotal ? 'Pindahkan stok dari gudang ke rak melalui menu Persediaan sebelum menyiapkan pesanan.' : 'Stok gabungan rak dan gudang tidak mencukupi. Hubungi pelanggan sebelum melanjutkan.' ?></div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </section>

                <section class="po-wa-template">
                    <h3><span class="material-symbols-outlined">chat</span> Template Komunikasi WhatsApp Cepat</h3>
                    <p>Halo <?= esc($nama) ?>, pesanan <?= esc($detail['kode_pesanan']) ?> sedang kami proses di Grosir Bu Dewi. Silakan menunggu konfirmasi kesiapan pesanan untuk pengambilan di kasir toko.</p>
                    <?php
                    $waText = 'Halo ' . $nama . ', pesanan ' . ($detail['kode_pesanan'] ?? '') . ' sedang kami proses di Grosir Bu Dewi. Kami akan menginformasikan jika pesanan siap diambil di kasir toko.';
                    ?>
                    <button type="button" class="po-copy-wa" onclick="poSalinWA(<?= esc(json_encode($waText), 'attr') ?>)"><span class="material-symbols-outlined">content_copy</span> Salin Template</button>
                </section>

                <section class="po-billing">
                    <div><span>Subtotal (<?= count($detail['items'] ?? []) ?> item)</span><b><?= $rupiah($detail['subtotal'] ?? 0) ?></b></div>
                    <div><span>Biaya Penyiapan &amp; Packing Toko</span><b>Rp0</b></div>
                    <div><span>Diskon Langganan</span><b>Rp0</b></div>
                    <hr>
                    <div class="po-grand-total"><strong>Total Tagihan:</strong><strong><?= $rupiah($detail['total_pesanan'] ?? 0) ?></strong></div>
                    <small>Pembayaran tunai atau QRIS saat serah terima di kasir toko.</small>
                </section>

                <?php $pesananTerminal = in_array($statusAktif, ['Selesai', 'Dibatalkan'], true); ?>
                <div class="po-detail-actions">
                    <?php if (isset($alur[$statusAktif])): ?>
                        <form method="post" action="<?= site_url('karyawan/pesanan-online/status/' . $detailId) ?>">
                            <?= csrf_field() ?>
                            <button class="po-btn po-btn-primary" type="submit">
                                <span class="material-symbols-outlined">verified</span>
                                <?= esc($alur[$statusAktif][1]) ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($statusAktif === 'Siap Diambil'): ?>
                        <?php
                            $metodeAwal = strtoupper(trim((string) ($detail['metode_pembayaran'] ?? '')));
                            $metodeDefault = $metodeAwal === 'TUNAI' ? 'Tunai' : ($metodeAwal === 'QRIS' ? 'QRIS' : '');
                            $totalPembayaran = (float) ($detail['total_pesanan'] ?? 0);
                        ?>
                        <form method="post" action="<?= site_url('karyawan/pesanan-online/selesai/' . $detailId) ?>"
                            id="poFormSelesai"
                            onsubmit="return poValidasiPembayaran(event) && confirm('Pastikan barang sudah diserahkan dan pembayaran sudah diterima. Catat pembayaran serta buat nota?')">
                            <?= csrf_field() ?>
                            <label style="display:block;width:100%;font-size:12px;font-weight:700;margin-bottom:7px">Metode Pembayaran</label>
                            <select name="metode" id="poMetodeBayar" required
                                style="width:100%;min-height:42px;padding:10px;border:1px solid #ddd;border-radius:8px;margin-bottom:9px"
                                onchange="poTampilTunai()">
                                <option value="" <?= $metodeDefault === '' ? 'selected' : '' ?>>Pilih Tunai atau QRIS</option>
                                <option value="Tunai" <?= $metodeDefault === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                                <option value="QRIS" <?= $metodeDefault === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                            </select>

                            <div id="poPembayaranTunai" style="display:none;margin:4px 0 12px;padding:12px;background:#faf7f1;border:1px solid #eee2d2;border-radius:10px">
                                <div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:10px">
                                    <span style="font-size:12px;color:#716b64">Total tagihan</span>
                                    <strong id="poTotalTunai" data-total="<?= esc((string) $totalPembayaran, 'attr') ?>"><?= $rupiah($totalPembayaran) ?></strong>
                                </div>
                                <label for="poUangDiterima" style="display:block;font-size:12px;font-weight:700;margin-bottom:6px">Uang Diterima dari Pelanggan</label>
                                <input type="number" name="uang_diterima" id="poUangDiterima" min="0" step="1"
                                    inputmode="numeric" placeholder="Masukkan nominal uang"
                                    oninput="poHitungKembalian()"
                                    style="width:100%;min-height:42px;padding:10px;border:1px solid #ddd;border-radius:8px;box-sizing:border-box">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px">
                                    <span style="font-size:12px;color:#716b64">Kembalian</span>
                                    <strong id="poKembalian" style="font-size:18px;color:#16834a">Rp0</strong>
                                </div>
                                <small id="poPesanTunai" style="display:block;margin-top:6px;color:#8a6d3b">Masukkan uang yang diterima untuk menghitung kembalian.</small>
                            </div>

                            <button class="po-btn po-btn-primary" type="submit">
                                <span class="material-symbols-outlined">payments</span>
                                Catat Pembayaran &amp; Selesaikan Pesanan
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if (!$pesananTerminal && $statusAktif !== 'Siap Diambil'): ?>
                        <form method="post" action="<?= site_url('karyawan/pesanan-online/batal/' . $detailId) ?>"
                            class="po-cancel-form" onsubmit="return confirm('Batalkan pesanan ini?')">
                            <?= csrf_field() ?>
                            <label style="display:block;width:100%;font-size:12px;font-weight:700;margin-bottom:7px">Alasan Pembatalan</label>
                            <select name="alasan" id="poAlasan" required onchange="poAlasanLain(this)"
                                style="width:100%;min-height:42px;padding:10px;border:1px solid #ddd;border-radius:8px;margin-bottom:9px">
                                <option value="">Pilih alasan</option>
                                <option value="stok_habis">Stok habis</option>
                                <option value="pelanggan">Dibatalkan oleh pelanggan</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                            <input type="text" name="alasan_lain" id="poAlasanLain" maxlength="255" placeholder="Tulis alasan pembatalan"
                                style="display:none;width:100%;min-height:42px;padding:10px;border:1px solid #ddd;border-radius:8px;margin-bottom:9px;box-sizing:border-box">
                            <button type="submit"><span class="material-symbols-outlined">cancel</span>Batalkan Pesanan</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="po-no-detail"><span class="material-symbols-outlined">touch_app</span><h2>Pilih Pesanan</h2><p>Pilih salah satu pesanan dari daftar antrean untuk melihat rincian dan melakukan verifikasi.</p></div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<div class="po-modal" id="poModalWa" aria-hidden="true">
    <div class="po-modal-backdrop" onclick="poTutupModal()"></div>
    <div class="po-modal-card" role="dialog" aria-modal="true" aria-labelledby="poModalTitle">
        <div class="po-modal-head"><div><span class="material-symbols-outlined">chat</span><h2 id="poModalTitle">Catat Pesanan WhatsApp</h2></div><button type="button" onclick="poTutupModal()" aria-label="Tutup">×</button></div>
        <p>Masukkan data pesanan yang diterima melalui WhatsApp. Produk dan harga akan diambil dari database.</p>
        <form method="post" action="<?= site_url('karyawan/pesanan-online/wa') ?>" id="poFormWa">
            <?= csrf_field() ?>
            <label>Nama Pelanggan<input type="text" name="nama_pelanggan" required minlength="3" maxlength="100" placeholder="Nama pelanggan"></label>
            <label>Nomor WhatsApp<input type="tel" name="no_wa" required placeholder="08xxxxxxxxxx"></label>
            <div class="po-modal-products" id="poModalProducts">
                <div class="po-product-row">
                    <label>Produk
                        <select name="barang_id[]" required>
                            <option value="">Pilih produk</option>
                            <?php foreach (($barang ?? []) as $b): ?>
                                <option value="<?= (int) $b['id_barang'] ?>"><?= esc($b['nama_barang']) ?> (<?= esc($b['kode_barang']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Jumlah<input type="number" name="qty[]" min="0.001" step="0.001" required placeholder="Jumlah"></label>
                    <button type="button" class="po-remove-row" onclick="poHapusBaris(this)" title="Hapus baris">×</button>
                </div>
            </div>
            <button type="button" class="po-add-row" onclick="poTambahBaris()">+ Tambah Produk</button>
            <label>Catatan Pesanan<textarea name="catatan" rows="2" maxlength="255" placeholder="Catatan tambahan (opsional)"></textarea></label>
            <div class="po-modal-actions"><button type="button" class="po-btn po-btn-light" onclick="poTutupModal()">Batal</button><button type="submit" class="po-btn po-btn-primary">Simpan Pesanan</button></div>
        </form>
    </div>
</div>

<script>
function poBukaModal() {
    const modal = document.getElementById('poModalWa');
    if (!modal) return;
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}
function poTutupModal() {
    const modal = document.getElementById('poModalWa');
    if (!modal) return;
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}
function poTambahBaris() {
    const wrap = document.getElementById('poModalProducts');
    const first = wrap.querySelector('.po-product-row');
    const clone = first.cloneNode(true);
    clone.querySelector('select').selectedIndex = 0;
    clone.querySelector('input').value = '';
    wrap.appendChild(clone);
}
function poHapusBaris(button) {
    const rows = document.querySelectorAll('#poModalProducts .po-product-row');
    if (rows.length <= 1) {
        rows[0].querySelector('select').selectedIndex = 0;
        rows[0].querySelector('input').value = '';
        return;
    }
    button.closest('.po-product-row').remove();
}
function poFormatRupiah(angka) {
    return 'Rp' + Math.max(0, Number(angka) || 0).toLocaleString('id-ID');
}

function poTampilTunai() {
    const metode = document.getElementById('poMetodeBayar');
    const panel = document.getElementById('poPembayaranTunai');
    const input = document.getElementById('poUangDiterima');
    if (!metode || !panel || !input) return;

    const tunai = metode.value.toUpperCase() === 'TUNAI';
    panel.style.display = tunai ? 'block' : 'none';
    input.required = tunai;
    if (!tunai) {
        input.value = '';
        poHitungKembalian();
    }
}

function poHitungKembalian() {
    const totalEl = document.getElementById('poTotalTunai');
    const input = document.getElementById('poUangDiterima');
    const hasil = document.getElementById('poKembalian');
    const pesan = document.getElementById('poPesanTunai');
    if (!totalEl || !input || !hasil || !pesan) return;

    const total = Number(totalEl.dataset.total || 0);
    const diterima = Number(input.value || 0);
    const selisih = diterima - total;

    hasil.textContent = poFormatRupiah(Math.max(0, selisih));
    if (input.value === '') {
        pesan.textContent = 'Masukkan uang yang diterima untuk menghitung kembalian.';
        pesan.style.color = '#8a6d3b';
    } else if (diterima < total) {
        pesan.textContent = 'Uang yang diterima masih kurang ' + poFormatRupiah(total - diterima) + '.';
        pesan.style.color = '#b42318';
    } else {
        pesan.textContent = 'Uang mencukupi. Silakan berikan kembalian kepada pelanggan.';
        pesan.style.color = '#16834a';
    }
}

function poValidasiPembayaran(event) {
    const metode = document.getElementById('poMetodeBayar');
    const input = document.getElementById('poUangDiterima');
    const totalEl = document.getElementById('poTotalTunai');
    if (!metode) return false;

    if (metode.value.toUpperCase() === 'TUNAI') {
        const total = Number(totalEl?.dataset.total || 0);
        const diterima = Number(input?.value || 0);
        if (!input || input.value === '' || diterima < total) {
            event.preventDefault();
            alert('Uang diterima harus sama dengan atau lebih besar dari total tagihan.');
            input?.focus();
            return false;
        }
    }
    return true;
}

document.addEventListener('DOMContentLoaded', poTampilTunai);

function poAlasanLain(sel) {
    const box = document.getElementById('poAlasanLain');
    if (!box) return;
    const lain = sel.value === 'lainnya';
    box.style.display = lain ? 'block' : 'none';
    box.required = lain;
    if (!lain) box.value = '';
}
async function poSalinWA(text) {
    try {
        await navigator.clipboard.writeText(text);
        alert('Template WhatsApp berhasil disalin.');
    } catch (e) {
        alert('Browser tidak mengizinkan penyalinan otomatis. Silakan salin teks template secara manual.');
    }
}
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') poTutupModal();
});
</script>
<?= $this->endSection() ?>