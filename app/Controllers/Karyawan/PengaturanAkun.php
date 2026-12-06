<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use App\Models\PengaturanAkunModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class PengaturanAkun extends BaseController
{
    private PengaturanAkunModel $m;

    private const MODUL = [
        ['shopping_cart', 'Penjualan (Kasir POS)', 'Transaksi cepat, barcode scan, dan cetak nota thermal', 'karyawan/penjualan'],
        ['inventory_2', 'Data Barang dan Persediaan', 'Cek stok barang, kategori, dan rak display', 'karyawan/barang'],
        ['shopping_bag', 'Pembelian Barang', 'Catat pembelian barang dari pemasok', 'karyawan/pembelian'],
        ['chat', 'Pesanan WhatsApp', 'Input pesanan WhatsApp dan siapkan pengambilan', 'karyawan/pesanan-whatsapp'],
        ['local_mall', 'Pesanan Online', 'Pantau pesanan online dan pengambilan', 'karyawan/pesanan-online'],
        ['group', 'Data Pelanggan', 'Lihat dan kelola data pelanggan', 'karyawan/pelanggan'],
        ['account_balance_wallet', 'Utang Pelanggan', 'Catat pembayaran utang pelanggan', 'karyawan/utang'],
        ['delete_sweep', 'Barang Rusak', 'Catat barang rusak dan kedaluwarsa', 'karyawan/barang-rusak'],
        ['receipt_long', 'Riwayat Transaksi Kasir', 'Periksa transaksi dan cetak ulang nota', 'karyawan/riwayat-transaksi'],
    ];

    private const DIBATASI = [
        ['group', 'Manajemen Karyawan dan Gaji', 'Pengelolaan staf, gaji, dan tingkatan role akun.'],
        ['monitoring', 'Laporan Keuangan Komprehensif', 'Rekap laba, margin, setoran bank, dan laporan keuangan.'],
        ['store', 'Pengaturan Toko', 'Konfigurasi identitas toko, payment gateway, dan perangkat.'],
        ['delete_forever', 'Penghapusan Transaksi dan Data Master', 'Penghapusan nota dan perubahan data penting yang dibatasi untuk Owner.'],
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->m = new PengaturanAkunModel();
    }

    private function idPengguna(): int
    {
        foreach (['id_pengguna', 'user_id', 'id'] as $key) {
            $value = session($key);
            if ($value !== null && $value !== '') return (int) $value;
        }

        $user = session('user');
        if (is_array($user)) {
            foreach (['id_pengguna', 'id'] as $key) {
                if (! empty($user[$key])) return (int) $user[$key];
            }
        }

        return 0;
    }

    private function idToko(): ?int
    {
        helper('karyawan');
        if (session('id_toko')) return (int) session('id_toko');

        if (function_exists('kry_toko_id')) {
            $id = kry_toko_id();
            return $id ? (int) $id : null;
        }

        return null;
    }

    private function kolomFoto(): ?string
    {
        $db = db_connect();
        $fields = $db->getFieldNames('pengguna');

        foreach (['foto_profil', 'foto', 'avatar', 'gambar_profil'] as $candidate) {
            if (in_array($candidate, $fields, true)) return $candidate;
        }

        return null;
    }

    public function index()
    {
        $id = $this->idPengguna();
        $akun = $id ? $this->m->akun($id) : null;

        if (! $akun) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Data akun tidak ditemukan. Silakan masuk kembali.');
        }

        $kolomUsername = $this->m->kolomUsername();
        $username = $kolomUsername ? (string) ($akun[$kolomUsername] ?? '') : '';

        $terminal = $this->m->terminal($this->idToko());
        $nPos = count(array_filter($terminal, static fn ($t) => strtolower($t['jenis']) === 'pos'));
        $nTab = count($terminal) - $nPos;

        $role = (string) ($akun['role'] ?? session('role') ?? 'karyawan');
        $role = ucfirst(strtolower($role));

        $kolomFoto = $this->kolomFoto();
        $fotoProfil = $kolomFoto ? trim((string) ($akun[$kolomFoto] ?? '')) : '';

        return view('karyawan/pengaturan-akun/index', [
            'title' => 'Pengaturan Akun',
            'aktif' => 'pengaturan-akun',
            'nama' => (string) ($akun['nama_lengkap'] ?? session('nama') ?? 'Karyawan'),
            'username' => $username,
            'fotoProfil' => $fotoProfil,
            'peran' => $role === 'Karyawan' ? 'Karyawan Toko' : $role,
            'statusAkun' => ! array_key_exists('status_aktif', $akun) || filter_var($akun['status_aktif'], FILTER_VALIDATE_BOOLEAN),
            'ganti' => $this->m->terakhirGanti($id),
            'terminal' => $terminal,
            'nPos' => $nPos,
            'nTab' => $nTab,
            'modul' => self::MODUL,
            'dibatasi' => self::DIBATASI,
            'badge' => $this->m->badge($this->idToko()),
            'galat' => session()->getFlashdata('galat') ?? [],
            'sukses' => session()->getFlashdata('sukses'),
        ]);
    }

    public function uploadFoto()
    {
        $id = $this->idPengguna();
        if (! $id) {
            return redirect()->to(site_url('login'))->with('foto_error', 'Sesi login tidak ditemukan.');
        }

        $kolomFoto = $this->kolomFoto();
        if (! $kolomFoto) {
            return redirect()->to(site_url('karyawan/pengaturan-akun'))
                ->with('foto_error', 'Kolom foto profil belum tersedia pada tabel pengguna. Tambahkan kolom foto_profil terlebih dahulu.');
        }

        $file = $this->request->getFile('foto_profil');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->to(site_url('karyawan/pengaturan-akun'))->with('foto_error', 'Pilih foto terlebih dahulu.');
        }

        if (! $file->isValid()) {
            return redirect()->to(site_url('karyawan/pengaturan-akun'))->with('foto_error', 'File foto gagal diunggah.');
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            return redirect()->to(site_url('karyawan/pengaturan-akun'))->with('foto_error', 'Ukuran foto maksimal 2 MB.');
        }

        $mime = $file->getMimeType();
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (! isset($allowed[$mime])) {
            return redirect()->to(site_url('karyawan/pengaturan-akun'))->with('foto_error', 'Format foto harus JPG, PNG, atau WEBP.');
        }

        $folder = FCPATH . 'uploads/profil';
        if (! is_dir($folder) && ! mkdir($folder, 0775, true) && ! is_dir($folder)) {
            return redirect()->to(site_url('karyawan/pengaturan-akun'))->with('foto_error', 'Folder uploads/profil tidak dapat dibuat.');
        }

        $namaFile = 'profil_' . $id . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $lama = (string) (db_connect()->table('pengguna')->select($kolomFoto)->where('id_pengguna', $id)->get()->getRowArray()[$kolomFoto] ?? '');

        if (! $file->move($folder, $namaFile)) {
            return redirect()->to(site_url('karyawan/pengaturan-akun'))->with('foto_error', 'Foto gagal disimpan ke folder uploads/profil.');
        }

        $updated = db_connect()->table('pengguna')
            ->where('id_pengguna', $id)
            ->update([$kolomFoto => $namaFile]);

        if (! $updated) {
            @unlink($folder . DIRECTORY_SEPARATOR . $namaFile);
            return redirect()->to(site_url('karyawan/pengaturan-akun'))->with('foto_error', 'Nama file foto gagal disimpan ke database.');
        }

        if ($lama !== '' && basename($lama) === $lama && is_file($folder . DIRECTORY_SEPARATOR . $lama)) {
            @unlink($folder . DIRECTORY_SEPARATOR . $lama);
        }

        return redirect()->to(site_url('karyawan/pengaturan-akun'))
            ->with('foto_sukses', 'Foto profil berhasil diperbarui.');
    }

    public function ubahPassword()
    {
        $kembali = redirect()->to(site_url('karyawan/pengaturan-akun'));
        $id = $this->idPengguna();

        if (! $id) {
            return $kembali->with('galat', ['umum' => 'Sesi login tidak ditemukan. Silakan masuk ulang.']);
        }

        $lama = (string) $this->request->getPost('password_lama');
        $baru = (string) $this->request->getPost('password_baru');
        $konfirmasi = (string) $this->request->getPost('password_konfirmasi');
        $errors = [];

        $hashLama = $this->m->hashPassword($id);
        if ($lama === '') {
            $errors['password_lama'] = 'Masukkan password saat ini.';
        } elseif ($hashLama === '' || ! password_verify($lama, $hashLama)) {
            $errors['password_lama'] = 'Password saat ini tidak sesuai.';
        }

        if (mb_strlen($baru) < 8) {
            $errors['password_baru'] = 'Password baru minimal 8 karakter.';
        } elseif (! preg_match('/[a-z]/', $baru) || ! preg_match('/[A-Z]/', $baru) || ! preg_match('/\d/', $baru)) {
            $errors['password_baru'] = 'Gunakan huruf besar, huruf kecil, dan angka.';
        } elseif ($baru === $lama) {
            $errors['password_baru'] = 'Password baru harus berbeda dari password saat ini.';
        }

        if ($konfirmasi !== $baru) {
            $errors['password_konfirmasi'] = 'Konfirmasi password tidak sama dengan password baru.';
        }

        if ($errors) return $kembali->with('galat', $errors);

        $oleh = (string) (session('nama') ?? 'Karyawan');
        if (! $this->m->ubahPassword($id, $baru, $oleh)) {
            return $kembali->with('galat', ['umum' => 'Password gagal disimpan. Periksa struktur tabel dan log aplikasi.']);
        }

        return $kembali->with('sukses', 'Password berhasil diperbarui dan tersimpan pada akun karyawan.');
    }
}
