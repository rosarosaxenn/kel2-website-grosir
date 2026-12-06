<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use Throwable;

class Pembelian extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Membuat kode pembelian internal dengan pola yang sama seperti Karyawan.
     */
    private function kodePembelianBerikut(): string
    {
        $prefix = 'PO-' . date('Ymd') . '-';
        $jumlah = (int) $this->db->query(
            'SELECT COUNT(*) AS jumlah FROM pembelian WHERE kode_pembelian LIKE ?',
            [$prefix . '%']
        )->getRowArray()['jumlah'];

        return $prefix . str_pad((string) ($jumlah + 1), 2, '0', STR_PAD_LEFT);
    }

    // =====================================================
    // HALAMAN PEMBELIAN
    // =====================================================

    public function index()
    {
        try {
            // Ambil daftar toko aktif untuk dropdown.
            $toko = $this->db->table('toko')
                ->select('id_toko, nama_toko')
                ->where('status_aktif', true)
                ->orderBy('nama_toko', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($toko)) {
                throw new \RuntimeException('Belum ada toko aktif yang dapat dipilih.');
            }

            $idToko = (int) $this->request->getGet('id_toko');
            $daftarIdToko = array_column($toko, 'id_toko');

            if (!in_array($idToko, array_map('intval', $daftarIdToko), true)) {
                $idToko = (int) $toko[0]['id_toko'];
            }

            // RIWAYAT PEMBELIAN
            $pembelian = $this->db->table('pembelian p')
                ->select("
                    p.*,
                    s.nama_supplier,
                    (
                        SELECT STRING_AGG(DISTINCT d.lokasi_simpan, ',')
                        FROM detail_pembelian d
                        WHERE d.id_pembelian = p.id_pembelian
                    ) AS lokasi_penerimaan,
                    (
                        SELECT COUNT(*)
                        FROM detail_pembelian d
                        WHERE d.id_pembelian = p.id_pembelian
                    ) AS jumlah_item
                ", false)
                ->join(
                    'supplier s',
                    's.id_supplier = p.id_supplier',
                    'left'
                )
                ->where('p.id_toko', $idToko)
                ->orderBy('p.tanggal_pembelian', 'DESC')
                ->orderBy('p.id_pembelian', 'DESC')
                ->get();

            if ($pembelian === false) {
                throw new \RuntimeException(
                    'Gagal mengambil riwayat pembelian.'
                );
            }

            $pembelian = $pembelian->getResultArray();

            // DATA SUPPLIER
            $supplierQuery = $this->db->table('supplier')
                ->where('status_aktif', true)
                ->orderBy('nama_supplier', 'ASC')
                ->get();

            if ($supplierQuery === false) {
                throw new \RuntimeException(
                    'Gagal mengambil data supplier.'
                );
            }

            $supplier = $supplierQuery->getResultArray();

            // DATA BARANG
            $barangQuery = $this->db->table('barang b')
                ->select('
                    b.id_barang,
                    b.kode_barang,
                    b.nama_barang,
                    b.harga_beli,
                    b.id_satuan,
                    s.nama_satuan,
                    s.singkatan
                ')
                ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
                ->where('b.status_aktif', true)
                ->orderBy('b.nama_barang', 'ASC')
                ->get();

            if ($barangQuery === false) {
                throw new \RuntimeException(
                    'Gagal mengambil data barang.'
                );
            }

            $barang = $barangQuery->getResultArray();

            // TOTAL PEMBELIAN HARI INI
            $totalHariIniQuery = $this->db->table('pembelian')
                ->selectSum('total_pembelian', 'total')
                ->where('id_toko', $idToko)
                ->where('tanggal_pembelian', date('Y-m-d'))
                ->get();

            if ($totalHariIniQuery === false) {
                throw new \RuntimeException(
                    'Gagal menghitung pembelian hari ini.'
                );
            }

            $totalHariIni = $totalHariIniQuery->getRowArray();

            // TOTAL PEMBELIAN BULAN INI
            $totalBulanQuery = $this->db->table('pembelian')
                ->selectSum('total_pembelian', 'total')
                ->where('id_toko', $idToko)
                ->where(
                    'EXTRACT(YEAR FROM tanggal_pembelian) = ' . date('Y'),
                    null,
                    false
                )
                ->where(
                    'EXTRACT(MONTH FROM tanggal_pembelian) = ' . date('m'),
                    null,
                    false
                )
                ->get();

            if ($totalBulanQuery === false) {
                throw new \RuntimeException(
                    'Gagal menghitung total pembelian bulanan.'
                );
            }

            $totalBulan = $totalBulanQuery->getRowArray();

            $jumlahHariIni = $this->db->table('pembelian')
                ->where('id_toko', $idToko)
                ->where('tanggal_pembelian', date('Y-m-d'))
                ->countAllResults();

            $jumlahSupplier = $this->db->table('pembelian')
                ->where('id_toko', $idToko)
                ->where('id_supplier IS NOT NULL', null, false)
                ->where('EXTRACT(YEAR FROM tanggal_pembelian) = ' . date('Y'), null, false)
                ->where('EXTRACT(MONTH FROM tanggal_pembelian) = ' . date('m'), null, false)
                ->countAllResults();

            $namaTokoTerpilih = '';
            foreach ($toko as $itemToko) {
                if ((int) $itemToko['id_toko'] === $idToko) {
                    $namaTokoTerpilih = $itemToko['nama_toko'];
                    break;
                }
            }

            // JUMLAH TRANSAKSI BULAN INI
            $jumlahBulan = $this->db->table('pembelian')
                ->where('id_toko', $idToko)
                ->where(
                    'EXTRACT(YEAR FROM tanggal_pembelian) = ' . date('Y'),
                    null,
                    false
                )
                ->where(
                    'EXTRACT(MONTH FROM tanggal_pembelian) = ' . date('m'),
                    null,
                    false
                )
                ->countAllResults();

            // FAKTUR BELUM LUNAS
            $belumSelesai = $this->db->table('pembelian')
                ->where('id_toko', $idToko)
                ->where('status_pembayaran', 'Belum Lunas')
                ->countAllResults();

            // DETAIL FAKTUR TERPILIH
            $idFaktur = (int) $this->request->getGet('faktur');

            $fakturTerpilih = null;
            $detailTerpilih = [];

            if ($idFaktur > 0) {
                $fakturQuery = $this->db->table('pembelian p')
                    ->select("
                        p.*,
                        s.nama_supplier,
                        (
                            SELECT STRING_AGG(DISTINCT d.lokasi_simpan, ', ' ORDER BY d.lokasi_simpan)
                            FROM detail_pembelian d
                            WHERE d.id_pembelian = p.id_pembelian
                        ) AS lokasi_penerimaan
                    ", false)
                    ->join(
                        'supplier s',
                        's.id_supplier = p.id_supplier',
                        'left'
                    )
                    ->where('p.id_pembelian', $idFaktur)
                    ->where('p.id_toko', $idToko)
                    ->get();

                if ($fakturQuery === false) {
                    throw new \RuntimeException(
                        'Gagal mengambil detail faktur.'
                    );
                }

                $fakturTerpilih = $fakturQuery->getRowArray();

                if ($fakturTerpilih) {
                    $detailQuery = $this->db->table('detail_pembelian d')
                        ->select('d.*, b.nama_barang, b.kode_barang')
                        ->join(
                            'barang b',
                            'b.id_barang = d.id_barang'
                        )
                        ->where('d.id_pembelian', $idFaktur)
                        ->get();

                    if ($detailQuery === false) {
                        throw new \RuntimeException(
                            'Gagal mengambil detail barang pembelian.'
                        );
                    }

                    $detailTerpilih = $detailQuery->getResultArray();
                }
            }

            return view('pemilik/pembelian/index', [
                'title'             => 'Pembelian Barang',
                'toko'              => $toko,
                'idToko'            => $idToko,
                'namaTokoTerpilih'  => $namaTokoTerpilih,
                'jumlahHariIni'     => $jumlahHariIni,
                'jumlahSupplier'    => $jumlahSupplier,
                'pembelian'         => $pembelian,
                'supplier'          => $supplier,
                'barang'            => $barang,
                'totalHariIni'      => (float) ($totalHariIni['total'] ?? 0),
                'totalBulan'        => (float) ($totalBulan['total'] ?? 0),
                'jumlahBulan'       => $jumlahBulan,
                'belumSelesai'      => $belumSelesai,
                'totalFaktur'       => count($pembelian),
                'fakturTerpilih'    => $fakturTerpilih,
                'detailTerpilih'    => $detailTerpilih,
            ]);

        } catch (Throwable $e) {
            log_message(
                'error',
                'Halaman pembelian gagal: ' . $e->getMessage()
            );

            return redirect()->back()->with(
                'error',
                'Gagal memuat halaman pembelian: ' . $e->getMessage()
            );
        }
    }

    // =====================================================
    // SIMPAN PEMBELIAN
    // =====================================================

    public function simpan()
    {
        $idToko = (int) $this->request->getPost('id_toko');

        $tokoValid = $this->db->table('toko')
            ->where('id_toko', $idToko)
            ->where('status_aktif', true)
            ->countAllResults();

        if ($idToko <= 0 || !$tokoValid) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Pilih toko aktif yang valid sebelum menyimpan pembelian.');
        }

        // -------------------------------------------------
        // AMBIL DATA FORM
        // -------------------------------------------------

        $supplierId = $this->request->getPost('id_supplier');

        $tanggal = $this->request->getPost('tanggal_pembelian');

        $noFaktur = trim(
            (string) $this->request->getPost('no_faktur')
        );
        $jenisFaktur = (string) $this->request->getPost('jenis_faktur');
        $kodePembelian = $this->kodePembelianBerikut();

        if ($jenisFaktur === 'otomatis') {
            $noFaktur = 'FS-PO' . $kodePembelian;
        } elseif ($jenisFaktur !== 'manual') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Pilih penggunaan nomor faktur manual atau otomatis.');
        }

        $sumberInput = trim(
            (string) $this->request->getPost('sumber_pembelian')
        );

        $catatan = trim(
            (string) $this->request->getPost('catatan')
        );

        // STATUS PEMBAYARAN
        $pembayaran = $this->request->getPost('status_pembayaran');

        if (!$pembayaran) {
            $pembayaran = $this->request->getPost('metode_pembayaran');
        }

        // DATA BARANG
        $idBarang = $this->request->getPost('id_barang');
        $jumlah = $this->request->getPost('jumlah');
        $harga = $this->request->getPost('harga_beli');

        $kedaluwarsa = $this->request->getPost(
            'tanggal_kedaluwarsa'
        );

        $kondisi = $this->request->getPost('kondisi_barang');

        $lokasiInput = $this->request->getPost('lokasi_simpan');

        // -------------------------------------------------
        // VALIDASI DATA DASAR
        // -------------------------------------------------

        if (!$tanggal || !$noFaktur) {
            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Tanggal dan nomor faktur wajib diisi.'
                );
        }

        if (!is_array($idBarang) || count($idBarang) === 0) {
            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Tambahkan minimal satu barang pembelian.'
                );
        }

        // -------------------------------------------------
        // TENTUKAN SUMBER PEMBELIAN
        // DATABASE HANYA MENERIMA Supplier ATAU Pasar
        // -------------------------------------------------

        if ($sumberInput === 'Supplier' || $sumberInput === 'Pasar') {
            $sumber = $sumberInput;
        } else {
            // Jika supplier dipilih, sumber adalah Supplier.
            // Jika supplier kosong, sumber adalah Pasar.
            $sumber = !empty($supplierId)
                ? 'Supplier'
                : 'Pasar';
        }

        // Pembelian Supplier harus memiliki supplier.
        if ($sumber === 'Supplier' && empty($supplierId)) {
            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Pilih supplier untuk pembelian dari supplier.'
                );
        }

        // Pembelian Pasar tidak menggunakan supplier.
        if ($sumber === 'Pasar') {
            $supplierId = null;
        }

        // -------------------------------------------------
        // VALIDASI SUPPLIER
        // -------------------------------------------------

        if (!empty($supplierId)) {
            $supplierQuery = $this->db->table('supplier')
                ->where('id_supplier', (int) $supplierId)
                ->where('status_aktif', true)
                ->countAllResults();

            if (!$supplierQuery) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Supplier tidak ditemukan atau tidak aktif.'
                    );
            }
        }

        // -------------------------------------------------
        // NORMALISASI STATUS PEMBAYARAN
        // -------------------------------------------------

        if (in_array($pembayaran, ['Lunas', 'Tunai', 'Transfer'], true)) {
            $statusBayar = 'Lunas';

        } elseif (
            in_array($pembayaran, ['Belum Lunas', 'Tempo'], true)
        ) {
            $statusBayar = 'Belum Lunas';

        } else {
            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Pilih status pembayaran yang valid.'
                );
        }

        // -------------------------------------------------
        // SIAPKAN DATA DETAIL BARANG
        // -------------------------------------------------

        $items = [];
        $total = 0;

        foreach ($idBarang as $i => $id) {
            $id = (int) $id;

            $qty = (float) ($jumlah[$i] ?? 0);

            $hargaBeli = (float) ($harga[$i] ?? 0);

            $kondisiBarang = $kondisi[$i] ?? 'Baik';

            $tanggalExp = $kedaluwarsa[$i] ?? null;

            // LOKASI BISA BERUPA ARRAY ATAU SATU NILAI
            if (is_array($lokasiInput)) {
                $lokasiBarang = $lokasiInput[$i] ?? '';
            } else {
                $lokasiBarang = $lokasiInput ?? '';
            }

            // Validasi lokasi
            if (!in_array($lokasiBarang, ['Gudang', 'Toko'], true)) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Pilih lokasi penyimpanan untuk setiap barang.'
                    );
            }

            // Validasi barang dan jumlah
            if (
                $id <= 0 ||
                $qty <= 0 ||
                $hargaBeli < 0
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Periksa kembali barang, jumlah, dan harga beli.'
                    );
            }

            // Validasi kondisi
            if (!in_array($kondisiBarang, ['Baik', 'Rusak'], true)) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Kondisi barang tidak valid.'
                    );
            }

            // Pastikan barang tersedia
            $barangAda = $this->db->table('barang')
                ->where('id_barang', $id)
                ->where('status_aktif', true)
                ->countAllResults();

            if (!$barangAda) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Ada barang yang tidak ditemukan atau tidak aktif.'
                    );
            }

            $subtotal = $qty * $hargaBeli;

            $total += $subtotal;

            $items[] = [
                'id_barang'           => $id,
                'jumlah'              => $qty,
                'harga_beli'          => $hargaBeli,
                'subtotal'            => $subtotal,
                'tanggal_kedaluwarsa' => $tanggalExp ?: null,
                'kondisi_barang'      => $kondisiBarang,
                'lokasi_simpan'       => $lokasiBarang,
            ];
        }

        // -------------------------------------------------
        // MULAI TRANSAKSI DATABASE
        // -------------------------------------------------

        $this->db->transBegin();

        try {
            // ---------------------------------------------
            // INSERT PEMBELIAN
            // ---------------------------------------------

            $insertPembelian = $this->db->table('pembelian')
                ->insert([
                    'id_toko'           => $idToko,
                    'id_supplier'       => $supplierId
                        ? (int) $supplierId
                        : null,
                    'sumber_pembelian'  => $sumber,
                    'kode_pembelian'    => $kodePembelian,
                    'no_faktur'         => $noFaktur,
                    'tanggal_pembelian' => $tanggal,
                    'total_pembelian'   => $total,
                    'status_pembayaran' => $statusBayar,
                    'catatan'           => $catatan ?: null,
                    'created_at'        => date('Y-m-d H:i:s'),
                ]);

            if ($insertPembelian === false) {
                throw new \RuntimeException(
                    'Gagal menyimpan data utama pembelian.'
                );
            }

            // Ambil ID setelah INSERT berhasil
            $idPembelian = $this->db->insertID();

            if (!$idPembelian) {
                throw new \RuntimeException(
                    'ID pembelian tidak berhasil dibuat.'
                );
            }

            // ---------------------------------------------
            // SIMPAN DETAIL DAN PERBARUI STOK
            // ---------------------------------------------

            foreach ($items as $item) {

                // INSERT DETAIL PEMBELIAN
                $insertDetail = $this->db->table('detail_pembelian')
                    ->insert([
                        'id_pembelian'        => $idPembelian,
                        'id_barang'           => $item['id_barang'],
                        'jumlah'              => $item['jumlah'],
                        'harga_beli'          => $item['harga_beli'],
                        'subtotal'            => $item['subtotal'],
                        'tanggal_kedaluwarsa' => $item['tanggal_kedaluwarsa'],
                        'kondisi_barang'      => $item['kondisi_barang'],
                        'lokasi_simpan'       => $item['lokasi_simpan'],
                    ]);

                if ($insertDetail === false) {
                    throw new \RuntimeException(
                        'Gagal menyimpan detail barang pembelian.'
                    );
                }

                // Barang rusak tidak masuk stok siap jual.
                if ($item['kondisi_barang'] !== 'Baik') {
                    continue;
                }

                $lokasiBarang = $item['lokasi_simpan'];

                // -----------------------------------------
                // CEK STOK YANG SUDAH ADA
                // -----------------------------------------

                $stokQuery = $this->db->table('stok')
                    ->where('id_toko', $idToko)
                    ->where('id_barang', $item['id_barang'])
                    ->where('lokasi', $lokasiBarang)
                    ->get();

                if ($stokQuery === false) {
                    throw new \RuntimeException(
                        'Gagal membaca stok barang.'
                    );
                }

                $stok = $stokQuery->getRowArray();

                // -----------------------------------------
                // JIKA STOK ADA, TAMBAHKAN JUMLAHNYA
                // -----------------------------------------

                if ($stok) {
                    $stokBaru = (float) $stok['jumlah']
                        + (float) $item['jumlah'];

                    $updateStok = $this->db->table('stok')
                        ->where('id_stok', $stok['id_stok'])
                        ->update([
                            'jumlah'     => $stokBaru,
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);

                    if ($updateStok === false) {
                        throw new \RuntimeException(
                            'Gagal memperbarui jumlah stok.'
                        );
                    }

                } else {
                    // -------------------------------------
                    // JIKA BELUM ADA, BUAT DATA STOK BARU
                    // -------------------------------------

                    $insertStok = $this->db->table('stok')
                        ->insert([
                            'id_toko'    => $idToko,
                            'id_barang'  => $item['id_barang'],
                            'lokasi'     => $lokasiBarang,
                            'jumlah'     => $item['jumlah'],
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);

                    if ($insertStok === false) {
                        throw new \RuntimeException(
                            'Gagal membuat data stok baru.'
                        );
                    }
                }

                // -----------------------------------------
                // CATAT MUTASI STOK
                // -----------------------------------------

                $insertMutasi = $this->db->table('mutasi_stok')
                    ->insert([
                        'id_toko'        => $idToko,
                        'id_barang'      => $item['id_barang'],
                        'lokasi'         => $lokasiBarang,
                        'jenis_mutasi'   => 'Pembelian Masuk',
                        'jumlah'         => $item['jumlah'],
                        'tipe_referensi' => 'pembelian',
                        'id_referensi'   => $idPembelian,
                        'keterangan'     => 'Pembelian faktur ' . $noFaktur,
                        'created_at'     => date('Y-m-d H:i:s'),
                    ]);

                if ($insertMutasi === false) {
                    throw new \RuntimeException(
                        'Gagal mencatat mutasi stok.'
                    );
                }
            }

            // ---------------------------------------------
            // PERIKSA STATUS TRANSAKSI
            // ---------------------------------------------

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException(
                    'Transaksi database gagal.'
                );
            }

            // ---------------------------------------------
            // COMMIT
            // ---------------------------------------------

            $this->db->transCommit();

            return redirect()
                ->to(site_url('pemilik/pembelian') . '?id_toko=' . $idToko)
                ->with(
                    'success',
                    'Pembelian berhasil disimpan dan stok berhasil diperbarui.'
                );

        } catch (Throwable $e) {

            // Batalkan seluruh perubahan jika ada kegagalan.
            $this->db->transRollback();

            log_message(
                'error',
                'Pembelian gagal: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Gagal menyimpan pembelian: ' . $e->getMessage()
                );
        }
    }

    // =====================================================
    // DETAIL PEMBELIAN
    // =====================================================

    public function detail($id = null)
    {
        $id = (int) $id;
        $idToko = (int) $this->request->getGet('id_toko');

        if ($id <= 0) {
            return redirect()
                ->to(site_url('pemilik/pembelian'))
                ->with('error', 'ID pembelian tidak valid.');
        }

        try {
            $tokoValid = $this->db->table('toko')
                ->where('id_toko', $idToko)
                ->where('status_aktif', true)
                ->countAllResults();

            if (!$tokoValid) {
                return redirect()->to(site_url('pemilik/pembelian'))
                    ->with('error', 'Pilih toko aktif terlebih dahulu.');
            }

            $fakturQuery = $this->db->table('pembelian p')
                ->select('p.*, s.nama_supplier')
                ->join(
                    'supplier s',
                    's.id_supplier = p.id_supplier',
                    'left'
                )
                ->where('p.id_pembelian', $id)
                ->where('p.id_toko', $idToko)
                ->get();

            if ($fakturQuery === false) {
                throw new \RuntimeException(
                    'Gagal mengambil data faktur.'
                );
            }

            $faktur = $fakturQuery->getRowArray();

            if (!$faktur) {
                return redirect()
                    ->to(site_url('pemilik/pembelian'))
                    ->with('error', 'Data pembelian tidak ditemukan.');
            }

            $detailQuery = $this->db->table('detail_pembelian d')
                ->select('d.*, b.nama_barang, b.kode_barang')
                ->join(
                    'barang b',
                    'b.id_barang = d.id_barang'
                )
                ->where('d.id_pembelian', $id)
                ->get();

            if ($detailQuery === false) {
                throw new \RuntimeException(
                    'Gagal mengambil detail barang.'
                );
            }

            $detail = $detailQuery->getResultArray();

            return view('pemilik/pembelian/detail', [
                'title'  => 'Detail Pembelian',
                'idToko' => $idToko,
                'faktur' => $faktur,
                'detail' => $detail,
            ]);

        } catch (Throwable $e) {
            log_message(
                'error',
                'Detail pembelian gagal: ' . $e->getMessage()
            );

            return redirect()
                ->to(site_url('pemilik/pembelian'))
                ->with(
                    'error',
                    'Gagal membuka detail pembelian.'
                );
        }
    }

    // =====================================================
    // EKSPOR LAPORAN PEMBELIAN KE PDF
    // =====================================================

    public function eksporPdf()
    {
        $idToko = (int) $this->request->getGet('id_toko');

        try {
            $toko = $this->db->table('toko')
                ->select('id_toko, nama_toko, alamat, no_telepon')
                ->where('id_toko', $idToko)
                ->where('status_aktif', true)
                ->get()
                ->getRowArray();

            if (!$toko) {
                return redirect()->to(site_url('pemilik/pembelian'))
                    ->with('error', 'Toko tidak ditemukan atau tidak aktif.');
            }

            $pembelian = $this->db->table('pembelian p')
                ->select('p.*, s.nama_supplier')
                ->join('supplier s', 's.id_supplier = p.id_supplier', 'left')
                ->where('p.id_toko', $idToko)
                ->orderBy('p.tanggal_pembelian', 'DESC')
                ->orderBy('p.id_pembelian', 'DESC')
                ->get()
                ->getResultArray();

            $totalKeseluruhan = 0;
            foreach ($pembelian as &$p) {
                $p['items'] = $this->db->table('detail_pembelian d')
                    ->select('d.jumlah, d.harga_beli, d.subtotal, d.kondisi_barang, d.lokasi_simpan, b.nama_barang, b.kode_barang, sa.singkatan')
                    ->join('barang b', 'b.id_barang = d.id_barang')
                    ->join('satuan sa', 'sa.id_satuan = b.id_satuan', 'left')
                    ->where('d.id_pembelian', (int) $p['id_pembelian'])
                    ->orderBy('d.id_detail_pembelian', 'ASC')
                    ->get()
                    ->getResultArray();

                $totalKeseluruhan += (float) $p['total_pembelian'];
            }
            unset($p);

            $html = view('pemilik/pembelian/pdf_laporan', [
                'toko' => $toko,
                'pembelian' => $pembelian,
                'totalKeseluruhan' => $totalKeseluruhan,
                'tanggalCetak' => date('d/m/Y H:i'),
            ]);

            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="laporan-pembelian-' . $idToko . '-' . date('Ymd-His') . '.pdf"')
                ->setBody($dompdf->output());

        } catch (Throwable $e) {
            log_message('error', 'Ekspor PDF pembelian gagal: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/pembelian') . '?id_toko=' . $idToko)
                ->with('error', 'Laporan pembelian gagal dibuat. Periksa log aplikasi.');
        }
    }

    // =====================================================
    // CETAK STRUK PEMBELIAN KE PDF
    // =====================================================

    public function strukPdf($id = null)
    {
        $id = (int) $id;
        $idToko = (int) $this->request->getGet('id_toko');

        if ($id <= 0 || $idToko <= 0) {
            return redirect()->to(site_url('pemilik/pembelian'))
                ->with('error', 'Data struk pembelian tidak valid.');
        }

        try {
            $faktur = $this->db->table('pembelian p')
                ->select('p.*, s.nama_supplier, s.nama_kontak, s.no_telepon AS telepon_supplier, t.nama_toko, t.alamat AS alamat_toko, t.no_telepon AS telepon_toko')
                ->join('supplier s', 's.id_supplier = p.id_supplier', 'left')
                ->join('toko t', 't.id_toko = p.id_toko')
                ->where('p.id_pembelian', $id)
                ->where('p.id_toko', $idToko)
                ->get()
                ->getRowArray();

            if (!$faktur) {
                return redirect()->to(site_url('pemilik/pembelian') . '?id_toko=' . $idToko)
                    ->with('error', 'Faktur pembelian tidak ditemukan.');
            }

            $detail = $this->db->table('detail_pembelian d')
                ->select('d.jumlah, d.harga_beli, d.subtotal, d.tanggal_kedaluwarsa, d.kondisi_barang, d.lokasi_simpan, b.nama_barang, b.kode_barang, sa.singkatan')
                ->join('barang b', 'b.id_barang = d.id_barang')
                ->join('satuan sa', 'sa.id_satuan = b.id_satuan', 'left')
                ->where('d.id_pembelian', $id)
                ->orderBy('d.id_detail_pembelian', 'ASC')
                ->get()
                ->getResultArray();

            $html = view('pemilik/pembelian/pdf_struk', [
                'faktur' => $faktur,
                'detail' => $detail,
            ]);

            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A5', 'portrait');
            $dompdf->render();

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="struk-pembelian-' . $id . '.pdf"')
                ->setBody($dompdf->output());

        } catch (Throwable $e) {
            log_message('error', 'Cetak PDF struk pembelian gagal: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/pembelian') . '?id_toko=' . $idToko)
                ->with('error', 'Struk pembelian gagal dibuat. Periksa log aplikasi.');
        }
    }

}
