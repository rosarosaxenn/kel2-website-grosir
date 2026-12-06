<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;

class Persediaan extends BaseController
{
    /** Jenis mutasi yang MENGURANGI stok (selain itu dianggap menambah). */
    private const KELUAR = "('Penjualan','Pemindahan Keluar','Penyesuaian Kurang','Barang Rusak','Kedaluwarsa')";

    private const ALASAN = [
        'Koreksi selisih stok opname fisik',
        'Selisih hitung',
        'Retur ke pemasok',
        'Penyesuaian lainnya',
    ];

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

    // ---------- Halaman ----------
    public function index()
    {
        helper('karyawan');
        $db = db_connect();
        $t  = kry_toko_id();
        $keluar = self::KELUAR;

        $barang = $db->query(
            "SELECT b.id_barang, b.kode_barang, b.nama_barang, b.harga_jual, b.stok_minimum, b.gambar,
                    k.id_kategori, k.nama_kategori, s.nama_satuan, s.singkatan, s.bisa_desimal,
                    COALESCE(SUM(st.jumlah) FILTER (WHERE st.lokasi = 'Toko'), 0)   AS toko,
                    COALESCE(SUM(st.jumlah) FILTER (WHERE st.lokasi = 'Gudang'), 0) AS gudang,
                    MAX(st.updated_at) AS sinkron
             FROM barang b
             JOIN kategori k ON k.id_kategori = b.id_kategori
             JOIN satuan s ON s.id_satuan = b.id_satuan
             LEFT JOIN stok st ON st.id_barang = b.id_barang AND st.id_toko = ?
             WHERE b.status_aktif = TRUE
             GROUP BY b.id_barang, k.id_kategori, k.nama_kategori, s.nama_satuan, s.singkatan, s.bisa_desimal
             ORDER BY b.nama_barang",
            [$t]
        )->getResultArray();

        // Rekap hari ini dan waktu gerak terakhir per barang
        $rekap = [];
        foreach ($db->query(
            "WITH m AS (
                SELECT id_barang, jenis_mutasi, created_at,
                       CASE WHEN jenis_mutasi IN $keluar THEN -jumlah ELSE jumlah END AS delta
                FROM mutasi_stok WHERE id_toko = ?
             )
             SELECT id_barang,
                    COALESCE(SUM(delta) FILTER (WHERE delta > 0 AND jenis_mutasi NOT LIKE 'Pemindahan%' AND created_at >= CURRENT_DATE), 0)  AS masuk,
                    COALESCE(-SUM(delta) FILTER (WHERE delta < 0 AND jenis_mutasi NOT LIKE 'Pemindahan%' AND created_at >= CURRENT_DATE), 0) AS keluar,
                    MAX(created_at) AS terakhir
             FROM m GROUP BY id_barang",
            [$t]
        )->getResultArray() as $r) {
            $rekap[(int) $r['id_barang']] = $r;
        }

        foreach ($barang as &$b) {
            $id = (int) $b['id_barang'];
            $b['id_barang']    = $id;
            $b['id_kategori']  = (int) $b['id_kategori'];
            $b['harga_jual']   = (float) $b['harga_jual'];
            $b['stok_minimum'] = (float) $b['stok_minimum'];
            $b['toko']         = (float) $b['toko'];
            $b['gudang']       = (float) $b['gudang'];
            $b['bisa_desimal'] = self::ya($b['bisa_desimal']);
            $b['masuk']        = (float) ($rekap[$id]['masuk'] ?? 0);
            $b['keluar']       = (float) ($rekap[$id]['keluar'] ?? 0);
            $b['terakhir']     = $rekap[$id]['terakhir'] ?? null;
        }
        unset($b);

