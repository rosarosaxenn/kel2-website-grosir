<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;

/**
 * PROFIL PELANGGAN
 * Lokasi: app/Controllers/Pelanggan/Profil.php
 *
 * Route (di dalam group 'pelanggan'):
 *   $routes->get('profil',            'Pelanggan\Profil::index');
 *   $routes->post('profil/simpan',    'Pelanggan\Profil::simpan');
 *   $routes->post('profil/password',  'Pelanggan\Profil::password');
 *   $routes->post('profil/notifikasi','Pelanggan\Profil::notifikasi');
 *   $routes->post('profil/foto',      'Pelanggan\Profil::foto');
 *
 * Wajib jalankan dulu: profil_migrasi.sql
 */
class Profil extends BaseController
{
    private const USAHA = ['rumah_tangga', 'warung', 'restoran', 'katering', 'toko'];

    /* ------------------------------------------------------------ helper */

    /** Baris pelanggan yang sedang login (null bila tidak ketemu). */
    private function pelanggan(): ?array
    {
        $tabel = db_connect()->table('pelanggan');
        $id    = (int) (session('id_pelanggan') ?? session('id') ?? 0);

        if ($id > 0) {
            return $tabel->where('id_pelanggan', $id)->get()->getRowArray() ?: null;
        }
        if ($email = session('email')) {
            return $tabel->where('email', $email)->get()->getRowArray() ?: null;
        }

        return null;
    }

    private function kembali(string $hash = '')
    {
        return redirect()->to(base_url('pelanggan/profil') . $hash);
    }

