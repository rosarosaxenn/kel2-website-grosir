<?php

namespace App\Models;

use Config\Database;

/**
 * Model Barang Rusak dan Kedaluwarsa.
 * Menggunakan tabel yang sudah ada pada database Grosir Bu Dewi.
 */
class BarangRusakModel
{
    private $db;

    private const STATUS_MENUNGGU = "('menunggu_pemeriksaan','menunggu_penanganan')";

    public function __construct()
    {
        $this->db = Database::connect();
    }

    private function tokoId(): int
    {
        helper('karyawan');
        if (function_exists('kry_toko_id')) {
            return (int) kry_toko_id();
        }
        return (int) (session('id_toko') ?? 0);
    }

    private function penggunaId(): ?int
    {
        $id = (int) (session('id_pengguna') ?? session('user_id') ?? 0);
        return $id > 0 ? $id : null;
    }

    private function masterSql(): string
    {
        return "
            SELECT
                b.id_barang AS id,
                b.kode_barang AS sku,
                b.nama_barang AS nama,
                COALESCE(k.nama_kategori, '-') AS kategori,
                COALESCE(s.singkatan, s.nama_satuan, 'Unit') AS satuan,
                COALESCE(b.harga_beli, 0) AS harga_beli,
                COALESCE(b.tanggal_kedaluwarsa, NULL) AS tanggal_kedaluwarsa,
                b.nomor_batch,
                b.gambar,
                COALESCE((
                    SELECT SUM(st.jumlah)
                    FROM stok st
                    WHERE st.id_barang = b.id_barang
                      AND st.id_toko = ?
                      AND LOWER(st.lokasi) = 'toko'
                ), 0) AS stok_toko,
                COALESCE((
                    SELECT SUM(st.jumlah)
                    FROM stok st
                    WHERE st.id_barang = b.id_barang
                      AND st.id_toko = ?
                      AND LOWER(st.lokasi) = 'gudang'
                ), 0) AS stok_gudang
            FROM barang b
            LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
            LEFT JOIN satuan s ON s.id_satuan = b.id_satuan
            WHERE b.status_aktif = TRUE
        ";
    }

    public function master(): array
    {
        $toko = $this->tokoId();
        return $this->db->query(
            'SELECT * FROM (' . $this->masterSql() . ') m ORDER BY m.nama',
            [$toko, $toko]
        )->getResultArray();
    }

    public function barang(int $id): ?array
    {
        $toko = $this->tokoId();
        return $this->db->query(
            'SELECT * FROM (' . $this->masterSql() . ') m WHERE m.id = ?',
            [$toko, $toko, $id]
        )->getRowArray() ?: null;
    }

    private function baseSql(): string
    {
        return "
            SELECT
                c.id_kerusakan AS id,
                ('#BRK-' || TO_CHAR(c.tanggal_catat, 'YYYYMMDD') || '-' || LPAD(c.id_kerusakan::text, 4, '0')) AS kode_catatan,
                c.id_toko,
                c.id_barang AS barang_id,
                c.lokasi,
                c.jenis,
                c.jumlah,
                c.tanggal_catat,
                b.tanggal_kedaluwarsa AS tanggal_exp,
                COALESCE(c.catatan, '') AS alasan,
                COALESCE(c.catatan, '') AS catatan,
                c.tindakan AS penanganan,
                c.nilai_kerugian,
                c.nilai_kerugian / NULLIF(c.jumlah, 0) AS harga_beli_saat,
                c.tanggal_catat AS created_at,
                COALESCE(p.nama_lengkap, 'Pengguna') AS dicatat_oleh,
                COALESCE(pv.nama_lengkap, c.diverifikasi_oleh::text, '') AS diverifikasi_oleh,
                c.status,
                c.diverifikasi_at,
                c.ditangani_oleh,
                c.ditangani_at,
                c.catatan_owner,
                c.foto,
                c.id_pengguna,
                c.ditangani_at AS tanggal_pemeriksaan,
                m.sku,
                m.nama,
                m.kategori,
                m.satuan,
                m.harga_beli,
                m.stok_toko,
                m.stok_gudang
            FROM barang_rusak_kedaluwarsa c
            JOIN barang b ON b.id_barang = c.id_barang
            LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
            LEFT JOIN satuan s ON s.id_satuan = b.id_satuan
            LEFT JOIN pengguna p ON p.id_pengguna = c.id_pengguna
            LEFT JOIN pengguna pv ON pv.id_pengguna = c.diverifikasi_oleh
            CROSS JOIN LATERAL (
                SELECT
                    b.kode_barang AS sku,
                    b.nama_barang AS nama,
                    COALESCE(k.nama_kategori, '-') AS kategori,
                    COALESCE(s.singkatan, s.nama_satuan, 'Unit') AS satuan,
                    b.harga_beli,
                    COALESCE((SELECT SUM(st.jumlah) FROM stok st WHERE st.id_barang=b.id_barang AND st.id_toko=c.id_toko AND LOWER(st.lokasi)='toko'),0) AS stok_toko,
                    COALESCE((SELECT SUM(st.jumlah) FROM stok st WHERE st.id_barang=b.id_barang AND st.id_toko=c.id_toko AND LOWER(st.lokasi)='gudang'),0) AS stok_gudang
            ) m
        ";
    }

