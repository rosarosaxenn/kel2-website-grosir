# 🛒 GROSIR BU DEWI
### Sistem Informasi Manajemen Grosir Berbasis Web

**Grosir Bu Dewi** merupakan aplikasi berbasis web yang dikembangkan untuk membantu pengelolaan operasional toko grosir secara terintegrasi. Sistem ini dirancang untuk mempermudah pengelolaan produk, persediaan, transaksi penjualan, pembelian, pelanggan, supplier, serta penyajian laporan bisnis.

Aplikasi ini dikembangkan menggunakan framework CodeIgniter 4 dengan database PostgreSQL.

## 📌 Informasi Proyek

| Informasi | Keterangan |
|---|---|
| Nama Aplikasi | Grosir Bu Dewi |
| Jenis Aplikasi | Sistem Informasi Manajemen Grosir |
| Platform | Web |
| Framework | CodeIgniter 4 |
| Bahasa Pemrograman | PHP |
| Database | PostgreSQL |
| Frontend | HTML, CSS, JavaScript |
| Repository | GitHub |

## 🎯 Tujuan Pengembangan

1. Mempermudah pengelolaan operasional toko grosir.
2. Meningkatkan efisiensi pencatatan transaksi penjualan dan pembelian.
3. Mempermudah pemantauan stok dan persediaan barang.
4. Membantu pemilik dalam memantau pendapatan dan pengeluaran.
5. Menyediakan laporan bisnis berdasarkan data transaksi.
6. Mengintegrasikan aktivitas pemilik, karyawan, dan pelanggan dalam satu sistem.

## ✨ Fitur Aplikasi

### 1. Pemilik (Owner)
1. Dashboard dan ringkasan bisnis.
2. Manajemen data produk.
3. Manajemen kategori barang.
4. Pengelolaan persediaan dan stok.
5. Manajemen pembelian dan supplier.
6. Pengelolaan penjualan.
7. Manajemen data pelanggan.
8. Pengelolaan data karyawan.
9. Pengelolaan utang pelanggan.
10. Laporan penjualan, pembelian, dan persediaan.
11. Ekspor laporan dan dokumen PDF.
12. Pengaturan toko.

### 2. Karyawan
1. Dashboard karyawan.
2. Pengelolaan transaksi penjualan.
3. Pengelolaan pesanan pelanggan.
4. Pengelolaan persediaan sesuai hak akses.
5. Pengelolaan barang rusak.
6. Pengelolaan aktivitas operasional toko.

### 3. Pelanggan
1. Registrasi dan login akun.
2. Melihat katalog produk.
3. Melihat detail produk.
4. Mengelola keranjang belanja.
5. Melakukan pemesanan.
6. Melihat riwayat pesanan.
7. Mengelola profil pelanggan.
8. Melakukan pembayaran sesuai metode yang tersedia.

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP | Backend aplikasi |
| CodeIgniter 4 | Framework backend |
| PostgreSQL | Database |
| HTML5 | Struktur halaman |
| CSS3 | Tampilan aplikasi |
| JavaScript | Interaksi halaman |
| Bootstrap / Tailwind CSS | Pengembangan antarmuka |
| Composer | Manajemen dependensi PHP |
| Git | Version control |
| GitHub | Penyimpanan source code |

## ⚙️ Persyaratan Sistem

Sebelum menjalankan aplikasi, pastikan perangkat sudah memiliki:

1. PHP dengan versi yang memenuhi persyaratan CodeIgniter 4.
2. Composer.
3. PostgreSQL.
4. Apache atau web server yang mendukung PHP.
5. Git.
6. Web browser.

## 🚀 Instalasi dan Menjalankan Aplikasi

### 1. Clone Repository

```bash
git clone https://github.com/USERNAME/kel2-website-grosir.git
```

Masuk ke direktori proyek:

```bash
cd kel2-website-grosir
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Konfigurasi Environment

Salin file `env` menjadi `.env`.

Pada Windows:

```powershell
Copy-Item env .env
```

Sesuaikan konfigurasi aplikasi dan database pada file `.env`.

### 4. Konfigurasi Database PostgreSQL

Sesuaikan konfigurasi koneksi database dengan PostgreSQL yang digunakan.

Contoh konfigurasi:

```ini
CI_ENVIRONMENT = development

database.default.hostname = localhost
database.default.database = grosir_bu_dewi
database.default.username = postgres
database.default.password = PASSWORD_DATABASE
database.default.port = 5432
database.default.DBDriver = Postgre
```

Ganti konfigurasi tersebut sesuai dengan lingkungan database masing masing.

### 5. Siapkan Database

Buat database PostgreSQL dengan nama yang sesuai dengan konfigurasi aplikasi.

Import database proyek yang telah disiapkan ke PostgreSQL.

### 6. Jalankan Aplikasi

```bash
php spark serve
```

Buka browser:

```text
http://localhost:8080
```

## 🔐 Keamanan Aplikasi

Beberapa hal yang perlu diperhatikan:

1. File `.env` tidak boleh diunggah ke repository publik.
2. Password database harus disimpan dalam environment variables.
3. API key dan kredensial layanan eksternal harus dijaga kerahasiaannya.
4. Hak akses pengguna harus disesuaikan dengan peran masing masing.
5. File upload harus divalidasi sebelum disimpan.
6. Gunakan HTTPS pada lingkungan produksi.

## 🗄️ Database dan Penyimpanan File

Aplikasi menggunakan PostgreSQL sebagai sistem manajemen basis data.

Penyimpanan gambar produk, foto profil, dan dokumen hasil unggahan aplikasi perlu menggunakan penyimpanan persisten pada lingkungan hosting agar file tidak hilang ketika aplikasi mengalami restart atau deployment ulang.

## 🌐 Deployment

Aplikasi dipersiapkan untuk deployment menggunakan layanan hosting yang mendukung PHP dan CodeIgniter 4.

Repository GitHub digunakan sebagai sumber kode aplikasi, sedangkan database PostgreSQL dan penyimpanan file dikonfigurasi secara terpisah pada lingkungan hosting.

## 👥 Pengembangan

Proyek ini dikembangkan sebagai bagian dari kegiatan pembelajaran dan pengembangan perangkat lunak pada Program Studi Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Medan.

## 📄 Lisensi

Proyek ini dikembangkan untuk keperluan pembelajaran dan pengembangan sistem informasi Grosir Bu Dewi.

---

**GROSIR BU DEWI**

*Sistem Informasi Manajemen Grosir Berbasis Web*

