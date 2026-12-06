<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use App\Models\BarangRusakModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class BarangRusak extends BaseController
{
    private BarangRusakModel $m;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper('karyawan');
        $this->m = new BarangRusakModel();
    }

    private function peran(): string
    {
        return strtolower((string) (session('role') ?? session('peran') ?? 'karyawan'));
    }

    private function base(): string
    {
        return ($this->peran() === 'pemilik' ? 'pemilik' : 'karyawan') . '/barang-rusak';
    }

    private function aktor(): string
    {
        return (string) (session('nama_lengkap') ?? session('nama') ?? 'Karyawan');
    }

    private function back(string $type, string $message, string $suffix = '')
    {
        return redirect()->to(site_url($this->base()) . $suffix)->with($type, $message);
    }

    private function renderPdf(string $html, string $filename, string $orientation = 'landscape')
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            return $this->back('error', 'Library PDF belum tersedia. Jalankan: composer require dompdf/dompdf');
        }

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', $orientation);
        $pdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($pdf->output());
    }

    public function index()
    {
        $get = fn($key, $default = '') => trim((string) ($this->request->getGet($key) ?? $default));

        $f = [
            'tab' => in_array($get('tab'), ['rusak', 'kedaluwarsa', 'menunggu'], true) ? $get('tab') : 'semua',
            'q' => $get('q'),
            'tanggal' => $get('tanggal'),
            'lokasi' => $get('lokasi'),
            'status' => $get('status'),
        ];

        $page = max(1, (int) $get('page', 1));
        [$rows, $total] = $this->m->daftar($f, $page, 5);
        $selected = (int) $get('pilih', $rows[0]['id'] ?? 0);

        $detail = $selected ? $this->m->find($selected) : null;
        $edit = null;
        $editId = (int) $get('edit');

        if ($editId > 0) {
            $candidate = $this->m->find($editId);
            if ($candidate && in_array($candidate['status'], ['menunggu_pemeriksaan', 'menunggu_penanganan'], true)) {
                $edit = $candidate;
            }
        }

        return view('karyawan/barang-rusak/index', [
            'f' => $f,
            'page' => $page,
            'per' => 5,
            'total' => $total,
            'rows' => $rows,
            'stat' => $this->m->stat(),
            'tab' => $this->m->tabCounts(),
            'master' => $this->m->master(),
            'detail' => $detail,
            'fotos' => $detail ? $this->m->fotos($detail['id']) : [],
            'logs' => $detail ? $this->m->logs($detail['id']) : [],
            'edit' => $edit,
            'editFotos' => $edit ? $this->m->fotos($edit['id']) : [],
            'riwayat' => $this->m->riwayatSelesai(),
            'role' => $this->peran(),
            'base' => $this->base(),
            'nama' => $this->aktor(),
            'title' => 'Barang Rusak',
            'aktif' => 'barang-rusak',
        ]);
    }

    public function simpan()
    {
        $post = $this->request->getPost();
        $id = (int) ($post['id'] ?? 0);
        $suffix = $id ? '?edit=' . $id . '#formulir' : '#formulir';
        $fail = fn($message) => redirect()->to(site_url($this->base()) . $suffix)->withInput()->with('error', $message);

        $barang = $this->m->barang((int) ($post['barang_id'] ?? 0));
        $jumlah = (float) str_replace(',', '.', (string) ($post['jumlah'] ?? 0));
        $lokasiInput = strtolower(trim((string) ($post['lokasi'] ?? 'toko')));
        $lokasi = in_array($lokasiInput, ['toko', 'gudang'], true) ? ucfirst($lokasiInput) : 'Toko';
        $jenis = ($post['jenis'] ?? '') === 'kedaluwarsa' ? 'kedaluwarsa' : 'rusak';
        $tanggal = (string) ($post['tanggal_catat'] ?? '');
        $alasan = trim((string) ($post['alasan'] ?? ''));
        $catatan = trim((string) ($post['catatan'] ?? ''));

        if (!$barang) return $fail('Barang tidak ditemukan pada master barang toko ini.');
        if ($jumlah <= 0) return $fail('Jumlah harus lebih dari 0.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) return $fail('Tanggal pencatatan tidak valid.');
        if ($alasan === '') return $fail('Alasan kerusakan atau detail kedaluwarsa wajib diisi.');

        $stokTersedia = (float) ($lokasi === 'gudang' ? $barang['stok_gudang'] : $barang['stok_toko']);
        if ($jumlah > $stokTersedia) {
            return $fail('Jumlah melebihi stok ' . $lokasi . ' yang tersedia (' . $stokTersedia . ' ' . $barang['satuan'] . ').');
        }

        $files = array_values(array_filter(
            $this->request->getFileMultiple('foto') ?: [],
            static fn($file) => $file && $file->getError() !== UPLOAD_ERR_NO_FILE
        ));

        foreach ($files as $file) {
            if (!$file->isValid()) return $fail('Foto gagal diunggah: ' . $file->getErrorString());
            if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) return $fail('Foto harus JPG atau PNG.');
            if ($file->getSize() > 5 * 1024 * 1024) return $fail('Ukuran setiap foto maksimal 5 MB.');
        }

        // Tabel saat ini hanya memiliki satu kolom foto.
        $files = array_slice($files, 0, 1);

        $existing = $id ? $this->m->find($id) : null;
        if ($id && (!$existing || !in_array($existing['status'], ['menunggu_pemeriksaan', 'menunggu_penanganan'], true))) {
            return $fail('Catatan tidak ditemukan atau sudah diproses.');
        }
        if (!$id && !$files) return $fail('Minimal satu foto bukti kondisi fisik wajib diunggah.');

        $savedPhotos = [];
        $folder = FCPATH . 'uploads/rusak';

        if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
            return $fail('Folder unggahan foto tidak dapat dibuat.');
        }

        foreach ($files as $file) {
            $name = $file->getRandomName();
            if (!$file->move($folder, $name)) return $fail('Foto gagal dipindahkan ke folder unggahan.');
            $savedPhotos[] = [$name, $file->getClientName()];
        }

        $result = $this->m->simpan($id, [
            'barang_id' => $barang['id'],
            'jumlah' => $jumlah,
            'lokasi' => $lokasi,
            'tanggal_catat' => $tanggal,
            'jenis' => $jenis,
            'tanggal_exp' => (string) ($post['tanggal_exp'] ?? ''),
            'alasan' => $alasan,
            'catatan' => $catatan,
        ], $savedPhotos, $this->aktor());

        if (!$result) return $fail('Gagal menyimpan catatan. Periksa kembali struktur kolom database.');

        return $this->back('ok', 'Catatan barang rusak/kedaluwarsa berhasil disimpan.', '?pilih=' . $result . '#detail');
    }

    public function verifikasi($id)
    {
        $ok = $this->m->verifikasi((int) $id, $this->aktor());
        return $this->back(
            $ok ? 'ok' : 'error',
            $ok ? 'Catatan terverifikasi dan menunggu keputusan Owner.' : 'Catatan tidak dapat diverifikasi.',
            '?pilih=' . (int) $id . '#detail'
        );
    }

    public function otorisasi($id)
    {
        if ($this->peran() !== 'pemilik') {
            return $this->back('error', 'Hanya Owner yang dapat mengonfirmasi penanganan.', '?pilih=' . (int) $id . '#detail');
        }

        $action = (string) $this->request->getPost('penanganan');
        if (!in_array($action, ['digunakan_sendiri', 'dimusnahkan'], true)) {
            return $this->back('error', 'Pilih tindakan penanganan akhir.', '?pilih=' . (int) $id . '#detail');
        }

        $error = $this->m->otorisasi(
            (int) $id,
            $action,
            trim((string) $this->request->getPost('catatan_owner')),
            $this->aktor()
        );

        return $this->back(
            $error ? 'error' : 'ok',
            $error ?: 'Penanganan disetujui dan stok berhasil diperbarui.',
            '?pilih=' . (int) $id . '#detail'
        );
    }

    public function tolak($id)
    {
        if ($this->peran() !== 'pemilik') {
            return $this->back('error', 'Hanya Owner yang dapat menolak catatan.', '?pilih=' . (int) $id . '#detail');
        }

        $ok = $this->m->tolak(
            (int) $id,
            trim((string) $this->request->getPost('catatan_owner')),
            $this->aktor()
        );

        return $this->back(
            $ok ? 'ok' : 'error',
            $ok ? 'Catatan ditolak dan stok tidak diubah.' : 'Catatan tidak dapat ditolak.',
            '?pilih=' . (int) $id . '#detail'
        );
    }

    /**
     * Ekspor laporan PDF menggunakan data database, bukan screenshot halaman.
     */
    public function ekspor()
    {
        $filter = [
            'tab' => $this->request->getGet('tab') ?? 'semua',
            'q' => trim((string) $this->request->getGet('q')),
            'tanggal' => trim((string) $this->request->getGet('tanggal')),
            'lokasi' => trim((string) $this->request->getGet('lokasi')),
            'status' => trim((string) $this->request->getGet('status')),
        ];

        $data = $this->m->dataLaporanPdf($filter);

        if (!class_exists(\Dompdf\Dompdf::class)) {
            return $this->back('error', 'Library PDF belum tersedia. Jalankan: composer require dompdf/dompdf');
        }

        $html = view('karyawan/barang-rusak/pdf_laporan', [
            'data' => $data,
            'filter' => $filter,
            'nama' => $this->aktor(),
            'dicetak' => date('d-m-Y H:i:s'),
        ]);

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="laporan-barang-rusak-' . date('Ymd') . '.pdf"')
            ->setBody($pdf->output());
    }
}
