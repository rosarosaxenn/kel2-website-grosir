/* =========================================================
   KATALOG.JS — Grosir Bu Dewi
   Lokasi: public/assets/js/katalog.js
   Hanya kenyamanan UI. Filter yang sebenarnya diproses di server (Katalog.php).
   ========================================================= */
document.addEventListener('DOMContentLoaded', function () {

    // Menu navbar: jadikan "Katalog" aktif (pil ungu) dan matikan "Beranda"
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

    var form = document.getElementById('katForm');
    if (!form) return;

    function kirim() { if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); } }

    // Select & kategori: langsung terapkan saat berubah
    form.querySelectorAll('[data-auto]').forEach(function (el) {
        el.addEventListener('change', function () {
            // "Semua Produk" = tampilkan SEMUA produk (satu halaman penuh, tanpa filter)
            if (el.name === 'kategori' && el.value === '0') {
                window.location.href = form.getAttribute('action') + '?semua=1';
                return;
            }
            kirim();
        });
    });

    // Stok bawaan juga bukan filter: kalau kotaknya tidak disentuh, jangan dikirim (produk habis tetap tampil)
    var stokDisentuh = false;
    form.querySelectorAll('input[name="stok[]"], #stokSemua').forEach(function (b) {
        b.addEventListener('change', function () { stokDisentuh = true; });
    });
    form.addEventListener('submit', function () {
        if (form.getAttribute('data-stok-default') === '1' && !stokDisentuh) {
            form.querySelectorAll('input[name="stok[]"]').forEach(function (b) { b.disabled = true; });
        }
    });

    // Harga bawaan (0 - 150.000) bukan filter: jangan ikut dikirim kalau tidak diubah
    form.addEventListener('submit', function () {
        var mn = document.getElementById('inMin');
        var mx = document.getElementById('inMaks');
        if (mx && parseInt(mx.value, 10) === 150000 && (!mn || !parseInt(mn.value, 10))) {
            mx.disabled = true;
            if (mn) mn.disabled = true;
        }
    });

    // Ketersediaan stok
    var semua = document.getElementById('stokSemua');
    var boxes = form.querySelectorAll('input[name="stok[]"]');
    if (semua) {
        semua.addEventListener('change', function () {
            boxes.forEach(function (b) { b.checked = semua.checked; });
            kirim();
        });
    }
    boxes.forEach(function (b) { b.addEventListener('change', kirim); });

    // Rentang harga: slider <-> input maks
    var range = document.getElementById('rangeMaks');
    var inMin = document.getElementById('inMin');
    var inMaks = document.getElementById('inMaks');

    function warnaSlider() {
        var max = parseInt(range.max, 10) || 1;
        range.style.setProperty('--p', Math.min(100, (range.value / max) * 100) + '%');
    }

    if (range && inMaks) {
        range.addEventListener('input', function () { inMaks.value = range.value; warnaSlider(); });
        range.addEventListener('change', kirim);
        inMaks.addEventListener('input', function () { range.value = inMaks.value || 0; warnaSlider(); });
        inMaks.addEventListener('change', kirim);
        warnaSlider();
    }
    if (inMin) inMin.addEventListener('change', kirim);
});