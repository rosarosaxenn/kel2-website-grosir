<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;

class Persediaan extends BaseController
{
    protected $db;
    protected $idToko;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function daftarToko(): array
    {
        return $this->db->table('toko')
            ->select('id_toko, nama_toko')
            ->where('status_aktif', true)
            ->orderBy('nama_toko', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function idBarangDariPost(): int
    {
        $idBarang = (int) $this->request->getPost('id_barang');
        if ($idBarang > 0) {
            return $idBarang;
        }

        $sku = trim((string) ($this->request->getPost('sku') ?? ''));
        if ($sku === '') {
            return 0;
        }

        $barang = $this->db->table('barang')
            ->select('id_barang')
            ->where('kode_barang', $sku)
            ->get()
            ->getRowArray();

        return (int) ($barang['id_barang'] ?? 0);
    }

    public function index()
    {
        $daftarToko = $this->daftarToko();

        if (!$daftarToko) {
            return view('pemilik/persediaan/index', [
                'title' => 'Persediaan',
                'daftarToko' => [],
                'tokoAktif' => null,
                'idTokoTerpilih' => 0,
                'idTokoTujuanDefault' => 0,
                'stokSemuaToko' => [],
                'produk' => [],
                'persediaan' => [],
                'restock' => [],
                'riwayat' => [],
                'ringkasan' => [
                    'total_sku' => 0,
                    'stok_toko' => 0,
                    'stok_gudang' => 0,
                    'menipis' => 0,
                    'nilai' => 0,
                ],
                'totalBaris' => 0,
                'jumlahHalaman' => 1,
                'daftarKategori' => [],
            ]);
        }

        $idTokoDiminta = (int) $this->request->getGet('id_toko');
        $idTokoValid = array_column($daftarToko, 'id_toko');
        $this->idToko = in_array($idTokoDiminta, array_map('intval', $idTokoValid), true)
            ? $idTokoDiminta
            : (int) $daftarToko[0]['id_toko'];

        $idTokoTujuanDefault = (int) $daftarToko[0]['id_toko'];
        foreach ($daftarToko as $tokoPilihan) {
            if ((int) $tokoPilihan['id_toko'] !== $this->idToko) {
                $idTokoTujuanDefault = (int) $tokoPilihan['id_toko'];
                break;
            }
        }

        $tokoAktif = null;
        foreach ($daftarToko as $toko) {
            if ((int) $toko['id_toko'] === $this->idToko) {
                $tokoAktif = $toko;
                break;
            }
        }

        $produk = $this->db->query("
            SELECT
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.harga_beli,
                b.harga_jual,
                b.stok_minimum,
                b.gambar,
                k.nama_kategori,
                s.nama_satuan,
                s.singkatan,
                COALESCE(SUM(CASE WHEN st.lokasi = 'Toko' THEN st.jumlah ELSE 0 END), 0) AS stok_toko,
                COALESCE(SUM(CASE WHEN st.lokasi = 'Gudang' THEN st.jumlah ELSE 0 END), 0) AS stok_gudang
            FROM barang b
            LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
            LEFT JOIN satuan s ON s.id_satuan = b.id_satuan
            LEFT JOIN stok st ON st.id_barang = b.id_barang AND st.id_toko = ?
            WHERE b.status_aktif = TRUE
            GROUP BY b.id_barang, b.kode_barang, b.nama_barang, b.harga_beli,
                     b.harga_jual, b.stok_minimum, b.gambar, k.nama_kategori,
                     s.nama_satuan, s.singkatan
            ORDER BY b.nama_barang ASC
        ", [$this->idToko])->getResultArray();

        $stokSemuaToko = [];
        $barisStokSemuaToko = $this->db->table('stok')
            ->select('id_toko, id_barang, lokasi, jumlah')
            ->get()->getResultArray();
        foreach ($barisStokSemuaToko as $barisStok) {
            $stokSemuaToko[(int) $barisStok['id_barang']][(int) $barisStok['id_toko']][strtolower($barisStok['lokasi'])] = (float) $barisStok['jumlah'];
        }

        $totalStok = 0;
        $totalStokToko = 0;
        $totalStokGudang = 0;
        $totalNilai = 0;
        $perluRestock = 0;
        $persediaan = [];
        $restock = [];
        $daftarKategori = [];

        foreach ($produk as $item) {
            $stokToko = (float) $item['stok_toko'];
            $stokGudang = (float) $item['stok_gudang'];
            $minimum = (float) $item['stok_minimum'];
            $total = $stokToko + $stokGudang;
            $totalStok += $total;
            $totalStokToko += $stokToko;
            $totalStokGudang += $stokGudang;
            $totalNilai += $total * (float) $item['harga_beli'];

            $kategori = $item['nama_kategori'] ?? 'Tanpa Kategori';
            $satuan = $item['singkatan'] ?: ($item['nama_satuan'] ?? '');
            $persediaan[] = [
                $item['nama_barang'],
                $item['kode_barang'],
                $kategori,
                $satuan,
                $stokToko,
                $stokGudang,
                $minimum,
                $item['gambar'] ?? '',
                (int) $item['id_barang'],
            ];

            if (!in_array($kategori, $daftarKategori, true)) {
                $daftarKategori[] = $kategori;
            }

            if ($total <= $minimum) {
                $perluRestock++;
                $status = $stokToko <= 0 ? 'Habis (Toko)' : 'Menipis';
                $restock[] = [
                    strtoupper(substr($item['nama_barang'], 0, 6)),
                    $item['nama_barang'],
                    'SKU: ' . $item['kode_barang'],
                    $kategori,
                    $stokToko . ' ' . $satuan,
                    $stokGudang . ' ' . $satuan,
                    $minimum . ' ' . $satuan,
                    $status,
                    $stokToko <= 0 ? 'red' : 'yellow',
                    'Pindahkan stok',
                    'btn-y',
                    'fa-right-left',
                ];
            }
        }

        $mutasi = $this->db->table('mutasi_stok m')
            ->select('m.*, b.kode_barang, b.nama_barang, p.nama_lengkap')
            ->join('barang b', 'b.id_barang = m.id_barang', 'left')
            ->join('pengguna p', 'p.id_pengguna = m.id_pengguna', 'left')
            ->where('m.id_toko', $this->idToko)
            ->orderBy('m.created_at', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        $riwayat = [];
        foreach ($mutasi as $m) {
            $jenis = (string) $m['jenis_mutasi'];
            $masuk = stripos($jenis, 'Masuk') !== false || stripos($jenis, 'Tambah') !== false;
            $riwayat[] = [
                date('d M Y H:i', strtotime($m['created_at'])),
                $m['kode_barang'] ?? '',
                $m['nama_barang'] ?? '',
                $jenis,
                $masuk ? 'p-green' : 'p-purple',
                $m['lokasi'],
                $masuk ? $m['jumlah'] : '-',
                $masuk ? '-' : $m['jumlah'],
                'Lihat stok saat ini',
                $m['nama_lengkap'] ?? 'Sistem',
            ];
        }

        $ringkasan = [
            'total_sku' => number_format(count($produk), 0, ',', '.'),
            'stok_toko' => number_format($totalStokToko, 2, ',', '.'),
            'stok_gudang' => number_format($totalStokGudang, 2, ',', '.'),
            'menipis' => number_format($perluRestock, 0, ',', '.'),
            'nilai' => number_format($totalNilai, 0, ',', '.'),
        ];

        return view('pemilik/persediaan/index', [
            'title' => 'Persediaan',
            'daftarToko' => $daftarToko,
            'tokoAktif' => $tokoAktif,
            'idTokoTerpilih' => $this->idToko,
            'idTokoTujuanDefault' => $idTokoTujuanDefault,
            'stokSemuaToko' => $stokSemuaToko,
            'produk' => $produk,
            'persediaan' => $persediaan,
            'restock' => $restock,
            'riwayat' => $riwayat,
            'ringkasan' => $ringkasan,
            'totalBaris' => count($persediaan),
            'jumlahHalaman' => max(1, (int) ceil(count($persediaan) / 10)),
            'daftarKategori' => $daftarKategori,
        ]);
    }

    public function sesuaikan()
    {
        $idBarang = $this->idBarangDariPost();
        $idToko = (int) ($this->request->getPost('id_toko') ?: $this->request->getGet('id_toko'));
        $lokasi = ucfirst(strtolower(trim((string) $this->request->getPost('lokasi'))));
        $jenis = ucfirst(strtolower(trim((string) $this->request->getPost('jenis'))));
        $jumlah = (float) ($this->request->getPost('jumlah') ?? $this->request->getPost('selisih'));
        $keterangan = trim((string) ($this->request->getPost('keterangan') ?? $this->request->getPost('catatan') ?? $this->request->getPost('alasan')));

        if (!$idBarang || !$this->tokoAktif($idToko) ||
            !in_array($lokasi, ['Toko', 'Gudang'], true) ||
            !in_array($jenis, ['Tambah', 'Kurang'], true) || $jumlah <= 0) {
            return redirect()->back()->with('error', 'Data penyesuaian tidak valid.');
        }

        $stok = $this->ambilStok($idToko, $idBarang, $lokasi);
        $stokSaatIni = (float) ($stok['jumlah'] ?? 0);

        if ($jenis === 'Kurang' && $jumlah > $stokSaatIni) {
            return redirect()->back()->with('error', 'Stok tidak mencukupi untuk dikurangi.');
        }

        $stokBaru = $jenis === 'Tambah' ? $stokSaatIni + $jumlah : $stokSaatIni - $jumlah;
        $this->db->transBegin();

        try {
            $this->simpanJumlahStok($idToko, $idBarang, $lokasi, $stokBaru);
            $this->db->table('mutasi_stok')->insert([
                'id_toko' => $idToko,
                'id_barang' => $idBarang,
                'lokasi' => $lokasi,
                'jenis_mutasi' => 'Penyesuaian ' . $jenis,
                'jumlah' => $jumlah,
                'tipe_referensi' => 'penyesuaian',
                'id_pengguna' => session('id_pengguna') ?: null,
                'keterangan' => $keterangan ?: 'Penyesuaian stok manual',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan penyesuaian stok.');
            }
            $this->db->transCommit();

            return redirect()->to('/pemilik/persediaan?id_toko=' . $idToko)
                ->with('success', 'Penyesuaian stok berhasil disimpan.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->back()->with('error', 'Penyesuaian gagal: ' . $e->getMessage());
        }
    }

    public function pindah()
    {
        $idBarang = $this->idBarangDariPost();
        $idTokoAsal = (int) $this->request->getPost('id_toko_asal');
        $idTokoTujuan = (int) $this->request->getPost('id_toko_tujuan');
        $lokasiAsal = ucfirst(strtolower(trim((string) $this->request->getPost('lokasi_asal'))));
        $lokasiTujuan = ucfirst(strtolower(trim((string) $this->request->getPost('lokasi_tujuan'))));
        $jumlah = (float) $this->request->getPost('jumlah');
        $keterangan = trim((string) ($this->request->getPost('keterangan') ?? $this->request->getPost('alasan')));

        if (
            !$idBarang ||
            !$this->tokoAktif($idTokoAsal) ||
            !$this->tokoAktif($idTokoTujuan) ||
            !in_array($lokasiAsal, ['Toko', 'Gudang'], true) ||
            !in_array($lokasiTujuan, ['Toko', 'Gudang'], true) ||
            ($idTokoAsal === $idTokoTujuan && $lokasiAsal === $lokasiTujuan) ||
            $jumlah <= 0
        ) {
            return redirect()->back()->with('error', 'Data transfer tidak valid.');
        }

        $stokAsal = $this->ambilStok($idTokoAsal, $idBarang, $lokasiAsal);
        $stokTujuan = $this->ambilStok($idTokoTujuan, $idBarang, $lokasiTujuan);
        $jumlahAsal = (float) ($stokAsal['jumlah'] ?? 0);
        $jumlahTujuan = (float) ($stokTujuan['jumlah'] ?? 0);

        if ($jumlahAsal < $jumlah) {
            return redirect()->back()->with('error', 'Stok lokasi asal tidak mencukupi.');
        }

        $waktu = date('Y-m-d H:i:s');
        $kodeTransfer = 'TRF-' . date('YmdHis') . '-' . random_int(10, 99);
        $idPengguna = session('id_pengguna') ?: null;

        $this->db->transBegin();

        try {
            // Jika toko asal dan tujuan sama, ini pemindahan lokasi
            // (contoh: Gudang ke Toko), bukan transfer antar toko.
            if ($idTokoAsal === $idTokoTujuan) {
                $this->simpanJumlahStok(
                    $idTokoAsal,
                    $idBarang,
                    $lokasiAsal,
                    $jumlahAsal - $jumlah
                );

                $this->simpanJumlahStok(
                    $idTokoTujuan,
                    $idBarang,
                    $lokasiTujuan,
                    $jumlahTujuan + $jumlah
                );

                $mutasiLokasi = [
                    [
                        $lokasiAsal,
                        'Pemindahan Keluar',
                        'Pemindahan stok dari ' . $lokasiAsal . ' ke ' . $lokasiTujuan
                    ],
                    [
                        $lokasiTujuan,
                        'Pemindahan Masuk',
                        'Pemindahan stok dari ' . $lokasiAsal . ' ke ' . $lokasiTujuan
                    ],
                ];

                foreach ($mutasiLokasi as $mutasi) {
                    $this->db->table('mutasi_stok')->insert([
                        'id_toko' => $idTokoAsal,
                        'id_barang' => $idBarang,
                        'lokasi' => $mutasi[0],
                        'jenis_mutasi' => $mutasi[1],
                        'jumlah' => $jumlah,
                        'tipe_referensi' => 'pemindahan_lokasi',
                        'id_pengguna' => $idPengguna,
                        'keterangan' => ($keterangan ?: $mutasi[2]) . ' (' . $kodeTransfer . ')',
                        'created_at' => $waktu,
                    ]);
                }

                $pesanSukses = 'Pemindahan stok dari ' . $lokasiAsal . ' ke ' . $lokasiTujuan . ' berhasil.';
            } else {
                // Jika toko berbeda, gunakan pencatatan transfer antar toko.
                $this->db->table('transfer_stok')->insert([
                    'kode_transfer' => $kodeTransfer,
                    'id_toko_asal' => $idTokoAsal,
                    'id_toko_tujuan' => $idTokoTujuan,
                    'status_transfer' => 'Selesai',
                    'id_pengguna_peminta' => $idPengguna,
                    'tanggal_permintaan' => $waktu,
                    'tanggal_pengiriman' => $waktu,
                    'tanggal_penerimaan' => $waktu,
                    'catatan' => $keterangan ?: 'Transfer persediaan antar toko',
                ]);

                if ($this->db->transStatus() === false) {
                    throw new \RuntimeException('Gagal menyimpan data transfer antar toko.');
                }

                $idTransfer = $this->db->insertID();

                $this->db->table('detail_transfer_stok')->insert([
                    'id_transfer' => $idTransfer,
                    'id_barang' => $idBarang,
                    'jumlah_diminta' => $jumlah,
                    'jumlah_dikirim' => $jumlah,
                    'jumlah_diterima' => $jumlah,
                    'selisih' => 0,
                    'keterangan' => $keterangan ?: null,
                ]);

                $this->simpanJumlahStok(
                    $idTokoAsal,
                    $idBarang,
                    $lokasiAsal,
                    $jumlahAsal - $jumlah
                );

                $this->simpanJumlahStok(
                    $idTokoTujuan,
                    $idBarang,
                    $lokasiTujuan,
                    $jumlahTujuan + $jumlah
                );

                foreach ([
                    [$idTokoAsal, $lokasiAsal, 'Transfer Keluar', 'Transfer ke toko ID ' . $idTokoTujuan],
                    [$idTokoTujuan, $lokasiTujuan, 'Transfer Masuk', 'Transfer dari toko ID ' . $idTokoAsal],
                ] as $mutasi) {
                    $this->db->table('mutasi_stok')->insert([
                        'id_toko' => $mutasi[0],
                        'id_barang' => $idBarang,
                        'lokasi' => $mutasi[1],
                        'jenis_mutasi' => $mutasi[2],
                        'jumlah' => $jumlah,
                        'tipe_referensi' => 'transfer_stok',
                        'id_referensi' => $idTransfer,
                        'id_pengguna' => $idPengguna,
                        'keterangan' => $mutasi[3] . ' (' . $kodeTransfer . ')',
                        'created_at' => $waktu,
                    ]);
                }

                $pesanSukses = 'Transfer stok antar toko berhasil dicatat.';
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan pemindahan stok.');
            }

            $this->db->transCommit();

            return redirect()->to('/pemilik/persediaan?id_toko=' . $idTokoAsal)
                ->with('success', $pesanSukses);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Pemindahan stok gagal: ' . $e->getMessage());

            return redirect()->back()->with(
                'error',
                'Pemindahan stok gagal: ' . $e->getMessage()
            );
        }
    }

    private function tokoAktif(int $idToko): bool
    {
        return $idToko > 0 && (bool) $this->db->table('toko')
            ->where('id_toko', $idToko)
            ->where('status_aktif', true)
            ->countAllResults();
    }

    private function ambilStok(int $idToko, int $idBarang, string $lokasi): ?array
    {
        return $this->db->table('stok')
            ->where('id_toko', $idToko)
            ->where('id_barang', $idBarang)
            ->where('lokasi', $lokasi)
            ->get()
            ->getRowArray();
    }

    private function simpanJumlahStok(int $idToko, int $idBarang, string $lokasi, float $jumlah): void
    {
        $stok = $this->ambilStok($idToko, $idBarang, $lokasi);

        if ($stok) {
            $this->db->table('stok')
                ->where('id_stok', $stok['id_stok'])
                ->update([
                    'jumlah' => $jumlah,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            return;
        }

        $this->db->table('stok')->insert([
            'id_toko' => $idToko,
            'id_barang' => $idBarang,
            'lokasi' => $lokasi,
            'jumlah' => $jumlah,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
