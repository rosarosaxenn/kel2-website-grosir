<?= $this->extend('layouts/karyawan') ?>
<?php
$title = 'Barang Rusak';
$aktif = 'barang-rusak';
?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/barang-rusak.css?v=2') ?>">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    theme: {
        extend: {
            colors: {
                ink: '#2B1B6E',
                cream: '#FFF6EA',
                gold: '#F7C948',
                sand: '#FBEFE2'
            },
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
                serif: ['Playfair Display', 'serif']
            }
        }
    }
};
</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<?php
$bln = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tgl = static function ($d, $jam = false) use ($bln) {
    if (! $d) return '-';
    $t = strtotime($d);
    return date('j', $t) . ' ' . $bln[(int) date('n', $t) - 1] . ' ' . date('Y', $t) . ($jam ? ', ' . date('H:i', $t) . ' WIB' : '');
};
$q = static fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
$rp = static fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$kond = static function ($r) use ($tgl) {
    if ($r['jenis'] === 'kedaluwarsa') return $r['tanggal_exp'] ? 'EXP: ' . $tgl($r['tanggal_exp']) : 'Kedaluwarsa';
    $s = trim(preg_split('/[.,\n]/', $r['alasan'])[0]);
    return mb_strlen($s) > 24 ? mb_substr($s, 0, 24) . '…' : $s;
};
$statusTxt = ['menunggu_pemeriksaan' => 'Menunggu Pemeriksaan', 'menunggu_penanganan' => 'Menunggu Penanganan', 'selesai' => 'Selesai Ditangani', 'ditolak' => 'Ditolak'];
$chip = static function ($s) use ($statusTxt) {
    $c = ['menunggu_pemeriksaan' => 'bg-gold text-ink', 'menunggu_penanganan' => 'bg-gold text-ink', 'selesai' => 'bg-stone-200 text-stone-700', 'ditolak' => 'bg-red-100 text-red-700'][$s] ?? 'bg-stone-200 text-stone-700';
    $i = $s === 'selesai' ? '✓ ' : ($s === 'ditolak' ? '✕ ' : '● ');
    return '<span class="px-2 py-1 rounded-full text-[11px] font-semibold ' . $c . '">' . $i . ($statusTxt[$s] ?? $s) . '</span>';
};

// Status penanganan mengikuti keputusan yang disimpan Owner pada kolom tindakan.
$chipPenanganan = static function ($r) use ($chip, $statusTxt) {
    $penanganan = trim((string) ($r['penanganan'] ?? ''));

    $keputusan = [
        'dimusnahkan' => 'Dimusnahkan / Dibuang',
        'digunakan_sendiri' => 'Digunakan Sendiri',
        'retur_supplier' => 'Retur Supplier',
        'Pemusnahan Fisik' => 'Pemusnahan Fisik',
        'Digunakan Internal' => 'Digunakan Internal',
        'Retur Supplier' => 'Retur Supplier',
    ];

    if ($penanganan !== '') {
        $label = $keputusan[$penanganan] ?? $penanganan;
        $kelas = in_array($penanganan, ['dimusnahkan', 'Pemusnahan Fisik'], true)
            ? 'bg-red-100 text-red-700'
            : 'bg-stone-200 text-stone-700';

        return '<span class="px-2 py-1 rounded-full text-[11px] font-semibold ' . $kelas . '">✓ ' . esc($label) . '</span>';
    }

    if (($r['status'] ?? '') === 'menunggu_penanganan') {
        return '<span class="px-2 py-1 rounded-full text-[11px] font-semibold bg-gold text-ink">● Menunggu Keputusan Owner</span>';
    }

    return $chip($r['status'] ?? '');
};

// $base dikirim controller: 'karyawan/barang-rusak' atau 'pemilik/barang-rusak'
$hal  = site_url($base);
$pref = $role === 'pemilik' ? 'pemilik' : 'karyawan';

$url = static function (array $ov = []) use ($f, $page, $hal) {
    $p = array_filter(array_merge($f, ['page' => $page], $ov), static fn ($v) => $v !== '' && $v !== null && $v !== 'semua' && $v !== 1);
    return $hal . ($p ? '?' . http_build_query($p) : '');
};
$jmlHal = max(1, (int) ceil($total / $per));
$e = $edit ?? [];
$val = static fn ($k, $dflt = '') => old($k, $e[$k] ?? $dflt, false);

