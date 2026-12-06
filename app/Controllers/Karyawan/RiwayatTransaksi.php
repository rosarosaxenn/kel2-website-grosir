<?php
namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use App\Models\RiwayatTransaksiModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class RiwayatTransaksi extends BaseController
{
    private RiwayatTransaksiModel $m;

    private const POS = [
        'terminal' => 'Terminal Meja 01',
        'terminal_id' => 'POS-FRONT-DESK-01',
        'akun' => 'Akun Operasional Kasir 01',
        'lokasi' => 'Meja Pick-up Kasir Utama',
        'printer' => 'Epson TM-T82X (USB / LAN)',
        'sop' => 'SOP-KSR-2026/V4',
        'batas_shift' => 15,
    ];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->m = new RiwayatTransaksiModel();
    }

    private function idPengguna(): int
    {
        foreach (['id_pengguna', 'user_id', 'id'] as $k) {
            if (session($k)) return (int) session($k);
        }
        $u = session('user');
        if (is_array($u)) {
            foreach (['id_pengguna', 'id'] as $k) {
                if (! empty($u[$k])) return (int) $u[$k];
            }
        }
        return 0;
    }

    private function idToko(): ?int
    {
        if (session('id_toko')) return (int) session('id_toko');
        $id = $this->idPengguna();
        return $id ? $this->m->tokoPengguna($id) : null;
    }

    private function parseFilter(): array
    {
        $g = fn ($k) => trim((string) ($this->request->getGet($k) ?? ''));
        $tgl = $g('tanggal');
        if ($tgl !== 'semua' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = '';

        return [
            'tgl' => $tgl,
            'tanggal' => $tgl === 'semua' ? '' : ($tgl ?: date('Y-m-d')),
            'tab' => in_array($g('tab'), ['lunas', 'tempo', 'menunggu'], true) ? $g('tab') : 'semua',
            'q' => $g('q'),
            'metode' => in_array($g('metode'), ['tunai', 'qris', 'transfer', 'tempo'], true) ? $g('metode') : '',
            'status' => in_array($g('status'), ['selesai', 'tempo', 'menunggu', 'batal'], true) ? $g('status') : '',
        ];
    }

    public function index()
    {
        $f = $this->parseFilter();
        $toko = $this->idToko();
        $page = max(1, (int) $this->request->getGet('page'));
        [$rows, $total] = $this->m->daftar($f, $toko, $page, 5);
        $pilih = (int) $this->request->getGet('pilih') ?: (int) ($rows[0]['id_penjualan'] ?? 0);
        $detail = $pilih ? $this->m->detail($pilih) : null;
        $tglRekap = $f['tanggal'] ?: date('Y-m-d');

        return view('karyawan/riwayat-transaksi/index', [
            'title' => 'Riwayat Transaksi',
            'aktif' => 'riwayat-transaksi',
            'f' => $f,
            'page' => $page,
            'per' => 5,
            'total' => $total,
            'rows' => $rows,
            'ringkas' => $this->m->ringkasan($f['tanggal'], $toko),
            'tab' => $this->m->tabCounts($f['tanggal'], $toko),
            'detail' => $detail,
            'items' => $detail ? $this->m->items($pilih) : [],
            'toko' => $this->m->toko($detail['id_toko'] ?? $toko),
            'rekap' => $this->m->rekapShift($tglRekap, $toko),
            'tglRekap' => $tglRekap,
            'badge' => $this->m->badge(),
            'pos' => self::POS,
            'cetak' => $this->request->getGet('cetak') === '1',
            'nama' => (string) (session('nama') ?: 'Karyawan'),
        ]);
    }

    public function ekspor()
    {
        $f = $this->parseFilter();
        $out = "\xEF\xBB\xBF" . "No Transaksi,Waktu,Pelanggan,Jumlah Item,Total,Metode,Status,Kasir\n";

        foreach ($this->m->semua($f, $this->idToko()) as $r) {
            $out .= implode(',', array_map(
                static fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"',
                [
                    $r['no_nota'],
                    $r['tanggal_penjualan'],
                    $r['nama_pelanggan'] ?: 'Pelanggan Umum',
                    $r['n_unit'],
                    $r['total_belanja'],
                    $r['metode_pembayaran'],
                    $r['kat_status'],
                    $r['kasir'],
                ]
            )) . "\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="riwayat-transaksi-' . date('Ymd') . '.csv"')
            ->setBody($out);
    }
}
