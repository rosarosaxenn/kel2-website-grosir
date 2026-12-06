<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

/**
 * Alur pembayaran QRIS pelanggan.
 *
 * Alur status pada tabel pembayaran_pesanan:
 *   menunggu_pembayaran -> (unggah bukti) -> menunggu_verifikasi -> lunas
 *                       \-> kedaluwarsa (waktu habis)             \-> ditolak (boleh unggah ulang)
 *
 * Lokasi file: app/Controllers/Pelanggan/Pembayaran.php
 */
class Pembayaran extends BaseController
{
    // Batas waktu unggah bukti dalam detik (1 menit). Ubah angka ini jika perlu.
    private const BATAS_DETIK = 60;

    // Nilai status di tabel pembayaran_pesanan.
    private const MENUNGGU = 'menunggu_pembayaran';
    private const MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    private const DITOLAK = 'ditolak';
    private const LUNAS = 'lunas';
    private const KEDALUWARSA = 'kedaluwarsa';

    // Folder bukti ada di writable (tidak bisa dibuka langsung lewat URL).
    // Harus sama dengan folder yang dibaca Karyawan\VerifikasiPembayaran::bukti().
    private const FOLDER_BUKTI = WRITEPATH . 'uploads/bukti_pembayaran/';

    // =========================================================
    // HELPER
    // =========================================================

    // Mengambil pesanan milik pelanggan yang sedang login.
    private function ambilPesanan(string $kode): ?array
    {
        $idPelanggan = (int) session('id_pelanggan');

        if ($idPelanggan <= 0) {
            return null;
        }

        return db_connect()->table('pesanan')
            ->where('kode_pesanan', $kode)
            ->where('id_pelanggan', $idPelanggan)
            ->get()->getRowArray() ?: null;
    }

    // Mengambil data pembayaran terbaru untuk satu pesanan.
    private function ambilPembayaran(int $idPesanan): ?array
    {
        return db_connect()->table('pembayaran_pesanan')
            ->where('id_pesanan', $idPesanan)
            ->orderBy('id_pembayaran', 'DESC')
            ->get()->getRowArray() ?: null;
    }

