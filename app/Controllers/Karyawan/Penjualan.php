<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;

class Penjualan extends BaseController
{
    private static function ya($v): bool
    {
        return in_array($v, [true, 't', '1', 1, 'true'], true);
    }

    /**
     * Mencocokkan nama barang dengan file gambar yang tersedia.
     * Mendukung seluruh subfolder di assets/images/produk.
     */
    private function cariGambarProduk(
        string $namaBarang,
        ?string $gambarDatabase = null
    ): string {
        // Folder foto upload baru.
        $folderUpload = FCPATH . 'uploads/produk/';

        // Folder foto produk lama.
        $folder = FCPATH . 'assets/images/produk/';

        // Normalisasi nama untuk pencocokan.
        $normalisasi = static function ($teks): string {
            $teks = strtolower(trim((string) $teks));
            return preg_replace('/[^a-z0-9]/', '', $teks);
        };

        // Periksa gambar yang tersimpan di database terlebih dahulu.
        if (!empty($gambarDatabase)) {
            $path = str_replace('\\', '/', trim($gambarDatabase));

            // Jika database menyimpan path uploads/produk/nama_file.
            $penandaUpload = 'uploads/produk/';
            $posisiUpload = stripos($path, $penandaUpload);

            if ($posisiUpload !== false) {
                $pathUpload = substr($path, $posisiUpload + strlen($penandaUpload));
                $pathUpload = ltrim($pathUpload, '/');
                $fileUpload = $folderUpload . basename($pathUpload);

                if (is_file($fileUpload)) {
                    return 'uploads/produk/' . basename($pathUpload);
                }
            }

            // Jika database hanya menyimpan nama file hasil upload.
            $namaFileUpload = basename($path);
            if (
                $namaFileUpload !== '' &&
                is_file($folderUpload . $namaFileUpload)
            ) {
                return 'uploads/produk/' . $namaFileUpload;
            }

            // Pertahankan pemeriksaan gambar lama di assets/images/produk.
            $penanda = 'assets/images/produk/';
            $posisi = stripos($path, $penanda);

            if ($posisi !== false) {
                $path = substr($path, $posisi + strlen($penanda));
            }

            $path = ltrim($path, '/');

            if (str_starts_with(strtolower($path), 'produk/')) {
                $path = substr($path, 7);
            }

            $file = $folder . $path;

            if (is_file($file)) {
                return str_replace('\\', '/', $path);
            }

            // Periksa berdasarkan nama file saja pada folder lama.
            $namaFile = basename($path);
            $file = $folder . 'part 2/' . $namaFile;

            if (is_file($file)) {
                return 'part 2/' . $namaFile;
            }
        }

        // Jika database kosong atau file tidak ditemukan,
        // cocokkan nama barang dengan file di folder upload.
        $namaBarangNormal = $normalisasi($namaBarang);

        if ($namaBarangNormal === '') {
            return '';
        }

        $ekstensiDiizinkan = [
            'jpg',
            'jpeg',
            'png',
            'webp',
            'gif'
        ];

        // Cari dahulu pada folder upload baru.
        if (is_dir($folderUpload)) {
            $iteratorUpload = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(
                    $folderUpload,
                    \FilesystemIterator::SKIP_DOTS
                )
            );

            foreach ($iteratorUpload as $fileInfo) {
                if (!$fileInfo->isFile()) {
                    continue;
                }

                $ekstensi = strtolower($fileInfo->getExtension());

                if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
                    continue;
                }

                $namaFile = pathinfo(
                    $fileInfo->getFilename(),
                    PATHINFO_FILENAME
                );

                $namaFileNormal = $normalisasi($namaFile);

                if ($namaBarangNormal === $namaFileNormal) {
                    return 'uploads/produk/' . $fileInfo->getFilename();
                }
            }
        }

        // Pertahankan pencarian nama barang pada seluruh subfolder foto lama.
        if (!is_dir($folder)) {
            return '';
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $folder,
                \FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }

            $ekstensi = strtolower($fileInfo->getExtension());

            if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
                continue;
            }

            $namaFile = pathinfo(
                $fileInfo->getFilename(),
                PATHINFO_FILENAME
            );

            $namaFileNormal = $normalisasi($namaFile);

            if ($namaBarangNormal === $namaFileNormal) {
                $pathRelatif = str_replace(
                    '\\',
                    '/',
                    substr($fileInfo->getPathname(), strlen($folder))
                );

                return $pathRelatif;
            }
        }

        return '';
    }

    private function izinUtang(): bool
    {
        $r = db_connect()->table('pengguna')
            ->select('izin_catat_utang')
            ->where('id_pengguna', (int) session('id_pengguna'))
            ->get()
            ->getRowArray();

        return self::ya($r['izin_catat_utang'] ?? false);
    }

    /** Batas, terpakai, dan sisa plafon utang seorang pelanggan. */
    private function plafon(int $idPelanggan): array
    {
        $r = db_connect()->query(
            'SELECT p.batas_utang,
                    COALESCE(
                        (
                            SELECT SUM(u.sisa_utang)
                            FROM utang u
                            WHERE u.id_pelanggan = p.id_pelanggan
                            AND u.sisa_utang > 0
                        ), 0
                    ) AS terpakai
             FROM pelanggan p
             WHERE p.id_pelanggan = ?',
            [$idPelanggan]
        )->getRowArray();

        $batas = (float) ($r['batas_utang'] ?? 0);
        $pakai = (float) ($r['terpakai'] ?? 0);

        return [
            'batas' => $batas,
            'terpakai' => $pakai,
            'tersedia' => max(0, $batas - $pakai)
        ];
    }

    // ---------- Halaman kasir ----------
    public function index()
    {
        helper('karyawan');

        $t = kry_toko_id();

        $barang = kry_rows(
            "SELECT
                b.id_barang,
                b.kode_barang,
                b.nama_barang,
                b.harga_jual,
                b.stok_minimum,
                b.gambar,
                k.id_kategori,
                k.nama_kategori,
                s.nama_satuan,
                s.singkatan,
                s.bisa_desimal,
                COALESCE(st.jumlah, 0) AS stok
             FROM barang b
             JOIN kategori k
                ON k.id_kategori = b.id_kategori
             JOIN satuan s
                ON s.id_satuan = b.id_satuan
             LEFT JOIN stok st
                ON st.id_barang = b.id_barang
                AND st.id_toko = $t
                AND st.lokasi = 'Toko'
             WHERE b.status_aktif = TRUE
             ORDER BY b.nama_barang"
        );

        foreach ($barang as &$b) {
            $b['id_barang'] = (int) $b['id_barang'];
            $b['id_kategori'] = (int) $b['id_kategori'];
            $b['harga_jual'] = (float) $b['harga_jual'];
            $b['stok'] = (float) $b['stok'];
            $b['stok_minimum'] = (float) $b['stok_minimum'];
            $b['bisa_desimal'] = self::ya($b['bisa_desimal']);

            // Cari gambar otomatis jika kolom gambar kosong.
            $b['gambar'] = $this->cariGambarProduk(
                $b['nama_barang'],
                $b['gambar'] ?? null
            );
        }

        unset($b);

        $kategori = kry_rows(
            'SELECT
                k.id_kategori,
                k.nama_kategori,
                COUNT(b.id_barang) AS jumlah
             FROM kategori k
             JOIN barang b
                ON b.id_kategori = k.id_kategori
                AND b.status_aktif = TRUE
             GROUP BY k.id_kategori, k.nama_kategori
             ORDER BY k.nama_kategori'
        );

        return view('karyawan/penjualan/index', [
            'title' => 'Penjualan',
            'aktif' => 'penjualan',
            'barang' => $barang,
            'kategori' => $kategori,
            'izinUtang' => $this->izinUtang(),
        ]);
    }

    // ---------- Cari pelanggan member (JSON) ----------
    public function pelanggan()
    {
        $q = trim((string) $this->request->getGet('q'));

        $b = db_connect()->table('pelanggan')
            ->select('id_pelanggan, kode_pelanggan, nama_pelanggan, no_hp, alamat, email, pref_email, pref_wa')
            ->where('status_aktif', true);

        if ($q !== '') {
            $b->groupStart()
                ->like('nama_pelanggan', $q, 'both', null, true)
                ->orLike('kode_pelanggan', $q, 'both', null, true)
                ->orLike('no_hp', $q)
                ->groupEnd();
        }

        $rows = $b->orderBy('nama_pelanggan')
            ->limit(8)
            ->get()
            ->getResultArray();

        foreach ($rows as &$r) {
            $r['id_pelanggan'] = (int) $r['id_pelanggan'];
            $r += $this->plafon($r['id_pelanggan']);
        }

        unset($r);

        return $this->response->setJSON([
            'data' => $rows
        ]);
    }

    // ---------- Simpan transaksi (JSON) ----------
    public function simpan()
    {
        helper('karyawan');

        try {
            $in = $this->request->getJSON(true) ?? [];
        } catch (\Throwable $e) {
            $in = [];
        }

        $db = db_connect();
        $t = kry_toko_id();
        $idUser = (int) session('id_pengguna');
        $reminderSegeraId = null;
        $emailTujuan = '';
        $namaPelangganUtang = '';
        $statusEmailUtang = 'tidak_berlaku';

        try {
            $metode = (string) ($in['metode'] ?? '');

            if (!in_array($metode, ['Tunai', 'QRIS', 'Utang'], true)) {
                throw new \DomainException(
                    'Metode pembayaran belum dipilih.'
                );
            }

            if ($metode === 'Utang' && !$this->izinUtang()) {
                throw new \DomainException(
                    'Akun kamu tidak punya izin mencatat utang.'
                );
            }

            // Gabungkan item yang sama.
            $baris = [];

            foreach ((array) ($in['items'] ?? []) as $it) {
                $id = (int) ($it['id_barang'] ?? 0);
                $jml = round((float) ($it['jumlah'] ?? 0), 3);

                if ($id > 0 && $jml > 0) {
                    $baris[$id] = round(
                        ($baris[$id] ?? 0) + $jml,
                        3
                    );
                }
            }

            if (!$baris) {
                throw new \DomainException(
                    'Keranjang masih kosong.'
                );
            }

            $idPelanggan = (int) ($in['id_pelanggan'] ?? 0) ?: null;

            $db->transBegin();

            // Transaksi diproses bergantian supaya nomor nota tidak kembar.
            $db->query(
                'SELECT pg_advisory_xact_lock(?)',
                [740101]
            );

            $ids = array_keys($baris);
            sort($ids);

            // Harga dan satuan selalu dibaca ulang dari database.
            $info = [];

            foreach (
                $db->query(
                    'SELECT
                    b.id_barang,
                    b.nama_barang,
                    b.harga_jual,
                    b.harga_beli,
                    s.bisa_desimal,
                    s.singkatan
                 FROM barang b
                 JOIN satuan s
                    ON s.id_satuan = b.id_satuan
                 WHERE b.status_aktif = TRUE
                 AND b.id_barang IN ?',
                    [$ids]
                )->getResultArray() as $r
            ) {
                $info[(int) $r['id_barang']] = $r;
            }

            // Kunci baris stok toko selama transaksi berjalan.
            $stok = [];

            foreach (
                $db->query(
                    "SELECT id_barang, jumlah
                 FROM stok
                 WHERE id_toko = ?
                 AND lokasi = 'Toko'
                 AND id_barang IN ?
                 ORDER BY id_barang
                 FOR UPDATE",
                    [$t, $ids]
                )->getResultArray() as $r
            ) {
                $stok[(int) $r['id_barang']] = (float) $r['jumlah'];
            }

            $total = 0;
            $detail = [];

            foreach ($baris as $id => $jml) {
                if (!isset($info[$id])) {
                    throw new \DomainException(
                        'Ada barang di keranjang yang sudah nonaktif. Muat ulang halaman.'
                    );
                }

                $b = $info[$id];

                if (!self::ya($b['bisa_desimal']) && floor($jml) != $jml) {
                    throw new \DomainException(
                        $b['nama_barang'] . ' tidak boleh berisi angka desimal.'
                    );
                }

                $sisa = $stok[$id] ?? 0;

                if ($jml > $sisa) {
                    throw new \DomainException(
                        'Stok rak ' . $b['nama_barang'] .
                            ' tidak cukup (tersisa ' .
                            rtrim(
                                rtrim(number_format($sisa, 3, ',', '.'), '0'),
                                ','
                            ) . ' ' . $b['singkatan'] . ').'
                    );
                }

                $sub = round($jml * (float) $b['harga_jual']);
                $total += $sub;

                $detail[] = [
                    'id_barang' => $id,
                    'jumlah' => $jml,
                    'harga_satuan' => (float) $b['harga_jual'],
                    'harga_beli_saat_transaksi' => (float) $b['harga_beli'],
                    'subtotal' => $sub,
                ];
            }

            if ($idPelanggan) {
                $pl = $db->table('pelanggan')
                    ->where([
                        'id_pelanggan' => $idPelanggan,
                        'status_aktif' => true
                    ])
                    ->get()
                    ->getRowArray();

                if (!$pl) {
                    throw new \DomainException(
                        'Pelanggan tidak ditemukan atau sudah nonaktif.'
                    );
                }
            }

            $bayar = 0.0;
            $kembali = 0.0;
            $tempo = null;

            if ($metode === 'Tunai') {
                $bayar = round((float) ($in['jumlah_bayar'] ?? 0));

                if ($bayar < $total) {
                    throw new \DomainException(
                        'Uang diterima kurang Rp' .
                            number_format($total - $bayar, 0, ',', '.') . '.'
                    );
                }

                $kembali = $bayar - $total;
            } elseif ($metode === 'QRIS') {
                $bayar = $total;
            } else {
                if (!$idPelanggan) {
                    throw new \DomainException(
                        'Pilih pelanggan member untuk transaksi utang.'
                    );
                }

                $p = $this->plafon($idPelanggan);

                if ($total > $p['tersedia']) {
                    throw new \DomainException(
                        'Melebihi batas utang. Sisa plafon pelanggan Rp' .
                            number_format($p['tersedia'], 0, ',', '.') . '.'
                    );
                }

                $tempo = (string) ($in['jatuh_tempo'] ?? '');

                if (
                    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tempo) ||
                    $tempo < date('Y-m-d')
                ) {
                    throw new \DomainException(
                        'Tanggal jatuh tempo tidak valid.'
                    );
                }
            }

            // Nomor nota: TRX-yymmdd-001.
            $prefix = 'TRX-' . date('ymd') . '-';

            $urut = (int) $db->query(
                'SELECT COUNT(*) AS n
                 FROM penjualan
                 WHERE no_nota LIKE ?',
                [$prefix . '%']
            )->getRowArray()['n'] + 1;

            $noNota = $prefix . str_pad(
                (string) $urut,
                3,
                '0',
                STR_PAD_LEFT
            );

            $db->table('penjualan')->insert([
                'no_nota' => $noNota,
                'id_toko' => $t,
                'id_pelanggan' => $idPelanggan,
                'sumber_penjualan' => 'Langsung',
                'subtotal' => $total,
                'pembulatan' => 0,
                'total_belanja' => $total,
                'metode_pembayaran' => $metode,
                'jumlah_bayar' => $bayar,
                'kembalian' => $kembali,
                'status_penjualan' => 'Selesai',
                'id_pengguna' => $idUser,
            ]);

            $idJual = (int) $db->query(
                'SELECT id_penjualan
                 FROM penjualan
                 WHERE no_nota = ?',
                [$noNota]
            )->getRowArray()['id_penjualan'];

            foreach ($detail as $d) {
                $db->table('detail_penjualan')->insert(
                    $d + ['id_penjualan' => $idJual]
                );

                $db->query(
                    "UPDATE stok
                     SET jumlah = jumlah - ?,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE id_toko = ?
                     AND id_barang = ?
                     AND lokasi = 'Toko'",
                    [$d['jumlah'], $t, $d['id_barang']]
                );

                $db->table('mutasi_stok')->insert([
                    'id_toko' => $t,
                    'id_barang' => $d['id_barang'],
                    'lokasi' => 'Toko',
                    'jenis_mutasi' => 'Penjualan',
                    'jumlah' => $d['jumlah'],
                    'tipe_referensi' => 'penjualan',
                    'id_referensi' => $idJual,
                    'id_pengguna' => $idUser,
                    'keterangan' => 'Nota ' . $noNota,
                ]);
            }

            if ($metode === 'Utang') {
                $waktuSekarang = date('Y-m-d H:i:s');

                $db->table('utang')->insert([
                    'id_toko' => $t,
                    'id_pelanggan' => $idPelanggan,
                    'id_penjualan' => $idJual,
                    'tanggal_utang' => date('Y-m-d'),
                    'jatuh_tempo' => $tempo,
                    'total_utang' => $total,
                    'total_dibayar' => 0,
                    'sisa_utang' => $total,
                    'status_utang' => 'Belum Lunas',
                    'created_at' => $waktuSekarang,
                    'updated_at' => $waktuSekarang,
                ]);

                $idUtangBaru = (int) $db->insertID();

                // Ambil alamat email pelanggan untuk pengiriman reminder langsung.
                $pelangganReminder = $db->table('pelanggan')
                    ->select('nama_pelanggan, email, pref_email')
                    ->where('id_pelanggan', $idPelanggan)
                    ->get()
                    ->getRowArray();

                $emailTujuan = trim((string) ($pelangganReminder['email'] ?? ''));
                $namaPelangganUtang = (string) ($pelangganReminder['nama_pelanggan'] ?? 'Pelanggan');
                $emailValid = self::ya($pelangganReminder['pref_email'] ?? false)
                    && filter_var($emailTujuan, FILTER_VALIDATE_EMAIL);

                if ($db->tableExists('reminder_utang')) {
                    // Reminder H-3 dan H-1 tetap dijadwalkan.
                    foreach (['H-3' => 3, 'H-1' => 1] as $jenisReminder => $hariSebelum) {
                        $tanggalKirim = date(
                            'Y-m-d 09:00:00',
                            strtotime($tempo . ' -' . $hariSebelum . ' days')
                        );

                        $tanggalJadwal = substr($tanggalKirim, 0, 10);
                        $statusReminder = $emailValid && $tanggalJadwal >= date('Y-m-d')
                            ? 'Menunggu'
                            : 'Dibatalkan';

                        $db->table('reminder_utang')->insert([
                            'id_utang' => $idUtangBaru,
                            'jenis_reminder' => $jenisReminder,
                            'tanggal_kirim' => $tanggalKirim,
                            'status_kirim' => $statusReminder,
                            'email_tujuan' => $emailValid ? $emailTujuan : null,
                            'pesan_error' => $statusReminder === 'Dibatalkan'
                                ? 'Email tidak aktif, alamat email tidak valid, atau tanggal pengingat telah lewat.'
                                : null,
                            'created_at' => $waktuSekarang,
                        ]);
                    }

                    // Satu reminder HARI-INI dibuat dalam transaksi yang sama.
                    $db->table('reminder_utang')->insert([
                        'id_utang' => $idUtangBaru,
                        'jenis_reminder' => 'HARI-INI',
                        'tanggal_kirim' => $waktuSekarang,
                        'status_kirim' => $emailValid ? 'Menunggu' : 'Dibatalkan',
                        'email_tujuan' => $emailValid ? $emailTujuan : null,
                        'pesan_error' => $emailValid ? null : 'Preferensi email tidak aktif atau alamat email pelanggan tidak valid.',
                        'created_at' => $waktuSekarang,
                    ]);

                    if ($emailValid) {
                        $reminderSegeraId = (int) $db->insertID();
                    }
                }
            }

            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser,
                'aksi' => 'Penjualan',
                'nama_tabel' => 'penjualan',
                'id_rekaman' => $idJual,
                'keterangan' => $noNota . ' (' . $metode . ') Rp' .
                    number_format($total, 0, ',', '.'),
                'ip_address' => $this->request->getIPAddress(),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Transaksi database gagal.'
                );
            }

            $db->transCommit();

            // Kirim email HARI-INI setelah transaksi penjualan dan utang berhasil commit.
            if ($metode === 'Utang' && $reminderSegeraId !== null) {
                try {
                    $email = Services::email();
                    $email->clear(true);
                    $email->setTo($emailTujuan);
                    $email->setSubject('Pengingat Pembayaran Utang Grosir Bu Dewi');

                    $namaAman = esc($namaPelangganUtang);
                    $nominal = 'Rp' . number_format($total, 0, ',', '.');
                    $tanggalTempo = date('d/m/Y', strtotime($tempo));

                    // Ambil rincian produk dari detail transaksi yang sudah tersimpan.
                    $produkUtang = $db->query(
                        'SELECT d.jumlah, d.harga_satuan, d.subtotal,
                                b.nama_barang, s.singkatan
                         FROM detail_penjualan d
                         JOIN barang b ON b.id_barang = d.id_barang
                         JOIN satuan s ON s.id_satuan = b.id_satuan
                         WHERE d.id_penjualan = ?
                         ORDER BY d.id_detail_penjualan',
                        [$idJual]
                    )->getResultArray();

                    $barisProduk = '';
                    foreach ($produkUtang as $produk) {
                        $namaProduk = esc($produk['nama_barang']);
                        $jumlahProduk = rtrim(rtrim(number_format((float) $produk['jumlah'], 3, ',', '.'), '0'), ',');
                        $satuanProduk = esc($produk['singkatan']);
                        $hargaProduk = 'Rp' . number_format((float) $produk['harga_satuan'], 0, ',', '.');
                        $subtotalProduk = 'Rp' . number_format((float) $produk['subtotal'], 0, ',', '.');

                        $barisProduk .= "<tr>
                            <td style='padding:8px;border:1px solid #ddd'>{$namaProduk}</td>
                            <td style='padding:8px;border:1px solid #ddd;text-align:center'>{$jumlahProduk} {$satuanProduk}</td>
                            <td style='padding:8px;border:1px solid #ddd;text-align:right'>{$hargaProduk}</td>
                            <td style='padding:8px;border:1px solid #ddd;text-align:right'>{$subtotalProduk}</td>
                        </tr>";
                    }

                    $tabelProduk = $barisProduk !== ''
                        ? "<h3>Rincian Produk yang Diutang</h3>
                           <table style='border-collapse:collapse;width:100%'>
                             <thead><tr>
                               <th style='padding:8px;border:1px solid #ddd;text-align:left'>Nama Produk</th>
                               <th style='padding:8px;border:1px solid #ddd'>Jumlah</th>
                               <th style='padding:8px;border:1px solid #ddd;text-align:right'>Harga Satuan</th>
                               <th style='padding:8px;border:1px solid #ddd;text-align:right'>Subtotal</th>
                             </tr></thead>
                             <tbody>{$barisProduk}</tbody>
                           </table>"
                        : '<p>Rincian produk tidak tersedia.</p>';

                    $isiEmail = "<h2>Pengingat Pembayaran Utang</h2>
                        <p>Yth. {$namaAman},</p>
                        <p>Transaksi penjualan Anda di Grosir Bu Dewi telah berhasil dicatat dengan metode pembayaran utang.</p>
                        <p>Nomor nota: <strong>{$noNota}</strong></p>
                        {$tabelProduk}
                        <p>Total utang: <strong>{$nominal}</strong></p>
                        <p>Tanggal jatuh tempo: <strong>{$tanggalTempo}</strong></p>
                        <p>Mohon lakukan pembayaran sebelum atau pada tanggal jatuh tempo.</p>
                        <p>Terima kasih telah berbelanja di Grosir Bu Dewi.</p>";
                    $email->setMessage($isiEmail);

                    if (!$email->send()) {
                        throw new \RuntimeException(strip_tags((string) $email->printDebugger(['headers'])));
                    }

                    $db->table('reminder_utang')->where('id_reminder', $reminderSegeraId)->update([
                        'status_kirim' => 'Terkirim',
                        'pesan_error' => null,
                    ]);
                    $statusEmailUtang = 'terkirim';
                } catch (\Throwable $emailError) {
                    $db->table('reminder_utang')->where('id_reminder', $reminderSegeraId)->update([
                        'status_kirim' => 'Gagal',
                        'pesan_error' => mb_substr($emailError->getMessage(), 0, 1000),
                    ]);
                    log_message('error', 'Reminder utang dari penjualan ' . $noNota . ' gagal dikirim: ' . $emailError->getMessage());
                    $statusEmailUtang = 'gagal';
                }
            } elseif ($metode === 'Utang') {
                $statusEmailUtang = 'tidak_terkirim';
            }
        } catch (\DomainException $e) {
            $db->transRollback();

            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'ok' => false,
                    'pesan' => $e->getMessage(),
                    'token' => csrf_hash()
                ]);
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'simpan penjualan: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'ok' => false,
                    'pesan' => 'Transaksi gagal disimpan. Stok tidak berubah, silakan coba lagi.',
                    'token' => csrf_hash()
                ]);
        }

        return $this->response->setJSON([
            'ok' => true,
            'id' => $idJual,
            'no_nota' => $noNota,
            'total' => $total,
            'kembalian' => $kembali,
            'status_email_utang' => $statusEmailUtang,
            'pesan_email_utang' => $statusEmailUtang === 'terkirim'
                ? 'Email pengingat pembayaran berhasil dikirim.'
                : ($statusEmailUtang === 'gagal'
                    ? 'Transaksi berhasil, tetapi email pengingat gagal dikirim. Periksa konfigurasi email dan log aplikasi.'
                    : ($statusEmailUtang === 'tidak_terkirim'
                        ? 'Transaksi utang berhasil, tetapi tabel reminder_utang tidak tersedia atau email pelanggan tidak valid.'
                        : null)),
            'nota_url' => base_url('karyawan/penjualan/nota/' . $idJual),
            'token' => csrf_hash(),
        ]);
    }

    // ---------- Nota ----------
    public function nota(int $id)
    {
        helper('karyawan');

        $db = db_connect();

        $p = $db->query(
            'SELECT
                p.*,
                t.nama_toko,
                t.alamat,
                t.no_telepon,
                u.nama_lengkap AS kasir,
                pl.nama_pelanggan
             FROM penjualan p
             JOIN toko t
                ON t.id_toko = p.id_toko
             LEFT JOIN pengguna u
                ON u.id_pengguna = p.id_pengguna
             LEFT JOIN pelanggan pl
                ON pl.id_pelanggan = p.id_pelanggan
             WHERE p.id_penjualan = ?
             AND p.id_toko = ?',
            [$id, kry_toko_id()]
        )->getRowArray();

        if (!$p) {
            throw PageNotFoundException::forPageNotFound();
        }

        $item = $db->query(
            'SELECT
                d.jumlah,
                d.harga_satuan,
                d.subtotal,
                b.nama_barang,
                s.singkatan
             FROM detail_penjualan d
             JOIN barang b
                ON b.id_barang = d.id_barang
             JOIN satuan s
                ON s.id_satuan = b.id_satuan
             WHERE d.id_penjualan = ?
             ORDER BY d.id_detail_penjualan',
            [$id]
        )->getResultArray();

        $utang = $db->query(
            'SELECT jatuh_tempo
             FROM utang
             WHERE id_penjualan = ?',
            [$id]
        )->getRowArray();

        return view('karyawan/penjualan/nota', [
            'p' => $p,
            'item' => $item,
            'utang' => $utang,
            'cetak' => (bool) $this->request->getGet('cetak')
        ]);
    }

    public function terakhir()
    {
        helper('karyawan');

        $id = (int) kry_scalar(
            'SELECT id_penjualan
             FROM penjualan
             WHERE id_toko = ?
             AND id_pengguna = ?
             ORDER BY id_penjualan DESC
             LIMIT 1',
            [
                kry_toko_id(),
                (int) session('id_pengguna')
            ]
        );

        if ($id === 0) {
            return redirect()
                ->to('karyawan/penjualan')
                ->with(
                    'error',
                    'Belum ada transaksi yang kamu catat.'
                );
        }

        return redirect()->to(
            'karyawan/penjualan/nota/' . $id
        );
    }
}