        // Riwayat mutasi. Stok sebelum/sesudah dihitung mundur dari stok sekarang.
        $riwayat = $db->query(
            "SELECT * FROM (
                SELECT m.id_mutasi, m.created_at, b.kode_barang, b.nama_barang, s.singkatan,
                       m.jenis_mutasi, m.lokasi, m.keterangan, u.nama_lengkap AS petugas, m.delta,
                       COALESCE(st.jumlah, 0) - COALESCE(SUM(m.delta) OVER (
                           PARTITION BY m.id_barang, m.lokasi ORDER BY m.created_at, m.id_mutasi
                           ROWS BETWEEN 1 FOLLOWING AND UNBOUNDED FOLLOWING), 0) AS sesudah
                FROM (SELECT ms.*, CASE WHEN ms.jenis_mutasi IN $keluar THEN -ms.jumlah ELSE ms.jumlah END AS delta
                      FROM mutasi_stok ms WHERE ms.id_toko = ?) m
                JOIN barang b ON b.id_barang = m.id_barang
                JOIN satuan s ON s.id_satuan = b.id_satuan
                LEFT JOIN stok st ON st.id_toko = m.id_toko AND st.id_barang = m.id_barang AND st.lokasi = m.lokasi
                LEFT JOIN pengguna u ON u.id_pengguna = m.id_pengguna
             ) x
             ORDER BY created_at DESC, id_mutasi DESC LIMIT 80",
            [$t]
        )->getResultArray();
        foreach ($riwayat as &$r) {
            $r['delta']   = (float) $r['delta'];
            $r['sesudah'] = (float) $r['sesudah'];
            $r['sebelum'] = $r['sesudah'] - $r['delta'];
        }
        unset($r);

        return view('karyawan/persediaan/index', [
            'title'       => 'Persediaan',
            'aktif'       => 'persediaan',
            'barang'      => $barang,
            'riwayat'     => $riwayat,
            'izinKelola'  => $this->izinKelola(),
            'alasan'      => self::ALASAN,
            'flash'       => session()->getFlashdata('ok'),
        ]);
    }

    // ---------- Pindah stok antara Gudang dan Toko (JSON) ----------
    public function pindah()
    {
        helper('karyawan');
        $in     = $this->bacaJson();
        $db     = db_connect();
        $t      = kry_toko_id();
        $idUser = (int) session('id_pengguna');

        try {
            $id      = (int) ($in['id_barang'] ?? 0);
            $arah    = (string) ($in['arah'] ?? '');
            $jml     = round((float) ($in['jumlah'] ?? 0), 3);
            $catatan = mb_substr(trim((string) ($in['catatan'] ?? '')), 0, 200);
            if (! in_array($arah, ['ke_toko', 'ke_gudang'], true)) {
                throw new \DomainException('Arah pemindahan belum dipilih.');
            }
            if ($jml <= 0) {
                throw new \DomainException('Jumlah yang dipindahkan harus lebih dari nol.');
            }
            $asal   = $arah === 'ke_toko' ? 'Gudang' : 'Toko';
            $tujuan = $arah === 'ke_toko' ? 'Toko' : 'Gudang';

            $db->transBegin();
            $db->query('SELECT pg_advisory_xact_lock(?)', [740103]);

            $b = $db->query(
                'SELECT b.nama_barang, s.bisa_desimal, s.singkatan FROM barang b JOIN satuan s ON s.id_satuan = b.id_satuan
                 WHERE b.id_barang = ? AND b.status_aktif = TRUE',
                [$id]
            )->getRowArray();
            if (! $b) {
                throw new \DomainException('Barang tidak ditemukan atau sudah nonaktif.');
            }
            if (! self::ya($b['bisa_desimal']) && floor($jml) != $jml) {
                throw new \DomainException($b['nama_barang'] . ' tidak boleh berisi angka desimal.');
            }

            $r    = $db->query('SELECT jumlah FROM stok WHERE id_toko = ? AND id_barang = ? AND lokasi = ? FOR UPDATE', [$t, $id, $asal])->getRowArray();
            $sisa = (float) ($r['jumlah'] ?? 0);
            if ($jml > $sisa) {
                throw new \DomainException('Stok ' . $asal . ' ' . $b['nama_barang'] . ' tidak cukup (tersisa '
                    . rtrim(rtrim(number_format($sisa, 3, ',', '.'), '0'), ',') . ' ' . $b['singkatan'] . ').');
            }

            $db->query('UPDATE stok SET jumlah = jumlah - ?, updated_at = CURRENT_TIMESTAMP WHERE id_toko = ? AND id_barang = ? AND lokasi = ?', [$jml, $t, $id, $asal]);
            $db->query(
                'INSERT INTO stok (id_toko, id_barang, lokasi, jumlah) VALUES (?, ?, ?, ?)
                 ON CONFLICT (id_toko, id_barang, lokasi) DO UPDATE SET jumlah = stok.jumlah + EXCLUDED.jumlah, updated_at = CURRENT_TIMESTAMP',
                [$t, $id, $tujuan, $jml]
            );

            $db->table('pemindahan_stok')->insert([
                'id_toko' => $t, 'id_barang' => $id, 'jumlah' => $jml, 'lokasi_asal' => $asal, 'lokasi_tujuan' => $tujuan,
                'id_pengguna' => $idUser, 'catatan' => $catatan !== '' ? $catatan : null,
            ]);
            $idP = (int) $db->query('SELECT id_pemindahan FROM pemindahan_stok WHERE id_toko = ? ORDER BY id_pemindahan DESC LIMIT 1', [$t])->getRowArray()['id_pemindahan'];

            foreach ([[$asal, 'Pemindahan Keluar'], [$tujuan, 'Pemindahan Masuk']] as [$lok, $jenis]) {
                $db->table('mutasi_stok')->insert([
                    'id_toko' => $t, 'id_barang' => $id, 'lokasi' => $lok, 'jenis_mutasi' => $jenis, 'jumlah' => $jml,
                    'tipe_referensi' => 'pemindahan_stok', 'id_referensi' => $idP, 'id_pengguna' => $idUser,
                    'keterangan' => $asal . ' ke ' . $tujuan . ($catatan !== '' ? ': ' . $catatan : ''),
                ]);
            }
            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser, 'aksi' => 'Pindah Stok', 'nama_tabel' => 'pemindahan_stok', 'id_rekaman' => $idP,
                'keterangan' => $b['nama_barang'] . ' ' . $jml . ' ' . $b['singkatan'] . ' (' . $asal . ' ke ' . $tujuan . ')',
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
            log_message('error', 'pindah stok: ' . $e->getMessage());
            return $this->gagal('Pemindahan gagal disimpan. Stok tidak berubah, silakan coba lagi.', 500);
        }

        session()->setFlashdata('ok', $b['nama_barang'] . ': ' . rtrim(rtrim(number_format($jml, 3, ',', '.'), '0'), ',') . ' ' . $b['singkatan'] . ' dipindahkan dari ' . $asal . ' ke ' . $tujuan . '.');
        return $this->response->setJSON(['ok' => true, 'token' => csrf_hash()]);
    }

    // ---------- Catat penyesuaian stok (JSON) ----------
    public function penyesuaian()
    {
        helper('karyawan');
        $in     = $this->bacaJson();
        $db     = db_connect();
        $t      = kry_toko_id();
        $idUser = (int) session('id_pengguna');

        try {
            if (! $this->izinKelola()) {
                throw new \DomainException('Akun kamu tidak punya izin melakukan penyesuaian stok. Minta Pemilik memberi izin kelola barang.');
            }
            $id     = (int) ($in['id_barang'] ?? 0);
            $lokasi = (string) ($in['lokasi'] ?? '');
            $arah   = (string) ($in['arah'] ?? '');
            $jml    = round((float) ($in['jumlah'] ?? 0), 3);
            $alasan = (string) ($in['alasan'] ?? '');
            $memo   = mb_substr(trim((string) ($in['memo'] ?? '')), 0, 150);
            if (! in_array($lokasi, ['Toko', 'Gudang'], true)) {
                throw new \DomainException('Lokasi persediaan belum dipilih.');
            }
            if (! in_array($arah, ['tambah', 'kurang'], true)) {
                throw new \DomainException('Arah penyesuaian belum dipilih.');
            }
            if ($jml <= 0) {
                throw new \DomainException('Jumlah perubahan harus lebih dari nol.');
            }
            if (! in_array($alasan, self::ALASAN, true)) {
                throw new \DomainException('Pilih alasan penyesuaian.');
            }

            $db->transBegin();
            $db->query('SELECT pg_advisory_xact_lock(?)', [740103]);

            $b = $db->query(
                'SELECT b.nama_barang, s.bisa_desimal, s.singkatan FROM barang b JOIN satuan s ON s.id_satuan = b.id_satuan
                 WHERE b.id_barang = ? AND b.status_aktif = TRUE',
                [$id]
            )->getRowArray();
            if (! $b) {
                throw new \DomainException('Barang tidak ditemukan atau sudah nonaktif.');
            }
            if (! self::ya($b['bisa_desimal']) && floor($jml) != $jml) {
                throw new \DomainException($b['nama_barang'] . ' tidak boleh berisi angka desimal.');
            }

            $r       = $db->query('SELECT jumlah FROM stok WHERE id_toko = ? AND id_barang = ? AND lokasi = ? FOR UPDATE', [$t, $id, $lokasi])->getRowArray();
            $sebelum = (float) ($r['jumlah'] ?? 0);
            if ($arah === 'kurang') {
                if ($jml > $sebelum) {
                    throw new \DomainException('Pengurangan melebihi stok ' . $lokasi . ' (tersisa '
                        . rtrim(rtrim(number_format($sebelum, 3, ',', '.'), '0'), ',') . ' ' . $b['singkatan'] . ').');
                }
                $db->query('UPDATE stok SET jumlah = jumlah - ?, updated_at = CURRENT_TIMESTAMP WHERE id_toko = ? AND id_barang = ? AND lokasi = ?', [$jml, $t, $id, $lokasi]);
            } else {
                $db->query(
                    'INSERT INTO stok (id_toko, id_barang, lokasi, jumlah) VALUES (?, ?, ?, ?)
                     ON CONFLICT (id_toko, id_barang, lokasi) DO UPDATE SET jumlah = stok.jumlah + EXCLUDED.jumlah, updated_at = CURRENT_TIMESTAMP',
                    [$t, $id, $lokasi, $jml]
                );
            }

            $jenis = $arah === 'tambah' ? 'Penyesuaian Tambah' : 'Penyesuaian Kurang';
            $db->table('mutasi_stok')->insert([
                'id_toko' => $t, 'id_barang' => $id, 'lokasi' => $lokasi, 'jenis_mutasi' => $jenis, 'jumlah' => $jml,
                'tipe_referensi' => 'penyesuaian', 'id_pengguna' => $idUser,
                'keterangan' => mb_substr($alasan . ($memo !== '' ? ' - ' . $memo : ''), 0, 255),
            ]);
            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser, 'aksi' => 'Penyesuaian Stok', 'nama_tabel' => 'stok',
                'keterangan' => $b['nama_barang'] . ' ' . ($arah === 'tambah' ? '+' : '-') . $jml . ' ' . $b['singkatan'] . ' (' . $lokasi . '): ' . $alasan,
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
            log_message('error', 'penyesuaian stok: ' . $e->getMessage());
            return $this->gagal('Penyesuaian gagal disimpan. Stok tidak berubah, silakan coba lagi.', 500);
        }

        session()->setFlashdata('ok', 'Penyesuaian stok ' . $b['nama_barang'] . ' (' . $lokasi . ') tersimpan.');
        return $this->response->setJSON(['ok' => true, 'token' => csrf_hash()]);
    }
}