<?php

namespace App\Models;

use CodeIgniter\Model;

class StokOpnameModel extends Model
{
    protected $table            = 'stok_opname';
    protected $primaryKey       = 'id_opname';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'id_toko',
        'tanggal_opname',
        'id_pengguna',
        'catatan',
        'status_opname',
        'keputusan_owner',
        'catatan_owner',
        'updated_at',
        'approved_at',
        'total_selisih',
    ];

    protected $useTimestamps = false;

    public $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getTokoId(): ?int
    {
        $sessionId = session()->get('id_toko');

        if (!empty($sessionId)) {
            return (int) $sessionId;
        }

        $toko = $this->db->table('toko')
            ->select('id_toko')
            ->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')
            ->get()
            ->getRowArray();

        return $toko ? (int) $toko['id_toko'] : null;
    }

    public function getBarang(): array
    {
        return $this->db->table('barang b')
            ->select('b.id_barang, b.kode_barang, b.nama_barang, b.id_satuan, s.nama_satuan, s.singkatan')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('b.status_aktif', true)
            ->orderBy('b.nama_barang', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getSesi(int $idToko, array $filter = []): array
    {
        $builder = $this->db->table('stok_opname so')
            ->select("
                so.*,
                COALESCE(p.nama_lengkap, 'Petugas') AS nama_petugas,
                COUNT(d.id_detail_opname) AS jumlah_item,
                COALESCE(SUM(ABS(d.selisih)), 0) AS total_selisih_item,
                COALESCE(SUM(
                    CASE WHEN d.selisih < 0 THEN ABS(d.selisih) ELSE 0 END
                ), 0) AS total_kurang,
                COALESCE(SUM(
                    CASE WHEN d.selisih > 0 THEN d.selisih ELSE 0 END
                ), 0) AS total_lebih
            ")
            ->join('pengguna p', 'p.id_pengguna = so.id_pengguna', 'left')
            ->join('detail_stok_opname d', 'd.id_opname = so.id_opname', 'left')
            ->where('so.id_toko', $idToko)
            ->groupBy('so.id_opname, p.nama_lengkap')
            ->orderBy('so.id_opname', 'DESC');

        if (!empty($filter['status'])) {
            $builder->where('so.status_opname', $filter['status']);
        }

        if (!empty($filter['keyword'])) {
            $builder->groupStart()
                ->like('CAST(so.id_opname AS TEXT)', $filter['keyword'])
                ->orLike('so.catatan', $filter['keyword'])
                ->orLike('p.nama_lengkap', $filter['keyword'])
                ->groupEnd();
        }

        if (!empty($filter['tanggal'])) {
            $builder->where('so.tanggal_opname', $filter['tanggal']);
        }

        return $builder->get()->getResultArray();
    }

    public function getDetail(int $idOpname, int $idToko): ?array
    {
        $sesi = $this->db->table('stok_opname so')
            ->select('so.*, p.nama_lengkap AS nama_petugas')
            ->join('pengguna p', 'p.id_pengguna = so.id_pengguna', 'left')
            ->where('so.id_opname', $idOpname)
            ->where('so.id_toko', $idToko)
            ->get()
            ->getRowArray();

        if (!$sesi) {
            return null;
        }

        $sesi['items'] = $this->db->table('detail_stok_opname d')
            ->select("
                d.*,
                b.kode_barang,
                b.nama_barang,
                s.nama_satuan,
                s.singkatan
            ")
            ->join('barang b', 'b.id_barang = d.id_barang')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('d.id_opname', $idOpname)
            ->orderBy('b.nama_barang', 'ASC')
            ->get()
            ->getResultArray();

        return $sesi;
    }

    public function getRingkasan(int $idToko): array
    {
        $row = $this->db->table('stok_opname')
            ->select("
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE status_opname = 'Draft') AS draft,
                COUNT(*) FILTER (WHERE status_opname = 'Menunggu Persetujuan') AS menunggu,
                COUNT(*) FILTER (WHERE status_opname = 'Disetujui') AS disetujui,
                COUNT(*) FILTER (WHERE status_opname = 'Perlu Penghitungan Ulang') AS hitung_ulang,
                COUNT(*) FILTER (WHERE status_opname = 'Selesai') AS selesai
            ")
            ->where('id_toko', $idToko)
            ->get()
            ->getRowArray();

        return $row ?? [
            'total' => 0,
            'draft' => 0,
            'menunggu' => 0,
            'disetujui' => 0,
            'hitung_ulang' => 0,
            'selesai' => 0,
        ];
    }

    public function getStokSistem(int $idToko, int $idBarang, string $lokasi): float
    {
        $row = $this->db->table('stok')
            ->select('jumlah')
            ->where('id_toko', $idToko)
            ->where('id_barang', $idBarang)
            ->where('lokasi', $lokasi)
            ->get()
            ->getRowArray();

        return (float) ($row['jumlah'] ?? 0);
    }

    public function buatSesi(int $idToko, int $idPengguna, string $tanggal, ?string $catatan): int
    {
        $this->insert([
            'id_toko'       => $idToko,
            'tanggal_opname'=> $tanggal,
            'id_pengguna'   => $idPengguna,
            'catatan'       => $catatan,
            'status_opname' => 'Draft',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->getInsertID();
    }

    public function simpanItem(int $idOpname, int $idBarang, string $lokasi, float $stokSistem, float $stokFisik, ?string $keterangan): bool
    {
        $selisih = $stokFisik - $stokSistem;

        return $this->db->table('detail_stok_opname')->insert([
            'id_opname'  => $idOpname,
            'id_barang'  => $idBarang,
            'lokasi'     => $lokasi,
            'stok_sistem'=> $stokSistem,
            'stok_fisik' => $stokFisik,
            'selisih'    => $selisih,
            'keterangan' => $keterangan,
        ]);
    }

    public function hapusItem(int $idDetail, int $idOpname): bool
    {
        return $this->db->table('detail_stok_opname')
            ->where('id_detail_opname', $idDetail)
            ->where('id_opname', $idOpname)
            ->delete();
    }

    public function hitungTotalSelisih(int $idOpname): float
    {
        $row = $this->db->table('detail_stok_opname')
            ->select('COALESCE(SUM(ABS(selisih)), 0) AS total')
            ->where('id_opname', $idOpname)
            ->get()
            ->getRowArray();

        return (float) ($row['total'] ?? 0);
    }

    public function ubahStatus(int $idOpname, int $idToko, string $status, ?string $keputusan = null, ?string $catatan = null): bool
    {
        $data = [
            'status_opname' => $status,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($keputusan !== null) {
            $data['keputusan_owner'] = $keputusan;
        }

        if ($catatan !== null) {
            $data['catatan_owner'] = $catatan;
        }

        if ($status === 'Disetujui') {
            $data['approved_at'] = date('Y-m-d H:i:s');
        }

        $this->db->table('stok_opname')
            ->where('id_opname', $idOpname)
            ->where('id_toko', $idToko)
            ->update($data);

        return $this->db->affectedRows() >= 0;
    }

    public function perbaruiStokFisik(int $idOpname, int $idToko): bool
    {
        $items = $this->db->table('detail_stok_opname')
            ->where('id_opname', $idOpname)
            ->get()
            ->getResultArray();

        foreach ($items as $item) {
            $stok = $this->db->table('stok')
                ->where('id_toko', $idToko)
                ->where('id_barang', $item['id_barang'])
                ->where('lokasi', $item['lokasi'])
                ->get()
                ->getRowArray();

            if ($stok) {
                $this->db->table('stok')
                    ->where('id_stok', $stok['id_stok'])
                    ->update([
                        'jumlah' => $item['stok_fisik'],
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            } else {
                $this->db->table('stok')->insert([
                    'id_toko' => $idToko,
                    'id_barang' => $item['id_barang'],
                    'lokasi' => $item['lokasi'],
                    'jumlah' => $item['stok_fisik'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return true;
    }
}
