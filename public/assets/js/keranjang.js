/**
 * Badge notif keranjang (angka kuning di ikon tas navbar).
 * Butuh: <span id="cartBadge" class="cart-badge"> di navbar,
 *        window.BASE_URL di layout, dan route GET pelanggan/keranjang/jumlah.
 */
(function () {
  const BASE = (window.BASE_URL || '/').replace(/\/?$/, '/');
  const ENDPOINT = BASE + 'pelanggan/keranjang/jumlah';
  const CART_WRITE = /pelanggan\/keranjang\/(tambah|ubah|hapus)/;

  function setBadge(n) {
    const el = document.getElementById('cartBadge');
    if (!el) return;
    n = parseInt(n, 10) || 0;
    el.textContent = n > 99 ? '99+' : String(n);
    el.hidden = n < 1;
    el.classList.remove('pop');
    void el.offsetWidth;          // restart animasi
    el.classList.add('pop');
  }

  async function refreshBadge() {
    try {
      const res = await fetch(ENDPOINT, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        cache: 'no-store',
      });
      if (!res.ok) return;
      const data = await res.json();
      setBadge(data.jumlah);
    } catch (e) { /* diam saja */ }
  }

  // Otomatis: setelah fetch POST tambah/ubah/hapus keranjang sukses -> refresh badge
  const origFetch = window.fetch.bind(window);
  window.fetch = async function (input, init) {
    const res = await origFetch(input, init);
    try {
      const url = typeof input === 'string' ? input : input.url;
      const method = ((init && init.method) || (input && input.method) || 'GET').toUpperCase();
      if (method === 'POST' && CART_WRITE.test(url) && res.ok) {
        setTimeout(refreshBadge, 50);
      }
    } catch (e) {}
    return res;
  };

  // Manual: document.dispatchEvent(new Event('cart:changed'))
  document.addEventListener('cart:changed', refreshBadge);

  // Saat tab kembali aktif (misal habis checkout di tab lain)
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshBadge(); });
  window.addEventListener('pageshow', (e) => { if (e.persisted) refreshBadge(); }); // tombol Back

  window.Keranjang = { setBadge, refreshBadge };
  document.addEventListener('DOMContentLoaded', refreshBadge);
})();