<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

class PengaturanAkunModel
{
    private BaseConnection $db;
    private ?array $kolomPenggunaCache = null;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function tabelAda(string $tabel): bool
    {
        return $this->db->tableExists($tabel);
    }

    private function kolomPengguna(): array
    {
        if ($this->kolomPenggunaCache === null) {
            $this->kolomPenggunaCache = array_map('strtolower', $this->db->getFieldNames('pengguna'));
        }
        return $this->kolomPenggunaCache;
    }

    private function pilihKolom(array $kandidat): ?string
    {
        foreach ($kandidat as $kolom) {
            if (in_array(strtolower($kolom), $this->kolomPengguna(), true)) {
                return strtolower($kolom);
            }
        }
        return null;
    }

    public function kolomPassword(): ?string
    {
        return $this->pilihKolom(['password_hash', 'password', 'kata_sandi', 'sandi']);
    }

    public function kolomUsername(): ?string
    {
        return $this->pilihKolom(['username', 'nama_pengguna', 'user_name', 'email']);
    }

    public function akun(int $id): ?array
    {
        if ($id < 1 || ! $this->tabelAda('pengguna')) {
            return null;
        }

        return $this->db->table('pengguna')
            ->where('id_pengguna', $id)
            ->get()
            ->getRowArray() ?: null;
    }

    public function hashPassword(int $id): string
    {
        $kolom = $this->kolomPassword();
        $akun = $this->akun($id);

        return ($kolom && $akun) ? (string) ($akun[$kolom] ?? '') : '';
    }

    public function ubahPassword(int $id, string $baru, string $oleh): bool
    {
        $kolom = $this->kolomPassword();
        if (! $kolom || ! $this->akun($id)) {
            return false;
        }

        $this->db->transBegin();

        try {
            $berhasil = $this->db->table('pengguna')
                ->where('id_pengguna', $id)
                ->update([$kolom => password_hash($baru, PASSWORD_DEFAULT)]);

            if (! $berhasil || $this->db->transStatus() === false) {
                $this->db->transRollback();
                return false;
            }

            if ($this->tabelAda('riwayat_password')) {
                $kolomRiwayat = array_map('strtolower', $this->db->getFieldNames('riwayat_password'));
                $data = [];

                if (in_array('id_pengguna', $kolomRiwayat, true)) $data['id_pengguna'] = $id;
                if (in_array('diubah_oleh', $kolomRiwayat, true)) $data['diubah_oleh'] = $oleh;
                if (in_array('waktu', $kolomRiwayat, true)) $data['waktu'] = date('Y-m-d H:i:s');
                if (in_array('keterangan', $kolomRiwayat, true)) $data['keterangan'] = 'Ubah password dari halaman Pengaturan Akun';

                if (isset($data['id_pengguna']) && count($data) > 1) {
                    $this->db->table('riwayat_password')->insert($data);
                }
            }

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Gagal mengubah password akun karyawan: ' . $e->getMessage());
            return false;
        }
    }

    public function terakhirGanti(int $id): ?array
    {
        if (! $this->tabelAda('riwayat_password')) return null;

        try {
            $kolom = array_map('strtolower', $this->db->getFieldNames('riwayat_password'));
            if (! in_array('id_pengguna', $kolom, true) || ! in_array('waktu', $kolom, true)) return null;

            $pilih = ['waktu'];
            if (in_array('diubah_oleh', $kolom, true)) $pilih[] = 'diubah_oleh';

            return $this->db->table('riwayat_password')
                ->select(implode(',', $pilih))
                ->where('id_pengguna', $id)
                ->orderBy('waktu', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray() ?: null;
        } catch (\Throwable $e) {
            log_message('warning', 'Riwayat password tidak dapat dibaca: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Membaca terminal POS yang benar benar tersimpan di database.
     * Tidak membuat data terminal contoh ketika tabel kosong atau belum tersedia.
     */
    public function terminal(?int $idToko = null): array
    {
        if (! $this->tabelAda('terminal_pos')) return [];

        try {
            $kolom = array_map('strtolower', $this->db->getFieldNames('terminal_pos'));
            $id = in_array('id_terminal', $kolom, true) ? 'id_terminal' : null;
            $kode = in_array('kode_terminal', $kolom, true) ? 'kode_terminal' : null;
            $nama = in_array('nama_terminal', $kolom, true) ? 'nama_terminal' : null;

            if (! $id || ! $kode || ! $nama) return [];

            $pilihan = [$id, $kode, $nama];
            foreach (['jenis', 'lokasi', 'status_online', 'status_aktif', 'id_toko'] as $c) {
                if (in_array($c, $kolom, true)) $pilihan[] = $c;
            }

            $builder = $this->db->table('terminal_pos')->select(implode(',', array_unique($pilihan)));
            if (in_array('status_aktif', $kolom, true)) {
                $builder->where('status_aktif IS NOT FALSE', null, false);
            }
            if ($idToko && in_array('id_toko', $kolom, true)) {
                $builder->where('id_toko', $idToko);
            }

            $rows = $builder->orderBy($id, 'ASC')->get()->getResultArray();

            return array_map(static function (array $r): array {
                $jenis = strtolower((string) ($r['jenis'] ?? ''));
                return [
                    'kode_terminal' => (string) ($r['kode_terminal'] ?? ''),
                    'nama_terminal' => (string) ($r['nama_terminal'] ?? ''),
                    'jenis' => $jenis,
                    'lokasi' => (string) ($r['lokasi'] ?? ''),
                    'status_online' => filter_var($r['status_online'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];
            }, $rows);
        } catch (\Throwable $e) {
            log_message('warning', 'Data terminal POS tidak dapat dibaca: ' . $e->getMessage());
            return [];
        }
    }

    public function badge(?int $idToko = null): array
    {
        $hasil = ['menipis' => 0, 'exp' => 0];

        try {
            if ($this->tabelAda('barang') && $this->tabelAda('stok')) {
                $sql = "SELECT COUNT(*) AS n
                    FROM barang b
                    WHERE b.status_aktif IS NOT FALSE
                    AND COALESCE((
                        SELECT SUM(s.jumlah)
                        FROM stok s
                        WHERE s.id_barang = b.id_barang
                        AND (LOWER(s.lokasi) LIKE '%toko%' OR LOWER(s.lokasi) LIKE '%etalase%' OR LOWER(s.lokasi) LIKE '%jual%')
                        " . ($idToko ? "AND s.id_toko = ?" : "") . "
                    ), 0) <= COALESCE(b.stok_minimum, 0)";
                $bind = $idToko ? [$idToko] : [];
                $hasil['menipis'] = (int) $this->db->query($sql, $bind)->getRow()->n;
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Badge stok menipis tidak dapat dihitung: ' . $e->getMessage());
        }

        try {
            if ($this->tabelAda('barang_rusak_kedaluwarsa')) {
                $kolom = array_map('strtolower', $this->db->getFieldNames('barang_rusak_kedaluwarsa'));
                if (in_array('jenis', $kolom, true) && in_array('status', $kolom, true)) {
                    $sql = "SELECT COUNT(*) AS n FROM barang_rusak_kedaluwarsa
                        WHERE jenis = 'kedaluwarsa'
                        AND status IN ('menunggu_pemeriksaan', 'menunggu_penanganan')";
                    if ($idToko && in_array('id_toko', $kolom, true)) $sql .= ' AND id_toko = ' . (int) $idToko;
                    $hasil['exp'] = (int) $this->db->query($sql)->getRow()->n;
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Badge barang kedaluwarsa tidak dapat dihitung: ' . $e->getMessage());
        }

        return $hasil;
    }
}
