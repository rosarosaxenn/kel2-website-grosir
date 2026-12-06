<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;
use App\Models\KategoriModel;

class Kategori extends BaseController
{
    protected $kategoriModel;

    public function __construct()
    {
        $this->kategoriModel = new KategoriModel();
    }

    public function index()
    {
        $kategori = $this->kategoriModel->getKategoriWithJumlahProduk();

        $statistik = $this->kategoriModel->getStatistik();

        return view('pemilik/kategori/index', [
            'kategori' => $kategori,
            'statistik' => $statistik
        ]);
    }

    public function tambah()
    {
        return view('pemilik/kategori/tambah');
    }

    public function simpan()
    {
        $rules = [
            'nama_kategori' => 'required|min_length[2]|max_length[100]',
            'deskripsi' => 'permit_empty|max_length[500]',
            'status_aktif' => 'required|in_list[0,1]'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $nama = trim($this->request->getPost('nama_kategori'));

        $duplikat = $this->kategoriModel
            ->where('LOWER(nama_kategori)', strtolower($nama))
            ->first();

        if ($duplikat) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori sudah digunakan.');
        }

        $this->kategoriModel->insert([
            'nama_kategori' => $nama,
            'deskripsi' => $this->request->getPost('deskripsi'),
            'status_aktif' => $this->request->getPost('status_aktif') === '1'
        ]);

        return redirect()->to(site_url('pemilik/kategori'))
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $dataKategori = $this->kategoriModel->find($id);

        if (!$dataKategori) {
            return redirect()->to(site_url('pemilik/kategori'))
                ->with('error', 'Kategori tidak ditemukan.');
        }

        return view('pemilik/kategori/edit', [
            'dataKategori' => $dataKategori
        ]);
    }

    public function update($id)
    {
        $dataKategori = $this->kategoriModel->find($id);

        if (!$dataKategori) {
            return redirect()->to(site_url('pemilik/kategori'))
                ->with('error', 'Kategori tidak ditemukan.');
        }

        $rules = [
            'nama_kategori' => 'required|min_length[2]|max_length[100]',
            'deskripsi' => 'permit_empty|max_length[500]',
            'status_aktif' => 'required|in_list[0,1]'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $nama = trim($this->request->getPost('nama_kategori'));

        $duplikat = $this->kategoriModel
            ->where('LOWER(nama_kategori)', strtolower($nama))
            ->where('id_kategori !=', $id)
            ->first();

        if ($duplikat) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori sudah digunakan.');
        }

        $this->kategoriModel->update($id, [
            'nama_kategori' => $nama,
            'deskripsi' => $this->request->getPost('deskripsi'),
            'status_aktif' => $this->request->getPost('status_aktif') === '1'
        ]);

        return redirect()->to(site_url('pemilik/kategori'))
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function hapus($id)
    {
        $dataKategori = $this->kategoriModel->find($id);

        if (!$dataKategori) {
            return redirect()->to(site_url('pemilik/kategori'))
                ->with('error', 'Kategori tidak ditemukan.');
        }

        $jumlahProduk = db_connect()->table('barang')
            ->where('id_kategori', $id)
            ->countAllResults();

        if ($jumlahProduk > 0) {
            return redirect()->to(site_url('pemilik/kategori'))
                ->with('error', 'Kategori masih digunakan oleh produk. Nonaktifkan kategori atau pindahkan produk terlebih dahulu.');
        }

        $this->kategoriModel->delete($id);

        return redirect()->to(site_url('pemilik/kategori'))
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
