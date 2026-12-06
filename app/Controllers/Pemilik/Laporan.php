<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\PenjualanModel;
use App\Models\DetailPenjualanModel;
use App\Models\DetailPembelianModel;
use App\Models\DetailPesananModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class Laporan extends BaseController
{
    protected $db;
    protected $penjualanModel;
    protected $detailPenjualanModel;
    protected $detailPembelianModel;
    protected $detailPesananModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->penjualanModel = new PenjualanModel();
        $this->detailPenjualanModel = new DetailPenjualanModel();
        $this->detailPembelianModel = new DetailPembelianModel();
        $this->detailPesananModel = new DetailPesananModel();
    }

    private function tokoId(): int
    {
        $idToko = (int) (session()->get('id_toko') ?? 0);
        if ($idToko > 0) {
            return $idToko;
        }

        $toko = $this->db->table('toko')
            ->select('id_toko')
            ->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')
            ->get()->getRowArray();

        return (int) ($toko['id_toko'] ?? 0);
    }

    /**
     * Semua filter periode diproses di server agar halaman dan PDF
     * selalu menggunakan rentang tanggal yang identik.
     */
    private function periode(): array
    {
        $jenis = (string) ($this->request->getGet('periode') ?? 'bulanan');
        $tanggal = (string) ($this->request->getGet('tanggal') ?? date('Y-m-d'));
        $bulan = (string) ($this->request->getGet('bulan') ?? date('Y-m'));
        $tahun = (string) ($this->request->getGet('tahun') ?? date('Y'));
        $awalInput = (string) ($this->request->getGet('tanggal_mulai') ?? '');
        $akhirInput = (string) ($this->request->getGet('tanggal_akhir') ?? '');
        // Kompatibilitas dengan parameter lama yang memakai awal dan akhir.
        if ($awalInput === '' && $akhirInput === '') {
            $awalLama = (string) ($this->request->getGet('awal') ?? '');
            $akhirLama = (string) ($this->request->getGet('akhir') ?? '');
            if ($awalLama !== '' || $akhirLama !== '') {
                $awalInput = $awalLama;
                $akhirInput = $akhirLama;
                $jenis = 'rentang';
            }
        }

        $validDate = static function (string $value): bool {
            $d = \DateTime::createFromFormat('!Y-m-d', $value);
            return $d && $d->format('Y-m-d') === $value;
        };

        switch ($jenis) {
            case 'harian':
                if (!$validDate($tanggal)) $tanggal = date('Y-m-d');
                $awal = $akhir = $tanggal;
                break;

            case 'mingguan':
                if (!$validDate($tanggal)) $tanggal = date('Y-m-d');
                $ts = strtotime($tanggal);
                $awal = date('Y-m-d', strtotime('monday this week', $ts));
                $akhir = date('Y-m-d', strtotime('sunday this week', $ts));
                break;

            case 'tahunan':
                if (!preg_match('/^\d{4}$/', $tahun)) $tahun = date('Y');
                $awal = $tahun . '-01-01';
                $akhir = $tahun . '-12-31';
                break;

            case 'rentang':
                if (!$validDate($awalInput) || !$validDate($akhirInput) || $awalInput > $akhirInput) {
                    $awal = date('Y-m-01');
                    $akhir = date('Y-m-d');
                    $jenis = 'rentang';
                } else {
                    $awal = $awalInput;
                    $akhir = $akhirInput;
                }
                break;

            case 'bulanan':
            default:
                if (!preg_match('/^\d{4}-\d{2}$/', $bulan) ||
                    !checkdate((int) substr($bulan, 5, 2), 1, (int) substr($bulan, 0, 4))) {
                    $bulan = date('Y-m');
                }
                $awal = $bulan . '-01';
                $akhir = date('Y-m-t', strtotime($awal));
                $jenis = 'bulanan';
                break;
        }

        $labelJenis = [
            'harian' => 'Harian',
            'mingguan' => 'Mingguan',
            'bulanan' => 'Bulanan',
            'tahunan' => 'Tahunan',
            'rentang' => 'Rentang Tanggal',
        ];

        return [
            'jenisPeriode' => $jenis,
            'tanggal' => $tanggal,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'awal' => $awal,
            'akhir' => $akhir,
            'labelJenisPeriode' => $labelJenis[$jenis] ?? 'Bulanan',
            'labelPeriode' => date('d/m/Y', strtotime($awal)) . ' sampai ' . date('d/m/Y', strtotime($akhir)),
        ];
    }

    private function dataDasar(): array
    {
        $periode = $this->periode();
        $idToko = $this->tokoId();

        $builder = $this->db->table('penjualan p')
            ->select('
                p.id_penjualan, p.no_nota, p.tanggal_penjualan,
                p.subtotal, p.pembulatan, p.total_belanja,
                p.metode_pembayaran, p.status_penjualan,
                p.id_toko, pl.nama_pelanggan
            ')
            ->join('pelanggan pl', 'pl.id_pelanggan = p.id_pelanggan', 'left')
            ->where('p.tanggal_penjualan >=', $periode['awal'] . ' 00:00:00')
            ->where('p.tanggal_penjualan <', date('Y-m-d', strtotime($periode['akhir'] . ' +1 day')) . ' 00:00:00');

        if ($idToko > 0) {
            $builder->where('p.id_toko', $idToko);
        }

        $metode = trim((string) ($this->request->getGet('metode') ?? ''));
        if ($metode !== '') {
            $builder->where('p.metode_pembayaran', $metode);
        }

        $daftar = $builder->orderBy('p.tanggal_penjualan', 'DESC')->get()->getResultArray();

        $totalPendapatan = 0;
        $totalTunai = 0;
        $totalNonTunai = 0;
        $totalItem = 0;

        foreach ($daftar as &$row) {
            $detail = $this->ambilDetailPenjualan((int) $row['id_penjualan']);
            $row['detail_barang'] = is_array($detail) ? $detail : [];
            $row['jumlah_item'] = 0;

            foreach ($row['detail_barang'] as $item) {
                $row['jumlah_item'] += (float) ($item['jumlah'] ?? 0);
            }

            $totalPendapatan += (float) ($row['total_belanja'] ?? 0);
            $totalItem += $row['jumlah_item'];

            $metodeBayar = strtolower((string) ($row['metode_pembayaran'] ?? ''));
            if (in_array($metodeBayar, ['tunai', 'cash'], true)) {
                $totalTunai += (float) ($row['total_belanja'] ?? 0);
            } else {
                $totalNonTunai += (float) ($row['total_belanja'] ?? 0);
            }
        }
        unset($row);

        $totalTransaksi = count($daftar);

        return array_merge($periode, [
            'idToko' => $idToko,
            'daftarPenjualan' => $daftar,
            'totalPendapatan' => $totalPendapatan,
            'totalTransaksi' => $totalTransaksi,
            'rataTransaksi' => $totalTransaksi > 0 ? $totalPendapatan / $totalTransaksi : 0,
            'totalTunai' => $totalTunai,
            'totalNonTunai' => $totalNonTunai,
            'totalItem' => $totalItem,
            'metodeTerpilih' => $metode,
        ]);
    }

    public function index()
    {
        $periode = $this->periode();
        $idToko = $this->tokoId();

        $penjualanQ = $this->db->table('penjualan')
            ->select('COUNT(id_penjualan) AS total_transaksi, COALESCE(SUM(total_belanja), 0) AS total_pendapatan, COALESCE(AVG(total_belanja), 0) AS rata_transaksi')
            ->where('tanggal_penjualan >=', $periode['awal'] . ' 00:00:00')
            ->where('tanggal_penjualan <', date('Y-m-d', strtotime($periode['akhir'] . ' +1 day')) . ' 00:00:00');
        $pembelianQ = $this->db->table('pembelian')
            ->select('COUNT(id_pembelian) AS total_faktur, COALESCE(SUM(total_pembelian), 0) AS total_pembelian')
            ->where('tanggal_pembelian >=', $periode['awal'])
            ->where('tanggal_pembelian <=', $periode['akhir']);
        if ($idToko > 0) {
            $penjualanQ->where('id_toko', $idToko);
            $pembelianQ->where('id_toko', $idToko);
        }

        $stokQ = $this->db->table('stok')
            ->select('COUNT(DISTINCT id_barang) AS jumlah_produk_stok, COALESCE(SUM(jumlah), 0) AS total_stok');
        if ($idToko > 0) $stokQ->where('id_toko', $idToko);

        $kritisQ = $this->db->table('barang b')
            ->select('COUNT(DISTINCT b.id_barang) AS total_kritis')
            ->join('stok s', 's.id_barang = b.id_barang', 'left')
            ->where('b.status_aktif', true)
            ->groupStart()->where('s.jumlah <= b.stok_minimum')->orWhere('s.jumlah IS NULL')->groupEnd();
        if ($idToko > 0) $kritisQ->where('s.id_toko', $idToko);

        $data = [
            'awal' => $periode['awal'], 'akhir' => $periode['akhir'],
            'penjualan' => $penjualanQ->get()->getRowArray(),
            'pembelian' => $pembelianQ->get()->getRowArray(),
            'produk' => $this->db->table('barang')->select('COUNT(id_barang) AS total_produk')->where('status_aktif', true)->get()->getRowArray(),
            'stok' => $stokQ->get()->getRowArray(),
            'kritis' => $kritisQ->get()->getRowArray(),
            'utang' => $this->db->table('pelanggan')->select('COALESCE(SUM(batas_utang), 0) AS total_batas_utang')->get()->getRowArray(),
            'title' => 'Laporan Bisnis',
        ];
        return view('Pemilik/Laporan/index', $data);
    }

    public function penjualan()
    {
        $data = $this->dataDasar();
        $jumlahSelesai = 0;
        foreach ($data['daftarPenjualan'] as $row) {
            if (strcasecmp((string) ($row['status_penjualan'] ?? ''), 'Selesai') === 0) {
                $jumlahSelesai++;
            }
        }

        $data['persenSelesai'] = $data['totalTransaksi'] > 0
            ? round(($jumlahSelesai / $data['totalTransaksi']) * 100) : null;
        $data['title'] = 'Laporan Penjualan';

        return view('Pemilik/Laporan/penjualan', $data);
    }

    /**
     * Halaman laporan pembelian.
     * Filter yang sama digunakan oleh halaman, CSV, dan PDF.
     */
    private function dataLaporanPembelian(): array
    {
        $idToko = $this->tokoId();

        $tanggalMulai = trim((string) ($this->request->getGet('tanggal_mulai') ?? ''));
        $tanggalAkhir = trim((string) ($this->request->getGet('tanggal_akhir') ?? ''));
        $sumber = trim((string) ($this->request->getGet('sumber') ?? ''));
        $supplier = trim((string) ($this->request->getGet('supplier') ?? ''));
        $statusPembayaran = trim((string) ($this->request->getGet('status_pembayaran') ?? ''));

        $validDate = static function (string $value): bool {
            $date = \DateTime::createFromFormat('!Y-m-d', $value);
            return $date && $date->format('Y-m-d') === $value;
        };

        // Default halaman laporan adalah bulan berjalan.
        if ($tanggalMulai === '' && $tanggalAkhir === '') {
            $tanggalMulai = date('Y-m-01');
            $tanggalAkhir = date('Y-m-d');
        } elseif (!$validDate($tanggalMulai) || !$validDate($tanggalAkhir) || $tanggalMulai > $tanggalAkhir) {
            throw new \InvalidArgumentException('Rentang tanggal pembelian tidak valid.');
        }

        $builder = $this->db->table('pembelian p')
            ->select("
                p.*,
                s.nama_supplier,
                (
                    SELECT COUNT(*)
                    FROM detail_pembelian d
                    WHERE d.id_pembelian = p.id_pembelian
                ) AS jumlah_item
            ", false)
            ->join('supplier s', 's.id_supplier = p.id_supplier', 'left')
            ->where('p.tanggal_pembelian >=', $tanggalMulai)
            ->where('p.tanggal_pembelian <', date('Y-m-d', strtotime($tanggalAkhir . ' +1 day')));

        if ($idToko > 0) {
            $builder->where('p.id_toko', $idToko);
        }
        if ($sumber !== '') {
            $builder->where('p.sumber_pembelian', $sumber);
        }
        if ($supplier !== '' && ctype_digit($supplier)) {
            $builder->where('p.id_supplier', (int) $supplier);
        }
        if ($statusPembayaran !== '') {
            $builder->where('p.status_pembayaran', $statusPembayaran);
        }

        $daftar = $builder
            ->orderBy('p.tanggal_pembelian', 'DESC')
            ->orderBy('p.id_pembelian', 'DESC')
            ->get()
            ->getResultArray();

        $totalPembelian = 0;
        $totalBarangMasuk = 0;
        $detailTerpilih = [];
        $pembelianTerpilih = null;
        $idDetail = trim((string) ($this->request->getGet('detail') ?? ''));

        foreach ($daftar as &$row) {
            $detail = $this->db->table('detail_pembelian d')
                ->select('
                    d.*,
                    b.kode_barang,
                    b.nama_barang,
                    s.nama_satuan,
                    s.singkatan
                ')
                ->join('barang b', 'b.id_barang = d.id_barang', 'left')
                ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
                ->where('d.id_pembelian', (int) $row['id_pembelian'])
                ->orderBy('d.id_detail_pembelian', 'ASC')
                ->get()
                ->getResultArray();

            $row['detail_barang'] = $detail;
            $row['jumlah_item'] = count($detail);
            $row['total_jumlah_barang'] = array_sum(array_map(
                static fn($item) => (float) ($item['jumlah'] ?? 0),
                $detail
            ));

            $totalPembelian += (float) ($row['total_pembelian'] ?? 0);
            $totalBarangMasuk += $row['total_jumlah_barang'];

            if ($idDetail !== '' && (string) $row['id_pembelian'] === $idDetail) {
                $pembelianTerpilih = $row;
                $detailTerpilih = $detail;
            }
        }
        unset($row);

        $supplierQuery = $this->db->table('supplier')
            ->select('id_supplier, nama_supplier')
            ->orderBy('nama_supplier', 'ASC')
            ->get()
            ->getResultArray();

        $belumSelesai = 0;
        foreach ($daftar as $row) {
            $statusTerima = strtolower(trim((string) ($row['status_penerimaan'] ?? '')));
            $statusBayar = strtolower(trim((string) ($row['status_pembayaran'] ?? '')));
            if (
                ($statusTerima !== '' && $statusTerima !== 'diterima lengkap') ||
                ($statusBayar !== '' && $statusBayar !== 'lunas')
            ) {
                $belumSelesai++;
            }
        }

        return [
            'awal' => $tanggalMulai,
            'akhir' => $tanggalAkhir,
            'filter' => [
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_akhir' => $tanggalAkhir,
                'sumber' => $sumber,
                'supplier' => $supplier,
                'status_pembayaran' => $statusPembayaran,
            ],
            'daftarPembelian' => $daftar,
            'daftarSupplier' => $supplierQuery,
            'totalPembelian' => $totalPembelian,
            'totalFaktur' => count($daftar),
            'totalBarangMasuk' => $totalBarangMasuk,
            'pembelianBelumSelesai' => $belumSelesai,
            'pembelianTerpilih' => $pembelianTerpilih,
            'detailPembelian' => $detailTerpilih,
            'title' => 'Laporan Pembelian',
        ];
    }

    public function pembelian()
    {
        try {
            return view(
                'Pemilik/Laporan/pembelian',
                $this->dataLaporanPembelian()
            );
        } catch (\Throwable $e) {
            log_message('error', 'Laporan pembelian gagal dimuat: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Laporan pembelian gagal dimuat. Periksa log aplikasi.');
        }
    }

    /**
     * CSV berisi satu baris untuk setiap barang pada setiap faktur.
     * Filter tanggal, sumber, supplier, dan status sama dengan halaman laporan.
     */
    public function eksporPembelianCsv()
    {
        try {
            $data = $this->dataLaporanPembelian();
            $filename = 'laporan-pembelian-' . $data['awal'] . '-sampai-' . $data['akhir'] . '.csv';
            $stream = fopen('php://temp', 'r+');

            // BOM UTF-8 agar karakter Indonesia terbaca benar di Excel.
            fwrite($stream, "\xEF\xBB\xBF");

            fputcsv($stream, [
                'No Faktur',
                'Tanggal Pembelian',
                'Sumber Pembelian',
                'Nama Supplier',
                'Status Penerimaan',
                'Status Pembayaran',
                'Kode Barang',
                'Nama Barang',
                'Jumlah',
                'Satuan',
                'Harga Beli',
                'Subtotal Barang',
                'Tanggal Kedaluwarsa',
                'Kondisi Barang',
                'Lokasi Simpan',
                'Total Faktur',
            ], ';');

            foreach ($data['daftarPembelian'] as $faktur) {
                $items = $faktur['detail_barang'] ?? [];
                if (empty($items)) {
                    $items = [[]];
                }

                foreach ($items as $item) {
                    fputcsv($stream, [
                        $faktur['no_faktur'] ?? '',
                        $faktur['tanggal_pembelian'] ?? '',
                        $faktur['sumber_pembelian'] ?? '',
                        $faktur['nama_supplier'] ?? '',
                        $faktur['status_penerimaan'] ?? '',
                        $faktur['status_pembayaran'] ?? '',
                        $item['kode_barang'] ?? '',
                        $item['nama_barang'] ?? '',
                        $item['jumlah'] ?? '',
                        $item['singkatan'] ?? $item['nama_satuan'] ?? '',
                        $item['harga_beli'] ?? '',
                        $item['subtotal'] ?? '',
                        $item['tanggal_kedaluwarsa'] ?? '',
                        $item['kondisi_barang'] ?? '',
                        $item['lokasi_simpan'] ?? '',
                        $faktur['total_pembelian'] ?? 0,
                    ], ';');
                }
            }

            rewind($stream);
            $csv = stream_get_contents($stream);
            fclose($stream);

            return $this->response
                ->download($filename, $csv)
                ->setFileName($filename);
        } catch (\Throwable $e) {
            log_message('error', 'Ekspor CSV pembelian gagal: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody('Gagal membuat CSV laporan pembelian. Periksa log aplikasi.');
        }
    }

    /**
     * PDF dibuat dari template laporan, bukan dari screenshot atau print halaman web.
     */
    public function eksporPembelianPdf()
    {
        try {
            if (!class_exists(Dompdf::class)) {
                return $this->response->setStatusCode(500)
                    ->setBody('Dompdf belum tersedia. Jalankan composer require dompdf/dompdf.');
            }

            $template = APPPATH . 'Views/Pemilik/Laporan/pdf-pembelian.php';
            if (!is_file($template)) {
                return $this->response->setStatusCode(500)
                    ->setBody('Template pdf-pembelian.php tidak ditemukan di app/Views/Pemilik/Laporan/.');
            }

            $data = $this->dataLaporanPembelian();
            $html = view('Pemilik/Laporan/pdf-pembelian', $data);

            $options = new Options();
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isHtml5ParserEnabled', true);

            $pdf = new Dompdf($options);
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4', 'landscape');
            $pdf->render();

            $filename = 'laporan-pembelian-' . $data['awal'] . '-sampai-' . $data['akhir'] . '.pdf';
            $output = $pdf->output();

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
                ->setHeader('Content-Length', (string) strlen($output))
                ->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate')
                ->setBody($output);
        } catch (\Throwable $e) {
            log_message('error', 'Ekspor PDF pembelian gagal: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody('Gagal membuat PDF laporan pembelian. Periksa log aplikasi.');
        }
    }

    /**
     * Menyiapkan satu sumber data untuk halaman, CSV, dan PDF laporan persediaan.
     * Filter yang tersedia: toko, kategori, lokasi penyimpanan, dan kondisi stok.
     */
    private function dataLaporanPersediaan(): array
    {
        $daftarToko = $this->db->table('toko')
            ->select('id_toko, nama_toko')
            ->where('status_aktif', true)
            ->orderBy('nama_toko', 'ASC')
            ->get()
            ->getResultArray();

        $idTokoDefault = $this->tokoId();
        $idTokoDiminta = (int) ($this->request->getGet('id_toko') ?? 0);
        $idTokoValid = array_map('intval', array_column($daftarToko, 'id_toko'));

        $idToko = in_array($idTokoDiminta, $idTokoValid, true)
            ? $idTokoDiminta
            : (in_array($idTokoDefault, $idTokoValid, true)
                ? $idTokoDefault
                : (int) ($idTokoValid[0] ?? 0));

        $kategori = trim((string) ($this->request->getGet('kategori') ?? ''));
        $lokasi = trim((string) ($this->request->getGet('lokasi') ?? ''));
        $kondisi = trim((string) ($this->request->getGet('kondisi') ?? ''));

        if (!in_array($lokasi, ['', 'Toko', 'Gudang'], true)) {
            $lokasi = '';
        }
        if (!in_array($kondisi, ['', 'Aman', 'Menipis', 'Kritis'], true)) {
            $kondisi = '';
        }

        $builder = $this->db->table('barang b')
            ->select("
                b.id_barang,
                b.id_kategori,
                b.kode_barang,
                b.nama_barang,
                b.stok_minimum,
                k.nama_kategori,
                s.nama_satuan,
                s.singkatan,
                COALESCE(SUM(CASE WHEN st.lokasi = 'Toko' THEN st.jumlah ELSE 0 END), 0) AS stok_toko,
                COALESCE(SUM(CASE WHEN st.lokasi = 'Gudang' THEN st.jumlah ELSE 0 END), 0) AS stok_gudang
            ", false)
            ->join('kategori k', 'k.id_kategori = b.id_kategori', 'left')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->join('stok st', 'st.id_barang = b.id_barang AND st.id_toko = ' . (int) $idToko, 'left')
            ->where('b.status_aktif', true);

        if ($kategori !== '' && ctype_digit($kategori)) {
            $builder->where('b.id_kategori', (int) $kategori);
        }

        $daftarStok = $builder
            ->groupBy([
                'b.id_barang', 'b.id_kategori', 'b.kode_barang', 'b.nama_barang',
                'b.stok_minimum', 'k.nama_kategori', 's.nama_satuan', 's.singkatan'
            ])
            ->orderBy('k.nama_kategori', 'ASC')
            ->orderBy('b.nama_barang', 'ASC')
            ->get()
            ->getResultArray();

        // Kondisi dihitung berdasarkan lokasi yang sedang dipilih.
        $hasil = [];
        foreach ($daftarStok as $item) {
            $stokToko = (float) ($item['stok_toko'] ?? 0);
            $stokGudang = (float) ($item['stok_gudang'] ?? 0);
            $stokDinilai = $lokasi === 'Toko'
                ? $stokToko
                : ($lokasi === 'Gudang' ? $stokGudang : $stokToko + $stokGudang);
            $minimum = (float) ($item['stok_minimum'] ?? 0);

            if ($stokDinilai <= 0) {
                $status = 'Kritis';
            } elseif ($stokDinilai <= $minimum) {
                $status = 'Menipis';
            } else {
                $status = 'Aman';
            }

            $item['stok_total'] = $stokToko + $stokGudang;
            $item['stok_dinilai'] = $stokDinilai;
            $item['status_stok'] = $status;

            if ($kondisi !== '' && $status !== $kondisi) {
                continue;
            }
            $hasil[] = $item;
        }

        $totalToko = 0;
        $totalGudang = 0;
        $totalKritis = 0;
        $totalMenipis = 0;
        $perKategori = [];
        $prioritas = [];

        foreach ($hasil as $item) {
            $totalToko += (float) $item['stok_toko'];
            $totalGudang += (float) $item['stok_gudang'];

            $namaKategori = trim((string) ($item['nama_kategori'] ?? '')) ?: 'Tanpa Kategori';
            if (!isset($perKategori[$namaKategori])) {
                $perKategori[$namaKategori] = ['toko' => 0, 'gudang' => 0];
            }
            $perKategori[$namaKategori]['toko'] += (float) $item['stok_toko'];
            $perKategori[$namaKategori]['gudang'] += (float) $item['stok_gudang'];

            if ($item['status_stok'] === 'Kritis') {
                $totalKritis++;
            } elseif ($item['status_stok'] === 'Menipis') {
                $totalMenipis++;
            }

            if ($item['status_stok'] !== 'Aman') {
                $prioritas[] = [
                    'item' => $item,
                    'total' => $item['stok_dinilai'],
                    'min' => (float) $item['stok_minimum'],
                    'level' => $item['status_stok'] === 'Kritis' ? 'bad' : 'warn',
                    'selisih' => $item['stok_dinilai'] - (float) $item['stok_minimum'],
                ];
            }
        }

        usort($prioritas, static fn($a, $b) => $a['selisih'] <=> $b['selisih']);

        $daftarKategori = $this->db->table('kategori')
            ->select('id_kategori, nama_kategori')
            ->orderBy('nama_kategori', 'ASC')
            ->get()
            ->getResultArray();

        $tokoAktif = null;
        foreach ($daftarToko as $toko) {
            if ((int) $toko['id_toko'] === $idToko) {
                $tokoAktif = $toko;
                break;
            }
        }

        return [
            'daftarStok' => $hasil,
            'daftarKategori' => $daftarKategori,
            'daftarToko' => $daftarToko,
            'tokoAktif' => $tokoAktif,
            'idToko' => $idToko,
            'fToko' => (string) $idToko,
            'fKategori' => $kategori,
            'fLokasi' => $lokasi,
            'fKondisi' => $kondisi,
            'totalProduk' => count($hasil),
            'totalToko' => $totalToko,
            'totalGudang' => $totalGudang,
            'totalKritis' => $totalKritis,
            'totalMenipis' => $totalMenipis,
            'totalBermasalah' => $totalKritis + $totalMenipis,
            'perKategori' => $perKategori,
            'prioritas' => array_slice($prioritas, 0, 5),
            'totalKeseluruhan' => $totalToko + $totalGudang,
            'persenToko' => ($totalToko + $totalGudang) > 0 ? ($totalToko / ($totalToko + $totalGudang)) * 100 : 0,
            'persenGudang' => ($totalToko + $totalGudang) > 0 ? ($totalGudang / ($totalToko + $totalGudang)) * 100 : 0,
            'rasioGudang' => $totalToko > 0 ? $totalGudang / $totalToko : null,
            'labelLokasi' => $lokasi !== '' ? $lokasi : 'Semua Lokasi',
            'title' => 'Laporan Persediaan',
        ];
    }

    public function persediaan()
    {
        return view('Pemilik/Laporan/persediaan', $this->dataLaporanPersediaan());
    }

    /**
     * CSV satu baris per produk, menggunakan filter halaman yang sama.
     */
    public function eksporPersediaanCsv()
    {
        $data = $this->dataLaporanPersediaan();
        $filename = 'laporan-persediaan-' . date('Ymd-His') . '.csv';
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Nama Toko', 'Kode Barang', 'Nama Barang', 'Kategori',
            'Satuan', 'Stok Toko', 'Stok Gudang', 'Total Stok',
            'Batas Minimum', 'Stok Dinilai', 'Lokasi Filter', 'Status Stok'
        ], ';');

        foreach ($data['daftarStok'] as $item) {
            fputcsv($stream, [
                $data['tokoAktif']['nama_toko'] ?? '',
                $item['kode_barang'] ?? '',
                $item['nama_barang'] ?? '',
                $item['nama_kategori'] ?? '',
                $item['singkatan'] ?? $item['nama_satuan'] ?? '',
                $item['stok_toko'] ?? 0,
                $item['stok_gudang'] ?? 0,
                $item['stok_total'] ?? 0,
                $item['stok_minimum'] ?? 0,
                $item['stok_dinilai'] ?? 0,
                $data['labelLokasi'],
                $item['status_stok'] ?? '',
            ], ';');
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $this->response->download($filename, $csv)->setFileName($filename);
    }

    /**
     * PDF laporan persediaan dirender dari data database, bukan tangkapan layar.
     * Parameter download=1 mengunduh file, tanpa parameter membuka PDF untuk dicetak.
     */
    public function eksporPersediaanPdf()
    {
        if (!class_exists(Dompdf::class)) {
            return $this->response->setStatusCode(500)
                ->setBody('Dompdf belum tersedia. Jalankan composer require dompdf/dompdf.');
        }

        $data = $this->dataLaporanPersediaan();
        $html = view('Pemilik/Laporan/pdf-persediaan', $data);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = 'laporan-persediaan-' . date('Ymd-His') . '.pdf';
        $output = $pdf->output();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $disposition = $this->request->getGet('download') === '1' ? 'attachment' : 'inline';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) strlen($output))
            ->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate')
            ->setBody($output);
    }

    /**
     * Ambil rincian penjualan beserta harga dan satuan dari tabel terkait.
     * Harga transaksi tersimpan pada detail_penjualan.harga_satuan.
     */
    private function ambilDetailPenjualan(int $id): array
    {
        return $this->db->table('detail_penjualan dp')
            ->select('
                dp.id_detail_penjualan,
                dp.id_penjualan,
                dp.id_barang,
                dp.jumlah,
                dp.harga_satuan,
                dp.subtotal,
                b.kode_barang,
                b.nama_barang,
                s.nama_satuan,
                s.singkatan
            ')
            ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('dp.id_penjualan', $id)
            ->orderBy('dp.id_detail_penjualan', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function detailPenjualan($id)
    {
        $data = $this->db->table('penjualan p')
            ->select('p.*, pl.nama_pelanggan')
            ->join('pelanggan pl', 'pl.id_pelanggan = p.id_pelanggan', 'left')
            ->where('p.id_penjualan', $id)->get()->getRowArray();

        if (!$data) {
            return redirect()->to('/pemilik/laporan/penjualan')->with('error', 'Data penjualan tidak ditemukan.');
        }

        return view('Pemilik/Laporan/detail-penjualan', [
            'penjualan' => $data,
            'detail' => $this->ambilDetailPenjualan((int) $id),
            'title' => 'Detail Penjualan',
        ]);
    }

    public function detailPembelian($id)
    {
        $data = $this->db->table('pembelian p')
            ->select('p.*, s.nama_supplier')
            ->join('supplier s', 's.id_supplier = p.id_supplier', 'left')
            ->where('p.id_pembelian', $id)->get()->getRowArray();

        if (!$data) {
            return redirect()->to('/pemilik/laporan/pembelian')->with('error', 'Data pembelian tidak ditemukan.');
        }

        return view('Pemilik/Laporan/detail-pembelian', [
            'pembelian' => $data,
            'detail' => $this->detailPembelianModel->getDetail($id),
            'title' => 'Detail Pembelian',
        ]);
    }

    public function eksporPenjualanPdf()
    {
        $data = $this->dataDasar();

        // Pastikan library Dompdf sudah terpasang melalui Composer.
        if (!class_exists(Dompdf::class)) {
            log_message('error', 'Dompdf tidak ditemukan. Jalankan composer require dompdf/dompdf.');
            return $this->response
                ->setStatusCode(500)
                ->setBody('Library PDF belum terpasang. Jalankan composer require dompdf/dompdf pada folder utama proyek.');
        }

        // Pastikan template PDF tersedia sebelum proses render.
        $pathTemplate = APPPATH . 'Views/Pemilik/Laporan/pdf-penjualan.php';
        if (!is_file($pathTemplate)) {
            log_message('error', 'Template PDF tidak ditemukan: ' . $pathTemplate);
            return $this->response
                ->setStatusCode(500)
                ->setBody('Template PDF belum ditemukan. Pastikan file pdf-penjualan.php berada di app/Views/Pemilik/Laporan/.');
        }

        $html = view('Pemilik/Laporan/pdf-penjualan', $data);
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $namaFile = 'laporan-penjualan-' . $data['awal'] . '-sampai-' . $data['akhir'] . '.pdf';
        $output = $pdf->output();

        // Bersihkan buffer agar tidak ada output HTML/PHP sebelum byte PDF.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $namaFile . '"')
            ->setHeader('Content-Length', (string) strlen($output))
            ->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate')
            ->setBody($output);
    }

    /**
     * Ekspor CSV lama tetap dipertahankan agar route laporan/ekspor
     * dan pemanggil yang sudah ada tidak berubah perilakunya.
     */
    public function ekspor()
    {
        $data = $this->dataDasar();

        $builder = $this->db->table('penjualan p');
        $builder->select('
            p.no_nota,
            p.tanggal_penjualan,
            pl.nama_pelanggan,
            p.metode_pembayaran,
            p.total_belanja,
            p.status_penjualan
        ');
        $builder->join(
            'pelanggan pl',
            'pl.id_pelanggan = p.id_pelanggan',
            'left'
        );
        $builder->where('p.tanggal_penjualan >=', $data['awal'] . ' 00:00:00');
        $builder->where('p.tanggal_penjualan <', date('Y-m-d', strtotime($data['akhir'] . ' +1 day')) . ' 00:00:00');

        if ($data['idToko'] > 0) {
            $builder->where('p.id_toko', $data['idToko']);
        }

        $metode = trim((string) ($this->request->getGet('metode') ?? ''));
        if ($metode !== '') {
            $builder->where('p.metode_pembayaran', $metode);
        }

        $rows = $builder->orderBy('p.tanggal_penjualan', 'DESC')
            ->get()->getResultArray();

        $filename = 'laporan-bisnis-' . date('Ymd-His') . '.csv';
        $output = fopen('php://temp', 'r+');

        fputcsv($output, [
            'No Nota', 'Tanggal', 'Pelanggan',
            'Metode Pembayaran', 'Total Belanja', 'Status'
        ]);

        foreach ($rows as $row) {
            fputcsv($output, [
                $row['no_nota'] ?? '',
                $row['tanggal_penjualan'] ?? '',
                $row['nama_pelanggan'] ?? 'Umum',
                $row['metode_pembayaran'] ?? '',
                $row['total_belanja'] ?? 0,
                $row['status_penjualan'] ?? '',
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $this->response
            ->download($filename, $csv)
            ->setFileName($filename);
    }
}
