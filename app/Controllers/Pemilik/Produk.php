<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\BarangModel;

class Produk extends BaseController
{
    private ?int $idToko = null;

    /** Mengambil toko aktif berdasarkan akun yang sedang login. */
    private function getIdToko(): int
    {
        if ($this->idToko !== null) {
            return $this->idToko;
        }

        $idPengguna = (int) session('id_pengguna');
        if ($idPengguna <= 0) {
            throw new \RuntimeException('Sesi pengguna tidak valid. Silakan login kembali.');
        }

        $row = \Config\Database::connect()->table('penugasan_toko pt')
            ->select('pt.id_toko')
            ->join('toko t', 't.id_toko = pt.id_toko')
            ->where('pt.id_pengguna', $idPengguna)
            ->where('pt.status_aktif', true)
            ->where('t.status_aktif', true)
            ->orderBy('pt.tanggal_mulai', 'DESC')
            ->get()->getRowArray();

        if (!$row) {
            throw new \RuntimeException('Akun ini belum memiliki penugasan toko aktif.');
        }
        $this->idToko = (int) $row['id_toko'];
        return $this->idToko;
    }

    /**
     * Mengambil data kategori dan satuan.
     */
    private function referensi(): array
    {
        $db = \Config\Database::connect();

        return [
            'kategori' => $db->table('kategori')
                ->orderBy('nama_kategori', 'ASC')
                ->get()->getResultArray(),

            'satuan' => $db->table('satuan')
                ->orderBy('nama_satuan', 'ASC')
                ->get()->getResultArray(),
        ];
    }

    /**
     * Menampilkan daftar produk.
     */
    public function index()
    {
        try {
            $idToko = $this->getIdToko();
        } catch (\Throwable $e) {
            log_message('error', 'Resolusi toko produk: ' . $e->getMessage());
            return redirect()->to(site_url('pemilik/dashboard'))->with('error', $e->getMessage());
        }

        $model = new BarangModel();
        $filter = [
            'q' => trim((string) $this->request->getGet('q')),
            'kategori' => $this->request->getGet('kategori'),
            'status' => $this->request->getGet('status'),
            'kondisi' => $this->request->getGet('kondisi'),
        ];
        $page = max(1, (int) $this->request->getGet('page'));
        $perPage = (int) $this->request->getGet('perPage');
        // Default 50 agar seluruh 50 produk toko terlihat pada satu halaman.
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 50;
        }

