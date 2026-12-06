/* =========================================
   GROSIR BU DEWI
   AUTH PAGES JAVASCRIPT
   Lokasi: public/assets/js/auth.js
   Catatan: validasi di sini hanya untuk kenyamanan pengguna.
   Validasi yang sebenarnya tetap dilakukan di server (CodeIgniter).
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    var EYE_ON  = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var EYE_OFF = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0 1 12 5c6 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6C3.7 8.4 2 12 2 12s4 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    var PHONE_RE = /^(\+?62|0)8[0-9]{7,12}$/;

    function showError(el, message) {
        if (!el) return;
        el.textContent = message;
        el.hidden = !message;
    }

    function setValidity(input, state) {
        input.classList.toggle('invalid', state === 'invalid');
        input.classList.toggle('valid', state === 'valid');
    }

    // 1. TAMPILKAN / SEMBUNYIKAN KATA SANDI
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!input) return;

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? EYE_OFF : EYE_ON;
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });


    // 2. HALAMAN DAFTAR
    var registerForm = document.getElementById('registerForm');

    if (registerForm) {
        var pass = registerForm.querySelector('#password');
        var confirm = registerForm.querySelector('#password_confirm');
        var strength = document.getElementById('strength');
        var strengthLabel = document.getElementById('strengthLabel');
        var matchMsg = document.getElementById('matchMsg');
        var labels = ['Belum diisi', 'Lemah', 'Sedang', 'Kuat'];

        function scorePassword(value) {
            if (!value) return 0;
            var score = 0;
            if (value.length >= 8) score++;
            if (/[A-Za-z]/.test(value) && /\d/.test(value)) score++;
            if (value.length >= 12 || (/[a-z]/.test(value) && /[A-Z]/.test(value) && /[^A-Za-z0-9]/.test(value))) score++;
            return Math.max(score, 1);
        }

        function updateMatch() {
            if (!confirm.value) {
                matchMsg.textContent = '';
                matchMsg.className = 'field-msg';
                setValidity(confirm, '');
                return;
            }
            var same = confirm.value === pass.value;
            matchMsg.textContent = same ? 'Kata sandi cocok.' : 'Kata sandi tidak sama.';
            matchMsg.className = 'field-msg ' + (same ? 'is-ok' : 'is-error');
            setValidity(confirm, same ? 'valid' : 'invalid');
        }

        pass.addEventListener('input', function () {
            var level = scorePassword(pass.value);
            strength.setAttribute('data-level', String(level));
            strengthLabel.textContent = labels[level];
            updateMatch();
        });
        confirm.addEventListener('input', updateMatch);

        registerForm.addEventListener('submit', function (event) {
            var errorBox = document.getElementById('formError');
            var nama = registerForm.querySelector('#nama');
            var nomor = registerForm.querySelector('#nomor_whatsapp');
            var email = registerForm.querySelector('#email');
            var terms = registerForm.querySelector('#terms');
            var message = '';

            [nama, nomor, email, pass, confirm].forEach(function (el) { setValidity(el, ''); });

            if (!nama.value.trim()) { setValidity(nama, 'invalid'); message = 'Nama lengkap wajib diisi.'; }
            else if (!PHONE_RE.test(nomor.value.replace(/[\s-]/g, ''))) { setValidity(nomor, 'invalid'); message = 'Nomor WhatsApp tidak valid. Contoh: 081234567890'; }
            else if (!EMAIL_RE.test(email.value.trim())) { setValidity(email, 'invalid'); message = 'Alamat email tidak valid.'; }
            else if (pass.value.length < 8 || !/[A-Za-z]/.test(pass.value) || !/\d/.test(pass.value)) { setValidity(pass, 'invalid'); message = 'Kata sandi minimal 8 karakter dengan kombinasi huruf dan angka.'; }
            else if (pass.value !== confirm.value) { setValidity(confirm, 'invalid'); message = 'Konfirmasi kata sandi tidak sama.'; }
            else if (!terms.checked) { message = 'Anda harus menyetujui Syarat dan Ketentuan serta Kebijakan Privasi.'; }

            if (message) {
                event.preventDefault();
                showError(errorBox, message);
                return;
            }

            showError(errorBox, '');
            lockSubmit(registerForm, 'Memproses...');
        });
    }


    // 3. HALAMAN MASUK
    var loginForm = document.getElementById('loginForm');

    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            var errorBox = document.getElementById('formError');
            var email = loginForm.querySelector('#email');
            var pass = loginForm.querySelector('#password');
            var message = '';

            setValidity(email, '');
            setValidity(pass, '');

            if (!EMAIL_RE.test(email.value.trim())) { setValidity(email, 'invalid'); message = 'Masukkan alamat email yang valid.'; }
            else if (!pass.value) { setValidity(pass, 'invalid'); message = 'Kata sandi wajib diisi.'; }

            if (message) {
                event.preventDefault();
                showError(errorBox, message);
                return;
            }

            showError(errorBox, '');
            lockSubmit(loginForm, 'Memproses...');
        });
    }


    // 4. HALAMAN LUPA KATA SANDI
    var recoveryForm = document.getElementById('recoveryForm');

    if (recoveryForm) {
        var recEmail = recoveryForm.querySelector('#email');
        var emailMsg = document.getElementById('emailMsg');

        function checkEmail(live) {
            var value = recEmail.value.trim();

            if (!value) {
                emailMsg.textContent = live ? '' : 'Alamat email wajib diisi.';
                emailMsg.className = 'field-msg' + (live ? '' : ' is-error');
                setValidity(recEmail, live ? '' : 'invalid');
                return false;
            }
            if (!EMAIL_RE.test(value)) {
                emailMsg.textContent = 'Format email belum benar. Contoh: nama@email.com';
                emailMsg.className = 'field-msg is-error';
                setValidity(recEmail, 'invalid');
                return false;
            }
            emailMsg.textContent = 'Format email sudah benar.';
            emailMsg.className = 'field-msg is-ok';
            setValidity(recEmail, 'valid');
            return true;
        }

        recEmail.addEventListener('input', function () { checkEmail(true); });

        recoveryForm.addEventListener('submit', function (event) {
            if (!checkEmail(false)) {
                event.preventDefault();
                recEmail.focus();
                return;
            }
            lockSubmit(recoveryForm, 'Mengirim...');
        });

        // Hanya muncul bila $showQuickTest = true di view (prototyping)
        document.querySelectorAll('[data-fill]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                recEmail.value = btn.getAttribute('data-fill');
                checkEmail(true);
            });
        });
    }


    // 5. HALAMAN KONFIRMASI: HITUNG MUNDUR KIRIM ULANG
    var resendForm = document.getElementById('resendForm');

    if (resendForm) {
        var resendBtn = document.getElementById('resendBtn');
        var resendTimer = document.getElementById('resendTimer');
        var remaining = parseInt(resendForm.getAttribute('data-seconds'), 10) || 60;

        function renderTimer() {
            if (remaining > 0) {
                resendTimer.textContent = '(' + remaining + 's)';
                resendBtn.disabled = true;
            } else {
                resendTimer.textContent = '';
                resendBtn.disabled = false;
            }
        }

        renderTimer();

        var interval = setInterval(function () {
            remaining--;
            renderTimer();
            if (remaining <= 0) clearInterval(interval);
        }, 1000);
    }


    // HELPER: cegah klik ganda saat form dikirim
    function lockSubmit(form, text) {
        var btn = form.querySelector('button[type="submit"].btn-submit');
        if (!btn) return;
        setTimeout(function () {
            btn.disabled = true;
            var label = btn.querySelector('span');
            if (label) label.textContent = text;
        }, 0);
    }

});