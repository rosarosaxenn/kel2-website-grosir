<?php

namespace App\Models;

use CodeIgniter\Model;

class BarangRusakKedaluwarsaModel extends Model
{
    protected $table = 'barang_rusak_kedaluwarsa';
    protected $primaryKey = 'id_kerusakan';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;

    protected $allowedFields = [
        'id_toko',
        'id_barang',
        'lokasi',
        'jenis',
        'jumlah',
        'tanggal_catat',
        'tindakan',
        'nilai_kerugian',
        'catatan',
        'id_pengguna',
    ];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getToko()
    {
        return $this->db->table('toko')
            ->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')
            ->get()->getRowArray();
    }

    public function getBarang($idToko = null)
    {
        $builder = $this->db->table('barang b');

        $builder->select("
        b.id_barang,
        b.kode_barang,
        b.nama_barang,
        b.harga_beli,
        b.harga_jual,
        b.id_satuan,
        s.nama_satuan,
        s.singkatan,
        (
            SELECT MIN(dp.tanggal_kedaluwarsa)
            FROM detail_pembelian dp
            JOIN pembelian p ON p.id_pembelian = dp.id_pembelian
            WHERE dp.id_barang = b.id_barang
              AND p.id_toko = " . (int) $idToko . "
              AND dp.tanggal_kedaluwarsa IS NOT NULL
        ) AS tanggal_kedaluwarsa
    ", false);

        $builder->join('satuan s', 's.id_satuan = b.id_satuan', 'left');
        $builder->where('b.status_aktif', true);
        $builder->orderBy('b.nama_barang', 'ASC');

        return $builder->get()->getResultArray();
    }

    public function getDaftarTemuan($idToko, $filter = '')
    {
        $builder = $this->db->table('barang_rusak_kedaluwarsa br');

        $builder->select("
        br.*,
        b.kode_barang,
        b.nama_barang,
        b.harga_beli,
        b.harga_jual,
        (COALESCE(b.harga_jual, 0) * COALESCE(br.jumlah, 0)) AS nilai_kerugian,
        s.nama_satuan,
        s.singkatan,
        p.nama_lengkap,
        COALESCE(NULLIF(TRIM(br.tindakan), ''), 'Menunggu Keputusan Owner') AS status_keputusan
    ", false);

        $builder->join('barang b', 'b.id_barang = br.id_barang');
        $builder->join('satuan s', 's.id_satuan = b.id_satuan', 'left');
        $builder->join('pengguna p', 'p.id_pengguna = br.id_pengguna', 'left');
        $builder->where('br.id_toko', (int) $idToko);

        if ($filter === 'Rusak' || $filter === 'Kedaluwarsa') {
            $builder->where('LOWER(TRIM(br.jenis))', strtolower($filter));
        } elseif ($filter === 'Menunggu Keputusan') {
            $builder->groupStart()
                ->where('br.tindakan', 'Menunggu Keputusan Owner')
                ->orWhere('br.tindakan IS NULL', null, false)
                ->orWhere('TRIM(br.tindakan)', '')
                ->groupEnd();
        } elseif ($filter === 'Selesai') {
            $builder->where('br.tindakan !=', 'Menunggu Keputusan Owner');
            $builder->where('br.tindakan IS NOT NULL', null, false);
        }

        return $builder
            ->orderBy('br.tanggal_catat', 'DESC')
            ->orderBy('br.id_kerusakan', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getDetail($id, $idToko)
    {
        return $this->db->table('barang_rusak_kedaluwarsa br')
            ->select("
            br.*,
            b.kode_barang,
            b.nama_barang,
            b.harga_beli,
            b.harga_jual,
            (COALESCE(b.harga_jual, 0) * COALESCE(br.jumlah, 0)) AS nilai_kerugian,
            s.nama_satuan,
            s.singkatan,
            p.nama_lengkap
        ", false)
            ->join('barang b', 'b.id_barang = br.id_barang')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->join('pengguna p', 'p.id_pengguna = br.id_pengguna', 'left')
            ->where('br.id_kerusakan', (int) $id)
            ->where('br.id_toko', (int) $idToko)
            ->get()
            ->getRowArray();
    }

    public function getRingkasan($idToko)
    {
        $row = $this->db->table('barang_rusak_kedaluwarsa br')
            ->select("
            COUNT(*) AS total,
            SUM(CASE WHEN LOWER(TRIM(br.jenis)) = 'rusak'
                THEN 1 ELSE 0 END) AS rusak,
            SUM(CASE WHEN LOWER(TRIM(br.jenis)) = 'kedaluwarsa'
                THEN 1 ELSE 0 END) AS kedaluwarsa,
            SUM(CASE WHEN br.tindakan IS NULL
                OR TRIM(br.tindakan) = ''
                OR br.tindakan = 'Menunggu Keputusan Owner'
                THEN 1 ELSE 0 END) AS menunggu,
            COALESCE(SUM(COALESCE(b.harga_jual, 0) * COALESCE(br.jumlah, 0)), 0) AS kerugian
        ", false)
            ->join('barang b', 'b.id_barang = br.id_barang')
            ->where('br.id_toko', (int) $idToko)
            ->get()
            ->getRowArray();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'rusak' => (int) ($row['rusak'] ?? 0),
            'kedaluwarsa' => (int) ($row['kedaluwarsa'] ?? 0),
            'menunggu' => (int) ($row['menunggu'] ?? 0),
            'kerugian' => (float) ($row['kerugian'] ?? 0),
        ];
    }

    public function getStok($idToko, $idBarang, $lokasi)
    {
        return $this->db->table('stok')
            ->where('id_toko', (int) $idToko)
            ->where('id_barang', (int) $idBarang)
            ->where('lokasi', $lokasi)
            ->get()->getRowArray();
    }

    public function catatTemuan($data)
    {
        return $this->insert($data);
    }

    /**
     * Data seluruh temuan untuk laporan PDF. Filter mengikuti filter halaman Owner.
     */
    public function getDataLaporan($idToko, $filter = '')
    {
        return $this->getDaftarTemuan($idToko, $filter);
    }

    /**
     * Memproses keputusan secara atomik. Baris temuan dan stok dikunci agar
     * dua permintaan bersamaan tidak mengurangi stok yang sama dua kali.
     * Status NULL dan string kosong juga diperlakukan sebagai menunggu keputusan.
     */
    public function prosesKeputusan($id, $idToko, $keputusan, $idPengguna, $catatan = '')
    {
        $pilihan = ['Pemusnahan Fisik', 'Digunakan Internal', 'Retur Supplier'];

        if (!in_array($keputusan, $pilihan, true)) {
            throw new \InvalidArgumentException('Pilihan keputusan tidak valid.');
        }

        $this->db->transBegin();

        try {
            $temuan = $this->db->query(
                'SELECT * FROM barang_rusak_kedaluwarsa
                 WHERE id_kerusakan = ? AND id_toko = ? FOR UPDATE',
                [(int) $id, (int) $idToko]
            )->getRowArray();

            if (!$temuan) {
                throw new \RuntimeException('Data temuan tidak ditemukan.');
            }

            $statusSaatIni = trim((string) ($temuan['tindakan'] ?? ''));
            if ($statusSaatIni !== '' && $statusSaatIni !== 'Menunggu Keputusan Owner') {
                throw new \RuntimeException('Temuan sudah pernah diproses.');
            }

            $stok = $this->db->query(
                'SELECT * FROM stok
                 WHERE id_toko = ? AND id_barang = ? AND lokasi = ?
                 ORDER BY id_stok ASC LIMIT 1 FOR UPDATE',
                [(int) $idToko, (int) $temuan['id_barang'], $temuan['lokasi']]
            )->getRowArray();

            if (!$stok) {
                throw new \RuntimeException('Stok barang pada lokasi tersebut tidak ditemukan.');
            }

            $jumlah = (float) $temuan['jumlah'];
            $stokSekarang = (float) $stok['jumlah'];

            if ($jumlah <= 0) {
                throw new \RuntimeException('Jumlah temuan harus lebih besar dari nol.');
            }

            if ($stokSekarang < $jumlah) {
                throw new \RuntimeException('Stok tidak mencukupi untuk penyesuaian.');
            }

            $this->db->table('stok')
                ->where('id_stok', $stok['id_stok'])
                ->update([
                    'jumlah' => $stokSekarang - $jumlah,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            $keterangan = 'Barang rusak/kedaluwarsa #' . $temuan['id_kerusakan'] . ' - Keputusan: ' . $keputusan;
            if (trim((string) $catatan) !== '') {
                $keterangan .= ' - ' . trim((string) $catatan);
            }

            $this->db->table('mutasi_stok')->insert([
                'id_toko' => (int) $idToko,
                'id_barang' => (int) $temuan['id_barang'],
                'lokasi' => $temuan['lokasi'],
                'jenis_mutasi' => 'Keluar',
                'jumlah' => $jumlah,
                'tipe_referensi' => 'Barang Rusak/Kedaluwarsa',
                'id_referensi' => (int) $temuan['id_kerusakan'],
                'id_pengguna' => (int) $idPengguna,
                'keterangan' => $keterangan,
            ]);

            $this->db->table($this->table)
                ->where('id_kerusakan', (int) $id)
                ->where('id_toko', (int) $idToko)
                ->update([
                    'tindakan' => $keputusan,
                    'catatan' => trim((string) $catatan) !== ''
                        ? trim((string) $catatan)
                        : ($temuan['catatan'] ?? null),
                ]);

            if ($this->db->transStatus() === false || $this->db->affectedRows() < 1) {
                throw new \RuntimeException('Transaksi database gagal atau data sudah diproses.');
            }

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
