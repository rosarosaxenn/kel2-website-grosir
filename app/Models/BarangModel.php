<?php

namespace App\Models;

use CodeIgniter\Model;

class BarangModel extends Model
{
    protected $table = 'barang';
    protected $primaryKey = 'id_barang';
    protected $returnType = 'array';

    protected $allowedFields = [
        'kode_barang',
        'nama_barang',
        'id_kategori',
        'id_satuan',
        'harga_beli',
        'harga_jual',
        'stok_minimum',
        'punya_kedaluwarsa',
        'tanggal_kedaluwarsa',
        'nomor_batch',
        'deskripsi',
        'gambar',
        'tampil_di_katalog',
        'status_aktif'
    ];

    // ==========================================
    // BUILDER DATA PRODUK DAN STOK
    // ==========================================

    private function builderProduk(int $idToko)
    {
        return $this->db->table('barang b')
            ->select("
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.id_kategori,
                b.id_satuan,
                b.harga_beli,
                b.harga_jual,
                b.stok_minimum,
                b.punya_kedaluwarsa,
                b.tanggal_kedaluwarsa,
                b.nomor_batch,
                b.deskripsi,
                b.gambar,
                b.tampil_di_katalog,
                b.status_aktif,
                k.nama_kategori,
                s.nama_satuan,
                s.singkatan,
                COALESCE(st.stok_toko, 0) AS stok_toko,
                COALESCE(st.stok_gudang, 0) AS stok_gudang
            ", false)
            ->join(
                'kategori k',
                'k.id_kategori = b.id_kategori',
                'left'
            )
            ->join(
                'satuan s',
                's.id_satuan = b.id_satuan',
                'left'
            )
            ->join(
                "(SELECT
                    id_barang,
                    id_toko,
                    SUM(
                        CASE
                            WHEN lokasi = 'Toko' THEN jumlah
                            ELSE 0
                        END
                    ) AS stok_toko,
                    SUM(
                        CASE
                            WHEN lokasi = 'Gudang' THEN jumlah
                            ELSE 0
                        END
                    ) AS stok_gudang
                FROM stok
                WHERE id_toko = " . (int) $idToko . "
                GROUP BY id_barang, id_toko) st",
                'st.id_barang = b.id_barang',
                'left',
                false
            );
    }

    // ==========================================
    // MENGAMBIL DATA PRODUK
    // ==========================================

