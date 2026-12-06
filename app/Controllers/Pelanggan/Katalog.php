<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\{KeranjangModel, PelangganModel, TokoModel};

/**
 * KATALOG PRODUK (Pelanggan) - semua data diambil dari database.
 * Lokasi: app/Controllers/Pelanggan/Katalog.php
 */
class Katalog extends BaseController
{
    private const STATUS = ['aman', 'terbatas', 'habis'];

    public function index()
    {
        helper('format');

        $idPelanggan = (int) session('id_pelanggan');
        $pelanggan   = (new PelangganModel())->find($idPelanggan);
        if (! $pelanggan) {
            session()->destroy();
            return redirect()->to('login');
        }

        $toko = (new TokoModel())
            ->where('status_aktif', true)
            ->orderBy('id_toko')
            ->first();

        if (! $toko) {
            return redirect()->to('login')->with('error', 'Toko aktif belum tersedia.');
        }

        $idToko = (int) $toko['id_toko'];
        $db     = db_connect();

        /*
         * KATALOG PELANGGAN HANYA MENGGUNAKAN STOK LOKASI TOKO.
         * Stok Gudang tidak boleh dijumlahkan ke stok yang dapat dibeli pelanggan.
         */
        $rows = $db->query(
            "SELECT b.id_barang AS id,
                    b.nama_barang AS nama,
                    COALESCE(b.deskripsi, '') AS deskripsi,
                    COALESCE(b.gambar, '') AS foto,
                    b.harga_jual AS harga,
                    b.stok_minimum,
                    b.id_kategori,
                    k.nama_kategori AS kat,
                    sa.nama_satuan AS satuan,
                    COALESCE((
                        SELECT SUM(st.jumlah)
                        FROM stok st
                        WHERE st.id_barang = b.id_barang
                          AND st.id_toko = ?
                          AND st.lokasi = 'Toko'
                    ), 0) AS stok_total
               FROM barang b
               JOIN kategori k ON k.id_kategori = b.id_kategori
               JOIN satuan sa ON sa.id_satuan = b.id_satuan
              WHERE b.tampil_di_katalog = TRUE
                AND b.status_aktif = TRUE
              ORDER BY b.kode_barang",
            [$idToko]
        )->getResultArray();

        foreach ($rows as &$r) {
            $stok = (float) $r['stok_total'];
            $r['status'] = $stok <= 0
                ? 'habis'
                : ($stok <= (float) $r['stok_minimum'] ? 'terbatas' : 'aman');
        }
        unset($r);

        /* ---------- 2) Baca filter dari URL ---------- */
        $get  = $this->request->getGet();
        $q    = trim((string) ($get['q'] ?? ''));
        $kat  = (int) ($get['kategori'] ?? 0);
        $min  = max(0, (int) ($get['min'] ?? 0));
        $urut = in_array($get['urut'] ?? '', ['relevan', 'termurah', 'termahal', 'az'], true)
            ? $get['urut']
            : 'relevan';

        $maksHarga = 200000;
        if ($rows) {
            $maksHarga = max(
                $maksHarga,
                (int) (ceil(max(array_column($rows, 'harga')) / 50000) * 50000)
            );
        }

        $maksReq   = (isset($get['maks']) && $get['maks'] !== '') ? (int) $get['maks'] : null;
        $maks      = $maksReq ?? 150000;
        $batasAtas = ($maksReq !== null && $maksReq < $maksHarga) ? $maksReq : null;

        $stokPilih = array_values(array_intersect(self::STATUS, (array) ($get['stok'] ?? [])));
        if (! $stokPilih) {
            $stokPilih = self::STATUS;
        }
        $stokDefault = count($stokPilih) === 3;

        $per = isset($get['per']) ? (int) $get['per'] : 12;
        if (! in_array($per, [0, 12, 24, 48], true)) {
            $per = 12;
        }

        $semua = $per === 0 || ! empty($get['semua']);
        if ($semua) {
            $per = 0;
        }

        $page = max(1, (int) ($get['page'] ?? 1));

        /* ---------- 3) Hitung jumlah untuk sidebar ---------- */
        $jumlahStok = array_fill_keys(self::STATUS, 0);
        $jmlKat     = [];

        foreach ($rows as $r) {
            $jumlahStok[$r['status']]++;
            $idKategori = (int) $r['id_kategori'];
            $jmlKat[$idKategori] = ($jmlKat[$idKategori] ?? 0) + 1;
        }

        $ikon = [
            'sembako' => 'rice_bowl',
            'buahbuahan' => 'nutrition',
            'sayuran' => 'eco',
            'jajanan' => 'cookie',
            'minuman' => 'local_drink',
            'lainnya' => 'cleaning_services',
        ];

        $kategori     = [[0, 'Semua Kategori', count($rows), 'apps']];
        $namaKategori = 'Semua Kategori';

        foreach (
            $db->table('kategori')
                ->select('id_kategori, nama_kategori')
                ->orderBy('id_kategori')
                ->get()
                ->getResultArray() as $k
        ) {
            $id = (int) $k['id_kategori'];
            $kunci = preg_replace('/[^a-z]+/', '', strtolower($k['nama_kategori']));
            $kategori[] = [
                $id,
                $k['nama_kategori'],
                $jmlKat[$id] ?? 0,
                $ikon[$kunci] ?? 'category',
            ];

            if ($id === $kat) {
                $namaKategori = $k['nama_kategori'];
            }
        }

        if ($kat && $namaKategori === 'Semua Kategori') {
            $kat = 0;
        }

        /* ---------- 4) Terapkan filter ---------- */
        $hasil = array_values(array_filter(
            $rows,
            function ($r) use ($q, $kat, $min, $batasAtas, $stokPilih) {
                if ($kat && (int) $r['id_kategori'] !== $kat) {
                    return false;
                }
                if (! in_array($r['status'], $stokPilih, true)) {
                    return false;
                }
                if ((float) $r['harga'] < $min) {
                    return false;
                }
                if ($batasAtas !== null && (float) $r['harga'] > $batasAtas) {
                    return false;
                }
                if (
                    $q !== ''
                    && mb_stripos($r['nama'] . ' ' . $r['deskripsi'] . ' ' . $r['kat'], $q) === false
                ) {
                    return false;
                }

                return true;
            }
        ));

        /* ---------- 5) Urutkan ---------- */
        usort($hasil, function ($a, $b) use ($urut) {
            return match ($urut) {
                'termurah' => (float) $a['harga'] <=> (float) $b['harga'],
                'termahal' => (float) $b['harga'] <=> (float) $a['harga'],
                'az'       => strcasecmp($a['nama'], $b['nama']),
                default    => ($a['status'] === 'habis') <=> ($b['status'] === 'habis'),
            };
        });

        /* ---------- 6) Paginasi ---------- */
        $total    = count($hasil);
        $lastPage = $per > 0 ? max(1, (int) ceil($total / $per)) : 1;
        $page     = min($page, $lastPage);
        $tampil   = $per > 0 ? array_slice($hasil, ($page - 1) * $per, $per) : $hasil;

        $teksStatus = [
            'aman' => 'Tersedia',
            'terbatas' => 'Stok Terbatas',
            'habis' => 'Habis',
        ];

        $produk = array_map(fn ($r) => [
            'id'          => $r['id'],
            'foto'        => $r['foto'],
            'nama'        => $r['nama'],
            'kat'         => $r['kat'],
            'status'      => $r['status'],
            'status_teks' => $teksStatus[$r['status']],
            'label'       => 'Stok: ' . angka($r['stok_total']) . ' ' . $r['satuan'],
            'desc'        => $r['deskripsi'] !== '' ? $r['deskripsi'] : '-',
            'harga'       => $r['harga'],
            'satuan'      => $r['satuan'],
            'moq'         => 'MOQ: 1 ' . $r['satuan'],
        ], $tampil);

        $labelStok = $stokDefault
            ? 'Semua Ketersediaan'
            : implode(', ', array_map(fn ($s) => $teksStatus[$s], $stokPilih));

        return view('pelanggan/katalog/index', [
            'title' => 'Katalog Produk',
            'menu' => 'katalog',
            'toko' => $toko,
            'user' => [
                'nama' => $pelanggan['nama_pelanggan'],
                'level' => null,
                'foto' => 'upload/profil/plg-3-1795852201.jpg',
            ],
            'cartCount' => (new KeranjangModel())
                ->where('id_pelanggan', $idPelanggan)
                ->countAllResults(),
            'f' => [
                'q' => $q,
                'kat' => $kat,
                'min' => $min,
                'maks' => $maks,
                'stok' => $stokPilih,
                'urut' => $urut,
                'per' => $per,
            ],
            'stokDefault'  => $stokDefault,
            'semua'        => $semua,
            'produk'       => $produk,
            'total'        => $total,
            'page'         => $page,
            'lastPage'     => $lastPage,
            'kategori'     => $kategori,
            'namaKategori' => $namaKategori,
            'labelStok'    => $labelStok,
            'jumlahStok'   => $jumlahStok,
            'maksHarga'    => $maksHarga,
            'populer'      => ['Beras', 'Gula', 'Minyak', 'Telur', 'Indomie', 'Cabe'],
        ]);
    }
}
