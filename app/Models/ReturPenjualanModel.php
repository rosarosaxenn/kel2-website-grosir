<?php

namespace App\Models;

use CodeIgniter\Model;

class ReturPenjualanModel extends Model
{
    protected $table = 'retur_penjualan';
    protected $primaryKey = 'id_retur';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getTokoById(int $idToko): ?array
    {
        return $this->db->table('toko')->where('id_toko', $idToko)->get()->getRowArray() ?: null;
    }

    public function getTokoAktif(): ?array
    {
        return $this->db->table('toko')->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')->get()->getRowArray() ?: null;
    }

    public function getBarangAktif(): array
    {
        return $this->db->table('barang b')
            ->select('b.id_barang, b.kode_barang, b.nama_barang, b.harga_jual, b.harga_beli, s.nama_satuan, s.singkatan')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('b.status_aktif', true)
            ->orderBy('b.nama_barang', 'ASC')
            ->get()->getResultArray();
    }

    public function getPelangganAktif(): array
    {
        return $this->db->table('pelanggan')
            ->select('id_pelanggan, nama_pelanggan')
            ->where('status_aktif', true)
            ->orderBy('nama_pelanggan', 'ASC')->get()->getResultArray();
    }

    public function getSupplierAktif(): array
    {
        return $this->db->table('supplier')
            ->select('id_supplier, nama_supplier')
            ->where('status_aktif', true)
            ->orderBy('nama_supplier', 'ASC')->get()->getResultArray();
    }

    public function getStrukPelanggan(int $idPelanggan, int $idToko): array
    {
        return $this->db->table('penjualan')
            ->select('id_penjualan, no_nota, tanggal_penjualan, total_belanja')
            ->where('id_pelanggan', $idPelanggan)->where('id_toko', $idToko)
            ->orderBy('tanggal_penjualan', 'DESC')->get()->getResultArray();
    }

    public function getDetailStrukPelanggan(int $idPenjualan, int $idPelanggan, int $idToko): ?array
    {
        $header = $this->db->table('penjualan')
            ->select('id_penjualan, no_nota, tanggal_penjualan, total_belanja, id_pelanggan, id_toko')
            ->where('id_penjualan', $idPenjualan)->where('id_pelanggan', $idPelanggan)
            ->where('id_toko', $idToko)->get()->getRowArray();

        if (!$header) return null;

        $header['items'] = $this->db->table('detail_penjualan d')
            ->select('d.id_barang, d.jumlah, d.harga_satuan, d.subtotal, b.kode_barang, b.nama_barang, s.nama_satuan, s.singkatan')
            ->join('barang b', 'b.id_barang = d.id_barang')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('d.id_penjualan', $idPenjualan)
            ->orderBy('b.nama_barang', 'ASC')->get()->getResultArray();

        return $header;
    }

    public function getNotaSupplier(int $idSupplier, int $idToko): array
    {
        return $this->db->table('pembelian')
            ->select('id_pembelian, no_faktur, kode_pembelian, tanggal_pembelian, total_pembelian')
            ->where('id_supplier', $idSupplier)->where('id_toko', $idToko)
            ->orderBy('tanggal_pembelian', 'DESC')->get()->getResultArray();
    }

    public function getDetailNotaSupplier(int $idPembelian, int $idSupplier, int $idToko): ?array
    {
        $header = $this->db->table('pembelian')
            ->select('id_pembelian, id_supplier, id_toko, no_faktur, kode_pembelian, tanggal_pembelian, total_pembelian')
            ->where('id_pembelian', $idPembelian)->where('id_supplier', $idSupplier)
            ->where('id_toko', $idToko)->get()->getRowArray();

        if (!$header) return null;

        $header['items'] = $this->db->table('detail_pembelian d')
            ->select('d.id_barang, d.jumlah, d.harga_beli, d.subtotal, d.lokasi_simpan, b.kode_barang, b.nama_barang, s.nama_satuan, s.singkatan')
            ->join('barang b', 'b.id_barang = d.id_barang')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('d.id_pembelian', $idPembelian)
            ->orderBy('b.nama_barang', 'ASC')->get()->getResultArray();

        return $header;
    }

