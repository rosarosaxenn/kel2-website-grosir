<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;

class PesananWhatsApp extends BaseController
{
    private const PER = 6;

    /** status => [label, warna] */
    public const STATUS = [
        'Menunggu Konfirmasi' => ['Konfirmasi Stok', 'kuning'],
        'Pemeriksaan Stok'    => ['Pemeriksaan Stok', 'kuning-muda'],
        'Diproses'            => ['Sedang Disiapkan', 'ungu'],
        'Siap Diambil'        => ['Siap Diambil (Toko)', 'hijau'],
        'Selesai'             => ['Selesai', 'pudar'],
        'Dibatalkan'          => ['Dibatalkan', 'merah'],
    ];

    /** status sekarang => [status berikut, label tombol] */
    private const ALUR = [
        'Menunggu Konfirmasi' => ['Pemeriksaan Stok', 'Periksa Stok'],
        'Pemeriksaan Stok'    => ['Diproses', 'Verifikasi Stok & Siapkan'],
        'Diproses'            => ['Siap Diambil', 'Tandai Siap Diambil'],
    ];

    private static function ya($v): bool
    {
        return in_array($v, [true, 't', '1', 1, 'true'], true);
    }

    private function kembali(int $id, string $kunci, string $pesan, string $tab = '')
    {
        $q = $id > 0 ? '?id=' . $id : '';
        return redirect()->to('karyawan/pesanan-whatsapp' . $q)->with($kunci, $pesan);
    }

    // ---------- Halaman ----------
    public function index()
    {
        helper('karyawan');
        $t = kry_toko_id();

        $q      = trim((string) $this->request->getGet('q'));
        $tgl    = (string) $this->request->getGet('tanggal');
        $tgl    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) ? $tgl : '';
        $status = (string) $this->request->getGet('status');
        $status = isset(self::STATUS[$status]) ? $status : '';
        $tab    = 'wa';
        $sumber = 'WhatsApp';
        $hal    = max(1, (int) $this->request->getGet('hal'));

        $where = ['ps.id_toko = ?', 'ps.sumber_pesanan = ?'];
        $bind  = [$t, 'WhatsApp'];
        if ($q !== '') {
            $where[] = '(ps.kode_pesanan ILIKE ? OR pl.nama_pelanggan ILIKE ? OR pl.no_hp ILIKE ?)';
            $like    = '%' . $q . '%';
            array_push($bind, $like, $like, $like);
        }
        if ($tgl !== '') {
            $where[] = 'ps.created_at::date = ?';
            $bind[]  = $tgl;
        }
        if ($status !== '') {
            $where[] = 'ps.status_pesanan = ?';
            $bind[]  = $status;
        }
        $w = implode(' AND ', $where);

        $total = (int) kry_scalar("SELECT COUNT(*) FROM pesanan ps JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan WHERE $w", $bind);
        $daftar = kry_rows(
            "SELECT ps.id_pesanan, ps.kode_pesanan, ps.sumber_pesanan, ps.status_pesanan, ps.status_pembayaran, ps.metode_pembayaran,
                    ps.total_pesanan, ps.created_at, pl.nama_pelanggan, pl.no_hp, pl.batas_utang,
                    (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_pesanan = ps.id_pesanan) AS jml_item,
                    (SELECT b.nama_barang FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang
                      WHERE d.id_pesanan = ps.id_pesanan ORDER BY d.id_detail_pesanan LIMIT 1) AS nama_pertama
             FROM pesanan ps JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
             WHERE $w ORDER BY ps.created_at DESC, ps.id_pesanan DESC LIMIT ? OFFSET ?",
            array_merge($bind, [self::PER, ($hal - 1) * self::PER])
        );

        $id     = (int) $this->request->getGet('id');
        if ($id === 0 && $daftar) {
            $id = (int) $daftar[0]['id_pesanan'];
        }
        $detail = $id ? $this->ambilDetail($id, $t) : null;

