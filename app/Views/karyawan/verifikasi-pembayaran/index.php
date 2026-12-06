<?= $this->extend('layouts/karyawan') ?>
<?= $this->section('content') ?>

<style>
.vq-wrap{max-width:1440px;margin:0 auto;padding:8px 0 30px;color:#202938}
.vq-head{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;margin-bottom:22px;flex-wrap:wrap}
.vq-eyebrow{font-size:12px;color:#8791a1;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.vq-head h1{font-size:28px;margin:7px 0;color:#172033}
.vq-head p{margin:0;color:#7b8493;font-size:14px;max-width:700px;line-height:1.6}
.vq-back{display:inline-flex;align-items:center;gap:7px;padding:10px 14px;border:1px solid #e3e7ed;border-radius:10px;color:#354052;text-decoration:none;background:#fff;font-size:13px;font-weight:700}
.vq-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}
.vq-stat{background:#fff;border:1px solid #e9edf2;border-radius:14px;padding:17px 19px;box-shadow:0 3px 12px rgba(24,39,75,.035)}
.vq-stat span{display:block;color:#818b9a;font-size:12px;font-weight:600}.vq-stat strong{display:block;font-size:25px;margin-top:7px;color:#202b3c}
.vq-panel{background:#fff;border:1px solid #e9edf2;border-radius:15px;box-shadow:0 3px 12px rgba(24,39,75,.035);overflow:hidden}
.vq-toolbar{padding:17px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;border-bottom:1px solid #edf0f4}
.vq-toolbar input,.vq-toolbar select{height:40px;border:1px solid #dfe4eb;border-radius:9px;padding:0 12px;background:#fff;color:#344054;font-size:13px}
.vq-toolbar input{min-width:230px;flex:1}.vq-btn{border:0;border-radius:9px;padding:10px 14px;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px}
.vq-primary{background:#26364d;color:#fff}.vq-light{background:#f1f4f8;color:#354052}.vq-approve{background:#e8f7ee;color:#167345}.vq-reject{background:#fff0ef;color:#bd3934}
.vq-table-wrap{overflow-x:auto}.vq-table{width:100%;border-collapse:collapse;min-width:980px}.vq-table th{text-align:left;background:#fafbfc;color:#7a8493;font-size:11px;text-transform:uppercase;letter-spacing:.04em;padding:13px 16px}.vq-table td{padding:15px 16px;border-top:1px solid #f0f2f5;font-size:13px;color:#394456;vertical-align:middle}.vq-code{font-weight:800;color:#202b3c}.vq-muted{font-size:11px;color:#8b95a3;margin-top:4px}.vq-money{font-weight:800;color:#202b3c;white-space:nowrap}.vq-badge{display:inline-flex;padding:6px 9px;border-radius:20px;font-size:10px;font-weight:800;white-space:nowrap}.vq-wait{background:#fff4d9;color:#9b6800}.vq-paid{background:#e6f6ed;color:#167345}.vq-denied{background:#ffebea;color:#b42318}.vq-expired{background:#eceff3;color:#5b6676}.vq-type{background:#edf2ff;color:#344f9b}
.vq-actions{display:flex;gap:7px;flex-wrap:wrap}.vq-empty{text-align:center;padding:48px 20px;color:#8791a1}.vq-empty strong{display:block;color:#344054;margin-bottom:6px}.vq-flash{padding:12px 15px;border-radius:10px;margin-bottom:15px;font-size:13px}.vq-success{background:#eaf8ef;color:#176b3c}.vq-error{background:#fff0ef;color:#a52d28}
.vq-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:9999;align-items:center;justify-content:center;padding:18px}.vq-modal.is-open{display:flex}.vq-dialog{width:min(520px,100%);background:#fff;border-radius:16px;padding:22px;box-shadow:0 20px 60px rgba(0,0,0,.2)}.vq-dialog h3{margin:0 0 8px;color:#202b3c}.vq-dialog p{color:#727d8d;font-size:13px;line-height:1.5}.vq-dialog textarea{width:100%;min-height:100px;border:1px solid #dfe4eb;border-radius:10px;padding:11px;resize:vertical;box-sizing:border-box}.vq-dialog-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}
@media(max-width:700px){.vq-stats{grid-template-columns:1fr}.vq-head h1{font-size:23px}.vq-toolbar input{min-width:100%}}
</style>

<div class="vq-wrap">
    <div class="vq-head">
        <div>
            <div class="vq-eyebrow">Dashboard / Operasional Toko / Pembayaran</div>
            <h1>Verifikasi Pembayaran QRIS</h1>
            <p>Daftar pembayaran QRIS pesanan online dan pembayaran utang pelanggan dari toko tempat Anda bertugas. Pembayaran utang yang diunggah karyawan langsung disetujui dan mengurangi saldo utang.</p>
        </div>
        <a class="vq-back" href="<?= site_url('karyawan/pesanan-online') ?>">Kembali ke Pesanan Online</a>
    </div>

    <?php if (session()->getFlashdata('sukses')): ?><div class="vq-flash vq-success"><?= esc(session()->getFlashdata('sukses')) ?></div><?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?><div class="vq-flash vq-error"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>

    <div class="vq-stats">
        <div class="vq-stat"><span>Menunggu Verifikasi Pesanan</span><strong><?= number_format((int) ($statistik['menunggu'] ?? 0)) ?></strong></div>
        <div class="vq-stat"><span>Pesanan Sudah Diverifikasi</span><strong><?= number_format((int) ($statistik['lunas'] ?? 0)) ?></strong></div>
        <div class="vq-stat"><span>Pesanan Ditolak</span><strong><?= number_format((int) ($statistik['ditolak'] ?? 0)) ?></strong></div>
        <div class="vq-stat"><span>Pesanan Kedaluwarsa</span><strong><?= number_format((int) ($statistik['kedaluwarsa'] ?? 0)) ?></strong></div>
    </div>

    <section class="vq-panel">
        <form class="vq-toolbar" method="get" action="<?= site_url('karyawan/verifikasi-pembayaran') ?>">
            <input type="search" name="q" value="<?= esc($q ?? '') ?>" placeholder="Cari kode pesanan, kode pembayaran, pelanggan, atau nomor HP">
            <select name="status">
                <option value="">Semua Status</option>
                <option value="menunggu_verifikasi" <?= ($statusFilter ?? '') === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                <option value="lunas" <?= ($statusFilter ?? '') === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                <option value="disetujui" <?= ($statusFilter ?? '') === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="ditolak" <?= ($statusFilter ?? '') === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                <option value="kedaluwarsa" <?= ($statusFilter ?? '') === 'kedaluwarsa' ? 'selected' : '' ?>>Kedaluwarsa</option>
            </select>
            <button class="vq-btn vq-primary" type="submit">Terapkan</button>
            <a class="vq-btn vq-light" href="<?= site_url('karyawan/verifikasi-pembayaran') ?>">Reset</a>
        </form>

        <?php if (empty($daftar) && empty($daftarUtang)): ?>
            <div class="vq-empty"><strong>Tidak ada pembayaran QRIS</strong>Belum ada data yang sesuai dengan filter pencarian.</div>
        <?php else: ?>
            <div class="vq-table-wrap">
                <table class="vq-table">
                    <thead>
                        <tr>
                            <th>Pesanan / Kode Pembayaran</th>
                            <th>Pelanggan</th>
                            <th>Jenis Pembayaran</th>
                            <th>Nominal</th>
                            <th>Dikirim</th>
                            <th>Status</th>
                            <th>Bukti &amp; Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (($daftar ?? []) as $item): ?>
                        <?php $st = strtolower((string) $item['status_pembayaran']); ?>
                        <tr>
                            <td><div class="vq-code"><?= esc($item['kode_pesanan']) ?></div><div class="vq-muted">ID pembayaran: <?= (int) $item['id_pembayaran'] ?></div></td>
                            <td><strong><?= esc($item['nama_pelanggan']) ?></strong><div class="vq-muted"><?= esc($item['no_hp'] ?? '') ?></div></td>
                            <td><span class="vq-badge vq-type">Pesanan Online</span></td>
                            <td class="vq-money">Rp<?= number_format((float) $item['jumlah_bayar'], 0, ',', '.') ?></td>
                            <td><?= esc(date('d/m/Y H:i', strtotime($item['created_at']))) ?></td>
                            <td>
                                <?php if ($st === 'menunggu_verifikasi'): ?><span class="vq-badge vq-wait">Menunggu Verifikasi</span>
                                <?php elseif ($st === 'lunas'): ?><span class="vq-badge vq-paid">Lunas</span>
                                <?php elseif ($st === 'ditolak'): ?><span class="vq-badge vq-denied">Ditolak</span>
                                <?php elseif ($st === 'kedaluwarsa'): ?><span class="vq-badge vq-expired">Kedaluwarsa</span>
                                <?php else: ?><span class="vq-badge vq-expired"><?= esc(ucfirst(str_replace('_', ' ', $st)) ?: 'Belum ada status') ?></span><?php endif; ?>
                                <?php if ($st === 'ditolak' && !empty($item['alasan_penolakan'])): ?><div class="vq-muted"><?= esc($item['alasan_penolakan']) ?></div><?php endif; ?>
                            </td>
                            <td>
                                <div class="vq-actions">
                                    <?php if (!empty($item['bukti_pembayaran'])): ?>
                                        <a class="vq-btn vq-light" href="<?= site_url('karyawan/verifikasi-pembayaran/bukti/' . (int) $item['id_pembayaran']) ?>" target="_blank" rel="noopener">Lihat Bukti</a>
                                    <?php endif; ?>
                                    <?php if ($st === 'menunggu_verifikasi'): ?>
                                        <form method="post" action="<?= site_url('karyawan/verifikasi-pembayaran/setujui/' . (int) $item['id_pembayaran']) ?>" onsubmit="return confirm('Verifikasi pembayaran ini sebagai lunas?')">
                                            <?= csrf_field() ?><button class="vq-btn vq-approve" type="submit">Setujui</button>
                                        </form>
                                        <button class="vq-btn vq-reject" type="button" onclick="vqBukaTolak(<?= (int) $item['id_pembayaran'] ?>, '<?= esc($item['kode_pesanan'], 'js') ?>')">Tolak</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php foreach (($daftarUtang ?? []) as $item): ?>
                        <?php $stUtang = strtolower((string) ($item['status_verifikasi'] ?? '')); ?>
                        <?php if (($statusFilter ?? '') !== '' && $stUtang !== strtolower((string) $statusFilter)) continue; ?>
                        <tr>
                            <td><div class="vq-code"><?= esc($item['kode_bukti'] ?? 'Pembayaran Utang') ?></div><div class="vq-muted">Pembayaran utang pelanggan</div></td>
                            <td><strong><?= esc($item['nama_pelanggan'] ?? 'Pelanggan') ?></strong><div class="vq-muted"><?= esc($item['no_hp'] ?? '') ?></div></td>
                            <td><span class="vq-badge vq-type">Pembayaran Utang</span></td>
                            <td class="vq-money">Rp<?= number_format((float) ($item['jumlah_bayar'] ?? 0), 0, ',', '.') ?></td>
                            <td><?= !empty($item['tanggal_bayar']) ? esc(date('d/m/Y H:i', strtotime($item['tanggal_bayar']))) : ' ' ?></td>
                            <td>
                                <?php if ($stUtang === 'disetujui'): ?><span class="vq-badge vq-paid">Disetujui</span>
                                <?php elseif ($stUtang === 'menunggu_verifikasi'): ?><span class="vq-badge vq-wait">Menunggu Verifikasi</span>
                                <?php elseif ($stUtang === 'ditolak'): ?><span class="vq-badge vq-denied">Ditolak</span>
                                <?php else: ?><span class="vq-badge vq-expired"><?= esc(ucfirst($stUtang ?: 'Tidak diketahui')) ?></span><?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($item['kode_bukti']) && !empty($item['bukti_pembayaran'])): ?>
                                    <a class="vq-btn vq-light" href="<?= site_url('karyawan/verifikasi-pembayaran/utang/bukti/' . rawurlencode((string) $item['kode_bukti'])) ?>" target="_blank" rel="noopener">Lihat Bukti</a>
                                <?php else: ?>
                                    <span class="vq-muted">Bukti tidak tersedia</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="vq-modal" id="vqModal" role="dialog" aria-modal="true" aria-labelledby="vqModalTitle">
    <div class="vq-dialog">
        <h3 id="vqModalTitle">Tolak Pembayaran QRIS</h3>
        <p id="vqModalInfo">Masukkan alasan penolakan yang akan disimpan pada riwayat pembayaran.</p>
        <form id="vqRejectForm" method="post">
            <?= csrf_field() ?>
            <textarea name="alasan_penolakan" maxlength="255" required placeholder="Contoh: Nominal transfer tidak sesuai dengan total pesanan."></textarea>
            <div class="vq-dialog-actions">
                <button class="vq-btn vq-light" type="button" onclick="vqTutupTolak()">Batal</button>
                <button class="vq-btn vq-reject" type="submit">Konfirmasi Penolakan</button>
            </div>
        </form>
    </div>
</div>
<script>
function vqBukaTolak(id, kode) {
    document.getElementById('vqRejectForm').action = '<?= site_url('karyawan/verifikasi-pembayaran/tolak') ?>/' + id;
    document.getElementById('vqModalInfo').textContent = 'Masukkan alasan penolakan untuk pesanan ' + kode + '.';
    document.getElementById('vqModal').classList.add('is-open');
}
function vqTutupTolak() {
    document.getElementById('vqModal').classList.remove('is-open');
}
document.getElementById('vqModal').addEventListener('click', function(e) {
    if (e.target === this) vqTutupTolak();
});
</script>
<?= $this->endSection() ?>
