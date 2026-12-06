/* =========================================
   GROSIR BU DEWI
   LANDING PAGE JAVASCRIPT
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    // 1. MOBILE NAVIGATION
    const menuToggle = document.getElementById('menuToggle');
    const navigation = document.getElementById('navigation');

    function closeMenu() {
        if (!menuToggle || !navigation) return;
        navigation.classList.remove('active');
        menuToggle.innerHTML = '☰';
        menuToggle.setAttribute('aria-label', 'Buka menu');
        menuToggle.setAttribute('aria-expanded', 'false');
    }

    if (menuToggle && navigation) {
        menuToggle.addEventListener('click', function () {
            const isOpen = navigation.classList.toggle('active');
            menuToggle.innerHTML = isOpen ? '&times;' : '☰';
            menuToggle.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });

        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeMenu);
        });

        document.addEventListener('click', function (event) {
            if (!navigation.contains(event.target) && !menuToggle.contains(event.target)) {
                closeMenu();
            }
        });
    }


    // 2. SMOOTH SCROLL + ACTIVE NAV LINK
    document.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            const targetId = this.getAttribute('href');
            if (!targetId || targetId === '#') return;
            const target = document.querySelector(targetId);
            if (target) {
                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    const navAnchors = document.querySelectorAll('.nav-links a');
    const sectionMap = {};
    navAnchors.forEach(function (a) {
        const id = a.getAttribute('href');
        const el = id && id.startsWith('#') ? document.querySelector(id) : null;
        if (el) sectionMap[id] = el;
    });

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                navAnchors.forEach(function (a) {
                    a.classList.toggle('active', a.getAttribute('href') === '#' + entry.target.id);
                });
            });
        }, { rootMargin: '-40% 0px -55% 0px' });

        Object.keys(sectionMap).forEach(function (id) {
            observer.observe(sectionMap[id]);
        });
    }


    // 3. TYPING ANIMATION (HERO)
    const typed = document.getElementById('typedText');

    if (typed) {
        let words = [];
        try { words = JSON.parse(typed.dataset.words || '[]'); } catch (e) { words = []; }

        const reduceMotion = window.matchMedia &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (words.length > 1 && !reduceMotion) {
            let wordIndex = 0;
            let charIndex = words[0].length;
            let deleting = true;

            const tick = function () {
                const word = words[wordIndex];

                if (deleting) {
                    charIndex--;
                } else {
                    charIndex++;
                }

                typed.textContent = word.substring(0, charIndex);

                let delay = deleting ? 45 : 85;

                if (!deleting && charIndex === word.length) {
                    deleting = true;
                    delay = 1800;
                } else if (deleting && charIndex === 0) {
                    deleting = false;
                    wordIndex = (wordIndex + 1) % words.length;
                    delay = 300;
                }

                setTimeout(tick, delay);
            };

            setTimeout(tick, 2000);
        }
    }


    // 4. PRODUCT TABS FILTER
    const tabs = document.querySelectorAll('#productTabs .tab');
    const cards = document.querySelectorAll('#productGrid .product-card');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const filter = tab.dataset.filter;

            tabs.forEach(function (t) { t.classList.toggle('active', t === tab); });

            cards.forEach(function (card) {
                card.hidden = !(filter === 'semua' || card.dataset.category === filter);
            });
        });
    });


    // 5. BEST SELLER CAROUSEL
    const track = document.getElementById('bestTrack');
    const prev = document.getElementById('bestPrev');
    const next = document.getElementById('bestNext');

    if (track && prev && next) {
        const step = function () {
            const card = track.querySelector('.best-card');
            return card ? card.getBoundingClientRect().width + 16 : 280;
        };
        prev.addEventListener('click', function () {
            track.scrollBy({ left: -step(), behavior: 'smooth' });
        });
        next.addEventListener('click', function () {
            track.scrollBy({ left: step(), behavior: 'smooth' });
        });
    }


    // 6. CONTACT FORM -> WHATSAPP
    const WHATSAPP_NUMBER = '6283851730071';
    const contactForm = document.getElementById('contactForm');
    const formError = document.getElementById('formError');

    if (contactForm) {
        contactForm.addEventListener('submit', function (event) {
            event.preventDefault();

            const nama = contactForm.querySelector('#nama');
            const nomor = contactForm.querySelector('#nomor');
            const kebutuhan = contactForm.querySelector('#kebutuhan');
            const pesan = contactForm.querySelector('#pesan');

            [nama, nomor, pesan].forEach(function (el) { el.classList.remove('invalid'); });

            let message = '';

            if (!nama.value.trim() || !nomor.value.trim() || !pesan.value.trim()) {
                [nama, nomor, pesan].forEach(function (el) {
                    if (!el.value.trim()) el.classList.add('invalid');
                });
                message = 'Mohon lengkapi semua data terlebih dahulu.';
            } else if (!/^(\+?62|0)8[0-9]{7,12}$/.test(nomor.value.replace(/[\s-]/g, ''))) {
                nomor.classList.add('invalid');
                message = 'Nomor WhatsApp tidak valid. Contoh: 081234567890';
            }

            if (message) {
                formError.textContent = message;
                formError.hidden = false;
                return;
            }

            formError.hidden = true;

            const text =
                'Halo Grosir Bu Dewi, saya ingin bertanya.\n\n' +
                'Nama: ' + nama.value.trim() + '\n' +
                'No. WhatsApp: ' + nomor.value.trim() + '\n' +
                'Jenis Kebutuhan: ' + kebutuhan.value + '\n\n' +
                'Pesan / Daftar Belanja:\n' + pesan.value.trim();

            window.open(
                'https://wa.me/' + WHATSAPP_NUMBER + '?text=' + encodeURIComponent(text),
                '_blank',
                'noopener'
            );

            contactForm.reset();
        });
    }


    // 7. FOOTER YEAR
    const footerBottom = document.querySelector('.footer-bottom');
    if (footerBottom) {
        footerBottom.textContent = footerBottom.textContent.replace(/©\s*\d{4}/, '© ' + new Date().getFullYear());
    }

});