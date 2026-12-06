<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\ReturPenjualanModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class Retur extends BaseController
{
    protected ReturPenjualanModel $returModel;

    public function __construct()
    {
        $this->returModel = new ReturPenjualanModel();
    }

    private function toko(): ?array
    {
        $idToko = (int) (session()->get('id_toko') ?? 0);
        return $idToko > 0
            ? $this->returModel->getTokoById($idToko)
            : $this->returModel->getTokoAktif();
    }

    private function jsonError(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false, 'message' => $message,
        ]);
    }

    public function index()
    {
        $toko = $this->toko();
        if (!$toko) return redirect()->to(site_url('pemilik/dashboard'))->with('error', 'Toko tidak ditemukan.');

        $filter = [
            'keyword' => trim((string) $this->request->getGet('q')),
            'status' => trim((string) $this->request->getGet('status')),
            'jenis' => trim((string) $this->request->getGet('jenis')),
            'tanggal' => trim((string) $this->request->getGet('tanggal')),
        ];
        $idDetail = (int) $this->request->getGet('detail');
        $jenisDetail = (string) $this->request->getGet('jenis_detail');
        $detail = $idDetail > 0
            ? $this->returModel->getDetailRetur($jenisDetail === 'supplier' ? 'Retur Supplier' : 'Retur Pelanggan', $idDetail, (int) $toko['id_toko'])
            : null;

        return view('pemilik/retur/index', [
            'toko' => $toko,
            'barang' => $this->returModel->getBarangAktif(),
            'pelanggan' => $this->returModel->getPelangganAktif(),
            'supplier' => $this->returModel->getSupplierAktif(),
            'retur' => $this->returModel->getDaftarRetur((int) $toko['id_toko'], $filter),
            'ringkasan' => $this->returModel->getRingkasan((int) $toko['id_toko']),
            'detail' => $detail,
            'statusFilter' => $filter['status'],
            'keyword' => $filter['keyword'],
            'tanggal' => $filter['tanggal'],
            'jenisFilter' => $filter['jenis'],
        ]);
    }

    public function strukPelanggan(int $idPelanggan)
    {
        $toko = $this->toko();
        if (!$toko) return $this->jsonError('Toko tidak ditemukan.', 404);
        return $this->response->setJSON([
            'success' => true,
            'data' => $this->returModel->getStrukPelanggan($idPelanggan, (int) $toko['id_toko']),
        ]);
    }

    public function detailStrukPelanggan(int $idPelanggan, int $idPenjualan)
    {
        $toko = $this->toko();
        if (!$toko) return $this->jsonError('Toko tidak ditemukan.', 404);
        $data = $this->returModel->getDetailStrukPelanggan($idPenjualan, $idPelanggan, (int) $toko['id_toko']);
        if (!$data) return $this->jsonError('Struk tidak ditemukan.', 404);
        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }

    public function notaSupplier(int $idSupplier)
    {
        $toko = $this->toko();
        if (!$toko) return $this->jsonError('Toko tidak ditemukan.', 404);
        return $this->response->setJSON([
            'success' => true,
            'data' => $this->returModel->getNotaSupplier($idSupplier, (int) $toko['id_toko']),
        ]);
    }

    public function detailNotaSupplier(int $idSupplier, int $idPembelian)
    {
        $toko = $this->toko();
        if (!$toko) return $this->jsonError('Toko tidak ditemukan.', 404);
        $data = $this->returModel->getDetailNotaSupplier($idPembelian, $idSupplier, (int) $toko['id_toko']);
        if (!$data) return $this->jsonError('Nota pembelian tidak ditemukan.', 404);
        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }

    public function simpan()
    {
        $toko = $this->toko();
        if (!$toko) return redirect()->back()->withInput()->with('error', 'Toko tidak ditemukan.');

        $jenis = (string) $this->request->getPost('jenis_retur');
        $idBarang = (int) $this->request->getPost('id_barang');
        $jumlah = (float) $this->request->getPost('jumlah');
        $nilai = (float) $this->request->getPost('nilai_retur');

        if (!in_array($jenis, ['Retur Pelanggan', 'Retur Supplier'], true) || $idBarang < 1 || $jumlah <= 0 || $nilai < 0) {
            return redirect()->back()->withInput()->with('error', 'Lengkapi sumber retur, barang, jumlah, dan nilai retur dengan benar.');
        }

        $idPelanggan = (int) $this->request->getPost('id_pelanggan');
        $idSupplier = (int) $this->request->getPost('id_supplier');
        $idPenjualan = (int) $this->request->getPost('id_penjualan');
        $idPembelian = (int) $this->request->getPost('id_pembelian');

        if ($jenis === 'Retur Pelanggan' && (!$idPelanggan || !$idPenjualan)) {
            return redirect()->back()->withInput()->with('error', 'Pilih pelanggan dan nota penjualan asal.');
        }
        if ($jenis === 'Retur Supplier' && (!$idSupplier || !$idPembelian)) {
            return redirect()->back()->withInput()->with('error', 'Pilih supplier dan nota pembelian asal.');
        }

        $barang = $this->returModel->getBarangAktif();
        $barangDipilih = null;
        foreach ($barang as $b) {
            if ((int) $b['id_barang'] === $idBarang) { $barangDipilih = $b; break; }
        }
        if (!$barangDipilih) return redirect()->back()->withInput()->with('error', 'Barang tidak ditemukan atau tidak aktif.');

        $harga = $jenis === 'Retur Supplier'
            ? (float) ($barangDipilih['harga_beli'] ?? 0)
            : (float) ($barangDipilih['harga_jual'] ?? 0);

        try {
            $id = $this->returModel->simpanRetur([
                'jenis_retur' => $jenis,
                'id_toko' => (int) $toko['id_toko'],
                'id_pelanggan' => $idPelanggan,
                'id_supplier' => $idSupplier,
                'id_penjualan' => $idPenjualan,
                'id_pembelian' => $idPembelian,
                'alasan' => trim((string) $this->request->getPost('alasan_retur')),
                'total' => $nilai,
                'id_pengguna' => (int) (session()->get('id_pengguna') ?? 0) ?: null,
                'lokasi' => trim((string) $this->request->getPost('lokasi')),
                'kondisi_barang' => trim((string) $this->request->getPost('kondisi_barang')),
            ], [
                'id_barang' => $idBarang,
                'jumlah' => $jumlah,
                'harga_satuan' => $harga,
            ]);
            return redirect()->to(site_url('pemilik/retur?detail=' . $id . '&jenis_detail=' . ($jenis === 'Retur Supplier' ? 'supplier' : 'pelanggan')))
                ->with('success', 'Pengajuan retur berhasil disimpan dan menunggu pemeriksaan Owner.');
        } catch (\Throwable $e) {
            log_message('error', 'Simpan retur gagal: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan retur. Periksa log aplikasi dan struktur database.');
        }
    }

    public function keputusan(int $id)
    {
        $toko = $this->toko();
        if (!$toko) return redirect()->to(site_url('pemilik/retur'))->with('error', 'Toko tidak ditemukan.');

        $jenis = $this->request->getPost('jenis_retur') === 'Retur Supplier' ? 'Retur Supplier' : 'Retur Pelanggan';
        $keputusan = trim((string) $this->request->getPost('keputusan_owner'));
        $valid = ['Restok & Jual Ulang', 'Tukar Barang dari Supplier', 'Potong Nilai Tagihan', 'Tolak Retur'];

        if (!in_array($keputusan, $valid, true)) {
            return redirect()->back()->with('error', 'Pilihan keputusan tidak valid.');
        }

        $ok = $this->returModel->simpanKeputusan($jenis, $id, (int) $toko['id_toko'], $keputusan,
            trim((string) $this->request->getPost('catatan_owner')));
        return redirect()->to(site_url('pemilik/retur'))->with(
            $ok ? 'success' : 'error',
            $ok ? 'Keputusan Owner berhasil disimpan. Stok tidak diubah otomatis.' : 'Keputusan gagal disimpan atau retur sudah diproses.'
        );
    }

    public function pengembalianTunai(int $id)
    {
        $toko = $this->toko();
        if (!$toko) {
            return redirect()->to(site_url('pemilik/retur'))->with('error', 'Toko tidak ditemukan.');
        }

        $jumlah = (float) $this->request->getPost('jumlah_pengembalian');
        $catatan = trim((string) $this->request->getPost('catatan_pengembalian'));
        $idPengguna = (int) (session()->get('id_pengguna') ?? 0);

        if ($jumlah <= 0 || $idPengguna <= 0) {
            return redirect()->back()->withInput()->with('error', 'Nominal pengembalian atau sesi pengguna tidak valid.');
        }

        try {
            $this->returModel->catatPengembalianTunai(
                $id, (int) $toko['id_toko'], $jumlah, $idPengguna, $catatan
            );

            return redirect()->to(site_url('pemilik/retur?detail=' . $id . '&jenis_detail=pelanggan#detailRetur'))
                ->with('success', 'Pengembalian tunai berhasil dicatat. Retur sekarang berstatus Selesai.');
        } catch (\Throwable $e) {
            log_message('error', 'Pengembalian tunai retur gagal: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function penyelesaianSupplier(int $id)
    {
        $toko = $this->toko();
        if (!$toko) {
            return redirect()->to(site_url('pemilik/retur'))->with('error', 'Toko tidak ditemukan.');
        }

        $jenis = trim((string) $this->request->getPost('jenis_penyelesaian'));
        $jumlahDana = (float) $this->request->getPost('jumlah_dana');
        $jumlahBarang = (float) $this->request->getPost('jumlah_barang_pengganti');
        $referensi = trim((string) $this->request->getPost('nomor_referensi'));
        $catatan = trim((string) $this->request->getPost('catatan_penyelesaian'));
        $idPengguna = (int) (session()->get('id_pengguna') ?? 0);

        if ($idPengguna <= 0) {
            return redirect()->back()->withInput()->with('error', 'Sesi pengguna tidak valid. Silakan login ulang.');
        }

        try {
            $this->returModel->catatPenyelesaianSupplier(
                $id,
                (int) $toko['id_toko'],
                $jenis,
                $jumlahDana,
                $jumlahBarang,
                $idPengguna,
                $referensi,
                $catatan
            );

            return redirect()->to(site_url('pemilik/retur?detail=' . $id . '&jenis_detail=supplier#detailRetur'))
                ->with('success', 'Penyelesaian retur supplier berhasil dicatat. Status berubah menjadi Selesai.');
        } catch (\Throwable $e) {
            log_message('error', 'Penyelesaian retur supplier gagal: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function selesai(int $id)
    {
        $toko = $this->toko();
        if (!$toko) return redirect()->to(site_url('pemilik/retur'))->with('error', 'Toko tidak ditemukan.');

        $jenis = $this->request->getPost('jenis_retur') === 'Retur Supplier' ? 'Retur Supplier' : 'Retur Pelanggan';
        if ($jenis === 'Retur Pelanggan') {
            return redirect()->to(site_url('pemilik/retur?detail=' . $id . '&jenis_detail=pelanggan#detailRetur'))
                ->with('error', 'Retur pelanggan harus diselesaikan melalui pencatatan pengembalian tunai.');
        }

        return redirect()->to(site_url('pemilik/retur?detail=' . $id . '&jenis_detail=supplier#detailRetur'))
            ->with('error', 'Retur supplier harus diselesaikan melalui pencatatan pengembalian dana atau penggantian barang.');
    }

    private function dompdf(): Dompdf
    {
        if (!class_exists(Dompdf::class)) {
            throw new \RuntimeException('Dompdf belum terpasang. Jalankan composer require dompdf/dompdf');
        }
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        return new Dompdf($options);
    }

    private function pdfHtml(string $title, array $toko, array $rows, ?array $detail = null): string
    {
        $e = static fn($v) => esc((string) ($v ?? '-'));
        $html = '<html><head><meta charset="UTF-8"><style>
            body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#30284b}
            h1{font-size:18px;color:#30216f}h2{font-size:13px;color:#30216f}
            .meta{margin-bottom:18px;line-height:1.7}.badge{padding:4px 7px;background:#eee;border-radius:4px}
            table{width:100%;border-collapse:collapse}th{background:#30216f;color:white}
            th,td{border:1px solid #ddd;padding:7px;text-align:left} .right{text-align:right}
            </style></head><body>';
        $html .= '<h1>' . $e($title) . '</h1><div class="meta">Grosir Bu Dewi<br>Toko: ' . $e($toko['nama_toko'] ?? '-') .
            '<br>Dicetak: ' . date('d/m/Y H:i') . '</div>';

        if ($detail) {
            $html .= '<h2>Identitas Retur</h2><table>';
            foreach ([
                'Kode retur' => $detail['kode_retur'] ?? '-',
                'Jenis retur' => $detail['jenis_retur'] ?? '-',
                'Pihak terkait' => $detail['pihak_terkait'] ?? '-',
                'Nomor transaksi' => $detail['nomor_transaksi'] ?? '-',
                'Tanggal' => $detail['tanggal_retur'] ?? '-',
                'Status' => $detail['status_retur'] ?? '-',
                'Keputusan Owner' => $detail['keputusan_owner'] ?? '-',
                'Alasan' => $detail['alasan'] ?? '-',
                'Catatan Owner' => $detail['catatan_owner'] ?? '-',
            ] as $k => $v) $html .= '<tr><th>' . $e($k) . '</th><td>' . $e($v) . '</td></tr>';
            $html .= '</table><h2>Rincian Barang</h2><table><tr><th>Barang</th><th>Jumlah</th><th>Nilai</th></tr>';
            foreach (($detail['items'] ?? []) as $item) {
                $html .= '<tr><td>' . $e($item['nama_barang'] ?? '-') . '</td><td>' . $e($item['jumlah'] ?? 0) . ' ' . $e($item['satuan'] ?? '') .
                    '</td><td>Rp ' . number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') . '</td></tr>';
            }
            $html .= '</table>';
        } else {
            $html .= '<table><tr><th>Kode</th><th>Tanggal</th><th>Jenis</th><th>Pihak</th><th>Nota</th><th>Barang</th><th>Status</th><th>Nilai</th></tr>';
            foreach ($rows as $r) {
                $html .= '<tr><td>' . $e($r['kode_retur']) . '</td><td>' . $e($r['tanggal_retur']) . '</td><td>' .
                    $e($r['jenis_retur']) . '</td><td>' . $e($r['pihak_terkait']) . '</td><td>' . $e($r['nomor_transaksi']) .
                    '</td><td>' . $e($r['nama_barang']) . '</td><td>' . $e($r['status_retur']) . '</td><td>Rp ' .
                    number_format((float) $r['nilai_retur'], 0, ',', '.') . '</td></tr>';
            }
            $html .= '</table>';
        }
        return $html . '</body></html>';
    }

    public function ekspor()
    {
        $toko = $this->toko();
        if (!$toko) return redirect()->to(site_url('pemilik/retur'))->with('error', 'Toko tidak ditemukan.');
        $rows = $this->returModel->getDaftarRetur((int) $toko['id_toko']);
        $pdf = $this->dompdf();
        $pdf->loadHtml($this->pdfHtml('LAPORAN RETUR BARANG', $toko, $rows), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="Laporan_Retur_' . date('Ymd_His') . '.pdf"')
            ->setBody($pdf->output());
    }

    public function cetak(int $id)
    {
        $toko = $this->toko();
        if (!$toko) return redirect()->to(site_url('pemilik/retur'))->with('error', 'Toko tidak ditemukan.');
        $jenis = $this->request->getGet('jenis') === 'supplier' ? 'Retur Supplier' : 'Retur Pelanggan';
        $detail = $this->returModel->getDetailRetur($jenis, $id, (int) $toko['id_toko']);
        if (!$detail) return redirect()->to(site_url('pemilik/retur'))->with('error', 'Retur tidak ditemukan.');
        $pdf = $this->dompdf();
        $pdf->loadHtml($this->pdfHtml('BERITA ACARA RETUR BARANG', $toko, [], $detail), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="BAR_Retur_' . $id . '.pdf"')
            ->setBody($pdf->output());
    }
}
