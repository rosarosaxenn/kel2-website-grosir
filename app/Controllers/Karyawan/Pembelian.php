<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pembelian extends BaseController
{
    private const METODE = ['Tunai', 'Transfer Bank', 'QRIS', 'Belum Dibayar'];

    private static function ya($v): bool
    {
        return in_array($v, [true, 't', '1', 1, 'true'], true);
    }

    private function izinKelola(): bool
    {
        $r = db_connect()->table('pengguna')->select('izin_kelola_barang')
            ->where('id_pengguna', (int) session('id_pengguna'))->get()->getRowArray();
        return self::ya($r['izin_kelola_barang'] ?? false);
    }

    private function bacaJson(): array
    {
        try {
            return $this->request->getJSON(true) ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function gagal(string $pesan, int $kode = 422)
    {
        return $this->response->setStatusCode($kode)->setJSON(['ok' => false, 'pesan' => $pesan, 'token' => csrf_hash()]);
    }

    private function kodeBerikut(): string
    {
        $prefix = 'PO-' . date('Ymd') . '-';
        $n = (int) kry_scalar('SELECT COUNT(*) FROM pembelian WHERE kode_pembelian LIKE ?', [$prefix . '%']) + 1;
        return $prefix . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }

    // ---------- Halaman ----------
    public function index()
    {
        helper('karyawan');
        $db = db_connect();
        $t  = kry_toko_id();

        $pembelian = $db->query(
            "SELECT p.id_pembelian, p.kode_pembelian, p.no_faktur, p.sumber_pembelian, p.tanggal_pembelian, p.created_at,
                    p.total_pembelian, p.status_pembayaran, p.metode_bayar, p.jumlah_dibayar, p.jatuh_tempo, p.catatan,
                    s.nama_supplier, s.nama_kontak, s.no_telepon, u.nama_lengkap AS petugas
             FROM pembelian p
             LEFT JOIN supplier s ON s.id_supplier = p.id_supplier
             LEFT JOIN pengguna u ON u.id_pengguna = p.id_pengguna
             WHERE p.id_toko = ? ORDER BY p.created_at DESC, p.id_pembelian DESC LIMIT 200",
            [$t]
        )->getResultArray();

        $ids = array_map(static fn($r) => (int) $r['id_pembelian'], $pembelian);
        $item = [];
        if ($ids) {
            foreach ($db->query(
                "SELECT d.id_pembelian, d.jumlah, d.harga_beli, d.subtotal, d.tanggal_kedaluwarsa, d.kondisi_barang, d.lokasi_simpan,
                        b.kode_barang, b.nama_barang, sa.singkatan
                 FROM detail_pembelian d
                 JOIN barang b ON b.id_barang = d.id_barang
                 JOIN satuan sa ON sa.id_satuan = b.id_satuan
                 WHERE d.id_pembelian IN ? ORDER BY d.id_detail_pembelian",
                [$ids]
            )->getResultArray() as $r) {
                $r['jumlah']     = (float) $r['jumlah'];
                $r['harga_beli'] = (float) $r['harga_beli'];
                $r['subtotal']   = (float) $r['subtotal'];
                $item[(int) $r['id_pembelian']][] = $r;
            }
        }
        foreach ($pembelian as &$p) {
            $id = (int) $p['id_pembelian'];
            $p['id_pembelian']    = $id;
            $p['kode_pembelian']  = $p['kode_pembelian'] ?: 'PB-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            $p['total_pembelian'] = (float) $p['total_pembelian'];
            $p['jumlah_dibayar']  = (float) $p['jumlah_dibayar'];
            $p['items']           = $item[$id] ?? [];
        }
        unset($p);

        $hariIni = $db->query(
            "SELECT COALESCE(SUM(total_pembelian),0) AS total, COUNT(*) AS n,
                    COUNT(*) FILTER (WHERE sumber_pembelian = 'Supplier') AS supplier,
                    COUNT(*) FILTER (WHERE sumber_pembelian = 'Pasar') AS pasar
             FROM pembelian WHERE id_toko = ? AND tanggal_pembelian = CURRENT_DATE",
            [$t]
        )->getRowArray();
        $hutang = $db->query(
            'SELECT COUNT(*) AS n, COALESCE(SUM(total_pembelian - jumlah_dibayar),0) AS sisa
             FROM pembelian WHERE id_toko = ? AND total_pembelian > jumlah_dibayar',
            [$t]
        )->getRowArray();

        $barang = $db->query(
            'SELECT b.id_barang, b.kode_barang, b.nama_barang, b.harga_beli, b.punya_kedaluwarsa, s.nama_satuan, s.singkatan, s.bisa_desimal
             FROM barang b JOIN satuan s ON s.id_satuan = b.id_satuan
             WHERE b.status_aktif = TRUE ORDER BY b.nama_barang'
        )->getResultArray();
        foreach ($barang as &$b) {
            $b['id_barang']         = (int) $b['id_barang'];
            $b['harga_beli']        = (float) $b['harga_beli'];
            $b['bisa_desimal']      = self::ya($b['bisa_desimal']);
            $b['punya_kedaluwarsa'] = self::ya($b['punya_kedaluwarsa']);
        }
        unset($b);

        $supplier = $db->query('SELECT id_supplier, nama_supplier, nama_kontak, no_telepon FROM supplier WHERE status_aktif = TRUE ORDER BY nama_supplier')->getResultArray();
        foreach ($supplier as &$s) {
            $s['id_supplier'] = (int) $s['id_supplier'];
        }
        unset($s);

        return view('karyawan/pembelian/index', [
            'title'       => 'Pembelian',
            'aktif'       => 'pembelian',
            'pembelian'   => $pembelian,
            'barang'      => $barang,
            'supplier'    => $supplier,
            'hariIni'     => $hariIni,
            'masukHariIni' => kry_scalar(
                'SELECT COALESCE(SUM(d.jumlah),0) FROM detail_pembelian d JOIN pembelian p ON p.id_pembelian = d.id_pembelian
                 WHERE p.id_toko = ? AND p.tanggal_pembelian = CURRENT_DATE', [$t]),
            'hutang'      => $hutang,
            'kodeBerikut' => $this->kodeBerikut(),
            'izinKelola'  => $this->izinKelola(),
            'flash'       => session()->getFlashdata('ok'),
        ]);
    }

    // ---------- Simpan pembelian (JSON) ----------
    public function simpan()
    {
        helper('karyawan');
        $in     = $this->bacaJson();
        $db     = db_connect();
        $t      = kry_toko_id();
        $idUser = (int) session('id_pengguna');

        try {
            $sumber = (string) ($in['sumber'] ?? '');
            if (! in_array($sumber, ['Supplier', 'Pasar'], true)) {
                throw new \DomainException('Sumber kulakan belum dipilih.');
            }
            $idSup = $sumber === 'Supplier' ? ((int) ($in['id_supplier'] ?? 0) ?: null) : null;
            if ($sumber === 'Supplier' && ! $idSup) {
                throw new \DomainException('Pilih supplier terlebih dahulu.');
            }
            $faktur  = mb_substr(trim((string) ($in['no_faktur'] ?? '')), 0, 50);
            $tanggal = (string) ($in['tanggal'] ?? date('Y-m-d'));
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $tanggal > date('Y-m-d')) {
                throw new \DomainException('Tanggal pembelian tidak valid.');
            }
            if (empty($in['konfirmasi'])) {
                throw new \DomainException('Centang konfirmasi fisik dan integritas data sebelum menyimpan.');
            }
            $metode  = (string) ($in['metode'] ?? '');
            if (! in_array($metode, self::METODE, true)) {
                throw new \DomainException('Metode pembayaran belum dipilih.');
            }
            $catatan = mb_substr(trim((string) ($in['catatan'] ?? '')), 0, 255);

            $baris = [];
            foreach ((array) ($in['items'] ?? []) as $it) {
                $id = (int) ($it['id_barang'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $baris[] = [
                    'id'     => $id,
                    'jumlah' => round((float) ($it['jumlah'] ?? 0), 3),
                    'harga'  => round((float) ($it['harga'] ?? 0)),
                    'lokasi' => (string) ($it['lokasi'] ?? ''),
                    'exp'    => trim((string) ($it['kedaluwarsa'] ?? '')),
                ];
            }
            if (! $baris) {
                throw new \DomainException('Tambahkan minimal satu barang yang dibeli.');
            }

            $db->transBegin();
            $db->query('SELECT pg_advisory_xact_lock(?)', [740102]);

            $supRow = null;
            if ($idSup) {
                $supRow = $db->query('SELECT nama_supplier FROM supplier WHERE id_supplier = ? AND status_aktif = TRUE', [$idSup])->getRowArray();
                if (! $supRow) {
                    throw new \DomainException('Supplier tidak ditemukan atau sudah nonaktif.');
                }
            }

            $info = [];
            foreach ($db->query(
                'SELECT b.id_barang, b.nama_barang, b.harga_beli, b.punya_kedaluwarsa, s.bisa_desimal, s.singkatan
                 FROM barang b JOIN satuan s ON s.id_satuan = b.id_satuan
                 WHERE b.status_aktif = TRUE AND b.id_barang IN ?',
                [array_values(array_unique(array_column($baris, 'id')))]
            )->getResultArray() as $r) {
                $info[(int) $r['id_barang']] = $r;
            }

            $total = 0;
            foreach ($baris as &$b) {
                $r = $info[$b['id']] ?? null;
                if (! $r) {
                    throw new \DomainException('Ada barang yang sudah nonaktif. Muat ulang halaman.');
                }
                if ($b['jumlah'] <= 0) {
                    throw new \DomainException('Jumlah ' . $r['nama_barang'] . ' harus lebih dari nol.');
                }
                if ($b['harga'] < 0) {
                    throw new \DomainException('Harga beli ' . $r['nama_barang'] . ' tidak boleh negatif.');
                }
                if (! self::ya($r['bisa_desimal']) && floor($b['jumlah']) != $b['jumlah']) {
                    throw new \DomainException($r['nama_barang'] . ' tidak boleh berisi angka desimal.');
                }
                if (! in_array($b['lokasi'], ['Toko', 'Gudang'], true)) {
                    throw new \DomainException('Lokasi simpan ' . $r['nama_barang'] . ' belum dipilih.');
                }
                if (self::ya($r['punya_kedaluwarsa'])) {
                    if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $b['exp'])) {
                        throw new \DomainException('Isi tanggal kedaluwarsa ' . $r['nama_barang'] . '.');
                    }
                    if ($b['exp'] < date('Y-m-d')) {
                        throw new \DomainException($r['nama_barang'] . ' sudah kedaluwarsa, jangan dimasukkan ke stok.');
                    }
                } else {
                    $b['exp'] = '';
                }
                $b['sub'] = round($b['jumlah'] * $b['harga']);
                $total   += $b['sub'];
            }
            unset($b);
            if ($total <= 0) {
                throw new \DomainException('Total pembelian tidak boleh nol.');
            }

            // Pembayaran
            $bayar = $metode === 'Belum Dibayar' ? 0 : round((float) ($in['dibayar'] ?? 0));
            if ($bayar < 0 || $bayar > $total) {
                throw new \DomainException('Nominal dibayar tidak boleh negatif atau melebihi total pembelian.');
            }
            if ($metode !== 'Belum Dibayar' && $bayar <= 0) {
                throw new \DomainException('Isi nominal yang dibayarkan, atau pilih Belum Dibayar.');
            }
            $sisa   = $total - $bayar;
            $status = $sisa <= 0 ? 'Lunas' : ($bayar > 0 ? 'Sebagian' : 'Belum Lunas');
            $tempo  = null;
            if ($sisa > 0) {
                $tempo = trim((string) ($in['jatuh_tempo'] ?? ''));
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tempo) || $tempo < $tanggal) {
                    throw new \DomainException('Isi tanggal jatuh tempo untuk sisa hutang.');
                }
            }

            $kode = $this->kodeBerikut();
            $db->table('pembelian')->insert([
                'id_toko' => $t, 'id_supplier' => $idSup, 'sumber_pembelian' => $sumber,
                'no_faktur' => $faktur !== '' ? $faktur : null, 'tanggal_pembelian' => $tanggal,
                'total_pembelian' => $total, 'status_pembayaran' => $status, 'id_pengguna' => $idUser,
                'catatan' => $catatan !== '' ? $catatan : null, 'kode_pembelian' => $kode,
                'metode_bayar' => $metode, 'jumlah_dibayar' => $bayar, 'jatuh_tempo' => $tempo,
            ]);
            $idBeli = (int) $db->query('SELECT id_pembelian FROM pembelian WHERE kode_pembelian = ?', [$kode])->getRowArray()['id_pembelian'];
            $ketSup = $supRow ? ' dari ' . $supRow['nama_supplier'] : ' dari pasar';
            $bolehHarga = ! empty($in['update_harga']) && $this->izinKelola();

            foreach ($baris as $b) {
                $db->table('detail_pembelian')->insert([
                    'id_pembelian' => $idBeli, 'id_barang' => $b['id'], 'jumlah' => $b['jumlah'], 'harga_beli' => $b['harga'],
                    'subtotal' => $b['sub'], 'tanggal_kedaluwarsa' => $b['exp'] !== '' ? $b['exp'] : null,
                    'kondisi_barang' => 'Baik', 'lokasi_simpan' => $b['lokasi'],
                ]);
                $db->query(
                    'INSERT INTO stok (id_toko, id_barang, lokasi, jumlah) VALUES (?, ?, ?, ?)
                     ON CONFLICT (id_toko, id_barang, lokasi) DO UPDATE SET jumlah = stok.jumlah + EXCLUDED.jumlah, updated_at = CURRENT_TIMESTAMP',
                    [$t, $b['id'], $b['lokasi'], $b['jumlah']]
                );
                $db->table('mutasi_stok')->insert([
                    'id_toko' => $t, 'id_barang' => $b['id'], 'lokasi' => $b['lokasi'], 'jenis_mutasi' => 'Pembelian',
                    'jumlah' => $b['jumlah'], 'tipe_referensi' => 'pembelian', 'id_referensi' => $idBeli,
                    'id_pengguna' => $idUser, 'keterangan' => mb_substr('Pembelian ' . $kode . $ketSup, 0, 255),
                ]);
                if ($bolehHarga) {
                    $db->query('UPDATE barang SET harga_beli = ?, updated_at = CURRENT_TIMESTAMP WHERE id_barang = ? AND harga_beli <> ?', [$b['harga'], $b['id'], $b['harga']]);
                }
            }

            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser, 'aksi' => 'Pembelian', 'nama_tabel' => 'pembelian', 'id_rekaman' => $idBeli,
                'keterangan' => $kode . ' (' . $sumber . ') Rp' . number_format($total, 0, ',', '.') . ' - ' . $status,
                'ip_address' => $this->request->getIPAddress(),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }
            $db->transCommit();
        } catch (\DomainException $e) {
            $db->transRollback();
            return $this->gagal($e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpan pembelian: ' . $e->getMessage());
            return $this->gagal('Pembelian gagal disimpan. Stok tidak berubah, silakan coba lagi.', 500);
        }

        session()->setFlashdata('ok', 'Pembelian ' . $kode . ' tersimpan dan stok diperbarui.');
        return $this->response->setJSON(['ok' => true, 'id' => $idBeli, 'kode' => $kode, 'token' => csrf_hash()]);
    }

    // ---------- Bukti penerimaan (cetak) ----------
    public function bukti(int $id)
    {
        helper('karyawan');
        $db = db_connect();
        $p = $db->query(
            'SELECT p.*, t.nama_toko, s.nama_supplier, s.nama_kontak, s.no_telepon, u.nama_lengkap AS petugas
             FROM pembelian p
             JOIN toko t ON t.id_toko = p.id_toko
             LEFT JOIN supplier s ON s.id_supplier = p.id_supplier
             LEFT JOIN pengguna u ON u.id_pengguna = p.id_pengguna
             WHERE p.id_pembelian = ? AND p.id_toko = ?',
            [$id, kry_toko_id()]
        )->getRowArray();
        if (! $p) {
            throw PageNotFoundException::forPageNotFound();
        }
        $item = $db->query(
            'SELECT d.jumlah, d.harga_beli, d.subtotal, d.tanggal_kedaluwarsa, d.lokasi_simpan, b.kode_barang, b.nama_barang, sa.singkatan
             FROM detail_pembelian d JOIN barang b ON b.id_barang = d.id_barang JOIN satuan sa ON sa.id_satuan = b.id_satuan
             WHERE d.id_pembelian = ? ORDER BY d.id_detail_pembelian',
            [$id]
        )->getResultArray();

        return view('karyawan/pembelian/bukti', ['p' => $p, 'item' => $item, 'cetak' => (bool) $this->request->getGet('cetak')]);
    }
}