    public function getProdukWithStok(
        int $idToko,
        array $filter = [],
        int $limit = 10,
        int $offset = 0
    ): array {
        $builder = $this->builderProduk($idToko);

        $this->applyFilter($builder, $filter);

        return $builder
            ->orderBy('b.nama_barang', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    // ==========================================
    // MENGHITUNG JUMLAH PRODUK
    // ==========================================

    public function countProduk(
        int $idToko,
        array $filter = []
    ): int {
        $builder = $this->builderProduk($idToko);

        $this->applyFilter($builder, $filter);

        return (int) $builder->countAllResults();
    }

    // ==========================================
    // FILTER PRODUK
    // ==========================================

    private function applyFilter($builder, array $filter): void
    {
        if (!empty($filter['q'])) {
            $builder->groupStart()
                ->like('b.nama_barang', $filter['q'])
                ->orLike('b.kode_barang', $filter['q'])
                ->groupEnd();
        }

        if (!empty($filter['kategori'])) {
            $builder->where(
                'b.id_kategori',
                (int) $filter['kategori']
            );
        }

        if (($filter['status'] ?? '') === 'aktif') {
            $builder->where('b.status_aktif', true);

        } elseif (($filter['status'] ?? '') === 'nonaktif') {
            $builder->where('b.status_aktif', false);

        } elseif (($filter['status'] ?? '') === 'habis') {
            $builder->where('b.status_aktif', true)
                ->where(
                    '(COALESCE(st.stok_toko,0) + COALESCE(st.stok_gudang,0)) <=',
                    0
                );

        } elseif (($filter['status'] ?? '') === 'menipis') {
            $builder->where('b.status_aktif', true)
                ->where(
                    '(COALESCE(st.stok_toko,0) + COALESCE(st.stok_gudang,0)) >',
                    0
                )
                ->where(
                    '(COALESCE(st.stok_toko,0) + COALESCE(st.stok_gudang,0)) <= b.stok_minimum',
                    null,
                    false
                );
        }

        if (($filter['kondisi'] ?? '') === 'punya') {
            $builder->where('b.punya_kedaluwarsa', true);

        } elseif (($filter['kondisi'] ?? '') === 'tanpa') {
            $builder->where('b.punya_kedaluwarsa', false);
        }
    }

    // ==========================================
    // RINGKASAN DATA PRODUK
    // ==========================================

    public function getRingkasan(int $idToko): array
    {
        $row = $this->db->table('barang b')
            ->select("
                COUNT(*) AS total_produk,
                COUNT(*) FILTER (
                    WHERE b.status_aktif = TRUE
                ) AS produk_aktif,
                COUNT(*) FILTER (
                    WHERE b.status_aktif = FALSE
                ) AS produk_tidak_aktif,
                COUNT(*) FILTER (
                    WHERE b.status_aktif = TRUE
                    AND COALESCE(st.total_stok, 0) > 0
                    AND COALESCE(st.total_stok, 0) <= b.stok_minimum
                ) AS stok_menipis
            ", false)
            ->join(
                "(SELECT
                    id_barang,
                    SUM(jumlah) AS total_stok
                FROM stok
                WHERE id_toko = " . (int) $idToko . "
                GROUP BY id_barang) st",
                'st.id_barang = b.id_barang',
                'left'
            )
            ->get()
            ->getRowArray();

        return $row ?? [
            'total_produk' => 0,
            'produk_aktif' => 0,
            'produk_tidak_aktif' => 0,
            'stok_menipis' => 0
        ];
    }

    // ==========================================
    // PRODUK UNTUK KATALOG PELANGGAN
    // ==========================================

    public function pilihan(
        int $idToko,
        int $limit = 8
    ): array {
        return $this->db->table('barang b')
            ->select("
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.harga_jual,
                b.gambar,
                b.deskripsi,
                b.stok_minimum,
                k.nama_kategori,
                s.nama_satuan,
                s.singkatan,
                COALESCE(
                    SUM(
                        CASE
                            WHEN st.lokasi = 'Toko' THEN st.jumlah
                            ELSE 0
                        END
                    ),
                    0
                ) AS stok
            ", false)
            ->join(
                'kategori k',
                'k.id_kategori = b.id_kategori',
                'left'
            )
            ->join(
                'satuan s',
                's.id_satuan = b.id_satuan',
                'left'
            )
            ->join(
                'stok st',
                'st.id_barang = b.id_barang
                AND st.id_toko = ' . (int) $idToko,
                'left',
                false
            )
            ->where('b.status_aktif', true)
            ->where('b.tampil_di_katalog', true)
            ->groupBy("
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.harga_jual,
                b.gambar,
                b.deskripsi,
                b.stok_minimum,
                k.nama_kategori,
                s.nama_satuan,
                s.singkatan
            ")
            ->orderBy('b.nama_barang', 'ASC')
            ->limit(max(1, $limit))
            ->get()
            ->getResultArray();
    }

    // ==========================================
    // PRODUK TERLARIS
    // ==========================================

    public function terlaris(
        int $idToko,
        int $limit = 3
    ): array {
        return $this->db->table('detail_penjualan dp')
            ->select("
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.harga_jual,
                b.gambar,
                k.nama_kategori,
                s.nama_satuan,
                SUM(dp.jumlah) AS terjual
            ", false)
            ->join(
                'penjualan pj',
                'pj.id_penjualan = dp.id_penjualan'
            )
            ->join(
                'barang b',
                'b.id_barang = dp.id_barang'
            )
            ->join(
                'kategori k',
                'k.id_kategori = b.id_kategori',
                'left'
            )
            ->join(
                'satuan s',
                's.id_satuan = b.id_satuan',
                'left'
            )
            ->where('pj.id_toko', $idToko)
            ->where('pj.status_penjualan', 'Selesai')
            ->groupBy("
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.harga_jual,
                b.gambar,
                k.nama_kategori,
                s.nama_satuan
            ")
            ->orderBy('terjual', 'DESC')
            ->limit(max(1, $limit))
            ->get()
            ->getResultArray();
    }

    // ==========================================
    // MENGAMBIL KATEGORI AKTIF
    // ==========================================

    public function getKategori(): array
    {
        return $this->db->table('kategori')
            ->where('status_aktif', true)
            ->orderBy('nama_kategori', 'ASC')
            ->get()
            ->getResultArray();
    }
}
