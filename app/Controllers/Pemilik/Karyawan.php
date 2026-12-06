<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\ManajemenKaryawanModel;

class Karyawan extends BaseController
{
    protected ManajemenKaryawanModel $karyawan;

    public function __construct()
    {
        $this->karyawan = new ManajemenKaryawanModel();
    }

    private function idPemilik(): ?int
    {
        $id = session()->get('id_pengguna');

        return $id ? (int) $id : null;
    }

    public function index()
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $status  = trim((string) $this->request->getGet('status'));
        $posisi  = trim((string) $this->request->getGet('posisi'));
        $detail  = (int) $this->request->getGet('detail');

        $data = [
            'title'       => 'Manajemen Karyawan',
            'statistik'   => $this->karyawan->statistik(),
            'karyawan'    => $this->karyawan->daftarKaryawan(
                $keyword,
                $status,
                $posisi
            ),
            'keyword'     => $keyword,
            'filterStatus'=> $status,
            'filterPosisi'=> $posisi,
            'toko'        => $this->karyawan->daftarToko(),
            'selected'    => null,
            'penugasan'   => [],
            'riwayat'     => $this->karyawan->riwayatAktivitas(15),
            'riwayatDetail' => [],
        ];

        if ($detail > 0) {
            $data['selected'] = $this->karyawan->detailKaryawan($detail);

            if ($data['selected']) {
                $data['penugasan'] = $this->karyawan
                    ->penugasanKaryawan($detail);

                $data['riwayatDetail'] = $this->karyawan
                    ->riwayatKaryawan($detail, 10);
            }
        }

