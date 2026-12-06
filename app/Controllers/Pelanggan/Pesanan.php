<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pesanan extends BaseController
{
    /**
     * Daftar tab status pesanan pelanggan.
     */
    private const TAB = [
        'semua',
        'menunggu_pembayaran',
        'menunggu_konfirmasi',
        'proses',
        'siap_diambil',
        'selesai',
        'dibatalkan',
    ];

    // =========================================================
    // 1. HELPER STATUS PESANAN
    // =========================================================

    private function kunciStatus(?string $s): string
    {
        return strtolower(str_replace(' ', '_', trim((string) $s)));
    }

    private function kunciTab(?string $s): string
    {
        $k = $this->kunciStatus($s);

        return in_array($k, ['diperiksa', 'diproses'], true) ? 'proses' : $k;
    }

    private function tambahKunci(array $p): array
    {
        $p['status']       = $this->kunciStatus($p['status_pesanan'] ?? '');
        $p['status_bayar'] = $this->kunciStatus($p['status_pembayaran'] ?? '');

        return $p;
    }

    // =========================================================
    // 2. HELPER MENGAMBIL ITEM DETAIL PESANAN
    // =========================================================

    private function itemsPesanan(BaseConnection $db, array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $rows = $db->table('detail_pesanan dp')
            ->select('dp.*, b.nama_barang, b.gambar, s.singkatan AS satuan')
            ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->whereIn('dp.id_pesanan', $ids)
            ->orderBy('dp.id_detail_pesanan')
            ->get()
            ->getResultArray();

        $by = [];

        foreach ($rows as $r) {
            $by[$r['id_pesanan']][] = $r;
        }

        return $by;
    }

    // =========================================================
    // 2b. HELPER STATUS PEMBAYARAN TERBARU (tabel pembayaran_pesanan)
    // Dipakai agar nota bisa menampilkan "bukti terkirim" / "ditolak".
    // =========================================================

    private function infoPembayaran(BaseConnection $db, array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            return [];
        }

        // ID sudah dipaksa integer, jadi aman dipakai langsung di SQL.
        $rows = $db->query(
            'SELECT DISTINCT ON (id_pesanan)
                    id_pesanan,
                    LOWER(status_pembayaran) AS st,
                    alasan_penolakan
             FROM pembayaran_pesanan
             WHERE id_pesanan IN (' . implode(',', $ids) . ')
             ORDER BY id_pesanan, id_pembayaran DESC'
        )->getResultArray();

        $by = [];

        foreach ($rows as $r) {
            $by[(int) $r['id_pesanan']] = $r;
        }

        return $by;
    }

    // =========================================================
    // 3. HELPER MENGAMBIL DATA PELANGGAN
    // =========================================================

    private function pelangganLogin(): ?array
    {
        $idPelanggan = (int) session('id_pelanggan');

        if ($idPelanggan <= 0) {
            return null;
        }

        return db_connect()
            ->table('pelanggan')
            ->where('id_pelanggan', $idPelanggan)
            ->get()
            ->getRowArray() ?: null;
    }

    // =========================================================
    // 4. HELPER MENGAMBIL TOKO AKTIF
    // =========================================================

    private function tokoAktif(): ?array
    {
        return db_connect()
            ->table('toko')
            ->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')
            ->get()
            ->getRowArray() ?: null;
    }

    // =========================================================
    // 5. HELPER INFORMASI USER UNTUK VIEW CHECKOUT
    // =========================================================

    private function dataUser(array $pelanggan): array
    {
        return [
            'nama'     => $pelanggan['nama_pelanggan'] ?? 'Pelanggan',
            'email'    => $pelanggan['email'] ?? '-',
            'whatsapp' => $pelanggan['no_hp'] ?? '-',
            'level'    => $pelanggan['level_member'] ?? 'Silver',
        ];
    }

    // =========================================================
    // 6. HELPER INFORMASI TOKO UNTUK VIEW CHECKOUT
    // =========================================================

    private function dataToko(array $toko): array
    {
        $jam = preg_split('/\s*[-–]\s*/', (string) ($toko['jam_operasional'] ?? ''));

        $wa = preg_replace('/\D+/', '', (string) ($toko['no_telepon'] ?? ''));

        if (str_starts_with($wa, '0')) {
            $wa = '62' . substr($wa, 1);
        }

        return [
            'alamat'   => $toko['alamat'] ?? '-',
            'kota'     => $toko['kota'] ?? '',
            'buka'     => $jam[0] ?? '05:00',
            'tutup'    => $jam[1] ?? '20:00',
            'wa_admin' => $wa,
        ];
    }

    // =========================================================
    // 7. HELPER MENGAMBIL DATA KERANJANG
    // =========================================================

    private function ambilItemKeranjang(int $idPelanggan, int $idToko): array
    {
        $db = db_connect();

        $rows = $db->query(
            "SELECT
                kr.id_barang AS id,
                kr.jumlah,
                b.nama_barang AS nama,
                COALESCE(b.deskripsi, '') AS keterangan,
                COALESCE(b.gambar, '') AS foto,
                b.harga_jual AS harga,
                b.stok_minimum,
                k.nama_kategori AS kategori,
                sa.nama_satuan AS satuan,

                COALESCE((
                    SELECT SUM(st.jumlah)
                    FROM stok st
                    WHERE st.id_barang = b.id_barang
                    AND st.id_toko = ?
                ), 0) AS stok_total

            FROM keranjang kr

            JOIN barang b
                ON b.id_barang = kr.id_barang

            JOIN kategori k
                ON k.id_kategori = b.id_kategori

            JOIN satuan sa
                ON sa.id_satuan = b.id_satuan

            WHERE kr.id_pelanggan = ?
            AND b.status_aktif = TRUE

            ORDER BY kr.id_keranjang",
            [$idToko, $idPelanggan]
        )->getResultArray();

        $items = [];

        foreach ($rows as $r) {
            $stok = (int) floor((float) $r['stok_total']);

            $items[] = [
                'id'         => (int) $r['id'],
                'nama'       => $r['nama'],
                'kategori'   => $r['kategori'],
                'keterangan' => $r['keterangan'],
                'satuan'     => $r['satuan'],
                'harga'      => (float) $r['harga'],
                'qty'        => (int) $r['jumlah'],
                'foto'       => $r['foto'],
                'stok'       => $stok,
            ];
        }

        return $items;
    }

    // =========================================================
    // 8. HELPER MEMERIKSA STOK TERKINI
    // =========================================================

    private function periksaStok(BaseConnection $db, array $items, int $idToko): array
    {
        if (!$items) {
            return [];
        }

        $ids = array_column($items, 'id');

        // Catatan: query ini belum memakai FOR UPDATE, jadi baris stok
        // belum benar-benar terkunci selama transaksi.
        $rows = $db->table('stok')
            ->select('id_barang, jumlah')
            ->where('id_toko', $idToko)
            ->whereIn('id_barang', $ids)
            ->get()
            ->getResultArray();

        $stokByBarang = [];

        foreach ($rows as $row) {
            $id = (int) $row['id_barang'];

            $stokByBarang[$id] = ($stokByBarang[$id] ?? 0) + (float) $row['jumlah'];
        }

        $hasil = [];

        foreach ($items as $item) {
            $id   = (int) $item['id'];
            $stok = (int) floor($stokByBarang[$id] ?? 0);

            if ($stok < 1) {
                throw new \RuntimeException($item['nama'] . ' sudah habis.');
            }

            if ((int) $item['qty'] > $stok) {
                throw new \RuntimeException(
                    'Stok ' . $item['nama'] .
                    ' tidak mencukupi. Stok tersedia: ' .
                    $stok . ' ' . $item['satuan']
                );
            }

            $hasil[] = $item;
        }

        return $hasil;
    }

    // =========================================================
    // 9. GET: MENAMPILKAN HALAMAN CHECKOUT
    // URL: pelanggan/pesanan/buat
    // =========================================================

    public function buat()
    {
        helper(['format', 'foto']);

        $pelanggan = $this->pelangganLogin();

        if (!$pelanggan) {
            session()->destroy();

            return redirect()->to(base_url('login'));
        }

        $toko = $this->tokoAktif();

        if (!$toko) {
            return redirect()
                ->to(base_url('pelanggan/keranjang'))
                ->with('error', 'Toko belum tersedia.');
        }

        $idPelanggan = (int) $pelanggan['id_pelanggan'];
        $idToko      = (int) $toko['id_toko'];

        $items = $this->ambilItemKeranjang($idPelanggan, $idToko);

        if (!$items) {
            return redirect()
                ->to(base_url('pelanggan/keranjang'))
                ->with('error', 'Keranjang masih kosong.');
        }

        foreach ($items as $item) {
            if ($item['stok'] < 1) {
                return redirect()
                    ->to(base_url('pelanggan/keranjang'))
                    ->with('error', $item['nama'] . ' sedang habis.');
            }

            if ($item['qty'] > $item['stok']) {
                return redirect()
                    ->to(base_url('pelanggan/keranjang'))
                    ->with('error', 'Jumlah ' . $item['nama'] . ' melebihi stok tersedia.');
            }
        }

        return view('pelanggan/pesanan/buat-pesanan', [
            'title' => 'Buat Pesanan | Grosir Bu Dewi',
            'items' => $items,
            'user'  => $this->dataUser($pelanggan),
            'toko'  => $this->dataToko($toko),
            'demo'  => false,
        ]);
    }

    // =========================================================
    // 10. POST: MENYIMPAN PESANAN CHECKOUT
    // URL: pelanggan/pesanan/simpan
    // =========================================================

    public function simpan()
    {
        helper(['format', 'foto']);

        $db = db_connect();

        $pelanggan = $this->pelangganLogin();

        if (!$pelanggan) {
            session()->destroy();

            return redirect()->to(base_url('login'));
        }

        $toko = $this->tokoAktif();

        if (!$toko) {
            return redirect()
                ->to(base_url('pelanggan/keranjang'))
                ->with('error', 'Toko belum tersedia.');
        }

        $idPelanggan = (int) $pelanggan['id_pelanggan'];
        $idToko      = (int) $toko['id_toko'];

        // A. VALIDASI METODE PEMBAYARAN
        $metode = strtolower(trim((string) $this->request->getPost('metode_bayar')));

        if (!in_array($metode, ['qris', 'tunai'], true)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Silakan pilih metode pembayaran.');
        }

        // B. VALIDASI CATATAN
        $catatan = trim((string) $this->request->getPost('catatan'));

        if (mb_strlen($catatan) > 250) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Catatan maksimal 250 karakter.');
        }

        // C. MEMERIKSA KERANJANG
        $items = $this->ambilItemKeranjang($idPelanggan, $idToko);

        if (!$items) {
            return redirect()
                ->to(base_url('pelanggan/keranjang'))
                ->with('error', 'Keranjang masih kosong.');
        }

        $total = 0;

        foreach ($items as $item) {
            if ($item['stok'] < 1) {
                return redirect()->back()->with('error', $item['nama'] . ' sudah habis.');
            }

            if ($item['qty'] > $item['stok']) {
                return redirect()->back()->with('error', 'Stok ' . $item['nama'] . ' tidak mencukupi.');
            }

            $total += ((float) $item['harga'] * (int) $item['qty']);
        }

        // D. MEMBUAT KODE PESANAN
        $kodePesanan = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

        $idPesanan = 0;

        // E. TRANSAKSI DATABASE
        try {
            $db->transBegin();

            // Memastikan keranjang tidak berubah ketika pesanan sedang diproses.
            $keranjangTerkunci = $db->query(
                "SELECT id_barang, jumlah
                 FROM keranjang
                 WHERE id_pelanggan = ?
                 FOR UPDATE",
                [$idPelanggan]
            )->getResultArray();

            if (!$keranjangTerkunci) {
                throw new \RuntimeException('Keranjang sudah kosong.');
            }

            // Periksa kembali stok terbaru.
            $this->periksaStok($db, $items, $idToko);

            // Hitung ulang berdasarkan harga database.
            $total = 0;

            foreach ($items as $item) {
                $total += ((float) $item['harga'] * (int) $item['qty']);
            }

            // F. SIMPAN PESANAN UTAMA
            $dataPesanan = [
                'kode_pesanan'      => $kodePesanan,
                'id_toko'           => $idToko,
                'id_pelanggan'      => $idPelanggan,
                'sumber_pesanan'    => 'Website',
                'status_pesanan'    => ($metode === 'tunai' ? 'Diproses' : 'Menunggu Pembayaran'),
                'metode_pembayaran' => $metode,
                'status_pembayaran' => 'Belum Dibayar',
                'total_pesanan'     => $total,
                'catatan_pelanggan' => $catatan,
            ];

            // RETURNING digunakan untuk memperoleh ID pesanan dari PostgreSQL.
            $sql = "
                INSERT INTO pesanan (
                    kode_pesanan,
                    id_toko,
                    id_pelanggan,
                    sumber_pesanan,
                    status_pesanan,
                    metode_pembayaran,
                    status_pembayaran,
                    total_pesanan,
                    catatan_pelanggan
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                RETURNING id_pesanan
            ";

            $insert = $db->query($sql, array_values($dataPesanan));

            $result = $insert->getRowArray();

            $idPesanan = (int) ($result['id_pesanan'] ?? 0);

            if ($idPesanan <= 0) {
                throw new \RuntimeException('Gagal mendapatkan ID pesanan.');
            }

            // G. SIMPAN DETAIL PESANAN
            foreach ($items as $item) {
                $jumlah = (int) $item['qty'];
                $harga  = (float) $item['harga'];

                $subtotal = $jumlah * $harga;

                $db->table('detail_pesanan')->insert([
                    'id_pesanan'   => $idPesanan,
                    'id_barang'    => $item['id'],
                    'jumlah'       => $jumlah,
                    'harga_satuan' => $harga,
                    'subtotal'     => $subtotal,
                ]);

                if ($db->affectedRows() < 1) {
                    throw new \RuntimeException('Gagal menyimpan detail pesanan.');
                }
            }

            // H. BUAT CATATAN PEMBAYARAN QRIS
            // Timer 60 detik dimulai ketika pesanan dibuat.
            if ($metode === 'qris') {
                $db->table('pembayaran_pesanan')->insert([
                    'id_pesanan'        => $idPesanan,
                    'metode_bayar'      => 'qris',
                    'penyedia'          => 'QRIS',
                    'jumlah_bayar'      => $total,
                    'status_pembayaran' => 'menunggu_pembayaran',
                    'id_pengguna'       => null,
                    'created_at'        => date('Y-m-d H:i:s'),
                ]);

                if ($db->affectedRows() < 1) {
                    throw new \RuntimeException('Gagal membuat sesi pembayaran QRIS.');
                }
            }

            // I. KOSONGKAN KERANJANG
            $db->table('keranjang')
                ->where('id_pelanggan', $idPelanggan)
                ->delete();

            // J. MEMERIKSA STATUS TRANSAKSI
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'Checkout pelanggan gagal: ' . $e->getMessage());

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Pesanan gagal disimpan: ' . $e->getMessage());
        }

        // Pesanan tunai langsung masuk ke status Diproses.
        // Pesanan QRIS diarahkan ke halaman pembayaran dengan timer 60 detik.
        if ($metode === 'qris') {
            return redirect()->to(
                base_url('pelanggan/pesanan/pembayaran/' . rawurlencode($kodePesanan))
            );
        }

        return redirect()->to(
            base_url('pelanggan/pesanan/berhasil/' . rawurlencode($kodePesanan))
        );
    }

    // =========================================================
    // 11. GET: HALAMAN PESANAN BERHASIL
    // URL: pelanggan/pesanan/berhasil/<kode>
    // =========================================================

    public function berhasil(string $kode)
    {
        helper(['format', 'foto']);

        $db          = db_connect();
        $idPelanggan = (int) session('id_pelanggan');

        if ($idPelanggan <= 0) {
            return redirect()->to(base_url('login'));
        }

        $p = $db->table('pesanan')
            ->where('kode_pesanan', $kode)
            ->where('id_pelanggan', $idPelanggan)
            ->get()
            ->getRowArray();

        if (!$p) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        if (
            strtolower((string) $p['status_pembayaran']) !== 'lunas'
            && strtolower((string) $p['metode_pembayaran']) === 'qris'
        ) {
            return redirect()->to(
                base_url('pelanggan/pesanan/pembayaran/' . rawurlencode($kode))
            );
        }

        $pelanggan = $this->pelangganLogin() ?? [];
        $toko      = $db->table('toko')
            ->where('id_toko', $p['id_toko'])
            ->get()
            ->getRowArray() ?? [];

        $items = $this->itemsPesanan($db, [(int) $p['id_pesanan']]);
        $items = $items[(int) $p['id_pesanan']] ?? [];

        $jam = preg_split('/\s*[-–]\s*/', (string) ($toko['jam_operasional'] ?? ''));
        $wa  = preg_replace('/\D+/', '', (string) ($toko['no_telepon'] ?? ''));

        if (str_starts_with($wa, '0')) {
            $wa = '62' . substr($wa, 1);
        }

        return view('pelanggan/pesanan/buat-pesanan', [
            'title' => 'Pesanan Berhasil | Grosir Bu Dewi',
            'items' => [],
            'user'  => $this->dataUser($pelanggan),
            'toko'  => [
                'alamat'   => $toko['alamat'] ?? '-',
                'kota'     => $toko['kota'] ?? '',
                'buka'     => $jam[0] ?? '05:00',
                'tutup'    => $jam[1] ?? '20:00',
                'wa_admin' => $wa,
            ],
            'demo'        => false,
            'pesananBaru' => [
                'kode'     => $p['kode_pesanan'],
                'waktu'    => date('d-m-Y H:i', strtotime((string) ($p['tanggal_pesanan'] ?? 'now'))) . ' WIB',
                'total'    => (float) $p['total_pesanan'],
                'metode'   => strtoupper((string) $p['metode_pembayaran']),
                'whatsapp' => $pelanggan['no_hp'] ?? '-',
                'alamat'   => $toko['alamat'] ?? '-',
                'tutup'    => $jam[1] ?? '20:00',
            ],
            'statusPembayaran' => $p['status_pembayaran'],
        ]);
    }

    // =========================================================
    // 12. GET: DAFTAR PESANAN PELANGGAN
    // URL: pelanggan/pesanan
    // =========================================================

    public function index()
    {
        $db = db_connect();

        $idPelanggan = (int) session()->get('id_pelanggan');

        if ($idPelanggan <= 0) {
            return redirect()->to(base_url('login'));
        }

        $pelanggan = $this->pelangganLogin();

        if (!$pelanggan) {
            session()->destroy();

            return redirect()->to(base_url('login'));
        }

        // Parameter tab
        $tab = (string) $this->request->getGet('status');

        if (!in_array($tab, self::TAB, true)) {
            $tab = 'semua';
        }

        // Parameter pencarian
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);

        // Filter periode
        $hariRaw = $this->request->getGet('hari');

        $hari = ($hariRaw === null || $hariRaw === '')
            ? 30
            : max(0, min((int) $hariRaw, 3650));

        $batas = $hari > 0
            ? date('Y-m-d 00:00:00', strtotime("-{$hari} days"))
            : null;

        $lihat = (string) $this->request->getGet('lihat');

        // HITUNG JUMLAH PESANAN PER TAB
        $hitung = array_fill_keys(self::TAB, 0);

        $bh = $db->table('pesanan')
            ->select('status_pesanan, COUNT(*) AS n')
            ->where('id_pelanggan', $idPelanggan);

        if ($batas) {
            $bh->where('tanggal_pesanan >=', $batas);
        }

        $rows = $bh->groupBy('status_pesanan')->get()->getResultArray();

        foreach ($rows as $r) {
            $n = (int) $r['n'];

            $hitung['semua'] += $n;

            $k = $this->kunciTab($r['status_pesanan']);

            if ($k !== 'semua' && isset($hitung[$k])) {
                $hitung[$k] += $n;
            }
        }

        // AMBIL DAFTAR PESANAN
        $exprStatus = "LOWER(REPLACE(status_pesanan, ' ', '_'))";

        $b = $db->table('pesanan')->where('id_pelanggan', $idPelanggan);

        if ($tab === 'proses') {
            $b->where("$exprStatus IN ('diperiksa', 'diproses')", null, false);
        } elseif ($tab !== 'semua') {
            $b->where("$exprStatus = " . $db->escape($tab), null, false);
        }

        if ($q !== '') {
            $like = $db->escape('%' . $q . '%');

            $b->groupStart()
                ->like('kode_pesanan', $q, 'both', null, true)
                ->orWhere(
                    "id_pesanan IN (
                        SELECT dp.id_pesanan
                        FROM detail_pesanan dp
                        JOIN barang br
                            ON br.id_barang = dp.id_barang
                        WHERE br.nama_barang ILIKE {$like}
                    )",
                    null,
                    false
                )
                ->groupEnd();
        }

        if ($batas) {
            $b->where('tanggal_pesanan >=', $batas);
        }

        $daftar = $b->orderBy('tanggal_pesanan', 'DESC')->get()->getResultArray();

        $daftar = array_map(fn($p) => $this->tambahKunci($p), $daftar);

        // AMBIL SEMUA ITEM PESANAN
        $itemsBy = $this->itemsPesanan($db, array_column($daftar, 'id_pesanan'));

        // PANEL NOTA DIGITAL
        $aktif = null;

        if ($lihat !== '') {
            foreach ($daftar as $p) {
                if ($p['kode_pesanan'] === $lihat) {
                    $aktif = $p;
                    break;
                }
            }

            // Pesanan tetap bisa dibuka meskipun di luar filter.
            if ($aktif === null) {
                $x = $db->table('pesanan')
                    ->where('id_pelanggan', $idPelanggan)
                    ->where('kode_pesanan', $lihat)
                    ->get()
                    ->getRowArray();

                if ($x) {
                    $aktif = $this->tambahKunci($x);

                    $itemsBy += $this->itemsPesanan($db, [$x['id_pesanan']]);
                }
            }
        }

        if ($lihat === '') {
            $aktif = $daftar[0] ?? null;
        }

        // Status pembayaran detail (menunggu_verifikasi / ditolak) untuk nota aktif.
        // Hanya nota aktif yang butuh, karena banner dan tombol ada di panel kanan.
        if ($aktif) {
            $info = $this->infoPembayaran($db, [(int) $aktif['id_pesanan']]);
            $row  = $info[(int) $aktif['id_pesanan']] ?? [];

            $aktif['status_bukti']     = $row['st'] ?? '';
            $aktif['alasan_penolakan'] = $row['alasan_penolakan'] ?? '';
        }

        return view('pelanggan/pesanan/index', [
            'title'     => 'Pesanan Saya',
            'daftar'    => $daftar,
            'itemsBy'   => $itemsBy,
            'aktif'     => $aktif,
            'hitung'    => $hitung,
            'tab'       => $tab,
            'q'         => $q,
            'hari'      => $hari,
            'pelanggan' => $pelanggan,

            // Data user untuk navbar pelanggan.
            'user' => [
                'nama'  => $pelanggan['nama_pelanggan'] ?? 'Pelanggan',
                'level' => $pelanggan['level_member'] ?? 'Silver',
                'foto'  => 'upload/profil/plg-3-1795852201.jpg',
            ],
        ]);
    }

    // =========================================================
    // 13. GET: INFORMASI PEMBAYARAN
    // URL: pelanggan/pesanan/pembayaran/<kode>
    // =========================================================

    public function pembayaran(string $kode)
    {
        $db = db_connect();

        $idPelanggan = (int) session('id_pelanggan');

        if ($idPelanggan <= 0) {
            return redirect()->to(base_url('login'));
        }

        $p = $db->table('pesanan')
            ->where('kode_pesanan', $kode)
            ->where('id_pelanggan', $idPelanggan)
            ->get()
            ->getRowArray();

        if (!$p) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        // Pembayaran tunai tidak menggunakan halaman QRIS.
        $metode = strtolower(trim((string) $p['metode_pembayaran']));

        if ($metode === 'tunai') {
            return redirect()->to(
                base_url('pelanggan/pesanan/berhasil/' . rawurlencode($kode))
            );
        }

        if (!in_array($metode, ['qris', 'tunai'], true)) {
            $metode = 'qris';
        }

        $pesanan = array_merge(
            $this->tambahKunci($p),
            [
                'metode_pembayaran' => $metode,
                'subtotal'          => $p['total_pesanan'],
                'total'             => $p['total_pesanan'],
            ]
        );

        // Detail produk
        $items = $db->table('detail_pesanan dp')
            ->select('dp.jumlah AS qty, dp.harga_satuan AS harga, dp.subtotal, b.nama_barang, b.gambar, s.singkatan AS satuan')
            ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('dp.id_pesanan', $p['id_pesanan'])
            ->orderBy('dp.id_detail_pesanan')
            ->get()
            ->getResultArray();

        // Informasi toko
        $t = $db->table('toko')
            ->where('id_toko', $p['id_toko'])
            ->get()
            ->getRowArray() ?? [];

        $telp = (string) ($t['no_telepon'] ?? '');

        $wa = preg_replace('/\D+/', '', $telp);

        if (str_starts_with($wa, '0')) {
            $wa = '62' . substr($wa, 1);
        }

        $toko = [
            'nama'   => $t['nama_toko'] ?? 'Grosir Bu Dewi',
            'alamat' => $t['alamat'] ?? '-',
            'jam'    => $t['jam_operasional'] ?? '-',
            'wa'     => $wa,
            'wa_txt' => $telp,
        ];

        $qris = base_url(
            'assets/images/qris/' . (($t['qris_gambar'] ?? '') ?: 'qris.png')
        );

        // Informasi pelanggan
        $pl = $db->table('pelanggan')
            ->where('id_pelanggan', $idPelanggan)
            ->get()
            ->getRowArray() ?? [];

        $pelanggan = [
            'nama'  => $pl['nama_pelanggan'] ?? '-',
            'no_hp' => $pl['no_hp'] ?? '-',
        ];

        $pembayaran = $db->table('pembayaran_pesanan')
            ->where('id_pesanan', (int) $p['id_pesanan'])
            ->orderBy('id_pembayaran', 'DESC')
            ->get()
            ->getRowArray() ?? [];

        $waktuMulai = !empty($pembayaran['created_at'])
            ? strtotime((string) $pembayaran['created_at']) * 1000
            : 0;

        return view('pelanggan/pembayaran/index', [
            'title'      => 'Informasi Pembayaran',
            'pesanan'    => $pesanan,
            'items'      => $items,
            'toko'       => $toko,
            'qris'       => $qris,
            'pelanggan'  => $pelanggan,
            'pembayaran' => $pembayaran,
            'waktuMulai' => $waktuMulai,
        ]);
    }

    // =========================================================
    // 13. POST: PEMBATALAN PESANAN OLEH PELANGGAN
    // Hanya pesanan Tunai dengan status Diproses yang boleh dibatalkan.
    // =========================================================

    public function batalkan(int $id)
    {
        $idPelanggan = (int) session('id_pelanggan');

        if ($idPelanggan <= 0) {
            return redirect()->to(base_url('login'));
        }

        $db = db_connect();
        $kode = '';

        try {
            $db->transBegin();

            $pesanan = $db->query(
                'SELECT id_pesanan, kode_pesanan, status_pesanan, metode_pembayaran
                 FROM pesanan
                 WHERE id_pesanan = ? AND id_pelanggan = ?
                 FOR UPDATE',
                [$id, $idPelanggan]
            )->getRowArray();

            if (!$pesanan) {
                $db->transRollback();
                return redirect()->to(base_url('pelanggan/pesanan'))
                    ->with('error', 'Pesanan tidak ditemukan.');
            }

            $kode = (string) $pesanan['kode_pesanan'];
            $status = strtolower(str_replace(' ', '_', trim((string) $pesanan['status_pesanan'])));
            $metode = strtolower(trim((string) $pesanan['metode_pembayaran']));

            if ($metode !== 'tunai') {
                $db->transRollback();
                return redirect()->to(base_url('pelanggan/pesanan?' . http_build_query(['lihat' => $kode])))
                    ->with('error', 'Hanya pesanan Tunai yang dapat dibatalkan melalui halaman pelanggan.');
            }

            if ($status !== 'diproses') {
                $db->transRollback();
                return redirect()->to(base_url('pelanggan/pesanan?' . http_build_query(['lihat' => $kode])))
                    ->with('error', 'Pesanan hanya dapat dibatalkan ketika masih berstatus Diproses. Pesanan yang sudah Siap Diambil tidak dapat dibatalkan dari halaman pelanggan.');
            }

            $db->table('pesanan')
                ->where('id_pesanan', $id)
                ->where('id_pelanggan', $idPelanggan)
                ->where('status_pesanan', $pesanan['status_pesanan'])
                ->update([
                    'status_pesanan' => 'Dibatalkan',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($db->transStatus() === false || $db->affectedRows() < 1) {
                throw new \RuntimeException('Status pesanan gagal diperbarui.');
            }

            $db->transCommit();

            return redirect()->to(base_url('pelanggan/pesanan?' . http_build_query(['lihat' => $kode])))
                ->with('success', 'Pesanan berhasil dibatalkan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Pembatalan pesanan pelanggan gagal. ID ' . $id . ': ' . $e->getMessage());

            $tujuan = $kode !== ''
                ? base_url('pelanggan/pesanan?' . http_build_query(['lihat' => $kode]))
                : base_url('pelanggan/pesanan');

            return redirect()->to($tujuan)
                ->with('error', 'Pesanan gagal dibatalkan. Silakan muat ulang halaman dan coba kembali.');
        }
    }

}