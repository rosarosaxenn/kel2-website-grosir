
<?php
/**
 * NAVBAR PELANGGAN
 * Lokasi: app/Views/partials/pelanggan/navbar.php
 * Menampilkan logo, navigasi, keranjang, nama pelanggan,
 * status member, dan foto profil.
 */

// ==========================================
// 1. DATA PELANGGAN
// ==========================================

$u = $user ?? [];

$nama = trim((string) (
    $u['nama'] ?? session('nama') ?? 'Pelanggan'
));

$level = strtolower((string) (
    $u['level'] ?? session('level') ?? ''
));

$tier = in_array($level, [
    'bronze',
    'silver',
    'gold',
    'platinum'
], true) ? ucfirst($level) : 'Silver';

$foto = trim((string) (
    $u['foto'] ?? session('foto') ?? ''
));

$inisial = strtoupper(mb_substr($nama, 0, 1));

// ==========================================
// 2. URL FOTO PROFIL
// ==========================================

$fotoUrl = '';

if ($foto !== '') {

    // Foto menggunakan URL eksternal
    if (preg_match('#^https?://#', $foto)) {

        $fotoUrl = $foto;

    // Foto tersimpan di folder uploads
    } elseif (str_starts_with($foto, 'uploads/')) {

        $fotoUrl = base_url($foto);

    // Mendukung penulisan folder lama dengan nama singular: upload/.
    } elseif (str_starts_with($foto, 'upload/')) {

        $fotoUrl = base_url('uploads/profil/' . rawurlencode(basename($foto)));

    // Foto menggunakan path assets
    } elseif (str_starts_with($foto, 'assets/')) {

        $fotoUrl = base_url($foto);

    // Foto berupa nama file saja
    } else {

        $fotoUrl = base_url(
            'uploads/profil/' . rawurlencode(basename($foto))
        );
    }
}

// ==========================================
// 3. LOGO GROSIR BU DEWI
// ==========================================

if (empty($logoUrl)) {

    $dir = FCPATH . 'assets/images/logo/';

    $kandidat = [
        'Logo Grosir Bu Dewi Berwarna-warni.png',
        'Logo Grosir Bu Dewi Berwarna-warni.jpg',
        'Logo Grosir Bu Dewi Berwarna-warni.webp',
        'logo.png',
        'logo.webp',
        'logo.jpg',
        'logo.jpeg',
        'logo.svg',
        'Logo.png',
        'Logo.jpg'
    ];

    $fileLogo = '';

    foreach ($kandidat as $f) {

        if (is_file($dir . $f)) {
            $fileLogo = $f;
            break;
        }
    }

    // Mencari gambar lain jika logo utama tidak ditemukan
    if ($fileLogo === '' && is_dir($dir)) {

        foreach ((array) scandir($dir) as $f) {

            if (
                preg_match('/\.(png|jpe?g|webp|svg)$/i', $f)
                && is_file($dir . $f)
            ) {
                $fileLogo = $f;
                break;
            }
        }
    }

    $logoUrl = base_url(
        'assets/images/logo/' .
        rawurlencode(
            $fileLogo !== '' ? $fileLogo : 'logo.png'
        )
    );
}

// ==========================================
// 4. DATA KERANJANG
// ==========================================

$keranjang = session('keranjang');

$jumlahDariSession = is_array($keranjang) ? count($keranjang) : 0;
$jumlahDariDatabase = (int) ($cartCount ?? 0);
$jumlahKeranjang = max($jumlahDariSession, $jumlahDariDatabase);

// ==========================================
// 5. MENENTUKAN MENU AKTIF
// ==========================================

$seg = service('uri')->getSegment(2);

$aktif = match ($seg) {

    'dashboard' => 'beranda',

    'katalog',
    'produk' => 'katalog',

    'pesanan',
    'keranjang' => 'pesanan',

    'profil' => 'profil',

    default => ''
};

// ==========================================
// 6. DAFTAR MENU NAVBAR
// ==========================================

$menu = [

    'beranda' => [
        'Beranda',
        'pelanggan/dashboard'
    ],

    'katalog' => [
        'Katalog',
        'pelanggan/katalog'
    ],

    'pesanan' => [
        'Pesanan Saya',
        'pelanggan/pesanan'
    ],

    'profil' => [
        'Profil',
        'pelanggan/profil'
    ]

];

?>

<style>

/* ==========================================
   7. NAVBAR UTAMA
========================================== */

.nb {
    position: sticky;
    top: 0;
    z-index: 60;
    background: rgba(255, 255, 255, .95);
    backdrop-filter: blur(24px);
    border-bottom: 1px solid #ebe1d7;
}

.nb__in {
    width: 100%;
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 48px;
    height: 81px;
    display: flex;
    align-items: center;
    gap: 40px;
    box-sizing: border-box;
}

/* ==========================================
   8. LOGO DAN IDENTITAS TOKO
========================================== */

.nb__brand {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-shrink: 0;
    text-decoration: none;
}

.nb__logo {
    height: 46px;
    width: auto;
    max-width: 150px;
    object-fit: contain;
    display: block;
}

