<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\PesanWhatsAppModel;
use Config\Database;
use Throwable;
use Dompdf\Dompdf;
use Dompdf\Options;

class PesananWhatsApp extends BaseController
{
    protected $db;
    protected $pesananModel;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->pesananModel = new PesanWhatsAppModel();
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN UTAMA PESANAN WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $toko = $this->pesananModel->getToko();

        if (!$toko) {
            return redirect()->back()
                ->with('error', 'Data toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];

        $filter = $this->request->getGet('status') ?? '';

        $data = [
            'title'      => 'Pesanan WhatsApp',
            'toko'       => $toko,
            'pelanggan'  => $this->pesananModel->getPelanggan(),
            'barang'     => $this->pesananModel->getBarang($idToko),
            'pesanan'    => $this->pesananModel->getDaftarPesanan(
                $idToko,
                $filter
            ),
            'ringkasan'  => $this->pesananModel->getRingkasan($idToko),
            'filter'     => $filter,
        ];

        $idDetail = $this->request->getGet('detail');

        $data['detail'] = $idDetail
            ? $this->pesananModel->getDetailPesanan(
                (int) $idDetail,
                $idToko
            )
            : null;

        $data['pembayaranAktif'] = null;
        if ($data['detail']) {
            $data['pembayaranAktif'] = $this->db->table('pembayaran_pesanan')
                ->where('id_pesanan', (int) $idDetail)
                ->where('status_pembayaran', 'Menunggu Pembayaran')
                ->orderBy('id_pembayaran', 'DESC')
                ->get()
                ->getRowArray();

            if ($data['pembayaranAktif'] &&
                time() > strtotime($data['pembayaranAktif']['created_at']) + 60) {
                $this->db->table('pembayaran_pesanan')
                    ->where('id_pembayaran', $data['pembayaranAktif']['id_pembayaran'])
                    ->update(['status_pembayaran' => 'Kedaluwarsa']);
                $data['pembayaranAktif'] = null;
                session()->setFlashdata('error', 'Waktu QRIS habis. Silakan lakukan pembayaran ulang dan pilih Tunai atau QRIS kembali.');
            }
        }

        return view('pemilik/pesanan-whatsapp/index', $data);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN PESANAN WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function simpan()
    {
        $toko = $this->pesananModel->getToko();

        if (!$toko) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];

        $idPelanggan = (int) $this->request->getPost('id_pelanggan');
        $nomorWA = trim((string) $this->request->getPost('nomor_wa'));
        $catatan = trim((string) $this->request->getPost('catatan_pelanggan'));

        $barangIds = $this->request->getPost('id_barang');
        $jumlahs = $this->request->getPost('jumlah');

        if (
            $idPelanggan <= 0 ||
            empty($nomorWA) ||
            !is_array($barangIds) ||
            !is_array($jumlahs) ||
            count($barangIds) !== count($jumlahs)
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Lengkapi data pelanggan dan barang pesanan.');
        }

        $pelanggan = $this->db->table('pelanggan')
            ->where('id_pelanggan', $idPelanggan)
            ->where('status_aktif', true)
            ->get()
            ->getRowArray();

        if (!$pelanggan) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Pelanggan tidak ditemukan atau tidak aktif.');
        }

        $items = [];
        $total = 0;

        foreach ($barangIds as $index => $idBarang) {
            $idBarang = (int) $idBarang;
            $jumlah = (float) ($jumlahs[$index] ?? 0);

            if ($idBarang <= 0 || $jumlah <= 0) {
                continue;
            }

            $barang = $this->db->table('barang')
                ->where('id_barang', $idBarang)
                ->where('status_aktif', true)
                ->get()
                ->getRowArray();

            if (!$barang) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Salah satu barang tidak ditemukan.');
            }

            $harga = (float) $barang['harga_jual'];
            $subtotal = $harga * $jumlah;

            $items[] = [
                'id_barang'   => $idBarang,
                'jumlah'      => $jumlah,
                'harga_satuan'=> $harga,
                'subtotal'    => $subtotal,
                'status_item' => 'Normal',
            ];

            $total += $subtotal;
        }

        if (empty($items)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Tambahkan minimal satu barang ke pesanan.');
        }

        $idPengguna = session()->get('id_pengguna');

        $kodePesanan = 'WA-' . date('Ymd') . '-' . strtoupper(
            bin2hex(random_bytes(3))
        );

        $this->db->transBegin();

