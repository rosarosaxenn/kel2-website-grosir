<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use Throwable;

class Supplier extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // =====================================================
    // HALAMAN DATA SUPPLIER
    // =====================================================
    public function index()
    {
        try {
            $supplier = $this->db->table('supplier s')
                ->select("
                    s.*,
                    COALESCE(x.jumlah_faktur, 0) AS jumlah_faktur,
                    COALESCE(x.total_pembelian, 0) AS total_pembelian,
                    x.pembelian_terakhir
                ", false)
                ->join(
                    "(SELECT
                        id_supplier,
                        COUNT(*) AS jumlah_faktur,
                        SUM(total_pembelian) AS total_pembelian,
                        MAX(tanggal_pembelian) AS pembelian_terakhir
                    FROM pembelian
                    WHERE id_supplier IS NOT NULL
                    GROUP BY id_supplier) x",
                    'x.id_supplier = s.id_supplier',
                    'left',
                    false
                )
                ->orderBy('s.nama_supplier', 'ASC')
                ->get()
                ->getResultArray();

            $totalSupplier = $this->db->table('supplier')
                ->countAllResults();

            $supplierAktif = $this->db->table('supplier')
                ->where('status_aktif', true)
                ->countAllResults();

            $supplierNonaktif = $this->db->table('supplier')
                ->where('status_aktif', false)
                ->countAllResults();

            $pembelianBulanIni = $this->db->table('pembelian')
                ->selectSum('total_pembelian', 'total')
                ->where(
                    'tanggal_pembelian >=',
                    date('Y-m-01')
                )
                ->where(
                    'tanggal_pembelian <=',
                    date('Y-m-t')
                )
                ->get()
                ->getRowArray();

            $supplierTerakhir = $this->db->table('supplier s')
                ->select('
                    s.nama_supplier,
                    p.no_faktur,
                    p.tanggal_pembelian,
                    p.total_pembelian
                ')
                ->join(
                    'pembelian p',
                    'p.id_supplier = s.id_supplier',
                    'inner'
                )
                ->orderBy('p.tanggal_pembelian', 'DESC')
                ->orderBy('p.id_pembelian', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            $supplierTerpilih = null;
            $riwayat = [];

            $idTerpilih = $this->request->getGet('detail');

            if ($idTerpilih) {
                $supplierTerpilih = $this->db->table('supplier')
                    ->where('id_supplier', (int) $idTerpilih)
                    ->get()
                    ->getRowArray();

                if ($supplierTerpilih) {
                    $riwayat = $this->db->table('pembelian')
                        ->where('id_supplier', (int) $idTerpilih)
                        ->orderBy('tanggal_pembelian', 'DESC')
                        ->orderBy('id_pembelian', 'DESC')
                        ->get()
                        ->getResultArray();
                }
            }

            return view('pemilik/supplier/index', [
                'title'              => 'Data Supplier',
                'supplier'           => $supplier,
                'totalSupplier'      => $totalSupplier,
                'supplierAktif'      => $supplierAktif,
                'supplierNonaktif'   => $supplierNonaktif,
                'totalPembelianBulan' => (float) ($pembelianBulanIni['total'] ?? 0),
                'supplierTerakhir'   => $supplierTerakhir,
                'supplierTerpilih'   => $supplierTerpilih,
                'riwayat'            => $riwayat,
            ]);

        } catch (Throwable $e) {
            log_message('error', 'Data supplier: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/dashboard'))
                ->with('error', 'Gagal membuka Data Supplier: ' . $e->getMessage());
        }
    }

    // =====================================================
    // TAMBAH SUPPLIER
    // =====================================================
    public function simpan()
    {
        $nama = trim((string) $this->request->getPost('nama_supplier'));
        $kontak = trim((string) $this->request->getPost('nama_kontak'));
        $telepon = trim((string) $this->request->getPost('no_telepon'));
        $alamat = trim((string) $this->request->getPost('alamat'));
        $catatan = trim((string) $this->request->getPost('catatan'));

        if ($nama === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Nama supplier wajib diisi.');
        }

        try {
            $data = [
                'nama_supplier' => $nama,
                'nama_kontak'   => $kontak !== '' ? $kontak : null,
                'no_telepon'    => $telepon !== '' ? $telepon : null,
                'alamat'        => $alamat !== '' ? $alamat : null,
                'catatan'       => $catatan !== '' ? $catatan : null,
                'status_aktif'  => true,
            ];

            $hasil = $this->db->table('supplier')->insert($data);

            if ($hasil === false) {
                throw new \RuntimeException('Insert supplier gagal.');
            }

            return redirect()->to(site_url('pemilik/supplier'))
                ->with('success', 'Supplier berhasil ditambahkan.');

        } catch (Throwable $e) {
            log_message('error', 'Simpan supplier: ' . $e->getMessage());

            return redirect()->back()->withInput()
                ->with('error', 'Gagal menyimpan supplier: ' . $e->getMessage());
        }
    }

    // =====================================================
    // UPDATE SUPPLIER
    // =====================================================
    public function update($id = null)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return redirect()->to(site_url('pemilik/supplier'))
                ->with('error', 'ID supplier tidak valid.');
        }

        $nama = trim((string) $this->request->getPost('nama_supplier'));
        $kontak = trim((string) $this->request->getPost('nama_kontak'));
        $telepon = trim((string) $this->request->getPost('no_telepon'));
        $alamat = trim((string) $this->request->getPost('alamat'));
        $catatan = trim((string) $this->request->getPost('catatan'));

        if ($nama === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Nama supplier wajib diisi.');
        }

        try {
            $supplier = $this->db->table('supplier')
                ->where('id_supplier', $id)
                ->get()
                ->getRowArray();

            if (!$supplier) {
                return redirect()->to(site_url('pemilik/supplier'))
                    ->with('error', 'Supplier tidak ditemukan.');
            }

            $hasil = $this->db->table('supplier')
                ->where('id_supplier', $id)
                ->update([
                    'nama_supplier' => $nama,
                    'nama_kontak'   => $kontak !== '' ? $kontak : null,
                    'no_telepon'    => $telepon !== '' ? $telepon : null,
                    'alamat'        => $alamat !== '' ? $alamat : null,
                    'catatan'       => $catatan !== '' ? $catatan : null,
                ]);

            if ($hasil === false) {
                throw new \RuntimeException('Update supplier gagal.');
            }

            return redirect()->to(site_url('pemilik/supplier'))
                ->with('success', 'Data supplier berhasil diperbarui.');

        } catch (Throwable $e) {
            log_message('error', 'Update supplier: ' . $e->getMessage());

            return redirect()->back()->withInput()
                ->with('error', 'Gagal memperbarui supplier: ' . $e->getMessage());
        }
    }

    // =====================================================
    // AKTIF / NONAKTIF SUPPLIER
    // =====================================================
    public function status($id = null)
    {
        $id = (int) $id;

        try {
            $supplier = $this->db->table('supplier')
                ->where('id_supplier', $id)
                ->get()
                ->getRowArray();

            if (!$supplier) {
                return redirect()->to(site_url('pemilik/supplier'))
                    ->with('error', 'Supplier tidak ditemukan.');
            }

            $statusBaru = !$supplier['status_aktif'];

            $hasil = $this->db->table('supplier')
                ->where('id_supplier', $id)
                ->update(['status_aktif' => $statusBaru]);

            if ($hasil === false) {
                throw new \RuntimeException('Status supplier gagal diubah.');
            }

            return redirect()->to(site_url('pemilik/supplier'))
                ->with('success', 'Status supplier berhasil diperbarui.');

        } catch (Throwable $e) {
            log_message('error', 'Status supplier: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/supplier'))
                ->with('error', 'Gagal mengubah status supplier.');
        }
    }

    // =====================================================
    // HAPUS SUPPLIER
    // =====================================================
    public function hapus($id = null)
    {
        $id = (int) $id;

        try {
            $supplier = $this->db->table('supplier')
                ->where('id_supplier', $id)
                ->get()
                ->getRowArray();

            if (!$supplier) {
                return redirect()->to(site_url('pemilik/supplier'))
                    ->with('error', 'Supplier tidak ditemukan.');
            }

            $jumlahPembelian = $this->db->table('pembelian')
                ->where('id_supplier', $id)
                ->countAllResults();

            if ($jumlahPembelian > 0) {
                return redirect()->to(site_url('pemilik/supplier'))
                    ->with('error', 'Supplier memiliki riwayat pembelian. Nonaktifkan supplier, jangan dihapus.');
            }

            $hasil = $this->db->table('supplier')
                ->where('id_supplier', $id)
                ->delete();

            if ($hasil === false) {
                throw new \RuntimeException('Hapus supplier gagal.');
            }

            return redirect()->to(site_url('pemilik/supplier'))
                ->with('success', 'Supplier berhasil dihapus.');

        } catch (Throwable $e) {
            log_message('error', 'Hapus supplier: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/supplier'))
                ->with('error', 'Gagal menghapus supplier: ' . $e->getMessage());
        }
    }


    // =====================================================
    // EKSPOR LAPORAN DATA SUPPLIER KE PDF
    // =====================================================
    public function eksporPdf()
    {
        try {
            $supplier = $this->db->table('supplier s')
                ->select("
                    s.*,
                    COALESCE(x.jumlah_faktur, 0) AS jumlah_faktur,
                    COALESCE(x.total_pembelian, 0) AS total_pembelian,
                    x.pembelian_terakhir
                ", false)
                ->join(
                    "(SELECT
                        id_supplier,
                        COUNT(*) AS jumlah_faktur,
                        SUM(total_pembelian) AS total_pembelian,
                        MAX(tanggal_pembelian) AS pembelian_terakhir
                    FROM pembelian
                    WHERE id_supplier IS NOT NULL
                    GROUP BY id_supplier) x",
                    'x.id_supplier = s.id_supplier',
                    'left',
                    false
                )
                ->orderBy('s.nama_supplier', 'ASC')
                ->get()
                ->getResultArray();

            $totalSupplier = count($supplier);
            $supplierAktif = 0;
            $totalPembelian = 0;

            foreach ($supplier as $item) {
                $aktif = in_array(
                    $item['status_aktif'] ?? null,
                    [true, 1, '1', 't', 'true', 'yes'],
                    true
                );

                if ($aktif) {
                    $supplierAktif++;
                }

                $totalPembelian += (float) ($item['total_pembelian'] ?? 0);
            }

            if (!class_exists(\Dompdf\Dompdf::class)) {
                throw new \RuntimeException(
                    'Dompdf belum tersedia. Jalankan composer require dompdf/dompdf.'
                );
            }

            $html = view('pemilik/supplier/laporan_pdf', [
                'supplier'       => $supplier,
                'totalSupplier'  => $totalSupplier,
                'supplierAktif'  => $supplierAktif,
                'supplierNonaktif' => $totalSupplier - $supplierAktif,
                'totalPembelian' => $totalPembelian,
                'tanggalCetak'   => date('d/m/Y H:i'),
            ]);

            $dompdf = new \Dompdf\Dompdf([
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ]);

            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            $namaFile = 'Laporan_Data_Supplier_' . date('Ymd_His') . '.pdf';

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"')
                ->setBody($dompdf->output());

        } catch (Throwable $e) {
            log_message('error', 'Ekspor PDF supplier: ' . $e->getMessage());

            return redirect()->to(site_url('pemilik/supplier'))
                ->with('error', 'Gagal mengekspor PDF supplier: ' . $e->getMessage());
        }
    }

}
