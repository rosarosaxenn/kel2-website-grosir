<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class DataBarang extends BaseController
{
    private const PER_HALAMAN = 15;
    private ?bool $izin = null;

    private static function ya($v): bool
    {
        return in_array($v, [true, 't', '1', 1, 'true'], true);
    }

    private function bolehKelola(): bool
    {
        if ($this->izin === null) {
            $r = db_connect()->table('pengguna')->select('izin_kelola_barang')
                ->where('id_pengguna', (int) session('id_pengguna'))->get()->getRowArray();
            $this->izin = self::ya($r['izin_kelola_barang'] ?? false);
        }
        return $this->izin;
    }

    private function tolak()
    {
        return redirect()->to('karyawan/barang')->with('error', 'Akun kamu tidak punya izin mengelola barang.');
    }

    private function pilihan(): array
    {
        $db = db_connect();
        return [
            'kategori' => $db->table('kategori')->orderBy('nama_kategori')->get()->getResultArray(),
            'satuan'   => $db->table('satuan')->orderBy('nama_satuan')->get()->getResultArray(),
        ];
    }

    private function catat(string $aksi, int $idBarang, string $ket): void
    {
        db_connect()->table('log_aktivitas')->insert([
            'id_pengguna' => (int) session('id_pengguna'),
            'aksi'        => $aksi,
            'nama_tabel'  => 'barang',
            'id_rekaman'  => $idBarang,
            'keterangan'  => $ket,
            'ip_address'  => $this->request->getIPAddress(),
        ]);
    }

    private function aturan(bool $baru): array
    {
        $pesan = [
            'required'              => '{field} wajib diisi.',
            'numeric'               => '{field} harus berupa angka.',
            'greater_than_equal_to' => '{field} tidak boleh negatif.',
            'max_length'            => '{field} terlalu panjang.',
            'is_unique'             => '{field} sudah dipakai barang lain.',
            'is_natural_no_zero'    => '{field} belum dipilih.',
        ];
        $a = [
            'nama_barang'  => ['Nama barang', 'required|max_length[150]'],
            'id_kategori'  => ['Kategori', 'required|is_natural_no_zero'],
            'harga_beli'   => ['Harga modal', 'required|numeric|greater_than_equal_to[0]'],
            'harga_jual'   => ['Harga jual', 'required|numeric|greater_than_equal_to[0]'],
            'stok_minimum' => ['Batas minimum', 'permit_empty|numeric|greater_than_equal_to[0]'],
        ];
        if ($baru) {
            $a['kode_barang'] = ['Kode barang', 'required|max_length[30]|is_unique[barang.kode_barang]'];
            $a['id_satuan']   = ['Satuan', 'required|is_natural_no_zero'];
            $a['stok_toko']   = ['Stok awal rak', 'permit_empty|numeric|greater_than_equal_to[0]'];
            $a['stok_gudang'] = ['Stok awal gudang', 'permit_empty|numeric|greater_than_equal_to[0]'];
        }
        $rules = [];
        foreach ($a as $f => [$label, $r]) {
            $rules[$f] = ['label' => $label, 'rules' => $r, 'errors' => $pesan];
        }
        return $rules;
    }

    // ---------- Daftar + pencarian ----------
    public function index()
    {
        helper('karyawan');

        $db = db_connect();
        $t  = (int) kry_toko_id();

        $q = trim((string) $this->request->getGet('q'));
        $kat = (int) $this->request->getGet('kategori');

        $status = in_array(
            $this->request->getGet('status'),
            ['nonaktif', 'semua'],
            true
        ) ? $this->request->getGet('status') : 'aktif';

        $hal = max(1, (int) $this->request->getGet('hal'));

        // Query daftar barang dan stok berdasarkan toko aktif.
        $b = $db->table('barang b')
            ->select(
                'b.*, k.nama_kategori, s.singkatan, s.nama_satuan,
             COALESCE(st.jumlah, 0) AS stok_toko,
             COALESCE(sg.jumlah, 0) AS stok_gudang',
                false
            )
            ->join('kategori k', 'k.id_kategori = b.id_kategori')
            ->join('satuan s', 's.id_satuan = b.id_satuan')
            ->join(
                'stok st',
                "st.id_barang = b.id_barang
             AND st.id_toko = {$t}
             AND st.lokasi = 'Toko'",
                'left'
            )
            ->join(
                'stok sg',
                "sg.id_barang = b.id_barang
             AND sg.id_toko = {$t}
             AND sg.lokasi = 'Gudang'",
                'left'
            );

        if ($q !== '') {
            $b->groupStart()
                ->like('b.nama_barang', $q, 'both', null, true)
                ->orLike('b.kode_barang', $q, 'both', null, true)
                ->groupEnd();
        }

        if ($kat > 0) {
            $b->where('b.id_kategori', $kat);
        }

        if ($status === 'aktif') {
            $b->where('b.status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $b->where('b.status_aktif', false);
        }

        $total = $b->countAllResults(false);

        $rows = $b->orderBy('b.nama_barang')
            ->limit(self::PER_HALAMAN, ($hal - 1) * self::PER_HALAMAN)
            ->get()
            ->getResultArray();

        /*
         * BARANG YANG DIPILIH UNTUK PANEL DETAIL
         *
         * Parameter detail berasal dari id_barang.
         * Jika belum memilih barang, gunakan barang pertama pada halaman.
         */
        $detailId = (int) $this->request->getGet('detail');

        $detailBarang = null;

        if ($detailId > 0) {
            $detailBarang = $db->table('barang b')
                ->select(
                    'b.*, k.nama_kategori, s.nama_satuan, s.singkatan,
                 COALESCE(st.jumlah, 0) AS stok_toko,
                 COALESCE(sg.jumlah, 0) AS stok_gudang',
                    false
                )
                ->join('kategori k', 'k.id_kategori = b.id_kategori')
                ->join('satuan s', 's.id_satuan = b.id_satuan')
                ->join(
                    'stok st',
                    "st.id_barang = b.id_barang
                 AND st.id_toko = {$t}
                 AND st.lokasi = 'Toko'",
                    'left'
                )
                ->join(
                    'stok sg',
                    "sg.id_barang = b.id_barang
                 AND sg.id_toko = {$t}
                 AND sg.lokasi = 'Gudang'",
                    'left'
                )
                ->where('b.id_barang', $detailId)
                ->get()
                ->getRowArray();
        }

        if (! $detailBarang && ! empty($rows)) {
            $detailBarang = $rows[0];
            $detailId = (int) $detailBarang['id_barang'];
        }

        /*
         * RIWAYAT MUTASI STOK
         *
         * Mengambil lima mutasi terakhir untuk barang terpilih
         * pada toko yang sedang aktif.
         */
        $mutasi = [];

        if ($detailId > 0) {
            $mutasi = $db->table('mutasi_stok')
                ->select(
                    'id_mutasi, id_barang, lokasi, jenis_mutasi,
                 jumlah, tipe_referensi, id_referensi,
                 id_pengguna, keterangan, created_at'
                )
                ->where('id_toko', $t)
                ->where('id_barang', $detailId)
                ->orderBy('created_at', 'DESC')
                ->orderBy('id_mutasi', 'DESC')
                ->limit(5)
                ->get()
                ->getResultArray();
        }

        return view('karyawan/barang/index', $this->pilihan() + [
            'title'           => 'Data Barang',
            'aktif'           => 'barang',
            'rows'            => $rows,
            'total'           => $total,
            'halaman'         => max(1, (int) ceil($total / self::PER_HALAMAN)),
            'hal'             => $hal,
            'q'               => $q,
            'kat'             => $kat,
            'status'          => $status,
            'bolehKelola'     => $this->bolehKelola(),
            'jumlahAktif'     => (int) kry_scalar(
                'SELECT COUNT(*) FROM barang WHERE status_aktif = TRUE'
            ),
            'jumlahNonaktif'  => (int) kry_scalar(
                'SELECT COUNT(*) FROM barang WHERE status_aktif = FALSE'
            ),
            'hitung'          => kry_hitungan(),

            // Data untuk panel detail barang dan riwayat mutasi.
            'detailBarang'    => $detailBarang,
            'mutasi'          => $mutasi,
            'detailId'        => $detailId,
        ]);
    }

    // ---------- Tambah ----------
    public function tambah()
    {
        helper('karyawan');
        if (! $this->bolehKelola()) {
            return $this->tolak();
        }
        $next = (int) kry_scalar('SELECT COALESCE(MAX(id_barang),0) + 1 FROM barang');
        return view('karyawan/barang/form', $this->pilihan() + [
            'title'      => 'Tambah Barang',
            'aktif'      => 'barang',
            'barang'     => null,
            'kode_saran' => 'BRG' . str_pad((string) $next, 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function simpan()
    {
        helper('karyawan');
        if (! $this->bolehKelola()) {
            return $this->tolak();
        }
        if (! $this->validate($this->aturan(true))) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db   = db_connect();
        $p    = $this->request->getPost();
        $kode = trim((string) $p['kode_barang']);
        $toko = (float) ($p['stok_toko'] ?? 0);
        $gdg  = (float) ($p['stok_gudang'] ?? 0);
        $min  = (float) ($p['stok_minimum'] ?? 0);

        $satuan = $db->table('satuan')->where('id_satuan', (int) $p['id_satuan'])->get()->getRowArray();
        if (! $satuan) {
            return redirect()->back()->withInput()->with('error', 'Satuan tidak ditemukan.');
        }
        if (! self::ya($satuan['bisa_desimal']) && (floor($toko) != $toko || floor($gdg) != $gdg || floor($min) != $min)) {
            return redirect()->back()->withInput()->with('error', 'Satuan ' . $satuan['nama_satuan'] . ' tidak boleh berisi angka desimal.');
        }

        try {
            $db->transStart();
            $db->table('barang')->insert([
                'kode_barang'       => $kode,
                'nama_barang'       => trim((string) $p['nama_barang']),
                'id_kategori'       => (int) $p['id_kategori'],
                'id_satuan'         => (int) $p['id_satuan'],
                'harga_beli'        => (float) $p['harga_beli'],
                'harga_jual'        => (float) $p['harga_jual'],
                'stok_minimum'      => $min,
                'punya_kedaluwarsa' => (bool) $this->request->getPost('punya_kedaluwarsa'),
                'tampil_di_katalog' => (bool) $this->request->getPost('tampil_di_katalog'),
                'deskripsi'         => trim((string) ($p['deskripsi'] ?? '')) ?: null,
            ]);
            $id = (int) $db->table('barang')->select('id_barang')->where('kode_barang', $kode)->get()->getRowArray()['id_barang'];
            $t  = kry_toko_id();

            foreach (['Toko' => $toko, 'Gudang' => $gdg] as $lokasi => $jumlah) {
                if ($jumlah > 0) {
                    $db->table('stok')->insert(['id_toko' => $t, 'id_barang' => $id, 'lokasi' => $lokasi, 'jumlah' => $jumlah]);
                    $db->table('mutasi_stok')->insert([
                        'id_toko' => $t,
                        'id_barang' => $id,
                        'lokasi' => $lokasi,
                        'jenis_mutasi' => 'Stok Awal',
                        'jumlah' => $jumlah,
                        'tipe_referensi' => 'barang',
                        'id_referensi' => $id,
                        'id_pengguna' => (int) session('id_pengguna'),
                        'keterangan' => 'Stok awal saat barang ditambahkan',
                    ]);
                }
            }
            $this->catat('Tambah Barang', $id, 'Menambah barang ' . $kode);
            $db->transComplete();
        } catch (\Throwable $e) {
            log_message('error', 'simpan barang: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Barang gagal disimpan. Coba lagi.');
        }

        return redirect()->to('karyawan/barang')->with('sukses', 'Barang ' . $kode . ' berhasil ditambahkan.');
    }

    // ---------- Ubah ----------
    private function cari(int $id): array
    {
        $r = db_connect()->table('barang b')
            ->select('b.*, s.nama_satuan')->join('satuan s', 's.id_satuan = b.id_satuan')
            ->where('b.id_barang', $id)->get()->getRowArray();
        if (! $r) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $r;
    }

    public function ubah(int $id)
    {
        helper('karyawan');
        if (! $this->bolehKelola()) {
            return $this->tolak();
        }
        return view('karyawan/barang/form', $this->pilihan() + [
            'title'  => 'Ubah Barang',
            'aktif'  => 'barang',
            'barang' => $this->cari($id),
        ]);
    }

    public function update(int $id)
    {
        helper('karyawan');
        if (! $this->bolehKelola()) {
            return $this->tolak();
        }
        $lama = $this->cari($id);
        if (! $this->validate($this->aturan(false))) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $p = $this->request->getPost();
        db_connect()->table('barang')->where('id_barang', $id)->update([
            'nama_barang'       => trim((string) $p['nama_barang']),
            'id_kategori'       => (int) $p['id_kategori'],
            'harga_beli'        => (float) $p['harga_beli'],
            'harga_jual'        => (float) $p['harga_jual'],
            'stok_minimum'      => (float) ($p['stok_minimum'] ?? 0),
            'punya_kedaluwarsa' => (bool) $this->request->getPost('punya_kedaluwarsa'),
            'tampil_di_katalog' => (bool) $this->request->getPost('tampil_di_katalog'),
            'deskripsi'         => trim((string) ($p['deskripsi'] ?? '')) ?: null,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->catat('Ubah Barang', $id, 'Mengubah barang ' . $lama['kode_barang']);

        return redirect()->to('karyawan/barang')->with('sukses', 'Barang ' . $lama['kode_barang'] . ' berhasil diperbarui.');
    }

    // ---------- Aktif / nonaktif ----------
    public function status(int $id)
    {
        if (! $this->bolehKelola()) {
            return $this->tolak();
        }
        $lama = $this->cari($id);
        db_connect()->query('UPDATE barang SET status_aktif = NOT status_aktif, updated_at = CURRENT_TIMESTAMP WHERE id_barang = ?', [$id]);
        $sekarang = ! self::ya($lama['status_aktif']);
        $this->catat($sekarang ? 'Aktifkan Barang' : 'Nonaktifkan Barang', $id, $lama['kode_barang']);

        return redirect()->back()->with('sukses', 'Barang ' . $lama['kode_barang'] . ($sekarang ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    // ---------- Ekspor PDF daftar barang ----------
    public function eksporPdf()
    {
        helper('karyawan');

        $db = db_connect();
        $t  = (int) kry_toko_id();

        $q = trim((string) $this->request->getGet('q'));
        $kat = (int) $this->request->getGet('kategori');
        $status = in_array($this->request->getGet('status'), ['nonaktif', 'semua'], true)
            ? $this->request->getGet('status')
            : 'aktif';

        $builder = $db->table('barang b')
            ->select(
                'b.kode_barang, b.nama_barang, k.nama_kategori, s.singkatan,
                 b.harga_beli, b.harga_jual, b.status_aktif,
                 COALESCE(st.jumlah, 0) AS stok_toko,
                 COALESCE(sg.jumlah, 0) AS stok_gudang',
                false
            )
            ->join('kategori k', 'k.id_kategori = b.id_kategori')
            ->join('satuan s', 's.id_satuan = b.id_satuan')
            ->join('stok st', "st.id_barang = b.id_barang AND st.id_toko = {$t} AND st.lokasi = 'Toko'", 'left')
            ->join('stok sg', "sg.id_barang = b.id_barang AND sg.id_toko = {$t} AND sg.lokasi = 'Gudang'", 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('b.nama_barang', $q, 'both', null, true)
                ->orLike('b.kode_barang', $q, 'both', null, true)
                ->groupEnd();
        }
        if ($kat > 0) {
            $builder->where('b.id_kategori', $kat);
        }
        if ($status === 'aktif') {
            $builder->where('b.status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $builder->where('b.status_aktif', false);
        }

        $barang = $builder->orderBy('b.nama_barang', 'ASC')->get()->getResultArray();
        $namaFile = 'Laporan_Data_Barang_Grosir_Bu_Dewi_' . date('Y-m-d');

        return view('karyawan/barang/ekspor_pdf', [
            'barang' => $barang,
            'namaFile' => $namaFile,
            'status' => $status,
            'q' => $q,
            'tanggalCetak' => date('d-m-Y H:i:s'),
        ]);
    }
}
