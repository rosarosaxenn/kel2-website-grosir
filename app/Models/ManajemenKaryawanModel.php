<?php

namespace App\Models;

use CodeIgniter\Model;

class ManajemenKaryawanModel extends Model
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    protected $returnType = 'array';

    protected $allowedFields = [
        'nama_lengkap',
        'username',
        'password_hash',
        'role',
        'email',
        'no_whatsapp',
        'nik',
        'posisi',
        'shift_kerja',
        'alamat',
        'tanggal_mulai_kerja',
        'kontak_darurat',
        'catatan_khusus',
        'izin_kelola_barang',
        'izin_lihat_laporan',
        'izin_catat_utang',
        'status_aktif',
        'terakhir_login',
        'updated_at',
    ];

    protected $useTimestamps = false;

    public function daftarKaryawan(
        string $keyword = '',
        string $status = '',
        string $posisi = ''
    ): array {
        $builder = $this->db->table('pengguna p')
            ->select('p.*')
            ->where('p.role', 'Karyawan');

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('p.nama_lengkap', $keyword)
                ->orLike('p.username', $keyword)
                ->orLike('p.email', $keyword)
                ->orLike('p.no_whatsapp', $keyword)
                ->orLike('p.nik', $keyword)
                ->groupEnd();
        }

        if ($status === 'aktif') {
            $builder->where('p.status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $builder->where('p.status_aktif', false);
        }

        if ($posisi !== '') {
            $builder->where('p.posisi', $posisi);
        }

        return $builder
            ->orderBy('p.id_pengguna', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function statistik(): array
    {
        $total = $this->db->table('pengguna')
            ->where('role', 'Karyawan')
            ->countAllResults();

        $aktif = $this->db->table('pengguna')
            ->where('role', 'Karyawan')
            ->where('status_aktif', true)
            ->countAllResults();

        $login = $this->db->table('pengguna')
            ->where('role', 'Karyawan')
            ->where('terakhir_login IS NOT NULL', null, false)
            ->countAllResults();

        $izin = $this->db->table('pengguna')
            ->where('role', 'Karyawan')
            ->where('status_aktif', true)
            ->groupStart()
                ->where('izin_kelola_barang', true)
                ->orWhere('izin_lihat_laporan', true)
                ->orWhere('izin_catat_utang', true)
            ->groupEnd()
            ->countAllResults();

        return [
            'total' => $total,
            'aktif' => $aktif,
            'login' => $login,
            'izin' => $izin,
        ];
    }

    public function detailKaryawan(int $id): ?array
    {
        $data = $this->db->table('pengguna')
            ->where('id_pengguna', $id)
            ->where('role', 'Karyawan')
            ->get()
            ->getRowArray();

        return $data ?: null;
    }

    public function daftarToko(): array
    {
        return $this->db->table('toko')
            ->select('id_toko, nama_toko')
            ->orderBy('nama_toko', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function penugasanKaryawan(int $id): array
    {
        return $this->db->table('penugasan_toko pt')
            ->select('pt.*, t.nama_toko')
            ->join('toko t', 't.id_toko = pt.id_toko', 'left')
            ->where('pt.id_pengguna', $id)
            ->orderBy('pt.id_penugasan', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function usernameSudahAda(
        string $username,
        ?int $kecualiId = null
    ): bool {
        $builder = $this->db->table('pengguna')
            ->where('username', $username);

        if ($kecualiId !== null) {
            $builder->where('id_pengguna !=', $kecualiId);
        }

        return $builder->countAllResults() > 0;
    }

    public function simpanKaryawan(array $data, int $idToko): int|false
    {
        $this->db->transBegin();

        $data['role'] = 'Karyawan';
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');

        $this->db->table('pengguna')->insert($data);

        $id = (int) $this->db->insertID();

        if ($id > 0 && $idToko > 0) {
            $this->db->table('penugasan_toko')->insert([
                'id_pengguna' => $id,
                'id_toko' => $idToko,
                'tanggal_mulai' => date('Y-m-d'),
                'status_aktif' => true,
            ]);
        }

        if ($this->db->transStatus() === false || $id <= 0) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();

        return $id;
    }

    public function updateKaryawan(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');

        $this->db->table('pengguna')
            ->where('id_pengguna', $id)
            ->where('role', 'Karyawan')
            ->update($data);

        return $this->db->affectedRows() >= 0;
    }

    public function ubahStatus(int $id, bool $aktif): bool
    {
        $this->db->transBegin();

        $this->db->table('pengguna')
            ->where('id_pengguna', $id)
            ->where('role', 'Karyawan')
            ->update([
                'status_aktif' => $aktif,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $this->db->table('penugasan_toko')
            ->where('id_pengguna', $id)
            ->update(['status_aktif' => $aktif]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();

        return true;
    }

    public function simpanIzin(int $id, array $izin): bool
    {
        $this->db->table('pengguna')
            ->where('id_pengguna', $id)
            ->where('role', 'Karyawan')
            ->update([
                'izin_kelola_barang' => $izin['izin_kelola_barang'],
                'izin_lihat_laporan' => $izin['izin_lihat_laporan'],
                'izin_catat_utang' => $izin['izin_catat_utang'],
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() >= 0;
    }

    public function riwayatAktivitas(int $limit = 15): array
    {
        return $this->db->table('log_aktivitas l')
            ->select('l.*, p.nama_lengkap, p.username')
            ->join('pengguna p', 'p.id_pengguna = l.id_pengguna', 'left')
            ->orderBy('l.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function riwayatKaryawan(int $id, int $limit = 10): array
    {
        return $this->db->table('log_aktivitas')
            ->where('id_pengguna', $id)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function catatAktivitas(
        ?int $idPengguna,
        string $aksi,
        string $namaTabel,
        ?int $idRekaman,
        string $keterangan
    ): void {
        $this->db->table('log_aktivitas')->insert([
            'id_pengguna' => $idPengguna,
            'aksi' => $aksi,
            'nama_tabel' => $namaTabel,
            'id_rekaman' => $idRekaman,
            'keterangan' => $keterangan,
            'ip_address' => service('request')->getIPAddress(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