    private function bulanIndo(string $tanggal): string
    {
        $bln = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $ts  = strtotime($tanggal);

        return $ts ? date('j', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '-';
    }

    private function ipSamar(): string
    {
        $ip = (string) $this->request->getIPAddress();
        $p  = explode('.', $ip);

        return count($p) === 4 ? $p[0] . '.' . $p[1] . '.xx.xx' : $ip;
    }

    /* ------------------------------------------------------------ halaman */

    public function index()
    {
        $p = $this->pelanggan();
        if (! $p) {
            return redirect()->to(base_url('login'));
        }

        $db = db_connect();
        $id = (int) $p['id_pelanggan'];

        // Statistik tahun berjalan
        $r = $db->query(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE status_pesanan NOT IN ('Selesai','Dibatalkan')) AS aktif,
                    COUNT(*) FILTER (WHERE status_pesanan = 'Siap Diambil') AS siap,
                    COALESCE(SUM(total_pesanan), 0) AS belanja
               FROM pesanan
              WHERE id_pelanggan = ? AND status_pesanan <> 'Dibatalkan'
                AND EXTRACT(YEAR FROM tanggal_pesanan) = ?",
            [$id, (int) date('Y')]
        )->getRowArray();

        // Tren belanja bulan ini vs bulan lalu (null bila bulan lalu kosong)
        $ini = (float) $db->query(
            "SELECT COALESCE(SUM(total_pesanan),0) AS s FROM pesanan
              WHERE id_pelanggan = ? AND status_pesanan <> 'Dibatalkan'
                AND date_trunc('month', tanggal_pesanan) = date_trunc('month', CURRENT_DATE)",
            [$id]
        )->getRow()->s;
        $lalu = (float) $db->query(
            "SELECT COALESCE(SUM(total_pesanan),0) AS s FROM pesanan
              WHERE id_pelanggan = ? AND status_pesanan <> 'Dibatalkan'
                AND date_trunc('month', tanggal_pesanan) = date_trunc('month', CURRENT_DATE - INTERVAL '1 month')",
            [$id]
        )->getRow()->s;
        $tren = $lalu > 0 ? (int) round(($ini - $lalu) / $lalu * 100) : null;

        // Jam operasional toko (kolom opsional)
        $jam = '05:00 – 20:00 WIB';
        if ($db->fieldExists('jam_operasional', 'toko')) {
            $t = $db->table('toko')->select('jam_operasional')->where('id_toko', 1)->get()->getRowArray();
            if (! empty($t['jam_operasional'])) {
                $jam = $t['jam_operasional'];
            }
        }

        $agen = $this->request->getUserAgent();

        return view('pelanggan/profil/index', [
            'title' => 'Profil Saya | Grosir Bu Dewi',
            'jam'   => $jam,
            'user'  => [
                'nama'      => $p['nama_pelanggan'],
                'email'     => $p['email'] ?: '-',
                'whatsapp'  => $p['no_hp'] ?? '',
                'level'     => $p['level_member'] ?: 'Silver',
                'foto'      => $p['foto'] ?? '',
                'kode'      => $p['kode_pelanggan'],
                'bergabung' => $this->bulanIndo((string) $p['created_at']),
                'tgl_lahir' => $p['tanggal_lahir'] ?? '',
                'usaha'     => $p['jenis_usaha'] ?: 'rumah_tangga',
                'ip'        => $this->ipSamar(),
                'perangkat' => $agen->getBrowser() . ($agen->isMobile() ? ' Mobile' : ' Desktop'),
                'masuk'     => date('H:i', (int) (session('login_at') ?: time())),
            ],
            'stat' => [
                'total'   => (int) $r['total'],
                'aktif'   => (int) $r['aktif'],
                'siap'    => (int) $r['siap'],
                'belanja' => (float) $r['belanja'],
                'tren'    => $tren,
            ],
            'pref' => [
                'wa'    => (int) filter_var($p['pref_wa'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'email' => (int) filter_var($p['pref_email'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'promo' => (int) filter_var($p['pref_promo'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ],
        ]);
    }

    /* ------------------------------------------------------------ aksi */

    public function simpan()
    {
        $p = $this->pelanggan();
        if (! $p) {
            return redirect()->to(base_url('login'));
        }

        $nama  = trim((string) $this->request->getPost('nama'));
        $wa    = preg_replace('/\D/', '', (string) $this->request->getPost('whatsapp'));
        $tgl   = trim((string) $this->request->getPost('tgl_lahir'));
        $usaha = (string) $this->request->getPost('jenis_usaha');
        $err   = [];

        if ($nama === '' || mb_strlen($nama) > 100) {
            $err[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        }

        if (str_starts_with($wa, '62')) {
            $wa = substr($wa, 2);
        }
        $wa = ltrim($wa, '0');
        if (strlen($wa) < 9 || strlen($wa) > 13) {
            $err[] = 'Nomor WhatsApp tidak valid. Contoh: 812-3456-7890.';
        }
        $noHp = '0' . $wa;

        if ($tgl !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $tgl);
            if (! $d || $d->format('Y-m-d') !== $tgl || $tgl > date('Y-m-d') || $tgl < '1900-01-01') {
                $err[] = 'Tanggal lahir tidak valid.';
            }
        }
        if (! in_array($usaha, self::USAHA, true)) {
            $usaha = 'rumah_tangga';
        }

        if (! $err) {
            $dobel = db_connect()->table('pelanggan')
                ->where('no_hp', $noHp)->where('id_pelanggan !=', $p['id_pelanggan'])->countAllResults();
            if ($dobel > 0) {
                $err[] = 'Nomor WhatsApp itu sudah dipakai akun lain.';
            }
        }

        if ($err) {
            return $this->kembali()->withInput()->with('errors', $err);
        }

        db_connect()->table('pelanggan')->where('id_pelanggan', $p['id_pelanggan'])->update([
            'nama_pelanggan' => $nama,
            'no_hp'          => $noHp,
            'tanggal_lahir'  => $tgl === '' ? null : $tgl,
            'jenis_usaha'    => $usaha,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        session()->set(['nama' => $nama, 'whatsapp' => $noHp]);

        return $this->kembali()->with('sukses', ['Profil Berhasil Diperbarui', 'Perubahan data diri dan kontak WhatsApp telah disimpan ke sistem.']);
    }

    public function password()
    {
        $p = $this->pelanggan();
        if (! $p) {
            return redirect()->to(base_url('login'));
        }

        $lama   = (string) $this->request->getPost('sandi_lama');
        $baru   = (string) $this->request->getPost('sandi_baru');
        $ulang  = (string) $this->request->getPost('sandi_ulang');
        $err    = [];

        if (empty($p['password_hash']) || ! password_verify($lama, $p['password_hash'])) {
            $err[] = 'Kata sandi saat ini salah.';
        }
        if (strlen($baru) < 8) {
            $err[] = 'Kata sandi baru minimal 8 karakter.';
        }
        if ($baru !== $ulang) {
            $err[] = 'Konfirmasi kata sandi baru tidak sama.';
        }
        if ($baru !== '' && $baru === $lama) {
            $err[] = 'Kata sandi baru harus berbeda dari yang lama.';
        }

        if ($err) {
            return $this->kembali('#keamanan')->with('errors', $err);
        }

        db_connect()->table('pelanggan')->where('id_pelanggan', $p['id_pelanggan'])->update([
            'password_hash' => password_hash($baru, PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return $this->kembali('#keamanan')->with('sukses', ['Kata Sandi Berhasil Diubah', 'Gunakan kata sandi baru saat masuk berikutnya.']);
    }

    public function notifikasi()
    {
        $p = $this->pelanggan();
        if (! $p) {
            return redirect()->to(base_url('login'));
        }

        db_connect()->table('pelanggan')->where('id_pelanggan', $p['id_pelanggan'])->update([
            'pref_wa'    => (bool) $this->request->getPost('pref_wa'),
            'pref_email' => (bool) $this->request->getPost('pref_email'),
            'pref_promo' => (bool) $this->request->getPost('pref_promo'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->kembali()->with('sukses', ['Preferensi Notifikasi Disimpan', 'Pengaturan notifikasi pengambilan pesanan di loket kasir telah diperbarui.']);
    }

    public function foto()
    {
        $p = $this->pelanggan();
        if (! $p) {
            return redirect()->to(base_url('login'));
        }

        $f = $this->request->getFile('foto');
        if (! $f || ! $f->isValid() || $f->hasMoved()) {
            return $this->kembali()->with('errors', ['Pilih file foto terlebih dahulu.']);
        }
        if ($f->getSizeByUnit('mb') > 2) {
            return $this->kembali()->with('errors', ['Ukuran foto maksimal 2 MB.']);
        }
        if (! in_array($f->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return $this->kembali()->with('errors', ['Format foto harus JPG, PNG, atau WEBP.']);
        }

        $dir = FCPATH . 'uploads/profil';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nama = 'plg-' . $p['id_pelanggan'] . '-' . time() . '.' . $f->guessExtension();
        $f->move($dir, $nama);

        // Hapus foto lama bila berupa file lokal
        $lama = (string) ($p['foto'] ?? '');
        if ($lama !== '' && basename($lama) === $lama && is_file($dir . '/' . $lama)) {
            @unlink($dir . '/' . $lama);
        }

        db_connect()->table('pelanggan')->where('id_pelanggan', $p['id_pelanggan'])->update([
            'foto'       => $nama,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        session()->set('foto', $nama);

        return $this->kembali()->with('sukses', ['Foto Profil Diperbarui', 'Foto profilmu berhasil diganti.']);
    }
}