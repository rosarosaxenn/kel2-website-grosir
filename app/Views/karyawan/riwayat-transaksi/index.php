<?= $this->extend('layouts/karyawan') ?>
<?php
$title = 'Riwayat Transaksi';
$aktif = 'riwayat-transaksi';
?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/riwayat-transaksi.css?v=2') ?>">
<?php
/**
 * app/Views/karyawan/riwayat_transaksi.php
 * Variabel dari controller: $f $page $per $total $rows $ringkas $tab $detail $items $toko $rekap $tglRekap $badge $pos $cetak $nama
 */
$rp   = static fn ($n) => number_format((float) $n, 0, ',', '.');
$bln  = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$tglI = static function ($s, $full = false) use ($bln) {
    $t = strtotime((string) $s); if (! $t) return '-';
    return date('j', $t) . ' ' . ($full ? ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][(int) date('n', $t)] : $bln[(int) date('n', $t)]) . ' ' . date('Y', $t);
};
$jam   = static fn ($s) => date('H:i', strtotime((string) $s));
$batas = (int) ($pos['batas_shift'] ?? 15);
$shift = static fn ($s) => ((int) date('G', strtotime((string) $s)) < $batas) ? 'Shift Pagi' : 'Shift Siang';
$base  = current_url();
$qs    = static function (array $o = []) {
    $p = array_filter(array_merge($_GET, $o), static fn ($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($p);
};
$hariIni = $f['tgl'] === '' || $f['tanggal'] === date('Y-m-d');
$persen  = ((int) $ringkas['n'] > 0) ? round($ringkas['n_valid'] / $ringkas['n'] * 100) : 100;
$totalHal = max(1, (int) ceil($total / $per));
$mulai   = $total ? (($page - 1) * $per) + 1 : 0;
$akhir   = min($total, $page * $per);

$pillMetode = static function (array $r) {
    $m = $r['kat_metode'];
    if ($m === 'tempo') return ['pm-tempo', 'Tempo ' . ((int) $r['tenor'] ?: 7) . ' Hari'];
    if ($m === 'tunai') return ['pm-tunai', 'Tunai Kasir'];
    if ($m === 'qris')  return ['pm-qris', 'QRIS'];
    if ($m === 'transfer') return ['pm-transfer', ucwords(trim((string) $r['metode_pembayaran'])) ?: 'Transfer'];
    return ['pm-lain', ucwords((string) $r['metode_pembayaran']) ?: '-'];
};
$pillStatus = static function (string $s) {
    return ['selesai' => ['st-selesai', 'Selesai'], 'tempo' => ['st-tempo', 'Tempo Aktif'],
            'menunggu' => ['st-tunggu', 'Menunggu'], 'batal' => ['st-batal', 'Batal']][$s] ?? ['st-selesai', ucfirst($s)];
};
$dotLabel = ['tunai' => 'Tunai Kasir Meja Depan', 'qris' => 'QRIS Terminal Kasir', 'transfer' => 'Transfer Bank', 'tempo' => 'Utang / Tempo Mitra', 'lain' => 'Lainnya'];

// struk & WA
$noWa = '';
if ($detail) {
    $noWa = preg_replace('/\D+/', '', (string) ($detail['no_hp'] ?? ''));
    if ($noWa !== '' && $noWa[0] === '0') $noWa = '62' . substr($noWa, 1);
}
$namaToko = $toko['nama_toko'] ?? 'Grosir Bu Dewi';
$alamat   = $toko['alamat'] ?? 'Jl. Raya Pasar Induk No. 14, Surabaya';
$telp = '';
foreach (['no_telepon', 'telepon', 'no_hp', 'nomor_telepon', 'no_telp'] as $kolomTelp) {
    $nilaiTelp = trim((string) ($toko[$kolomTelp] ?? ''));
    if ($nilaiTelp !== '') {
        $telp = $nilaiTelp;
        break;
    }
}
if ($telp === '') {
    $telp = 'Nomor telepon belum diatur';
}
?>
<div class="rt-page">
  <!-- Judul -->
  <section class="panel head">
    <div>
      <h1 class="serif">Riwayat Transaksi</h1>
      <p>Lihat dan periksa kembali transaksi melalui riwayat transaksi</p>
    </div>
    <div class="acts">
      <button type="button" class="btn" onclick="cetakRekap()">🖨 Cetak Rekap Kasir Shift</button>
      <a href="#sop" class="btn">📘 Panduan SOP Audit Kasir</a>
      <a href="<?= site_url('karyawan/penjualan') ?>" class="btn dark">🧾 Transaksi Baru</a>
    </div>
  </section>

  <!-- Ringkasan -->
  <section class="kpis">
    <div class="kpi">
      <div class="l">TOTAL TRANSAKSI <span class="ic">▤</span></div>
      <div class="v serif"><?= (int) $ringkas['n'] ?></div>
      <small>Transaksi <?= $hariIni ? 'hari ini' : 'tanggal ' . esc($tglI($f['tanggal'])) ?> (Shift 1 &amp; 2)</small>
      <div class="foot">✔ <?= $persen ?>% tervalidasi POS Kasir</div>
    </div>
    <div class="kpi hero">
      <div class="l">NILAI TRANSAKSI <span class="ic">▣</span></div>
      <div class="v serif">Rp <?= $rp($ringkas['omzet']) ?></div>
      <small>Total omzet penjualan kotor riil</small>
      <div class="foot">↗ Terakumulasi otomatis di server</div>
    </div>
    <div class="kpi">
      <div class="l">KAS FISIK (TUNAI) <span class="ic">▦</span></div>
      <div class="v serif">Rp <?= $rp($ringkas['tunai']) ?></div>
      <small><?= (int) $ringkas['n_tunai'] ?> Transaksi tunai laci kasir</small>
      <div class="foot">🔒 Wajib sinkron hitung fisik</div>
    </div>
    <div class="kpi">
      <div class="l">QRIS &amp; TRANSFER <span class="ic">⌗</span></div>
      <div class="v serif">Rp <?= $rp($ringkas['nontunai']) ?></div>
      <small><?= (int) $ringkas['n_nontunai'] ?> Transaksi Settlement POS</small>
      <div class="foot">NMID Toko: <?= esc($toko['nmid'] ?? '-') ?></div>
    </div>
    <div class="kpi">
      <div class="l">TEMPO / UTANG B2B <span class="ic">⇆</span></div>
      <div class="v serif">Rp <?= $rp($ringkas['tempo']) ?></div>
      <small><?= (int) $ringkas['n_tempo'] ?> Transaksi mitra plafon aktif</small>
      <div class="foot">Buku piutang terverifikasi</div>
    </div>
  </section>

  <!-- Protokol -->
  <section class="proto">
    <h2>🛡 Protokol Integritas Audit Transaksi &amp; Akun Kasir Bersama</h2>
    <p>Wajib dipatuhi oleh seluruh kasir dan staf operasional toko <?= esc($namaToko) ?> saat bertugas.</p>
    <div class="pg">
      <div><b><i>01</i>Integritas Data Permanen</b>Data transaksi langsung masuk ke buku besar database POS. Karyawan dilarang merevisi, memanipulasi nilai, atau menghapus struk cetak tanpa otorisasi Owner.</div>
      <div><b><i>02</i>Proteksi Anti-Hapus Mutlak</b>Tombol "Hapus Transaksi" ditiadakan dari seluruh terminal kasir. Kesalahan pengetikan wajib diselesaikan melalui nota pembetulan retur resmi.</div>
      <div><b><i>03</i>Pemisahan Piutang vs Penjualan</b>Pembayaran angsuran tempo dicatat di menu "Utang Pelanggan", BUKAN transaksi kasir baru, demi mencegah pencatatan omzet berulang (double-count).</div>
      <div><b><i>04</i>Audit Akun Kasir Bersama</b>Terminal "Kasir Meja 01" memuat stempel Terminal ID dan nama petugas shift aktif guna menjamin akuntabilitas jika terjadi selisih kas fisik.</div>
    </div>
  </section>

  <!-- Filter -->
  <section class="panel filters">
    <div class="tabs">
      <a class="tab <?= $f['tab'] === 'semua' ? 'on' : '' ?>" href="<?= esc($qs(['tab' => '', 'page' => '', 'pilih' => '']), 'attr') ?>">Semua Transaksi (<?= (int) $tab['semua'] ?>)</a>
      <a class="tab <?= $f['tab'] === 'lunas' ? 'on' : '' ?>" href="<?= esc($qs(['tab' => 'lunas', 'page' => '', 'pilih' => '']), 'attr') ?>">Lunas / Selesai (<?= (int) $tab['lunas'] ?>)</a>
      <a class="tab <?= $f['tab'] === 'tempo' ? 'on' : '' ?>" href="<?= esc($qs(['tab' => 'tempo', 'page' => '', 'pilih' => '']), 'attr') ?>">Tempo / Utang Mitra (<?= (int) $tab['tempo'] ?>)</a>
      <a class="tab <?= $f['tab'] === 'menunggu' ? 'on' : '' ?>" href="<?= esc($qs(['tab' => 'menunggu', 'page' => '', 'pilih' => '']), 'attr') ?>">Menunggu Verifikasi (<?= (int) $tab['menunggu'] ?>)</a>
    </div>
    <form method="get" action="<?= esc($base) ?>" class="frow" id="formFilter">
      <input type="hidden" name="tab" value="<?= esc($f['tab'] === 'semua' ? '' : $f['tab']) ?>">
      <div class="field"><input type="search" name="q" value="<?= esc($f['q']) ?>" placeholder="🔍 Cari no. transaksi / pelanggan, mis. TRX-20260518" aria-label="Cari transaksi"></div>
      <div class="field"><input type="date" name="tanggal" value="<?= $f['tgl'] === 'semua' ? '' : esc($f['tanggal']) ?>" aria-label="Tanggal" onchange="this.form.submit()"></div>
      <div class="field"><select name="metode" onchange="this.form.submit()" aria-label="Metode">
        <option value="">Semua Metode</option>
        <?php foreach (['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'tempo' => 'Tempo / Utang'] as $k => $v): ?>
          <option value="<?= $k ?>" <?= $f['metode'] === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select></div>
      <div class="field"><select name="status" onchange="this.form.submit()" aria-label="Status">
        <option value="">Semua Status</option>
        <?php foreach (['selesai' => 'Selesai', 'tempo' => 'Tempo Aktif', 'menunggu' => 'Menunggu', 'batal' => 'Batal'] as $k => $v): ?>
          <option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select></div>
      <a class="btn" href="<?= esc($base) ?>">Reset</a>
      <a class="btn gold" href="<?= esc(rtrim($base, '/') . '/ekspor' . $qs(['page' => '', 'pilih' => '', 'cetak' => '']), 'attr') ?>">⬇ Ekspor</a>
    </form>
    <?php if ($f['tgl'] !== 'semua'): ?>
      <p style="margin-top:8px;font-size:10.5px;color:var(--mut)">Menampilkan data <?= $hariIni ? 'Hari Ini (' . esc($tglI($f['tanggal'], true)) . ')' : esc($tglI($f['tanggal'], true)) ?>. <a href="<?= esc($qs(['tanggal' => 'semua', 'page' => '', 'pilih' => '']), 'attr') ?>" style="text-decoration:underline;font-weight:700">Tampilkan semua tanggal</a></p>
    <?php endif; ?>
  </section>

  <!-- Daftar -->
  <section class="panel" style="margin-top:14px">
    <div class="tbl-h">
      <h3>Daftar Transaksi Terkini <span>Shift Pagi &amp; Siang</span></h3>
      <small>Menampilkan <b><?= $mulai ?></b> - <b><?= $akhir ?></b> dari <b><?= (int) $total ?></b> transaksi</small>
    </div>
    <div class="scroll">
    <table>
      <thead><tr><th>NO. TRANSAKSI</th><th>WAKTU</th><th>PELANGGAN</th><th>ITEM</th><th class="num">TOTAL</th><th>METODE PEMBAYARAN</th><th>STATUS</th><th style="text-align:center">AKSI AUDIT</th></tr></thead>
      <tbody>
      <?php if (! $rows): ?>
        <tr><td colspan="8" class="empty">Belum ada transaksi yang cocok. Ubah tanggal atau filter, lalu coba lagi.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r):
        [$pc, $pt] = $pillMetode($r); [$sc, $stt] = $pillStatus($r['kat_status']);
        $lihat = $qs(['pilih' => $r['id_penjualan'], 'cetak' => '']) . '#detail';
        $items_txt = $r['nama_item'] ?: '-';
      ?>
        <tr class="<?= $detail && (int) $detail['id_penjualan'] === (int) $r['id_penjualan'] ? 'pick' : '' ?>">
          <td><span class="nota"><?= esc($r['no_nota']) ?></span><small>Terminal Meja 01 • Staf: <?= esc($r['kasir'] ?: '-') ?></small></td>
          <td><b><?= esc($tglI($r['tanggal_penjualan'])) ?></b><small><?= $jam($r['tanggal_penjualan']) ?> WIB (<?= $shift($r['tanggal_penjualan']) ?>)</small></td>
          <td><b><?= esc($r['nama_pelanggan'] ?: 'Pelanggan Umum Meja 01') ?></b><small><?= $r['nama_usaha'] ? esc($r['nama_usaha']) . ($r['kode_pelanggan'] ? ' [' . esc($r['kode_pelanggan']) . ']' : '') : 'Non-member (Retail Walk-in)' ?></small></td>
          <td><b><?= esc(mb_strimwidth($items_txt, 0, 34, '…')) ?></b><small><?= (int) $r['n_sku'] ?> SKU • <?= (float) $r['n_unit'] + 0 ?> unit</small></td>
          <td class="num">Rp <?= $rp($r['total_belanja']) ?></td>
          <td><span class="pill <?= $pc ?>"><?= esc($pt) ?></span></td>
          <td><span class="pill <?= $sc ?>"><?= $stt ?></span></td>
          <td><div class="aks"><a href="<?= esc($lihat, 'attr') ?>" title="Lihat detail" aria-label="Lihat detail <?= esc($r['no_nota']) ?>">👁</a><a href="<?= esc($qs(['pilih' => $r['id_penjualan'], 'cetak' => '1']) . '#detail', 'attr') ?>" title="Cetak struk" aria-label="Cetak struk <?= esc($r['no_nota']) ?>">🖨</a></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="pager">
      <span>Menampilkan baris <?= $mulai ?> sampai <?= $akhir ?> dari total <?= (int) $total ?> transaksi</span>
      <?php if ($totalHal > 1): ?>
      <nav class="pgs" aria-label="Halaman">
        <?php
          $hal = array_unique(array_filter([1, $page - 1, $page, $page + 1, $totalHal], static fn ($p) => $p >= 1 && $p <= $totalHal));
          sort($hal); $prev = 0;
          if ($page > 1) echo '<a href="' . esc($qs(['page' => $page - 1, 'pilih' => '']), 'attr') . '" aria-label="Sebelumnya">‹</a>';
          foreach ($hal as $p) {
              if ($prev && $p - $prev > 1) echo '<span>…</span>';
              echo '<a class="' . ($p === $page ? 'on' : '') . '" href="' . esc($qs(['page' => $p, 'pilih' => '']), 'attr') . '">' . $p . '</a>';
              $prev = $p;
          }
          if ($page < $totalHal) echo '<a href="' . esc($qs(['page' => $page + 1, 'pilih' => '']), 'attr') . '" aria-label="Berikutnya">›</a>';
        ?>
      </nav>
      <?php endif; ?>
    </div>
  </section>

  <!-- Detail + Struk -->
  <?php if ($detail):
    [$sc, $stt] = $pillStatus($detail['kat_status']);
    $tag = ['selesai' => 'Lunas & Selesai', 'tempo' => 'Tempo Aktif', 'menunggu' => 'Menunggu Verifikasi', 'batal' => 'Dibatalkan'][$detail['kat_status']] ?? $stt;
    $sh = $shift($detail['tanggal_penjualan']);
    $setor = $detail['kat_metode'] === 'tunai' ? 'Masuk Kas Laci ' . $sh : ($detail['kat_metode'] === 'tempo' ? 'Dicatat sebagai utang pelanggan' : 'Settlement non-tunai');
    $pelNama = $detail['nama_pelanggan'] ?: 'Pelanggan Umum Meja 01';
    $pesanWa = "Terima kasih telah berbelanja di {$namaToko}.\nNo. TRX: {$detail['no_nota']}\nTotal: Rp " . $rp($detail['total_belanja']) . "\nSimpan pesan ini sebagai bukti transaksi.";
  ?>
  <section class="dgrid" id="detail">
    <div class="panel">
      <div class="dhead">
        <div><h3 class="serif"><?= esc($detail['no_nota']) ?><span class="tag"><?= esc($tag) ?></span></h3>
          <small>Tercatat pada POS Kasir: <?= esc($tglI($detail['tanggal_penjualan'], true)) ?>, <?= date('H:i:s', strtotime($detail['tanggal_penjualan'])) ?> WIB</small></div>
        <div style="display:flex;gap:8px">
          <button type="button" class="btn" onclick="cetakStruk()">🖨 Cetak Thermal 80mm</button>
          <a class="btn gold <?= $noWa ? '' : 'off' ?>" target="_blank" rel="noopener" href="<?= $noWa ? 'https://wa.me/' . $noWa . '?text=' . rawurlencode($pesanWa) : '#' ?>">💬 Kirim Struk WA</a>
        </div>
      </div>

      <div class="two">
        <div class="box"><h4>🗄 DATA KASIR &amp; AKUN OPERASIONAL</h4>
          <div class="kv">
            <span>Akun Kasir Toko:</span><b><?= esc($pos['akun']) ?></b>
            <span>Terminal ID:</span><b><?= esc($pos['terminal_id']) ?></b>
            <span>Petugas Shift:</span><b><?= esc($detail['kasir'] ?: '-') ?></b>
            <span>Lokasi Penyerahan:</span><b><?= esc($pos['lokasi']) ?></b>
          </div></div>
        <div class="box"><h4>👤 PELANGGAN &amp; PEMBAYARAN</h4>
          <div class="kv">
            <span>Nama Pelanggan:</span><b><?= esc($pelNama) ?><?= $detail['nama_usaha'] ? ' (' . esc($detail['nama_usaha']) . ')' : '' ?></b>
            <span>ID Pelanggan:</span><b class="g"><?= esc($detail['kode_pelanggan'] ?: '-') ?></b>
            <span>Metode Bayar:</span><b><?= esc($dotLabel[$detail['kat_metode']] ?? '-') ?></b>
            <span>Status Setoran:</span><b><?= esc($setor) ?></b>
          </div></div>
      </div>

      <h3 class="sub">Daftar Komoditas Barang <small><?= count($items) ?> SKU (<?= (float) $detail['n_unit'] + 0 ?> Unit)</small></h3>
      <div class="scroll"><table class="items" style="min-width:520px">
        <thead><tr><th>PRODUK / SKU</th><th>KATEGORI</th><th style="text-align:center">QTY</th><th class="num">HARGA SATUAN</th><th class="num">TOTAL SUB</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><b><?= esc($it['nama_barang']) ?></b><small>SKU-<?= esc($it['kode_barang']) ?></small></td>
            <td><span class="pill pm-lain"><?= esc($it['kategori']) ?></span></td>
            <td style="text-align:center"><b><?= (float) $it['jumlah'] + 0 ?></b><small><?= esc($it['satuan']) ?></small></td>
            <td class="num" style="font-weight:500">Rp <?= $rp($it['harga_satuan']) ?></td>
            <td class="num">Rp <?= $rp($it['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>

      <div class="tot">
        <div class="r"><span>Subtotal Nilai Barang:</span><span>Rp <?= $rp($detail['subtotal']) ?></span></div>
        <div class="r"><span>Pembulatan:</span><span>Rp <?= $rp($detail['pembulatan']) ?></span></div>
        <div class="r"><span>Biaya Muat &amp; Layanan Kasir:</span><b style="color:#9a7400">Rp 0 (Gratis)</b></div>
        <div class="r big"><span class="serif">Total Akhir Faktur:</span><span>Rp <?= $rp($detail['total_belanja']) ?></span></div>
        <div class="cash">
          <?php if ($detail['kat_metode'] === 'tempo'): ?>
            <span>Sisa Utang: <b>Rp <?= $rp($detail['utang_sisa']) ?></b></span><span>Tenor: <b><?= (int) $detail['tenor'] ?> hari</b></span>
          <?php else: ?>
            <span>Uang Diterima Kasir: <b>Rp <?= $rp($detail['jumlah_bayar']) ?> (<?= esc(ucfirst($detail['kat_metode'])) ?>)</b></span>
            <span>Kembalian Diberikan: <b>Rp <?= $rp($detail['kembalian']) ?></b></span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <aside>
      <div class="pv">
        <h4 class="serif">Pratinjau Struk Kasir <em>80mm Paper</em></h4>
        <div class="struk">
          <div class="c"><b><?= esc(strtoupper($namaToko)) ?></b>Pusat Sembako &amp; Kebutuhan Pokok<br><?= esc($alamat) ?><br>Telp/WA: <?= esc($telp) ?></div>
          <hr>
          <div class="rw"><span>No. TRX:</span><b><?= esc($detail['no_nota']) ?></b></div>
          <div class="rw"><span>Waktu :</span><span><?= date('d/m/Y H:i', strtotime($detail['tanggal_penjualan'])) ?></span></div>
          <div class="rw"><span>Kasir :</span><span><?= esc($detail['kasir'] ?: '-') ?></span></div>
          <div class="rw"><span>Plgn :</span><span><?= esc($pelNama) ?></span></div>
          <hr>
          <?php foreach ($items as $it): ?>
            <div style="margin-bottom:4px"><b><?= esc($it['nama_barang']) ?></b>
              <div class="rw"><span><?= (float) $it['jumlah'] + 0 ?> <?= esc($it['sat_pendek']) ?> x <?= $rp($it['harga_satuan']) ?></span><span><?= $rp($it['subtotal']) ?></span></div></div>
          <?php endforeach; ?>
          <hr>
          <div class="rw"><span>Subtotal :</span><span><?= $rp($detail['subtotal']) ?></span></div>
          <div class="rw tt"><span>TOTAL :</span><span>Rp <?= $rp($detail['total_belanja']) ?></span></div>
          <?php if ($detail['kat_metode'] === 'tempo'): ?>
            <div class="rw"><span>Utang :</span><span><?= $rp($detail['utang_sisa']) ?></span></div>
          <?php else: ?>
            <div class="rw"><span><?= esc(ucfirst($detail['kat_metode'])) ?> :</span><span><?= $rp($detail['jumlah_bayar']) ?></span></div>
            <div class="rw"><span>Kembali :</span><span><?= $rp($detail['kembalian']) ?></span></div>
          <?php endif; ?>
          <hr>
          <div class="bar"></div>
          <div class="c" style="font-size:8px"><?= esc(str_replace('-', '', $detail['no_nota'])) ?>POS1</div>
          <div class="c" style="margin-top:6px"><b style="font-size:10px">TERIMA KASIH ATAS KUNJUNGAN ANDA</b><span style="font-size:9px">Barang yang sudah dibeli tidak dapat ditukar kecuali terdapat cacat pabrik pada hari pembelian yang sama.</span></div>
        </div>
        <button type="button" class="btn dark" style="width:100%;margin-top:10px" onclick="cetakStruk()">🖨 Cetak Struk Thermal Sekarang</button>
        <p style="text-align:center;font-size:9.5px;color:var(--mut);margin-top:6px">Otomatis terhubung: <?= esc($pos['printer']) ?></p>
      </div>
      <div class="note"><b><?= esc($namaToko) ?></b>Sistem POS Operasional Shift<br>Data transaksi yang tercatat adalah hak milik mutlak manajemen <?= esc($namaToko) ?>. Setiap pencetakan ulang struk akan tercatat di log audit sistem.</div>
    </aside>
  </section>
  <?php endif; ?>

  <!-- SOP -->
  <section class="panel sop" id="sop">
    <div class="sop-h">
      <div><h3 class="serif">🛡 SOP Integritas Pembukuan &amp; Cetak Struk Kasir <?= esc($namaToko) ?></h3>
        <p>Pedoman baku operasional kasir untuk menjaga akurasi kas fisik, stok gudang, dan integritas laporan keuangan.</p></div>
      <span class="code"><?= esc($pos['sop']) ?></span>
    </div>
    <div class="sg">
      <div><i>1</i><b>Validasi Fisik &amp; Nominal</b>Kasir wajib menghitung uang tunai fisik di depan pelanggan sebelum menekan tombol "Simpan Transaksi". Untuk pembayaran non-tunai, pastikan notifikasi status "Berhasil" muncul pada EDC atau layar tablet kasir.</div>
      <div><i>2</i><b>Transaksi Terkunci Permanen</b>Begitu nomor TRX terbit, nota tidak dapat dihapus ataupun ditimpa nilainya. Jika terjadi kelalaian salah input item atau jumlah, segera buat laporan "Koreksi Kasir" kepada Supervisor atau Owner.</div>
      <div><i>3</i><b>Audit Akun Kasir Bersama</b>Terminal POS meja kasir menggunakan akun bersama ("<?= esc($pos['akun']) ?>"). Setiap pergantian jam istirahat atau pergantian shift, kasir wajib melakukan input serah terima petugas pada catatan shift.</div>
      <div><i>4</i><b>Rekonsiliasi Kas Laci</b>Pada pukul <?= $batas ?>:00 WIB (akhir shift pagi), kasir wajib mencetak "Rekap Kasir Shift" dan menghitung total uang tunai fisik laci. Nilai tunai wajib tepat sama dengan total di riwayat transaksi POS.</div>
    </div>
  </section>

</div>
<!-- ============ MODAL REKAP SHIFT ============ -->
<dialog id="dlgRekap">
  <h3 class="serif">Rekap Kasir Shift</h3>
  <p class="m"><?= esc($pos['terminal']) ?> • <?= esc($pos['akun']) ?> • <?= esc($tglI($tglRekap, true)) ?> • Pembagian shift pukul <?= $batas ?>:00 WIB</p>
  <table>
    <thead><tr><th>SHIFT</th><th class="num">TRX</th><th class="num">OMZET</th><th class="num">TUNAI</th><th class="num">NON-TUNAI</th><th class="num">TEMPO</th></tr></thead>
    <tbody>
    <?php $sum = ['n' => 0, 'omzet' => 0, 'tunai' => 0, 'nontunai' => 0, 'tempo' => 0];
    foreach ($rekap as $r): foreach ($sum as $k => $_) $sum[$k] += (float) $r[$k]; ?>
      <tr><td><b><?= esc($r['shift']) ?></b></td><td class="num"><?= (int) $r['n'] ?></td><td class="num"><?= $rp($r['omzet']) ?></td><td class="num"><?= $rp($r['tunai']) ?></td><td class="num"><?= $rp($r['nontunai']) ?></td><td class="num"><?= $rp($r['tempo']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (! $rekap): ?><tr><td colspan="6" class="empty">Belum ada transaksi pada tanggal ini.</td></tr>
    <?php else: ?><tr><td><b>Total</b></td><td class="num"><?= (int) $sum['n'] ?></td><td class="num"><?= $rp($sum['omzet']) ?></td><td class="num"><?= $rp($sum['tunai']) ?></td><td class="num"><?= $rp($sum['nontunai']) ?></td><td class="num"><?= $rp($sum['tempo']) ?></td></tr><?php endif; ?>
    </tbody>
  </table>
  <p class="m" style="margin-top:10px">Nilai tunai harus sama dengan hitungan uang fisik di laci. Jika selisih, laporkan ke Supervisor atau Owner.</p>
  <div class="row"><button class="btn" type="button" onclick="document.getElementById('dlgRekap').close()">Tutup</button><button class="btn dark" type="button" onclick="printMode('pr-rekap')">Cetak Rekap</button></div>
</dialog>

<style>
/* Pratinjau struk 80 mm */
.struk {
    width: 80mm;
    max-width: 100%;
    box-sizing: border-box;
    margin: 0 auto;
    padding: 4mm;
    background: #fff;
    color: #111;
    font-family: "Courier New", Courier, monospace;
    font-size: 12px;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.struk .c {
    display: block;
    text-align: center;
    margin-bottom: 5px;
}
.struk .c b {
    display: block;
    font-size: 15px;
    font-weight: 800;
}
.struk hr {
    border: 0;
    border-top: 1px dashed #888;
    margin: 8px 0;
}
.struk .rw {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 7px;
    width: 100%;
    margin: 2px 0;
}
.struk .rw > :first-child {
    min-width: 0;
}
.struk .rw > :last-child {
    text-align: right;
    overflow-wrap: anywhere;
}
.struk .tt {
    margin-top: 4px;
    font-weight: 800;
}
.struk .bar {
    width: 82%;
    height: 36px;
    margin: 10px auto 7px;
    background: repeating-linear-gradient(
        90deg,
        #000 0, #000 2px,
        #fff 2px, #fff 4px,
        #000 4px, #000 5px,
        #fff 5px, #fff 7px
    );
}
@media print {
    @page { margin: 0; }
}
</style>

<script>
/*
 * Cetak struk di jendela terpisah.
 * Lebar kertas 80 mm dan tinggi dihitung dari tinggi isi struk,
 * sehingga jumlah barang menentukan panjang kertas secara otomatis.
 */
function cetakStruk() {
    const source = document.querySelector('.struk');

    if (!source) {
        alert('Pratinjau struk tidak ditemukan.');
        return;
    }

    const printWindow = window.open('', '_blank', 'width=420,height=720');

    if (!printWindow) {
        alert('Pop-up diblokir. Izinkan pop-up untuk situs localhost.');
        return;
    }

    const receipt = source.cloneNode(true);
    const html = `<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Struk Kasir</title>
<style>
* { box-sizing: border-box; }
html, body {
    width: 80mm;
    margin: 0;
    padding: 0;
    background: #fff;
    color: #000;
}
body {
    font-family: "Courier New", Courier, monospace;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
.struk {
    display: block;
    width: 80mm;
    max-width: 80mm;
    margin: 0;
    padding: 4mm;
    background: #fff;
    color: #000;
    font-family: "Courier New", Courier, monospace;
    font-size: 12px;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.c {
    display: block;
    text-align: center;
    margin-bottom: 5px;
}
.c b {
    display: block;
    font-size: 15px;
    font-weight: 800;
}
hr {
    border: 0;
    border-top: 1px dashed #777;
    margin: 8px 0;
}
.rw {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 7px;
    width: 100%;
    margin: 2px 0;
}
.rw > :first-child { min-width: 0; }
.rw > :last-child {
    text-align: right;
    overflow-wrap: anywhere;
}
.tt { margin-top: 4px; font-weight: 800; }
.bar {
    width: 82%;
    height: 36px;
    margin: 10px auto 7px;
    background: repeating-linear-gradient(
        90deg,
        #000 0, #000 2px,
        #fff 2px, #fff 4px,
        #000 4px, #000 5px,
        #fff 5px, #fff 7px
    );
}
@page { size: 80mm 150mm; margin: 0; }
@media print {
    html, body {
        width: 80mm !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .struk {
        width: 80mm !important;
        max-width: 80mm !important;
        margin: 0 !important;
        padding: 4mm !important;
    }
}
</style>
</head>
<body></body>
</html>`;

    printWindow.document.open();
    printWindow.document.write(html);
    printWindow.document.close();

    printWindow.addEventListener('load', function () {
        const body = printWindow.document.body;
        body.appendChild(printWindow.document.importNode(receipt, true));

        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                const receiptElement = body.querySelector('.struk');
                const heightPx = receiptElement.getBoundingClientRect().height;
                const heightMm = Math.ceil((heightPx * 25.4 / 96) + 2);
                const pageStyle = printWindow.document.createElement('style');

                pageStyle.textContent =
                    '@page { size: 80mm ' + heightMm + 'mm; margin: 0; }';
                printWindow.document.head.appendChild(pageStyle);

                setTimeout(function () {
                    printWindow.focus();
                    printWindow.print();
                }, 200);
            });
        });
    });

    printWindow.addEventListener('afterprint', function () {
        printWindow.close();
    });
}

function printMode(mode) {
    if (mode === 'pr-struk') {
        cetakStruk();
        return;
    }

    document.body.classList.add(mode);
    window.print();
}

window.addEventListener('afterprint', function () {
    document.body.classList.remove('pr-struk', 'pr-rekap');
});

function cetakRekap() {
    document.getElementById('dlgRekap').showModal();
}

<?php if ($cetak && $detail): ?>
window.addEventListener('load', function () {
    setTimeout(cetakStruk, 400);
});
<?php endif; ?>
</script>

<?= $this->endSection() ?>
