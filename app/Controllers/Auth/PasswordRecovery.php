<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\{
    PelangganModel,
    PemulihanPasswordModel,
    PenggunaModel
};

/**
 * Pemulihan kata sandi untuk Pelanggan, Pemilik, dan Karyawan.
 *
 * Alur:
 * 1. Pengguna memasukkan email.
 * 2. Sistem mencari akun aktif.
 * 3. Sistem membuat token pemulihan.
 * 4. Sistem mengirim tautan melalui email.
 * 5. Pengguna membuka tautan.
 * 6. Pengguna menyimpan kata sandi baru.
 *
 * Akun yang didukung:
 * Pelanggan aktif, Pemilik aktif, dan Karyawan aktif.
 */
class PasswordRecovery extends BaseController
{
    private const MASA_BERLAKU_MENIT = 60;
    private const JEDA_KIRIM_ULANG = 60;

    private string $detail = '';

    /**
     * Halaman lupa kata sandi.
     */
    public function index()
    {
        return view('auth/lupa-password');
    }

    /**
     * Memproses permintaan pemulihan.
     */
    public function send()
    {
        $email = strtolower(trim(
            (string) $this->request->getPost('email')
        ));

        if (! $this->validateData(
            ['email' => $email],
            ['email' => 'required|valid_email|max_length[100]']
        )) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Masukkan alamat email yang valid.');
        }

        $hasil = $this->kirimTautan($email);

        log_message(
            'info',
            "Pemulihan kata sandi: {$hasil}"
        );

        if (
            ENVIRONMENT === 'development'
            && in_array($hasil, ['gagal', 'tidak_ada'], true)
        ) {
            return $this->response->setBody(
                '<pre style="font:14px monospace;padding:20px;white-space:pre-wrap">'
                    . esc("STATUS: {$hasil}\n\n{$this->detail}")
                    . '</pre>'
            );
        }

        session()->setTempdata(
            'recovery_email',
            $email,
            900
        );

