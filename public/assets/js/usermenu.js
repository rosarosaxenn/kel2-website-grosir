/* =========================================================
   DROPDOWN AKUN — Grosir Bu Dewi
   Lokasi: public/assets/js/user-menu.js
   ========================================================= */
document.addEventListener('DOMContentLoaded', function () {
    var menu = document.querySelector('[data-user-menu]');
    if (!menu) return;

    var trigger = menu.querySelector('.user-trigger');
    var panel = menu.querySelector('.user-dropdown');
    var modal = document.getElementById('logoutModal');

    // Pindahkan modal ke <body> supaya tidak terpotong/terpengaruh gaya navbar
    if (modal) document.body.appendChild(modal);

    function openMenu() {
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }
    function closeMenu() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }
    function openModal() {
        closeMenu();
        modal.hidden = false;
        var cancel = modal.querySelector('[data-close-logout]');
        if (cancel) cancel.focus();
    }
    function closeModal() {
        modal.hidden = true;
        trigger.focus();
    }

    trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        panel.hidden ? openMenu() : closeMenu();
    });

    // Klik di luar menu menutup dropdown
    document.addEventListener('click', function (e) {
        if (!panel.hidden && !menu.contains(e.target)) closeMenu();
    });

    // Esc menutup dropdown / modal
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (modal && !modal.hidden) closeModal();
        else if (!panel.hidden) { closeMenu(); trigger.focus(); }
    });

    if (modal) {
        menu.querySelector('[data-open-logout]').addEventListener('click', openModal);
        modal.querySelector('[data-close-logout]').addEventListener('click', closeModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
    }
});