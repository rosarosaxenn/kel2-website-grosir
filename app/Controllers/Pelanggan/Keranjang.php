<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\{PelangganModel, TokoModel};

/**
 * KERANJANG BELANJA (Pelanggan) - isi keranjang disimpan di DATABASE (tabel keranjang).
 * Lokasi: app/Controllers/Pelanggan/Keranjang.php
 *
 * Route (group 'pelanggan' di app/Config/Routes.php) tetap sama:
 *   get  keranjang          -> Keranjang::index
 *   post keranjang/tambah   -> Keranjang::tambah
 *   post keranjang/ubah     -> Keranjang::ubah
 *   post keranjang/hapus    -> Keranjang::hapus
 */
class Keranjang extends BaseController
{
    public function index()
    {
        helper(['format', 'foto']);

        [$pelanggan, $idToko] = $this->konteks();
        if (! $pelanggan) {
            session()->destroy();
            return redirect()->to('login');
        }

        $rows = db_connect()->query(
            "SELECT kr.id_barang AS id, kr.jumlah,
                    b.nama_barang AS nama, COALESCE(b.deskripsi, '') AS deskripsi, COALESCE(b.gambar, '') AS foto,
                    b.harga_jual AS harga, b.stok_minimum,
                    k.nama_kategori AS kat, sa.nama_satuan AS satuan,
                    COALESCE((SELECT SUM(st.jumlah) FROM stok st
                              WHERE st.id_barang = b.id_barang AND st.id_toko = ? AND st.lokasi = 'Toko'), 0) AS stok_total
               FROM keranjang kr
               JOIN barang   b  ON b.id_barang   = kr.id_barang
               JOIN kategori k  ON k.id_kategori = b.id_kategori
               JOIN satuan   sa ON sa.id_satuan  = b.id_satuan
              WHERE kr.id_pelanggan = ?
              ORDER BY kr.id_keranjang",
            [$idToko, (int) $pelanggan['id_pelanggan']]
        )->getResultArray();

        $items = [];
        foreach ($rows as $r) {
            $stok = (int) floor((float) $r['stok_total']);
            if ($stok < 1) {
                continue; // produk sudah habis -> tidak ditampilkan
            }

            $terbatas = (float) $r['stok_total'] <= (float) $r['stok_minimum'];
            $items[] = [
                'id'     => (int) $r['id'],
                'nama'   => $r['nama'],
                'kat'    => $r['kat'],
                'label'  => $r['deskripsi'] !== '' ? $r['deskripsi'] : 'Produk Grosir Bu Dewi',
                'satuan' => $r['satuan'],
                'foto'   => foto_produk($r['foto'], $r['nama']),
                'harga'  => $r['harga'],
                'status' => $terbatas ? 'terbatas' : 'aman',
                'stok'   => $stok,
                'qty'    => max(1, min((int) round((float) $r['jumlah']), $stok)),
                'tag'    => $this->tag($r['kat'], $r['satuan'], $terbatas),
            ];
        }

        return view('pelanggan/keranjang/index', [
            'title'     => 'Keranjang Belanja | Grosir Bu Dewi',
            'menu'      => 'pesanan',
            'user'      => [
                'nama'  => $pelanggan['nama_pelanggan'],
                'level' => null,
                // Samakan sumber foto profil dengan Controller Katalog.
                'foto'  => 'upload/profil/plg-3-1795852201.jpg',
            ],
            'cartCount' => $this->hitungKeranjang((int) $pelanggan['id_pelanggan']),
            'items'     => $items,
        ]);
    }

    /** Tombol "+ Keranjang" (katalog/terkait) dan "Tambah ke Keranjang" / "Beli Sekarang" (detail). */
    public function tambah()
    {
        helper('format');

        [$pelanggan, $idToko] = $this->konteks();
        if (! $pelanggan) {
            return redirect()->to('login');
        }
        $idPel = (int) $pelanggan['id_pelanggan'];

        $id  = (int) $this->request->getPost('id_barang');
        $jml = max(1, (int) ($this->request->getPost('jumlah') ?? 1));

        $r = $this->cariProduk($id, $idToko);
        if (! $r) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }
        $stok = (int) floor((float) $r['stok_total']);
        if ($stok < 1) {
            return redirect()->back()->with('error', $r['nama'] . ' sedang habis.');
        }