        $total = $model->countProduk($idToko, $filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $produk = $model->getProdukWithStok($idToko, $filter, $perPage, ($page - 1) * $perPage);

        foreach ($produk as &$p) {
            $aktif = filter_var($p['status_aktif'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $p['status_label'] = $aktif ? 'Aktif' : 'Tidak Aktif';
            $p['status_class'] = $aktif ? 's-ok' : 's-off';
        }
        unset($p);

        $ringkasan = $model->getRingkasan($idToko);
        $query = $filter;
        $query['perPage'] = $perPage;
        $baseQuery = http_build_query(array_filter($query, static fn($v) => $v !== null && $v !== ''));

        return view('pemilik/produk/index', [
            'produk' => $produk,
            'ringkasan' => $ringkasan,
            'kategori' => $model->getKategori(),
            'filter' => $filter,
            'perPage' => $perPage,
            'page' => $page,
            'total' => $total,
            'totalPages' => $totalPages,
            'baseQuery' => $baseQuery,
            'nomorAwal' => (($page - 1) * $perPage) + 1,
        ]);
    }


    /**
     * Mengunduh laporan data produk dalam format PDF.
     * Filter pencarian yang sedang digunakan pada halaman produk ikut diterapkan.
     */
    public function unduhLaporan()
    {
        try {
            $idToko = $this->getIdToko();

            $filter = [
                'q' => trim((string) $this->request->getGet('q')),
                'kategori' => $this->request->getGet('kategori'),
                'status' => $this->request->getGet('status'),
                'kondisi' => $this->request->getGet('kondisi'),
            ];

            $model = new BarangModel();
            $total = $model->countProduk($idToko, $filter);

            // Ambil seluruh hasil filter, bukan hanya baris pada halaman aktif.
            $produk = $model->getProdukWithStok(
                $idToko,
                $filter,
                max(1, $total),
                0
            );

            foreach ($produk as &$item) {
                $aktif = filter_var($item['status_aktif'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $item['status_label'] = $aktif ? 'Aktif' : 'Tidak Aktif';
            }
            unset($item);

            $html = view('pemilik/produk/laporan_pdf', [
                'produk' => $produk,
                'total' => $total,
                'filter' => $filter,
                'tanggalCetak' => date('d-m-Y H:i:s'),
            ]);

            if (!class_exists(\Dompdf\Dompdf::class)) {
                throw new \RuntimeException(
                    'Dompdf belum terpasang. Jalankan: composer require dompdf/dompdf'
                );
            }

            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'DejaVu Sans');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            $namaFile = 'laporan-data-produk-' . date('Ymd-His') . '.pdf';

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"')
                ->setBody($dompdf->output());
        } catch (\Throwable $e) {
            log_message('error', 'Unduh laporan produk PDF: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/produk'))
                ->with('error', 'Laporan PDF gagal dibuat: ' . $e->getMessage());
        }
    }

    /**
     * Form tambah produk.
     */
    public function tambah()
    {
        return view(
            'pemilik/produk/tambah',
            $this->referensi()
        );
    }

    /**
     * Menyimpan produk baru.
     */
    
public function simpan()
{
    $rules = [
        'kode_barang'  => 'required|max_length[50]',
        'nama_barang'  => 'required|max_length[150]',
        'id_kategori'  => 'required|integer',
        'id_satuan'    => 'required|integer',
        'harga_beli'   => 'required|decimal',
        'harga_jual'   => 'required|decimal',
        'stok_minimum' => 'required|decimal',
        'stok_toko'    => 'required|decimal',
        'stok_gudang'  => 'required|decimal',
    ];

    if (!$this->validate($rules)) {
        return redirect()->back()
            ->withInput()
            ->with('errors', $this->validator->getErrors());
    }

    $punyaKedaluwarsa = $this->request->getPost('punya_kedaluwarsa') === '1';

    $tanggalKedaluwarsa = $punyaKedaluwarsa
        ? $this->request->getPost('tanggal_kedaluwarsa')
        : null;

    $nomorBatch = $punyaKedaluwarsa
        ? trim((string) $this->request->getPost('nomor_batch'))
        : null;

    if ($punyaKedaluwarsa && empty($tanggalKedaluwarsa)) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Tanggal kedaluwarsa wajib diisi.');
    }

    if ($punyaKedaluwarsa) {
        $tanggal = \DateTime::createFromFormat('Y-m-d', $tanggalKedaluwarsa);

        if (!$tanggal || $tanggal->format('Y-m-d') !== $tanggalKedaluwarsa) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format tanggal kedaluwarsa tidak valid.');
        }
    }

    $db = \Config\Database::connect();
    $model = new BarangModel();

    // Cegah kode produk yang sama, tanpa membedakan huruf besar dan kecil.
    $kodeBarang = trim((string) $this->request->getPost('kode_barang'));
    $kodeBarangAda = $db->query(
        'SELECT 1 FROM barang WHERE LOWER(TRIM(kode_barang)) = ? LIMIT 1',
        [strtolower($kodeBarang)]
    )->getRowArray();

    if ($kodeBarangAda) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Kode produk sudah terdaftar. Silakan gunakan kode produk lain.');
    }

    $namaGambar = null;
    $fileGambar = $this->request->getFile('gambar');

    // Upload gambar jika dipilih.
    if ($fileGambar && $fileGambar->getError() !== UPLOAD_ERR_NO_FILE) {

        if (!$fileGambar->isValid()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Upload gambar gagal.');
        }

        $tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($fileGambar->getMimeType(), $tipeDiizinkan, true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format gambar harus JPG, PNG, atau WEBP.');
        }

        if ($fileGambar->getSize() > 5 * 1024 * 1024) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ukuran gambar maksimal 5 MB.');
        }

        $folderGambar = FCPATH . 'uploads/produk/';

