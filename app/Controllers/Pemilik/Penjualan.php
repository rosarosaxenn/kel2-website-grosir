<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use Throwable;

class Penjualan extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function kolomAda(string $tabel, string $kolom): bool
    {
        return (bool) $this->db->query(
            "SELECT 1
             FROM information_schema.columns
             WHERE table_schema = current_schema()
               AND table_name = ?
               AND column_name = ?
             LIMIT 1",
            [$tabel, $kolom]
        )->getRowArray();
    }

    private function idToko(): int
    {
        $idToko = (int) session('id_toko');
        if ($idToko > 0) {
            return $idToko;
        }

        $idPengguna = (int) session('id_pengguna');
        if ($idPengguna > 0 && $this->db->tableExists('penugasan_toko')) {
            $row = $this->db->query(
                "SELECT id_toko FROM penugasan_toko
                 WHERE id_pengguna = ? AND status_aktif = TRUE
                 ORDER BY tanggal_mulai DESC LIMIT 1",
                [$idPengguna]
            )->getRowArray();

            if ($row) {
                return (int) $row['id_toko'];
            }
        }

        $row = $this->db->query(
            "SELECT id_toko FROM toko WHERE status_aktif = TRUE
             ORDER BY id_toko ASC LIMIT 1"
        )->getRowArray();

        return (int) ($row['id_toko'] ?? 0);
    }

    public function index()
    {
        try {
            $idToko = $this->idToko();
            if ($idToko <= 0) {
                throw new \RuntimeException('Toko aktif tidak ditemukan.');
            }

            $filterTanggal = trim((string) $this->request->getGet('tanggal'));
            $filterMetode = trim((string) $this->request->getGet('metode'));
            $filterTerminal = trim((string) $this->request->getGet('terminal'));
            $cari = trim((string) $this->request->getGet('q'));

            $kolomNota = $this->kolomAda('penjualan', 'no_nota')
                ? 'p.no_nota'
                : ($this->kolomAda('penjualan', 'kode_penjualan') ? 'p.kode_penjualan' : "('TRX-' || p.id_penjualan::text)");

            $kolomMetode = $this->kolomAda('penjualan', 'metode_pembayaran')
                ? "COALESCE(p.metode_pembayaran, 'Tidak dicatat')"
                : "'Tidak dicatat'";

            $kolomStatusBayar = $this->kolomAda('penjualan', 'status_pembayaran')
                ? "COALESCE(p.status_pembayaran, p.status_penjualan, '-')"
                : "COALESCE(p.status_penjualan, '-')";

            $kolomPengguna = $this->kolomAda('penjualan', 'id_pengguna')
                ? 'p.id_pengguna::text'
                : "'-'";

            $kolomPelanggan = $this->db->tableExists('pelanggan')
                ? "COALESCE(pl.nama_pelanggan, 'Pelanggan Umum')"
                : "'Pelanggan Umum'";

            $sql = "
                SELECT
                    p.id_penjualan,
                    {$kolomNota} AS no_nota,
                    p.tanggal_penjualan,
                    COALESCE(p.total_belanja, 0) AS total_belanja,
                    COALESCE(p.status_penjualan, '-') AS status_penjualan,
                    {$kolomMetode} AS metode_pembayaran,
                    {$kolomStatusBayar} AS status_pembayaran,
                    {$kolomPelanggan} AS nama_pelanggan,
                    {$kolomPengguna} AS id_pengguna,
                    COALESCE(x.jumlah_sku, 0) AS jumlah_sku,
                    COALESCE(x.total_qty, 0) AS total_qty
                FROM penjualan p
                LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                LEFT JOIN (
                    SELECT id_penjualan,
                           COUNT(DISTINCT id_barang) AS jumlah_sku,
                           SUM(jumlah) AS total_qty
                    FROM detail_penjualan
                    GROUP BY id_penjualan
                ) x ON x.id_penjualan = p.id_penjualan
                WHERE p.id_toko = ?
            ";

            $params = [$idToko];

            if ($filterTanggal !== '') {
                $sql .= " AND DATE(p.tanggal_penjualan) = ?";
                $params[] = $filterTanggal;
            }
            if ($filterMetode !== '' && $this->kolomAda('penjualan', 'metode_pembayaran')) {
                $sql .= " AND LOWER(p.metode_pembayaran) LIKE ?";
                $params[] = '%' . strtolower($filterMetode) . '%';
            }
            if ($cari !== '') {
                $sql .= " AND ({$kolomNota} ILIKE ? OR {$kolomPelanggan} ILIKE ?)";
                $params[] = '%' . $cari . '%';
                $params[] = '%' . $cari . '%';
            }

            $sql .= " ORDER BY p.tanggal_penjualan DESC, p.id_penjualan DESC";
            $nota = $this->db->query($sql, $params)->getResultArray();

            $idTerpilih = (int) $this->request->getGet('detail');
            if ($idTerpilih <= 0 && !empty($nota)) {
                $idTerpilih = (int) $nota[0]['id_penjualan'];
            }

            $fakturTerpilih = null;
            $detailTerpilih = [];

            if ($idTerpilih > 0) {
                $fakturTerpilih = $this->db->query(
                    "SELECT p.*,
                            {$kolomNota} AS no_nota,
                            {$kolomMetode} AS metode_pembayaran,
                            {$kolomStatusBayar} AS status_pembayaran,
                            {$kolomPelanggan} AS nama_pelanggan
                     FROM penjualan p
                     LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                     WHERE p.id_toko = ? AND p.id_penjualan = ?
                     LIMIT 1",
                    [$idToko, $idTerpilih]
                )->getRowArray();

                if ($fakturTerpilih) {
                    $detailTerpilih = $this->db->table('detail_penjualan dp')
                        ->select('dp.*, b.nama_barang, b.kode_barang, s.nama_satuan, s.singkatan')
                        ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
                        ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
                        ->where('dp.id_penjualan', $idTerpilih)
                        ->get()->getResultArray();
                }
            }

            $statistik = $this->db->query(
                "SELECT
                    COALESCE(SUM(total_belanja) FILTER (WHERE DATE(tanggal_penjualan) = CURRENT_DATE AND status_penjualan = 'Selesai'), 0) AS pendapatan_hari_ini,
                    COUNT(*) FILTER (WHERE DATE_TRUNC('month', tanggal_penjualan) = DATE_TRUNC('month', CURRENT_DATE)) AS transaksi_bulan,
                    COALESCE(AVG(total_belanja) FILTER (WHERE DATE(tanggal_penjualan) = CURRENT_DATE AND status_penjualan = 'Selesai'), 0) AS rata_rata,
                    COUNT(*) FILTER (WHERE DATE(tanggal_penjualan) = CURRENT_DATE AND status_penjualan = 'Selesai') AS jumlah_hari_ini
                 FROM penjualan WHERE id_toko = ?",
                [$idToko]
            )->getRowArray();

            $volume = $this->db->query(
                "SELECT COALESCE(SUM(dp.jumlah), 0) AS total
                 FROM detail_penjualan dp
                 JOIN penjualan p ON p.id_penjualan = dp.id_penjualan
                 WHERE p.id_toko = ?
                   AND DATE_TRUNC('month', p.tanggal_penjualan) = DATE_TRUNC('month', CURRENT_DATE)
                   AND p.status_penjualan = 'Selesai'",
                [$idToko]
            )->getRowArray();

            $grafik = $this->db->query(
                "SELECT DATE(tanggal_penjualan) AS tanggal,
                        COALESCE(SUM(total_belanja), 0) AS total
                 FROM penjualan
                 WHERE id_toko = ?
                   AND tanggal_penjualan >= CURRENT_DATE - INTERVAL '6 days'
                   AND tanggal_penjualan < CURRENT_DATE + INTERVAL '1 day'
                   AND status_penjualan = 'Selesai'
                 GROUP BY DATE(tanggal_penjualan)
                 ORDER BY tanggal",
                [$idToko]
            )->getResultArray();

            $metode = [];
            if ($this->kolomAda('penjualan', 'metode_pembayaran')) {
                $metode = $this->db->query(
                    "SELECT metode_pembayaran, COUNT(*) AS jumlah,
                            COALESCE(SUM(total_belanja), 0) AS total
                     FROM penjualan
                     WHERE id_toko = ? AND DATE(tanggal_penjualan) = CURRENT_DATE
                     GROUP BY metode_pembayaran ORDER BY total DESC",
                    [$idToko]
                )->getResultArray();
            }

            $namaToko = $this->db->table('toko')->select('nama_toko')
                ->where('id_toko', $idToko)->get()->getRowArray();

            return view('pemilik/penjualan/index', [
                'title' => 'Penjualan Barang',
                'idToko' => $idToko,
                'namaToko' => $namaToko['nama_toko'] ?? 'Grosir Bu Dewi',
                'nota' => $nota,
                'fakturTerpilih' => $fakturTerpilih,
                'detailTerpilih' => $detailTerpilih,
                'idTerpilih' => $idTerpilih,
                'statistik' => $statistik ?? [],
                'volumeTerjual' => (float) ($volume['total'] ?? 0),
                'grafik' => $grafik,
                'metode' => $metode,
                'filterTanggal' => $filterTanggal,
                'filterMetode' => $filterMetode,
                'filterTerminal' => $filterTerminal,
                'cari' => $cari,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Halaman penjualan gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memuat data penjualan: ' . $e->getMessage());
        }
    }


    /**
     * Membuat struk transaksi dalam PDF thermal 80mm menggunakan Dompdf.
     */
    public function struk($id)
    {
        try {
            if (! class_exists(\Dompdf\Dompdf::class)) {
                throw new \RuntimeException('Dompdf belum terpasang. Jalankan composer require dompdf/dompdf.');
            }

            $idToko = $this->idToko();
            if ($idToko <= 0) {
                throw new \RuntimeException('Toko aktif tidak ditemukan.');
            }

            $faktur = $this->db->query(
                "SELECT p.*,
                        COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
                        COALESCE(p.no_nota, 'TRX-' || p.id_penjualan::text) AS nomor_nota,
                        t.nama_toko
                 FROM penjualan p
                 LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                 LEFT JOIN toko t ON t.id_toko = p.id_toko
                 WHERE p.id_toko = ? AND p.id_penjualan = ?
                 LIMIT 1",
                [$idToko, (int) $id]
            )->getRowArray();

            if (! $faktur) {
                return redirect()->to(site_url('pemilik/penjualan'))
                    ->with('error', 'Data transaksi tidak ditemukan atau bukan milik toko aktif.');
            }

            $detail = $this->db->table('detail_penjualan dp')
                ->select('dp.*, b.nama_barang, b.kode_barang, s.nama_satuan, s.singkatan')
                ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
                ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
                ->where('dp.id_penjualan', (int) $id)
                ->get()->getResultArray();

            $html = view('pemilik/penjualan/struk_pdf', [
                'faktur' => $faktur,
                'detail' => $detail,
                'tanggalCetak' => date('d-m-Y H:i:s'),
            ]);

            $dompdf = new \Dompdf\Dompdf([
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ]);
            $dompdf->loadHtml($html, 'UTF-8');

            // Lebar thermal 80mm. Tinggi dibuat panjang agar struk normal tetap satu halaman.
            $dompdf->setPaper([0, 0, 226.77, 1400], 'portrait');
            $dompdf->render();

            $namaAman = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $faktur['nomor_nota']);
            $dompdf->stream('struk-' . $namaAman . '.pdf', ['Attachment' => true]);
            return;
        } catch (Throwable $e) {
            log_message('error', 'PDF struk penjualan gagal: ' . $e->getMessage());
            return redirect()->to(site_url('pemilik/penjualan'))
                ->with('error', 'Gagal membuat PDF struk: ' . $e->getMessage());
        }
    }

    /**
     * Ekspor seluruh data penjualan toko aktif ke PDF menggunakan Dompdf.
     * Filter tanggal opsional: ?awal=YYYY-MM-DD&akhir=YYYY-MM-DD
     */
    public function eksporPdf()
    {
        try {
            if (! class_exists(\Dompdf\Dompdf::class)) {
                throw new \RuntimeException('Dompdf belum terpasang. Jalankan composer require dompdf/dompdf.');
            }

            $idToko = $this->idToko();
            if ($idToko <= 0) {
                throw new \RuntimeException('Toko aktif tidak ditemukan.');
            }

            $awal = trim((string) $this->request->getGet('awal'));
            $akhir = trim((string) $this->request->getGet('akhir'));

            if ($awal !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $awal)) {
                throw new \InvalidArgumentException('Format tanggal awal tidak valid.');
            }
            if ($akhir !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir)) {
                throw new \InvalidArgumentException('Format tanggal akhir tidak valid.');
            }
            if ($awal !== '' && $akhir !== '' && $awal > $akhir) {
                throw new \InvalidArgumentException('Tanggal awal tidak boleh melebihi tanggal akhir.');
            }

            $sql = "
                SELECT
                    p.*,
                    COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
                    COALESCE(p.no_nota, 'TRX-' || p.id_penjualan::text) AS nomor_nota
                FROM penjualan p
                LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                WHERE p.id_toko = ?
            ";
            $params = [$idToko];

            if ($awal !== '') {
                $sql .= " AND p.tanggal_penjualan >= ?";
                $params[] = $awal . ' 00:00:00';
            }
            if ($akhir !== '') {
                $sql .= " AND p.tanggal_penjualan <= ?";
                $params[] = $akhir . ' 23:59:59';
            }

            $sql .= " ORDER BY p.tanggal_penjualan DESC, p.id_penjualan DESC";
            $penjualan = $this->db->query($sql, $params)->getResultArray();

            $detailPerPenjualan = [];
            if (! empty($penjualan)) {
                $ids = array_map(static fn($row) => (int) $row['id_penjualan'], $penjualan);
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $detailRows = $this->db->query(
                    "SELECT dp.*, b.nama_barang, b.kode_barang,
                            s.nama_satuan, s.singkatan
                     FROM detail_penjualan dp
                     LEFT JOIN barang b ON b.id_barang = dp.id_barang
                     LEFT JOIN satuan s ON s.id_satuan = b.id_satuan
                     WHERE dp.id_penjualan IN ({$placeholders})
                     ORDER BY dp.id_penjualan",
                    $ids
                )->getResultArray();

                foreach ($detailRows as $detail) {
                    $detailPerPenjualan[(int) $detail['id_penjualan']][] = $detail;
                }
            }

            $toko = $this->db->table('toko')
                ->select('nama_toko')
                ->where('id_toko', $idToko)
                ->get()->getRowArray();

            $totalOmzet = 0;
            foreach ($penjualan as $row) {
                if (($row['status_penjualan'] ?? '') === 'Selesai') {
                    $totalOmzet += (float) ($row['total_belanja'] ?? 0);
                }
            }

            $html = view('pemilik/penjualan/laporan_pdf', [
                'namaToko' => $toko['nama_toko'] ?? 'Grosir Bu Dewi',
                'penjualan' => $penjualan,
                'detailPerPenjualan' => $detailPerPenjualan,
                'totalOmzet' => $totalOmzet,
                'awal' => $awal,
                'akhir' => $akhir,
                'tanggalCetak' => date('d-m-Y H:i'),
            ]);

            $dompdf = new \Dompdf\Dompdf([
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ]);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            $namaFile = 'laporan-penjualan-' . date('Ymd-His') . '.pdf';
            $dompdf->stream($namaFile, ['Attachment' => true]);
            return;
        } catch (Throwable $e) {
            log_message('error', 'Ekspor PDF penjualan gagal: ' . $e->getMessage());
            return redirect()->to(site_url('pemilik/penjualan'))
                ->with('error', 'Gagal mengekspor laporan PDF: ' . $e->getMessage());
        }
    }
}