        $stat = kry_rows(
            "SELECT COUNT(*) FILTER (WHERE created_at::date = CURRENT_DATE AND status_pesanan <> 'Dibatalkan') AS jml,
                    COALESCE(SUM(total_pesanan) FILTER (WHERE created_at::date = CURRENT_DATE AND status_pesanan <> 'Dibatalkan'), 0) AS nilai,
                    COUNT(*) FILTER (WHERE status_pesanan IN ('Menunggu Konfirmasi','Pemeriksaan Stok')) AS periksa,
                    COUNT(*) FILTER (WHERE status_pesanan = 'Diproses') AS disiapkan,
                    COUNT(*) FILTER (WHERE status_pesanan = 'Siap Diambil') AS siap,
                    COUNT(*) FILTER (WHERE status_pesanan = 'Selesai' AND updated_at::date = CURRENT_DATE) AS selesai,
                    COUNT(*) FILTER (WHERE sumber_pesanan = 'Website' AND status_pesanan = 'Menunggu Konfirmasi') AS web_menunggu,
                    COUNT(*) FILTER (WHERE sumber_pesanan = 'WhatsApp' AND status_pesanan IN ('Menunggu Konfirmasi','Pemeriksaan Stok')) AS wa_masuk
             FROM pesanan WHERE id_toko = ? AND sumber_pesanan = 'WhatsApp'",
            [$t]
        )[0] ?? [];

