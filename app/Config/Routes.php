<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ==========================================================
// ROUTES GABUNGAN: PEMILIK + KARYAWAN + PELANGGAN
// Lokasi file: app/Config/Routes.php
// Urutan: rute umum (tanpa grup), area Pemilik, area Karyawan,
// lalu area Pelanggan.
//
// REVISI:
// 1. Tambah POST pesanan/buat di area Pelanggan (penyebab 404 checkout).
// 2. Route pembayaran yang tadinya di luar grup kini dibungkus filter login.
// 3. Dua route pesanan-whatsapp milik Karyawan dihapus dari area Pelanggan.
// ==========================================================

// ==========================================================
// LANDING PAGE
// ==========================================================
$routes->get('/', 'Auth\Landing::index');

// ==========================================================
// MASUK / KELUAR
// ==========================================================
$routes->get('login', 'Auth\Login::index');
$routes->post('login', 'Auth\Login::attempt');

// Keluar lewat GET memakai controller Logout milik folder pemilik.
$routes->get('logout', 'Auth\Logout::index');

// Keluar lewat POST (dipakai form di folder karyawan dan pelanggan).
$routes->post('logout', 'Auth\Login::logout');

// ==========================================================
// DAFTAR PELANGGAN
// ==========================================================
$routes->get('register', 'Auth\Register::index');
$routes->post('register', 'Auth\Register::store');

// ==========================================================
// PEMULIHAN KATA SANDI
// ==========================================================
$routes->get('lupa-password', 'Auth\PasswordRecovery::index');
$routes->post('lupa-password', 'Auth\PasswordRecovery::send');
$routes->get('lupa-password/terkirim', 'Auth\PasswordRecovery::sent');
$routes->post('lupa-password/kirim-ulang', 'Auth\PasswordRecovery::resend');

// ==========================================================
// RESET PASSWORD
// ==========================================================
$routes->get('reset-password/(:segment)', 'Auth\PasswordRecovery::reset/$1');
$routes->post('reset-password', 'Auth\PasswordRecovery::update');

// ==========================================================
// ALAMAT PEMBAYARAN TANPA PREFIX "pelanggan"
// Alamat dipertahankan supaya link lama tetap jalan, tetapi
// sekarang wajib login dan role Pelanggan (sebelumnya terbuka
// untuk siapa saja karena berada di luar grup).
// ==========================================================
$routes->group('', ['filter' => ['auth', 'role:Pelanggan']], static function ($routes) {
    $routes->get('pembayaran', 'Pelanggan\Pembayaran::index');
    $routes->post('pembayaran/unggah/(:segment)', 'Pelanggan\Pembayaran::unggahBukti/$1');
    $routes->get('pembayaran/status/(:segment)', 'Pelanggan\Pembayaran::status/$1');
    $routes->get('pesanan/pembayaran/(:segment)', 'Pelanggan\Pembayaran::halaman/$1');
});

