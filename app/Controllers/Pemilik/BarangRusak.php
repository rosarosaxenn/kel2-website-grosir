<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\BarangRusakKedaluwarsaModel;

class BarangRusak extends BaseController
{
    protected $db;
    protected $model;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->model = new BarangRusakKedaluwarsaModel();
    }

    private function toko()
    {
        return $this->model->getToko();
    }

    private function pengguna()
    {
        return session()->get('id_pengguna') ?? null;
    }

    private function pdfResponse(string $html, string $filename, string $paper = 'A4', string $orientation = 'portrait')
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            return redirect()->back()->with(
                'error',
                'Library PDF belum tersedia. Jalankan: composer require dompdf/dompdf'
            );
        }

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper($paper, $orientation);
        $pdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($pdf->output());
    }

    public function index()
    {
        $toko = $this->toko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Data toko aktif tidak ditemukan.');
        }

        $idToko = (int) $toko['id_toko'];
        $filter = $this->request->getGet('status') ?? '';
        $detail = null;
        $detailId = $this->request->getGet('detail');

        if ($detailId) {
            $detail = $this->model->getDetail((int) $detailId, $idToko);
        }

        return view('pemilik/barang-rusak/index', [
            'title' => 'Barang Rusak & Kedaluwarsa',
            'toko' => $toko,
            'barang' => $this->model->getBarang($idToko),
            'temuan' => $this->model->getDaftarTemuan($idToko, $filter),
            'ringkasan' => $this->model->getRingkasan($idToko),
            'filter' => $filter,
            'detail' => $detail,
        ]);
    }

    public function simpan()
    {
        $toko = $this->toko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Toko aktif tidak ditemukan.');
        }

        $idBarang = (int) $this->request->getPost('id_barang');
        $lokasi = trim((string) $this->request->getPost('lokasi'));
        $jenis = trim((string) $this->request->getPost('jenis'));
        $jumlah = (float) $this->request->getPost('jumlah');
        $tanggal = $this->request->getPost('tanggal_catat');
        $nilai = (float) $this->request->getPost('nilai_kerugian');
        $catatan = trim((string) $this->request->getPost('catatan'));

        if (
            $idBarang <= 0 ||
            !in_array($lokasi, ['Toko', 'Gudang'], true) ||
            !in_array($jenis, ['Rusak', 'Kedaluwarsa'], true) ||
            $jumlah <= 0 ||
            !$tanggal
        ) {
            return redirect()->back()->withInput()->with('error', 'Data temuan belum valid.');
        }

        $barang = $this->db->table('barang')
            ->where('id_barang', $idBarang)
            ->where('status_aktif', true)
            ->get()->getRowArray();

        if (!$barang) {
            return redirect()->back()->withInput()->with('error', 'Barang tidak ditemukan atau tidak aktif.');
        }

        $stok = $this->model->getStok($toko['id_toko'], $idBarang, $lokasi);

        if (!$stok || (float) $stok['jumlah'] < $jumlah) {
            return redirect()->back()->withInput()->with('error', 'Stok pada lokasi tersebut tidak mencukupi.');
        }

        $data = [
            'id_toko' => (int) $toko['id_toko'],
            'id_barang' => $idBarang,
            'lokasi' => $lokasi,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'tanggal_catat' => $tanggal,
            'tindakan' => 'Menunggu Keputusan Owner',
            'catatan' => $catatan ?: null,
            'id_pengguna' => $this->pengguna(),
        ];

        if (!$this->model->catatTemuan($data)) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan temuan barang.');
        }

        return redirect()->to(site_url('pemilik/barang-rusak'))
            ->with('success', 'Temuan berhasil dicatat dan menunggu keputusan Owner.');
    }

    public function keputusan($id)
    {
        $toko = $this->toko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Toko aktif tidak ditemukan.');
        }

        $keputusan = trim((string) $this->request->getPost('tindakan'));
        $catatan = trim((string) $this->request->getPost('catatan'));

        $pilihan = ['Pemusnahan Fisik', 'Digunakan Internal', 'Retur Supplier'];

        if (!in_array($keputusan, $pilihan, true)) {
            return redirect()->back()->with('error', 'Pilihan keputusan tidak valid.');
        }

        try {
            $this->model->prosesKeputusan(
                (int) $id,
                (int) $toko['id_toko'],
                $keputusan,
                (int) ($this->pengguna() ?? 0),
                $catatan
            );

            return redirect()->to(site_url('pemilik/barang-rusak?detail=' . $id))
                ->with('success', 'Keputusan Owner berhasil diproses.');
        } catch (\Throwable $e) {
            log_message('error', 'BarangRusak: ' . $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Ekspor seluruh laporan temuan ke PDF, bukan screenshot halaman.
     * Filter status pada URL tetap diterapkan.
     */
    public function ekspor()
    {
        $toko = $this->toko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Toko tidak ditemukan.');
        }

        $filter = trim((string) $this->request->getGet('status'));
        $rows = $this->model->getDataLaporan((int) $toko['id_toko'], $filter);

        $html = view('pemilik/barang-rusak/pdf_laporan', [
            'toko' => $toko,
            'rows' => $rows,
            'filter' => $filter,
            'dicetak' => date('d-m-Y H:i:s'),
            'namaPemilik' => session('nama') ?: (session('nama_lengkap') ?: 'Pemilik'),
        ]);

        return $this->pdfResponse(
            $html,
            'laporan-barang-rusak-kedaluwarsa-' . date('Ymd-His') . '.pdf',
            'A4',
            'landscape'
        );
    }

    /**
     * Berita Acara Penanganan satu kasus. Dokumen dibuat dari data database.
     */
    public function cetak($id)
    {
        $toko = $this->toko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Toko tidak ditemukan.');
        }

        $detail = $this->model->getDetail((int) $id, (int) $toko['id_toko']);

        if (!$detail) {
            return redirect()->back()->with('error', 'Data temuan tidak ditemukan.');
        }

        $html = view('pemilik/barang-rusak/pdf_berita_acara', [
            'detail' => $detail,
            'toko' => $toko,
            'namaPemilik' => session('nama') ?: (session('nama_lengkap') ?: 'Pemilik'),
            'dicetak' => date('d-m-Y H:i:s'),
        ]);

        return $this->pdfResponse(
            $html,
            'berita-acara-penanganan-' . (int) $id . '.pdf',
            'A4',
            'portrait'
        );
    }
}