.nb__text {
    display: block;
}

.nb__name {
    display: block;
    font-family: var(--serif, 'DM Serif Display', serif);
    font-size: 18px;
    line-height: 1.1;
    color: var(--purple-dark, #2a1d6e);
    letter-spacing: .3px;
    white-space: nowrap;
}

.nb__tag {
    display: block;
    margin-top: 3px;
    font-family: var(--sans, 'DM Sans', sans-serif);
    font-size: 9px;
    font-weight: 500;
    letter-spacing: 1.5px;
    color: #6b5200;
    text-transform: uppercase;
    white-space: nowrap;
}

/* ==========================================
   9. MENU NAVIGASI
========================================== */

.nb__menu {
    display: flex;
    align-items: center;
    gap: 2px;
    margin-left: auto;
}

.nb__menu a {
    display: inline-flex;
    align-items: center;
    height: 36px;
    padding: 0 16px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    color: var(--purple-dark, #2a1d6e);
    text-decoration: none;
    white-space: nowrap;
    transition: background .2s;
}

.nb__menu a:hover {
    background: var(--beige, #f2ebe3);
}

.nb__menu a.is-on {
    background: var(--purple-dark, #2a1d6e);
    color: #fff;
    box-shadow: 0 4px 12px rgba(50, 36, 112, .22);
}

/* ==========================================
   10. BAGIAN KANAN NAVBAR
========================================== */

.nb__right {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-shrink: 0;
}

.nb__cart {
    position: relative;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--beige, #f2ebe3);
    color: var(--purple-dark, #2a1d6e);
    display: grid;
    place-items: center;
    text-decoration: none;
    transition: background .2s;
}

.nb__cart:hover {
    background: #eadfd2;
}

.nb__cart .material-symbols-outlined {
    font-size: 20px;
}

.nb__badge {
    position: absolute;
    top: -6px;
    right: -6px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    box-sizing: border-box;
    border-radius: 999px;
    background: var(--yellow, #ffd93d);
    color: var(--purple-dark, #2a1d6e);
    font-size: 10px;
    font-weight: 800;
    display: grid;
    place-items: center;
    line-height: 1;
}

.nb__sep {
    width: 1px;
    height: 32px;
    background: #ebe1d7;
}

/* ==========================================
   11. INFORMASI PELANGGAN
========================================== */

.nb__user {
    position: relative;
}

.nb__userbtn {
    display: flex;
    align-items: center;
    gap: 10px;
    border: 0;
    background: none;
    font: inherit;
    cursor: pointer;
    padding: 4px 6px;
    border-radius: 12px;
}

.nb__userbtn:hover {
    background: var(--beige, #f2ebe3);
}

.nb__info {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
}

.nb__uname {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 2px;
    max-width: 160px;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.2;
    color: var(--purple-dark, #2a1d6e);
}

.nb__uname .t {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.nb__uname .material-symbols-outlined {
    font-size: 16px;
    flex-shrink: 0;
}

.nb__member {
    margin-top: 3px;
    background: var(--beige, #f2ebe3);
    border: 1px solid #ebe1d7;
    border-radius: 999px;
    padding: 1px 12px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .6px;
    color: #5d5170;
    white-space: nowrap;
}

/* ==========================================
   12. FOTO PROFIL DAN INISIAL
========================================== */

.nb__avatar {
    position: relative;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    overflow: hidden;
    background: var(--purple-dark, #2a1d6e);
    color: #ffd93d;
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 15px;
    flex-shrink: 0;
}

.nb__avatar img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

/* ==========================================
   13. DROPDOWN PELANGGAN
========================================== */

.nb__drop {
    position: absolute;
    right: 0;
    top: calc(100% + 10px);
    min-width: 220px;
    background: #fff;
    border-radius: 16px;
    padding: 8px;
    box-shadow: 0 16px 40px rgba(50, 36, 112, .18);
    border: 1px solid #ebe1d7;
    display: none;
}

.nb__drop.is-open {
    display: block;
}

.nb__drop form {
    margin: 0;
}

.nb__drop a,
.nb__drop button {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    border: 0;
    background: none;
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    color: var(--purple-dark, #2a1d6e);
    padding: 10px 12px;
    border-radius: 10px;
    cursor: pointer;
    text-align: left;
    text-decoration: none;
    box-sizing: border-box;
}

.nb__drop a:hover,
.nb__drop button:hover {
    background: var(--beige, #f2ebe3);
}

.nb__drop .material-symbols-outlined {
    font-size: 20px;
    color: #6b5200;
}

.nb__drop hr {
    border: 0;
    border-top: 1px solid #ebe1d7;
    margin: 6px 0;
}

.nb__drop .out,
.nb__drop .out .material-symbols-outlined {
    color: #c0392b;
}

/* ==========================================
   14. RESPONSIVE TABLET
========================================== */

@media (max-width: 1100px) {

    .nb__in {
        padding: 0 28px;
        gap: 24px;
    }

}

/* ==========================================
   15. RESPONSIVE MOBILE
========================================== */

@media (max-width: 900px) {

    .nb__in {
        height: auto;
        flex-wrap: wrap;
        padding: 12px 20px;
        gap: 10px 16px;
    }

    .nb__right {
        margin-left: auto;
    }

    .nb__menu {
        order: 3;
        width: 100%;
        margin-left: 0;
        overflow-x: auto;
        padding-bottom: 2px;
    }

    .nb__tag {
        display: none;
    }

}

@media (max-width: 560px) {

    .nb__info,
    .nb__sep {
        display: none;
    }

    .nb__name {
        font-size: 16px;
    }

    .nb__logo {
        height: 36px;
    }

}

</style>

<!-- ==========================================
     16. HTML NAVBAR
========================================== -->

<header class="nb">

    <div class="nb__in">

        <!-- Logo toko -->

        <a
            href="<?= base_url('pelanggan/dashboard') ?>"
            class="nb__brand"
            aria-label="Grosir Bu Dewi"
        >

            <img
                src="<?= esc($logoUrl, 'attr') ?>"
                alt="Logo Grosir Bu Dewi"
                class="nb__logo"
            >

            <span class="nb__text">

                <span class="nb__name">
                    GROSIR BU DEWI
                </span>

                <span class="nb__tag">
                    Sembako &amp; Kebutuhan Harian
                </span>

            </span>

        </a>

        <!-- Menu navigasi -->

        <nav class="nb__menu" aria-label="Menu utama">

            <?php foreach ($menu as $key => [$label, $path]): ?>

                <a
                    href="<?= base_url($path) ?>"
                    class="<?= $aktif === $key ? 'is-on' : '' ?>"
                    <?= $aktif === $key ? 'aria-current="page"' : '' ?>
                >
                    <?= esc($label) ?>
                </a>

            <?php endforeach; ?>

        </nav>

        <!-- Informasi pelanggan -->

        <div class="nb__right">

            <!-- Keranjang -->

            <a
                href="<?= base_url('pelanggan/keranjang') ?>"
                class="nb__cart"
                aria-label="Keranjang belanja"
            >

                <span class="material-symbols-outlined">
                    shopping_bag
                </span>

                <?php if ($jumlahKeranjang > 0): ?>

                    <span class="nb__badge">
                        <?= $jumlahKeranjang > 99
                            ? '99+'
                            : $jumlahKeranjang ?>
                    </span>

                <?php endif; ?>

            </a>

            <span class="nb__sep"></span>

            <!-- Profil pelanggan -->

            <div class="nb__user">

                <button
                    type="button"
                    class="nb__userbtn"
                    id="nbUserBtn"
                    aria-haspopup="true"
                    aria-expanded="false"
                >

                    <span class="nb__info">

                        <span class="nb__uname">

                            <span class="t">
                                <?= esc($nama) ?>
                            </span>

                            <span class="material-symbols-outlined">
                                expand_more
                            </span>

                        </span>

                        <span class="nb__member">
                            Member <?= esc($tier) ?>
                        </span>

                    </span>

                    <!-- Foto profil -->

                    <span class="nb__avatar">

                        <?= esc($inisial) ?>

                        <?php if ($fotoUrl !== ''): ?>

                            <img
                                src="<?= esc($fotoUrl, 'attr') ?>"
                                alt="Foto profil pelanggan"
                                onerror="this.remove()"
                            >

                        <?php endif; ?>

                    </span>

                </button>

                <!-- Dropdown menu -->

                <div
                    class="nb__drop"
                    id="nbDrop"
                    role="menu"
                >

                    <a
                        href="<?= base_url('pelanggan/profil') ?>"
                        role="menuitem"
                    >

                        <span class="material-symbols-outlined">
                            person
                        </span>

                        Profil Saya

                    </a>

                    <a
                        href="<?= base_url('pelanggan/pesanan') ?>"
                        role="menuitem"
                    >

                        <span class="material-symbols-outlined">
                            receipt_long
                        </span>

                        Pesanan Saya

                    </a>

                    <hr>

                    <!-- Logout -->

                    <form
                        method="post"
                        action="<?= base_url('logout') ?>"
                    >

                        <?= csrf_field() ?>

                        <button
                            type="submit"
                            class="out"
                            role="menuitem"
                        >

                            <span class="material-symbols-outlined">
                                logout
                            </span>

                            Keluar

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</header>

<!-- ==========================================
     17. JAVASCRIPT DROPDOWN
========================================== -->

<script>

(function () {

    var btn = document.getElementById('nbUserBtn');

    var drop = document.getElementById('nbDrop');

    if (!btn || !drop) return;

    function tutup() {

        drop.classList.remove('is-open');

        btn.setAttribute('aria-expanded', 'false');

    }

    btn.addEventListener('click', function (e) {

        e.stopPropagation();

        var buka = drop.classList.toggle('is-open');

        btn.setAttribute(
            'aria-expanded',
            buka ? 'true' : 'false'
        );

    });

    document.addEventListener('click', function (e) {

        if (!drop.contains(e.target)) {

            tutup();

        }

    });

    document.addEventListener('keydown', function (e) {

        if (e.key === 'Escape') {

            tutup();

        }

    });

})();

</script>