// ==========================================================
// AREA PEMILIK
// Wajib login dan role Pemilik.
// ==========================================================
$routes->group('pemilik', ['filter' => ['auth', 'role:Pemilik']], static function ($routes) {

    // ------------------------------------------------------
    // DASHBOARD PEMILIK
    // ------------------------------------------------------
    $routes->get('dashboard', 'Pemilik\Dashboard::index');
    // Laporan Pembelian
    $routes->get(
        'laporan/pembelian',
        'Pemilik\Laporan::pembelian'
    );

    $routes->get(
        'laporan/pembelian/csv',
        'Pemilik\Laporan::eksporPembelianCsv'
    );

    $routes->get(
        'laporan/pembelian/pdf',
        'Pemilik\Laporan::eksporPembelianPdf'
    );
    $routes->get('laporan/persediaan/csv', 'Pemilik\\Laporan::eksporPersediaanCsv');
    $routes->get('laporan/persediaan/pdf', 'Pemilik\\Laporan::eksporPersediaanPdf');

    // ------------------------------------------------------
    // RETUR BARANG
    // ------------------------------------------------------
    $routes->get('retur', 'Pemilik\Retur::index');
    $routes->post('retur/simpan', 'Pemilik\Retur::simpan');                      // simpan pengajuan retur
    $routes->post('retur/keputusan/(:num)', 'Pemilik\Retur::keputusan/$1');      // keputusan pemilik
    $routes->post('retur/selesai/(:num)', 'Pemilik\Retur::selesai/$1');          // tandai retur selesai
    $routes->get('retur/cetak/(:num)', 'Pemilik\Retur::cetak/$1');               // cetak berita acara retur
    $routes->get('retur/ekspor', 'Pemilik\Retur::ekspor');                       // ekspor laporan retur

    // Tambahkan di dalam grup pemilik jika route menggunakan group('pemilik', ...).
    $routes->get('retur/ajax/struk-pelanggan/(:num)', 'Pemilik\Retur::strukPelanggan/$1');
    $routes->get('retur/ajax/detail-struk/(:num)/(:num)', 'Pemilik\Retur::detailStrukPelanggan/$1/$2');
    $routes->get('retur/ajax/nota-supplier/(:num)', 'Pemilik\Retur::notaSupplier/$1');
    $routes->get('retur/ajax/detail-nota/(:num)/(:num)', 'Pemilik\Retur::detailNotaSupplier/$1/$2');
    $routes->get('retur/ajax/pelanggan/(:num)/struk', 'Pemilik\Retur::strukPelanggan/$1');
    $routes->get('retur/ajax/pelanggan/(:num)/struk/(:num)', 'Pemilik\Retur::detailStrukPelanggan/$1/$2');
    $routes->get('retur/ajax/supplier/(:num)/nota', 'Pemilik\Retur::notaSupplier/$1');
    $routes->get('retur/ajax/supplier/(:num)/nota/(:num)', 'Pemilik\Retur::detailNotaSupplier/$1/$2');
    $routes->post('retur/pengembalian-tunai/(:num)', 'Pemilik\Retur::pengembalianTunai/$1');
    $routes->post('retur/penyelesaian-supplier/(:num)', 'Pemilik\\Retur::penyelesaianSupplier/$1');

    // ------------------------------------------------------
    // DATA PRODUK
    // ------------------------------------------------------
    $routes->get('produk', 'Pemilik\Produk::index');
    $routes->get('produk/tambah', 'Pemilik\Produk::tambah');
    $routes->post('produk/simpan', 'Pemilik\Produk::simpan');
    $routes->get(
        'produk/unduh-laporan',
        'Pemilik\Produk::unduhLaporan'
    );
    $routes->get('produk/edit/(:num)', 'Pemilik\Produk::edit/$1');
    $routes->post('produk/update/(:num)', 'Pemilik\Produk::update/$1');
    $routes->get('produk/detail/(:num)', 'Pemilik\Produk::detail/$1');
    $routes->post('produk/hapus/(:num)', 'Pemilik\Produk::hapus/$1');

    // ------------------------------------------------------
    // KATEGORI BARANG
    // ------------------------------------------------------
    $routes->get('kategori', 'Pemilik\Kategori::index');
    $routes->get('kategori/tambah', 'Pemilik\Kategori::tambah');
    $routes->post('kategori/simpan', 'Pemilik\Kategori::simpan');
    $routes->get('kategori/edit/(:num)', 'Pemilik\Kategori::edit/$1');
    $routes->post('kategori/update/(:num)', 'Pemilik\Kategori::update/$1');
    $routes->post('kategori/hapus/(:num)', 'Pemilik\Kategori::hapus/$1');

    // ------------------------------------------------------
    // PENGATURAN TOKO
    // ------------------------------------------------------
    $routes->get('pengaturan-toko', 'Pemilik\Pengaturan::index');
    $routes->post('pengaturan-toko/simpan', 'Pemilik\Pengaturan::simpan');
    $routes->post('pengaturan-toko/reset', 'Pemilik\Pengaturan::reset');
    $routes->get('pengaturan-toko/riwayat', 'Pemilik\Pengaturan::riwayat');
    $routes->get('pengaturan-toko/pratinjau', 'Pemilik\Pengaturan::pratinjau');

    // ------------------------------------------------------
    // PERSEDIAAN
    // ------------------------------------------------------
    $routes->get('persediaan', 'Pemilik\Persediaan::index');
    $routes->post('persediaan/pindah', 'Pemilik\Persediaan::pindah');
    $routes->post('persediaan/sesuaikan', 'Pemilik\Persediaan::sesuaikan');

    // ------------------------------------------------------
    // PEMBELIAN BARANG
    // ------------------------------------------------------
    $routes->get('pembelian', 'Pemilik\Pembelian::index');
    $routes->post('pembelian/simpan', 'Pemilik\Pembelian::simpan');
    $routes->get('pembelian/ekspor-pdf', 'Pemilik\\Pembelian::eksporPdf');
    $routes->get('pembelian/struk-pdf/(:num)', 'Pemilik\\Pembelian::strukPdf/$1');

    // ------------------------------------------------------
    // PENJUALAN BARANG
    // ------------------------------------------------------
    $routes->get('penjualan', 'Pemilik\Penjualan::index');
    //$routes->get('penjualan/kasir', 'Pemilik\Penjualan::kasir');
    //$routes->post('penjualan/simpan', 'Pemilik\Penjualan::simpan');
    $routes->get('penjualan/ekspor-pdf', 'Pemilik\Penjualan::eksporPdf');
    $routes->get('penjualan/detail/(:num)', 'Pemilik\Penjualan::detail/$1');
    $routes->get('penjualan/struk/(:num)', 'Pemilik\Penjualan::struk/$1');

    // ------------------------------------------------------
    // DATA PELANGGAN
    // ------------------------------------------------------
    $routes->get('pelanggan', 'Pemilik\Pelanggan::index');
    $routes->get('pelanggan/ekspor-pdf', 'Pemilik\\Pelanggan::eksporPdf');                       // daftar pelanggan
    $routes->post('pelanggan/simpan', 'Pemilik\Pelanggan::simpan');              // simpan pelanggan baru
    $routes->post('pelanggan/update/(:num)', 'Pemilik\Pelanggan::update/$1');    // perbarui data pelanggan
    $routes->post('pelanggan/status/(:num)', 'Pemilik\Pelanggan::status/$1'); // aktif atau nonaktif
    $routes->post('pelanggan/hapus/(:num)', 'Pemilik\Pelanggan::hapus/$1');

    // ------------------------------------------------------
    // MANAJEMEN KARYAWAN
    // Dua alamat disediakan (karyawan dan manajemen-karyawan)
    // supaya link dari kedua versi lama tetap berfungsi.
    // ------------------------------------------------------
    $routes->get('karyawan', 'Pemilik\Karyawan::index');
    $routes->post('karyawan/simpan', 'Pemilik\Karyawan::simpan');
    $routes->post('karyawan/update/(:num)', 'Pemilik\Karyawan::update/$1');
    $routes->post('karyawan/status/(:num)', 'Pemilik\Karyawan::ubahStatus/$1');
    $routes->post('karyawan/hapus/(:num)', 'Pemilik\Karyawan::hapus/$1');

    $routes->get('manajemen-karyawan', 'Pemilik\Karyawan::index');
    $routes->post('manajemen-karyawan/simpan', 'Pemilik\Karyawan::simpan');
    $routes->post('manajemen-karyawan/update/(:num)', 'Pemilik\Karyawan::update/$1');
    $routes->post('manajemen-karyawan/status/(:num)', 'Pemilik\Karyawan::ubahStatus/$1');
    $routes->post('manajemen-karyawan/hapus/(:num)', 'Pemilik\Karyawan::hapus/$1');

    // ------------------------------------------------------
    // DATA SUPPLIER
    // ------------------------------------------------------
    $routes->get('supplier', 'Pemilik\Supplier::index');
    $routes->post('supplier/simpan', 'Pemilik\Supplier::simpan');
    $routes->get(
        'supplier/ekspor-pdf',
        'Pemilik\Supplier::eksporPdf'
    );
    $routes->post('supplier/update/(:num)', 'Pemilik\Supplier::update/$1');
    $routes->post('supplier/status/(:num)', 'Pemilik\Supplier::status/$1');
    $routes->post('supplier/hapus/(:num)', 'Pemilik\Supplier::hapus/$1');

    // ------------------------------------------------------
    // UTANG PELANGGAN
    // ------------------------------------------------------
    $routes->get('utang', 'Pemilik\Utang::index');                               // alamat utama
    $routes->get('utang-pelanggan', 'Pemilik\Utang::index');                     // alamat alternatif link lama
    $routes->get('utang', 'Pemilik\\Utang::index');
    $routes->get('utang-pelanggan', 'Pemilik\\Utang::index');
    $routes->get('utang/pdf', 'Pemilik\\Utang::eksporPdf');

    // ------------------------------------------------------
    // PESANAN ONLINE
    // ------------------------------------------------------
    $routes->get('pesanan-online', 'Pemilik\PesananOnline::index');
    $routes->get(
        'pesanan-online/ekspor',
        'Pemilik\PesananOnline::ekspor'
    );
    $routes->get(
        'pesanan-online/cetak-lembar-ambil/(:num)',
        'Pemilik\PesananOnline::cetakLembarAmbil/$1'
    );
    $routes->post('pesanan-online/konfirmasi/(:num)', 'Pemilik\PesananOnline::konfirmasi/$1');
    $routes->post('pesanan-online/siap-diambil/(:num)', 'Pemilik\PesananOnline::siapDiambil/$1');
    $routes->post('pesanan-online/selesaikan/(:num)', 'Pemilik\PesananOnline::selesaikan/$1');
    $routes->post('pesanan-online/batalkan/(:num)', 'Pemilik\PesananOnline::batalkan/$1');

    // ------------------------------------------------------
    // PESANAN WHATSAPP
    // ------------------------------------------------------
    $routes->get('pesanan-whatsapp', 'Pemilik\PesananWhatsApp::index');
    $routes->post('pesanan-whatsapp/simpan', 'Pemilik\PesananWhatsApp::simpan');
    $routes->post(
        'pesanan-whatsapp/bayar-tunai/(:num)',
        'Pemilik\PesananWhatsApp::bayarTunai/$1'
    );

    $routes->post(
        'pesanan-whatsapp/mulai-qris/(:num)',
        'Pemilik\PesananWhatsApp::mulaiQris/$1'
    );

    $routes->post(
        'pesanan-whatsapp/upload-bukti-qris/(:num)',
        'Pemilik\PesananWhatsApp::uploadBuktiQris/$1'
    );

    $routes->post('pesanan-whatsapp/konfirmasi/(:num)', 'Pemilik\PesananWhatsApp::konfirmasi/$1');
    $routes->post('pesanan-whatsapp/siap-diambil/(:num)', 'Pemilik\PesananWhatsApp::siapDiambil/$1');
    $routes->post('pesanan-whatsapp/selesaikan/(:num)', 'Pemilik\PesananWhatsApp::selesaikan/$1');
    $routes->post('pesanan-whatsapp/batalkan/(:num)', 'Pemilik\PesananWhatsApp::batalkan/$1');

    $routes->get(
        'pesanan-whatsapp/cetak-laporan',
        'Pemilik\PesananWhatsApp::cetakLaporan'
    );
    $routes->get(
        'pesanan-whatsapp/ekspor-rekap-harian',
        'Pemilik\PesananWhatsApp::eksporRekapHarian'
    );

    // ------------------------------------------------------
    // BARANG RUSAK DAN KEDALUWARSA
    // ------------------------------------------------------
    $routes->get('barang-rusak', 'Pemilik\BarangRusak::index');
    $routes->post('barang-rusak/simpan', 'Pemilik\BarangRusak::simpan');
    $routes->post('barang-rusak/keputusan/(:num)', 'Pemilik\BarangRusak::keputusan/$1');
    $routes->get('barang-rusak/cetak/(:num)', 'Pemilik\BarangRusak::cetak/$1');
    $routes->get('barang-rusak/ekspor', 'Pemilik\BarangRusak::ekspor');

    // ------------------------------------------------------
    // STOK OPNAME PERSEDIAAN
    // ------------------------------------------------------
    $routes->get('stok-opname', 'Pemilik\StokOpname::index');                            // halaman utama
    $routes->post('stok-opname/sesi-baru', 'Pemilik\StokOpname::sesiBaru');              // buat sesi opname baru
    $routes->post('stok-opname/item/simpan', 'Pemilik\StokOpname::simpanItem');          // tambah hasil hitung barang
    $routes->post('stok-opname/item/hapus/(:num)', 'Pemilik\StokOpname::hapusItem/$1');  // hapus item hitungan
    $routes->post('stok-opname/ajukan/(:num)', 'Pemilik\StokOpname::ajukan/$1');         // ajukan hasil opname
    $routes->post('stok-opname/keputusan/(:num)', 'Pemilik\StokOpname::keputusan/$1');   // keputusan pemilik
    $routes->post('stok-opname/hitung-ulang/(:num)', 'Pemilik\StokOpname::hitungUlang/$1'); // minta hitung ulang
    $routes->get('stok-opname/cetak/(:num)', 'Pemilik\StokOpname::cetak/$1');            // cetak berita acara
    $routes->get('stok-opname/ekspor', 'Pemilik\StokOpname::ekspor');                    // ekspor laporan

    // ------------------------------------------------------
    // LAPORAN BISNIS
    // ------------------------------------------------------
    $routes->get('laporan', 'Pemilik\Laporan::index');
    $routes->get('laporan/penjualan', 'Pemilik\Laporan::penjualan');
    $routes->get(
        'laporan/penjualan/pdf',
        'Pemilik\Laporan::eksporPenjualanPdf'
    );

    $routes->get(
        'laporan/detail-penjualan/(:num)',
        'Pemilik\Laporan::detailPenjualan/$1'
    );
    $routes->get('laporan/pembelian', 'Pemilik\Laporan::pembelian');
    $routes->get('laporan/persediaan', 'Pemilik\Laporan::persediaan');
    $routes->get('laporan/detail-penjualan/(:num)', 'Pemilik\Laporan::detailPenjualan/$1');
    $routes->get('laporan/detail-pembelian/(:num)', 'Pemilik\Laporan::detailPembelian/$1');
    $routes->get('laporan/ekspor', 'Pemilik\Laporan::ekspor');
});