        return redirect()->to('lupa-password/terkirim');
    }

    /**
     * Halaman konfirmasi email.
     */
    public function sent()
    {
        $email = session()->getTempdata('recovery_email');

        if (! $email) {
            return redirect()->to('lupa-password');
        }

        return view('auth/konfirmasi-pemulihan', [
            'email' => $email,
            'cooldown' => self::JEDA_KIRIM_ULANG,
        ]);
    }

    /**
     * Mengirim ulang email pemulihan.
     */
    public function resend()
    {
        $email = session()->getTempdata('recovery_email');

        if (! $email) {
            return redirect()->to('lupa-password');
        }

        $hasil = $this->kirimTautan($email);

        if ($hasil === 'jeda') {
            return redirect()->to('lupa-password/terkirim')
                ->with(
                    'error',
                    'Tunggu ' . self::JEDA_KIRIM_ULANG .
                        ' detik sebelum mengirim ulang.'
                );
        }

        if ($hasil !== 'terkirim') {
            log_message(
                'error',
                'Pengiriman ulang pemulihan gagal: ' . $this->detail
            );

            return redirect()->to('lupa-password/terkirim')
                ->with(
                    'error',
                    'Email belum berhasil dikirim. Silakan coba lagi.'
                );
        }

        return redirect()->to('lupa-password/terkirim')
            ->with(
                'success',
                'Instruksi pemulihan berhasil dikirim ulang.'
            );
    }

    /**
     * Halaman memasukkan kata sandi baru.
     */
    public function reset(string $token = '')
    {
        $valid = (new PemulihanPasswordModel())->cariValid($token);

        return view('auth/reset-password', [
            'token' => $token,
            'valid' => (bool) $valid,
        ]);
    }

    /**
     * Menyimpan kata sandi baru.
     */
    public function update()
    {
        $token = (string) $this->request->getPost('token');

        $model = new PemulihanPasswordModel();

        $baris = $model->cariValid($token);

        if (! $baris) {
            return redirect()->to('lupa-password')
                ->with(
                    'error',
                    'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.'
                );
        }

        $password = (string) $this->request->getPost('password');

        $konfirmasi = (string) (
            $this->request->getPost('konfirmasi')
            ?? $this->request->getPost('password_confirm')
        );

        if (! $this->validateData(
            [
                'password' => $password,
                'konfirmasi' => $konfirmasi,
            ],
            [
                'password' => 'required|min_length[8]|max_length[72]',
                'konfirmasi' => 'required|matches[password]',
            ]
        )) {
            return redirect()->to('reset-password/' . $token)
                ->with(
                    'error',
                    'Kata sandi minimal 8 karakter dan konfirmasi harus sama.'
                );
        }

        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        /**
         * RESET PASSWORD PELANGGAN
         */
        if (! empty($baris['id_pelanggan'])) {

            $pelangganModel = new PelangganModel();

            $pelanggan = $pelangganModel
                ->where('id_pelanggan', (int) $baris['id_pelanggan'])
                ->where('status_aktif', true)
                ->first();

            if (! $pelanggan) {
                return redirect()->to('lupa-password')
                    ->with(
                        'error',
                        'Akun pelanggan tidak ditemukan atau tidak aktif.'
                    );
            }

            $pelangganModel->update(
                $pelanggan['id_pelanggan'],
                ['password_hash' => $hash]
            );

            $model->where(
                'id_pelanggan',
                $pelanggan['id_pelanggan']
            )->delete();

            return redirect()->to('login')
                ->with(
                    'success',
                    'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.'
                );
        }

        /**
         * RESET PASSWORD PEMILIK DAN KARYAWAN
         */
        if (! empty($baris['id_pengguna'])) {

            $penggunaModel = new PenggunaModel();

            $pengguna = $penggunaModel
                ->where(
                    'id_pengguna',
                    (int) $baris['id_pengguna']
                )
                ->whereIn('role', ['Pemilik', 'Karyawan'])
                ->where('status_aktif', true)
                ->first();

            if (! $pengguna) {
                return redirect()->to('lupa-password')
                    ->with(
                        'error',
                        'Akun Pemilik atau Karyawan tidak ditemukan atau tidak aktif.'
                    );
            }

            $penggunaModel->update(
                $pengguna['id_pengguna'],
                ['password_hash' => $hash]
            );

            $model->where(
                'id_pengguna',
                $pengguna['id_pengguna']
            )->delete();

            return redirect()->to('login')
                ->with(
                    'success',
                    'Kata sandi berhasil diperbarui. Silakan masuk kembali.'
                );
        }

        return redirect()->to('lupa-password')
            ->with(
                'error',
                'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.'
            );
    }

    /**
     * Membuat token dan mengirim email pemulihan.
     *
     * @return string
     * terkirim, jeda, gagal, atau tidak_ada
     */
    private function kirimTautan(string $email): string
    {
        $akun = $this->cariAkun($email);

        if ($akun === null) {
            $this->detail =
                'Email tidak terdaftar sebagai Pelanggan, Pemilik, atau Karyawan aktif.';

            return 'tidak_ada';
        }

        $model = new PemulihanPasswordModel();

        $kolom = $akun['kolom'];

        /**
         * Membatasi pengiriman ulang.
         */
        $terakhir = $model
            ->where($kolom, $akun['id'])
            ->orderBy('created_at', 'DESC')
            ->first();

        if (
            $terakhir
            && strtotime($terakhir['created_at']) >
            time() - self::JEDA_KIRIM_ULANG
        ) {
            $this->detail =
                'Kurang dari ' . self::JEDA_KIRIM_ULANG .
                ' detik dari pengiriman sebelumnya.';

            return 'jeda';
        }

        /**
         * Membuat token acak.
         */
        $token = bin2hex(random_bytes(32));

        /**
         * Menghapus token sebelumnya.
         */
        $model
            ->where($kolom, $akun['id'])
            ->delete();

        /**
         * Menyimpan hash token ke database.
         */
        $tersimpan = $model->insert([
            $kolom => $akun['id'],
            'token_hash' => hash('sha256', $token),
            'berlaku_sampai' => date(
                'Y-m-d H:i:s',
                time() + self::MASA_BERLAKU_MENIT * 60
            ),
        ]);

        if (! $tersimpan) {
            $this->detail =
                'Token pemulihan gagal disimpan ke database.';

            return 'gagal';
        }

        /**
         * Mengirim email pemulihan.
         */
        $mail = service('email');

        $mail->clear();

        $mail->setTo($akun['email']);

        $mail->setSubject(
            'Atur Ulang Kata Sandi Grosir Bu Dewi'
        );

        $mail->setMessage(
            view('emails/pemulihan', [
                'nama' => $akun['nama'],
                'link' => base_url('reset-password/' . $token),
                'menit' => self::MASA_BERLAKU_MENIT,
            ])
        );

        if (! $mail->send(false)) {

            $this->detail = $mail->printDebugger(['headers']);

            log_message(
                'error',
                'Gagal kirim email pemulihan: ' . $this->detail
            );

            return 'gagal';
        }

        return 'terkirim';
    }

    /**
     * Mencari akun aktif berdasarkan email.
     *
     * Urutan pencarian:
     * 1. Pelanggan.
     * 2. Pemilik.
     * 3. Karyawan.
     */
    private function cariAkun(string $email): ?array
    {
        /**
         * Mencari pelanggan aktif.
         */
        $pelanggan = (new PelangganModel())
            ->where('LOWER(email) =', $email)
            ->where('status_aktif', true)
            ->first();

        if ($pelanggan) {
            return [
                'kolom' => 'id_pelanggan',
                'id' => (int) $pelanggan['id_pelanggan'],
                'email' => $pelanggan['email'],
                'nama' => $pelanggan['nama_pelanggan'],
            ];
        }

        /**
         * Mencari pemilik atau karyawan aktif.
         */
        $pengguna = (new PenggunaModel())
            ->where('LOWER(email) =', $email)
            ->whereIn('role', ['Pemilik', 'Karyawan'])
            ->where('status_aktif', true)
            ->first();

        if ($pengguna) {
            return [
                'kolom' => 'id_pengguna',
                'id' => (int) $pengguna['id_pengguna'],
                'email' => $pengguna['email'],
                'nama' => $pengguna['nama_lengkap'],
            ];
        }

        return null;
    }
}