        if (!is_dir($folderGambar)) {
            mkdir($folderGambar, 0775, true);
        }

        $namaGambar = $fileGambar->getRandomName();

        try {
            $fileGambar->move($folderGambar, $namaGambar);
        } catch (\Throwable $e) {
            log_message('error', 'Upload gambar: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gambar gagal disimpan.');
        }
    }

    $data = [
        'kode_barang'          => $kodeBarang,
        'nama_barang'          => trim($this->request->getPost('nama_barang')),
        'id_kategori'          => (int) $this->request->getPost('id_kategori'),
        'id_satuan'            => (int) $this->request->getPost('id_satuan'),
        'harga_beli'           => $this->request->getPost('harga_beli'),
        'harga_jual'           => $this->request->getPost('harga_jual'),
        'stok_minimum'         => $this->request->getPost('stok_minimum'),
        'punya_kedaluwarsa'   => $punyaKedaluwarsa,
        'tanggal_kedaluwarsa' => $tanggalKedaluwarsa,
        'nomor_batch'          => $nomorBatch,
        'deskripsi'            => $this->request->getPost('deskripsi'),
        'gambar'               => $namaGambar,
        'tampil_di_katalog'    => $this->request->getPost('tampil_di_katalog') === '1',
        'status_aktif'         => $this->request->getPost('status_aktif') === '1',
    ];

    $db->transBegin();

    try {
        $model->insert($data);

        $idBarang = $model->getInsertID();

        if (!$idBarang) {
            throw new \RuntimeException('Gagal menyimpan produk.');
        }

        $this->simpanStok(
            (int) $idBarang,
            'Toko',
            (float) $this->request->getPost('stok_toko')
        );

        $this->simpanStok(
            (int) $idBarang,
            'Gudang',
            (float) $this->request->getPost('stok_gudang')
        );

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Transaksi database gagal.');
        }

        $db->transCommit();

        return redirect()->to(site_url('pemilik/produk'))
            ->with('success', 'Produk berhasil ditambahkan.');

    } catch (\Throwable $e) {
        $db->transRollback();

        if ($namaGambar && is_file(FCPATH . 'uploads/produk/' . $namaGambar)) {
            unlink(FCPATH . 'uploads/produk/' . $namaGambar);
        }

        log_message('error', 'Simpan produk: ' . $e->getMessage());

        return redirect()->back()
            ->withInput()
            ->with('error', 'Gagal menyimpan produk: ' . $e->getMessage());
    }
}


    /**
     * Menampilkan form edit produk.
     */
    public function edit($id = null)
    {
        $model = new BarangModel();
        $produk = $model->find($id);

        if (!$produk) {
            return redirect()->to('pemilik/produk')
                ->with('error', 'Produk tidak ditemukan.');
        }

        $db = \Config\Database::connect();

        $stok = $db->table('stok')
            ->where('id_barang', $id)
            ->where('id_toko', $this->getIdToko())
            ->get()->getResultArray();

        $stokToko = 0;
        $stokGudang = 0;

        foreach ($stok as $s) {
            if ($s['lokasi'] === 'Toko') {
                $stokToko = $s['jumlah'];
            }

            if ($s['lokasi'] === 'Gudang') {
                $stokGudang = $s['jumlah'];
            }
        }

        return view('pemilik/produk/edit', array_merge(
            $this->referensi(),
            [
                'produk' => $produk,
                'stokToko' => $stokToko,
                'stokGudang' => $stokGudang,
            ]
        ));
    }

    /**
     * Memperbarui produk dan menangani upload gambar.
     */
   