    public function stat(): array
    {
        $toko = $this->tokoId();
        $row = $this->db->query("
            SELECT
                COUNT(*) FILTER (WHERE jenis='rusak' AND status <> 'ditolak') AS rusak,
                COUNT(*) FILTER (WHERE jenis='kedaluwarsa' AND status <> 'ditolak') AS exp,
                COUNT(*) FILTER (WHERE status IN " . self::STATUS_MENUNGGU . ") AS menunggu,
                COUNT(*) FILTER (WHERE jenis='kedaluwarsa' AND status IN " . self::STATUS_MENUNGGU . ") AS exp_menunggu,
                COALESCE(SUM(nilai_kerugian) FILTER (WHERE status <> 'ditolak'),0) AS rugi
            FROM barang_rusak_kedaluwarsa
            WHERE id_toko = ?
              AND TO_CHAR(tanggal_catat, 'YYYY-MM') = ?
        ", [$toko, date('Y-m')])->getRowArray() ?: [];

        return array_merge(['rusak' => 0, 'exp' => 0, 'menunggu' => 0, 'exp_menunggu' => 0, 'rugi' => 0], $row);
    }

    public function tabCounts(): array
    {
        $toko = $this->tokoId();
        return $this->db->query("
            SELECT COUNT(*) AS semua,
                COUNT(*) FILTER (WHERE jenis='rusak') AS rusak,
                COUNT(*) FILTER (WHERE jenis='kedaluwarsa') AS kedaluwarsa,
                COUNT(*) FILTER (WHERE status IN " . self::STATUS_MENUNGGU . ") AS menunggu
            FROM barang_rusak_kedaluwarsa
            WHERE id_toko = ?
        ", [$toko])->getRowArray() ?: ['semua' => 0, 'rusak' => 0, 'kedaluwarsa' => 0, 'menunggu' => 0];
    }

    private function filter(array $f): array
    {
        $where = ['c.id_toko = ?'];
        $bind = [$this->tokoId()];

        if (($f['tab'] ?? 'semua') === 'rusak') $where[] = "c.jenis = 'rusak'";
        if (($f['tab'] ?? 'semua') === 'kedaluwarsa') $where[] = "c.jenis = 'kedaluwarsa'";
        if (($f['tab'] ?? 'semua') === 'menunggu') $where[] = 'c.status IN ' . self::STATUS_MENUNGGU;

        if (!empty($f['q'])) {
            $where[] = "(LOWER(b.nama_barang) LIKE ? OR LOWER(b.kode_barang) LIKE ? OR CAST(c.id_kerusakan AS TEXT) LIKE ?)";
            $term = '%' . mb_strtolower($f['q']) . '%';
            array_push($bind, $term, $term, $term);
        }
        if (!empty($f['tanggal']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['tanggal'])) {
            $where[] = 'c.tanggal_catat = ?';
            $bind[] = $f['tanggal'];
        }
        if (in_array($f['lokasi'] ?? '', ['toko', 'gudang'], true)) {
            $where[] = 'LOWER(c.lokasi) = ?';
            $bind[] = $f['lokasi'];
        }
        if (in_array($f['status'] ?? '', ['menunggu_pemeriksaan', 'menunggu_penanganan', 'selesai', 'ditolak'], true)) {
            $where[] = 'c.status = ?';
            $bind[] = $f['status'];
        }
        return [implode(' AND ', $where), $bind];
    }

    public function daftar(array $f, int $page, int $per): array
    {
        [$where, $bind] = $this->filter($f);
        $from = " FROM barang_rusak_kedaluwarsa c
                  JOIN barang b ON b.id_barang=c.id_barang
                  LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
                  LEFT JOIN satuan s ON s.id_satuan=b.id_satuan
                  LEFT JOIN pengguna p ON p.id_pengguna=c.id_pengguna
                  LEFT JOIN pengguna pv ON pv.id_pengguna=c.diverifikasi_oleh
                  WHERE {$where}";

        $total = (int) ($this->db->query('SELECT COUNT(*) AS n' . $from, $bind)->getRow()->n ?? 0);
        $rows = $this->db->query("
            SELECT c.id_kerusakan AS id,
                ('#BRK-' || TO_CHAR(c.tanggal_catat, 'YYYYMMDD') || '-' || LPAD(c.id_kerusakan::text,4,'0')) AS kode_catatan,
                c.id_barang AS barang_id, c.id_toko, c.lokasi, c.jenis, c.jumlah, c.tanggal_catat,
                b.tanggal_kedaluwarsa AS tanggal_exp, COALESCE(c.catatan,'') AS alasan,
                COALESCE(c.catatan,'') AS catatan, c.tindakan AS penanganan,
                c.nilai_kerugian, c.nilai_kerugian / NULLIF(c.jumlah,0) AS harga_beli_saat,
                c.tanggal_catat AS created_at,
                COALESCE(p.nama_lengkap,'Pengguna') AS dicatat_oleh,
                COALESCE(pv.nama_lengkap,c.diverifikasi_oleh::text,'') AS diverifikasi_oleh,
                c.status,
                c.diverifikasi_at, c.ditangani_oleh, c.ditangani_at, c.catatan_owner, c.foto, c.id_pengguna,
                c.ditangani_at AS tanggal_pemeriksaan,
                b.kode_barang AS sku, b.nama_barang AS nama,
                COALESCE(k.nama_kategori,'-') AS kategori,
                COALESCE(s.singkatan,s.nama_satuan,'Unit') AS satuan,
                b.harga_beli
            {$from}
            ORDER BY c.tanggal_catat DESC, c.id_kerusakan DESC
            LIMIT {$per} OFFSET " . (($page - 1) * $per), $bind)->getResultArray();

        return [$rows, $total];
    }

    public function find(int $id): ?array
    {
        $toko = $this->tokoId();
        return $this->db->query("
            SELECT c.id_kerusakan AS id,
                ('#BRK-' || TO_CHAR(c.tanggal_catat, 'YYYYMMDD') || '-' || LPAD(c.id_kerusakan::text,4,'0')) AS kode_catatan,
                c.id_barang AS barang_id, c.id_toko, c.lokasi, c.jenis, c.jumlah, c.tanggal_catat,
                b.tanggal_kedaluwarsa AS tanggal_exp, COALESCE(c.catatan,'') AS alasan,
                COALESCE(c.catatan,'') AS catatan, c.tindakan AS penanganan,
                c.nilai_kerugian, c.nilai_kerugian / NULLIF(c.jumlah,0) AS harga_beli_saat,
                c.tanggal_catat AS created_at,
                COALESCE(p.nama_lengkap,'Pengguna') AS dicatat_oleh,
                COALESCE(pv.nama_lengkap,c.diverifikasi_oleh::text,'') AS diverifikasi_oleh,
                c.status,
                c.diverifikasi_at, c.ditangani_oleh, c.ditangani_at, c.catatan_owner, c.foto, c.id_pengguna,
                c.ditangani_at AS tanggal_pemeriksaan,
                b.kode_barang AS sku, b.nama_barang AS nama,
                COALESCE(k.nama_kategori,'-') AS kategori,
                COALESCE(s.singkatan,s.nama_satuan,'Unit') AS satuan,
                b.harga_beli,
                COALESCE((SELECT SUM(st.jumlah) FROM stok st WHERE st.id_barang=b.id_barang AND st.id_toko=c.id_toko AND LOWER(st.lokasi)='toko'),0) AS stok_toko,
                COALESCE((SELECT SUM(st.jumlah) FROM stok st WHERE st.id_barang=b.id_barang AND st.id_toko=c.id_toko AND LOWER(st.lokasi)='gudang'),0) AS stok_gudang
            FROM barang_rusak_kedaluwarsa c
            JOIN barang b ON b.id_barang=c.id_barang
            LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
            LEFT JOIN satuan s ON s.id_satuan=b.id_satuan
            LEFT JOIN pengguna p ON p.id_pengguna=c.id_pengguna
            LEFT JOIN pengguna pv ON pv.id_pengguna=c.diverifikasi_oleh
            WHERE c.id_kerusakan=? AND c.id_toko=?
        ", [$id, $toko])->getRowArray() ?: null;
    }

    public function fotos(int $id): array
    {
        $row = $this->db->table('barang_rusak_kedaluwarsa')
            ->select('foto')->where('id_kerusakan', $id)->where('id_toko', $this->tokoId())->get()->getRowArray();
        if (!$row || empty($row['foto'])) return [];
        return [['path' => $row['foto'], 'nama_asli' => basename($row['foto'])]];
    }

    public function logs(int $id): array
    {
        return $this->db->query("
            SELECT
                l.created_at AS waktu,
                COALESCE(p.nama_lengkap, 'Pengguna') AS aktor,
                l.aksi
            FROM log_aktivitas l
            LEFT JOIN pengguna p ON p.id_pengguna = l.id_pengguna
            WHERE l.nama_tabel = 'barang_rusak_kedaluwarsa'
              AND l.id_rekaman = ?
            ORDER BY l.created_at ASC, l.id_log ASC
        ", [$id])->getResultArray();
    }

    public function riwayatSelesai(int $limit = 10): array
    {
        $toko = $this->tokoId();
        return $this->db->query("
            SELECT c.id_kerusakan AS id,
                ('#BRK-' || TO_CHAR(c.tanggal_catat,'YYYYMMDD') || '-' || LPAD(c.id_kerusakan::text,4,'0')) AS kode_catatan,
                c.jumlah, c.lokasi, c.jenis, c.tanggal_catat,
                c.ditangani_at AS tanggal_pemeriksaan, c.tindakan AS penanganan,
                c.catatan_owner, c.status, b.kode_barang AS sku, b.nama_barang AS nama,
                COALESCE(s.singkatan,s.nama_satuan,'Unit') AS satuan
            FROM barang_rusak_kedaluwarsa c
            JOIN barang b ON b.id_barang=c.id_barang
            LEFT JOIN satuan s ON s.id_satuan=b.id_satuan
            WHERE c.id_toko=? AND c.status='selesai'
            ORDER BY c.ditangani_at DESC NULLS LAST, c.id_kerusakan DESC
            LIMIT " . max(1, (int) $limit), [$toko])->getResultArray();
    }

    public function semua(): array
    {
        $toko = $this->tokoId();
        return $this->db->query("
            SELECT c.id_kerusakan AS id, c.id_kerusakan,
                ('#BRK-' || TO_CHAR(c.tanggal_catat,'YYYYMMDD') || '-' || LPAD(c.id_kerusakan::text,4,'0')) AS kode_catatan,
                c.tanggal_catat, b.nama_barang AS nama, b.kode_barang AS sku,
                COALESCE(k.nama_kategori,'-') AS kategori, c.jumlah,
                COALESCE(s.singkatan,s.nama_satuan,'Unit') AS satuan, c.lokasi, c.jenis,
                c.catatan AS alasan, c.status, c.tindakan AS penanganan,
                c.nilai_kerugian, c.id_pengguna AS dicatat_oleh,
                c.diverifikasi_oleh, c.catatan_owner
            FROM barang_rusak_kedaluwarsa c
            JOIN barang b ON b.id_barang=c.id_barang
            LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
            LEFT JOIN satuan s ON s.id_satuan=b.id_satuan
            WHERE c.id_toko=? ORDER BY c.id_kerusakan
        ", [$toko])->getResultArray();
    }

    private function log(int $id, string $aktor, string $aksi): void
    {
        $this->db->table('log_aktivitas')->insert([
            'id_pengguna' => $this->penggunaId(),
            'aksi' => $aksi,
            'nama_tabel' => 'barang_rusak_kedaluwarsa',
            'id_rekaman' => $id,
            'keterangan' => $aktor . ': ' . $aksi,
            'ip_address' => service('request')->getIPAddress(),
        ]);
    }

    public function simpan(int $id, array $data, array $foto, string $aktor): int
    {
        $barang = $this->barang((int) $data['barang_id']);
        if (!$barang) return 0;

        $jumlah = (float) $data['jumlah'];
        $row = [
            'id_toko' => $this->tokoId(),
            'id_barang' => (int) $barang['id'],
            'lokasi' => $data['lokasi'],
            'jenis' => $data['jenis'],
            'jumlah' => $jumlah,
            'tanggal_catat' => $data['tanggal_catat'],
            'tindakan' => null,
            'nilai_kerugian' => round($jumlah * (float) $barang['harga_beli'], 2),
            'catatan' => trim($data['alasan'] . ($data['catatan'] !== '' ? "\nCatatan petugas: " . $data['catatan'] : '')),
            'id_pengguna' => $this->penggunaId(),
            'status' => 'menunggu_pemeriksaan',
        ];
        if (!empty($data['tanggal_exp']) && $data['jenis'] === 'kedaluwarsa') {
            // Tanggal EXP adalah milik master barang. Catatan form disimpan dalam catatan karena tabel pencatatan tidak memiliki kolom tanggal_exp.
            $row['catatan'] .= "\nTanggal EXP yang dilaporkan: " . $data['tanggal_exp'];
        }
        if (!empty($foto)) $row['foto'] = $foto[0][0];

        $this->db->transBegin();
        if ($id > 0) {
            $existing = $this->find($id);
            if (!$existing || !in_array($existing['status'], ['menunggu_pemeriksaan', 'menunggu_penanganan'], true)) {
                $this->db->transRollback();
                return 0;
            }
            unset($row['id_toko'], $row['id_barang'], $row['id_pengguna']);
            $this->db->table('barang_rusak_kedaluwarsa')->where('id_kerusakan', $id)->where('id_toko', $this->tokoId())->update($row);
            $this->log($id, $aktor, 'Memperbarui catatan barang rusak/kedaluwarsa');
        } else {
            $columns = array_keys($row);

            $columnSql = implode(', ', array_map(
                static fn($column) => '"' . $column . '"',
                $columns
            ));

            $placeholders = implode(', ', array_fill(0, count($columns), '?'));

            $sql = "
        INSERT INTO barang_rusak_kedaluwarsa ($columnSql)
        VALUES ($placeholders)
        RETURNING id_kerusakan
    ";

            $query = $this->db->query($sql, array_values($row));

            if ($query === false) {
                $this->db->transRollback();
                return 0;
            }

            $inserted = $query->getRowArray();
            $id = (int) ($inserted['id_kerusakan'] ?? 0);

            if ($id <= 0) {
                $this->db->transRollback();
                return 0;
            }

            $this->log($id, $aktor, 'Mencatat barang ' . $data['jenis']);
        }
        $this->db->transComplete();
        return $this->db->transStatus() ? $id : 0;
    }

    public function verifikasi(int $id, string $aktor): bool
    {
        $this->db->transBegin();
        $this->db->table('barang_rusak_kedaluwarsa')
            ->where('id_kerusakan', $id)->where('id_toko', $this->tokoId())
            ->where('status', 'menunggu_pemeriksaan')
            ->update([
                'status' => 'menunggu_penanganan',
                'diverifikasi_oleh' => $this->penggunaId(),
                'diverifikasi_at' => date('Y-m-d H:i:s'),
            ]);
        if ($this->db->affectedRows() < 1) {
            $this->db->transRollback();
            return false;
        }
        $this->log($id, $aktor, 'Memverifikasi catatan, menunggu keputusan Owner');
        $this->db->transComplete();
        return $this->db->transStatus();
    }

    public function otorisasi(int $id, string $penanganan, string $catatanOwner, string $aktor): ?string
    {
        $db = $this->db;
        $db->transBegin();

        $c = $db->query(
            'SELECT * FROM barang_rusak_kedaluwarsa WHERE id_kerusakan=? AND id_toko=? FOR UPDATE',
            [$id, $this->tokoId()]
        )->getRowArray();

        if (!$c || $c['status'] !== 'menunggu_penanganan') {
            $db->transRollback();
            return 'Catatan belum diverifikasi atau sudah diproses.';
        }

        $stok = $db->query("
            SELECT id_stok, jumlah FROM stok
            WHERE id_toko=? AND id_barang=? AND LOWER(lokasi)=? AND jumlah >= ?
            ORDER BY jumlah DESC
            FOR UPDATE
        ", [$this->tokoId(), $c['id_barang'], strtolower($c['lokasi']), $c['jumlah']])->getRowArray();

        if (!$stok) {
            $db->transRollback();
            return 'Stok lokasi tersebut tidak cukup untuk dipotong.';
        }

        $db->table('stok')->where('id_stok', $stok['id_stok'])->update([
            'jumlah' => (float) $stok['jumlah'] - (float) $c['jumlah'],
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $db->table('mutasi_stok')->insert([
            'id_toko' => $this->tokoId(),
            'id_barang' => (int) $c['id_barang'],
            'lokasi' => $c['lokasi'],
            'jenis_mutasi' => 'keluar',
            'jumlah' => $c['jumlah'],
            'tipe_referensi' => 'barang_rusak_kedaluwarsa',
            'id_referensi' => $id,
            'id_pengguna' => $this->penggunaId(),
            'keterangan' => 'Pengurangan stok karena ' . $c['jenis'] . '. ' . $penanganan,
        ]);

        $db->table('barang_rusak_kedaluwarsa')->where('id_kerusakan', $id)->where('id_toko', $this->tokoId())
            ->update([
                'status' => 'selesai',
                'tindakan' => $penanganan,
                'catatan_owner' => $catatanOwner,
                'ditangani_oleh' => $this->penggunaId(),
                'ditangani_at' => date('Y-m-d H:i:s'),
            ]);

        $this->log($id, $aktor, 'Owner menyetujui penanganan: ' . $penanganan . '; stok dikurangi dan mutasi dicatat');
        $db->transComplete();

        return $db->transStatus() ? null : 'Transaksi penanganan gagal disimpan.';
    }

    public function tolak(int $id, string $catatanOwner, string $aktor): bool
    {
        $this->db->transBegin();
        $this->db->table('barang_rusak_kedaluwarsa')
            ->where('id_kerusakan', $id)->where('id_toko', $this->tokoId())
            ->whereIn('status', ['menunggu_pemeriksaan', 'menunggu_penanganan'])
            ->update([
                'status' => 'ditolak',
                'catatan_owner' => $catatanOwner,
                'ditangani_oleh' => $this->penggunaId(),
                'ditangani_at' => date('Y-m-d H:i:s'),
            ]);
        if ($this->db->affectedRows() < 1) {
            $this->db->transRollback();
            return false;
        }
        $this->log($id, $aktor, 'Owner menolak catatan; stok tidak diubah');
        $this->db->transComplete();
        return $this->db->transStatus();
    }
}
