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

    /** Dipakai jika tabel terminal_pos belum dibuat / masih kosong. */
    private const TERMINAL_BAWAAN = [
        ['kode_terminal' => 'POS-001',    'nama_terminal' => 'Terminal Kasir 01 (Utama)',        'jenis' => 'pos',    'status_online' => true],
        ['kode_terminal' => 'POS-002',    'nama_terminal' => 'Terminal Kasir 02 (Pintu Samping)', 'jenis' => 'pos',    'status_online' => true],
        ['kode_terminal' => 'TAB-LOG-03', 'nama_terminal' => 'Tablet Gudang & Muat Beras',       'jenis' => 'tablet', 'status_online' => true],
    ];

    /** [ikon, judul, deskripsi, route]  -> modul yang boleh diakses karyawan */
    private const MODUL = [
        ['cart',    'Penjualan (Kasir POS)',       'Transaksi cepat, barcode scan, & cetak nota thermal',                       'karyawan/penjualan'],
        ['box',     'Data Barang & Persediaan',    'Cek stok karung beras, minyak karton, & rak display',                       'karyawan/barang'],
        ['bag',     'Pembelian Barang',            'Catat kulakan sembako masuk dari distributor rekanan',                      'karyawan/pembelian'],
        ['message', 'Pesanan WhatsApp',            'Input orderan WA warung makan & siapkan pick-up',                           'karyawan/pesanan-whatsapp'],
        ['globe',   'Pesanan Online',              'Pantau antrean ambil mandiri di counter khusus',                            'karyawan/pesanan-online'],
        ['users',   'Data Pelanggan',              'Lihat daftar warung mitra & tambah kontak baru',                            'karyawan/pelanggan'],
        ['wallet',  'Utang Pelanggan',             'Catat cicilan lunas (plafon ketat Rp 1.000.000)',                           'karyawan/utang'],
        ['alert',   'Barang Rusak',                'Catat laporan kardus basah atau karung beras robek',                        'karyawan/barang-rusak'],
        ['receipt', 'Riwayat Transaksi Kasir',     'Cek rekap penerimaan shift berjalan & cetak ulang salinan nota (tanpa izin hapus riwayat)', 'karyawan/riwayat-transaksi'],
    ];

    /** [ikon, judul, deskripsi] -> khusus Owner (terkunci) */
    private const DIBATASI = [
        ['users', 'Manajemen Karyawan & Gaji',     'Menambah staf, mengatur nominal gaji, atau mengubah tingkatan role akun.'],
        ['chart', 'Laporan Keuangan Komprehensif', 'Rekap laba kotor, margin bersih, setoran bank, & neraca modal toko sembako.'],
        ['store', 'Pengaturan Toko (Store Config)', 'Konfigurasi NPWP dagang, alamat resmi, API payment gateway, dan printer fiscal.'],
        ['trash', 'Hapus Transaksi & Data Master', 'Proteksi anti-manipulasi kasir. Tidak dapat menghapus nota yang sudah dibayar.'],
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        // Login & role dijaga filter 'auth' dan 'role:Karyawan' di Routes.php
        $this->m = new PengaturanAkunModel();
    }

    /** id pengguna dari session (mencoba beberapa nama key umum). */
    private function idPengguna(): int
    {
        foreach (['id_pengguna', 'user_id', 'id'] as $k) {
            if (session($k)) return (int) session($k);
        }
        $u = session('user');
        if (is_array($u)) {
            foreach (['id_pengguna', 'id'] as $k) {
                if (! empty($u[$k])) return (int) $u[$k];
            }
        }
        return 0;
    }

    public function index()
    {
        $id   = $this->idPengguna();
        $akun = $id ? $this->m->akun($id) : null;
        $ku   = $this->m->kolomUsername();
        $user = ($akun && $ku && ! empty($akun[$ku])) ? (string) $akun[$ku] : (string) (session('username') ?: 'karyawan');

        $terminal = $this->m->terminal() ?: self::TERMINAL_BAWAAN;
        $nPos     = count(array_filter($terminal, static fn ($t) => ($t['jenis'] ?? '') === 'pos'));
        $nTab     = count($terminal) - $nPos;

        return view('karyawan/pengaturan_akun', [
            'nama'     => (string) (session('nama') ?: 'Karyawan'),
            'username' => $user,
            'peran'    => 'Karyawan Toko',
            'ganti'    => $id ? $this->m->terakhirGanti($id) : null,
            'terminal' => $terminal, 'nPos' => $nPos, 'nTab' => $nTab,
            'modul'    => self::MODUL, 'dibatasi' => self::DIBATASI,
            'badge'    => $this->m->badge(),
            'galat'    => session()->getFlashdata('galat') ?? [],
            'sukses'   => session()->getFlashdata('sukses'),
        ]);
    }

    public function ubahPassword()
    {
        $kembali = redirect()->to(site_url('karyawan/pengaturan-akun'));
        $id = $this->idPengguna();
        if (! $id) return $kembali->with('galat', ['umum' => 'Sesi login tidak ditemukan. Silakan masuk ulang.']);

        $lama = (string) $this->request->getPost('password_lama');
        $baru = (string) $this->request->getPost('password_baru');
        $konf = (string) $this->request->getPost('password_konfirmasi');
        $e = [];

        if ($lama === '') {
            $e['password_lama'] = 'Masukkan password saat ini.';
        } elseif (! password_verify($lama, $this->m->hashPassword($id))) {
            $e['password_lama'] = 'Password saat ini salah. Periksa lagi lalu coba ulang.';
        }

        if (mb_strlen($baru) < 8) {
            $e['password_baru'] = 'Password baru minimal 8 karakter.';
        } elseif (! preg_match('/[a-z]/', $baru) || ! preg_match('/[A-Z]/', $baru) || ! preg_match('/\d/', $baru)) {
            $e['password_baru'] = 'Gunakan huruf besar, huruf kecil, dan angka.';
        } elseif ($baru === $lama) {
            $e['password_baru'] = 'Password baru harus berbeda dari password saat ini.';
        }

        if ($konf !== $baru) $e['password_konfirmasi'] = 'Konfirmasi password tidak sama dengan password baru.';
        if ($e) return $kembali->with('galat', $e);

        $oleh = (string) (session('nama') ?: 'Karyawan');
        if (! $this->m->ubahPassword($id, $baru, $oleh)) {
            return $kembali->with('galat', ['umum' => 'Password belum tersimpan. Hubungi Supervisor atau Owner.']);
        }
        return $kembali->with('sukses', 'Password baru langsung aktif di seluruh terminal. Gunakan saat pergantian shift berikutnya.');
    }
}