        // Simpan ke DB: kalau produk sudah ada di keranjang, jumlahnya ditambah (maksimal sebesar stok)
        db_connect()->query(
            "INSERT INTO keranjang (id_pelanggan, id_barang, jumlah)
             VALUES (?, ?, LEAST(?, ?))
             ON CONFLICT (id_pelanggan, id_barang)
             DO UPDATE SET jumlah = LEAST(keranjang.jumlah + EXCLUDED.jumlah, ?)",
            [$idPel, $id, $jml, $stok, $stok]
        );

        if ($this->request->getPost('beli_sekarang')) {
            return redirect()->to(base_url('pelanggan/keranjang'));
        }
        return redirect()->back()->with('sukses', $r['nama'] . ' masuk ke keranjang.');
    }

    /** AJAX: ubah jumlah satu produk. Balasan JSON + token CSRF baru. */
    public function ubah()
    {
        [$pelanggan, $idToko] = $this->konteks();
        $ok  = false;
        $qty = 0;

        if ($pelanggan) {
            $id = (int) $this->request->getPost('id');
            $r  = $this->cariProduk($id, $idToko);
            if ($r) {
                $stok = (int) floor((float) $r['stok_total']);
                $qty  = max(1, min((int) $this->request->getPost('qty'), max($stok, 1)));
                $db   = db_connect();
                $db->table('keranjang')
                    ->where('id_pelanggan', (int) $pelanggan['id_pelanggan'])
                    ->where('id_barang', $id)
                    ->update(['jumlah' => $qty]);
                $ok = $db->affectedRows() > 0;
            }
        }

        return $this->response->setJSON(['ok' => $ok, 'qty' => $qty, 'csrf' => csrf_hash()]);
    }

    /** Hapus satu produk (tombol tempat sampah, field "id") atau beberapa (checkbox "pilih[]"). */
    public function hapus()
    {
        [$pelanggan] = $this->konteks();
        if (! $pelanggan) {
            return redirect()->to('login');
        }

        $ids = (array) $this->request->getPost('pilih');
        if ($this->request->getPost('id')) {
            $ids = [(int) $this->request->getPost('id')];
        }
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if ($ids) {
            db_connect()->table('keranjang')
                ->where('id_pelanggan', (int) $pelanggan['id_pelanggan'])
                ->whereIn('id_barang', $ids)
                ->delete();
        }

        return redirect()->to(base_url('pelanggan/keranjang'))->with('sukses', 'Produk dihapus dari keranjang.');
    }

    // ---------- helper ----------

    /** [data pelanggan yang login, id toko aktif] */
    private function konteks(): array
    {
        $pelanggan = (new PelangganModel())->find((int) session('id_pelanggan'));
        $toko      = (new TokoModel())->where('status_aktif', true)->orderBy('id_toko')->first();
        return [$pelanggan, (int) ($toko['id_toko'] ?? 0)];
    }

    private function cariProduk(int $id, int $idToko): ?array
    {
        return db_connect()->query(
            "SELECT b.id_barang AS id, b.nama_barang AS nama,
                    COALESCE((SELECT SUM(st.jumlah) FROM stok st
                              WHERE st.id_barang = b.id_barang AND st.id_toko = ? AND st.lokasi = 'Toko'), 0) AS stok_total
               FROM barang b
              WHERE b.id_barang = ? AND b.status_aktif = TRUE",
            [$idToko, $id]
        )->getRowArray();
    }

    private function hitungKeranjang(int $idPelanggan): int
    {
        return (int) db_connect()->table('keranjang')->where('id_pelanggan', $idPelanggan)->countAllResults();
    }

    /** Label kecil di pojok foto: Stok Menipis / Segar / Grosir / Sembako. */
    private function tag(string $kategori, string $satuan, bool $terbatas): array
    {
        if ($terbatas) {
            return ['Stok Menipis', true];
        }
        if (in_array(strtolower($kategori), ['buah-buahan', 'sayuran'], true)) {
            return ['Segar', false];
        }
        if (in_array($satuan, ['Dus', 'Karung'], true)) {
            return ['Grosir', false];
        }
        return ['Sembako', false];
    }
}