        return view('karyawan/pesanan-whatsapp/index', [
            'title'     => 'Pesanan WhatsApp',
            'aktif'     => 'pesanan-whatsapp',
            'daftar'    => $daftar,
            'total'     => $total,
            'halaman'   => max(1, (int) ceil($total / self::PER)),
            'hal'       => $hal,
            'q'         => $q,
            'tgl'       => $tgl,
            'status'    => $status,
            'sumber'    => $sumber,
            'tab'       => $tab,
            'detail'    => $detail,
            'stat'      => $stat,
            'statusMap' => self::STATUS,
            'alur'      => self::ALUR,
            'barang'    => kry_rows(
                "SELECT b.id_barang, b.kode_barang, b.nama_barang, s.singkatan,
                        COALESCE(SUM(st.jumlah), 0) AS stok_total
                 FROM barang b
                 JOIN satuan s ON s.id_satuan = b.id_satuan
                 LEFT JOIN stok st ON st.id_barang = b.id_barang AND st.id_toko = ?
                 WHERE b.status_aktif = TRUE
                 GROUP BY b.id_barang, b.kode_barang, b.nama_barang, s.singkatan
                 ORDER BY b.nama_barang",
                [$t]
            ),
        ]);
    }

    private function ambilDetail(int $id, int $t): ?array
    {
        $p = kry_rows(
            'SELECT ps.*, pl.nama_pelanggan, pl.no_hp, pl.email, pl.batas_utang, u.nama_lengkap AS pemeriksa
             FROM pesanan ps
             JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
             LEFT JOIN pengguna u ON u.id_pengguna = ps.id_pengguna_konfirmasi
             WHERE ps.id_pesanan = ? AND ps.id_toko = ? AND ps.sumber_pesanan = \'WhatsApp\'',
            [$id, $t]
        )[0] ?? null;
        if (! $p) {
            return null;
        }
        $p['items'] = kry_rows(
            "SELECT d.id_detail_pesanan, d.jumlah, d.harga_satuan, d.subtotal, b.kode_barang, b.nama_barang, b.stok_minimum,
                    sa.nama_satuan, sa.singkatan,
                    COALESCE(st.jumlah, 0) AS rak, COALESCE(sg.jumlah, 0) AS gudang
             FROM detail_pesanan d
             JOIN barang b ON b.id_barang = d.id_barang
             JOIN satuan sa ON sa.id_satuan = b.id_satuan
             LEFT JOIN stok st ON st.id_barang = d.id_barang AND st.id_toko = ? AND st.lokasi = 'Toko'
             LEFT JOIN stok sg ON sg.id_barang = d.id_barang AND sg.id_toko = ? AND sg.lokasi = 'Gudang'
             WHERE d.id_pesanan = ? ORDER BY d.id_detail_pesanan",
            [$t, $t, $id]
        );
        $sub = 0;
        foreach ($p['items'] as &$i) {
            foreach (['jumlah', 'harga_satuan', 'subtotal', 'stok_minimum', 'rak', 'gudang'] as $k) {
                $i[$k] = (float) $i[$k];
            }
            $sub += $i['subtotal'];
        }
        unset($i);
        $p['subtotal'] = $sub;
        return $p;
    }

    // ---------- Naikkan status ----------
    public function status(int $id)
    {
        helper('karyawan');
        $db = db_connect();
        $t  = kry_toko_id();

        $p = $db->query(
            "SELECT ps.status_pesanan, ps.kode_pesanan, pl.nama_pelanggan, pl.email
             FROM pesanan ps
             JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
             WHERE ps.id_pesanan = ? AND ps.id_toko = ? AND ps.sumber_pesanan = 'WhatsApp'",
            [$id, $t]
        )->getRowArray();
        if (! $p || ! isset(self::ALUR[$p['status_pesanan']])) {
            return $this->kembali($id, 'error', 'Status pesanan tidak bisa diubah.');
        }
        $lama = $p['status_pesanan'];
        $baru = self::ALUR[$lama][0];

        if ($baru === 'Diproses') {
            $kurang = $db->query(
                'SELECT b.nama_barang FROM detail_pesanan d
                 JOIN barang b ON b.id_barang = d.id_barang
                 LEFT JOIN stok s ON s.id_barang = d.id_barang AND s.id_toko = ?
                 WHERE d.id_pesanan = ?
                 GROUP BY d.id_detail_pesanan, b.nama_barang, d.jumlah
                 HAVING COALESCE(SUM(s.jumlah), 0) < d.jumlah',
                [$t, $id]
            )->getResultArray();
            if ($kurang) {
                return $this->kembali($id, 'error', 'Stok ' . $kurang[0]['nama_barang'] . ' tidak cukup. Batalkan pesanan atau tunggu barang masuk.');
            }
        }

        $db->query(
            "UPDATE pesanan SET status_pesanan = ?, updated_at = CURRENT_TIMESTAMP,
                    id_pengguna_konfirmasi = COALESCE(id_pengguna_konfirmasi, ?),
                    waktu_konfirmasi = COALESCE(waktu_konfirmasi, CURRENT_TIMESTAMP)
             WHERE id_pesanan = ? AND id_toko = ? AND sumber_pesanan = 'WhatsApp' AND status_pesanan = ?",
            [$baru, (int) session('id_pengguna'), $id, $t, $lama]
        );

        if ($db->affectedRows() < 1) {
            return $this->kembali($id, 'error', 'Status pesanan tidak berubah. Muat ulang halaman dan periksa status terbaru.');
        }

        // Notifikasi hanya dikirim ke email pelanggan, bukan email akun karyawan.
        if ($baru === 'Siap Diambil') {
            $this->kirimEmailPesananSiapDiambil($id);
        }

        return $this->kembali($id, 'sukses', 'Status pesanan diperbarui menjadi ' . self::STATUS[$baru][0] . '.');
    }

    // ---------- Batalkan ----------
    public function batal(int $id)
    {
        helper('karyawan');
        $db     = db_connect();
        $alasan = mb_substr(trim((string) $this->request->getPost('alasan')), 0, 255) ?: 'Dibatalkan oleh karyawan';

        $db->query(
            "UPDATE pesanan SET status_pesanan = 'Dibatalkan', alasan_pembatalan = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id_pesanan = ? AND id_toko = ? AND sumber_pesanan = 'WhatsApp' AND status_pesanan NOT IN ('Selesai','Dibatalkan')",
            [$alasan, $id, kry_toko_id()]
        );
        if ($db->affectedRows() < 1) {
            return $this->kembali($id, 'error', 'Pesanan ini tidak bisa dibatalkan.');
        }
        return $this->kembali($id, 'sukses', 'Pesanan dibatalkan.');
    }

    // ---------- Selesai: serah terima + buat penjualan ----------
    public function selesai(int $id)
    {
        helper('karyawan');
        $db     = db_connect();
        $t      = kry_toko_id();
        $idUser = (int) session('id_pengguna');

        $metode = (string) $this->request->getPost('metode');
        if (! in_array($metode, ['Tunai', 'QRIS'], true)) {
            return $this->kembali($id, 'error', 'Pilih metode pembayaran di kasir.');
        }

        try {
            $db->transBegin();
            $db->query('SELECT pg_advisory_xact_lock(?)', [740101]);

            $p = $db->query("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_toko = ? AND sumber_pesanan = 'WhatsApp' FOR UPDATE", [$id, $t])->getRowArray();
            if (! $p || $p['status_pesanan'] !== 'Siap Diambil') {
                throw new \DomainException('Pesanan harus berstatus Siap Diambil sebelum diselesaikan.');
            }
            $items = $db->query(
                'SELECT d.id_barang, d.jumlah, d.harga_satuan, d.subtotal, b.nama_barang, b.harga_beli
                 FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang
                 WHERE d.id_pesanan = ? ORDER BY d.id_detail_pesanan',
                [$id]
            )->getResultArray();
            if (! $items) {
                throw new \DomainException('Pesanan tidak punya barang.');
            }

            $ids = array_map(static fn($r) => (int) $r['id_barang'], $items);
            sort($ids);
            $rak = [];
            foreach ($db->query(
                "SELECT id_barang, jumlah FROM stok WHERE id_toko = ? AND lokasi = 'Toko' AND id_barang IN ? ORDER BY id_barang FOR UPDATE",
                [$t, $ids]
            )->getResultArray() as $r) {
                $rak[(int) $r['id_barang']] = (float) $r['jumlah'];
            }

            $total = 0;
            foreach ($items as $i) {
                $sisa = $rak[(int) $i['id_barang']] ?? 0;
                if ((float) $i['jumlah'] > $sisa) {
                    throw new \DomainException('Stok rak ' . $i['nama_barang'] . ' kurang (tersisa '
                        . rtrim(rtrim(number_format($sisa, 3, ',', '.'), '0'), ',') . '). Pindahkan dari gudang lewat menu Persediaan dulu.');
                }
                $total += (float) $i['subtotal'];
            }

            $prefix = 'TRX-' . date('ymd') . '-';
            $urut   = (int) $db->query('SELECT COUNT(*) AS n FROM penjualan WHERE no_nota LIKE ?', [$prefix . '%'])->getRowArray()['n'] + 1;
            $noNota = $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);

            $db->table('penjualan')->insert([
                'no_nota' => $noNota, 'id_toko' => $t, 'id_pelanggan' => (int) $p['id_pelanggan'], 'id_pesanan' => $id,
                'sumber_penjualan' => $p['sumber_pesanan'], 'subtotal' => $total, 'pembulatan' => 0, 'total_belanja' => $total,
                'metode_pembayaran' => $metode === 'QRIS' ? 'QRIS Statis' : 'Tunai',
                'jumlah_bayar' => $total, 'kembalian' => 0, 'status_penjualan' => 'Selesai', 'id_pengguna' => $idUser,
                'catatan' => 'Pesanan ' . $p['kode_pesanan'],
            ]);
            $idJual = (int) $db->query('SELECT id_penjualan FROM penjualan WHERE no_nota = ?', [$noNota])->getRowArray()['id_penjualan'];

            foreach ($items as $i) {
                $db->table('detail_penjualan')->insert([
                    'id_penjualan' => $idJual, 'id_barang' => (int) $i['id_barang'], 'jumlah' => (float) $i['jumlah'],
                    'harga_satuan' => (float) $i['harga_satuan'], 'harga_beli_saat_transaksi' => (float) $i['harga_beli'],
                    'subtotal' => (float) $i['subtotal'],
                ]);
                $db->query(
                    "UPDATE stok SET jumlah = jumlah - ?, updated_at = CURRENT_TIMESTAMP WHERE id_toko = ? AND id_barang = ? AND lokasi = 'Toko'",
                    [(float) $i['jumlah'], $t, (int) $i['id_barang']]
                );
                $db->table('mutasi_stok')->insert([
                    'id_toko' => $t, 'id_barang' => (int) $i['id_barang'], 'lokasi' => 'Toko', 'jenis_mutasi' => 'Penjualan',
                    'jumlah' => (float) $i['jumlah'], 'tipe_referensi' => 'penjualan', 'id_referensi' => $idJual,
                    'id_pengguna' => $idUser, 'keterangan' => 'Nota ' . $noNota . ' (pesanan ' . $p['kode_pesanan'] . ')',
                ]);
            }

            $db->query(
                "UPDATE pesanan SET status_pesanan = 'Selesai', status_pembayaran = 'Lunas', metode_pembayaran = ?, total_pesanan = ?, updated_at = CURRENT_TIMESTAMP WHERE id_pesanan = ? AND sumber_pesanan = 'WhatsApp'",
                [$metode, $total, $id]
            );
            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser, 'aksi' => 'Selesai Pesanan', 'nama_tabel' => 'pesanan', 'id_rekaman' => $id,
                'keterangan' => $p['kode_pesanan'] . ' menjadi nota ' . $noNota . ' (' . $metode . ')',
                'ip_address' => $this->request->getIPAddress(),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }
            $db->transCommit();
        } catch (\DomainException $e) {
            $db->transRollback();
            return $this->kembali($id, 'error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'selesai pesanan: ' . $e->getMessage());
            return $this->kembali($id, 'error', 'Pesanan gagal diselesaikan. Stok tidak berubah, silakan coba lagi.');
        }

        return redirect()->to('karyawan/penjualan/nota/' . $idJual)->with('sukses', 'Pesanan selesai. Nota ' . $noNota . ' dibuat.');
    }

    // ---------- Catat pesanan WhatsApp (manual) ----------
    public function catatWa()
    {
        helper('karyawan');
        $db     = db_connect();
        $t      = kry_toko_id();
        $idUser = (int) session('id_pengguna');

        $nama = mb_substr(trim((string) $this->request->getPost('nama_pelanggan')), 0, 100);
        $hp   = preg_replace('/\D/', '', (string) $this->request->getPost('no_wa'));
        if (str_starts_with($hp, '62')) {
            $hp = '0' . substr($hp, 2);
        }
        $catatan = mb_substr(trim((string) $this->request->getPost('catatan')), 0, 255);
        $email = mb_strtolower(trim((string) $this->request->getPost('email_pelanggan')));

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('karyawan/pesanan-whatsapp')->withInput()->with('error', 'Format email pelanggan tidak valid.');
        }

        $baris = [];
        $qtys  = (array) $this->request->getPost('qty');
        foreach ((array) $this->request->getPost('barang_id') as $i => $bid) {
            $b = (int) $bid;
            $q = round((float) str_replace(',', '.', (string) ($qtys[$i] ?? 0)), 3);
            if ($b > 0 && $q > 0) {
                $baris[$b] = round(($baris[$b] ?? 0) + $q, 3);
            }
        }

        try {
            if (mb_strlen($nama) < 3) {
                throw new \DomainException('Nama pelanggan minimal 3 huruf.');
            }
            if (strlen($hp) < 9 || strlen($hp) > 15) {
                throw new \DomainException('Nomor WhatsApp tidak valid.');
            }
            if (! $baris) {
                throw new \DomainException('Pilih minimal satu barang dan isi jumlahnya.');
            }

            $db->transBegin();
            $db->query('SELECT pg_advisory_xact_lock(?)', [740104]);

            $info = [];
            foreach ($db->query(
                'SELECT b.id_barang, b.nama_barang, b.harga_jual, sa.bisa_desimal,
                        COALESCE((SELECT SUM(st.jumlah)
                                  FROM stok st
                                  WHERE st.id_barang = b.id_barang AND st.id_toko = ?), 0) AS stok_total
                 FROM barang b
                 JOIN satuan sa ON sa.id_satuan = b.id_satuan
                 WHERE b.status_aktif = TRUE AND b.id_barang IN ?',
                [$t, array_keys($baris)]
            )->getResultArray() as $r) {
                $info[(int) $r['id_barang']] = $r;
            }
            $total = 0;
            foreach ($baris as $b => $q) {
                if (! isset($info[$b])) {
                    throw new \DomainException('Ada barang yang sudah nonaktif.');
                }
                if ((float) $info[$b]['stok_total'] <= 0) {
                    throw new \DomainException('Stok ' . $info[$b]['nama_barang'] . ' sudah habis. Hapus produk tersebut dari pesanan.');
                }
                if (! self::ya($info[$b]['bisa_desimal']) && floor($q) != $q) {
                    throw new \DomainException($info[$b]['nama_barang'] . ' tidak boleh berisi angka desimal.');
                }
                $total += round($q * (float) $info[$b]['harga_jual']);
            }

            $pl = $db->query('SELECT id_pelanggan FROM pelanggan WHERE no_hp = ?', [$hp])->getRowArray();
            if ($pl) {
                $idPel = (int) $pl['id_pelanggan'];
                if ($email !== '') {
                    $db->table('pelanggan')->where('id_pelanggan', $idPel)->update(['email' => $email]);
                }
            } else {
                $n    = (int) $db->query('SELECT COALESCE(MAX(id_pelanggan),0) + 1 AS n FROM pelanggan')->getRowArray()['n'];
                $kode = 'PLG' . str_pad((string) $n, 3, '0', STR_PAD_LEFT);
                while ($db->query('SELECT 1 FROM pelanggan WHERE kode_pelanggan = ?', [$kode])->getRowArray()) {
                    $n++;
                    $kode = 'PLG' . str_pad((string) $n, 3, '0', STR_PAD_LEFT);
                }
                $db->table('pelanggan')->insert([
                    'kode_pelanggan' => $kode,
                    'nama_pelanggan' => $nama,
                    'no_hp' => $hp,
                    'email' => $email !== '' ? $email : null,
                    'batas_utang' => 0,
                ]);
                $idPel = (int) $db->query('SELECT id_pelanggan FROM pelanggan WHERE kode_pelanggan = ?', [$kode])->getRowArray()['id_pelanggan'];
            }

            $n    = (int) $db->query('SELECT COALESCE(MAX(id_pesanan),0) + 1 AS n FROM pesanan')->getRowArray()['n'];
            $kode = 'ORD-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            while ($db->query('SELECT 1 FROM pesanan WHERE kode_pesanan = ?', [$kode])->getRowArray()) {
                $n++;
                $kode = 'ORD-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            }
            $db->table('pesanan')->insert([
                'kode_pesanan' => $kode, 'id_toko' => $t, 'id_pelanggan' => $idPel, 'sumber_pesanan' => 'WhatsApp',
                'status_pesanan' => 'Menunggu Konfirmasi', 'metode_pembayaran' => 'Tunai', 'status_pembayaran' => 'Belum Dibayar',
                'total_pesanan' => $total, 'catatan_pelanggan' => $catatan !== '' ? $catatan : null,
            ]);
            $idPesanan = (int) $db->query('SELECT id_pesanan FROM pesanan WHERE kode_pesanan = ?', [$kode])->getRowArray()['id_pesanan'];

            foreach ($baris as $b => $q) {
                $db->table('detail_pesanan')->insert([
                    'id_pesanan' => $idPesanan, 'id_barang' => $b, 'jumlah' => $q,
                    'harga_satuan' => (float) $info[$b]['harga_jual'], 'subtotal' => round($q * (float) $info[$b]['harga_jual']),
                ]);
            }
            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser, 'aksi' => 'Catat Pesanan WA', 'nama_tabel' => 'pesanan', 'id_rekaman' => $idPesanan,
                'keterangan' => $kode . ' dari ' . $nama . ' Rp' . number_format($total, 0, ',', '.'),
                'ip_address' => $this->request->getIPAddress(),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }
            $db->transCommit();
        } catch (\DomainException $e) {
            $db->transRollback();
            return redirect()->to('karyawan/pesanan-whatsapp')->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'catat pesanan wa: ' . $e->getMessage());
            return redirect()->to('karyawan/pesanan-whatsapp')->withInput()->with('error', 'Pesanan gagal disimpan. Silakan coba lagi.');
        }

        return $this->kembali($idPesanan, 'sukses', 'Pesanan WhatsApp ' . $kode . ' dicatat.');
    }




    /** Kirim email rincian pesanan saat status berhasil menjadi Siap Diambil. */
    private function kirimEmailPesananSiapDiambil(int $idPesanan): bool
    {
        try {
            $db = db_connect();
            $pesanan = $db->query(
                'SELECT ps.id_pesanan, ps.kode_pesanan, ps.tanggal_pesanan, ps.sumber_pesanan,
                        ps.metode_pembayaran, ps.status_pembayaran, ps.total_pesanan,
                        pl.nama_pelanggan, pl.email
                 FROM pesanan ps
                 JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
                 WHERE ps.id_pesanan = ?',
                [$idPesanan]
            )->getRowArray();

            if (! $pesanan) {
                log_message('error', 'Email Siap Diambil gagal: pesanan tidak ditemukan. ID: ' . $idPesanan);
                return false;
            }

            $emailTujuan = trim((string) ($pesanan['email'] ?? ''));
            if ($emailTujuan === '' || ! filter_var($emailTujuan, FILTER_VALIDATE_EMAIL)) {
                log_message('notice', 'Email Siap Diambil dilewati karena email pelanggan kosong atau tidak valid. ID: ' . $idPesanan);
                return false;
            }

            $items = $db->query(
                'SELECT b.nama_barang, d.jumlah, d.harga_satuan, d.subtotal, sa.singkatan
                 FROM detail_pesanan d
                 JOIN barang b ON b.id_barang = d.id_barang
                 LEFT JOIN satuan sa ON sa.id_satuan = b.id_satuan
                 WHERE d.id_pesanan = ? ORDER BY d.id_detail_pesanan',
                [$idPesanan]
            )->getResultArray();

            if (! $items) {
                log_message('error', 'Email Siap Diambil gagal: detail pesanan kosong. ID: ' . $idPesanan);
                return false;
            }

            $rupiah = static fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
            $esc = static fn($nilai) => htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
            $barisProduk = '';
            foreach ($items as $item) {
                $jumlah = (float) $item['jumlah'];
                $jumlahTampil = rtrim(rtrim(number_format($jumlah, 2, ',', '.'), '0'), ',');
                $satuan = trim((string) ($item['singkatan'] ?? ''));
                $barisProduk .= '<tr>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb">' . $esc($item['nama_barang']) . '</td>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb;text-align:center">' . $jumlahTampil . ($satuan !== '' ? ' ' . $esc($satuan) : '') . '</td>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb;text-align:right">' . $rupiah($item['harga_satuan']) . '</td>' .
                    '<td style="padding:10px;border-bottom:1px solid #e5e7eb;text-align:right">' . $rupiah($item['subtotal']) . '</td>' .
                    '</tr>';
            }

            $tanggal = ! empty($pesanan['tanggal_pesanan'])
                ? date('d-m-Y H:i', strtotime($pesanan['tanggal_pesanan']))
                : '-';
            $nama = $esc($pesanan['nama_pelanggan'] ?? 'Pelanggan');
            $kode = $esc($pesanan['kode_pesanan'] ?? '');
            $metode = $esc($pesanan['metode_pembayaran'] ?? '-');
            $statusBayar = $esc($pesanan['status_pembayaran'] ?? 'Belum Dibayar');
            $sumber = $esc($pesanan['sumber_pesanan'] ?? '-');
            $total = $rupiah($pesanan['total_pesanan'] ?? 0);

            $mailer = service('email');
            $mailer->clear(true);
            $mailer->setTo($emailTujuan);
            $mailer->setSubject('Pesanan ' . (string) $pesanan['kode_pesanan'] . ' Siap Diambil');
            $mailer->setMessage(
                '<!doctype html><html lang="id"><head><meta charset="UTF-8"></head>' .
                '<body style="margin:0;padding:20px;background:#f5f7f6;font-family:Arial,sans-serif;color:#263238;line-height:1.6">' .
                '<div style="max-width:720px;margin:0 auto;padding:24px;background:#fff;border:1px solid #e5e7eb;border-radius:12px">' .
                '<h2 style="margin-top:0;color:#315b45">Pesanan Anda Siap Diambil</h2>' .
                '<p>Halo <strong>' . $nama . '</strong>,</p>' .
                '<p>Pesanan Anda di <strong>Grosir Bu Dewi</strong> telah selesai disiapkan dan sudah dapat diambil di toko.</p>' .
                '<h3>Informasi Pesanan</h3>' .
                '<table style="width:100%;border-collapse:collapse">' .
                '<tr><td style="padding:6px 0">Kode Pesanan</td><td style="padding:6px 0"><strong>' . $kode . '</strong></td></tr>' .
                '<tr><td style="padding:6px 0">Tanggal Pesanan</td><td style="padding:6px 0">' . $esc($tanggal) . '</td></tr>' .
                '<tr><td style="padding:6px 0">Sumber Pesanan</td><td style="padding:6px 0">' . $sumber . '</td></tr>' .
                '<tr><td style="padding:6px 0">Status</td><td style="padding:6px 0"><strong style="color:#16803c">Siap Diambil</strong></td></tr>' .
                '</table>' .
                '<h3>Rincian Produk</h3>' .
                '<table style="width:100%;border-collapse:collapse;font-size:13px">' .
                '<thead><tr style="background:#f0f4f1"><th style="padding:10px;text-align:left">Nama Produk</th><th style="padding:10px">Jumlah</th><th style="padding:10px;text-align:right">Harga Satuan</th><th style="padding:10px;text-align:right">Subtotal</th></tr></thead>' .
                '<tbody>' . $barisProduk . '</tbody></table>' .
                '<div style="margin-top:16px;padding:14px;background:#f7faf8;border-radius:8px">' .
                '<p style="margin:4px 0">Total Pesanan: <strong style="font-size:18px;color:#315b45">' . $total . '</strong></p>' .
                '<p style="margin:4px 0">Metode Pembayaran: ' . $metode . '</p>' .
                '<p style="margin:4px 0">Status Pembayaran: ' . $statusBayar . '</p>' .
                '</div>' .
                '<h3>Informasi Pengambilan</h3>' .
                '<p>Silakan datang ke toko Grosir Bu Dewi dan tunjukkan kode pesanan <strong>' . $kode . '</strong> kepada petugas kasir.</p>' .
                '<p>Jika terdapat ketidaksesuaian pada rincian pesanan, silakan hubungi pihak Grosir Bu Dewi.</p>' .
                '<p>Terima kasih telah berbelanja di Grosir Bu Dewi.</p>' .
                '</div></body></html>'
            );

            if (! $mailer->send(false)) {
                log_message('error', 'Email rincian pesanan Siap Diambil gagal dikirim. ID: ' . $idPesanan . '. ' . $mailer->printDebugger(['headers']));
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Pengiriman email rincian pesanan Siap Diambil gagal. ID: ' . $idPesanan . '. ' . $e->getMessage());
            return false;
        }
    }

}