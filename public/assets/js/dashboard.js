document.addEventListener('DOMContentLoaded', function () {

    const menuToggle = document.querySelector('[data-menu-toggle]');
    const mainNav = document.querySelector('[data-main-nav]');

    if (menuToggle && mainNav) {

        menuToggle.addEventListener('click', function () {

            const isOpen = mainNav.classList.toggle('show');

            menuToggle.setAttribute('aria-expanded', isOpen);

            menuToggle.innerHTML = isOpen ? '✕' : '☰';

        });

    }

});