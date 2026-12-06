<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use Config\Database;
use Dompdf\Dompdf;
use Dompdf\Options;

class Utang extends BaseController
{
    protected $db;
    protected int $idToko = 0;

    public function __construct()
    {
        $this->db = Database::connect();

        $idPengguna = (int) session()->get('id_pengguna');

        $penugasan = $this->db->table('penugasan_toko')
            ->select('id_toko')
            ->where('id_pengguna', $idPengguna)
            ->where('status_aktif', true)
            ->orderBy('tanggal_mulai', 'DESC')
            ->get()
            ->getRowArray();

        $this->idToko = (int) ($penugasan['id_toko'] ?? 0);
    }
    public function index()
    {
        $cari = trim((string) $this->request->getGet('cari'));
        $status = trim((string) $this->request->getGet('status'));

        $builder = $this->db->table('utang u')
            ->select('u.*, p.kode_pelanggan, p.nama_pelanggan, p.nama_toko, p.no_hp, p.email, p.batas_utang')
            ->join('pelanggan p', 'p.id_pelanggan = u.id_pelanggan')
            ->where('u.id_toko', $this->idToko);

        if ($cari !== '') {
            $builder->groupStart()
                ->like('p.nama_pelanggan', $cari)
                ->orLike('p.nama_toko', $cari)
                ->orLike('p.kode_pelanggan', $cari)
                ->groupEnd();
        }
        if ($status === 'Lunas' || $status === 'Belum Lunas') {
            $builder->where('u.status_utang', $status);
        }

        $utang = $builder->orderBy('u.tanggal_utang', 'DESC')->get()->getResultArray();

        $stat = $this->db->query(
            "SELECT COALESCE(SUM(sisa_utang),0) total_piutang,
                    COALESCE(SUM(sisa_utang) FILTER (WHERE jatuh_tempo < CURRENT_DATE AND sisa_utang > 0),0) total_overdue,
                    COUNT(*) FILTER (WHERE sisa_utang > 0) jumlah_utang,
                    COUNT(DISTINCT id_pelanggan) FILTER (WHERE sisa_utang > 0) pelanggan_berutang
             FROM utang WHERE id_toko = ?",
            [$this->idToko]
        )->getRowArray() ?? [];

        // Hanya pembayaran yang sudah disetujui yang dihitung sebagai uang masuk.
        $pembayaranHariIni = $this->db->query(
            "SELECT COALESCE(SUM(pu.jumlah_bayar), 0) AS total
             FROM pembayaran_utang pu
             JOIN utang u ON u.id_utang = pu.id_utang
             WHERE u.id_toko = ?
               AND pu.tanggal_bayar::date = CURRENT_DATE
               AND LOWER(TRIM(pu.status_verifikasi)) = 'disetujui'",
            [$this->idToko]
        )->getRowArray() ?? ['total' => 0];

        // Nama pelanggan diambil dari relasi pembayaran, utang, dan pelanggan.
        $audit = $this->db->query(
            "SELECT pu.*,
                    pg.nama_lengkap,
                    pl.nama_pelanggan,
                    pl.kode_pelanggan,
                    u.sisa_utang
             FROM pembayaran_utang pu
             JOIN utang u ON u.id_utang = pu.id_utang
             JOIN pelanggan pl ON pl.id_pelanggan = u.id_pelanggan
             LEFT JOIN pengguna pg ON pg.id_pengguna = pu.id_pengguna
             WHERE u.id_toko = ?
               AND pu.tanggal_bayar::date = CURRENT_DATE
               AND LOWER(TRIM(pu.status_verifikasi)) = 'disetujui'
             ORDER BY pu.tanggal_bayar DESC",
            [$this->idToko]
        )->getResultArray();

        // Ekspor rekap berupa CSV yang dapat dibuka di Microsoft Excel.
        if ($this->request->getGet('ekspor') === 'csv') {
            $laporan = $this->db->query(
                "SELECT u.id_utang, u.tanggal_utang, u.jatuh_tempo,
                        pl.kode_pelanggan, pl.nama_pelanggan, pl.nama_toko,
                        u.total_utang, u.total_dibayar, u.sisa_utang,
                        u.status_utang
                 FROM utang u
                 JOIN pelanggan pl ON pl.id_pelanggan = u.id_pelanggan
                 WHERE u.id_toko = ?
                 ORDER BY u.tanggal_utang DESC, pl.nama_pelanggan ASC",
                [$this->idToko]
            )->getResultArray();

            $namaFile = 'rekap_utang_pelanggan_' . date('Ymd_His') . '.csv';
            $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8');
            $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"');

            $output = fopen('php://temp', 'r+');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['LAPORAN REKAP UTANG PELANGGAN GROSIR BU DEWI']);
            fputcsv($output, ['Tanggal Ekspor', date('d-m-Y H:i:s')]);
            fputcsv($output, ['Total Piutang Berjalan', $stat['total_piutang'] ?? 0]);
            fputcsv($output, ['Jumlah Pelanggan Berutang', $stat['pelanggan_berutang'] ?? 0]);
            fputcsv($output, []);
            fputcsv($output, ['ID Utang', 'Kode Pelanggan', 'Nama Pelanggan', 'Nama Warung', 'Tanggal Utang', 'Jatuh Tempo', 'Total Utang', 'Total Dibayar', 'Sisa Utang', 'Status']);
            foreach ($laporan as $row) {
                fputcsv($output, [
                    $row['id_utang'],
                    $row['kode_pelanggan'],
                    $row['nama_pelanggan'],
                    $row['nama_toko'],
                    $row['tanggal_utang'],
                    $row['jatuh_tempo'],
                    $row['total_utang'],
                    $row['total_dibayar'],
                    $row['sisa_utang'],
                    $row['status_utang'],
                ]);
            }
            rewind($output);
            $csv = stream_get_contents($output);
            fclose($output);
            return $this->response->setBody($csv);
        }

