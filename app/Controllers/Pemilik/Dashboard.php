<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\DashboardPemilikModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $model = new DashboardPemilikModel();

        $daftarToko = $model->getDaftarToko();
        $idTokoInput = $this->request->getGet('id_toko');
        $idToko = null;

        // Tidak memilih toko berarti menampilkan gabungan seluruh toko aktif.
        if ($idTokoInput !== null && $idTokoInput !== '') {
            if (!ctype_digit((string) $idTokoInput)) {
                return redirect()->to(site_url('pemilik/dashboard'))
                    ->with('error', 'Filter toko tidak valid.');
            }

            $idToko = (int) $idTokoInput;
            $idTokoValid = array_filter(
                $daftarToko,
                static fn($toko) => (int) $toko['id_toko'] === $idToko
            );

            if (empty($idTokoValid)) {
                return redirect()->to(site_url('pemilik/dashboard'))
                    ->with('error', 'Toko yang dipilih tidak ditemukan atau tidak aktif.');
            }
        }

        $data = [
            'title' => 'Dashboard Pemilik',
            'namaPemilik' => session()->get('nama_lengkap')
                ?? session()->get('nama')
                ?? 'Pemilik',
            'tanggalHariIni' => date('d F Y'),
            'daftarToko' => $daftarToko,
            'idTokoTerpilih' => $idToko,
            'namaTokoTerpilih' => $model->getNamaToko($idToko),

            'statistik' => $model->getStatistik($idToko),
            'grafikPenjualan' => $model->getGrafikPenjualan($idToko),
            'kategoriPenjualan' => $model->getPenjualanKategori($idToko),
            'produkTerlaris' => $model->getProdukTerlaris($idToko),
            'produkMenipis' => $model->getProdukPerluPerhatian($idToko),
            'ringkasanStok' => $model->getRingkasanStok($idToko),
            'pesananTerbaru' => $model->getPesananTerbaru($idToko, 'Online'),
            'pesananWhatsapp' => $model->getPesananTerbaru($idToko, 'WhatsApp'),
            'utangTerbaru' => $model->getUtangTerbaru($idToko),
            'pembelianTerbaru' => $model->getPembelianTerbaru($idToko),
            'barangRusak' => $model->getBarangRusak($idToko),
            'aktivitasTerbaru' => $model->getAktivitasTerbaru($idToko),
            'pengeluaranHariIni' => $model->getPengeluaranHariIni($idToko),
            'rekapKas' => $model->getRekapKasHariIni($idToko),
            'pembayaranUtangHariIni' => $model->getPembayaranUtangHariIni($idToko),
            'sumberPesanan' => $model->getSumberPesanan($idToko),
        ];

        return view('pemilik/dashboard/index', $data);
    }
}