    // Membuat baris pembayaran bila pesanan QRIS yang masih menunggu belum punya.
    // Dibutuhkan karena Pesanan::simpan() versi yang saya lihat tidak membuatnya.
    private function pastikanPembayaran(array $pesanan): ?array
    {
        $bayar = $this->ambilPembayaran((int) $pesanan['id_pesanan']);

        if ($bayar) {
            return $bayar;
        }

        $syarat = strtolower((string) $pesanan['metode_pembayaran']) === 'qris'
            && in_array($pesanan['status_pesanan'], ['Menunggu Konfirmasi', 'Menunggu Pembayaran'], true)
            && $pesanan['status_pembayaran'] === 'Belum Dibayar';

        if (!$syarat) {
            return null;
        }

        db_connect()->table('pembayaran_pesanan')->insert([
            'id_pesanan' => (int) $pesanan['id_pesanan'],
            'metode_bayar' => 'qris',
            'penyedia' => 'QRIS',
            'jumlah_bayar' => $pesanan['total_pesanan'],
            'status_pembayaran' => self::MENUNGGU,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->ambilPembayaran((int) $pesanan['id_pesanan']);
    }

    // Menghitung sisa waktu unggah bukti, dihitung dari waktu server.
    private function sisaDetik(array $bayar): int
    {
        $mulai = strtotime((string) ($bayar['created_at'] ?? ''));

        if (!$mulai) {
            return 0;
        }

        return max(0, ($mulai + self::BATAS_DETIK) - time());
    }

    // Menandai pembayaran kedaluwarsa dan membatalkan pesanannya.
    private function batalkanKedaluwarsa(array $pesanan, array $bayar): void
    {
        $db = db_connect();
        $db->transBegin();

        $db->table('pembayaran_pesanan')
            ->where('id_pembayaran', (int) $bayar['id_pembayaran'])
            ->where('status_pembayaran', self::MENUNGGU)
            ->update(['status_pembayaran' => self::KEDALUWARSA]);

        $db->table('pesanan')
            ->where('id_pesanan', (int) $pesanan['id_pesanan'])
            ->where('status_pembayaran', 'Belum Dibayar')
            ->update([
                'status_pesanan' => 'Dibatalkan',
                'status_pembayaran' => 'Kedaluwarsa',
            ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            throw new \RuntimeException('Gagal membatalkan pesanan kedaluwarsa.');
        }

        $db->transCommit();
    }

    // =========================================================
    // GET: pelanggan/pembayaran
    // Mengarahkan ke pesanan QRIS yang masih menunggu, atau ke daftar pesanan.
    // =========================================================
    public function index()
    {
        $idPelanggan = (int) session('id_pelanggan');

        if ($idPelanggan <= 0) {
            return redirect()->to(base_url('login'));
        }

        $terakhir = db_connect()->table('pesanan')
            ->select('kode_pesanan')
            ->where('id_pelanggan', $idPelanggan)
            ->whereIn('status_pesanan', ['Menunggu Konfirmasi', 'Menunggu Pembayaran'])
            ->where('status_pembayaran', 'Belum Dibayar')
            ->where('LOWER(metode_pembayaran)', 'qris')
            ->orderBy('tanggal_pesanan', 'DESC')
            ->get()->getRowArray();

        if ($terakhir) {
            return redirect()->to(
                base_url('pelanggan/pesanan/pembayaran/' . rawurlencode($terakhir['kode_pesanan']))
            );
        }

        return redirect()->to(base_url('pelanggan/pesanan'));
    }

    // =========================================================
    // GET: pelanggan/pesanan/pembayaran/<kode>
    // Halaman pembayaran: QRIS, timer, dan form unggah bukti.
    // =========================================================
    public function halaman(string $kode)
    {
        if ((int) session('id_pelanggan') <= 0) {
            return redirect()->to(base_url('login'));
        }

        $pesanan = $this->ambilPesanan($kode);

        if (!$pesanan) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $bayar = $this->pastikanPembayaran($pesanan);

        // Jika waktu sudah habis, batalkan dulu lalu muat ulang datanya.
        if (
            $bayar
            && strtolower((string) $bayar['status_pembayaran']) === self::MENUNGGU
            && $this->sisaDetik($bayar) <= 0
        ) {
            $this->batalkanKedaluwarsa($pesanan, $bayar);
            $pesanan = $this->ambilPesanan($kode);
            $bayar = $this->ambilPembayaran((int) $pesanan['id_pesanan']);
        }

        $db = db_connect();

        // Rincian barang pada pesanan.
        $items = $db->table('detail_pesanan dp')
            ->select('dp.jumlah AS qty, dp.harga_satuan AS harga, dp.subtotal, b.nama_barang, s.singkatan AS satuan')
            ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('dp.id_pesanan', $pesanan['id_pesanan'])
            ->orderBy('dp.id_detail_pesanan')
            ->get()->getResultArray();

        // Informasi toko untuk gambar QRIS.
        $toko = $db->table('toko')
            ->where('id_toko', $pesanan['id_toko'])
            ->get()->getRowArray() ?? [];

        return view('pelanggan/pembayaran/index', [
            'title' => 'Informasi Pembayaran',
            'pesanan' => $pesanan,
            'pembayaran' => $bayar ?? [],
            'items' => $items,
            'toko' => $toko,
            'sisaDetik' => $bayar ? $this->sisaDetik($bayar) : 0,
        ]);
    }

    // =========================================================
    // POST: pelanggan/pembayaran/unggah/<kode>
    // Menyimpan bukti pembayaran lalu menunggu verifikasi kasir.
    // =========================================================
    public function unggahBukti(string $kode)
    {
        $pesanan = $this->ambilPesanan($kode);

        if (!$pesanan) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $urlHalaman = base_url('pelanggan/pesanan/pembayaran/' . rawurlencode($kode));
        $bayar = $this->pastikanPembayaran($pesanan);

        if (!$bayar) {
            return redirect()->to($urlHalaman)->with('error', 'Sesi pembayaran tidak ditemukan.');
        }

        $status = strtolower((string) $bayar['status_pembayaran']);

        // Hanya status menunggu_pembayaran atau ditolak yang boleh mengunggah.
        if (!in_array($status, [self::MENUNGGU, self::DITOLAK], true)) {
            return redirect()->to($urlHalaman)
                ->with('error', 'Bukti pembayaran tidak dapat diunggah pada status ini.');
        }

        // Cek batas waktu di server, bukan di JavaScript.
        if ($status === self::MENUNGGU && $this->sisaDetik($bayar) <= 0) {
            $this->batalkanKedaluwarsa($pesanan, $bayar);

            return redirect()->to(base_url('pelanggan/pesanan'))
                ->with('error', 'Waktu pembayaran habis. Pesanan dibatalkan.');
        }

        // Validasi file: wajib ada, gambar JPG atau PNG, maksimal 5 MB.
        $aturan = [
            'bukti_pembayaran' => [
                'label' => 'Bukti pembayaran',
                'rules' => 'uploaded[bukti_pembayaran]'
                    . '|is_image[bukti_pembayaran]'
                    . '|mime_in[bukti_pembayaran,image/jpg,image/jpeg,image/png]'
                    . '|max_size[bukti_pembayaran,5120]',
                'errors' => [
                    'uploaded' => 'Pilih file bukti pembayaran terlebih dahulu.',
                    'is_image' => 'File harus berupa gambar.',
                    'mime_in' => 'Format file harus JPG atau PNG.',
                    'max_size' => 'Ukuran file maksimal 5 MB.',
                ],
            ],
        ];

        if (!$this->validate($aturan)) {
            return redirect()->to($urlHalaman)
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $file = $this->request->getFile('bukti_pembayaran');
        $namaBaru = $file->getRandomName();

        if (!is_dir(self::FOLDER_BUKTI)) {
            mkdir(self::FOLDER_BUKTI, 0755, true);
        }

        $db = db_connect();
        $berkasDipindah = false;
        $berkasLama = (string) ($bayar['bukti_pembayaran'] ?? '');

        try {
            $db->transBegin();

            // Kunci baris pembayaran agar dua unggahan bersamaan tidak saling menimpa.
            $baris = $db->query(
                'SELECT status_pembayaran FROM pembayaran_pesanan WHERE id_pembayaran = ? FOR UPDATE',
                [(int) $bayar['id_pembayaran']]
            )->getRowArray();

            $statusTerkini = strtolower((string) ($baris['status_pembayaran'] ?? ''));

            if (!in_array($statusTerkini, [self::MENUNGGU, self::DITOLAK], true)) {
                throw new \RuntimeException('Status pembayaran sudah berubah.');
            }

            $file->move(self::FOLDER_BUKTI, $namaBaru);
            $berkasDipindah = true;

            $db->table('pembayaran_pesanan')
                ->where('id_pembayaran', (int) $bayar['id_pembayaran'])
                ->update([
                    'bukti_pembayaran' => $namaBaru,
                    'status_pembayaran' => self::MENUNGGU_VERIFIKASI,
                    'waktu_bayar' => date('Y-m-d H:i:s'),
                    'waktu_verifikasi' => null,
                    'alasan_penolakan' => null,
                ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan bukti pembayaran.');
            }

            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();

            // Hapus file yang sudah terlanjur dipindah agar tidak jadi sampah.
            if ($berkasDipindah && is_file(self::FOLDER_BUKTI . $namaBaru)) {
                unlink(self::FOLDER_BUKTI . $namaBaru);
            }

            log_message('error', 'Unggah bukti pembayaran gagal: ' . $e->getMessage());

            return redirect()->to($urlHalaman)
                ->with('error', 'Bukti pembayaran gagal disimpan. Silakan coba lagi.');
        }

        // Hapus bukti lama (kasus unggah ulang setelah ditolak).
        if ($berkasLama !== '' && is_file(self::FOLDER_BUKTI . $berkasLama)) {
            unlink(self::FOLDER_BUKTI . $berkasLama);
        }

        return redirect()->to($urlHalaman)
            ->with('success', 'Bukti pembayaran terkirim. Mohon tunggu pemeriksaan kasir.');
    }

    // =========================================================
    // GET: pelanggan/pembayaran/status/<kode>
    // Dipanggil JavaScript saat timer habis, juga menandai kedaluwarsa.
    // =========================================================
    public function status(string $kode)
    {
        $pesanan = $this->ambilPesanan($kode);

        if (!$pesanan) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok' => false,
                'pesan' => 'Pesanan tidak ditemukan.',
            ]);
        }

        $bayar = $this->pastikanPembayaran($pesanan);
        $status = strtolower((string) ($bayar['status_pembayaran'] ?? $pesanan['status_pembayaran'] ?? ''));

        if ($bayar && $status === self::MENUNGGU && $this->sisaDetik($bayar) <= 0) {
            $this->batalkanKedaluwarsa($pesanan, $bayar);
            $status = self::KEDALUWARSA;
        }

        return $this->response->setJSON([
            'ok' => true,
            'kode_pesanan' => $kode,
            'status_pembayaran' => $status,
            'sisa_detik' => $bayar ? $this->sisaDetik($bayar) : 0,
        ]);
    }
}