<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Atur Ulang Kata Sandi | Grosir Bu Dewi</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<style>body{font-family:'DM Sans',sans-serif;background:#fff7f0;display:grid;place-items:center;min-height:100vh;margin:0}
.box{background:#fff;padding:32px;border-radius:20px;width:380px;box-shadow:0 4px 18px rgba(60,30,10,.08)}
h1{font:400 26px 'DM Serif Display',serif;color:#1c0b5e;margin:0 0 14px}
input{width:100%;padding:12px;margin-bottom:12px;border:1px solid #e5ddd5;border-radius:10px;font:inherit;box-sizing:border-box}
button,.btn{display:block;text-align:center;width:100%;padding:13px;border:0;border-radius:10px;background:#2e2472;color:#fff;font:700 14px 'DM Sans';text-decoration:none;box-sizing:border-box}
.err{background:#fde8e8;color:#9b1c1c;padding:10px;border-radius:8px;margin-bottom:12px;font-size:13px}</style></head>
<body><div class="box">
<?php if (! $valid): ?>
  <h1>Tautan tidak berlaku</h1>
  <p>Tautan sudah kedaluwarsa atau sudah dipakai. Minta tautan baru.</p>
  <a class="btn" href="<?= base_url('lupa-password') ?>">Minta Tautan Baru</a>
<?php else: ?>
  <h1>Buat kata sandi baru</h1>
  <?php if (session('error')): ?><div class="err"><?= esc(session('error')) ?></div><?php endif; ?>
  <form method="post" action="<?= base_url('reset-password') ?>"><?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token) ?>">
    <input type="password" name="password" placeholder="Kata sandi baru (min. 8 karakter)" minlength="8" required>
    <input type="password" name="konfirmasi" placeholder="Ulangi kata sandi baru" minlength="8" required>
    <button type="submit">Simpan Kata Sandi</button>
  </form>
<?php endif; ?>
</div></body></html>