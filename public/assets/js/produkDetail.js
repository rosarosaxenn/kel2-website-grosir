/* =========================================================
   PRODUK-DETAIL.JS — Grosir Bu Dewi
   Lokasi: public/assets/js/produk-detail.js
   Hanya kenyamanan UI (galeri, jumlah, total). Validasi stok & harga
   yang sebenarnya tetap diproses di server (Keranjang.php).
   ========================================================= */
document.addEventListener('DOMContentLoaded', function () {

    // Navbar: "Katalog" tetap menyala (detail produk bagian dari katalog)
    var menu = document.querySelector('.navbar__menu');
    if (menu) {
        menu.querySelectorAll(':scope > a').forEach(function (a) {
            a.classList.remove('active');
            a.removeAttribute('aria-current');
        });
        var link = menu.querySelector('a[href*="pelanggan/katalog"]');
        if (link) {
            link.classList.add('active');
            link.setAttribute('aria-current', 'page');
        }
    }

    // Galeri: klik thumbnail -> ganti foto utama
    var main = document.getElementById('pdMainImg');
    var thumbs = document.querySelectorAll('.pd-thumb');
    thumbs.forEach(function (t) {
        t.addEventListener('click', function () {
            if (main) main.src = t.getAttribute('data-src');
            thumbs.forEach(function (x) { x.classList.remove('is-on'); });
            t.classList.add('is-on');
        });
    });

    // Jumlah & total estimasi
    var form = document.getElementById('pdForm');
    if (form) {
        var qty = document.getElementById('pdQty');
        var harga = parseInt(form.getAttribute('data-harga'), 10) || 0;
        var maks = parseInt(form.getAttribute('data-maks'), 10) || 0;
        var total = document.getElementById('pdTotal');
        var rumus = document.getElementById('pdRumus');

        var rp = function (n) { return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

        var hitung = function () {
            if (!qty || qty.disabled) return;
            var n = parseInt(qty.value, 10);
            if (isNaN(n) || n < 1) n = 1;
            if (maks && n > maks) n = maks;
            qty.value = n;
            if (total) total.textContent = rp(n * harga);
            if (rumus) rumus.textContent = n + ' × ' + rp(harga) + ' (Harga Retail)';
        };

        var minus = document.getElementById('pdMin');
        var plus = document.getElementById('pdPlus');
        if (minus) minus.addEventListener('click', function () { qty.value = (parseInt(qty.value, 10) || 1) - 1; hitung(); });
        if (plus) plus.addEventListener('click', function () { qty.value = (parseInt(qty.value, 10) || 0) + 1; hitung(); });
        if (qty) {
            qty.addEventListener('change', hitung);
            qty.addEventListener('input', function () {
                var n = parseInt(qty.value, 10);
                if (!isNaN(n) && total) total.textContent = rp(Math.min(Math.max(n, 1), maks || n) * harga);
            });
        }
    }

    // Favorit: tampilan saja (belum disimpan ke database)
    var fav = document.getElementById('pdFav');
    if (fav) {
        fav.addEventListener('click', function () {
            var on = fav.classList.toggle('is-on');
            fav.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }
});