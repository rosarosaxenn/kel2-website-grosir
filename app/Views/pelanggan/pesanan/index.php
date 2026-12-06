<?= $this->extend('layouts/pelanggan') ?>
<?= $this->section('content') ?>
<?php
/**
 * View: pelanggan/pesanan/index
 * Variabel dari Pesanan::index():
 *   $daftar, $itemsBy, $aktif, $hitung, $tab, $q, $hari, $pelanggan
 * $aktif juga membawa: status_bukti, alasan_penolakan
 */
$rp     = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$fmtQty = fn($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');

$bulan  = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$fmtTgl = function ($v) use ($bulan) {
    $ts = strtotime((string) $v);
    return $ts ? date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, H:i', $ts) . ' WIB' : '-';
};

$label = [
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
    'diperiksa'           => 'Pesanan Diperiksa',
    'diproses'            => 'Diproses & Ditimbang',
    'siap_diambil'        => 'Siap Diambil',
    'selesai'             => 'Selesai',
    'dibatalkan'          => 'Dibatalkan',
];
$warna = [
    'menunggu_pembayaran' => 'y', 'menunggu_konfirmasi' => 'y', 'diperiksa' => 'b', 'diproses' => 'b',
    'siap_diambil' => 'g', 'selesai' => 'g', 'dibatalkan' => 'r',
];

// Pill status pembayaran: [kelas warna, teks]
$pillBayar = function (string $sb): array {
    return match ($sb) {
        'lunas'       => ['g', 'Lunas'],
        'kedaluwarsa' => ['r', 'Kedaluwarsa'],
        'ditolak'     => ['r', 'Ditolak'],
        default       => ['o', 'Belum Dibayar'],
    };
};

$tabs = [
    'semua'               => 'Semua',
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
    'proses'              => 'Diproses',
    'siap_diambil'        => 'Siap Diambil',
    'selesai'             => 'Selesai',
    'dibatalkan'          => 'Dibatalkan',
];
$periode = [7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '3 bulan terakhir', 365 => '1 tahun terakhir', 0 => 'Semua waktu'];

// Bangun URL sambil mempertahankan filter aktif
$url = function (array $ubah = []) use ($tab, $q, $hari) {
    $p = array_merge(['status' => $tab, 'q' => $q, 'hari' => $hari], $ubah);
    if (($p['status'] ?? 'semua') === 'semua') unset($p['status']);
    if (($p['q'] ?? '') === '') unset($p['q']);
    return base_url('pelanggan/pesanan') . ($p ? '?' . http_build_query($p) : '');
};

$namaPel = $pelanggan['nama_pelanggan'] ?? session()->get('nama') ?? '-';
$hpPel   = $pelanggan['no_hp'] ?? '-';
?>
<link rel="stylesheet" href="<?= base_url('assets/css/pesanan.css') ?>">
<style>
  .ps-bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
  .ps-bar form{display:flex;gap:8px;flex-wrap:wrap;flex:1}
  .ps-bar input[type=search],.ps-bar select{padding:10px 12px;border:1px solid #e5e7eb;border-radius:10px;font:inherit;background:#fff}
  .ps-bar input[type=search]{flex:1;min-width:200px}
  .ps-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-top:14px}
  .ps-tabs a{padding:8px 14px;border-radius:999px;border:1px solid #e5e7eb;background:#fff;text-decoration:none;color:inherit;font-size:.9rem;display:inline-flex;gap:6px;align-items:center}
  .ps-tabs a.on{background:#1f2937;color:#fff;border-color:#1f2937}
  .ps-tabs a span{background:rgba(0,0,0,.08);border-radius:999px;padding:0 8px;font-size:.78rem}
  .ps-tabs a.on span{background:rgba(255,255,255,.22)}
  .ps-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
  .ps-row{display:block;text-decoration:none;color:inherit;border:1px solid #e5e7eb;border-radius:12px;padding:12px 14px;background:#fff}
  .ps-row:hover{border-color:#9ca3af}
  .ps-row.on{border-color:#1f2937;box-shadow:0 0 0 2px rgba(31,41,55,.12)}
  .ps-row .top{display:flex;justify-content:space-between;gap:8px;align-items:center}
  .ps-row .meta{display:flex;justify-content:space-between;margin-top:6px;font-size:.85rem;color:#6b7280}
  .ps-pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.75rem;font-weight:600}
  .ps-pill.y{background:#fef3c7;color:#92400e}
  .ps-pill.b{background:#dbeafe;color:#1e40af}
  .ps-pill.g{background:#dcfce7;color:#166534}
  .ps-pill.r{background:#fee2e2;color:#991b1b}
  .ps-pill.o{background:#ffedd5;color:#9a3412}
  .ps-empty{text-align:center;padding:36px 12px;color:#6b7280}
  .ps-nota h2{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
  .ps-nota table{width:100%;border-collapse:collapse;margin-top:12px}
  .ps-nota th,.ps-nota td{padding:8px 6px;border-bottom:1px solid #f1f5f9;text-align:left;font-size:.9rem;vertical-align:middle}
  .ps-nota th.r,.ps-nota td.r{text-align:right}
  .ps-nota td img{width:40px;height:40px;object-fit:cover;border-radius:8px;vertical-align:middle;margin-right:8px}
  .ps-total{display:flex;justify-content:space-between;align-items:center;margin-top:14px;padding:12px 14px;border-radius:12px;background:#f8fafc}
  .ps-total strong{font-size:1.25rem}
  .ps-acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
  .ps-cancel{margin-top:12px;padding:10px 12px;border-radius:10px;background:#fee2e2;border:1px solid #fca5a5;color:#7f1d1d;font-size:.9rem}
  .nota-brand{display:none}
  @page {
    size: 80mm 120mm;
    margin: 0;
  }

  @media print {
    html,
    body {
      width: 80mm !important;
      margin: 0 !important;
      padding: 0 !important;
      background: #fff !important;
    }

    body {
      font-family: Arial, sans-serif !important;
      color: #202334 !important;
    }

    body > header,
    body > nav,
    body > footer,
    .crumb,
    .pg-head,
    .ps-bar,
    .ps-tabs,
    .col-l,
    .ps-acts,
    .ps-nota .alert,
    .ps-nota .ps-cancel {
      display: none !important;
    }

    .container,
    .pg,
    .cols,
    .col-r {
      display: block !important;
      position: static !important;
      width: 80mm !important;
      max-width: 80mm !important;
      margin: 0 !important;
      padding: 0 !important;
      background: #fff !important;
    }

    .ps-nota {
      display: block !important;
      position: static !important;
      width: 80mm !important;
      max-width: 80mm !important;
      margin: 0 !important;
      padding: 4mm !important;
      border: 0 !important;
      border-radius: 0 !important;
      box-shadow: none !important;
      background: #fff !important;
      color: #202334 !important;
      font-family: Arial, sans-serif !important;
      overflow: visible !important;
    }

    .nota-brand {
      display: block !important;
      text-align: center !important;
      padding: 0 0 5px !important;
      margin: 0 0 7px !important;
      border-bottom: 1px solid #2B1B6B !important;
    }

    .nota-brand-name {
      font-size: 12pt !important;
      font-weight: 800 !important;
      letter-spacing: .5px !important;
      color: #2B1B6B !important;
    }

    .nota-brand-sub {
      font-size: 6.5pt !important;
      color: #667085 !important;
      margin-top: 2px !important;
    }

    .nota-title {
      font-size: 7pt !important;
      font-weight: 700 !important;
      letter-spacing: 1px !important;
      color: #7a6200 !important;
      margin-top: 5px !important;
    }

    .ps-nota h2 {
      font-family: Arial, sans-serif !important;
      font-size: 8pt !important;
      font-weight: 700 !important;
      color: #202334 !important;
      margin: 0 0 5px !important;
      display: flex !important;
      align-items: center !important;
      flex-wrap: wrap !important;
      gap: 3px !important;
    }

    .ps-nota .muted {
      color: #667085 !important;
    }

    .ps-nota p {
      font-size: 6.5pt !important;
      line-height: 1.35 !important;
      margin: 0 0 6px !important;
    }

    .ps-nota table {
      width: 100% !important;
      border-collapse: collapse !important;
      margin-top: 6px !important;
      table-layout: fixed !important;
    }

    .ps-nota th {
      background: #f2f4f7 !important;
      color: #344054 !important;
      font-size: 6pt !important;
      font-weight: 700 !important;
      padding: 4px 3px !important;
      border-top: 1px solid #d0d5dd !important;
      border-bottom: 1px solid #d0d5dd !important;
    }

    .ps-nota td {
      font-size: 6.5pt !important;
      padding: 4px 3px !important;
      border-bottom: 1px solid #eaecf0 !important;
      color: #344054 !important;
      vertical-align: top !important;
      overflow-wrap: anywhere !important;
    }

    .ps-nota th:first-child,
    .ps-nota td:first-child {
      width: 48% !important;
    }

    .ps-nota th:nth-child(2),
    .ps-nota td:nth-child(2) {
      width: 20% !important;
    }

    .ps-nota th:nth-child(3),
    .ps-nota td:nth-child(3) {
      width: 32% !important;
    }

    .ps-nota td img {
      display: none !important;
    }

    .ps-nota .ps-total {
      margin-top: 7px !important;
      padding: 7px 8px !important;
      border: 1px solid #d0d5dd !important;
      border-radius: 5px !important;
      background: #f8fafc !important;
      break-inside: avoid !important;
      page-break-inside: avoid !important;
    }

    .ps-nota .ps-total strong {
      font-family: Arial, sans-serif !important;
      font-size: 10pt !important;
      color: #2B1B6B !important;
    }

    .ps-nota .ps-pill {
      border: 1px solid #d0d5dd !important;
      background: #f2f4f7 !important;
      color: #344054 !important;
      padding: 1px 4px !important;
      font-size: 5.5pt !important;
    }

    .ps-nota tr,
    .ps-nota h2,
    .nota-brand,
    .ps-nota p {
      break-inside: avoid !important;
      page-break-inside: avoid !important;
    }

    * {
      print-color-adjust: exact !important;
      -webkit-print-color-adjust: exact !important;
    }
  }
</style>

<main class="pg">

  <nav class="crumb">
    <a href="<?= base_url('pelanggan/dashboard') ?>">Beranda</a> › <b>Pesanan Saya</b>
  </nav>

  <header class="pg-head">
    <div>
      <h1 class="serif">Pesanan Saya</h1>
      <p class="muted">Pantau semua pesananmu dan lihat nota digitalnya di sini.</p>
    </div>
  </header>

  <!-- Pencarian, periode & tab status -->
  <section class="card">
    <div class="ps-bar">
      <form method="get" action="<?= base_url('pelanggan/pesanan') ?>">
        <?php if ($tab !== 'semua'): ?><input type="hidden" name="status" value="<?= esc($tab) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari kode pesanan atau nama barang…" maxlength="100">
        <select name="hari" onchange="this.form.submit()">
          <?php foreach ($periode as $h => $lbl): ?>
            <option value="<?= $h ?>" <?= (int) $hari === $h ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn dark" type="submit">Cari</button>
        <?php if ($q !== ''): ?><a class="btn soft" href="<?= $url(['q' => '']) ?>">Reset</a><?php endif; ?>
      </form>
    </div>

    <div class="ps-tabs">
      <?php foreach ($tabs as $k => $lbl): ?>
        <a href="<?= $url(['status' => $k]) ?>" class="<?= $tab === $k ? 'on' : '' ?>">
          <?= $lbl ?> <span><?= (int) ($hitung[$k] ?? 0) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="cols">

    <!-- KIRI: daftar pesanan -->
    <div class="col-l">
      <section class="card">
        <h3 class="serif sec">🧾 Daftar Pesanan</h3>

        <?php if (empty($daftar)): ?>
          <div class="ps-empty">
            <p><b>Belum ada pesanan yang cocok.</b></p>
            <p class="sm">Coba ubah filter, kata kunci, atau periode waktu.</p>
          </div>
        <?php else: ?>
          <ul class="ps-list">
            <?php foreach ($daftar as $p):
              $st      = $p['status'];
              [$pc, $pt] = $pillBayar($p['status_bayar']);
              $on      = $aktif && $aktif['kode_pesanan'] === $p['kode_pesanan'];
              $jmlItem = count($itemsBy[$p['id_pesanan']] ?? []);
            ?>
            <li>
              <a class="ps-row <?= $on ? 'on' : '' ?>" href="<?= $url(['lihat' => $p['kode_pesanan']]) ?>">
                <div class="top">
                  <b class="serif">#<?= esc($p['kode_pesanan']) ?></b>
                  <span class="ps-pill <?= $warna[$st] ?? 'y' ?>"><?= esc($label[$st] ?? $p['status_pesanan']) ?></span>
                </div>
                <div class="meta">
                  <span><?= $fmtTgl($p['tanggal_pesanan'] ?? $p['created_at'] ?? null) ?> • <?= $jmlItem ?> jenis</span>
                  <b><?= $rp($p['total_pesanan']) ?></b>
                </div>
                <div class="meta">
                  <span class="ps-pill <?= $pc ?>"><?= $pt ?></span>
                </div>
              </a>
            </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>

    <!-- KANAN: nota digital -->
    <aside class="col-r">
      <section class="card ps-nota">
        <?php if (! $aktif): ?>
          <div class="ps-empty">
            <p><b>Nota Digital</b></p>
            <p class="sm">Pilih salah satu pesanan untuk melihat rinciannya.</p>
          </div>
        <?php else:
          $st     = $aktif['status'];
          $lunas  = $aktif['status_bayar'] === 'lunas';
          [$pc, $pt] = $pillBayar($aktif['status_bayar']);
          $bukti  = $aktif['status_bukti'] ?? '';
          $items  = $itemsBy[$aktif['id_pesanan']] ?? [];
          $totalQ = array_sum(array_map(fn($i) => (float) $i['jumlah'], $items));
          $tunai  = strtolower(trim((string) ($aktif['metode_pembayaran'] ?? ''))) === 'tunai';
        ?>
          <div class="nota-brand">
            <div class="nota-brand-name">GROSIR BU DEWI</div>
            <div class="nota-brand-sub">Pusat Grosir & Eceran Kebutuhan Harian</div>
            <div class="nota-title">NOTA PESANAN</div>
          </div>
          <h2 class="serif">
            Nota #<?= esc($aktif['kode_pesanan']) ?>
            <span class="ps-pill <?= $warna[$st] ?? 'y' ?>"><?= esc($label[$st] ?? $aktif['status_pesanan']) ?></span>
            <span class="ps-pill <?= $pc ?>"><?= $pt ?></span>
          </h2>
          <p class="muted sm">
            Dibuat pada <b><?= $fmtTgl($aktif['tanggal_pesanan'] ?? $aktif['created_at'] ?? null) ?></b><br>
            Pemesan: <b><?= esc($namaPel) ?></b> (<?= esc($hpPel) ?>)<br>
            Metode: <b><?= $tunai ? 'Tunai di Kasir' : 'QRIS' ?></b>
          </p>

          <?php if ($st === 'dibatalkan'): ?>
            <div class="ps-cancel">
              <b>Pesanan dibatalkan.</b>
              <?= esc(($aktif['alasan_pembatalan'] ?? '') ?: 'Silakan hubungi kasir bila ada pertanyaan.') ?>
            </div>
          <?php elseif ($st === 'siap_diambil'): ?>
            <div class="alert ok"><i>✓</i><div><b>Pesananmu Siap Diambil!</b><p>Tunjukkan kode pesanan ini di loket kasir.</p></div></div>
          <?php elseif ($st === 'menunggu_pembayaran' && !$lunas): ?>
            <?php if ($bukti === 'menunggu_verifikasi'): ?>
              <div class="alert"><i>ⓘ</i><div><b>Bukti pembayaran terkirim</b><p>Mohon tunggu, kasir sedang memeriksa pembayaranmu.</p></div></div>
            <?php elseif ($bukti === 'ditolak'): ?>
              <div class="ps-cancel">
                <b>Bukti pembayaran ditolak.</b>
                <?= esc(($aktif['alasan_penolakan'] ?? '') ?: 'Silakan unggah ulang bukti pembayaran.') ?>
              </div>
            <?php else: ?>
              <div class="alert"><i>ⓘ</i><div><b>Menunggu pembayaran QRIS</b><p>Selesaikan pembayaran sebelum batas waktu berakhir.</p></div></div>
            <?php endif; ?>
          <?php elseif ($st === 'diproses'): ?>
            <div class="alert"><i>ⓘ</i><div><b>Pesanan sedang diproses</b><p>Pesanan telah masuk ke tahap penyiapan.</p></div></div>
          <?php endif; ?>

          <table>
            <thead>
              <tr><th>Barang</th><th class="r">Qty</th><th class="r">Subtotal</th></tr>
            </thead>
            <tbody>
              <?php if (! $items): ?>
                <tr><td colspan="3" class="muted">Tidak ada item.</td></tr>
              <?php endif; ?>
              <?php foreach ($items as $it): ?>
              <tr>
                <td>
                  <img src="<?= base_url('assets/images/produk/' . (($it['gambar'] ?? '') ?: 'default.jpg')) ?>" alt="" onerror="this.style.visibility='hidden'">
                  <?= esc($it['nama_barang'] ?? '-') ?>
                  <br><small class="muted"><?= $rp($it['harga_satuan']) ?> / <?= esc($it['satuan'] ?? '') ?></small>
                </td>
                <td class="r"><?= $fmtQty($it['jumlah']) ?> <?= esc($it['satuan'] ?? '') ?></td>
                <td class="r"><b><?= $rp($it['subtotal']) ?></b></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <div class="ps-total">
            <div><b>TOTAL TAGIHAN</b><br><small class="muted"><?= count($items) ?> jenis • <?= $fmtQty($totalQ) ?> item</small></div>
            <strong class="serif"><?= $rp($aktif['total_pesanan']) ?></strong>
          </div>

          <div class="ps-acts">
            <?php if ($st === 'menunggu_pembayaran' && !$lunas && $bukti !== 'menunggu_verifikasi'): ?>
              <a class="btn dark" href="<?= base_url('pelanggan/pesanan/pembayaran/' . rawurlencode($aktif['kode_pesanan'])) ?>">
                💵 Lanjutkan Pembayaran
              </a>
            <?php endif; ?>

            <?php if ($st === 'diproses' && $tunai): ?>
              <form method="post"
                    action="<?= site_url('pelanggan/pesanan/batalkan/' . (int) $aktif['id_pesanan']) ?>"
                    onsubmit="return confirm('Yakin ingin membatalkan pesanan ini? Pembatalan tidak dapat diurungkan.');">
                <?= csrf_field() ?>
                <button type="submit" class="btn soft" style="background:#fee2e2;color:#991b1b;border-color:#fecaca">
                  Batalkan Pesanan
                </button>
              </form>
            <?php endif; ?>

            <button type="button" class="btn soft" onclick="window.print()">🖨 Cetak Nota</button>
          </div>
        <?php endif; ?>
      </section>
    </aside>

  </div>
</main>
<?= $this->endSection() ?>