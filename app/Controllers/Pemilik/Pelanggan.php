<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use Throwable;

class Pelanggan extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // =====================================================
    // HALAMAN DATA PELANGGAN
    // =====================================================
    public function index()
    {
        try {
            $query = $this->db->table('pelanggan p')
                ->select('
                    p.id_pelanggan,
                    p.kode_pelanggan,
                    p.nama_pelanggan,
                    p.no_hp,
                    p.email,
                    p.alamat,
                    p.batas_utang,
                    p.status_aktif,
                    p.tipe_pelanggan,
                    p.nama_toko,
                    p.jatuh_tempo_hari,
                    p.catatan,
                    p.created_at,
                    COALESCE(t.total_transaksi, 0) AS total_transaksi,
                    COALESCE(t.total_belanja, 0) AS total_belanja,
                    t.transaksi_terakhir
                ', false)
                ->join(
                    '(SELECT
                        id_pelanggan,
                        COUNT(*) AS total_transaksi,
                        SUM(total_belanja) AS total_belanja,
                        MAX(tanggal_penjualan) AS transaksi_terakhir
                    FROM penjualan
                    WHERE id_pelanggan IS NOT NULL
                    GROUP BY id_pelanggan) t',
                    't.id_pelanggan = p.id_pelanggan',
                    'left',
                    false
                )
                ->orderBy('p.created_at', 'DESC')
                ->get();

            if ($query === false) {
                throw new \RuntimeException('Gagal mengambil data pelanggan.');
            }

            $pelanggan = $query->getResultArray();

            $totalPelanggan = $this->db->table('pelanggan')
                ->countAllResults();

            $pelangganAktif = $this->db->table('pelanggan')
                ->where('status_aktif', true)
                ->countAllResults();

            $mitraPlafon = $this->db->table('pelanggan')
                ->where('tipe_pelanggan', 'Mitra Warung Grosir')
                ->countAllResults();

            $pelangganBaru = $this->db->table('pelanggan')
                ->where(
                    'created_at >=',
                    date('Y-m-01') . ' 00:00:00'
                )
                ->countAllResults();

            $totalPlafon = $this->db->table('pelanggan')
                ->selectSum('batas_utang', 'total')
                ->get()
                ->getRowArray();


            // Riwayat maksimal tiga transaksi terakhir untuk setiap pelanggan.
            $riwayatTransaksi = [];
            foreach ($pelanggan as $p) {
                $idPelanggan = (int) $p['id_pelanggan'];
                $riwayatTransaksi[$idPelanggan] = $this->db->table('penjualan')
                    ->select('id_penjualan, no_nota, tanggal_penjualan, status_penjualan, metode_pembayaran, total_belanja')
                    ->where('id_pelanggan', $idPelanggan)
                    ->orderBy('tanggal_penjualan', 'DESC')
                    ->limit(3)
                    ->get()
                    ->getResultArray();
            }

            // Buku utang dan setoran pelanggan, hanya pembayaran yang sudah disetujui.
            $riwayatUtang = [];
            foreach ($pelanggan as $p) {
                $idPelanggan = (int) $p['id_pelanggan'];
                $rowsUtang = $this->db->query(
                    "SELECT
                        u.id_utang, u.tanggal_utang, u.jatuh_tempo, u.total_utang,
                        u.total_dibayar, u.sisa_utang, u.status_utang, u.catatan,
                        pu.id_pembayaran, pu.tanggal_bayar, pu.jumlah_bayar,
                        pu.metode_bayar, pu.catatan AS catatan_setoran
                     FROM utang u
                     LEFT JOIN pembayaran_utang pu
                        ON pu.id_utang = u.id_utang
                       AND pu.status_verifikasi = 'disetujui'
                     WHERE u.id_pelanggan = ?
                     ORDER BY u.tanggal_utang DESC, pu.tanggal_bayar DESC",
                    [$idPelanggan]
                )->getResultArray();

                foreach ($rowsUtang as $rowUtang) {
                    $idUtang = (int) $rowUtang['id_utang'];
                    if (!isset($riwayatUtang[$idPelanggan][$idUtang])) {
                        $riwayatUtang[$idPelanggan][$idUtang] = [
                            'id_utang' => $idUtang,
                            'tanggal_utang' => $rowUtang['tanggal_utang'],
                            'jatuh_tempo' => $rowUtang['jatuh_tempo'],
                            'total_utang' => $rowUtang['total_utang'],
                            'total_dibayar' => $rowUtang['total_dibayar'],
                            'sisa_utang' => $rowUtang['sisa_utang'],
                            'status_utang' => $rowUtang['status_utang'],
                            'catatan' => $rowUtang['catatan'],
                            'setoran' => [],
                        ];
                    }
                    if (!empty($rowUtang['id_pembayaran'])) {
                        $riwayatUtang[$idPelanggan][$idUtang]['setoran'][] = [
                            'tanggal_bayar' => $rowUtang['tanggal_bayar'],
                            'jumlah_bayar' => $rowUtang['jumlah_bayar'],
                            'metode_bayar' => $rowUtang['metode_bayar'],
                            'catatan' => $rowUtang['catatan_setoran'],
                        ];
                    }
                }
                $riwayatUtang[$idPelanggan] = array_values($riwayatUtang[$idPelanggan] ?? []);
            }

            return view('pemilik/pelanggan/index', [
                'title'           => 'Data Pelanggan',
                'pelanggan'       => $pelanggan,
                'riwayatTransaksi' => $riwayatTransaksi,
                'riwayatUtang' => $riwayatUtang,
                'totalPelanggan'  => $totalPelanggan,
                'pelangganAktif'  => $pelangganAktif,
                'mitraPlafon'     => $mitraPlafon,
                'pelangganBaru'   => $pelangganBaru,
                'totalPlafon'     => (float) ($totalPlafon['total'] ?? 0),
            ]);

        } catch (Throwable $e) {
            log_message('error', 'Data pelanggan: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/dashboard'))
                ->with('error', 'Gagal membuka Data Pelanggan: ' . $e->getMessage());
        }
    }

    // =====================================================
    // TAMBAH PELANGGAN
    // =====================================================
    public function simpan()
    {
        $nama = trim((string) $this->request->getPost('nama_pelanggan'));
        $noHp = trim((string) $this->request->getPost('no_hp'));
        $email = trim((string) $this->request->getPost('email'));
        $alamat = trim((string) $this->request->getPost('alamat'));

        $tipe = trim((string) $this->request->getPost('tipe_pelanggan'));
        $namaToko = trim((string) $this->request->getPost('nama_toko'));
        $batasUtang = (float) $this->request->getPost('batas_utang');
        $jatuhTempo = (int) $this->request->getPost('jatuh_tempo_hari');
        $catatan = trim((string) $this->request->getPost('catatan'));

        if ($nama === '' || $noHp === '' || $alamat === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Nama, nomor HP, dan alamat wajib diisi.');
        }

        if (!in_array($tipe, ['Mitra Warung Grosir', 'Umum'], true)) {
            return redirect()->back()->withInput()
                ->with('error', 'Tipe pelanggan tidak valid.');
        }

        if ($batasUtang < 0 || $jatuhTempo < 0) {
            return redirect()->back()->withInput()
                ->with('error', 'Plafon dan jatuh tempo tidak boleh negatif.');
        }

        if ($tipe === 'Umum') {
            $batasUtang = 0;
            $jatuhTempo = 0;
            $namaToko = '';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()
                ->with('error', 'Format email tidak valid.');
        }

        try {
            $kode = 'PLG-' . date('ymd') . '-' .
                strtoupper(bin2hex(random_bytes(3)));

            $data = [
                'kode_pelanggan'   => $kode,
                'nama_pelanggan'   => $nama,
                'no_hp'            => $noHp,
                'email'            => $email !== '' ? $email : null,
                'alamat'           => $alamat,
                'batas_utang'      => $batasUtang,
                'tipe_pelanggan'   => $tipe,
                'nama_toko'        => $namaToko !== '' ? $namaToko : null,
                'jatuh_tempo_hari' => $jatuhTempo,
                'catatan'          => $catatan !== '' ? $catatan : null,
                'status_aktif'     => true,
                'updated_at'       => date('Y-m-d H:i:s'),
            ];

            $simpan = $this->db->table('pelanggan')->insert($data);

            if ($simpan === false) {
                throw new \RuntimeException('Data pelanggan gagal disimpan.');
            }

            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('success', 'Pelanggan berhasil ditambahkan.');

        } catch (Throwable $e) {
            log_message('error', 'Simpan pelanggan: ' . $e->getMessage());

            return redirect()->back()->withInput()
                ->with('error', 'Gagal menyimpan pelanggan: ' . $e->getMessage());
        }
    }

    // =====================================================
    // UPDATE PELANGGAN
    // =====================================================
    public function update($id = null)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('error', 'ID pelanggan tidak valid.');
        }

        $nama = trim((string) $this->request->getPost('nama_pelanggan'));
        $noHp = trim((string) $this->request->getPost('no_hp'));
        $email = trim((string) $this->request->getPost('email'));
        $alamat = trim((string) $this->request->getPost('alamat'));

        $tipe = trim((string) $this->request->getPost('tipe_pelanggan'));
        $namaToko = trim((string) $this->request->getPost('nama_toko'));
        $batasUtang = (float) $this->request->getPost('batas_utang');
        $jatuhTempo = (int) $this->request->getPost('jatuh_tempo_hari');
        $catatan = trim((string) $this->request->getPost('catatan'));

        if ($nama === '' || $noHp === '' || $alamat === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Nama, nomor HP, dan alamat wajib diisi.');
        }

        if (!in_array($tipe, ['Mitra Warung Grosir', 'Umum'], true)) {
            return redirect()->back()->withInput()
                ->with('error', 'Tipe pelanggan tidak valid.');
        }

        if ($batasUtang < 0 || $jatuhTempo < 0) {
            return redirect()->back()->withInput()
                ->with('error', 'Plafon dan jatuh tempo tidak boleh negatif.');
        }

        if ($tipe === 'Umum') {
            $batasUtang = 0;
            $jatuhTempo = 0;
            $namaToko = '';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()
                ->with('error', 'Format email tidak valid.');
        }

        try {
            $data = [
                'nama_pelanggan'   => $nama,
                'no_hp'            => $noHp,
                'email'            => $email !== '' ? $email : null,
                'alamat'           => $alamat,
                'batas_utang'      => $batasUtang,
                'tipe_pelanggan'   => $tipe,
                'nama_toko'        => $namaToko !== '' ? $namaToko : null,
                'jatuh_tempo_hari' => $jatuhTempo,
                'catatan'          => $catatan !== '' ? $catatan : null,
                'updated_at'       => date('Y-m-d H:i:s'),
            ];

            $update = $this->db->table('pelanggan')
                ->where('id_pelanggan', $id)
                ->update($data);

            if ($update === false) {
                throw new \RuntimeException('Gagal memperbarui pelanggan.');
            }

            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('success', 'Data pelanggan berhasil diperbarui.');

        } catch (Throwable $e) {
            log_message('error', 'Update pelanggan: ' . $e->getMessage());

            return redirect()->back()->withInput()
                ->with('error', 'Gagal memperbarui pelanggan: ' . $e->getMessage());
        }
    }

    // =====================================================
    // HAPUS PELANGGAN
    // =====================================================
    public function hapus($id = null)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('error', 'ID pelanggan tidak valid.');
        }

        try {
            $pelanggan = $this->db->table('pelanggan')
                ->where('id_pelanggan', $id)
                ->get()
                ->getRowArray();

            if (!$pelanggan) {
                return redirect()->to(site_url('pemilik/pelanggan'))
                    ->with('error', 'Pelanggan tidak ditemukan.');
            }

            $adaTransaksi = $this->db->table('penjualan')
                ->where('id_pelanggan', $id)
                ->countAllResults();

            if ($adaTransaksi > 0) {
                return redirect()->to(site_url('pemilik/pelanggan'))
                    ->with('error', 'Pelanggan memiliki riwayat transaksi. Nonaktifkan saja, jangan dihapus.');
            }

            $hapus = $this->db->table('pelanggan')
                ->where('id_pelanggan', $id)
                ->delete();

            if ($hapus === false) {
                throw new \RuntimeException('Gagal menghapus pelanggan.');
            }

            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('success', 'Pelanggan berhasil dihapus.');

        } catch (Throwable $e) {
            log_message('error', 'Hapus pelanggan: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('error', 'Gagal menghapus pelanggan: ' . $e->getMessage());
        }
    }

    // =====================================================
    // AKTIF / NONAKTIF
    // =====================================================
    public function status($id = null)
    {
        $id = (int) $id;

        $pelanggan = $this->db->table('pelanggan')
            ->where('id_pelanggan', $id)
            ->get()
            ->getRowArray();

        if (!$pelanggan) {
            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('error', 'Pelanggan tidak ditemukan.');
        }

        $statusBaru = !$pelanggan['status_aktif'];

        $this->db->table('pelanggan')
            ->where('id_pelanggan', $id)
            ->update([
                'status_aktif' => $statusBaru,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);

        return redirect()->to(site_url('pemilik/pelanggan'))
            ->with('success', 'Status pelanggan berhasil diperbarui.');
    }

    // =====================================================
    // EKSPOR LAPORAN DATA PELANGGAN PDF
    // =====================================================
    public function eksporPdf()
    {
        try {
            $pelanggan = $this->db->table('pelanggan')
                ->orderBy('nama_pelanggan', 'ASC')
                ->get()->getResultArray();

            $riwayatTransaksi = [];
            $riwayatUtang = [];

            foreach ($pelanggan as $p) {
                $idPelanggan = (int) $p['id_pelanggan'];

                $riwayatTransaksi[$idPelanggan] = $this->db->table('penjualan')
                    ->select('no_nota, tanggal_penjualan, status_penjualan, metode_pembayaran, total_belanja')
                    ->where('id_pelanggan', $idPelanggan)
                    ->orderBy('tanggal_penjualan', 'DESC')
                    ->limit(3)
                    ->get()->getResultArray();

                $rows = $this->db->query(
                    "SELECT u.id_utang, u.tanggal_utang, u.jatuh_tempo, u.total_utang,
                            u.total_dibayar, u.sisa_utang, u.status_utang, u.catatan,
                            pu.tanggal_bayar, pu.jumlah_bayar, pu.metode_bayar,
                            pu.catatan AS catatan_setoran
                     FROM utang u
                     LEFT JOIN pembayaran_utang pu
                       ON pu.id_utang = u.id_utang
                      AND pu.status_verifikasi = 'disetujui'
                     WHERE u.id_pelanggan = ?
                     ORDER BY u.tanggal_utang DESC, pu.tanggal_bayar DESC",
                    [$idPelanggan]
                )->getResultArray();

                foreach ($rows as $row) {
                    $idUtang = (int) $row['id_utang'];
                    if (!isset($riwayatUtang[$idPelanggan][$idUtang])) {
                        $riwayatUtang[$idPelanggan][$idUtang] = [
                            'id_utang' => $idUtang,
                            'tanggal_utang' => $row['tanggal_utang'],
                            'jatuh_tempo' => $row['jatuh_tempo'],
                            'total_utang' => $row['total_utang'],
                            'total_dibayar' => $row['total_dibayar'],
                            'sisa_utang' => $row['sisa_utang'],
                            'status_utang' => $row['status_utang'],
                            'catatan' => $row['catatan'],
                            'setoran' => [],
                        ];
                    }
                    if (!empty($row['tanggal_bayar'])) {
                        $riwayatUtang[$idPelanggan][$idUtang]['setoran'][] = [
                            'tanggal_bayar' => $row['tanggal_bayar'],
                            'jumlah_bayar' => $row['jumlah_bayar'],
                            'metode_bayar' => $row['metode_bayar'],
                            'catatan' => $row['catatan_setoran'],
                        ];
                    }
                }
                $riwayatUtang[$idPelanggan] = array_values($riwayatUtang[$idPelanggan] ?? []);
            }

            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml(view('pemilik/pelanggan/laporan_pdf', [
                'pelanggan' => $pelanggan,
                'riwayatTransaksi' => $riwayatTransaksi,
                'riwayatUtang' => $riwayatUtang,
                'tanggalCetak' => date('d/m/Y H:i'),
            ]));
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            $dompdf->stream('Laporan_Data_Pelanggan_' . date('Ymd_His') . '.pdf', ['Attachment' => true]);
            exit;
        } catch (Throwable $e) {
            log_message('error', 'Ekspor PDF pelanggan: ' . $e->getMessage());
            return redirect()->to(site_url('pemilik/pelanggan'))
                ->with('error', 'Gagal membuat PDF data pelanggan: ' . $e->getMessage());
        }
    }

}