    public function getDaftarRetur(int $idToko, array $filter = []): array
    {
        $sql = "
            SELECT *
            FROM (
                SELECT
                    r.id_retur::text AS id_retur,
                    r.kode_retur,
                    'Retur Pelanggan'::text AS jenis_retur,
                    COALESCE(p.nama_pelanggan, 'Pelanggan') AS pihak_terkait,
                    COALESCE(j.no_nota, '-') AS nomor_transaksi,
                    r.tanggal_retur,
                    r.alasan AS alasan_retur,
                    r.total_retur AS nilai_retur,
                    r.status_retur,
                    r.keputusan_owner,
                    r.catatan_owner,
                    COALESCE(x.nama_barang, '-') AS nama_barang,
                    COALESCE(x.jumlah, 0) AS jumlah,
                    COALESCE(x.satuan, '') AS satuan,
                    COALESCE(x.kode_barang, '-') AS kode_barang,
                    COALESCE(x.lokasi, r.lokasi, '-') AS lokasi,
                    COALESCE(x.kondisi_barang, r.kondisi_barang, '-') AS kondisi_barang,
                    COALESCE(pg.nama_lengkap, '-') AS nama_lengkap
                FROM retur_penjualan r
                LEFT JOIN pelanggan p ON p.id_pelanggan = r.id_pelanggan
                LEFT JOIN penjualan j ON j.id_penjualan = r.id_penjualan
                LEFT JOIN pengguna pg ON pg.id_pengguna = r.id_pengguna
                LEFT JOIN LATERAL (
                    SELECT
                        STRING_AGG(b.nama_barang, ', ' ORDER BY b.nama_barang) AS nama_barang,
                        SUM(d.jumlah) AS jumlah,
                        MAX(s.singkatan) AS satuan,
                        STRING_AGG(b.kode_barang, ', ' ORDER BY b.kode_barang) AS kode_barang,
                        NULL::text AS lokasi,
                        NULL::text AS kondisi_barang
                    FROM detail_retur d
                    LEFT JOIN barang b ON b.id_barang = d.id_barang
                    LEFT JOIN satuan s ON s.id_satuan = b.id_satuan
                    WHERE d.id_retur = r.id_retur
                ) x ON TRUE
                WHERE r.id_toko = ?
                UNION ALL
                SELECT
                    rp.id_retur_pembelian::text AS id_retur,
                    rp.kode_retur,
                    'Retur Supplier'::text AS jenis_retur,
                    COALESCE(sp.nama_supplier, 'Supplier') AS pihak_terkait,
                    COALESCE(pb.no_faktur, rp.id_pembelian::text, '-') AS nomor_transaksi,
                    rp.tanggal_retur,
                    rp.alasan AS alasan_retur,
                    rp.total_retur AS nilai_retur,
                    rp.status_retur,
                    rp.keputusan_owner,
                    rp.catatan_owner,
                    COALESCE(x.nama_barang, '-') AS nama_barang,
                    COALESCE(x.jumlah, 0) AS jumlah,
                    COALESCE(x.satuan, '') AS satuan,
                    COALESCE(x.kode_barang, '-') AS kode_barang,
                    COALESCE(x.lokasi, rp.lokasi, '-') AS lokasi,
                    COALESCE(x.kondisi_barang, rp.kondisi_barang, '-') AS kondisi_barang,
                    COALESCE(pg.nama_lengkap, '-') AS nama_lengkap
                FROM retur_pembelian rp
                LEFT JOIN supplier sp ON sp.id_supplier = rp.id_supplier
                LEFT JOIN pembelian pb ON pb.id_pembelian = rp.id_pembelian
                LEFT JOIN pengguna pg ON pg.id_pengguna = rp.id_pengguna
                LEFT JOIN LATERAL (
                    SELECT
                        STRING_AGG(b.nama_barang, ', ' ORDER BY b.nama_barang) AS nama_barang,
                        SUM(d.jumlah) AS jumlah,
                        MAX(s.singkatan) AS satuan,
                        STRING_AGG(b.kode_barang, ', ' ORDER BY b.kode_barang) AS kode_barang,
                        NULL::text AS lokasi,
                        NULL::text AS kondisi_barang
                    FROM detail_retur_pembelian d
                    LEFT JOIN barang b ON b.id_barang = d.id_barang
                    LEFT JOIN satuan s ON s.id_satuan = b.id_satuan
                    WHERE d.id_retur_pembelian = rp.id_retur_pembelian
                ) x ON TRUE
                WHERE rp.id_toko = ?
            ) data_retur
            WHERE 1 = 1
        ";

        $params = [$idToko, $idToko];

        if (!empty($filter['status'])) {
            $sql .= " AND status_retur = ?";
            $params[] = $filter['status'];
        }
        if (!empty($filter['jenis'])) {
            $sql .= " AND jenis_retur = ?";
            $params[] = $filter['jenis'];
        }
        if (!empty($filter['keyword'])) {
            $sql .= " AND (kode_retur ILIKE ? OR nomor_transaksi ILIKE ? OR pihak_terkait ILIKE ? OR nama_barang ILIKE ? OR alasan_retur ILIKE ?)";
            $like = '%' . trim((string) $filter['keyword']) . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($filter['tanggal'])) {
            $sql .= " AND DATE(tanggal_retur) = ?";
            $params[] = $filter['tanggal'];
        }

        $sql .= " ORDER BY tanggal_retur DESC";
        return $this->db->query($sql, $params)->getResultArray();
    }

