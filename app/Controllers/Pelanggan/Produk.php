<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\{KeranjangModel, PelangganModel, TokoModel};
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * DETAIL PRODUK (Pelanggan) dengan sumber gambar yang sama seperti katalog.
 * Lokasi: app/Controllers/Pelanggan/Produk.php
 * View   : app/Views/pelanggan/produk/detail.php
 */
class Produk extends BaseController
{
    private const TEKS_STATUS = [
        'aman' => 'Tersedia',
        'terbatas' => 'Stok Terbatas',
        'habis' => 'Habis',
    ];

    public function detail(int $id)
    {
        helper(['format', 'foto']);

        $idPelanggan = (int) session('id_pelanggan');
        $pelanggan = (new PelangganModel())->find($idPelanggan);

        if (! $pelanggan) {
            session()->destroy();
            return redirect()->to('login');
        }

        $toko = (new TokoModel())
            ->where('status_aktif', true)
            ->orderBy('id_toko')
            ->first();

        if (! $toko) {
            throw PageNotFoundException::forPageNotFound('Toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];
        $semua = $this->semuaProduk($idToko);
        $r = $semua[$id] ?? null;

        if (! $r) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        $stokInt = (int) floor((float) $r['stok_total']);
        $foto = foto_produk($r['foto'], $r['nama']);

        $p = [
            'id' => $r['id'],
            'nama' => $r['nama'],
            'sku' => $r['kode_barang'],
            'kat_id' => $r['id_kategori'],
            'kat' => $r['kat'],
            'subtitle' => $r['kat'] . ' pilihan Grosir Bu Dewi',
            'harga' => $r['harga'],
            'satuan' => $r['satuan'],
            'satuan_lengkap' => $r['satuan'],
            'stok' => $stokInt,
            'maks_beli' => 20,
            'status' => $r['status'],
            'status_teks' => self::TEKS_STATUS[$r['status']],
            'desc' => $r['deskripsi'] !== ''
                ? $r['deskripsi']
                : 'Produk berkualitas dari Grosir Bu Dewi.',
            'galeri' => [[$foto, 'Foto Produk']],
            'fitur' => [
                ['verified', 'Mutu Terjaga', 'Barang dicek staf sebelum disiapkan untuk Anda.'],
                ['inventory_2', 'Stok Akurat', 'Jumlah stok mengikuti data toko secara langsung.'],
                ['storefront', 'Siap Diambil', 'Ambil di meja kasir tanpa perlu antre.'],
            ],
            'spesifikasi' => [
                ['Kategori', $r['kat'], false],
                ['Satuan', $r['satuan'], false],
                ['Kode Barang', $r['kode_barang'], false],
                ['Stok Toko', angka($r['stok_total']) . ' ' . $r['satuan'], $r['status'] === 'aman'],
                ['Kedaluwarsa', $r['punya_kedaluwarsa'] ? 'Cek tanggal di kemasan' : 'Tidak ada', false],
                ['Status', self::TEKS_STATUS[$r['status']], $r['status'] === 'aman'],
            ],
        ];

        // Produk terkait: kategori yang sama dahulu, lalu kategori lain, maksimal 4.
        $sama = array_filter(
            $semua,
            fn ($x) => $x['id'] !== $id && $x['id_kategori'] === $r['id_kategori']
        );
        $lain = array_filter(
            $semua,
            fn ($x) => $x['id'] !== $id && $x['id_kategori'] !== $r['id_kategori']
        );

        $terkait = array_map(fn ($x) => [
            'id' => $x['id'],
            'foto' => foto_produk($x['foto'], $x['nama']),
            'nama' => $x['nama'],
            'sku' => $x['kode_barang'],
            'harga' => $x['harga'],
            'satuan' => $x['satuan'],
            'status' => $x['status'],
            'status_teks' => self::TEKS_STATUS[$x['status']],
        ], array_slice(array_values($sama + $lain), 0, 4));

        return view('pelanggan/produk/detail', [
            'title' => $p['nama'] . ' | Grosir Bu Dewi',
            'menu' => 'katalog',
            'toko' => $toko,
            'user' => [
                'nama' => $pelanggan['nama_pelanggan'],
                'level' => null,
                // Disamakan dengan path foto yang saat ini dipakai halaman katalog.
                // PelangganModel yang dikirim belum memiliki field foto profil.
                'foto' => 'upload/profil/plg-3-1795852201.jpg',
            ],
            'cartCount' => (new KeranjangModel())
                ->where('id_pelanggan', $idPelanggan)
                ->countAllResults(),
            'p' => $p,
            'terkait' => $terkait,
        ]);
    }

    /** Semua produk katalog dari database, dengan key id_barang. */
    private function semuaProduk(int $idToko): array
    {
        $rows = db_connect()->query(
            "SELECT b.id_barang AS id,
                    b.kode_barang,
                    b.nama_barang AS nama,
                    COALESCE(b.deskripsi, '') AS deskripsi,
                    COALESCE(b.gambar, '') AS foto,
                    b.harga_jual AS harga,
                    b.stok_minimum,
                    b.punya_kedaluwarsa,
                    b.id_kategori,
                    k.nama_kategori AS kat,
                    sa.nama_satuan AS satuan,
                    COALESCE((SELECT SUM(st.jumlah)
                              FROM stok st
                              WHERE st.id_barang = b.id_barang
                                AND st.id_toko = ?
                                AND st.lokasi = 'Toko'), 0) AS stok_total
               FROM barang b
               JOIN kategori k ON k.id_kategori = b.id_kategori
               JOIN satuan sa ON sa.id_satuan = b.id_satuan
              WHERE b.tampil_di_katalog = TRUE
                AND b.status_aktif = TRUE
              ORDER BY b.kode_barang",
            [$idToko]
        )->getResultArray();

        $hasil = [];

        foreach ($rows as $r) {
            $stok = (float) $r['stok_total'];
            $r['id'] = (int) $r['id'];
            $r['id_kategori'] = (int) $r['id_kategori'];
            $r['status'] = $stok <= 0
                ? 'habis'
                : ($stok <= (float) $r['stok_minimum'] ? 'terbatas' : 'aman');
            $hasil[$r['id']] = $r;
        }

        return $hasil;
    }
}
