<?php

/**
 * Isi email pemulihan kata sandi (dipakai Pelanggan dan Pemilik).
 * Lokasi: app/Views/emails/pemulihan.php
 * Variabel: $nama, $link, $menit
 */
?>
<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:28px;background:#fff7f0;border-radius:16px">
    <h2 style="color:#322470;margin:0 0 12px">Grosir Bu Dewi</h2>
    <p style="color:#3b3347;line-height:1.6">Halo, <?= esc($nama) ?>.</p>
    <p style="color:#3b3347;line-height:1.6">Kami menerima permintaan untuk mengatur ulang kata sandi akun Grosir Bu Dewi Anda. Klik tombol di bawah untuk membuat kata sandi baru.</p>
    <p style="margin:24px 0">
        <a href="<?= esc($link, 'attr') ?>" target="_blank" style="display:inline-block;background:#322470;color:#ffffff;padding:14px 26px;border-radius:12px;text-decoration:none;font-weight:bold">Atur Ulang Kata Sandi</a>
    </p>
    <p style="color:#806c5c;font-size:13px;line-height:1.6">Kalau tombol tidak bisa diklik, salin dan tempel alamat ini ke browser Anda:</p>
    <p style="font-size:12px;word-break:break-all;color:#322470"><?= esc($link) ?></p>
    <p style="color:#806c5c;font-size:13px;line-height:1.6">Tautan berlaku <?= (int) $menit ?> menit dan hanya bisa dipakai sekali. Kalau Anda tidak merasa memintanya, abaikan email ini dan kata sandi Anda tetap aman.</p>
</div>