public function update($id = null)
{
    $model = new BarangModel();
    $produk = $model->find($id);

    if (!$produk) {
        return redirect()->to(site_url('pemilik/produk'))
            ->with('error', 'Produk tidak ditemukan.');
    }

    $rules = [
        'kode_barang'  => 'required|max_length[50]',
        'nama_barang'  => 'required|max_length[150]',
        'id_kategori'  => 'required|integer',
        'id_satuan'    => 'required|integer',
        'harga_beli'   => 'required|decimal',
        'harga_jual'   => 'required|decimal',
        'stok_minimum' => 'required|decimal',
        'stok_toko'    => 'required|decimal',
        'stok_gudang'  => 'required|decimal',
    ];

    if (!$this->validate($rules)) {
        return redirect()->back()
            ->withInput()
            ->with('errors', $this->validator->getErrors());
    }

    $punyaKedaluwarsa = $this->request->getPost('punya_kedaluwarsa') === '1';

    $tanggalKedaluwarsa = $punyaKedaluwarsa
        ? $this->request->getPost('tanggal_kedaluwarsa')
        : null;

    $nomorBatch = $punyaKedaluwarsa
        ? trim((string) $this->request->getPost('nomor_batch'))
        : null;

    if ($punyaKedaluwarsa && empty($tanggalKedaluwarsa)) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Tanggal kedaluwarsa wajib diisi.');
    }

    if ($punyaKedaluwarsa) {
        $tanggal = \DateTime::createFromFormat('Y-m-d', $tanggalKedaluwarsa);

        if (!$tanggal || $tanggal->format('Y-m-d') !== $tanggalKedaluwarsa) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format tanggal kedaluwarsa tidak valid.');
        }
    }

    // Ambil koneksi database sebelum digunakan untuk membaca stok sebelumnya.
    $db = \Config\Database::connect();

    // Ambil stok toko sebelum perubahan untuk mendeteksi kondisi yang baru melewati batas minimum.
    $idTokoAktif = $this->getIdToko();

    $stokSebelumnyaRow = $db->table('stok')
        ->select('jumlah')
        ->where('id_barang', (int) $id)
        ->where('id_toko', $idTokoAktif)
        ->where('lokasi', 'Toko')
        ->get()
        ->getRowArray();

    $stokTokoSebelumnya = (float) ($stokSebelumnyaRow['jumlah'] ?? 0);
    $stokMinimumSebelumnya = (float) ($produk['stok_minimum'] ?? 0);
    $stokTokoBaru = (float) $this->request->getPost('stok_toko');
    $stokMinimumBaru = (float) $this->request->getPost('stok_minimum');

    $namaGambar = $produk['gambar'] ?? '';
    $gambarBaru = null;

    $fileGambar = $this->request->getFile('gambar');

    if ($fileGambar && $fileGambar->getError() !== UPLOAD_ERR_NO_FILE) {

        if (!$fileGambar->isValid()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Upload gambar gagal.');
        }

        $tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($fileGambar->getMimeType(), $tipeDiizinkan, true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format gambar harus JPG, PNG, atau WEBP.');
        }

        if ($fileGambar->getSize() > 5 * 1024 * 1024) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ukuran gambar maksimal 5 MB.');
        }

        $folderGambar = FCPATH . 'uploads/produk/';

        if (!is_dir($folderGambar)) {
            mkdir($folderGambar, 0775, true);
        }

        $gambarBaru = $fileGambar->getRandomName();

        try {
            $fileGambar->move($folderGambar, $gambarBaru);
            $namaGambar = $gambarBaru;
        } catch (\Throwable $e) {
            log_message('error', 'Upload gambar update: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gambar gagal disimpan.');
        }
    }

    $data = [
        'kode_barang'          => trim($this->request->getPost('kode_barang')),
        'nama_barang'          => trim($this->request->getPost('nama_barang')),
        'id_kategori'          => (int) $this->request->getPost('id_kategori'),
        'id_satuan'            => (int) $this->request->getPost('id_satuan'),
        'harga_beli'           => $this->request->getPost('harga_beli'),
        'harga_jual'           => $this->request->getPost('harga_jual'),
        'stok_minimum'         => $this->request->getPost('stok_minimum'),
        'punya_kedaluwarsa'   => $punyaKedaluwarsa,
        'tanggal_kedaluwarsa' => $tanggalKedaluwarsa,
        'nomor_batch'          => $nomorBatch,
        'deskripsi'            => $this->request->getPost('deskripsi'),
        'gambar'               => $namaGambar,
        'tampil_di_katalog'    => $this->request->getPost('tampil_di_katalog') === '1',
        'status_aktif'         => $this->request->getPost('status_aktif') === '1',
    ];

    $db->transBegin();

    try {
        $model->update($id, $data);

        $this->simpanStok(
            (int) $id,
            'Toko',
            (float) $this->request->getPost('stok_toko')
        );

        $this->simpanStok(
            (int) $id,
            'Gudang',
            (float) $this->request->getPost('stok_gudang')
        );

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Update database gagal.');
        }

        $db->transCommit();

        // Email dikirim hanya saat stok toko berubah dari aman menjadi di bawah minimum.
        // Stok gudang tidak ikut dihitung.
        $sebelumnyaAman = $stokTokoSebelumnya >= $stokMinimumSebelumnya;
        $sekarangMenipis = $stokTokoBaru < $stokMinimumBaru;

        if ($sebelumnyaAman && $sekarangMenipis) {
            $this->kirimNotifikasiStokMinimum(
                (int) $id,
                (string) ($produk['nama_barang'] ?? $data['nama_barang']),
                $stokTokoBaru,
                $stokMinimumBaru
            );
        }

        // Hapus gambar lama setelah update berhasil.
        if ($gambarBaru !== null && !empty($produk['gambar'])) {
            $gambarLama = basename(
                str_replace('\\', '/', $produk['gambar'])
            );

            $pathLama = FCPATH . 'uploads/produk/' . $gambarLama;

            if (is_file($pathLama)) {
                unlink($pathLama);
            }
        }

        return redirect()->to(site_url('pemilik/produk'))
            ->with('success', 'Data produk berhasil diperbarui.');

    } catch (\Throwable $e) {
        $db->transRollback();

        if ($gambarBaru && is_file(FCPATH . 'uploads/produk/' . $gambarBaru)) {
            unlink(FCPATH . 'uploads/produk/' . $gambarBaru);
        }

        log_message('error', 'Update produk: ' . $e->getMessage());

        return redirect()->back()
            ->withInput()
            ->with('error', 'Gagal memperbarui produk: ' . $e->getMessage());
    }
}

    /**
     * Mengirim email kepada pemilik ketika stok toko baru saja turun di bawah stok minimum.
     * Alamat penerima diambil dari EMAIL_PEMILIK pada file .env.
     */
    private function kirimNotifikasiStokMinimum(
        int $idBarang,
        string $namaBarang,
        float $stokToko,
        float $stokMinimum
    ): void {
        $emailPemilik = trim((string) getenv('EMAIL_PEMILIK'));

        if ($emailPemilik === '' || !filter_var($emailPemilik, FILTER_VALIDATE_EMAIL)) {
            log_message('error', 'Notifikasi stok minimum tidak dikirim: EMAIL_PEMILIK belum diisi atau tidak valid.');
            return;
        }

        try {
            $mailer = service('email');
            $stokTampil = number_format($stokToko, 2, ',', '.');
            $minimumTampil = number_format($stokMinimum, 2, ',', '.');
            $namaAman = htmlspecialchars($namaBarang, ENT_QUOTES, 'UTF-8');

            $mailer->clear(true);
            $mailer->setTo($emailPemilik);
            $mailer->setSubject('Peringatan Stok Minimum: ' . $namaBarang);
            $mailer->setMessage(
                '<!doctype html><html lang="id"><head><meta charset="UTF-8"></head>' .
                '<body style="font-family:Arial,sans-serif;color:#263238;line-height:1.6">' .
                '<div style="max-width:620px;margin:24px auto;padding:24px;border:1px solid #e5e7eb;border-radius:12px">' .
                '<h2 style="color:#b45309">Peringatan Stok Produk</h2>' .
                '<p>Stok produk berikut di toko sudah berada di bawah ambang minimum.</p>' .
                '<table style="border-collapse:collapse;width:100%">' .
                '<tr><td style="padding:8px;border:1px solid #e5e7eb">ID Produk</td><td style="padding:8px;border:1px solid #e5e7eb">' . $idBarang . '</td></tr>' .
                '<tr><td style="padding:8px;border:1px solid #e5e7eb">Nama Produk</td><td style="padding:8px;border:1px solid #e5e7eb">' . $namaAman . '</td></tr>' .
                '<tr><td style="padding:8px;border:1px solid #e5e7eb">Stok Toko Saat Ini</td><td style="padding:8px;border:1px solid #e5e7eb"><strong>' . $stokTampil . '</strong></td></tr>' .
                '<tr><td style="padding:8px;border:1px solid #e5e7eb">Stok Minimum</td><td style="padding:8px;border:1px solid #e5e7eb"><strong>' . $minimumTampil . '</strong></td></tr>' .
                '</table>' .
                '<p>Segera lakukan pengisian stok toko. Peringatan ini hanya menggunakan stok toko dan tidak menjumlahkan stok gudang.</p>' .
                '<p>Grosir Bu Dewi</p></div></body></html>'
            );

            if (!$mailer->send(false)) {
                log_message('error', 'Email peringatan stok minimum gagal dikirim untuk barang ID ' . $idBarang . '.');
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim email peringatan stok minimum barang ID ' . $idBarang . ': ' . $e->getMessage());
        }
    }

    /**
     * Menyimpan atau memperbarui stok produk.
     */
    private function simpanStok(
        int $idBarang,
        string $lokasi,
        float $jumlah
    ): void {
        $db = \Config\Database::connect();

        $builder = $db->table('stok');

        $existing = $builder
            ->where('id_barang', $idBarang)
            ->where('id_toko', $this->getIdToko())
            ->where('lokasi', $lokasi)
            ->get()->getRowArray();

        $data = [
            'id_toko' => $this->getIdToko(),
            'id_barang' => $idBarang,
            'lokasi' => $lokasi,
            'jumlah' => $jumlah,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $builder->where('id_stok', $existing['id_stok'])
                ->update($data);
        } else {
            $builder->insert($data);
        }
    }

    /**
     * Menampilkan detail produk.
     */
    public function detail($id = null)
    {
        $produk = (new BarangModel())
            ->getProdukWithStok($this->getIdToko());

        $hasil = null;

        foreach ($produk as $p) {
            if ((int) $p['id_barang'] === (int) $id) {
                $hasil = $p;
                break;
            }
        }

        if (!$hasil) {
            return redirect()->to('pemilik/produk')
                ->with('error', 'Produk tidak ditemukan.');
        }

        return view('pemilik/produk/detail', [
            'produk' => $hasil,
        ]);
    }
/**
 * Menampilkan halaman konfirmasi hapus produk.
 */
public function konfirmasiHapus($id = null)
{
    $model = new BarangModel();
    $produk = $model->find($id);

    if (!$produk) {
        return redirect()->to(site_url('pemilik/produk'))
            ->with('error', 'Produk tidak ditemukan.');
    }

    return view('pemilik/produk/hapus', [
        'produk' => $produk
    ]);
}
    /**
     * Mengarsipkan produk.
     */
   public function hapus($id = null)
{
    $model = new BarangModel();
    $db = \Config\Database::connect();

    $produk = $model->find($id);

    if (!$produk) {
        return redirect()->to(site_url('pemilik/produk'))
            ->with('error', 'Produk tidak ditemukan.');
    }

    $db->transBegin();

    try {
        // Hapus stok produk
        $db->table('stok')
            ->where('id_barang', $id)
            ->delete();

        // Hapus produk permanen
        $model->delete($id);

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Gagal menghapus produk.');
        }

        $db->transCommit();

        // Hapus gambar produk jika ada
        $namaGambar = basename(
            str_replace('\\', '/', (string) ($produk['gambar'] ?? ''))
        );

        if ($namaGambar !== '') {
            $path = FCPATH . 'uploads/produk/' . $namaGambar;

            if (is_file($path)) {
                unlink($path);
            }
        }

        return redirect()->to(site_url('pemilik/produk'))
            ->with('success', 'Produk berhasil dihapus!');

    } catch (\Throwable $e) {
        $db->transRollback();

        log_message('error', 'Hapus produk: ' . $e->getMessage());

        return redirect()->to(site_url('pemilik/produk'))
            ->with('error', 'Produk gagal dihapus. ' . $e->getMessage());
    }
}
}
