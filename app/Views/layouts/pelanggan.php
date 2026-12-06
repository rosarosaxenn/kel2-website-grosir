<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Beranda') ?> | Grosir Bu Dewi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/pelanggan.css') ?>">
</head>
<body>
    <?= $this->include('partials/pelanggan/navbar') ?>
    <main class="container">
        <?= $this->renderSection('content') ?>
    </main>
    <?= $this->include('partials/pelanggan/footer') ?>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var menu = document.querySelector('[data-user-menu]');
        if (!menu) return;

        var trigger = menu.querySelector('.user-trigger');
        var panel   = menu.querySelector('.user-dropdown');
        var modal   = document.getElementById('logoutModal');

        if (modal) document.body.appendChild(modal);

        function openMenu()  { panel.hidden = false; trigger.setAttribute('aria-expanded', 'true'); }
        function closeMenu() { panel.hidden = true;  trigger.setAttribute('aria-expanded', 'false'); }
        function openModal() {
            closeMenu();
            modal.hidden = false;
            var cancel = modal.querySelector('[data-close-logout]');
            if (cancel) cancel.focus();
        }
        function closeModal() { modal.hidden = true; trigger.focus(); }

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            panel.hidden ? openMenu() : closeMenu();
        });
        document.addEventListener('click', function (e) {
            if (!panel.hidden && !menu.contains(e.target)) closeMenu();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            if (modal && !modal.hidden) closeModal();
            else if (!panel.hidden) { closeMenu(); trigger.focus(); }
        });

        if (modal) {
            menu.querySelector('[data-open-logout]').addEventListener('click', openModal);
            modal.querySelector('[data-close-logout]').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
        }
    });
    </script>
</body>