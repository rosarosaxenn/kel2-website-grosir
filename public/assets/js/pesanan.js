(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const toast = (t) => {
    const el = document.createElement('div');
    el.className = 'toast'; el.textContent = t; document.body.appendChild(el);
    setTimeout(() => el.remove(), 2200);
  };

  /* ===== Halaman Informasi Pembayaran ===== */
  const pg = $('.pg[data-kode]');
  if (pg) {
    const kode = pg.dataset.kode, base = pg.dataset.base;
    let csrfName = $('meta[name=csrf-name]').content;
    let csrfHash = $('meta[name=csrf-hash]').content;

    // Tab metode pembayaran
    document.querySelectorAll('#metodeTabs button').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const m = btn.dataset.metode;
        document.querySelectorAll('#metodeTabs button').forEach((b) => b.classList.toggle('on', b === btn));
        $('#panel-qris').hidden = m !== 'qris';
        $('#panel-tunai').hidden = m !== 'tunai';
        try {
          const fd = new FormData();
          fd.append('metode', m); fd.append(csrfName, csrfHash);
          const r = await fetch(`${base}pelanggan/pembayaran/metode/${encodeURIComponent(kode)}`, {
            method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' },
          });
          const d = await r.json();
          if (d.csrf) csrfHash = d.csrf;
        } catch (e) { /* abaikan, pilihan tetap tampil */ }
      });
    });

    // Live POS Sync: cek status tiap 15 detik, reload kalau berubah
    const info = $('#syncInfo');
    setInterval(async () => {
      if (document.hidden) return;
      try {
        const r = await fetch(`${base}pelanggan/pembayaran/status/${encodeURIComponent(kode)}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const d = await r.json();
        if (d.status && (d.status !== pg.dataset.status || d.status_bayar !== pg.dataset.bayar)) {
          toast('Status pesanan diperbarui kasir…');
          setTimeout(() => location.reload(), 900);
        } else if (info) {
          info.textContent = '⟳ Terakhir dicek ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
      } catch (e) {}
    }, 15000);
  }

  /* ===== Halaman Pesanan Saya: salin kode verifikasi ===== */
  const copy = $('#copyVer');
  if (copy) {
    copy.addEventListener('click', async () => {
      const t = $('#verKode').textContent.trim();
      try { await navigator.clipboard.writeText(t); toast('Kode verifikasi disalin'); }
      catch (e) { toast('Gagal menyalin, salin manual ya'); }
    });
  }
})();