?>
    <div class="barang-rusak-page p-6 w-full space-y-6">

      <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="font-serif text-4xl text-ink font-bold">Barang Rusak</h1>
          <p class="text-xs text-gray-600 max-w-xl mt-1">Kelola pencatatan barang rusak dan kedaluwarsa, pantau kondisi persediaan, serta dokumentasikan proses penanganannya secara akurat demi transparansi stok toko &amp; gudang.</p></div>
        <div class="flex flex-col gap-2 w-44"><a href="#riwayat" class="text-center px-3 py-2 rounded-lg bg-white border text-xs">↺ Riwayat Penanganan</a>
          <a href="#formulir" class="text-center px-3 py-2 rounded-lg bg-ink text-white text-xs font-semibold">⊕ Catat Barang Rusak</a></div>
      </div>

      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border p-5"><div class="text-[11px] tracking-wide text-gray-500">TOTAL RUSAK</div><div class="font-serif text-4xl text-ink font-bold"><?= (int) $stat['rusak'] ?></div>
          <div class="flex justify-between text-[11px] text-gray-500 mt-3"><span>Catatan aktif <?= $bln[(int) date('n') - 1] ?></span><span class="bg-sand rounded px-2"><?= (int) $stat['rusak'] ?> Item</span></div></div>
        <div class="bg-ink text-white rounded-2xl p-5"><div class="text-[11px] tracking-wide text-white/70">KEDALUWARSA</div><div class="font-serif text-4xl font-bold"><?= (int) $stat['exp'] ?></div>
          <div class="flex justify-between text-[11px] text-white/70 mt-3"><span>Melewati masa simpan</span><span class="bg-white/15 rounded px-2"><?= (int) $stat['exp'] ?> Item</span></div></div>
        <div class="bg-white rounded-2xl border p-5"><div class="text-[11px] tracking-wide text-gray-500">MENUNGGU AKSI</div><div class="font-serif text-4xl text-ink font-bold"><?= (int) $stat['menunggu'] ?></div>
          <div class="flex justify-between text-[11px] text-gray-500 mt-3"><span>Butuh putusan Owner</span><span class="bg-gold text-ink font-semibold rounded-full px-2">Prioritas</span></div></div>
        <div class="bg-white rounded-2xl border p-5"><div class="text-[11px] tracking-wide text-gray-500">ESTIMASI KERUGIAN</div><div class="font-serif text-3xl text-ink font-bold"><?= $rp($stat['rugi']) ?></div>
          <div class="flex justify-between text-[11px] text-gray-500 mt-3"><span>Kalkulasi modal HPP</span><span class="bg-sand rounded px-2">Bulan Berjalan</span></div></div>
      </div>

      <section class="bg-ink text-white rounded-2xl p-5">
        <div class="font-serif text-xl">🛡 Panduan Pencatatan &amp; Standar Operasional Penanganan</div>
        <p class="text-xs text-white/70 mb-4">Alur fisik dan audit mutasi buku inventaris Grosir Bu Dewi untuk menjaga keakuratan neraca persediaan.</p>
        <div class="grid md:grid-cols-4 gap-3 text-xs">
          <?php foreach ([['01', 'Identifikasi Barang', 'Catat nama barang, SKU, kategori, jumlah riil, lokasi persediaan (toko/gudang), dan kondisi fisik yang ditemukan.'],
              ['02', 'Dokumentasi Kerusakan', 'Lampirkan bukti foto kondisi fisik dan cantumkan alasan pasti kerusakan atau tanggal lewat kedaluwarsa.'],
              ['03', 'Pemeriksaan Owner', 'Owner meninjau verifikasi di lapangan dan menentukan status: dimusnahkan/dibuang atau digunakan sendiri.'],
              ['04', 'Pembaruan Persediaan', 'Stok fisik dan buku mutasi berkurang otomatis hanya setelah Owner memvalidasi dan mengonfirmasi tindakan.']] as [$sn, $sj, $sd]): ?>
            <div class="bg-white/10 rounded-xl p-3"><div class="text-gold font-semibold"><?= $sn ?> <?= $sj ?></div><p class="text-white/75 mt-1"><?= $sd ?></p></div>
          <?php endforeach ?></div>
      </section>

      <section class="bg-white rounded-2xl border p-4">
        <div class="flex flex-wrap gap-2 mb-3">
          <?php foreach (['semua' => ['Semua Barang', $tab['semua']], 'rusak' => ['Barang Rusak', $tab['rusak']], 'kedaluwarsa' => ['Barang Kedaluwarsa', $tab['kedaluwarsa']], 'menunggu' => ['Menunggu Penanganan', $tab['menunggu']]] as $k => [$l, $n]): ?>
            <a href="<?= $url(['tab' => $k, 'page' => 1, 'pilih' => '']) ?>" class="px-4 py-2 rounded-lg text-xs <?= $f['tab'] === $k ? 'bg-gold text-ink font-semibold' : 'bg-sand' ?>"><?= $l ?> (<?= (int) $n ?>)</a>
          <?php endforeach ?></div>
        <form method="get" action="<?= $hal ?>" class="flex flex-wrap gap-2 items-center">
          <input type="hidden" name="tab" value="<?= esc($f['tab']) ?>">
          <input name="q" value="<?= esc($f['q']) ?>" placeholder="Pencarian nama produk, batch, atau SKU" class="bg-sand rounded-lg px-3 py-2 text-xs w-64">
          <input type="date" name="tanggal" value="<?= esc($f['tanggal']) ?>" title="Semua Tanggal" class="bg-sand rounded-lg px-3 py-2 text-xs">
          <select name="lokasi" class="bg-sand rounded-lg px-3 py-2 text-xs"><option value="">Semua Lokasi</option><option value="toko" <?= $f['lokasi'] === 'toko' ? 'selected' : '' ?>>Toko</option><option value="gudang" <?= $f['lokasi'] === 'gudang' ? 'selected' : '' ?>>Gudang</option></select>
          <select name="status" class="bg-sand rounded-lg px-3 py-2 text-xs"><option value="">Semua Status</option>
            <?php foreach ($statusTxt as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select>
          <a href="<?= $hal ?>" class="px-4 py-2 rounded-lg bg-sand text-xs">Reset</a>
          <button class="px-4 py-2 rounded-lg bg-gold text-ink text-xs font-semibold">Terapkan</button>
        </form>
      </section>

      <section class="bg-sand rounded-2xl border overflow-hidden">
        <div class="flex justify-between items-center px-5 py-3"><div class="font-serif text-lg text-ink font-bold">Daftar Barang Rusak &amp; Kedaluwarsa <span class="ml-2 text-[10px] bg-gold rounded px-2 font-sans">Aktif</span></div>
          <div class="text-xs text-gray-600">Menampilkan <?= $total ? ($page - 1) * $per + 1 : 0 ?> - <?= min($page * $per, $total) ?> dari <?= $total ?> item tercatat</div></div>
        <div class="overflow-x-auto"><table class="w-full text-xs bg-white">
          <thead class="bg-sand text-gray-500 text-left text-[10px] tracking-wide"><tr><th class="p-3">INFORMASI BARANG</th><th>KATEGORI</th><th>JUMLAH</th><th>LOKASI</th><th>TGL CATAT</th><th>KONDISI</th><th>STATUS PENANGANAN</th><th class="text-center">AKSI</th></tr></thead>
          <?php foreach ($rows as $r): $sel = $detail && (int) $detail['id'] === (int) $r['id']; $edt = in_array($r['status'], ['menunggu_pemeriksaan', 'menunggu_penanganan'], true); ?>
          <tr class="border-t <?= $sel ? 'bg-yellow-50' : '' ?>">
            <td class="p-3"><div class="flex items-center gap-2"><span class="w-9 h-9 rounded-lg bg-sand text-ink font-bold text-[10px] flex items-center justify-center"><?= esc(mb_strtoupper(mb_substr($r['nama'], 0, 3))) ?></span>
              <div><div class="font-semibold"><?= esc($r['nama']) ?></div><div class="text-[10px] text-gray-500">SKU: <?= esc($r['sku']) ?></div></div></div></td>
            <td><?= esc($r['kategori']) ?></td><td class="font-bold"><?= $q($r['jumlah']) ?> <?= esc($r['satuan']) ?></td>
            <td><span class="bg-sand rounded px-2 py-0.5"><?= $r['lokasi'] === 'gudang' ? 'Gudang' : 'Toko' ?></span></td><td><?= $tgl($r['tanggal_catat']) ?></td>
            <td><span class="px-2 py-1 rounded-full text-[10px] font-semibold <?= $r['status'] === 'selesai' ? 'bg-stone-200 text-stone-700' : 'bg-red-100 text-red-700' ?>"><?= esc($kond($r)) ?></span></td>
            <td><?= $chipPenanganan($r) ?></td>
            <td class="text-center whitespace-nowrap"><a title="Lihat detail" href="<?= $url(['pilih' => $r['id']]) ?>#detail" class="inline-block px-1.5 py-1 rounded <?= $sel ? 'bg-ink text-white' : '' ?>">👁</a>
              <?php if ($edt): ?><a title="Ubah" href="<?= $hal ?>?edit=<?= $r['id'] ?>#formulir" class="px-1.5">✎</a><?php else: ?><a title="Dokumen" href="<?= $url(['pilih' => $r['id']]) ?>#detail" class="px-1.5">📄</a><?php endif ?></td></tr>
          <?php endforeach ?>
          <?php if (! $rows): ?><tr><td colspan="8" class="p-6 text-center text-gray-500">Belum ada catatan yang cocok dengan filter.</td></tr><?php endif ?>
        </table></div>
        <div class="flex justify-between items-center px-5 py-3 text-xs text-gray-600"><span>Menampilkan baris <?= $total ? ($page - 1) * $per + 1 : 0 ?> sampai <?= min($page * $per, $total) ?> dari total <?= $total ?> pencatatan</span>
          <div class="flex gap-1"><a href="<?= $url(['page' => max(1, $page - 1)]) ?>" class="w-7 h-7 rounded border bg-white flex items-center justify-center">‹</a>
            <?php for ($i = 1; $i <= $jmlHal; $i++): ?><a href="<?= $url(['page' => $i]) ?>" class="w-7 h-7 rounded flex items-center justify-center <?= $i === $page ? 'bg-ink text-white' : 'bg-white border' ?>"><?= $i ?></a><?php endfor ?>
            <a href="<?= $url(['page' => min($jmlHal, $page + 1)]) ?>" class="w-7 h-7 rounded border bg-white flex items-center justify-center">›</a></div></div>
      </section>

      <?php if ($detail): $d = $detail; $edtD = in_array($d['status'], ['menunggu_pemeriksaan', 'menunggu_penanganan'], true); ?>
      <section id="detail" class="grid lg:grid-cols-5 gap-4">
        <div class="lg:col-span-3 bg-white rounded-2xl border p-5 flex flex-col">
          <div class="flex flex-wrap items-center gap-2 mb-1"><span class="bg-ink text-white text-[10px] rounded px-2 py-0.5">Terpilih</span><span class="text-[11px] text-gray-500">ID Catatan: <?= esc($d['kode_catatan']) ?></span><span class="ml-auto"><?= $chipPenanganan($d) ?></span></div>
          <h2 class="font-serif text-2xl text-ink font-bold"><?= esc($d['nama']) ?></h2>
          <div class="bg-sand rounded-xl p-4 mt-3 grid sm:grid-cols-2 gap-3 text-xs">
            <div><div class="text-[10px] text-gray-500">KATEGORI KOMODITAS</div><b><?= esc($d['kategori']) ?></b></div>
            <div><div class="text-[10px] text-gray-500">JUMLAH FISIK <?= $d['jenis'] === 'rusak' ? 'RUSAK' : 'KEDALUWARSA' ?></div><b><?= $q($d['jumlah']) ?> <?= esc($d['satuan']) ?></b></div>
            <div><div class="text-[10px] text-gray-500">LOKASI PENEMUAN</div><b><?= $d['lokasi'] === 'gudang' ? 'Gudang Penyimpanan' : 'Toko (Area Jual)' ?></b></div>
            <div><div class="text-[10px] text-gray-500">WAKTU PENCATATAN</div><b><?= $tgl($d['created_at'], true) ?></b></div>
            <div class="sm:col-span-2 border-t pt-2"><div class="text-[10px] text-gray-500">KETERANGAN KONDISI &amp; PENYEBAB</div>
              <?= $d['jenis'] === 'kedaluwarsa' ? 'Barang Kedaluwarsa' . ($d['tanggal_exp'] ? ' (EXP ' . $tgl($d['tanggal_exp']) . ')' : '') : 'Barang Rusak' ?>: <?= esc($d['alasan']) ?>
              <?php if ($d['catatan']): ?><div class="text-gray-600 mt-1">Catatan petugas: <?= esc($d['catatan']) ?></div><?php endif ?></div>
            <div class="sm:col-span-2 flex justify-between items-center border-t pt-2"><span>Estimasi Nilai Kerugian Modal (HPP):</span>
              <span class="font-serif text-xl text-red-700 font-bold"><?= $rp($d['nilai_kerugian']) ?> <span class="text-[10px] text-gray-500 font-sans">(@ <?= $rp($d['harga_beli_saat']) ?>)</span></span></div>
          </div>
          <div class="mt-4"><div class="text-[10px] text-gray-500 mb-2">DOKUMENTASI BUKTI FISIK DI LAPANGAN</div>
            <div class="grid grid-cols-2 gap-3"><?php foreach ($fotos as $ft): ?>
              <a href="<?= base_url('uploads/rusak/' . $ft['path']) ?>" target="_blank" class="relative block rounded-xl overflow-hidden h-28 bg-stone-200">
                <img src="<?= base_url('uploads/rusak/' . $ft['path']) ?>" alt="" class="w-full h-full object-cover"><span class="absolute bottom-0 left-0 right-0 bg-black/55 text-white text-[10px] px-2 py-1 truncate"><?= esc($ft['nama_asli']) ?></span></a>
            <?php endforeach ?><?php if (! $fotos): ?><div class="col-span-2 text-xs text-gray-500">Belum ada foto.</div><?php endif ?></div></div>
          <div class="mt-auto pt-4 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 border-t mt-4">
            <span>ⓘ <?= $d['diverifikasi_oleh'] ? 'Catatan diverifikasi oleh ' . esc($d['diverifikasi_oleh']) . ' pada ' . $tgl($d['diverifikasi_at'], true) . '.' : 'Dicatat oleh ' . esc($d['dicatat_oleh']) . '. Catatan belum diverifikasi.' ?></span>
            <span class="flex gap-2">
              <?php if ($d['status'] === 'menunggu_pemeriksaan'): ?><form method="post" action="<?= site_url($base . '/verifikasi/' . $d['id']) ?>"><?= csrf_field() ?><button class="px-3 py-1.5 rounded-lg bg-ink text-white font-semibold">✓ Verifikasi Catatan</button></form><?php endif ?>
              <?php if ($edtD): ?><a href="<?= $hal ?>?edit=<?= $d['id'] ?>#formulir" class="px-3 py-1.5 rounded-lg border">✎ Ubah Catatan</a><?php endif ?></span></div>
        </div>

        <div class="lg:col-span-2 bg-sand rounded-2xl border p-5">
          <div class="flex justify-between items-center mb-3"><div class="font-serif text-xl text-ink font-bold">⚖ Tindakan Owner</div><span class="text-[10px] bg-ink text-white rounded px-2 py-0.5">OTORISASI</span></div>
          <?php $final = in_array($d['status'], ['selesai', 'ditolak'], true); $bisa = $role === 'pemilik' && $d['status'] === 'menunggu_penanganan'; ?>
          <form method="post" class="space-y-3 text-xs"><?= csrf_field() ?>
            <div class="bg-white rounded-xl p-3"><div class="flex justify-between"><span class="text-[10px] text-gray-500">TANGGAL PEMERIKSAAN</span><b><?= $tgl($d['tanggal_pemeriksaan'] ?: date('Y-m-d')) ?><?= $d['tanggal_pemeriksaan'] ? '' : ' (Hari Ini)' ?></b></div>
              <div class="font-semibold mt-2 mb-1">Catatan Verifikasi Owner</div>
              <textarea name="catatan_owner" rows="3" <?= $bisa ? '' : 'readonly' ?> placeholder="Tulis hasil pemeriksaan fisik..." class="w-full bg-sand rounded-lg p-2 <?= $bisa ? '' : 'opacity-70' ?>"><?= esc($d['catatan_owner'] ?? '') ?></textarea>
              <div class="font-semibold mt-3 mb-1">Pilih Status Penanganan Akhir:</div>
              <?php foreach (['digunakan_sendiri' => ['Digunakan Sendiri', 'Dipakai untuk kebutuhan dapur internal rumah tangga / karyawan.'], 'dimusnahkan' => ['Dimusnahkan / Dibuang', 'Dibuang dari inventaris toko &amp; gudang, dicatat sebagai kerugian persediaan.']] as $k => [$l, $ds]): ?>
                <label class="flex gap-2 items-start bg-sand rounded-lg p-2 mb-2 <?= ($d['penanganan'] ?? 'dimusnahkan') === $k ? 'ring-1 ring-ink' : '' ?>"><input type="radio" name="penanganan" value="<?= $k ?>" <?= ($d['penanganan'] ?? 'dimusnahkan') === $k ? 'checked' : '' ?> <?= $bisa ? '' : 'disabled' ?> class="mt-1">
                  <span><b><?= $l ?></b><br><span class="text-gray-500"><?= $ds ?></span></span></label><?php endforeach ?></div>
            <div class="bg-white rounded-xl p-3"><div class="text-[10px] text-gray-500 mb-2">RIWAYAT LOG PENANGANAN</div>
              <?php foreach ($logs as $lg): ?><div class="flex gap-2 mb-1"><span class="text-gold">●</span><span><b><?= date('H:i', strtotime($lg['waktu'])) ?></b> · <?= esc($lg['aktor']) ?> <?= esc($lg['aksi']) ?></span></div><?php endforeach ?>
              <?php if ($d['status'] === 'menunggu_penanganan'): ?><div class="flex gap-2"><span class="text-ink">●</span><b>Menunggu eksekusi &amp; konfirmasi pemutihan stok</b></div><?php endif ?></div>
            <?php if (! $final): ?>
              <button formaction="<?= site_url($base . '/otorisasi/' . $d['id']) ?>" <?= $bisa ? '' : 'disabled' ?> onclick="return confirm('Stok akan dipotong. Lanjutkan?')" class="w-full py-3 rounded-xl bg-ink text-white font-semibold <?= $bisa ? '' : 'opacity-40 cursor-not-allowed' ?>">✓ Konfirmasi &amp; Perbarui Stok (Potong <?= $q($d['jumlah']) ?> <?= esc($d['satuan']) ?>)</button>
              <button formaction="<?= site_url($base . '/tolak/' . $d['id']) ?>" <?= $bisa ? '' : 'disabled' ?> class="w-full py-3 rounded-xl bg-white border text-red-600 font-semibold <?= $bisa ? '' : 'opacity-40 cursor-not-allowed' ?>">✕ Tolak Catatan (Kembalikan ke Stok Normal)</button>
              <?php if (! $bisa): ?><p class="text-[11px] text-gray-500"><?= $role !== 'pemilik' ? 'Tombol otorisasi hanya aktif untuk akun Owner.' : 'Catatan harus diverifikasi terlebih dahulu sebelum diputuskan.' ?></p><?php endif ?>
            <?php else: ?><div class="p-3 rounded-xl <?= $d['status'] === 'selesai' ? 'bg-stone-200' : 'bg-red-100 text-red-700' ?> font-semibold"><?= $d['status'] === 'selesai' ? '✓ Penanganan selesai, stok sudah diperbarui.' : '✕ Catatan ditolak, stok tetap normal.' ?></div><?php endif ?>
          </form>
        </div>
      </section>
      <?php endif ?>

      <section id="formulir" class="bg-white rounded-2xl border p-6">
        <div class="flex justify-between items-start mb-4"><div><div class="font-serif text-2xl text-ink font-bold">📝 <?= $edit ? 'Ubah Catatan ' . esc($edit['kode_catatan']) : 'Catat Barang Rusak / Kedaluwarsa Baru' ?></div>
          <p class="text-xs text-gray-500">Lengkapi data komoditas secara detail untuk proses telaah dan otorisasi persediaan.</p></div>
          <span class="text-[10px] bg-sand rounded-full px-3 py-1 text-gray-500">Formulir Inventaris Grosir</span></div>
        <form method="post" enctype="multipart/form-data" action="<?= site_url($base . '/simpan') ?>" class="space-y-4 text-xs" id="frm"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
          <div class="grid md:grid-cols-3 gap-4">
            <label class="font-semibold">Pilih Barang dari Master Data
              <select name="barang_id" id="barang" required class="mt-1 w-full bg-sand rounded-lg px-3 py-2 font-normal"><option value="">-- Pilih Komoditas --</option>
                <?php foreach ($master as $b): ?><option value="<?= $b['id'] ?>" data-kat="<?= esc($b['kategori']) ?>" data-sat="<?= esc($b['satuan']) ?>" data-toko="<?= $b['stok_toko'] ?>" data-gudang="<?= $b['stok_gudang'] ?>" <?= (string) $val('barang_id') === (string) $b['id'] ? 'selected' : '' ?>><?= esc($b['sku'] . ' - ' . $b['nama']) ?></option><?php endforeach ?></select></label>
            <label class="font-semibold">Kategori Barang<input id="kat" readonly placeholder="Terisi otomatis sesuai SKU" class="mt-1 w-full bg-sand/60 rounded-lg px-3 py-2 font-normal"></label>
            <label class="font-semibold">Jumlah Rusak / Expired
              <div class="mt-1 flex bg-sand rounded-lg"><input name="jumlah" type="number" step="0.001" min="0.001" required value="<?= esc($val('jumlah')) ?>" placeholder="0" class="flex-1 bg-transparent px-3 py-2 font-normal"><span id="sat" class="px-3 py-2 text-gray-500 font-normal">Unit / Pcs</span></div>
              <span id="stokinfo" class="text-[10px] text-gray-500 font-normal"></span></label>
          </div>
          <div class="grid md:grid-cols-3 gap-4">
            <div class="font-semibold">Lokasi Stok Ditemukan<div class="mt-1 flex gap-2 font-normal">
              <?php foreach (['toko' => 'Toko (Area Jual)', 'gudang' => 'Gudang Penyimpanan'] as $k => $l): ?><label class="flex-1 flex items-center gap-2 bg-sand rounded-lg px-3 py-2"><input type="radio" name="lokasi" value="<?= $k ?>" <?= $val('lokasi', 'toko') === $k ? 'checked' : '' ?>><?= $l ?></label><?php endforeach ?></div></div>
            <label class="font-semibold">Tanggal Pencatatan<input type="date" name="tanggal_catat" required value="<?= esc($val('tanggal_catat', date('Y-m-d'))) ?>" class="mt-1 w-full bg-sand rounded-lg px-3 py-2 font-normal"></label>
            <label class="font-semibold">Jenis Kondisi
              <select name="jenis" id="jenis" class="mt-1 w-full bg-sand rounded-lg px-3 py-2 font-normal">
                <option value="rusak" <?= $val('jenis') === 'rusak' ? 'selected' : '' ?>>Barang Rusak (Fisik / Kemasan / Kaleng)</option>
                <option value="kedaluwarsa" <?= $val('jenis') === 'kedaluwarsa' ? 'selected' : '' ?>>Barang Kedaluwarsa (Melewati EXP)</option></select></label>
          </div>
          <div id="boxExp" class="hidden max-w-xs"><label class="font-semibold">Tanggal Kedaluwarsa (EXP)<input type="date" name="tanggal_exp" value="<?= esc($val('tanggal_exp')) ?>" class="mt-1 w-full bg-sand rounded-lg px-3 py-2 font-normal"></label></div>
          <div class="grid md:grid-cols-2 gap-4">
            <label class="font-semibold">Alasan Kerusakan / Detail Tanggal Expired<textarea name="alasan" rows="3" required placeholder="Contoh: Tanggal EXP tertera 10 Mei 2026 atau Kaleng penyok akibat tertimpa karton beras..." class="mt-1 w-full bg-sand rounded-lg px-3 py-2 font-normal"><?= esc($val('alasan')) ?></textarea></label>
            <label class="font-semibold">Catatan Tambahan Petugas Kasir / Gudang<textarea name="catatan" rows="3" placeholder="Tambahkan keterangan seperti nama staf pencatat, rak spesifik, atau kondisi sekelilingnya..." class="mt-1 w-full bg-sand rounded-lg px-3 py-2 font-normal"><?= esc($val('catatan')) ?></textarea></label>
          </div>
          <div><div class="font-semibold mb-1">Unggah Bukti Foto Kondisi Fisik</div>
            <?php if ($editFotos): ?><div class="text-[11px] text-gray-500 mb-1">Foto tersimpan: <?= count($editFotos) ?> (unggah lagi jika ingin menambah).</div><?php endif ?>
            <label for="foto" class="block bg-sand rounded-xl py-8 text-center cursor-pointer"><div class="text-3xl">📷</div><b>Klik untuk ambil foto langsung atau unggah dari file</b>
              <div class="text-gray-500">Format JPG, PNG maksimal 5 MB per foto (Minimal 1 foto wajib)</div></label>
            <input type="file" id="foto" name="foto[]" accept="image/jpeg,image/png" capture="environment" multiple class="hidden" <?= $edit || $editFotos ? '' : 'data-wajib="1"' ?>>
            <div id="prev" class="flex flex-wrap gap-2 mt-2"></div></div>
          <div class="flex justify-end gap-2"><a href="<?= $hal ?>" id="batal" class="px-5 py-2.5 rounded-lg bg-sand">Batal &amp; Bersihkan</a>
            <button class="px-5 py-2.5 rounded-lg bg-ink text-white font-semibold">💾 <?= $edit ? 'Simpan Perubahan' : 'Simpan Catatan Baru' ?></button></div>
        </form>
      </section>

      <section id="riwayat" class="bg-sand rounded-2xl border overflow-hidden">
        <div class="flex justify-between items-center px-5 py-4"><div><div class="font-serif text-xl text-ink font-bold">☰ Riwayat Penanganan Selesai</div>
          <p class="text-xs text-gray-500">Daftar tindakan yang telah disetujui Owner dan telah memotong kartu stok inventaris.</p></div>
          <a href="<?= site_url($base . '/ekspor') ?>" class="px-3 py-2 rounded-lg bg-white border text-xs">⭳ Ekspor Laporan Audit</a></div>
        <div class="overflow-x-auto"><table class="w-full text-xs"><thead class="text-[10px] tracking-wide text-gray-500 text-left"><tr><th class="px-5 py-2">NAMA BARANG</th><th>JUMLAH</th><th>JENIS PENANGANAN</th><th>TGL PENANGANAN</th><th>STATUS AKHIR</th><th>CATATAN OWNER &amp; PEMBARUAN STOK</th></tr></thead>
          <?php foreach ($riwayat as $r): ?><tr class="border-t border-white/60"><td class="px-5 py-3"><b><?= esc($r['nama']) ?></b><div class="text-[10px] text-gray-500">SKU: <?= esc($r['sku']) ?></div></td>
            <td class="font-bold"><?= $q($r['jumlah']) ?> <?= esc($r['satuan']) ?></td>
            <td><span class="px-2 py-1 rounded-full font-semibold text-[10px] <?= $r['penanganan'] === 'dimusnahkan' ? 'bg-red-100 text-red-700' : 'bg-gold text-ink' ?>"><?= $r['penanganan'] === 'dimusnahkan' ? 'Dimusnahkan / Dibuang' : 'Digunakan Sendiri' ?></span></td>
            <td><?= $tgl($r['tanggal_pemeriksaan']) ?></td><td><span class="bg-stone-200 rounded px-2 py-0.5">✓ Selesai</span></td>
            <td class="max-w-xs"><?= esc($r['catatan_owner'] ?: '-') ?> Stok <?= esc($r['lokasi']) ?> berkurang <?= $q($r['jumlah']) ?> <?= esc($r['satuan']) ?> otomatis.</td></tr><?php endforeach ?>
          <?php if (! $riwayat): ?><tr><td colspan="6" class="px-5 py-5 text-gray-500">Belum ada penanganan yang selesai.</td></tr><?php endif ?></table></div>
      </section>

      <div class="bg-sand rounded-2xl border p-4 flex items-center gap-3 text-xs"><span class="text-xl">🛡</span>
        <div class="flex-1"><b>Prinsip Audit Persediaan Grosir Bu Dewi</b><br>1) Stok tidak berkurang saat dicatat oleh kasir; hanya berkurang setelah otorisasi Owner. 2) Tidak diizinkan menjual komoditas rusak/kedaluwarsa dalam promo apa pun demi menjaga mutu dan kepercayaan pelanggan.</div>
        <span class="bg-gold text-ink font-bold rounded-full px-3 py-2 text-[10px] text-center">SOP Aktif v2.4</span></div>
    </div>

