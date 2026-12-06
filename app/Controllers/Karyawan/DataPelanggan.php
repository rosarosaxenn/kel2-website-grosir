<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class DataPelanggan extends BaseController
{
    private const PER_HALAMAN = 5;

    private function db()
    {
        return db_connect();
    }

    private static function ya($nilai): bool
    {
        return in_array($nilai, [true, 't', '1', 1, 'true'], true);
    }

    /**
     * Klasifikasi pada tampilan berasal dari kolom jenis_usaha.
     * warung = B2B, rumah_tangga = pelanggan eceran.
     */
    private function kategori(): array
    {
        return [
            'B2B'    => 'Warung Mitra B2B',
            'eceran' => 'Pelanggan Eceran',
        ];
    }

    private function jenisUsaha(string $kategori): string
    {
        return $kategori === 'B2B' ? 'warung' : 'rumah_tangga';
    }

    private function bolehCatatUtang(): bool
    {
        $row = $this->db()->table('pengguna')
            ->select('izin_catat_utang')
            ->where('id_pengguna', (int) session('id_pengguna'))
            ->get()
            ->getRowArray();

        return self::ya($row['izin_catat_utang'] ?? false);
    }

    private function kodeBaru(): string
    {
        $db = $this->db();

        // Format: PLG + tanggal YYMMDD + 4 karakter heksadesimal acak.
        // Periksa ke database agar kode yang dihasilkan tidak sudah digunakan.
        do {
            $kode = 'PLG' . date('ymd') . strtoupper(bin2hex(random_bytes(2)));

            $ada = $db->table('pelanggan')
                ->where('kode_pelanggan', $kode)
                ->countAllResults() > 0;
        } while ($ada);

        return $kode;
    }

    /**
     * Statistik pelanggan dihitung dari tabel pelanggan, penjualan, dan utang.
     * Data transaksi dibatasi pada toko karyawan yang sedang login.
     */
    public function index()
    {
        helper('karyawan');

        $db = $this->db();
        $idToko = (int) kry_toko_id();

        $tab  = (string) ($this->request->getGet('tab') ?? 'semua');
        $q    = trim((string) ($this->request->getGet('q') ?? ''));
        $kls  = (string) ($this->request->getGet('klasifikasi') ?? '');
        $st   = (string) ($this->request->getGet('status') ?? '');
        $urut = (string) ($this->request->getGet('urut') ?? 'terbaru');
        $hal  = max(1, (int) ($this->request->getGet('hal') ?? 1));

        $tabValid = ['semua', 'b2b', 'eceran', 'utang', 'nonaktif'];
        if (! in_array($tab, $tabValid, true)) {
            $tab = 'semua';
        }

        if (! in_array($kls, ['', 'B2B', 'eceran'], true)) {
            $kls = '';
        }

        if (! in_array($st, ['', 'aktif', 'nonaktif'], true)) {
            $st = '';
        }

        if (! in_array($urut, ['terbaru', 'nama', 'utang', 'transaksi'], true)) {
            $urut = 'terbaru';
        }

        // Statistik utama. Pelanggan disimpan secara global, sedangkan
        // transaksi dan utang dihitung berdasarkan toko karyawan aktif.
        $statRow = $db->query(
            "SELECT
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE p.status_aktif = TRUE) AS aktif,
                COUNT(*) FILTER (WHERE p.status_aktif = FALSE) AS nonaktif,
                COUNT(*) FILTER (WHERE p.jenis_usaha = 'warung') AS b2b,
                COUNT(*) FILTER (WHERE p.jenis_usaha <> 'warung' OR p.jenis_usaha IS NULL) AS eceran,
                COUNT(DISTINCT u.id_pelanggan) FILTER (WHERE u.sisa_utang > 0 AND u.id_toko = ?) AS utang_n,
                COALESCE(SUM(u.sisa_utang) FILTER (WHERE u.sisa_utang > 0 AND u.id_toko = ?), 0) AS utang_sisa,
                COUNT(*) FILTER (
                    WHERE p.created_at >= date_trunc('month', CURRENT_DATE)
                ) AS baru_bulan,
                COUNT(*) FILTER (
                    WHERE p.created_at >= CURRENT_DATE - INTERVAL '6 days'
                ) AS baru_minggu
             FROM pelanggan p
             LEFT JOIN (
                SELECT id_pelanggan, id_toko, sisa_utang
                FROM utang
                WHERE sisa_utang > 0
             ) u ON u.id_pelanggan = p.id_pelanggan AND u.id_toko = ?",
            [$idToko, $idToko, $idToko]
        )->getRowArray() ?? [];

        // Hindari penggandaan hitungan total karena relasi utang.
        $jumlahPelanggan = (int) ($db->query(
            'SELECT COUNT(*) AS n FROM pelanggan'
        )->getRowArray()['n'] ?? 0);

        $stat = [
            'total'       => $jumlahPelanggan,
            'aktif'       => (int) ($db->query("SELECT COUNT(*) AS n FROM pelanggan WHERE status_aktif = TRUE")->getRowArray()['n'] ?? 0),
            'nonaktif'    => (int) ($db->query("SELECT COUNT(*) AS n FROM pelanggan WHERE status_aktif = FALSE")->getRowArray()['n'] ?? 0),
            'b2b'         => (int) ($db->query("SELECT COUNT(*) AS n FROM pelanggan WHERE jenis_usaha = 'warung'")->getRowArray()['n'] ?? 0),
            'eceran'      => (int) ($db->query("SELECT COUNT(*) AS n FROM pelanggan WHERE jenis_usaha <> 'warung' OR jenis_usaha IS NULL")->getRowArray()['n'] ?? 0),
            'utang_n'     => (int) ($statRow['utang_n'] ?? 0),
            'utang_sisa'  => (float) ($statRow['utang_sisa'] ?? 0),
            'baru_bulan'  => (int) ($statRow['baru_bulan'] ?? 0),
            'baru_minggu' => (int) ($statRow['baru_minggu'] ?? 0),
        ];

        // Subquery ringkasan transaksi dan utang per pelanggan.
        $sqlDasar = "
            SELECT
                p.id_pelanggan,
                p.kode_pelanggan,
                p.nama_pelanggan,
                p.nama_toko AS nama_usaha,
                p.no_hp,
                p.email,
                p.alamat,
                p.batas_utang,
                p.status_aktif,
                p.created_at,
                p.jenis_usaha,
                CASE
                    WHEN p.jenis_usaha = 'warung' THEN 'B2B'
                    ELSE 'eceran'
                END AS kategori,
                p.tipe_pelanggan,
                p.catatan AS catatan_kasir,
                COALESCE(tr.jml_trx, 0) AS jml_trx,
                COALESCE(tr.total_belanja, 0) AS total_belanja,
                COALESCE(ut.sisa_utang, 0) AS sisa_utang,
                ut.tempo
            FROM pelanggan p
            LEFT JOIN (
                SELECT
                    id_pelanggan,
                    COUNT(*) AS jml_trx,
                    SUM(total_belanja) AS total_belanja
                FROM penjualan
                WHERE id_toko = ?
                  AND id_pelanggan IS NOT NULL
                  AND status_penjualan = 'Selesai'
                GROUP BY id_pelanggan
            ) tr ON tr.id_pelanggan = p.id_pelanggan
            LEFT JOIN (
                SELECT
                    id_pelanggan,
                    SUM(sisa_utang) AS sisa_utang,
                    MIN(jatuh_tempo) FILTER (WHERE sisa_utang > 0) AS tempo
                FROM utang
                WHERE id_toko = ?
                GROUP BY id_pelanggan
            ) ut ON ut.id_pelanggan = p.id_pelanggan
            WHERE 1 = 1
        ";

        $params = [$idToko, $idToko];

        if ($q !== '') {
            $sqlDasar .= " AND (
                p.nama_pelanggan ILIKE ?
                OR COALESCE(p.nama_toko, '') ILIKE ?
                OR COALESCE(p.kode_pelanggan, '') ILIKE ?
                OR COALESCE(p.no_hp, '') ILIKE ?
                OR COALESCE(p.email, '') ILIKE ?
            )";
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        if ($kls !== '') {
            $sqlDasar .= $kls === 'B2B'
                ? " AND p.jenis_usaha = 'warung'"
                : " AND (p.jenis_usaha <> 'warung' OR p.jenis_usaha IS NULL)";
        }

        if ($st === 'aktif') {
            $sqlDasar .= ' AND p.status_aktif = TRUE';
        } elseif ($st === 'nonaktif') {
            $sqlDasar .= ' AND p.status_aktif = FALSE';
        }

        if ($tab === 'b2b') {
            $sqlDasar .= " AND p.jenis_usaha = 'warung'";
        } elseif ($tab === 'eceran') {
            $sqlDasar .= " AND (p.jenis_usaha <> 'warung' OR p.jenis_usaha IS NULL)";
        } elseif ($tab === 'utang') {
            $sqlDasar .= ' AND COALESCE(ut.sisa_utang, 0) > 0';
        } elseif ($tab === 'nonaktif') {
            $sqlDasar .= ' AND p.status_aktif = FALSE';
        }

        $sqlHitung = 'SELECT COUNT(*) AS n FROM (' . $sqlDasar . ') AS data_pelanggan';
        $total = (int) ($db->query($sqlHitung, $params)->getRowArray()['n'] ?? 0);
        $halaman = max(1, (int) ceil($total / self::PER_HALAMAN));
        $hal = min($hal, $halaman);
        $offset = ($hal - 1) * self::PER_HALAMAN;

        $order = match ($urut) {
            'nama'       => 'p.nama_pelanggan ASC',
            'utang'      => 'sisa_utang DESC, p.nama_pelanggan ASC',
            'transaksi'  => 'jml_trx DESC, p.nama_pelanggan ASC',
            default      => 'p.created_at DESC, p.id_pelanggan DESC',
        };

        $sqlRows = $sqlDasar . " ORDER BY {$order} LIMIT " . self::PER_HALAMAN . " OFFSET " . $offset;
        $rows = $db->query($sqlRows, $params)->getResultArray();

        // Detail pelanggan dipilih melalui parameter id.
        $detail = null;
        $idDetail = (int) ($this->request->getGet('id') ?? 0);

        if ($idDetail > 0) {
            $p = $db->query(
                "SELECT p.*,
                        p.nama_toko AS nama_usaha,
                        p.catatan AS catatan_kasir,
                        CASE WHEN p.jenis_usaha = 'warung' THEN 'B2B' ELSE 'eceran' END AS kategori
                 FROM pelanggan p
                 WHERE p.id_pelanggan = ?",
                [$idDetail]
            )->getRowArray();

            if ($p) {
                $totalTrx = $db->query(
                    "SELECT COUNT(*) AS n, COALESCE(SUM(total_belanja), 0) AS total
                     FROM penjualan
                     WHERE id_toko = ? AND id_pelanggan = ?
                       AND status_penjualan = 'Selesai'",
                    [$idToko, $idDetail]
                )->getRowArray() ?? [];

                $utangTotal = $db->query(
                    "SELECT
                        COALESCE(SUM(sisa_utang), 0) AS sisa,
                        COALESCE(SUM(total_dibayar), 0) AS dibayar,
                        COALESCE(SUM(total_utang), 0) AS total,
                        COALESCE(MIN(jatuh_tempo) FILTER (WHERE sisa_utang > 0), NULL) AS tempo
                     FROM utang
                     WHERE id_toko = ? AND id_pelanggan = ?",
                    [$idToko, $idDetail]
                )->getRowArray() ?? [];

                $riwayat = $db->query(
                    "SELECT
                        pj.id_penjualan,
                        pj.no_nota,
                        pj.tanggal_penjualan,
                        pj.total_belanja,
                        pj.metode_pembayaran,
                        COUNT(dp.id_detail_penjualan) AS jml,
                        COALESCE(STRING_AGG(DISTINCT b.nama_barang, ', '), '') AS barang
                     FROM penjualan pj
                     LEFT JOIN detail_penjualan dp ON dp.id_penjualan = pj.id_penjualan
                     LEFT JOIN barang b ON b.id_barang = dp.id_barang
                     WHERE pj.id_toko = ? AND pj.id_pelanggan = ?
                       AND pj.status_penjualan = 'Selesai'
                     GROUP BY pj.id_penjualan
                     ORDER BY pj.tanggal_penjualan DESC, pj.id_penjualan DESC
                     LIMIT 5",
                    [$idToko, $idDetail]
                )->getResultArray();

                $utangRows = $db->query(
                    "SELECT
                        u.id_utang,
                        pj.no_nota,
                        u.tanggal_utang,
                        u.jatuh_tempo,
                        u.total_utang,
                        u.total_dibayar,
                        u.sisa_utang
                     FROM utang u
                     LEFT JOIN penjualan pj ON pj.id_penjualan = u.id_penjualan
                     WHERE u.id_toko = ? AND u.id_pelanggan = ? AND u.sisa_utang > 0
                     ORDER BY u.jatuh_tempo ASC, u.id_utang DESC",
                    [$idToko, $idDetail]
                )->getResultArray();

                $terakhir = $db->query(
                    "SELECT pb.jumlah_bayar, pb.tanggal_bayar, pb.metode_bayar
                     FROM pembayaran_utang pb
                     JOIN utang u ON u.id_utang = pb.id_utang
                     WHERE u.id_toko = ? AND u.id_pelanggan = ?
                     ORDER BY pb.tanggal_bayar DESC, pb.id_pembayaran DESC
                     LIMIT 1",
                    [$idToko, $idDetail]
                )->getRowArray();

                $batas = (float) ($p['batas_utang'] ?? 0);
                $sisa  = (float) ($utangTotal['sisa'] ?? 0);

                $detail = [
                    'p'           => $p,
                    'n'           => (int) ($totalTrx['n'] ?? 0),
                    'total'       => (float) ($totalTrx['total'] ?? 0),
                    'sisa'        => $sisa,
                    'batas'       => $batas,
                    'sisa_plafon' => max(0, $batas - $sisa),
                    'terakhir'    => $terakhir,
                    'riwayat'     => $riwayat,
                    'utang'       => $utangRows,
                ];
            }
        }

        // Form edit menggunakan parameter ubah.
        $edit = null;
        $idEdit = (int) ($this->request->getGet('ubah') ?? 0);

        if ($idEdit > 0) {
            $edit = $db->table('pelanggan')
                ->where('id_pelanggan', $idEdit)
                ->get()
                ->getRowArray();

            if ($edit) {
                $edit['nama_usaha'] = $edit['nama_toko'] ?? '';
                $edit['catatan_kasir'] = $edit['catatan'] ?? '';
                $edit['kategori'] = ($edit['jenis_usaha'] ?? '') === 'warung' ? 'B2B' : 'eceran';
            }
        }

        $kodeSaran = $this->kodeBaru();

        return view('karyawan/pelanggan/index', [
            'title'       => 'Data Pelanggan',
            'aktif'       => 'pelanggan',
            'stat'        => $stat,
            'tab'         => $tab,
            'q'           => $q,
            'kls'         => $kls,
            'st'          => $st,
            'urut'        => $urut,
            'kategori'    => $this->kategori(),
            'rows'        => $rows,
            'total'       => $total,
            'hal'         => $hal,
            'halaman'     => $halaman,
            'detail'      => $detail,
            'edit'        => $edit,
            'kodeSaran'   => $kodeSaran,
            'izinUtang'   => $this->bolehCatatUtang(),
        ]);
    }

    public function simpan()
    {
        $data = $this->request->getPost();

        $aturan = [
            'nama_pelanggan' => 'required|max_length[100]',
            'no_hp'          => 'required|max_length[30]',
            'email'          => 'permit_empty|valid_email|max_length[100]',
            'kategori'       => 'required|in_list[B2B,eceran]',
            'nama_usaha'     => 'permit_empty|max_length[100]',
            'alamat'         => 'permit_empty',
            'catatan_kasir'  => 'permit_empty|max_length[255]',
            'konfirmasi'     => 'required|in_list[1]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = $this->db();

        $insert = [
            'kode_pelanggan' => $this->kodeBaru(),
            'nama_pelanggan' => trim((string) $data['nama_pelanggan']),
            'nama_toko'      => trim((string) ($data['nama_usaha'] ?? '')) ?: null,
            'no_hp'          => preg_replace('/\s+/', '', trim((string) $data['no_hp'])),
            'email'          => trim((string) ($data['email'] ?? '')) ?: null,
            'alamat'         => trim((string) ($data['alamat'] ?? '')) ?: null,
            'jenis_usaha'    => $this->jenisUsaha((string) $data['kategori']),
            'tipe_pelanggan' => 'Umum',
            'catatan'        => trim((string) ($data['catatan_kasir'] ?? '')) ?: null,
            'batas_utang'    => 0,
            'status_aktif'   => true,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        if (! $db->table('pelanggan')->insert($insert)) {
            return redirect()->back()->withInput()->with('error', 'Data pelanggan gagal disimpan.');
        }

        return redirect()->to('karyawan/pelanggan')
            ->with('success', 'Data pelanggan berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $db = $this->db();
        $pelanggan = $db->table('pelanggan')
            ->where('id_pelanggan', $id)
            ->get()
            ->getRowArray();

        if (! $pelanggan) {
            throw PageNotFoundException::forPageNotFound('Pelanggan tidak ditemukan.');
        }

        $data = $this->request->getPost();

        $aturan = [
            'nama_pelanggan' => 'required|max_length[100]',
            'no_hp'          => 'required|max_length[30]',
            'email'          => 'permit_empty|valid_email|max_length[100]',
            'kategori'       => 'required|in_list[B2B,eceran]',
            'nama_usaha'     => 'permit_empty|max_length[100]',
            'alamat'         => 'permit_empty',
            'catatan_kasir'  => 'permit_empty|max_length[255]',
            'konfirmasi'     => 'required|in_list[1]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $update = [
            'nama_pelanggan' => trim((string) $data['nama_pelanggan']),
            'nama_toko'      => trim((string) ($data['nama_usaha'] ?? '')) ?: null,
            'no_hp'          => preg_replace('/\s+/', '', trim((string) $data['no_hp'])),
            'email'          => trim((string) ($data['email'] ?? '')) ?: null,
            'alamat'         => trim((string) ($data['alamat'] ?? '')) ?: null,
            'jenis_usaha'    => $this->jenisUsaha((string) $data['kategori']),
            'catatan'        => trim((string) ($data['catatan_kasir'] ?? '')) ?: null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        $db->table('pelanggan')->where('id_pelanggan', $id)->update($update);

        return redirect()->to('karyawan/pelanggan?id=' . $id)
            ->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function status(int $id)
    {
        $db = $this->db();
        $pelanggan = $db->table('pelanggan')
            ->select('id_pelanggan, status_aktif')
            ->where('id_pelanggan', $id)
            ->get()
            ->getRowArray();

        if (! $pelanggan) {
            throw PageNotFoundException::forPageNotFound('Pelanggan tidak ditemukan.');
        }

        $baru = ! self::ya($pelanggan['status_aktif']);

        $db->table('pelanggan')
            ->where('id_pelanggan', $id)
            ->update([
                'status_aktif' => $baru,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);

        return redirect()->to('karyawan/pelanggan')
            ->with('success', $baru ? 'Pelanggan berhasil diaktifkan.' : 'Pelanggan berhasil dinonaktifkan.');
    }
}