    public function getDetailRetur(string $jenis, int $idRetur, int $idToko): ?array
    {
        if ($jenis === 'Retur Supplier') {
            $header = $this->db->table('retur_pembelian rp')
                ->select("rp.*, sp.nama_supplier AS pihak_terkait, pb.no_faktur AS nomor_transaksi, pg.nama_lengkap")
                ->join('supplier sp', 'sp.id_supplier = rp.id_supplier', 'left')
                ->join('pembelian pb', 'pb.id_pembelian = rp.id_pembelian', 'left')
                ->join('pengguna pg', 'pg.id_pengguna = rp.id_pengguna', 'left')
                ->where('rp.id_retur_pembelian', $idRetur)->where('rp.id_toko', $idToko)
                ->get()->getRowArray();

            if (!$header) return null;
            $header['id_retur'] = $header['id_retur_pembelian'];
            $header['jenis_retur'] = 'Retur Supplier';
            $header['items'] = $this->db->table('detail_retur_pembelian d')
                ->select('d.*, b.kode_barang, b.nama_barang, s.singkatan AS satuan')
                ->join('barang b', 'b.id_barang = d.id_barang', 'left')
                ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
                ->where('d.id_retur_pembelian', $idRetur)->get()->getResultArray();

            $header['penyelesaian_supplier'] = $this->db->table('penyelesaian_retur_supplier')
                ->where('id_retur_pembelian', $idRetur)
                ->get()->getRowArray();
        } else {
            $header = $this->db->table('retur_penjualan r')
                ->select("r.*, p.nama_pelanggan AS pihak_terkait, j.no_nota AS nomor_transaksi, pg.nama_lengkap")
                ->join('pelanggan p', 'p.id_pelanggan = r.id_pelanggan', 'left')
                ->join('penjualan j', 'j.id_penjualan = r.id_penjualan', 'left')
                ->join('pengguna pg', 'pg.id_pengguna = r.id_pengguna', 'left')
                ->where('r.id_retur', $idRetur)->where('r.id_toko', $idToko)
                ->get()->getRowArray();

            if (!$header) return null;
            $header['jenis_retur'] = 'Retur Pelanggan';
            $header['items'] = $this->db->table('detail_retur d')
                ->select('d.*, b.kode_barang, b.nama_barang, s.singkatan AS satuan')
                ->join('barang b', 'b.id_barang = d.id_barang', 'left')
                ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
                ->where('d.id_retur', $idRetur)->get()->getResultArray();

            $header['pengembalian_tunai'] = $this->db->table('pengembalian_dana_retur')
                ->where('id_retur', $idRetur)
                ->get()->getRowArray();
        }

        $first = $header['items'][0] ?? [];
        $header['nama_barang'] = $first['nama_barang'] ?? '-';
        $header['kode_barang'] = $first['kode_barang'] ?? '-';
        $header['jumlah'] = $first['jumlah'] ?? 0;
        $header['satuan'] = $first['satuan'] ?? '';
        $header['nilai_retur'] = $header['total_retur'] ?? 0;
        $header['alasan_retur'] = $header['alasan'] ?? '';
        return $header;
    }