<script>
const $ = id => document.getElementById(id);
function isiBarang() {
  const o = $('barang').selectedOptions[0], lok = document.querySelector('[name=lokasi]:checked').value;
  $('kat').value = o && o.value ? o.dataset.kat : ''; $('sat').textContent = o && o.value ? o.dataset.sat : 'Unit / Pcs';
  $('stokinfo').textContent = o && o.value ? 'Stok ' + lok + ' saat ini: ' + (+o.dataset[lok]) + ' ' + o.dataset.sat : '';
}
function jenis() { $('boxExp').classList.toggle('hidden', $('jenis').value !== 'kedaluwarsa'); }
$('barang').onchange = isiBarang; document.querySelectorAll('[name=lokasi]').forEach(r => r.onchange = isiBarang);
$('jenis').onchange = jenis; isiBarang(); jenis();
$('foto').onchange = e => {
  $('prev').innerHTML = '';
  [...e.target.files].forEach(f => {
    if (f.size > 5 * 1024 * 1024) { alert(f.name + ' lebih dari 5 MB.'); e.target.value = ''; $('prev').innerHTML = ''; return; }
    const im = document.createElement('img'); im.className = 'w-20 h-20 object-cover rounded-lg'; im.src = URL.createObjectURL(f); $('prev').appendChild(im);
  });
};
$('frm').onsubmit = e => { if ($('foto').dataset.wajib && !$('foto').files.length) { e.preventDefault(); alert('Minimal 1 foto bukti kondisi fisik wajib diunggah.'); } };
$('batal').onclick = e => { if (!<?= $edit ? 'true' : 'false' ?>) { e.preventDefault(); $('frm').reset(); $('prev').innerHTML = ''; isiBarang(); jenis(); } };
</script>
<?= $this->endSection() ?>