        $detailId = (int) $this->request->getGet('detail');
        $detail = null;
        $riwayat = [];
        if ($detailId > 0) {
            $detail = $this->db->table('utang u')
                ->select('u.*, p.kode_pelanggan, p.nama_pelanggan, p.nama_toko, p.no_hp, p.email, p.batas_utang')
                ->join('pelanggan p', 'p.id_pelanggan=u.id_pelanggan')
                ->where('u.id_utang', $detailId)
                ->where('u.id_toko', $this->idToko)
                ->get()->getRowArray();

            if ($detail) {
                $riwayat = $this->db->query(
                    "SELECT pu.*, pg.nama_lengkap
                     FROM pembayaran_utang pu
                     LEFT JOIN pengguna pg ON pg.id_pengguna = pu.id_pengguna
                     WHERE pu.id_utang = ?
                       AND LOWER(TRIM(pu.status_verifikasi)) = 'disetujui'
                     ORDER BY pu.tanggal_bayar DESC",
                    [$detailId]
                )->getResultArray();
            }
        }

        $reminder = [];
        if ($this->db->tableExists('reminder_utang')) {
            $reminder = $this->db->query(
                "SELECT r.*, u.jatuh_tempo, u.sisa_utang, p.nama_pelanggan, p.no_hp
                 FROM reminder_utang r JOIN utang u ON u.id_utang=r.id_utang
                 JOIN pelanggan p ON p.id_pelanggan=u.id_pelanggan
                 WHERE u.id_toko=? ORDER BY r.tanggal_kirim ASC LIMIT 100",
                [$this->idToko]
            )->getResultArray();
        }

        return view('pemilik/utang/index', [
            'utang' => $utang,
            'stat' => $stat,
            'pembayaranHariIni' => $pembayaranHariIni,
            'detail' => $detail,
            'riwayat' => $riwayat,
            'audit' => $audit,
            'cari' => $cari,
            'filterStatus' => $status,
            'reminder' => $reminder,
        ]);
    }

    public function eksporPdf()
    {
        if (!class_exists(Dompdf::class)) {
            return redirect()->back()->with(
                'error',
                'Library PDF belum tersedia. Jalankan composer require dompdf/dompdf.'
            );
        }

        $builder = $this->db->table('utang u')
            ->select('u.id_utang, u.tanggal_utang, u.jatuh_tempo, u.total_utang,
                      u.total_dibayar, u.sisa_utang, u.status_utang,
                      p.kode_pelanggan, p.nama_pelanggan, p.nama_toko')
            ->join('pelanggan p', 'p.id_pelanggan = u.id_pelanggan')
            ->where('u.id_toko', $this->idToko);

        $utang = $builder->orderBy('u.tanggal_utang', 'DESC')
            ->orderBy('p.nama_pelanggan', 'ASC')
            ->get()->getResultArray();

        $ringkasan = $this->db->query(
            "SELECT
                COALESCE(SUM(total_utang), 0) AS total_utang,
                COALESCE(SUM(total_dibayar), 0) AS total_dibayar,
                COALESCE(SUM(sisa_utang), 0) AS total_sisa,
                COUNT(DISTINCT id_pelanggan) FILTER (WHERE sisa_utang > 0) AS jumlah_pelanggan
             FROM utang
             WHERE id_toko = ?",
            [$this->idToko]
        )->getRowArray() ?? [];

        $pembayaran = $this->db->query(
            "SELECT pu.tanggal_bayar, pu.jumlah_bayar, pu.metode_bayar,
                    pu.catatan, pl.nama_pelanggan, pl.kode_pelanggan,
                    pg.nama_lengkap AS nama_petugas
             FROM pembayaran_utang pu
             JOIN utang u ON u.id_utang = pu.id_utang
             JOIN pelanggan pl ON pl.id_pelanggan = u.id_pelanggan
             LEFT JOIN pengguna pg ON pg.id_pengguna = pu.id_pengguna
             WHERE u.id_toko = ?
               AND LOWER(TRIM(pu.status_verifikasi)) = 'disetujui'
             ORDER BY pu.tanggal_bayar DESC",
            [$this->idToko]
        )->getResultArray();

        $html = view('pemilik/utang/laporan_pdf', [
            'utang' => $utang,
            'pembayaran' => $pembayaran,
            'ringkasan' => $ringkasan,
            'namaPemilik' => session('nama_lengkap') ?: 'Pemilik',
            'tanggalCetak' => date('d/m/Y H:i'),
            'filterCari' => 'Semua pelanggan',
            'filterStatus' => 'Semua status',
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader(
                'Content-Disposition',
                'attachment; filename="laporan_utang_pelanggan_' . date('Ymd_His') . '.pdf"'
            )
            ->setBody($dompdf->output());
    }
}
