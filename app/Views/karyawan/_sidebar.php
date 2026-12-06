<?php
/**
 * app/Views/karyawan/_sidebar.php  (dipakai bersama oleh halaman karyawan)
 * Pemanggilan: <?= view('karyawan/_sidebar', ['aktif' => 'pengaturan', 'badge' => $badge, 'nama' => $nama]) ?>
 */
helper('ikon');
$aktif = $aktif ?? '';
$badge = $badge ?? [];
$nama  = $nama ?? 'Karyawan';
$menu = [
    ['dashboard',  'Dashboard',         'karyawan/dashboard',         'dashboard', null],
    ['penjualan',  'Penjualan',         'karyawan/penjualan',         'cart',      null],
    ['barang',     'Data Barang',       'karyawan/barang',            'box',       null],
    ['persediaan', 'Persediaan',        'karyawan/persediaan',        'layers',    ((int) ($badge['menipis'] ?? 0) > 0) ? [(int) $badge['menipis'] . ' Menipis', ''] : null],
    ['pembelian',  'Pembelian',         'karyawan/pembelian',         'bag',       null],
    ['online',     'Pesanan Online',    'karyawan/pesanan-online',    'globe',     ['5 Baru', 'y']],
    ['whatsapp',   'Pesanan WhatsApp',  'karyawan/pesanan-whatsapp',  'message',   ['6 Chat', 'y']],
    ['pelanggan',  'Data Pelanggan',    'karyawan/pelanggan',         'users',     null],
    ['utang',      'Utang Pelanggan',   'karyawan/utang',             'wallet',    null],
    ['rusak',      'Barang Rusak',      'karyawan/barang-rusak',      'alert',     ((int) ($badge['exp'] ?? 0) > 0) ? [(int) $badge['exp'] . ' Exp', ''] : null],
    ['riwayat',    'Riwayat Transaksi', 'karyawan/riwayat-transaksi', 'receipt',   null],
    ['pengaturan', 'Pengaturan Akun',   'karyawan/pengaturan-akun',   'user-cog',  null],
];
?>
<aside class="side">
  <div class="brand"><div class="logo">GB</div><div><b>GROSIR BU DEWI</b><small>● KARYAWAN CONSOLE</small></div></div>
  <?php foreach ($menu as $m): ?>
    <a href="<?= site_url($m[2]) ?>" class="<?= $aktif === $m[0] ? 'on' : '' ?>" <?= $aktif === $m[0] ? 'aria-current="page"' : '' ?>>
      <span class="ti"><?= ikon($m[3], 17) ?><?= esc($m[1]) ?></span>
      <?php if ($m[4]): ?><span class="bdg <?= esc($m[4][1]) ?>"><?= esc($m[4][0]) ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>

  <div class="side-user">
    <div class="who"><span class="ava"><?= esc(strtoupper(mb_substr($nama, 0, 1))) ?></span><div><b><?= esc($nama) ?></b><small>Karyawan Kasir &amp; Operasional</small></div></div>
    <form method="post" action="<?= site_url('logout') ?>" class="js-logout"><?= csrf_field() ?>
      <button type="submit"><?= ikon('log-out', 15) ?> Keluar Akun</button>
    </form>
  </div>
</aside>