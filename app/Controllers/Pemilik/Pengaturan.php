<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\PengaturanTokoModel;

class Pengaturan extends BaseController
{
    protected $pengaturanModel;

    public function __construct()
    {
        $this->pengaturanModel = new PengaturanTokoModel();
    }

    private function defaultKonfigurasi()
    {
        return [
            'logo' => '',
            'nama_brand' => 'Grosir Bu Dewi',
            'tagline' => 'Pusat Kebutuhan Harian & Grosir Serba Ada',
            'nib' => '',
            'jenis_usaha' => 'Grosir dan Eceran',
            'lokasi_gudang' => '',
            'lokasi_toko' => '',
            'kapasitas_gudang' => '',
            'whatsapp' => '',
            'telepon' => '',
            'email' => '',
            'website' => '',
            'jam_buka' => '08:30',
            'jam_tutup' => '17:00',
            'hari_operasional' => 'Senin - Sabtu',
            'catatan_operasional' => '',
            'kebijakan_pengiriman' => '100% Self Pick-up',
            'ongkos_kirim' => '0',
            'syarat_pembayaran' => '',
            'catatan_nota' => '',
            'footer_nota' => 'Terima kasih telah berbelanja di Grosir Bu Dewi.'
        ];
    }

    private function ambilToko()
    {
        return $this->pengaturanModel->getTokoAktif();
    }

    public function index()
    {
        $toko = $this->ambilToko();

        if (!$toko) {
            return redirect()->back()->with(
                'error',
                'Data toko aktif belum tersedia.'
            );
        }

        $record = $this->pengaturanModel
            ->getPengaturan($toko['id_toko']);

        $konfigurasi = $this->defaultKonfigurasi();

        if ($record && !empty($record['konfigurasi'])) {
            $tersimpan = json_decode(
                $record['konfigurasi'],
                true
            );

            if (is_array($tersimpan)) {
                $konfigurasi = array_merge(
                    $konfigurasi,
                    $tersimpan
                );
            }
        }

        if ($record && !empty($record['logo'])) {
            $konfigurasi['logo'] = $record['logo'];
        }

        $data = [
            'toko' => $toko,
            'konfigurasi' => $konfigurasi
        ];

        return view('pemilik/pengaturan-toko/index', $data);
    }

    public function simpan()
    {
        $toko = $this->ambilToko();

        if (!$toko) {
            return redirect()->back()->with(
                'error',
                'Toko aktif tidak ditemukan.'
            );
        }

        $idToko = $toko['id_toko'];
        $record = $this->pengaturanModel->getPengaturan($idToko);

        $konfigurasi = $this->defaultKonfigurasi();

        if ($record && !empty($record['konfigurasi'])) {
            $lama = json_decode($record['konfigurasi'], true);

            if (is_array($lama)) {
                $konfigurasi = array_merge($konfigurasi, $lama);
            }
        }

        $fields = [
            'nama_brand',
            'tagline',
            'nib',
            'jenis_usaha',
            'lokasi_gudang',
            'lokasi_toko',
            'kapasitas_gudang',
            'whatsapp',
            'telepon',
            'email',
            'website',
            'jam_buka',
            'jam_tutup',
            'hari_operasional',
            'catatan_operasional',
            'kebijakan_pengiriman',
            'ongkos_kirim',
            'syarat_pembayaran',
            'catatan_nota',
            'footer_nota'
        ];

        foreach ($fields as $field) {
            $value = $this->request->getPost($field);

            if ($value !== null) {
                $konfigurasi[$field] = trim((string) $value);
            }
        }

        $logoPath = null;
        $logo = $this->request->getFile('logo');

        if ($logo && $logo->isValid() && !$logo->hasMoved()) {
            $validasi = [
                'logo' => [
                    'label' => 'Logo toko',
                    'rules' => 'uploaded[logo]|is_image[logo]|mime_in[logo,image/png,image/jpg,image/jpeg,image/webp]|max_size[logo,2048]'
                ]
            ];

            if (!$this->validate($validasi)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', $this->validator->getError('logo'));
            }

            $folder = FCPATH . 'uploads/logo-toko/';

            if (!is_dir($folder)) {
                mkdir($folder, 0775, true);
            }

            $namaFile = $logo->getRandomName();
            $logo->move($folder, $namaFile);

            $logoPath = 'uploads/logo-toko/' . $namaFile;
            $konfigurasi['logo'] = $logoPath;
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $this->pengaturanModel->updateIdentitasToko(
                $idToko,
                [
                    'nama_toko' => $konfigurasi['nama_brand'],
                    'alamat' => $konfigurasi['lokasi_toko'],
                    'no_telepon' => $konfigurasi['telepon']
                ]
            );

            $this->pengaturanModel->simpanPengaturan(
                $idToko,
                $konfigurasi,
                $logoPath
            );

            $idPengguna = session()->get('id_pengguna');

            $this->pengaturanModel->catatRiwayat(
                $idToko,
                $idPengguna,
                'Memperbarui pengaturan toko',
                'Pemilik memperbarui profil, lokasi, kontak, jam operasional, dan kebijakan toko.'
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Gagal menyimpan pengaturan toko.'
                );
            }

            $db->transCommit();

            return redirect()
                ->to(site_url('pemilik/pengaturan-toko'))
                ->with('success', 'Semua pengaturan toko berhasil disimpan.');
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'Pengaturan toko: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Pengaturan gagal disimpan: ' . $e->getMessage());
        }
    }

    public function reset()
    {
        $toko = $this->ambilToko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Toko tidak ditemukan.');
        }

        $this->pengaturanModel->simpanPengaturan(
            $toko['id_toko'],
            $this->defaultKonfigurasi()
        );

        $this->pengaturanModel->catatRiwayat(
            $toko['id_toko'],
            session()->get('id_pengguna'),
            'Reset pengaturan toko',
            'Pengaturan dikembalikan ke nilai default.'
        );

        return redirect()
            ->to(site_url('pemilik/pengaturan-toko'))
            ->with('success', 'Pengaturan berhasil dikembalikan ke default.');
    }

    public function riwayat()
    {
        $toko = $this->ambilToko();

        if (!$toko) {
            return $this->response->setJSON([]);
        }

        return $this->response->setJSON(
            $this->pengaturanModel->getRiwayat($toko['id_toko'])
        );
    }

    public function pratinjau()
    {
        $toko = $this->ambilToko();

        if (!$toko) {
            return redirect()->back()->with('error', 'Toko tidak ditemukan.');
        }

        $record = $this->pengaturanModel
            ->getPengaturan($toko['id_toko']);

        $konfigurasi = $this->defaultKonfigurasi();

        if ($record && !empty($record['konfigurasi'])) {
            $tersimpan = json_decode($record['konfigurasi'], true);

            if (is_array($tersimpan)) {
                $konfigurasi = array_merge($konfigurasi, $tersimpan);
            }
        }

        return view('pemilik/pengaturan-toko/pratinjau', [
            'toko' => $toko,
            'konfigurasi' => $konfigurasi
        ]);
    }
}
