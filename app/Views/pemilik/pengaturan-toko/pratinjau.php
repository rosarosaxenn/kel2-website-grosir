<?php
$konfigurasi = $konfigurasi ?? [];
$toko = $toko ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Profil Toko - Grosir Bu Dewi</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
body{
    margin:0;
    background:#fff8f1;
    color:#35236f;
    font-family:'DM Sans',sans-serif;
}
.container{
    max-width:850px;
    margin:50px auto;
    padding:25px;
}
.card{
    background:#fff;
    padding:35px;
    border-radius:18px;
    box-shadow:0 8px 30px #35236f12;
}
h1,h2{font-family:'Playfair Display',serif}
h1{font-size:34px}
p{line-height:1.8;color:#766e80;font-size:14px}
.logo{
    width:100px;height:100px;object-fit:contain;
    border-radius:15px;background:#fff8f1;padding:10px
}
.info{
    background:#fff8f1;
    padding:18px;
    border-radius:12px;
    margin-top:14px
}
.info b{display:block;margin-bottom:6px}
button{
    background:#35236f;color:white;border:0;
    padding:12px 20px;border-radius:9px;cursor:pointer
}
</style>
</head>
<body>
<div class="container">
    <div class="card">
        <?php if (!empty($konfigurasi['logo'])): ?>
            <img class="logo"
                 src="<?= base_url($konfigurasi['logo']) ?>"
                 alt="Logo toko">
        <?php endif; ?>

        <h1><?= esc($konfigurasi['nama_brand'] ?? $toko['nama_toko'] ?? 'Grosir Bu Dewi') ?></h1>

        <p><?= esc($konfigurasi['tagline'] ?? '') ?></p>

        <div class="info">
            <b>Alamat Toko</b>
            <?= nl2br(esc($konfigurasi['lokasi_toko'] ?? $toko['alamat'] ?? '-')) ?>
        </div>

        <div class="info">
            <b>Jam Operasional</b>
            <?= esc($konfigurasi['hari_operasional'] ?? '-') ?>
            <br>
            <?= esc($konfigurasi['jam_buka'] ?? '-') ?>
            sampai
            <?= esc($konfigurasi['jam_tutup'] ?? '-') ?> WIB
        </div>

        <div class="info">
            <b>Kontak WhatsApp</b>
            <?= esc($konfigurasi['whatsapp'] ?? '-') ?>
        </div>

        <div class="info">
            <b>Telepon</b>
            <?= esc($konfigurasi['telepon'] ?? $toko['no_telepon'] ?? '-') ?>
        </div>

        <div class="info">
            <b>Kebijakan Pengambilan</b>
            <?= esc($konfigurasi['kebijakan_pengiriman'] ?? '-') ?>
        </div>

        <div class="info">
            <b>Catatan Toko</b>
            <?= nl2br(esc($konfigurasi['catatan_operasional'] ?? '-')) ?>
        </div>

        <p style="margin-top:25px">
            <?= esc($konfigurasi['footer_nota'] ?? '') ?>
        </p>

        <button onclick="window.close()">Tutup Pratinjau</button>
    </div>
</div>
</body>
</html>