        return view('Pemilik/Karyawan/index', $data);
    }

    public function simpan()
    {
        $rules = [
            'nama_lengkap' => 'required|min_length[3]|max_length[150]',
            'username' => 'required|min_length[4]|max_length[80]',
            'password' => 'required|min_length[8]',
            'email' => 'permit_empty|valid_email',
            'no_whatsapp' => 'permit_empty|max_length[25]',
            'nik' => 'permit_empty|max_length[30]',
            'posisi' => 'required|max_length[100]',
            'shift_kerja' => 'permit_empty|max_length[100]',
            'id_toko' => 'required|is_natural_no_zero',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $username = trim((string) $this->request->getPost('username'));

        if ($this->karyawan->usernameSudahAda($username)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Username sudah digunakan.');
        }

        $idToko = (int) $this->request->getPost('id_toko');

        $data = [
            'nama_lengkap' => trim((string) $this->request->getPost('nama_lengkap')),
            'username' => $username,
            'password_hash' => password_hash(
                (string) $this->request->getPost('password'),
                PASSWORD_DEFAULT
            ),
            'role' => 'Karyawan',
            'email' => trim((string) $this->request->getPost('email')),
            'no_whatsapp' => trim((string) $this->request->getPost('no_whatsapp')),
            'nik' => trim((string) $this->request->getPost('nik')),
            'posisi' => trim((string) $this->request->getPost('posisi')),
            'shift_kerja' => trim((string) $this->request->getPost('shift_kerja')),
            'alamat' => trim((string) $this->request->getPost('alamat')),
            'tanggal_mulai_kerja' => $this->request->getPost('tanggal_mulai_kerja') ?: null,
            'kontak_darurat' => trim((string) $this->request->getPost('kontak_darurat')),
            'catatan_khusus' => trim((string) $this->request->getPost('catatan_khusus')),
            'izin_kelola_barang' => $this->request->getPost('izin_kelola_barang') ? true : false,
            'izin_lihat_laporan' => $this->request->getPost('izin_lihat_laporan') ? true : false,
            'izin_catat_utang' => $this->request->getPost('izin_catat_utang') ? true : false,
            'status_aktif' => true,
        ];

        $id = $this->karyawan->simpanKaryawan($data, $idToko);

        if (!$id) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan data. Periksa kembali data toko dan database.');
        }

        $this->karyawan->catatAktivitas(
            $this->idPemilik(),
            'Menambahkan karyawan',
            'pengguna',
            $id,
            'Pemilik menambahkan akun karyawan baru.'
        );

        return redirect()->to(site_url('pemilik/manajemen-karyawan?detail=' . $id))
            ->with('success', 'Data karyawan berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $lama = $this->karyawan->detailKaryawan($id);

        if (!$lama) {
            return redirect()->to(site_url('pemilik/manajemen-karyawan'))
                ->with('error', 'Data karyawan tidak ditemukan.');
        }

        $rules = [
            'nama_lengkap' => 'required|min_length[3]|max_length[150]',
            'username' => 'required|min_length[4]|max_length[80]',
            'email' => 'permit_empty|valid_email',
            'no_whatsapp' => 'permit_empty|max_length[25]',
            'nik' => 'permit_empty|max_length[30]',
            'posisi' => 'required|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $username = trim((string) $this->request->getPost('username'));

        if ($this->karyawan->usernameSudahAda($username, $id)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Username sudah digunakan akun lain.');
        }

        $data = [
            'nama_lengkap' => trim((string) $this->request->getPost('nama_lengkap')),
            'username' => $username,
            'email' => trim((string) $this->request->getPost('email')),
            'no_whatsapp' => trim((string) $this->request->getPost('no_whatsapp')),
            'nik' => trim((string) $this->request->getPost('nik')),
            'posisi' => trim((string) $this->request->getPost('posisi')),
            'shift_kerja' => trim((string) $this->request->getPost('shift_kerja')),
            'alamat' => trim((string) $this->request->getPost('alamat')),
            'tanggal_mulai_kerja' => $this->request->getPost('tanggal_mulai_kerja') ?: null,
            'kontak_darurat' => trim((string) $this->request->getPost('kontak_darurat')),
            'catatan_khusus' => trim((string) $this->request->getPost('catatan_khusus')),
        ];

        $password = (string) $this->request->getPost('password');

        if ($password !== '') {
            if (strlen($password) < 8) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Password minimal 8 karakter.');
            }

            $data['password_hash'] = password_hash(
                $password,
                PASSWORD_DEFAULT
            );
        }

        $hasil = $this->karyawan->updateKaryawan($id, $data);

        if ($hasil) {
            $this->karyawan->catatAktivitas(
                $this->idPemilik(),
                'Mengubah data karyawan',
                'pengguna',
                $id,
                'Pemilik memperbarui profil karyawan.'
            );
        }

        return redirect()->to(site_url('pemilik/manajemen-karyawan?detail=' . $id))
            ->with($hasil ? 'success' : 'error',
                $hasil ? 'Data karyawan berhasil diperbarui.' : 'Gagal memperbarui data.');
    }

    public function status(int $id)
    {
        $karyawan = $this->karyawan->detailKaryawan($id);

        if (!$karyawan) {
            return redirect()->to(site_url('pemilik/manajemen-karyawan'))
                ->with('error', 'Karyawan tidak ditemukan.');
        }

        $aktif = $this->request->getPost('status_aktif') === '1';

        $hasil = $this->karyawan->ubahStatus($id, $aktif);

        if ($hasil) {
            $this->karyawan->catatAktivitas(
                $this->idPemilik(),
                $aktif ? 'Mengaktifkan karyawan' : 'Menonaktifkan karyawan',
                'pengguna',
                $id,
                $aktif ? 'Akun karyawan diaktifkan.' : 'Akun karyawan dinonaktifkan.'
            );
        }

        return redirect()->to(site_url('pemilik/manajemen-karyawan?detail=' . $id))
            ->with($hasil ? 'success' : 'error',
                $hasil ? 'Status karyawan berhasil diperbarui.' : 'Gagal memperbarui status.');
    }

    public function izin(int $id)
    {
        if (!$this->karyawan->detailKaryawan($id)) {
            return redirect()->to(site_url('pemilik/manajemen-karyawan'))
                ->with('error', 'Karyawan tidak ditemukan.');
        }

        $izin = [
            'izin_kelola_barang' => $this->request->getPost('izin_kelola_barang') === '1',
            'izin_lihat_laporan' => $this->request->getPost('izin_lihat_laporan') === '1',
            'izin_catat_utang' => $this->request->getPost('izin_catat_utang') === '1',
        ];

        $hasil = $this->karyawan->simpanIzin($id, $izin);

        if ($hasil) {
            $this->karyawan->catatAktivitas(
                $this->idPemilik(),
                'Memperbarui hak akses karyawan',
                'pengguna',
                $id,
                'Pemilik mengubah izin modul karyawan.'
            );
        }

        return redirect()->to(site_url('pemilik/manajemen-karyawan?detail=' . $id))
            ->with($hasil ? 'success' : 'error',
                $hasil ? 'Hak akses berhasil diperbarui.' : 'Gagal memperbarui hak akses.');
    }

    public function ubahPassword(int $id)
    {
        $karyawan = $this->karyawan->detailKaryawan($id);

        if (!$karyawan) {
            return redirect()->to(site_url('pemilik/manajemen-karyawan'))
                ->with('error', 'Akun karyawan tidak ditemukan.');
        }

        $password = (string) $this->request->getPost('password_baru');

        if (strlen($password) < 8) {
            return redirect()->back()
                ->with('error', 'Password baru minimal 8 karakter.');
        }

        $hasil = $this->karyawan->updateKaryawan($id, [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        if ($hasil) {
            $this->karyawan->catatAktivitas(
                $this->idPemilik(),
                'Mengubah password karyawan',
                'pengguna',
                $id,
                'Password akun karyawan diatur ulang oleh Pemilik.'
            );
        }

        return redirect()->to(site_url('pemilik/manajemen-karyawan?detail=' . $id))
            ->with($hasil ? 'success' : 'error',
                $hasil ? 'Password berhasil diubah.' : 'Password gagal diubah.');
    }
}
