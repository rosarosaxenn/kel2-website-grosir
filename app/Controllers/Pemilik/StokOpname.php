<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\StokOpnameModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class StokOpname extends BaseController
{
    protected $opnameModel;

    public function __construct()
    {
        $this->opnameModel = new StokOpnameModel();
    }

    private function tokoId(): ?int
    {
        return $this->opnameModel->getTokoId();
    }

    private function penggunaId(): ?int
    {
        $id = session()->get('id_pengguna');
        return $id ? (int) $id : null;
    }

    public function index()
    {
        $idToko = $this->tokoId();

        if (!$idToko) {
            return redirect()->back()->with('error', 'Data toko aktif tidak ditemukan.');
        }

        $filter = [
            'status'  => $this->request->getGet('status'),
            'keyword' => trim((string) $this->request->getGet('q')),
            'tanggal' => $this->request->getGet('tanggal'),
        ];

        $idDetail = $this->request->getGet('detail');
        $detail = null;

        if ($idDetail && ctype_digit((string) $idDetail)) {
            $detail = $this->opnameModel->getDetail((int) $idDetail, $idToko);
        }

        return view('pemilik/stok-opname/index', [
            'barang'       => $this->opnameModel->getBarang(),
            'sesi'         => $this->opnameModel->getSesi($idToko, $filter),
            'ringkasan'    => $this->opnameModel->getRingkasan($idToko),
            'detail'       => $detail,
            'statusFilter' => $filter['status'] ?? '',
            'keyword'      => $filter['keyword'],
            'tanggalFilter'=> $filter['tanggal'] ?? '',
        ]);
    }

    public function sesiBaru()
    {
        $idToko = $this->tokoId();
        $idPengguna = $this->penggunaId();

        if (!$idToko || !$idPengguna) {
            return redirect()->back()->with('error', 'Sesi pengguna atau toko tidak ditemukan.');
        }

        $tanggal = $this->request->getPost('tanggal_opname') ?: date('Y-m-d');
        $catatan = trim((string) $this->request->getPost('catatan'));

        $idOpname = $this->opnameModel->buatSesi(
            $idToko,
            $idPengguna,
            $tanggal,
            $catatan ?: null
        );

        if (!$idOpname) {
            return redirect()->back()->with('error', 'Gagal membuat sesi stok opname.');
        }

        return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
            ->with('success', 'Sesi stok opname berhasil dibuat. Silakan masukkan hasil penghitungan.');
    }

    public function simpanItem()
    {
        $idOpname = (int) $this->request->getPost('id_opname');
        $idBarang = (int) $this->request->getPost('id_barang');
        $lokasi = trim((string) $this->request->getPost('lokasi'));
        $stokFisik = (float) $this->request->getPost('stok_fisik');
        $keterangan = trim((string) $this->request->getPost('keterangan'));

        $idToko = $this->tokoId();
        $sesi = $idToko ? $this->opnameModel->getDetail($idOpname, $idToko) : null;

        if (!$sesi || $sesi['status_opname'] !== 'Draft') {
            return redirect()->back()->with('error', 'Sesi tidak ditemukan atau sudah tidak dapat diedit.');
        }

        if ($idBarang <= 0 || !in_array($lokasi, ['Toko', 'Gudang'], true) || $stokFisik < 0) {
            return redirect()->back()->with('error', 'Data barang, lokasi, atau jumlah fisik tidak valid.');
        }

        $stokSistem = $this->opnameModel->getStokSistem($idToko, $idBarang, $lokasi);

        $this->opnameModel->db->transBegin();

        $berhasil = $this->opnameModel->simpanItem(
            $idOpname,
            $idBarang,
            $lokasi,
            $stokSistem,
            $stokFisik,
            $keterangan ?: null
        );

        if (!$berhasil || $this->opnameModel->db->transStatus() === false) {
            $this->opnameModel->db->transRollback();
            return redirect()->back()->with('error', 'Gagal menyimpan hasil penghitungan.');
        }

        $this->opnameModel->db->transCommit();

        return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
            ->with('success', 'Hasil penghitungan barang berhasil disimpan.');
    }

    public function hapusItem($idDetail)
    {
        $idOpname = (int) $this->request->getPost('id_opname');
        $idToko = $this->tokoId();
        $sesi = $idToko ? $this->opnameModel->getDetail($idOpname, $idToko) : null;

        if (!$sesi || $sesi['status_opname'] !== 'Draft') {
            return redirect()->back()->with('error', 'Item hanya dapat dihapus dari sesi Draft.');
        }

        $this->opnameModel->hapusItem((int) $idDetail, $idOpname);

        return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
            ->with('success', 'Item penghitungan berhasil dihapus.');
    }

    public function ajukan($idOpname)
    {
        $idToko = $this->tokoId();
        $detail = $idToko
            ? $this->opnameModel->getDetail((int) $idOpname, $idToko)
            : null;

        if (!$detail || $detail['status_opname'] !== 'Draft') {
            return redirect()->back()->with('error', 'Sesi tidak dapat diajukan.');
        }

        if (empty($detail['items'])) {
            return redirect()->back()->with('error', 'Masukkan minimal satu barang sebelum mengajukan.');
        }

        $this->opnameModel->ubahStatus(
            (int) $idOpname,
            $idToko,
            'Menunggu Persetujuan'
        );

        return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
            ->with('success', 'Hasil stok opname berhasil diajukan kepada Owner.');
    }

    public function hitungUlang($idOpname)
    {
        $idToko = $this->tokoId();
        $detail = $idToko
            ? $this->opnameModel->getDetail((int) $idOpname, $idToko)
            : null;

        if (!$detail || !in_array($detail['status_opname'], ['Menunggu Persetujuan', 'Perlu Penghitungan Ulang'], true)) {
            return redirect()->back()->with('error', 'Sesi tidak dapat diminta hitung ulang.');
        }

        $this->opnameModel->ubahStatus(
            (int) $idOpname,
            $idToko,
            'Perlu Penghitungan Ulang',
            'Instruksikan Hitung Ulang',
            trim((string) $this->request->getPost('catatan_owner'))
        );

        return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
            ->with('success', 'Instruksi penghitungan ulang berhasil disimpan.');
    }

    public function keputusan($idOpname)
    {
        $idToko = $this->tokoId();
        $detail = $idToko
            ? $this->opnameModel->getDetail((int) $idOpname, $idToko)
            : null;

        if (!$detail || $detail['status_opname'] !== 'Menunggu Persetujuan') {
            return redirect()->back()->with('error', 'Sesi belum siap untuk keputusan Owner.');
        }

        $keputusan = trim((string) $this->request->getPost('keputusan_owner'));
        $catatan = trim((string) $this->request->getPost('catatan_owner'));

        $pilihan = [
            'Setujui Penyesuaian Saldo Stok',
            'Instruksikan Hitung Ulang Fisik',
            'Tolak Penyesuaian',
        ];

        if (!in_array($keputusan, $pilihan, true)) {
            return redirect()->back()->with('error', 'Pilih keputusan Owner yang tersedia.');
        }

        if ($keputusan === 'Instruksikan Hitung Ulang Fisik') {
            $this->opnameModel->ubahStatus(
                (int) $idOpname,
                $idToko,
                'Perlu Penghitungan Ulang',
                $keputusan,
                $catatan
            );

            return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
                ->with('success', 'Instruksi hitung ulang berhasil disimpan.');
        }

        if ($keputusan === 'Tolak Penyesuaian') {
            $this->opnameModel->ubahStatus(
                (int) $idOpname,
                $idToko,
                'Ditolak',
                $keputusan,
                $catatan
            );

            return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
                ->with('success', 'Penyesuaian stok ditolak. Stok sistem tidak diubah.');
        }

        $this->opnameModel->db->transBegin();

        $berhasil = $this->opnameModel->perbaruiStokFisik(
            (int) $idOpname,
            $idToko
        );

        if (!$berhasil || $this->opnameModel->db->transStatus() === false) {
            $this->opnameModel->db->transRollback();
            return redirect()->back()->with('error', 'Penyesuaian stok gagal. Tidak ada perubahan yang disimpan.');
        }

        $this->opnameModel->ubahStatus(
            (int) $idOpname,
            $idToko,
            'Selesai',
            $keputusan,
            $catatan
        );

        if ($this->opnameModel->db->transStatus() === false) {
            $this->opnameModel->db->transRollback();
            return redirect()->back()->with('error', 'Gagal menyimpan keputusan Owner.');
        }

        $this->opnameModel->db->transCommit();

        return redirect()->to(site_url('pemilik/stok-opname?detail=' . $idOpname))
            ->with('success', 'Keputusan Owner berhasil. Saldo stok telah disesuaikan dengan hasil fisik.');
    }

    /**
     * Menghasilkan Berita Acara Stok Opname dalam format PDF.
     * Satu dokumen dibuat untuk satu sesi opname.
     */
    public function cetak($idOpname)
    {
        $idToko = $this->tokoId();
        $detail = $idToko
            ? $this->opnameModel->getDetail((int) $idOpname, $idToko)
            : null;

        if (!$detail) {
            return redirect()->to(site_url('pemilik/stok-opname'))
                ->with('error', 'Data sesi opname tidak ditemukan.');
        }

        $sumKurang = 0;
        $sumLebih = 0;

        foreach (($detail['items'] ?? []) as $item) {
            $selisih = (float) ($item['selisih'] ?? 0);
            if ($selisih < 0) {
                $sumKurang += abs($selisih);
            } elseif ($selisih > 0) {
                $sumLebih += $selisih;
            }
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $html = view('pemilik/stok-opname/pdf-berita-acara', [
            'detail' => $detail,
            'sumKurang' => $sumKurang,
            'sumLebih' => $sumLebih,
            'namaPemilik' => session('nama')
                ?: (session('nama_lengkap') ?: 'Bu Dewi'),
        ]);

        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $kode = 'SO-' . date('Y', strtotime($detail['tanggal_opname']))
            . '-' . str_pad((string) $idOpname, 4, '0', STR_PAD_LEFT);

        $pdf->stream('Berita-Acara-Stok-Opname-' . $kode . '.pdf', [
            'Attachment' => true,
        ]);
        exit;
    }

    /**
     * Menghasilkan laporan PDF untuk seluruh sesi stok opname pada toko aktif.
     */
    public function ekspor()
    {
        $idToko = $this->tokoId();

        if (!$idToko) {
            return redirect()->back()->with('error', 'Data toko tidak ditemukan.');
        }

        $sesi = $this->opnameModel->getSesi($idToko);
        $ringkasan = $this->opnameModel->getRingkasan($idToko);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $html = view('pemilik/stok-opname/pdf-laporan', [
            'sesi' => $sesi,
            'ringkasan' => $ringkasan,
            'tanggalCetak' => date('d/m/Y H:i:s'),
            'namaPemilik' => session('nama')
                ?: (session('nama_lengkap') ?: 'Bu Dewi'),
        ]);

        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        $pdf->stream('Laporan-Stok-Opname-' . date('Ymd-His') . '.pdf', [
            'Attachment' => true,
        ]);
        exit;
    }

}