    public function getRingkasan(int $idToko): array
    {
        $rows = $this->getDaftarRetur($idToko);
        $summary = [
            'total' => count($rows),
            'menunggu' => 0,
            'disetujui' => 0,
            'ditolak' => 0,
            'selesai' => 0,
            'nilai_total' => 0,
            'nilai_disetujui' => 0,
            'nilai_ditolak' => 0,
            'nilai_menunggu' => 0,
        ];

        foreach ($rows as $row) {
            $nilai = (float) ($row['nilai_retur'] ?? 0);
            $status = trim((string) ($row['status_retur'] ?? ''));

            $summary['nilai_total'] += $nilai;

            if ($status === 'Menunggu Pemeriksaan') {
                $summary['menunggu']++;
                $summary['nilai_menunggu'] += $nilai;
            } elseif ($status === 'Ditolak') {
                $summary['ditolak']++;
                $summary['nilai_ditolak'] += $nilai;
            } elseif ($status === 'Disetujui') {
                $summary['disetujui']++;
                $summary['nilai_disetujui'] += $nilai;
            } elseif ($status === 'Selesai') {
                // Kartu "Retur Disetujui" pada halaman menampilkan gabungan
                // retur yang disetujui dan retur yang sudah selesai.
                $summary['disetujui']++;
                $summary['selesai']++;
                $summary['nilai_disetujui'] += $nilai;
            }
        }

        return $summary;
    }

