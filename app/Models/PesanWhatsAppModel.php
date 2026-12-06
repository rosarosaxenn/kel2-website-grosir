<?php

namespace App\Models;

use CodeIgniter\Model;

class PesanWhatsAppModel extends Model
{
    protected $table            = 'pesanan';
    protected $primaryKey       = 'id_pesanan';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'kode_pesanan',
        'id_toko',
        'id_pelanggan',
        'sumber_pesanan',
        'tanggal_pesanan',
        'status_pesanan',
        'metode_pembayaran',
        'status_pembayaran',
        'total_pesanan',
        'catatan_pelanggan',
        'id_pengguna_konfirmasi',
        'waktu_konfirmasi',
        'alasan_pembatalan',
        'created_at',
        'updated_at',
    ];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    /*
    |--------------------------------------------------------------------------
    | DATA TOKO AKTIF
    |--------------------------------------------------------------------------
    */

    public function getToko()
    {
        return $this->db->table('toko')
            ->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')
            ->get()
            ->getRowArray();
    }

    /*
    |--------------------------------------------------------------------------
    | DATA PELANGGAN
    |--------------------------------------------------------------------------
    */

    public function getPelanggan()
    {
        return $this->db->table('pelanggan')
            ->select('
                id_pelanggan,
                kode_pelanggan,
                nama_pelanggan,
                no_hp,
                email,
                alamat
            ')
            ->where('status_aktif', true)
            ->orderBy('nama_pelanggan', 'ASC')
            ->get()
            ->getResultArray();
    }

    /*
    |--------------------------------------------------------------------------
    | DATA BARANG DAN STOK
    |--------------------------------------------------------------------------
    */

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
            COALESCE(
                SUM(
                    CASE
                        WHEN st.lokasi = 'Toko'
                        THEN st.jumlah
                        ELSE 0
                    END
                ), 0
            ) AS stok_toko,
            COALESCE(
                SUM(
                    CASE
                        WHEN st.lokasi = 'Gudang'
                        THEN st.jumlah
                        ELSE 0
                    END
                ), 0
            ) AS stok_gudang,
            COALESCE(SUM(st.jumlah), 0) AS stok_total
        ");

        $builder->join(
            'satuan s',
            's.id_satuan = b.id_satuan'
        );

        $builder->join(
            'stok st',
            'st.id_barang = b.id_barang',
            'left'
        );

        if ($idToko !== null) {
            $builder->where('st.id_toko', (int) $idToko);
            $builder->orGroupStart()
                ->where('st.id_toko IS NULL', null, false)
                ->groupEnd();
        }

        $builder->where('b.status_aktif', true);

        $builder->groupBy([
            'b.id_barang',
            'b.kode_barang',
            'b.nama_barang',
            'b.harga_beli',
            'b.harga_jual',
            'b.id_satuan',
            's.nama_satuan',
            's.singkatan',
        ]);

        $builder->orderBy('b.nama_barang', 'ASC');

        return $builder->get()->getResultArray();
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR PESANAN WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function getDaftarPesanan($idToko, $filter = '')
    {
        $builder = $this->db->table('pesanan p');

        $builder->select("
            p.id_pesanan,
            p.kode_pesanan,
            p.id_toko,
            p.id_pelanggan,
            p.sumber_pesanan,
            p.tanggal_pesanan,
            p.status_pesanan,
            p.metode_pembayaran,
            p.status_pembayaran,
            p.total_pesanan,
            p.catatan_pelanggan,
            pl.nama_pelanggan,
            pl.kode_pelanggan,
            pl.no_hp,

            (
                SELECT COUNT(*)
                FROM detail_pesanan dp
                WHERE dp.id_pesanan = p.id_pesanan
            ) AS jumlah_item,

            (
                SELECT STRING_AGG(b.nama_barang, ', ')
                FROM detail_pesanan dp
                JOIN barang b
                    ON b.id_barang = dp.id_barang
                WHERE dp.id_pesanan = p.id_pesanan
            ) AS daftar_barang
        ");

        $builder->join(
            'pelanggan pl',
            'pl.id_pelanggan = p.id_pelanggan'
        );

        $builder->where('p.id_toko', (int) $idToko);
        $builder->where('p.sumber_pesanan', 'WhatsApp');

        if (!empty($filter)) {
            $builder->where('p.status_pesanan', $filter);
        }

        $builder->orderBy('p.tanggal_pesanan', 'DESC');

        return $builder->get()->getResultArray();
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL PESANAN WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function getDetailPesanan($idPesanan, $idToko)
    {
        $pesanan = $this->db->table('pesanan p')
            ->select("
                p.*,
                pl.nama_pelanggan,
                pl.kode_pelanggan,
                pl.no_hp,
                pl.alamat
            ")
            ->join(
                'pelanggan pl',
                'pl.id_pelanggan = p.id_pelanggan'
            )
            ->where('p.id_pesanan', (int) $idPesanan)
            ->where('p.id_toko', (int) $idToko)
            ->where('p.sumber_pesanan', 'WhatsApp')
            ->get()
            ->getRowArray();

        if (!$pesanan) {
            return null;
        }

        $pesanan['items'] = $this->db->table('detail_pesanan dp')
            ->select("
                dp.id_detail_pesanan,
                dp.id_pesanan,
                dp.id_barang,
                dp.jumlah,
                dp.harga_satuan,
                dp.subtotal,
                dp.status_item,
                dp.id_barang_pengganti,
                dp.catatan,
                b.kode_barang,
                b.nama_barang,
                s.singkatan
            ")
            ->join(
                'barang b',
                'b.id_barang = dp.id_barang'
            )
            ->join(
                'satuan s',
                's.id_satuan = b.id_satuan'
            )
            ->where('dp.id_pesanan', (int) $idPesanan)
            ->get()
            ->getResultArray();

        return $pesanan;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN PESANAN
    |--------------------------------------------------------------------------
    */

    public function getRingkasan($idToko)
    {
        $builder = $this->db->table('pesanan');

        $builder->where('id_toko', (int) $idToko);
        $builder->where('sumber_pesanan', 'WhatsApp');

        $total = $builder->countAllResults();

        $hariIni = $this->db->table('pesanan')
            ->where('id_toko', (int) $idToko)
            ->where('sumber_pesanan', 'WhatsApp')
            ->where(
                'DATE(tanggal_pesanan) = CURRENT_DATE',
                null,
                false
            )
            ->countAllResults();

        $menunggu = $this->hitungStatus(
            $idToko,
            'Menunggu Konfirmasi'
        );

        $proses = $this->hitungStatus(
            $idToko,
            'Sedang Diproses'
        );

        $siap = $this->hitungStatus(
            $idToko,
            'Siap Diambil'
        );

        $bulan = $this->db->table('pesanan')
            ->select("
                COUNT(*) AS jumlah,
                COALESCE(SUM(total_pesanan), 0) AS total
            ")
            ->where('id_toko', (int) $idToko)
            ->where('sumber_pesanan', 'WhatsApp')
            ->where(
                "DATE_TRUNC('month', tanggal_pesanan) = DATE_TRUNC('month', CURRENT_DATE)",
                null,
                false
            )
            ->get()
            ->getRowArray();

        return [
            'hari_ini' => (int) $hariIni,
            'menunggu' => (int) $menunggu,
            'proses'   => (int) $proses,
            'siap'     => (int) $siap,
            'bulan'    => (int) ($bulan['jumlah'] ?? 0),
            'omzet'    => (float) ($bulan['total'] ?? 0),
            'total'    => (int) $total,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | HITUNG STATUS PESANAN
    |--------------------------------------------------------------------------
    */

    private function hitungStatus($idToko, $status)
    {
        return $this->db->table('pesanan')
            ->where('id_toko', (int) $idToko)
            ->where('sumber_pesanan', 'WhatsApp')
            ->where('status_pesanan', $status)
            ->countAllResults();
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN PESAN WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function simpanPesanWhatsApp($data)
    {
        return $this->db->table('pesan_whatsapp')
            ->insert([
                'id_toko'       => $data['id_toko'],
                'id_pelanggan'  => $data['id_pelanggan'] ?? null,
                'id_pesanan'    => $data['id_pesanan'] ?? null,
                'nomor_wa'      => $data['nomor_wa'],
                'arah_pesan'    => 'Masuk',
                'isi_pesan'     => $data['isi_pesan'],
                'status_proses' => 'Dicatat',
                'waktu_pesan'   => date('Y-m-d H:i:s'),
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RIWAYAT PESAN WHATSAPP
    |--------------------------------------------------------------------------
    */

    public function getRiwayatPesan($idToko, $idPesanan = null)
    {
        $builder = $this->db->table('pesan_whatsapp');

        $builder->select('*');
        $builder->where('id_toko', (int) $idToko);

        if ($idPesanan !== null) {
            $builder->where('id_pesanan', (int) $idPesanan);
        }

        $builder->orderBy('waktu_pesan', 'DESC');

        return $builder->get()->getResultArray();
    }
}
