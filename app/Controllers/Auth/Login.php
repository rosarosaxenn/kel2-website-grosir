<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\{PelangganModel, PenggunaModel};
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Login satu pintu untuk tiga peran: Pemilik, Karyawan, dan Pelanggan.
 * Lokasi: app/Controllers/Auth/Login.php
 *
 * Aturan masuk:
 * - Pelanggan masuk dengan email atau nomor HP (tabel pelanggan).
 * - Pemilik dan Karyawan masuk dengan email atau username (tabel pengguna).
 * - Kolom 'role' dari form boleh diisi atau dikosongkan. Kalau diisi, akun
 *   harus cocok dengan peran itu. Kalau kosong, dicoba pelanggan dulu, lalu staf.
 */
class Login extends BaseController
{
    private const PERAN_VALID = ['pemilik', 'karyawan', 'pelanggan'];

    // Pesan gagal dibuat sama untuk semua kasus supaya tidak membocorkan
    // apakah email atau akunnya ada.
    private const PESAN_GAGAL = 'Email, kata sandi, atau peran tidak sesuai.';

    // Menampilkan halaman login, atau langsung mengarahkan jika sudah login.
    public function index()
    {
        helper('auth');
        $role = session('role');

        if (session('logged_in') && in_array($role, ['Pemilik', 'Karyawan', 'Pelanggan'], true)) {
            return redirect()->to(dashboard_url($role));
        }

        // Session sisa atau rusak (logged_in tanpa role valid): bersihkan agar tidak loop ke /login
        if (session('logged_in')) {
            session()->destroy();
        }

        return view('auth/login');
    }

    // Memproses form login untuk ketiga peran.
    public function attempt()
    {
        helper('auth');

        // Form boleh mengirim kolom 'email' atau 'identitas'. Isinya bisa email,
        // username, atau nomor HP, jadi disamakan ke huruf kecil dulu.
        $identitas = strtolower(trim((string) ($this->request->getPost('email') ?? $this->request->getPost('identitas'))));
        $password  = (string) $this->request->getPost('password');
        $peran     = strtolower(trim((string) $this->request->getPost('role')));

        // Tolak input kosong, atau peran yang bukan salah satu dari tiga peran.
        if ($identitas === '' || $password === '' || ($peran !== '' && ! in_array($peran, self::PERAN_VALID, true))) {
            return redirect()->back()->withInput()->with('error', self::PESAN_GAGAL);
        }

        // Jalur pelanggan: dipakai jika peran dikosongkan atau dipilih Pelanggan.
        if ($peran === '' || $peran === 'pelanggan') {
            $hasil = $this->masukSebagaiPelanggan($identitas, $password);
            if ($hasil !== null) {
                return $hasil;
            }
        }

        // Jalur staf (Pemilik atau Karyawan): dipakai jika peran bukan Pelanggan.
        if ($peran !== 'pelanggan') {
            $hasil = $this->masukSebagaiStaf($identitas, $password, $peran);
            if ($hasil !== null) {
                return $hasil;
            }
        }

        return redirect()->back()->withInput()->with('error', self::PESAN_GAGAL);
    }

    // Keluar dari akun. Rute POST /logout menunjuk ke method ini.
    public function logout()
    {
        session()->destroy();

        return redirect()->to('login');
    }

    /**
     * Mencocokkan akun pelanggan lewat email atau nomor HP.
     * Mengembalikan redirect ke dashboard jika berhasil, atau null jika tidak cocok.
     */
    private function masukSebagaiPelanggan(string $identitas, string $password): ?RedirectResponse
    {
        $p = (new PelangganModel())
            ->where('status_aktif', true)
            ->groupStart()
                ->where('LOWER(email) =', $identitas)
                ->orWhere('no_hp', $identitas)
            ->groupEnd()
            ->first();

        // Akun pelanggan yang dibuat kasir bisa belum punya password, jadi dicek dulu.
        if (! $p || ! $p['password_hash'] || ! password_verify($password, $p['password_hash'])) {
            return null;
        }

        session()->regenerate();
        session()->set([
            'logged_in'    => true,
            'role'         => 'Pelanggan',
            'id_pelanggan' => (int) $p['id_pelanggan'],
            'nama'         => $p['nama_pelanggan'],
            'email'        => $p['email'] ?? '',
            'foto'         => $p['foto'] ?? '',
        ]);

        return redirect()->to('pelanggan/dashboard');
    }

    /**
     * Mencocokkan akun Pemilik atau Karyawan lewat email atau username.
     * $peran kosong berarti peran ditentukan dari data di database.
     */
    private function masukSebagaiStaf(string $identitas, string $password, string $peran): ?RedirectResponse
    {
        $model = new PenggunaModel();

        $model->where('status_aktif', true);

        // Jika peran dipilih di form, akun harus punya peran yang sama.
        if ($peran !== '') {
            $model->where('role', ucfirst($peran));
        }

        $u = $model
            ->groupStart()
                ->where('LOWER(email) =', $identitas)
                ->orWhere('LOWER(username) =', $identitas)
            ->groupEnd()
            ->first();

        if (! $u || ! password_verify($password, $u['password_hash'])) {
            return null;
        }

        // Catat waktu login terakhir.
        $model->update($u['id_pengguna'], ['terakhir_login' => date('Y-m-d H:i:s')]);

        session()->regenerate();
        session()->set([
            'logged_in'   => true,
            'role'        => $u['role'],
            'id_pengguna' => (int) $u['id_pengguna'],
            'nama'        => $u['nama_lengkap'],
        ]);

        return redirect()->to(dashboard_url($u['role']));
    }
}