    public function simpanRetur(array $data, array $item): int
    {
        // Pastikan barang benar-benar terdapat pada nota asal dan jumlahnya tidak melebihi nota.
        if ($data['jenis_retur'] === 'Retur Supplier') {
            $barisNota = $this->db->table('detail_pembelian')
                ->select('jumlah, harga_beli')
                ->where('id_pembelian', $data['id_pembelian'])
                ->where('id_barang', $item['id_barang'])
                ->get()->getRowArray();
        } else {
            $barisNota = $this->db->table('detail_penjualan')
                ->select('jumlah, harga_satuan')
                ->where('id_penjualan', $data['id_penjualan'])
                ->where('id_barang', $item['id_barang'])
                ->get()->getRowArray();
        }
        if (!$barisNota) {
            throw new \RuntimeException('Barang tidak tercatat pada nota transaksi yang dipilih.');
        }
        if ((float) $item['jumlah'] > (float) $barisNota['jumlah']) {
            throw new \RuntimeException('Jumlah retur melebihi jumlah barang pada nota asal.');
        }

        $this->db->transBegin();
        try {
            $jenis = $data['jenis_retur'];
            $kode = ($jenis === 'Retur Supplier' ? 'RTS-' : 'RTP-') . date('YmdHis');

            if ($jenis === 'Retur Supplier') {
                $this->db->table('retur_pembelian')->insert([
                    'kode_retur' => $kode,
                    'id_toko' => $data['id_toko'],
                    'id_pembelian' => $data['id_pembelian'],
                    'id_supplier' => $data['id_supplier'],
                    'tanggal_retur' => date('Y-m-d H:i:s'),
                    'alasan' => $data['alasan'],
                    'total_retur' => $data['total'],
                    'id_pengguna' => $data['id_pengguna'],
                    'status_retur' => 'Menunggu Pemeriksaan',
                    'lokasi' => $data['lokasi'],
                    'kondisi_barang' => $data['kondisi_barang'],
                ]);
                $id = (int) $this->db->insertID();
                $this->db->table('detail_retur_pembelian')->insert([
                    'id_retur_pembelian' => $id,
                    'id_barang' => $item['id_barang'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal' => $data['total'],
                    'harga_beli_saat_transaksi' => $item['harga_satuan'],
                    'kembali_ke_stok' => false,
                ]);
            } else {
                $this->db->table('retur_penjualan')->insert([
                    'kode_retur' => $kode,
                    'id_toko' => $data['id_toko'],
                    'id_penjualan' => $data['id_penjualan'],
                    'id_pelanggan' => $data['id_pelanggan'],
                    'tanggal_retur' => date('Y-m-d H:i:s'),
                    'alasan' => $data['alasan'],
                    'total_retur' => $data['total'],
                    'id_pengguna' => $data['id_pengguna'],
                    'status_retur' => 'Menunggu Pemeriksaan',
                    'lokasi' => $data['lokasi'],
                    'kondisi_barang' => $data['kondisi_barang'],
                ]);
                $id = (int) $this->db->insertID();
                $this->db->table('detail_retur')->insert([
                    'id_retur' => $id,
                    'id_barang' => $item['id_barang'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal' => $data['total'],
                    'harga_beli_saat_transaksi' => $item['harga_satuan'],
                    'kembali_ke_stok' => false,
                ]);
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan data retur.');
            }
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function simpanKeputusan(string $jenis, int $id, int $idToko, string $keputusan, string $catatan): bool
    {
        $table = $jenis === 'Retur Supplier' ? 'retur_pembelian' : 'retur_penjualan';
        $pk = $jenis === 'Retur Supplier' ? 'id_retur_pembelian' : 'id_retur';
        $status = $keputusan === 'Tolak Retur' ? 'Ditolak' : 'Disetujui';

        return $this->db->table($table)
            ->where($pk, $id)->where('id_toko', $idToko)
            ->where('status_retur', 'Menunggu Pemeriksaan')
            ->update([
                'keputusan_owner' => $keputusan,
                'catatan_owner' => $catatan,
                'status_retur' => $status,
            ]);
    }

    public function catatPengembalianTunai(
        int $idRetur,
        int $idToko,
        float $jumlah,
        int $idPengguna,
        string $catatan = ''
    ): bool {
        $this->db->transBegin();

        try {
            $retur = $this->db->query(
                'SELECT id_retur, total_retur, status_retur
                 FROM retur_penjualan
                 WHERE id_retur = ? AND id_toko = ?
                 FOR UPDATE',
                [$idRetur, $idToko]
            )->getRowArray();

            if (!$retur) {
                throw new \RuntimeException('Data retur pelanggan tidak ditemukan pada toko ini.');
            }
            if ($retur['status_retur'] !== 'Disetujui') {
                throw new \RuntimeException('Pengembalian tunai hanya dapat dilakukan setelah Owner menyetujui retur.');
            }

            $sudahAda = $this->db->table('pengembalian_dana_retur')
                ->where('id_retur', $idRetur)
                ->countAllResults();

            if ($sudahAda > 0) {
                throw new \RuntimeException('Pengembalian tunai untuk retur ini sudah pernah dicatat.');
            }

            $nilaiRetur = (float) $retur['total_retur'];
            if (abs($jumlah - $nilaiRetur) > 0.009) {
                throw new \RuntimeException(
                    'Nominal pengembalian harus sama dengan nilai retur, yaitu Rp ' .
                    number_format($nilaiRetur, 0, ',', '.') . '.'
                );
            }

            $this->db->table('pengembalian_dana_retur')->insert([
                'id_retur' => $idRetur,
                'jumlah_pengembalian' => $jumlah,
                'metode_pengembalian' => 'Tunai',
                'tanggal_pengembalian' => date('Y-m-d H:i:s'),
                'id_pengguna' => $idPengguna,
                'catatan' => $catatan !== '' ? $catatan : null,
            ]);

            $this->db->table('retur_penjualan')
                ->where('id_retur', $idRetur)
                ->where('id_toko', $idToko)
                ->where('status_retur', 'Disetujui')
                ->update(['status_retur' => 'Selesai']);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan transaksi pengembalian tunai.');
            }

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function catatPenyelesaianSupplier(
        int $idRetur,
        int $idToko,
        string $jenisPenyelesaian,
        float $jumlahDana,
        float $jumlahBarang,
        int $idPengguna,
        string $referensi = '',
        string $catatan = ''
    ): bool {
        if (!in_array($jenisPenyelesaian, ['Pengembalian Dana', 'Penggantian Barang'], true)) {
            throw new \RuntimeException('Jenis penyelesaian retur supplier tidak valid.');
        }

        $this->db->transBegin();

        try {
            $retur = $this->db->query(
                'SELECT id_retur_pembelian, total_retur, status_retur
                 FROM retur_pembelian
                 WHERE id_retur_pembelian = ? AND id_toko = ?
                 FOR UPDATE',
                [$idRetur, $idToko]
            )->getRowArray();

            if (!$retur) {
                throw new \RuntimeException('Data retur supplier tidak ditemukan pada toko ini.');
            }
            if ($retur['status_retur'] !== 'Disetujui') {
                throw new \RuntimeException('Penyelesaian hanya dapat dicatat setelah retur supplier disetujui Owner.');
            }

            $sudahAda = $this->db->table('penyelesaian_retur_supplier')
                ->where('id_retur_pembelian', $idRetur)
                ->countAllResults();
            if ($sudahAda > 0) {
                throw new \RuntimeException('Penyelesaian retur supplier ini sudah pernah dicatat.');
            }

            if ($jenisPenyelesaian === 'Pengembalian Dana') {
                if ($jumlahDana <= 0 || abs($jumlahDana - (float) $retur['total_retur']) > 0.009) {
                    throw new \RuntimeException(
                        'Nominal pengembalian dana harus sama dengan nilai retur sebesar Rp ' .
                        number_format((float) $retur['total_retur'], 0, ',', '.') . '.'
                    );
                }
                $jumlahBarang = 0;
            } else {
                if ($jumlahBarang <= 0) {
                    throw new \RuntimeException('Isi jumlah barang pengganti yang diterima.');
                }
                $jumlahDana = 0;
            }

            $this->db->table('penyelesaian_retur_supplier')->insert([
                'id_retur_pembelian' => $idRetur,
                'jenis_penyelesaian' => $jenisPenyelesaian,
                'jumlah_dana' => $jumlahDana,
                'jumlah_barang_pengganti' => $jumlahBarang,
                'tanggal_penyelesaian' => date('Y-m-d H:i:s'),
                'id_pengguna' => $idPengguna,
                'nomor_referensi' => $referensi !== '' ? $referensi : null,
                'catatan' => $catatan !== '' ? $catatan : null,
            ]);

            $this->db->table('retur_pembelian')
                ->where('id_retur_pembelian', $idRetur)
                ->where('id_toko', $idToko)
                ->where('status_retur', 'Disetujui')
                ->update(['status_retur' => 'Selesai']);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan penyelesaian retur supplier.');
            }

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function tandaiSelesai(string $jenis, int $id, int $idToko): bool
    {
        $table = $jenis === 'Retur Supplier' ? 'retur_pembelian' : 'retur_penjualan';
        $pk = $jenis === 'Retur Supplier' ? 'id_retur_pembelian' : 'id_retur';

        return $this->db->table($table)
            ->where($pk, $id)->where('id_toko', $idToko)
            ->where('status_retur', 'Disetujui')
            ->update(['status_retur' => 'Selesai']);
    }
}
