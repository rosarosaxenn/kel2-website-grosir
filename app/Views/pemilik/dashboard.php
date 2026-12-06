<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Pemilik · Grosir Bu Dewi</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<script>tailwind.config={theme:{extend:{colors:{ink:'#2B1B6E',cream:'#FFF6EA',gold:'#F7C948'},fontFamily:{sans:['Inter'],serif:['Playfair Display']}}}}</script></head>
<body class="bg-cream font-sans min-h-screen">
<div class="max-w-3xl mx-auto p-8">
  <div class="flex justify-between items-center mb-6">
    <div><div class="font-serif text-3xl text-ink font-bold">Dashboard Pemilik</div><div class="text-sm text-gray-600">Selamat datang, <?= esc($nama) ?>.</div></div>
    <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="px-4 py-2 rounded-lg bg-white border text-red-600 text-sm">Keluar</button></form>
  </div>
  <div class="bg-white rounded-2xl border p-6">
    <p class="text-sm text-gray-600 mb-4">Halaman ini masih sementara. Menu yang sudah tersedia untuk Pemilik:</p>
    <a href="<?= site_url('pemilik/barang-rusak') ?>" class="inline-block px-5 py-3 rounded-xl bg-ink text-white font-semibold text-sm">⚠️ Barang Rusak &amp; Kedaluwarsa (Otorisasi Owner)</a>
  </div>
</div>
</body></html>