        try {
            $this->db->table('pesanan')->insert([
                'kode_pesanan'       => $kodePesanan,
                'id_toko'            => $idToko,
                'id_pelanggan'       => $idPelanggan,
                'sumber_pesanan'     => 'WhatsApp',
                'tanggal_pesanan'    => date('Y-m-d H:i:s'),
                'status_pesanan'     => 'Menunggu Konfirmasi',
                'metode_pembayaran'  => 'Tunai',
                'status_pembayaran'  => 'Belum Dibayar',
                'total_pesanan'      => $total,
                'catatan_pelanggan'  => $catatan,
                'created_at'         => date('Y-m-d H:i:s'),
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);

            $idPesanan = $this->db->insertID();

            foreach ($items as $item) {
                $item['id_pesanan'] = $idPesanan;

                $this->db->table('detail_pesanan')->insert($item);
            }

            $isiPesan = "Pesanan WhatsApp {$kodePesanan}\n"
                . "Pelanggan: {$pelanggan['nama_pelanggan']}\n"
                . "Total: Rp " . number_format($total, 0, ',', '.');

            $this->pesananModel->simpanPesanWhatsApp([
                'id_toko'      => $idToko,
                'id_pelanggan' => $idPelanggan,
                'id_pesanan'   => $idPesanan,
                'nomor_wa'     => $nomorWA,
                'isi_pesan'    => $isiPesan,
            ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan pesanan.');
            }

            $this->db->transCommit();

            return redirect()->to(
                site_url('pemilik/pesanan-whatsapp')
            )->with('success', 'Pesanan WhatsApp berhasil dicatat.');

        } catch (Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Simpan Pesanan WhatsApp: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan pesanan. Periksa data dan database.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KONFIRMASI PESANAN DAN KURANGI STOK
    |--------------------------------------------------------------------------
    */

    public function konfirmasi($id)
    {
        $toko = $this->pesananModel->getToko();

        if (!$toko) {
            return redirect()->back()
                ->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];
        $idPengguna = session()->get('id_pengguna');

        $pesanan = $this->pesananModel->getDetailPesanan(
            (int) $id,
            $idToko
        );

        if (!$pesanan || $pesanan['status_pesanan'] !== 'Menunggu Konfirmasi') {
            return redirect()->back()
                ->with('error', 'Pesanan tidak ditemukan atau sudah diproses.');
        }

        $this->db->transBegin();

        try {
            foreach ($pesanan['items'] as $item) {
                $idBarang = (int) $item['id_barang'];
                $jumlah = (float) $item['jumlah'];

                // Kunci baris stok yang benar-benar ada, bukan hasil agregat SUM().
                // Query ini dijalankan di dalam transaksi yang sudah dimulai di atas.
                $queryStok = $this->db->query(
                    "SELECT id_stok, id_barang, id_toko, lokasi, jumlah
                     FROM stok
                     WHERE id_toko = ? AND id_barang = ?
                     ORDER BY CASE WHEN lokasi = 'Toko' THEN 1 ELSE 2 END, id_stok
                     FOR UPDATE",
                    [$idToko, $idBarang]
                );

                if ($queryStok === false) {
                    $errorDatabase = $this->db->error();
                    throw new \RuntimeException(
                        'Gagal mengunci stok barang: ' . ($errorDatabase['message'] ?? 'Kesalahan database.')
                    );
                }

                // Baris yang sudah terkunci dipakai untuk menghitung dan mengurangi stok.
                $lokasiStok = $queryStok->getResultArray();
                $stokTersedia = 0.0;

                foreach ($lokasiStok as $stokLokasi) {
                    $stokTersedia += (float) $stokLokasi['jumlah'];
                }

                if ($stokTersedia < $jumlah) {
                    throw new \RuntimeException(
                        'Stok barang ' . $item['nama_barang'] . ' tidak mencukupi.'
                    );
                }

                $sisa = $jumlah;

                foreach ($lokasiStok as $stokLokasi) {
                    if ($sisa <= 0) {
                        break;
                    }

                    $tersedia = (float) $stokLokasi['jumlah'];
                    $diambil = min($tersedia, $sisa);

                    if ($diambil <= 0) {
                        continue;
                    }

                    $this->db->table('stok')
                        ->where('id_stok', $stokLokasi['id_stok'])
                        ->set('jumlah', 'jumlah - ' . $diambil, false)
                        ->update();

                    $this->db->table('mutasi_stok')->insert([
                        'id_toko'        => $idToko,
                        'id_barang'      => $idBarang,
                        'lokasi'         => $stokLokasi['lokasi'],
                        'jenis_mutasi'   => 'Keluar',
                        'jumlah'         => $diambil,
                        'tipe_referensi' => 'Pesanan WhatsApp',
                        'id_referensi'   => $id,
                        'id_pengguna'    => $idPengguna,
                        'keterangan'     => 'Konfirmasi pesanan WhatsApp ' . $pesanan['kode_pesanan'],
                        'created_at'     => date('Y-m-d H:i:s'),
                    ]);

                    $sisa -= $diambil;
                }

                if ($sisa > 0) {
                    throw new \RuntimeException('Stok tidak mencukupi.');
                }
            }

            $this->db->table('pesanan')
                ->where('id_pesanan', $id)
                ->where('id_toko', $idToko)
                ->update([
                    'status_pesanan' => 'Sedang Diproses',
                    'id_pengguna_konfirmasi' => $idPengguna,
                    'waktu_konfirmasi' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal mengonfirmasi pesanan.');
            }

            $this->db->transCommit();

            return redirect()->back()
                ->with('success', 'Pesanan berhasil dikonfirmasi dan stok diperbarui.');

        } catch (Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Konfirmasi Pesanan WhatsApp: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PESANAN SIAP DIAMBIL
    |--------------------------------------------------------------------------
    */

    public function siapDiambil($id)
    {
        return $this->ubahStatus(
            $id,
            'Sedang Diproses',
            'Siap Diambil'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SELESAIKAN PESANAN
    |--------------------------------------------------------------------------
    */

    public function selesaikan($id)
    {
        $toko = $this->pesananModel->getToko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];
        $pesanan = $this->pesananModel->getDetailPesanan((int) $id, $idToko);

        if (!$pesanan || $pesanan['status_pesanan'] !== 'Siap Diambil') {
            return redirect()->back()->with('error', 'Pesanan belum siap diselesaikan.');
        }

        if (($pesanan['status_pembayaran'] ?? '') !== 'Lunas') {
            return redirect()->back()->with('error', 'Pesanan belum lunas. Selesaikan pembayaran terlebih dahulu.');
        }

        $this->db->table('pesanan')
            ->where('id_pesanan', (int) $id)
            ->where('id_toko', $idToko)
            ->where('status_pembayaran', 'Lunas')
            ->update([
                'status_pesanan' => 'Selesai',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($this->db->affectedRows() < 1) {
            return redirect()->back()->with('error', 'Status pesanan tidak berubah. Periksa kembali pembayaran.');
        }

        return redirect()->back()->with('success', 'Pembayaran sudah lunas dan pesanan berhasil diselesaikan.');
    }

    /**
     * Memulai sesi pembayaran QRIS. Batas waktu dihitung dari created_at pembayaran.
     */
    public function mulaiQris($id)
    {
        $toko = $this->pesananModel->getToko();
        if (!$toko) {
            return redirect()->back()->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];
        $pesanan = $this->pesananModel->getDetailPesanan((int) $id, $idToko);

        if (!$pesanan || $pesanan['status_pesanan'] !== 'Siap Diambil') {
            return redirect()->back()->with('error', 'Pesanan tidak tersedia untuk pembayaran.');
        }

        if (($pesanan['status_pembayaran'] ?? '') === 'Lunas') {
            return redirect()->back()->with('error', 'Pesanan ini sudah lunas.');
        }

        $this->db->transBegin();
        try {
            $this->db->table('pembayaran_pesanan')->insert([
                'id_pesanan' => (int) $id,
                'metode_bayar' => 'QRIS',
                'jumlah_bayar' => (float) $pesanan['total_pesanan'],
                'status_pembayaran' => 'Menunggu Pembayaran',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('pesanan')
                ->where('id_pesanan', (int) $id)
                ->where('id_toko', $idToko)
                ->update([
                    'metode_pembayaran' => 'QRIS',
                    'status_pembayaran' => 'Belum Dibayar',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal memulai pembayaran QRIS.');
            }

            $this->db->transCommit();
            return redirect()->back()->with('success', 'Sesi QRIS dimulai. Selesaikan pembayaran dalam 1 menit.');
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Mulai QRIS: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Tidak dapat memulai pembayaran QRIS.');
        }
    }

    /**
     * Pembayaran tunai. Uang diterima hanya dipakai menghitung kembalian dan tidak disimpan.
     */
    public function bayarTunai($id)
    {
        $toko = $this->pesananModel->getToko();
        if (!$toko) {
            return redirect()->back()->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];
        $pesanan = $this->pesananModel->getDetailPesanan((int) $id, $idToko);
        $uangDiterima = (float) $this->request->getPost('uang_diterima');
        $total = (float) ($pesanan['total_pesanan'] ?? 0);

        if (!$pesanan || $pesanan['status_pesanan'] !== 'Siap Diambil') {
            return redirect()->back()->with('error', 'Pesanan tidak tersedia untuk pembayaran.');
        }
        if ($uangDiterima < $total) {
            return redirect()->back()->with('error', 'Uang yang diterima kurang dari total tagihan.');
        }
        if (($pesanan['status_pembayaran'] ?? '') === 'Lunas') {
            return redirect()->back()->with('error', 'Pesanan ini sudah lunas.');
        }

        $this->db->transBegin();
        try {
            $this->db->table('pembayaran_pesanan')->insert([
                'id_pesanan' => (int) $id,
                'metode_bayar' => 'Tunai',
                'jumlah_bayar' => $total,
                'status_pembayaran' => 'Berhasil',
                'waktu_bayar' => date('Y-m-d H:i:s'),
                'id_pengguna' => session()->get('id_pengguna'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('pesanan')
                ->where('id_pesanan', (int) $id)
                ->where('id_toko', $idToko)
                ->update([
                    'metode_pembayaran' => 'Tunai',
                    'status_pembayaran' => 'Lunas',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan pembayaran tunai.');
            }

            $this->db->transCommit();
            $kembalian = $uangDiterima - $total;
            return redirect()->back()->with('success', 'Pembayaran tunai berhasil. Kembalian: Rp ' . number_format($kembalian, 0, ',', '.'));
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Pembayaran tunai: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Pembayaran tunai gagal diproses.');
        }
    }

    /**
     * Menerima bukti QRIS maksimal 60 detik sejak sesi QRIS dibuat.
     * Karena tidak ada integrasi mutasi bank pada sistem ini, upload dilakukan oleh petugas
     * dan dianggap sebagai verifikasi manual oleh petugas yang sedang login.
     */
    public function uploadBuktiQris($id)
    {
        $toko = $this->pesananModel->getToko();
        if (!$toko) {
            return redirect()->back()->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];
        $pesanan = $this->pesananModel->getDetailPesanan((int) $id, $idToko);
        if (!$pesanan || $pesanan['status_pesanan'] !== 'Siap Diambil') {
            return redirect()->back()->with('error', 'Pesanan tidak tersedia untuk pembayaran.');
        }

        $pembayaran = $this->db->table('pembayaran_pesanan')
            ->where('id_pesanan', (int) $id)
            ->where('metode_bayar', 'QRIS')
            ->where('status_pembayaran', 'Menunggu Pembayaran')
            ->orderBy('id_pembayaran', 'DESC')
            ->get()
            ->getRowArray();

        if (!$pembayaran) {
            return redirect()->back()->with('error', 'Sesi QRIS tidak ditemukan. Silakan mulai pembayaran ulang.');
        }

        $batasWaktu = strtotime($pembayaran['created_at']) + 60;
        if (time() > $batasWaktu) {
            $this->db->table('pembayaran_pesanan')
                ->where('id_pembayaran', $pembayaran['id_pembayaran'])
                ->update(['status_pembayaran' => 'Kedaluwarsa']);
            return redirect()->to(site_url('pemilik/pesanan-whatsapp?detail=' . (int) $id . '#detailPesanan'))
                ->with('error', 'Waktu pembayaran QRIS habis. Silakan lakukan pembayaran ulang dan pilih Tunai atau QRIS kembali.');
        }

        $file = $this->request->getFile('bukti_qris');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Pilih file bukti pembayaran QRIS yang valid.');
        }
        if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return redirect()->back()->with('error', 'Bukti pembayaran harus berupa JPG, PNG, atau WEBP.');
        }
        if ($file->getSizeByUnit('mb') > 3) {
            return redirect()->back()->with('error', 'Ukuran bukti pembayaran maksimal 3 MB.');
        }

        $folder = FCPATH . 'uploads/bukti_qris';
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $namaFile = $file->getRandomName();
        if (!$file->move($folder, $namaFile)) {
            return redirect()->back()->with('error', 'Gagal menyimpan bukti pembayaran.');
        }

        $this->db->transBegin();
        try {
            $this->db->table('pembayaran_pesanan')
                ->where('id_pembayaran', $pembayaran['id_pembayaran'])
                ->update([
                    'status_pembayaran' => 'Berhasil',
                    'bukti_pembayaran' => $namaFile,
                    'waktu_bayar' => date('Y-m-d H:i:s'),
                    'waktu_verifikasi' => date('Y-m-d H:i:s'),
                    'id_pengguna' => session()->get('id_pengguna'),
                ]);

            $this->db->table('pesanan')
                ->where('id_pesanan', (int) $id)
                ->where('id_toko', $idToko)
                ->update([
                    'metode_pembayaran' => 'QRIS',
                    'status_pembayaran' => 'Lunas',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan bukti pembayaran QRIS.');
            }

            $this->db->transCommit();
            return redirect()->back()->with('success', 'Bukti QRIS berhasil diunggah dan pembayaran ditandai lunas.');
        } catch (Throwable $e) {
            $this->db->transRollback();
            if (is_file($folder . DIRECTORY_SEPARATOR . $namaFile)) {
                unlink($folder . DIRECTORY_SEPARATOR . $namaFile);
            }
            log_message('error', 'Upload bukti QRIS: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memproses bukti pembayaran QRIS.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | BATALKAN PESANAN
    |--------------------------------------------------------------------------
    */

    public function batalkan($id)
    {
        $toko = $this->pesananModel->getToko();

        if (!$toko) {
            return redirect()->back()
                ->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];

        $pesanan = $this->pesananModel->getDetailPesanan(
            (int) $id,
            $idToko
        );

        if (!$pesanan) {
            return redirect()->back()
                ->with('error', 'Pesanan tidak ditemukan.');
        }

        if (!in_array(
            $pesanan['status_pesanan'],
            ['Menunggu Konfirmasi', 'Sedang Diproses']
        )) {
            return redirect()->back()
                ->with('error', 'Pesanan ini tidak dapat dibatalkan melalui tindakan ini.');
        }

        $alasan = trim((string) $this->request->getPost('alasan_pembatalan'));

        if (empty($alasan)) {
            $alasan = 'Dibatalkan oleh pemilik.';
        }

        $this->db->transBegin();

        try {
            // Jika pesanan sudah dikonfirmasi, stok harus dikembalikan.
            if ($pesanan['status_pesanan'] === 'Sedang Diproses') {
                foreach ($pesanan['items'] as $item) {
                    $mutasi = $this->db->table('mutasi_stok')
                        ->where('id_referensi', $id)
                        ->where('tipe_referensi', 'Pesanan WhatsApp')
                        ->where('id_barang', $item['id_barang'])
                        ->where('jenis_mutasi', 'Keluar')
                        ->get()
                        ->getResultArray();

                    foreach ($mutasi as $baris) {
                        $stok = $this->db->table('stok')
                            ->where('id_toko', $idToko)
                            ->where('id_barang', $baris['id_barang'])
                            ->where('lokasi', $baris['lokasi'])
                            ->get()
                            ->getRowArray();

                        if ($stok) {
                            $this->db->table('stok')
                                ->where('id_stok', $stok['id_stok'])
                                ->set(
                                    'jumlah',
                                    'jumlah + ' . (float) $baris['jumlah'],
                                    false
                                )
                                ->update();
                        } else {
                            $this->db->table('stok')->insert([
                                'id_toko' => $idToko,
                                'id_barang' => $baris['id_barang'],
                                'lokasi' => $baris['lokasi'],
                                'jumlah' => $baris['jumlah'],
                                'updated_at' => date('Y-m-d H:i:s'),
                            ]);
                        }

                        $this->db->table('mutasi_stok')->insert([
                            'id_toko' => $idToko,
                            'id_barang' => $baris['id_barang'],
                            'lokasi' => $baris['lokasi'],
                            'jenis_mutasi' => 'Masuk',
                            'jumlah' => $baris['jumlah'],
                            'tipe_referensi' => 'Pembatalan Pesanan WhatsApp',
                            'id_referensi' => $id,
                            'id_pengguna' => session()->get('id_pengguna'),
                            'keterangan' => 'Pengembalian stok pesanan ' . $pesanan['kode_pesanan'],
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            $this->db->table('pesanan')
                ->where('id_pesanan', $id)
                ->where('id_toko', $idToko)
                ->update([
                    'status_pesanan' => 'Dibatalkan',
                    'alasan_pembatalan' => $alasan,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal membatalkan pesanan.');
            }

            $this->db->transCommit();

            return redirect()->back()
                ->with('success', 'Pesanan berhasil dibatalkan.');

        } catch (Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Batalkan Pesanan WhatsApp: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Gagal membatalkan pesanan.');
        }
    }


    /*
    |--------------------------------------------------------------------------
    | EKSPOR REKAP HARIAN PESANAN WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function eksporRekapHarian()
    {
        $toko = $this->pesananModel->getToko();

        if (!$toko) {
            return redirect()->back()
                ->with('error', 'Data toko aktif tidak ditemukan.');
        }

        if (!class_exists(Dompdf::class)) {
            return redirect()->back()
                ->with('error', 'Dompdf belum terpasang. Jalankan composer require dompdf/dompdf.');
        }

        $idToko = (int) $toko['id_toko'];
        $tanggalHariIni = date('Y-m-d');

        // Ambil data dari sumber yang sama dengan halaman daftar pesanan.
        $semuaPesanan = $this->pesananModel->getDaftarPesanan($idToko, '');

        // Rekap hanya pesanan WhatsApp yang tanggal pesanannya hari ini.
        $pesananHarian = array_values(array_filter(
            $semuaPesanan,
            static function ($row) use ($tanggalHariIni) {
                return !empty($row['tanggal_pesanan'])
                    && date('Y-m-d', strtotime($row['tanggal_pesanan'])) === $tanggalHariIni;
            }
        ));

        $rp = static function ($angka): string {
            return 'Rp ' . number_format((float) $angka, 0, ',', '.');
        };

        $jumlahPesanan = count($pesananHarian);
        $jumlahAktif = 0;
        $jumlahDibatalkan = 0;
        $jumlahLunas = 0;
        $jumlahBelumBayar = 0;
        $totalNilaiAktif = 0.0;
        $totalNilaiSemua = 0.0;

        $jumlahStatus = [
            'Menunggu Konfirmasi' => 0,
            'Sedang Diproses' => 0,
            'Sedang Disiapkan' => 0,
            'Siap Diambil' => 0,
            'Selesai' => 0,
            'Dibatalkan' => 0,
        ];

        $baris = '';

        foreach ($pesananHarian as $i => $p) {
            $total = (float) ($p['total_pesanan'] ?? 0);
            $status = (string) ($p['status_pesanan'] ?? '-');
            $statusBayar = (string) ($p['status_pembayaran'] ?? '-');

            $totalNilaiSemua += $total;

            if (strcasecmp($status, 'Dibatalkan') === 0) {
                $jumlahDibatalkan++;
            } else {
                $jumlahAktif++;
                $totalNilaiAktif += $total;
            }

            if (strcasecmp($statusBayar, 'Lunas') === 0) {
                $jumlahLunas++;
            } else {
                $jumlahBelumBayar++;
            }

            if (array_key_exists($status, $jumlahStatus)) {
                $jumlahStatus[$status]++;
            }

            $waktu = date('H:i', strtotime($p['tanggal_pesanan']));
            $baris .= '
                <tr>
                    <td class="center">' . ($i + 1) . '</td>
                    <td><strong>' . esc($p['kode_pesanan'] ?? '-') . '</strong><br><small>' . $waktu . '</small></td>
                    <td>' . esc($p['nama_pelanggan'] ?? '-') . '<br><small>' . esc($p['no_hp'] ?? '-') . '</small></td>
                    <td>' . esc($p['daftar_barang'] ?? '-') . '</td>
                    <td class="center">' . (int) ($p['jumlah_item'] ?? 0) . '</td>
                    <td class="right">' . $rp($total) . '</td>
                    <td class="center">' . esc($status) . '</td>
                    <td class="center">' . esc($statusBayar) . '</td>
                </tr>';
        }

        if ($baris === '') {
            $baris = '<tr><td colspan="8" class="center kosong">Tidak ada pesanan WhatsApp pada tanggal ini.</td></tr>';
        }

        $namaToko = esc($toko['nama_toko'] ?? 'GROSIR BU DEWI');
        $tanggalTampil = date('d/m/Y', strtotime($tanggalHariIni));

        $html = '
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <style>
                @page { size: A4 landscape; margin: 24px; }
                body {
                    font-family: DejaVu Sans, sans-serif;
                    color: #30284b;
                    font-size: 9px;
                }
                .header { text-align: center; margin-bottom: 15px; }
                .header h1 {
                    color: #30216f;
                    font-size: 19px;
                    margin: 0 0 5px;
                }
                .header h2 {
                    font-size: 12px;
                    margin: 0 0 4px;
                    letter-spacing: 1px;
                }
                .header p { color: #777; margin: 3px 0; }
                .garis { border-top: 2px solid #30216f; margin: 12px 0; }
                .meta { width: 100%; margin-bottom: 12px; }
                .meta td { padding: 4px 2px; }
                .cards { width: 100%; border-collapse: separate; border-spacing: 5px; margin: 0 0 12px; }
                .cards td {
                    width: 25%;
                    background: #f6f1e9;
                    border: 1px solid #e9dfd2;
                    padding: 9px;
                }
                .cards span { color: #746b61; font-size: 8px; }
                .cards strong {
                    display: block;
                    color: #30216f;
                    font-size: 13px;
                    margin-top: 5px;
                }
                table.data { width: 100%; border-collapse: collapse; }
                .data th {
                    background: #30216f;
                    color: #fff;
                    padding: 8px 5px;
                    font-size: 8px;
                    border: 1px solid #30216f;
                }
                .data td {
                    padding: 7px 5px;
                    border: 1px solid #e6dfd6;
                    vertical-align: middle;
                }
                .data tr:nth-child(even) { background: #faf7f2; }
                .center { text-align: center; }
                .right { text-align: right; white-space: nowrap; }
                small { color: #81776d; font-size: 7px; }
                .kosong { padding: 18px !important; color: #777; }
                .summary { width: 100%; margin-top: 12px; }
                .summary td { padding: 5px 2px; }
                .summary .nilai {
                    text-align: right;
                    color: #30216f;
                    font-size: 13px;
                    font-weight: bold;
                }
                .footer {
                    margin-top: 18px;
                    padding-top: 7px;
                    border-top: 1px solid #ddd;
                    text-align: center;
                    color: #888;
                    font-size: 7px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . $namaToko . '</h1>
                <h2>LAPORAN REKAP HARIAN PESANAN WHATSAPP</h2>
                <p>Tanggal ' . $tanggalTampil . '</p>
            </div>

            <div class="garis"></div>

            <table class="meta">
                <tr>
                    <td width="18%">Tanggal Laporan</td>
                    <td width="32%">: ' . $tanggalTampil . '</td>
                    <td width="18%">Sumber Pesanan</td>
                    <td>: WhatsApp</td>
                </tr>
                <tr>
                    <td>Waktu Ekspor</td>
                    <td>: ' . date('d/m/Y H:i:s') . '</td>
                    <td>Jumlah Pesanan</td>
                    <td>: ' . $jumlahPesanan . ' pesanan</td>
                </tr>
            </table>

            <table class="cards">
                <tr>
                    <td><span>TOTAL PESANAN</span><strong>' . $jumlahPesanan . '</strong></td>
                    <td><span>PESANAN AKTIF</span><strong>' . $jumlahAktif . '</strong></td>
                    <td><span>SUDAH LUNAS</span><strong>' . $jumlahLunas . '</strong></td>
                    <td><span>BELUM DIBAYAR</span><strong>' . $jumlahBelumBayar . '</strong></td>
                </tr>
            </table>

            <table class="data">
                <thead>
                    <tr>
                        <th width="4%">NO</th>
                        <th width="15%">KODE PESANAN & WAKTU</th>
                        <th width="17%">PELANGGAN & WHATSAPP</th>
                        <th width="20%">KOMODITAS</th>
                        <th width="7%">ITEM</th>
                        <th width="13%">TOTAL</th>
                        <th width="13%">STATUS PESANAN</th>
                        <th width="11%">PEMBAYARAN</th>
                    </tr>
                </thead>
                <tbody>' . $baris . '</tbody>
            </table>

            <table class="summary">
                <tr>
                    <td>Total pesanan aktif (tidak termasuk dibatalkan)</td>
                    <td class="nilai">' . $rp($totalNilaiAktif) . '</td>
                </tr>
                <tr>
                    <td>Jumlah pesanan dibatalkan</td>
                    <td class="nilai">' . $jumlahDibatalkan . ' pesanan</td>
                </tr>
            </table>

            <div class="footer">
                Laporan dibuat otomatis oleh Sistem Informasi Grosir Bu Dewi.
            </div>
        </body>
        </html>';

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        $namaFile = 'Rekap_Harian_Pesanan_WhatsApp_' . date('Ymd') . '.pdf';

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"')
            ->setBody($pdf->output());
    }

    /*
    |--------------------------------------------------------------------------
    | FUNGSI PERUBAHAN STATUS
    |--------------------------------------------------------------------------
    */

    private function ubahStatus($id, $statusLama, $statusBaru)
    {
        $toko = $this->pesananModel->getToko();

        if (!$toko) {
            return redirect()->back()
                ->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];

        $pesanan = $this->pesananModel->getDetailPesanan(
            (int) $id,
            $idToko
        );

        if (!$pesanan || $pesanan['status_pesanan'] !== $statusLama) {
            return redirect()->back()
                ->with('error', 'Status pesanan tidak sesuai.');
        }

        $hasilUpdate = $this->db->table('pesanan')
            ->where('id_pesanan', $id)
            ->where('id_toko', $idToko)
            ->where('status_pesanan', $statusLama)
            ->update([
                'status_pesanan' => $statusBaru,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($hasilUpdate && $this->db->affectedRows() > 0 && $statusBaru === 'Siap Diambil') {
            $this->kirimEmailPesananSiapDiambil((int) $id);
        }

        return redirect()->back()
            ->with('success', 'Status pesanan berhasil diperbarui.');
    }




    /**
     * Kirim email ketika pesanan berhasil berubah menjadi Siap Diambil.
     * Kegagalan email tidak membatalkan perubahan status pesanan.
     */

    /** Kirim email rincian pesanan saat status berhasil menjadi Siap Diambil. */
    private function kirimEmailPesananSiapDiambil(int $idPesanan): bool
    {
        try {
            $db = db_connect();
            $pesanan = $db->query(
                'SELECT ps.id_pesanan, ps.kode_pesanan, ps.tanggal_pesanan, ps.sumber_pesanan,
                        ps.metode_pembayaran, ps.status_pembayaran, ps.total_pesanan,
                        pl.nama_pelanggan, pl.email
                 FROM pesanan ps
                 JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
                 WHERE ps.id_pesanan = ?',
                [$idPesanan]
            )->getRowArray();

            if (! $pesanan) {
                log_message('error', 'Email Siap Diambil gagal: pesanan tidak ditemukan. ID: ' . $idPesanan);
                return false;
            }

            $emailTujuan = trim((string) ($pesanan['email'] ?? ''));
            if ($emailTujuan === '' || ! filter_var($emailTujuan, FILTER_VALIDATE_EMAIL)) {
                log_message('notice', 'Email Siap Diambil dilewati karena email pelanggan kosong atau tidak valid. ID: ' . $idPesanan);
                return false;
            }

            $items = $db->query(
                'SELECT b.nama_barang, d.jumlah, d.harga_satuan, d.subtotal, sa.singkatan
                 FROM detail_pesanan d
                 JOIN barang b ON b.id_barang = d.id_barang
                 LEFT JOIN satuan sa ON sa.id_satuan = b.id_satuan
                 WHERE d.id_pesanan = ? ORDER BY d.id_detail_pesanan',
                [$idPesanan]
            )->getResultArray();

            if (! $items) {
                log_message('error', 'Email Siap Diambil gagal: detail pesanan kosong. ID: ' . $idPesanan);
                return false;
            }

            $rupiah = static fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
            $esc = static fn($nilai) => htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
            $barisProduk = '';
            foreach ($items as $item) {
                $jumlah = (float) $item['jumlah'];
                $jumlahTampil = rtrim(rtrim(number_format($jumlah, 2, ',', '.'), '0'), ',');
                $satuan = trim((string) ($item['singkatan'] ?? ''));
                $barisProduk .= '<tr>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb">' . $esc($item['nama_barang']) . '</td>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb;text-align:center">' . $jumlahTampil . ($satuan !== '' ? ' ' . $esc($satuan) : '') . '</td>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb;text-align:right">' . $rupiah($item['harga_satuan']) . '</td>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb;text-align:right">' . $rupiah($item['subtotal']) . '</td>' .
                    '</tr>';
            }

            $tanggal = ! empty($pesanan['tanggal_pesanan'])
                ? date('d-m-Y H:i', strtotime($pesanan['tanggal_pesanan']))
                : '-';
            $nama = $esc($pesanan['nama_pelanggan'] ?? 'Pelanggan');
            $kode = $esc($pesanan['kode_pesanan'] ?? '');
            $metode = $esc($pesanan['metode_pembayaran'] ?? '-');
            $statusBayar = $esc($pesanan['status_pembayaran'] ?? 'Belum Dibayar');
            $sumber = $esc($pesanan['sumber_pesanan'] ?? '-');
            $total = $rupiah($pesanan['total_pesanan'] ?? 0);

            $mailer = service('email');
            $mailer->clear(true);
            $mailer->setTo($emailTujuan);
            $mailer->setSubject('Pesanan ' . (string) $pesanan['kode_pesanan'] . ' Siap Diambil');
            $mailer->setMessage(
                '<!doctype html><html lang="id"><head><meta charset="UTF-8"></head>' .
                '<body style="margin:0;padding:20px;background:#f5f7f6;font-family:Arial,sans-serif;color:#263238;line-height:1.6">' .
                '<div style="max-width:720px;margin:0 auto;padding:24px;background:#fff;border:1px solid #e5e7eb;border-radius:12px">' .
                '<h2 style="margin-top:0;color:#315b45">Pesanan Anda Siap Diambil</h2>' .
                '<p>Halo <strong>' . $nama . '</strong>,</p>' .
                '<p>Pesanan Anda di <strong>Grosir Bu Dewi</strong> telah selesai disiapkan dan sudah dapat diambil di toko.</p>' .
                '<h3>Informasi Pesanan</h3>' .
                '<table style="width:100%;border-collapse:collapse">' .
                '<tr><td style="padding:6px 0">Kode Pesanan</td><td style="padding:6px 0"><strong>' . $kode . '</strong></td></tr>' .
                '<tr><td style="padding:6px 0">Tanggal Pesanan</td><td style="padding:6px 0">' . $esc($tanggal) . '</td></tr>' .
                '<tr><td style="padding:6px 0">Sumber Pesanan</td><td style="padding:6px 0">' . $sumber . '</td></tr>' .
                '<tr><td style="padding:6px 0">Status</td><td style="padding:6px 0"><strong style="color:#16803c">Siap Diambil</strong></td></tr>' .
                '</table>' .
                '<h3>Rincian Produk</h3>' .
                '<table style="width:100%;border-collapse:collapse;font-size:13px">' .
                '<thead><tr style="background:#f0f4f1"><th style="padding:10px;text-align:left">Nama Produk</th><th style="padding:10px">Jumlah</th><th style="padding:10px;text-align:right">Harga Satuan</th><th style="padding:10px;text-align:right">Subtotal</th></tr></thead>' .
                '<tbody>' . $barisProduk . '</tbody></table>' .
                '<div style="margin-top:16px;padding:14px;background:#f7faf8;border-radius:8px">' .
                '<p style="margin:4px 0">Total Pesanan: <strong style="font-size:18px;color:#315b45">' . $total . '</strong></p>' .
                '<p style="margin:4px 0">Metode Pembayaran: ' . $metode . '</p>' .
                '<p style="margin:4px 0">Status Pembayaran: ' . $statusBayar . '</p>' .
                '</div>' .
                '<h3>Informasi Pengambilan</h3>' .
                '<p>Silakan datang ke toko Grosir Bu Dewi dan tunjukkan kode pesanan <strong>' . $kode . '</strong> kepada petugas kasir.</p>' .
                '<p>Jika terdapat ketidaksesuaian pada rincian pesanan, silakan hubungi pihak Grosir Bu Dewi.</p>' .
                '<p>Terima kasih telah berbelanja di Grosir Bu Dewi.</p>' .
                '</div></body></html>'
            );

            if (! $mailer->send(false)) {
                log_message('error', 'Email rincian pesanan Siap Diambil gagal dikirim. ID: ' . $idPesanan . '. ' . $mailer->printDebugger(['headers']));
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Pengiriman email rincian pesanan Siap Diambil gagal. ID: ' . $idPesanan . '. ' . $e->getMessage());
            return false;
        }
    }

}
