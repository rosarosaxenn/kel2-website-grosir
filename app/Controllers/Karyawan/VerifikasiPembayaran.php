<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class VerifikasiPembayaran extends BaseController
{
    private function tokoId(): int
    {
        helper('karyawan');
        return (int) kry_toko_id();
    }

    public function index()
    {
        $tokoId = $this->tokoId();
        $status = strtolower(trim((string) $this->request->getGet('status')));
        $q = trim((string) $this->request->getGet('q'));
        $tab = strtolower(trim((string) $this->request->getGet('tab')));
        if (!in_array($tab, ['pesanan', 'utang'], true)) {
            $tab = 'pesanan';
        }

        $db = db_connect();
        $builder = $db->table('pembayaran_pesanan pp')
            ->select('pp.id_pembayaran, pp.id_pesanan, pp.jumlah_bayar, pp.status_pembayaran, pp.bukti_pembayaran, pp.created_at, pp.waktu_verifikasi, pp.alasan_penolakan, p.kode_pesanan, p.id_toko, p.status_pesanan, p.metode_pembayaran, pl.nama_pelanggan, pl.no_hp')
            ->join('pesanan p', 'p.id_pesanan = pp.id_pesanan')
            ->join('pelanggan pl', 'pl.id_pelanggan = p.id_pelanggan')
            ->where('p.id_toko', $tokoId)
            ->where("LOWER(pp.metode_bayar) = 'qris'", null, false);

        if ($status !== '' && in_array($status, ['menunggu_verifikasi', 'lunas', 'ditolak', 'kedaluwarsa'], true)) {
            $builder->where("LOWER(pp.status_pembayaran) = " . $db->escape($status), null, false);
        } elseif ($status === 'disetujui') {
            // Status ini khusus pembayaran utang, bukan pembayaran pesanan online.
            $builder->where('1 = 0', null, false);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('p.kode_pesanan', $q)
                ->orLike('pl.nama_pelanggan', $q)
                ->orLike('pl.no_hp', $q)
                ->groupEnd();
        }

        $daftar = $builder->orderBy("CASE WHEN LOWER(pp.status_pembayaran) = 'menunggu_verifikasi' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('pp.created_at', 'DESC')
            ->get()->getResultArray();

        $statistik = $db->table('pembayaran_pesanan pp')
            ->select("COUNT(*) FILTER (WHERE LOWER(pp.status_pembayaran) = 'menunggu_verifikasi') AS menunggu, COUNT(*) FILTER (WHERE LOWER(pp.status_pembayaran) = 'lunas') AS lunas, COUNT(*) FILTER (WHERE LOWER(pp.status_pembayaran) = 'ditolak') AS ditolak, COUNT(*) FILTER (WHERE LOWER(pp.status_pembayaran) = 'kedaluwarsa') AS kedaluwarsa", false)
            ->join('pesanan p', 'p.id_pesanan = pp.id_pesanan')
            ->where('p.id_toko', $tokoId)
            ->where("LOWER(pp.metode_bayar) = 'qris'", null, false)
            ->get()->getRowArray() ?? ['menunggu' => 0, 'lunas' => 0, 'ditolak' => 0, 'kedaluwarsa' => 0];

        // Pembayaran QRIS utang ditampilkan bersama pembayaran pesanan pada halaman yang sama.
        $daftarUtang = $this->daftarPengajuanUtang($status, $q);
        $statistikUtang = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];
        foreach ($daftarUtang as $itemUtang) {
            $kunciStatus = strtolower((string) ($itemUtang['status_verifikasi'] ?? ''));
            if (isset($statistikUtang[$kunciStatus])) $statistikUtang[$kunciStatus]++;
        }

        return view('karyawan/verifikasi-pembayaran/index', [
            'title' => 'Verifikasi Pembayaran QRIS',
            'aktif' => 'verifikasi-pembayaran',
            'daftar' => $daftar,
            'statistik' => $statistik,
            'statusFilter' => $status,
            'q' => $q,
            'tabAktif' => $tab,
            'daftarUtang' => $daftarUtang,
            'statistikUtang' => $statistikUtang,
        ]);
    }

    /** Menampilkan bukti QRIS pesanan melalui endpoint terlindungi dan dibatasi berdasarkan toko. */
    public function bukti(int $id)
    {
        $row = db_connect()->table('pembayaran_pesanan pp')
            ->select('pp.bukti_pembayaran, pp.metode_bayar, p.id_toko')
            ->join('pesanan p', 'p.id_pesanan = pp.id_pesanan')
            ->where('pp.id_pembayaran', $id)
            ->where('p.id_toko', $this->tokoId())
            ->get()->getRowArray();

        if (!$row || strtolower((string) $row['metode_bayar']) !== 'qris' || empty($row['bukti_pembayaran'])) {
            throw PageNotFoundException::forPageNotFound('Bukti pembayaran tidak ditemukan.');
        }

        $nama = basename(str_replace('\\', '/', (string) $row['bukti_pembayaran']));
        $path = WRITEPATH . 'uploads/bukti_pembayaran/' . $nama;
        if (!is_file($path)) {
            throw PageNotFoundException::forPageNotFound('File bukti pembayaran tidak tersedia.');
        }

        $mime = mime_content_type($path) ?: 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $nama . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }

    public function setujui(int $id)
    {
        return $this->prosesKeputusan($id, 'lunas');
    }

    public function tolak(int $id)
    {
        $alasan = trim((string) $this->request->getPost('alasan_penolakan'));
        if ($alasan === '') {
            return redirect()->back()->with('error', 'Alasan penolakan wajib diisi.');
        }
        if (mb_strlen($alasan) > 255) {
            return redirect()->back()->with('error', 'Alasan penolakan maksimal 255 karakter.');
        }
        return $this->prosesKeputusan($id, 'ditolak', $alasan);
    }

    private function prosesKeputusan(int $id, string $keputusan, ?string $alasan = null)
    {
        $db = db_connect();
        $tokoId = $this->tokoId();
        $idPengguna = (int) session('id_pengguna');

        try {
            $db->transBegin();
            $row = $db->query(
                'SELECT pp.id_pembayaran, pp.id_pesanan, pp.status_pembayaran, pp.metode_bayar, p.id_toko
                 FROM pembayaran_pesanan pp
                 JOIN pesanan p ON p.id_pesanan = pp.id_pesanan
                 WHERE pp.id_pembayaran = ? AND p.id_toko = ? FOR UPDATE OF pp, p',
                [$id, $tokoId]
            )->getRowArray();

            if (!$row || strtolower((string) $row['metode_bayar']) !== 'qris') {
                throw new \DomainException('Pembayaran tidak ditemukan pada toko tempat Anda bertugas.');
            }
            if (strtolower((string) $row['status_pembayaran']) !== 'menunggu_verifikasi') {
                throw new \DomainException('Pembayaran ini sudah diproses atau tidak menunggu verifikasi.');
            }

            $waktu = date('Y-m-d H:i:s');
            $update = [
                'status_pembayaran' => $keputusan,
                'id_pengguna' => $idPengguna,
                'waktu_verifikasi' => $waktu,
                'alasan_penolakan' => $keputusan === 'ditolak' ? $alasan : null,
            ];
            if ($keputusan === 'lunas') {
                $update['waktu_bayar'] = $waktu;
            }

            $db->table('pembayaran_pesanan')->where('id_pembayaran', $id)->update($update);
            $db->table('pesanan')->where('id_pesanan', (int) $row['id_pesanan'])->where('id_toko', $tokoId)
                ->update(['status_pembayaran' => $keputusan === 'lunas' ? 'Lunas' : 'Ditolak', 'updated_at' => $waktu]);

            if ($keputusan === 'lunas') {
                $db->table('pesanan')
                    ->where('id_pesanan', (int) $row['id_pesanan'])
                    ->where('id_toko', $tokoId)
                    ->where('status_pesanan', 'Menunggu Pembayaran')
                    ->update(['status_pesanan' => 'Menunggu Konfirmasi', 'updated_at' => $waktu]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database gagal menyimpan keputusan verifikasi.');
            }
            $db->transCommit();
        } catch (\DomainException $e) {
            $db->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Verifikasi QRIS pesanan gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Keputusan pembayaran gagal disimpan. Periksa log aplikasi.');
        }

        $pesan = $keputusan === 'lunas'
            ? 'Pembayaran berhasil diverifikasi. Pesanan dapat diproses.'
            : 'Pembayaran ditolak. Alasan penolakan telah disimpan.';
        return redirect()->to(site_url('karyawan/verifikasi-pembayaran'))->with('sukses', $pesan);
    }

    // ==========================================================
    // VERIFIKASI QRIS UTANG PELANGGAN
    // Data pengajuan tetap berada di tabel pembayaran_utang.
    // ==========================================================

    private function daftarPengajuanUtang(string $status = '', string $q = ''): array
    {
        $db = db_connect();
        $builder = $db->table('pembayaran_utang pu')
            ->select("pu.kode_bukti, MIN(pu.tanggal_bayar) AS tanggal_bayar,
                SUM(pu.jumlah_bayar) AS jumlah_bayar, MAX(pu.status_verifikasi) AS status_verifikasi,
                MAX(pu.bukti_pembayaran) AS bukti_pembayaran, MAX(pu.catatan) AS catatan,
                MAX(pu.alasan_penolakan) AS alasan_penolakan,
                MAX(pl.nama_pelanggan) AS nama_pelanggan, MAX(pl.no_hp) AS no_hp,
                MAX(pg.nama_lengkap) AS pengaju, MAX(v.nama_lengkap) AS verifikator")
            ->join('utang u', 'u.id_utang = pu.id_utang')
            ->join('pelanggan pl', 'pl.id_pelanggan = u.id_pelanggan')
            ->join('pengguna pg', 'pg.id_pengguna = pu.id_pengguna', 'left')
            ->join('pengguna v', 'v.id_pengguna = pu.id_verifikator', 'left')
            ->where('u.id_toko', $this->tokoId())
            ->where('pu.metode_bayar', 'QRIS')
            ->whereIn('pu.status_verifikasi', ['menunggu_verifikasi', 'disetujui', 'ditolak']);

        if ($status !== '' && in_array($status, ['menunggu_verifikasi', 'disetujui', 'ditolak'], true)) {
            $builder->where('pu.status_verifikasi', $status);
        }
        if ($q !== '') {
            $builder->groupStart()->like('pu.kode_bukti', $q)
                ->orLike('pl.nama_pelanggan', $q)->orLike('pl.no_hp', $q)->groupEnd();
        }

        return $builder->groupBy('pu.kode_bukti')
            ->orderBy("CASE WHEN MAX(pu.status_verifikasi) = 'menunggu_verifikasi' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('MIN(pu.tanggal_bayar)', 'DESC')
            ->get()->getResultArray();
    }

    public function buktiUtang(string $kode)
    {
        $row = db_connect()->table('pembayaran_utang pu')
            ->select('pu.bukti_pembayaran')
            ->join('utang u', 'u.id_utang = pu.id_utang')
            ->where('u.id_toko', $this->tokoId())
            ->where('pu.kode_bukti', $kode)
            ->where('pu.metode_bayar', 'QRIS')
            ->get()->getRowArray();

        if (!$row || empty($row['bukti_pembayaran'])) {
            throw PageNotFoundException::forPageNotFound('Bukti QRIS utang tidak ditemukan.');
        }

        $nama = basename(str_replace('\\', '/', (string) $row['bukti_pembayaran']));
        $path = WRITEPATH . 'uploads/bukti_utang_qris/' . $nama;
        if (!is_file($path)) {
            throw PageNotFoundException::forPageNotFound('File bukti QRIS utang tidak tersedia.');
        }

        return $this->response
            ->setHeader('Content-Type', mime_content_type($path) ?: 'application/octet-stream')
            ->setHeader('Content-Disposition', 'inline; filename="' . $nama . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }

    public function setujuiUtang(string $kode)
    {
        return $this->keputusanUtang($kode, 'disetujui', null);
    }

    public function tolakUtang(string $kode)
    {
        $alasan = trim((string) $this->request->getPost('alasan_penolakan'));
        if ($alasan === '' || mb_strlen($alasan) > 255) {
            return redirect()->back()->with('error', 'Alasan penolakan wajib diisi dan maksimal 255 karakter.');
        }
        return $this->keputusanUtang($kode, 'ditolak', $alasan);
    }

    private function keputusanUtang(string $kode, string $status, ?string $alasan)
    {
        $db = db_connect();
        $toko = $this->tokoId();
        $verifikator = (int) session('id_pengguna');

        try {
            $db->transBegin();
            $rows = $db->query(
                "SELECT pu.*, u.sisa_utang, u.total_dibayar, u.id_toko
                 FROM pembayaran_utang pu
                 JOIN utang u ON u.id_utang = pu.id_utang
                 WHERE pu.kode_bukti = ? AND pu.metode_bayar = 'QRIS' AND u.id_toko = ?
                 ORDER BY pu.id_pembayaran FOR UPDATE OF pu, u",
                [$kode, $toko]
            )->getResultArray();

            if (!$rows) {
                throw new \DomainException('Pengajuan QRIS utang tidak ditemukan.');
            }
            foreach ($rows as $r) {
                if (($r['status_verifikasi'] ?? '') !== 'menunggu_verifikasi') {
                    throw new \DomainException('Pengajuan ini sudah pernah diproses.');
                }
            }

            if ($status === 'disetujui') {
                foreach ($rows as $r) {
                    $utangTerkini = $db->query('SELECT sisa_utang, total_dibayar FROM utang WHERE id_utang = ? FOR UPDATE', [(int) $r['id_utang']])->getRowArray();
                    if (!$utangTerkini) throw new \DomainException('Data utang tidak ditemukan saat verifikasi.');
                    $jumlah = (float) $r['jumlah_bayar'];
                    $sisa = (float) $utangTerkini['sisa_utang'];
                    if ($jumlah > $sisa + 0.001) {
                        throw new \DomainException('Sisa utang telah berubah dan tidak cukup untuk menyetujui pengajuan ini. Periksa transaksi terkait.');
                    }

                    $sisaBaru = max(0, round($sisa - $jumlah, 2));
                    $totalBaru = round((float) $utangTerkini['total_dibayar'] + $jumlah, 2);
                    $db->table('utang')->where('id_utang', (int) $r['id_utang'])->update([
                        'total_dibayar' => $totalBaru,
                        'sisa_utang' => $sisaBaru,
                        'status_utang' => $sisaBaru <= 0.001 ? 'Lunas' : 'Belum Lunas',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                    if ($sisaBaru <= 0.001 && $db->tableExists('reminder_utang')) {
                        $db->table('reminder_utang')->where('id_utang', (int) $r['id_utang'])
                            ->where('status_kirim', 'Menunggu')->update([
                                'status_kirim' => 'Dibatalkan',
                                'pesan_error' => 'Utang telah dilunasi.',
                            ]);
                    }
                }
            }

            $db->table('pembayaran_utang')->where('kode_bukti', $kode)->where('metode_bayar', 'QRIS')->update([
                'status_verifikasi' => $status,
                'id_verifikator' => $verifikator,
                'waktu_verifikasi' => date('Y-m-d H:i:s'),
                'alasan_penolakan' => $status === 'ditolak' ? $alasan : null,
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan keputusan verifikasi.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            if ($e instanceof \DomainException) {
                return redirect()->back()->with('error', $e->getMessage());
            }
            log_message('error', 'Verifikasi QRIS utang gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Keputusan verifikasi gagal disimpan. Periksa log aplikasi.');
        }

        return redirect()->to(site_url('karyawan/verifikasi-pembayaran?tab=utang'))
            ->with('sukses', $status === 'disetujui'
                ? 'Pembayaran QRIS utang disetujui dan saldo utang diperbarui.'
                : 'Pengajuan QRIS ditolak. Saldo utang tidak berubah.');
    }
}