// ==========================================================
// AREA KARYAWAN
// Wajib login dan role Karyawan.
// ==========================================================
$routes->group('karyawan', ['filter' => ['auth', 'role:Karyawan']], static function ($routes) {

    // Dashboard
    $routes->get('dashboard', 'Karyawan\Dashboard::index');

    // Data Barang
    $routes->get('barang/ekspor-pdf', 'Karyawan\DataBarang::eksporPdf');
    $routes->get('barang', 'Karyawan\DataBarang::index');
    $routes->get('barang/tambah', 'Karyawan\DataBarang::tambah');
    $routes->post('barang/simpan', 'Karyawan\DataBarang::simpan');
    $routes->get('barang/ubah/(:num)', 'Karyawan\DataBarang::ubah/$1');
    $routes->post('barang/update/(:num)', 'Karyawan\DataBarang::update/$1');
    $routes->post('barang/status/(:num)', 'Karyawan\DataBarang::status/$1');

    // Persediaan
    $routes->get('persediaan', 'Karyawan\Persediaan::index');
    $routes->post('persediaan/pindah', 'Karyawan\Persediaan::pindah');
    $routes->post('persediaan/penyesuaian', 'Karyawan\Persediaan::penyesuaian');

    // Pembelian
    $routes->get('pembelian', 'Karyawan\Pembelian::index');
    $routes->post('pembelian/simpan', 'Karyawan\Pembelian::simpan');
    $routes->get('pembelian/bukti/(:num)', 'Karyawan\Pembelian::bukti/$1');

    // Penjualan (Kasir)
    $routes->get('penjualan', 'Karyawan\Penjualan::index');
    $routes->get('penjualan/pelanggan', 'Karyawan\Penjualan::pelanggan');
    $routes->post('penjualan/pelanggan-baru', 'Karyawan\Penjualan::pelangganBaru');
    $routes->post('penjualan/simpan', 'Karyawan\Penjualan::simpan');
    $routes->get('penjualan/nota/(:num)', 'Karyawan\Penjualan::nota/$1');
    $routes->get('penjualan/terakhir', 'Karyawan\Penjualan::terakhir');

    // ======================================================
    // PESANAN ONLINE
    // ======================================================
    $routes->get('pesanan-online', 'Karyawan\PesananOnline::index');
    $routes->post('pesanan-online/status/(:num)', 'Karyawan\PesananOnline::status/$1');
    $routes->post('pesanan-online/batal/(:num)', 'Karyawan\PesananOnline::batal/$1');
    $routes->post('pesanan-online/selesai/(:num)', 'Karyawan\PesananOnline::selesai/$1');

    // ======================================================
    // VERIFIKASI PEMBAYARAN QRIS
    // ======================================================

    $routes->get('verifikasi-pembayaran', 'Karyawan\VerifikasiPembayaran::index');
    $routes->get('verifikasi-pembayaran/bukti/(:num)', 'Karyawan\VerifikasiPembayaran::bukti/$1');
    $routes->post('verifikasi-pembayaran/setujui/(:num)', 'Karyawan\VerifikasiPembayaran::setujui/$1');
    $routes->post('verifikasi-pembayaran/tolak/(:num)', 'Karyawan\VerifikasiPembayaran::tolak/$1');
    $routes->get('verifikasi-pembayaran/utang/bukti/(:segment)', 'Karyawan\VerifikasiPembayaran::buktiUtang/$1');
    $routes->post('verifikasi-pembayaran/utang/setujui/(:segment)', 'Karyawan\VerifikasiPembayaran::setujuiUtang/$1');
    $routes->post('verifikasi-pembayaran/utang/tolak/(:segment)', 'Karyawan\VerifikasiPembayaran::tolakUtang/$1');

    // ======================================================
    // PESANAN WHATSAPP
    // ======================================================
    $routes->get('pesanan-whatsapp', 'Karyawan\PesananWhatsApp::index');
    $routes->post('pesanan-whatsapp/wa', 'Karyawan\PesananWhatsApp::catatWa');
    $routes->post('pesanan-whatsapp/status/(:num)', 'Karyawan\PesananWhatsApp::status/$1');
    $routes->post('pesanan-whatsapp/batal/(:num)', 'Karyawan\PesananWhatsApp::batal/$1');
    $routes->post('pesanan-whatsapp/selesai/(:num)', 'Karyawan\PesananWhatsApp::selesai/$1');

    // Data Pelanggan
    $routes->get('pelanggan', 'Karyawan\DataPelanggan::index');
    $routes->post('pelanggan/simpan', 'Karyawan\DataPelanggan::simpan');
    $routes->post('pelanggan/update/(:num)', 'Karyawan\DataPelanggan::update/$1');
    $routes->post('pelanggan/status/(:num)', 'Karyawan\DataPelanggan::status/$1');

    // Utang Pelanggan
    $routes->get('utang', 'Karyawan\UtangPelanggan::index');
    $routes->get('utang/rekap', 'Karyawan\UtangPelanggan::rekap');
    $routes->post('utang/bayar', 'Karyawan\UtangPelanggan::bayar');
    $routes->get('utang/kuitansi/(:segment)', 'Karyawan\UtangPelanggan::kuitansi/$1');
    $routes->get('utang/buku/(:num)', 'Karyawan\UtangPelanggan::buku/$1');

    // Barang Rusak
    $routes->get('barang-rusak', 'Karyawan\BarangRusak::index');
    $routes->get('barang-rusak/ekspor', 'Karyawan\BarangRusak::ekspor');
    $routes->post('barang-rusak/simpan', 'Karyawan\BarangRusak::simpan');
    $routes->post('barang-rusak/verifikasi/(:num)', 'Karyawan\BarangRusak::verifikasi/$1');

    // Riwayat Transaksi
    $routes->get('riwayat-transaksi', 'Karyawan\RiwayatTransaksi::index');
    $routes->get('riwayat-transaksi/ekspor', 'Karyawan\RiwayatTransaksi::ekspor');

    // Pengaturan Akun
    $routes->get('pengaturan-akun', 'Karyawan\PengaturanAkun::index');
    $routes->post('pengaturan-akun/password', 'Karyawan\PengaturanAkun::ubahPassword');

    // Menu lain (sementara).
    // HARUS PALING BAWAH di grup ini, karena (:segment) menangkap semua alamat sisa.
    $routes->get('(:segment)', 'Karyawan\Halaman::show/$1');
});

