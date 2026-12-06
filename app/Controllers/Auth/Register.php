<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\PelangganModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class Register extends BaseController
{
    protected $helpers = ['url', 'form'];

    public function index()
    {
        if (session()->get('logged_in')) {
            return redirect()->to(session('role') === 'Pelanggan' ? base_url('pelanggan/dashboard') : base_url('/'));
        }

        return view('auth/register', ['title' => 'Daftar | Grosir Bu Dewi']);
    }

    public function store()
    {
        $allowed = service('throttler')->check('register_' . md5($this->request->getIPAddress()), 10, HOUR);
        if (! $allowed) {
            return $this->back('error', 'Terlalu banyak percobaan pendaftaran. Coba lagi nanti.');
        }

        $_POST['nomor_whatsapp'] = $this->normalizePhone((string) $this->request->getPost('nomor_whatsapp'));
        $_POST['email']          = strtolower(trim((string) $this->request->getPost('email')));

        $rules = [
            'nama'             => 'required|min_length[3]|max_length[100]',
            'nomor_whatsapp'   => 'required|regex_match[/^08[0-9]{8,12}$/]|is_unique[pelanggan.no_hp]',
            'email'            => 'required|valid_email|max_length[100]|is_unique[pelanggan.email]',
            'password'         => 'required|min_length[8]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
            'password_confirm' => 'required|matches[password]',
            'terms'            => 'required',
        ];
        $messages = [
            'nama' => [
                'required'   => 'Nama lengkap wajib diisi.',
                'min_length' => 'Nama minimal 3 karakter.',
            ],
            'nomor_whatsapp' => [
                'required'    => 'Nomor WhatsApp wajib diisi.',
                'regex_match' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890',
                'is_unique'   => 'Nomor WhatsApp ini sudah terdaftar.',
            ],
            'email' => [
                'required'    => 'Email wajib diisi.',
                'valid_email' => 'Alamat email tidak valid.',
                'is_unique'   => 'Email ini sudah terdaftar.',
            ],
            'password' => [
                'required'    => 'Kata sandi wajib diisi.',
                'min_length'  => 'Kata sandi minimal 8 karakter.',
                'regex_match' => 'Kata sandi harus mengandung huruf dan angka.',
            ],
            'password_confirm' => [
                'required' => 'Konfirmasi kata sandi wajib diisi.',
                'matches'  => 'Konfirmasi kata sandi tidak sama.',
            ],
            'terms' => ['required' => 'Anda harus menyetujui Syarat dan Ketentuan serta Kebijakan Privasi.'],
        ];

        if (! $this->validate($rules, $messages)) {
            log_message('error', 'Register ditolak: ' . json_encode($this->validator->getErrors()));
            return $this->back('errors', $this->validator->getErrors());
        }

        $model   = model(PelangganModel::class);
        $pesanDb = '';

        try {
            $ok = $model->insert([
                'kode_pelanggan' => $this->newCustomerCode($model),
                'nama_pelanggan' => trim((string) $this->request->getPost('nama')),
                'no_hp'          => $this->request->getPost('nomor_whatsapp'),
                'email'          => $this->request->getPost('email'),
                'password_hash'  => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            ], false);
        } catch (DatabaseException $e) {
            log_message('error', 'Register gagal: ' . $e->getMessage());
            $pesanDb = $e->getMessage();
            $ok = false;
        }

        if (! $ok) {
            $pesan = 'Pendaftaran gagal diproses. Silakan coba lagi.';
            if (ENVIRONMENT === 'development' && $pesanDb !== '') {
                $pesan .= ' [DEBUG: ' . $pesanDb . ']';
            }
            return $this->back('error', $pesan);
        }

        return redirect()->to(base_url('login'))
            ->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    private function newCustomerCode(PelangganModel $model): string
    {
        do {
            $code = 'PLG' . date('ymd') . strtoupper(bin2hex(random_bytes(2)));
        } while ($model->where('kode_pelanggan', $code)->first() !== null);

        return $code;
    }

    private function normalizePhone(string $raw): string
    {
        $phone = preg_replace('/[\s\-().]/', '', $raw);

        if (str_starts_with($phone, '+62')) {
            return '0' . substr($phone, 3);
        }
        if (str_starts_with($phone, '62')) {
            return '0' . substr($phone, 2);
        }

        return $phone;
    }

    private function back(string $key, $value)
    {
        unset($_POST['password'], $_POST['password_confirm']);

        return redirect()->to(base_url('register'))->withInput()->with($key, $value);
    }
}