<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\{
    BarangModel,
    KategoriModel,
    KeranjangModel,
    PelangganModel,
    PesananModel,
    TokoModel
};

class Dashboard extends BaseController
{
    public function index()
    {
        helper('format');

        // ==========================================
        // 1. MENGAMBIL DATA PELANGGAN
        // ==========================================

        $idPelanggan = (int) session('id_pelanggan');

        $pelanggan = (new PelangganModel())->find($idPelanggan);

        if (!$pelanggan) {
            session()->destroy();
            return redirect()->to('login');
        }

        // ==========================================
        // 2. MENGAMBIL DATA TOKO
        // ==========================================

        $toko = (new TokoModel())
            ->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')
            ->first();

        if (!$toko) {
            return redirect()->to('login')
                ->with('error', 'Toko belum tersedia.');
        }

        $idToko = (int) $toko['id_toko'];

        // ==========================================
        // 3. RINGKASAN PESANAN PELANGGAN
        // ==========================================

        $r = (new PesananModel())
            ->select("
                COUNT(*) AS total,
                COUNT(*) FILTER (
                    WHERE status_pesanan IN (
                        'Menunggu Konfirmasi',
                        'Diproses'
                    )
                ) AS proses,
                COUNT(*) FILTER (
                    WHERE status_pesanan = 'Siap Diambil'
                ) AS siap,
                COUNT(*) FILTER (
                    WHERE status_pesanan = 'Selesai'
                ) AS selesai
            ", false)
            ->where('id_pelanggan', $idPelanggan)
            ->first();

        // ==========================================
        // 4. MENGAMBIL DATA KATEGORI
        // ==========================================

        $kategoriModel = new KategoriModel();

        $kategoriData = $kategoriModel
            ->getKategoriWithJumlahProduk();

        // Maksimal 6 kategori
        $kategoriData = array_slice($kategoriData, 0, 6);

        $kategori = array_map(function ($k) {
            return [
                $k['nama_kategori'],
                $k['jumlah_produk'],
                $k['deskripsi'] ?: '-',
                'produk/' . ($k['gambar'] ?? 'default.jpg'),
                $k['id_kategori']
            ];
        }, $kategoriData);

        // ==========================================
        // 5. MENGAMBIL DATA PRODUK
        // ==========================================

        $barangModel = new BarangModel();

        $produkData = $barangModel->pilihan($idToko, 8);

        $produk = array_map(function ($b) {

            $stok = angka($b['stok']) . ' ' . $b['nama_satuan'];

            $status = (float) $b['stok'] <= (float) $b['stok_minimum']
                ? "Sisa {$stok} Cepat Habis"
                : "Tersedia Aman ({$stok})";

            return [
                $b['nama_kategori'],
                $status,
                $b['nama_barang'],
                $b['deskripsi'] ?: '-',
                rupiah($b['harga_jual']),
                $b['nama_satuan'],
                'produk/' . ($b['gambar'] ?: 'default.jpg'),
                $b['id_barang']
            ];

        }, $produkData);

        // ==========================================
        // 6. MENGAMBIL PRODUK TERLARIS
        // ==========================================

        $terlarisData = $barangModel->terlaris($idToko, 3);

        $terlaris = array_map(function ($b) {

            return [
                $b['nama_kategori'],
                $b['nama_barang'],
                angka($b['terjual']) . ' ' .
                    $b['nama_satuan'] . ' terjual',
                rupiah($b['harga_jual']),
                'Terjual 7 hari terakhir',
                'produk/' . ($b['gambar'] ?: 'default.jpg'),
                $b['id_barang']
            ];

        }, $terlarisData);

        // ==========================================
        // 7. MENGHITUNG JUMLAH KERANJANG
        // ==========================================

        $cartCount = (new KeranjangModel())
            ->where('id_pelanggan', $idPelanggan)
            ->countAllResults();

        // ==========================================
        // 8. MENAMPILKAN DASHBOARD PELANGGAN
        // ==========================================

        return view('pelanggan/dashboard/index', [

            'title'   => 'Beranda',
            'menu'    => 'beranda',
            'toko'    => $toko,
            'updated' => date('H.i'),

            // Informasi pengguna
            'user' => [
                'nama'  => $pelanggan['nama_pelanggan'],
                'level' => null,
                'foto'  => 'upload/profil/plg-3-1795852201.jpg'
            ],

            // Jumlah keranjang
            'cartCount' => $cartCount,

            // Statistik pesanan
            'stats' => [
                [
                    'TOTAL PESANAN',
                    'inventory_2',
                    $r['total'] . ' Pesanan',
                    'Akumulasi pesanan aktif & riwayat',
                    ''
                ],
                [
                    'SEDANG DIPROSES',
                    'cached',
                    $r['proses'] . ' Pesanan',
                    'Sedang disiapkan staf gudang',
                    'proses'
                ],
                [
                    'SIAP DIAMBIL',
                    'storefront',
                    $r['siap'] . ' Pesanan',
                    'Siap di meja kasir pick-up',
                    'siap'
                ],
                [
                    'PESANAN SELESAI',
                    'task_alt',
                    $r['selesai'] . ' Pesanan',
                    'Telah lunas & diterima baik',
                    ''
                ]
            ],

            // Data kategori
            'kategori' => $kategori,

            // Data produk
            'produk' => $produk,

            // Produk terlaris
            'terlaris' => $terlaris,

            // Langkah berbelanja
            'langkah' => [
                [
                    'Pilih Produk',
                    'Jelajahi katalog sembako dan kebutuhan harian berkualitas dengan harga grosir bersahabat.',
                    'manage_search'
                ],
                [
                    'Masukkan Keranjang',
                    'Tentukan jumlah kuantitas pesanan sesuai kebutuhan keluarga atau stok jualan warung Anda.',
                    'add_shopping_cart'
                ],
                [
                    'Checkout & Konfirmasi',
                    'Kirim pesanan via website dan staf kami segera memeriksa serta memastikan ketersediaan fisik barang.',
                    'receipt_long'
                ],
                [
                    'Ambil di Toko & Selesai',
                    'Datang ke loket Self Pick-up, tunjukkan kode pesanan, bayar di kasir dan bawa pulang belanjaan Anda!',
                    'storefront'
                ]
            ]

        ]);
    }
}