// ==========================================================
// AREA PELANGGAN
// Wajib login dan role Pelanggan.
// ==========================================================
$routes->group('pelanggan', ['filter' => ['auth', 'role:Pelanggan']], static function ($routes) {

    // Dashboard
    $routes->get('dashboard', 'Pelanggan\Dashboard::index');

    // Katalog
    $routes->get('katalog', 'Pelanggan\Katalog::index');
    $routes->get('produk/(:num)', 'Pelanggan\Produk::detail/$1');

    // Keranjang (termasuk endpoint badge notifikasi di navbar)
    $routes->get('keranjang', 'Pelanggan\Keranjang::index');
    $routes->get('keranjang/jumlah', 'Pelanggan\Keranjang::jumlah');
    $routes->post('keranjang/tambah', 'Pelanggan\Keranjang::tambah');
    $routes->post('keranjang/ubah', 'Pelanggan\Keranjang::ubah');
    $routes->post('keranjang/hapus', 'Pelanggan\Keranjang::hapus');

    // Pesanan (rute statis harus di atas rute dinamis)
    $routes->get('pesanan', 'Pelanggan\Pesanan::index');                         // Pesanan Saya dan Nota Digital (?lihat=KODE)
    $routes->post('pesanan/batalkan/(:num)', 'Pelanggan\Pesanan::batalkan/$1');
    $routes->get('pesanan/buat', 'Pelanggan\Pesanan::buat');                     // halaman checkout
    $routes->get(
        'pesanan/berhasil/(:segment)',
        'Pelanggan\Pesanan::berhasil/$1'
    );
    // PERBAIKAN: form di keranjang/index.php mengirim POST ke pesanan/buat.
    // Method buat() tidak membaca data POST (item diambil dari tabel keranjang),
    // jadi aman dipetakan ke method yang sama. CSRF tetap diperiksa oleh filter global.
    $routes->post('pesanan/buat', 'Pelanggan\Pesanan::buat');
    $routes->post('pesanan/simpan', 'Pelanggan\Pesanan::simpan');                // simpan pesanan
    $routes->get('pesanan/pesan-kembali/(:segment)', 'Pelanggan\Pesanan::pesanKembali/$1');

    // Pembayaran
    $routes->get('pembayaran', 'Pelanggan\Pembayaran::index');                           // arahkan ke pesanan yang menunggu
    $routes->get('pesanan/pembayaran/(:segment)', 'Pelanggan\Pembayaran::halaman/$1');   // halaman bayar dan unggah bukti
    $routes->post('pembayaran/unggah/(:segment)', 'Pelanggan\Pembayaran::unggahBukti/$1'); // unggah bukti QRIS
    $routes->get('pembayaran/status/(:segment)', 'Pelanggan\Pembayaran::status/$1');     // cek status dan kedaluwarsa

    // ==========================================
    // PROFIL PELANGGAN
    // ==========================================

    // Menampilkan halaman profil
    $routes->get('profil', 'Pelanggan\Profil::index');

    // Menyimpan perubahan data diri
    $routes->post('profil/simpan', 'Pelanggan\Profil::simpan');

    // Mengubah kata sandi
    $routes->post('profil/password', 'Pelanggan\Profil::password');

    // Mengatur preferensi notifikasi
    $routes->post('profil/notifikasi', 'Pelanggan\Profil::notifikasi');

    // Mengunggah foto profil
    $routes->post('profil/foto', 'Pelanggan\Profil::foto');

    // DIHAPUS: route pesanan-whatsapp dan pesanan-whatsapp/wa yang mengarah ke
    // controller Karyawan. Jika pelanggan memang butuh fitur ini, buat controller
    // Pelanggan\PesananWhatsApp sendiri lalu daftarkan di sini.
});
