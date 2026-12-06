<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use Config\Services;
use CodeIgniter\Exceptions\PageNotFoundException;

class UtangPelanggan extends BaseController
{
    private const PER = 5;
    private const METODE = ['Cash', 'QRIS'];

    private static function ya($v): bool
    {
        return in_array($v, [true, 't', '1', 1, 'true'], true);
    }

    private function izinUtang(): bool
    {
        $r = db_connect()->table('pengguna')->select('izin_catat_utang')
            ->where('id_pengguna', (int) session('id_pengguna'))->get()->getRowArray();
        return self::ya($r['izin_catat_utang'] ?? false);
    }

    /** Ringkasan utang berjalan per pelanggan (bind pertama: id toko). */
    private function dasar(): string
    {
        return "SELECT p.id_pelanggan, p.kode_pelanggan, p.nama_pelanggan, p.nama_toko, p.no_hp, p.tipe_pelanggan AS kategori, p.batas_utang,
                       SUM(x.total_utang) AS awal, SUM(x.total_dibayar) AS bayar, SUM(x.sisa_utang) AS sisa,
                       MIN(x.jatuh_tempo) AS tempo, (MIN(x.jatuh_tempo) < CURRENT_DATE) AS lewat,
                       CASE WHEN p.batas_utang <= 0 OR SUM(x.sisa_utang) >= p.batas_utang * 0.95 THEN 'Kunci Kasir'
                            WHEN SUM(x.sisa_utang) >= p.batas_utang * 0.8 THEN 'Mendekati Batas'
                            ELSE 'Lancar' END AS status
                FROM pelanggan p
                JOIN utang x ON x.id_pelanggan = p.id_pelanggan AND x.sisa_utang > 0 AND x.id_toko = ?
                GROUP BY p.id_pelanggan";
    }

    // ---------- Halaman ----------
    public function index()
    {
        helper('karyawan');
        $t = kry_toko_id();

        $q    = trim((string) $this->request->getGet('q'));
        $tab  = (string) $this->request->getGet('tab');
        $tab  = in_array($tab, ['batas', 'lewat', 'lancar'], true) ? $tab : 'semua';
        $st   = (string) $this->request->getGet('status');
        $st   = in_array($st, ['Lancar', 'Mendekati Batas', 'Kunci Kasir', 'Lewat Tempo'], true) ? $st : '';
        $urut = (string) $this->request->getGet('urut');
        $urut = in_array($urut, ['nama', 'tempo', 'persen'], true) ? $urut : 'sisa';
        $hal  = max(1, (int) $this->request->getGet('hal'));
        $dasar = $this->dasar();

        $where = ['TRUE'];
        $bind  = [$t];
        if ($q !== '') {
            $where[] = '(kode_pelanggan ILIKE ? OR nama_pelanggan ILIKE ? OR nama_toko ILIKE ? OR no_hp ILIKE ?)';
            $like = '%' . $q . '%';
            array_push($bind, $like, $like, $like, $like);
        }
        if ($tab === 'batas') {
            $where[] = "status IN ('Mendekati Batas','Kunci Kasir')";
        } elseif ($tab === 'lewat') {
            $where[] = 'lewat';
        } elseif ($tab === 'lancar') {
            $where[] = "status = 'Lancar'";
        }
        if ($st === 'Lewat Tempo') {
            $where[] = 'lewat';
        } elseif ($st !== '') {
            $where[] = 'status = ?';
            $bind[]  = $st;
        }
        $w = implode(' AND ', $where);
        $order = [
            'sisa'   => 'sisa DESC, nama_pelanggan ASC',
            'nama'   => 'nama_pelanggan ASC',
            'tempo'  => 'tempo ASC NULLS LAST, nama_pelanggan ASC',
            'persen' => 'persen DESC, nama_pelanggan ASC',
        ][$urut];

        $total = (int) kry_scalar("WITH r AS ($dasar) SELECT COUNT(*) FROM r WHERE $w", $bind);
        $rows  = kry_rows(
            "WITH r AS ($dasar)
             SELECT r.*, CASE WHEN batas_utang > 0 THEN LEAST(100, ROUND(sisa / batas_utang * 100)) ELSE 100 END AS persen
             FROM r WHERE $w ORDER BY $order LIMIT ? OFFSET ?",
            array_merge($bind, [self::PER, ($hal - 1) * self::PER])
        );

        $c = (kry_rows(
            "WITH r AS ($dasar)
             SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE status IN ('Mendekati Batas','Kunci Kasir')) AS batas,
                    COUNT(*) FILTER (WHERE lewat) AS lewat,
                    COUNT(*) FILTER (WHERE status = 'Lancar') AS lancar,
                    COUNT(*) FILTER (WHERE kategori = 'B2B') AS b2b,
                    COUNT(*) FILTER (WHERE kategori = 'Eceran') AS eceran,
                    COALESCE(SUM(sisa), 0) AS sisa, COALESCE(SUM(batas_utang), 0) AS plafon
             FROM r",
            [$t]
        )[0] ?? []) + ['total' => 0, 'batas' => 0, 'lewat' => 0, 'lancar' => 0, 'b2b' => 0, 'eceran' => 0, 'sisa' => 0, 'plafon' => 0];

        $baru = kry_rows('SELECT COALESCE(SUM(total_utang), 0) AS nilai, COUNT(*) AS n FROM utang WHERE id_toko = ? AND tanggal_utang::date = CURRENT_DATE', [$t])[0] ?? ['nilai' => 0, 'n' => 0];
        $hari = kry_rows(
            "SELECT COALESCE(SUM(pu.jumlah_bayar), 0) AS nilai, COUNT(DISTINCT COALESCE(pu.kode_bukti, pu.id_pembayaran::text)) AS n
             FROM pembayaran_utang pu JOIN utang u ON u.id_utang = pu.id_utang
             WHERE u.id_toko = ? AND pu.tanggal_bayar::date = CURRENT_DATE AND pu.status_verifikasi = 'disetujui'",
            [$t]
        )[0] ?? ['nilai' => 0, 'n' => 0];



        $riwayat = kry_rows(
            "SELECT
        COALESCE(
            pu.kode_bukti,
            'BYR-' || pu.id_pembayaran::text
        ) AS kode,
        MIN(pu.tanggal_bayar) AS waktu,
        SUM(pu.jumlah_bayar) AS jumlah,
        MAX(pu.metode_bayar) AS metode,
        pl.id_pelanggan,
        pl.nama_pelanggan,
        MAX(t.nama_toko) AS nama_toko,
        MAX(us.nama_lengkap) AS kasir,
        (
            SELECT COALESCE(SUM(u2.sisa_utang), 0)
            FROM utang u2
            WHERE u2.id_pelanggan = pl.id_pelanggan
              AND u2.id_toko = u.id_toko
        ) AS sisa_kini
    FROM pembayaran_utang pu
    JOIN utang u
        ON u.id_utang = pu.id_utang
    JOIN pelanggan pl
        ON pl.id_pelanggan = u.id_pelanggan
    JOIN toko t
        ON t.id_toko = u.id_toko
    LEFT JOIN pengguna us
        ON us.id_pengguna = pu.id_pengguna
    WHERE u.id_toko = ?
      AND pu.tanggal_bayar::date = CURRENT_DATE
      AND pu.status_verifikasi = 'disetujui'
    GROUP BY
        COALESCE(
            pu.kode_bukti,
            'BYR-' || pu.id_pembayaran::text
        ),
        pl.id_pelanggan,
        pl.nama_pelanggan,
        u.id_toko
    ORDER BY waktu DESC",
            [$t]
        );


        $pilihan = kry_rows("WITH r AS ($dasar) SELECT id_pelanggan, kode_pelanggan, nama_pelanggan, nama_toko, sisa, batas_utang FROM r ORDER BY nama_pelanggan", [$t]);
        foreach ($pilihan as &$p) {
            $p['id_pelanggan'] = (int) $p['id_pelanggan'];
            $p['sisa']         = (float) $p['sisa'];
            $p['batas_utang']  = (float) $p['batas_utang'];
        }
        unset($p);

        $pre = (int) $this->request->getGet('pelanggan');
        $id  = $pre ?: (int) $this->request->getGet('id');
        if ($id === 0 && $rows) {
            $id = (int) $rows[0]['id_pelanggan'];
        }

        return view('karyawan/utang/index', [
            'title' => 'Utang Pelanggan',
            'aktif' => 'utang',
            'rows' => $rows,
            'total' => $total,
            'halaman' => max(1, (int) ceil($total / self::PER)),
            'hal' => $hal,
            'q' => $q,
            'tab' => $tab,
            'st' => $st,
            'urut' => $urut,
            'c' => $c,
            'baru' => $baru,
            'hari' => $hari,
            'riwayat' => $riwayat,
            'pilihan' => $pilihan,
            'pre' => $pre,
            'detail' => $id ? $this->detail($id, $t) : null,
            'izinUtang' => $this->izinUtang(),
            'metode' => self::METODE,
            'sekarang' => date('d/m/Y H:i'),
        ]);
    }

    private function detail(int $id, int $t): ?array
    {
        $p = kry_rows(
            'SELECT pl.* FROM pelanggan pl
             WHERE pl.id_pelanggan = ?
               AND EXISTS (
                   SELECT 1 FROM utang ux
                   WHERE ux.id_pelanggan = pl.id_pelanggan
                     AND ux.id_toko = ?
                     AND ux.sisa_utang > 0
               )',
            [$id, $t]
        )[0] ?? null;
        if (! $p) {
            return null;
        }
        $nota = kry_rows(
            'SELECT u.id_utang, u.tanggal_utang, u.jatuh_tempo, u.total_utang, u.total_dibayar, u.sisa_utang,
                    j.id_penjualan, j.no_nota, j.tanggal_penjualan, us.nama_lengkap AS kasir
             FROM utang u
             JOIN penjualan j ON j.id_penjualan = u.id_penjualan
             LEFT JOIN pengguna us ON us.id_pengguna = j.id_pengguna
             WHERE u.id_pelanggan = ? AND u.id_toko = ? AND u.sisa_utang > 0
             ORDER BY u.jatuh_tempo NULLS LAST, u.id_utang',
            [$id, $t]
        );
        $rincian = [];
        if ($nota) {
            $ids = array_map(static fn($r) => (int) $r['id_penjualan'], $nota);
            foreach (
                kry_rows(
                    'SELECT d.id_penjualan, d.jumlah, b.nama_barang, sa.singkatan
                 FROM detail_penjualan d JOIN barang b ON b.id_barang = d.id_barang JOIN satuan sa ON sa.id_satuan = b.id_satuan
                 WHERE d.id_penjualan IN ? ORDER BY d.id_detail_penjualan',
                    [$ids]
                ) as $r
            ) {
                $rincian[(int) $r['id_penjualan']][] = rtrim(rtrim(number_format((float) $r['jumlah'], 3, ',', '.'), '0'), ',') . ' ' . $r['singkatan'] . ' ' . $r['nama_barang'];
            }
        }
        $sisa = $bayar = 0.0;
        foreach ($nota as &$n) {
            $sisa  += (float) $n['sisa_utang'];
            $bayar += (float) $n['total_dibayar'];
            $n['rincian'] = implode(' + ', $rincian[(int) $n['id_penjualan']] ?? []) ?: '-';
        }
        unset($n);
        $pb = kry_rows(
            'SELECT COUNT(DISTINCT COALESCE(pu.kode_bukti, pu.id_pembayaran::text)) AS n, MAX(pu.tanggal_bayar) AS terakhir
             FROM pembayaran_utang pu JOIN utang u ON u.id_utang = pu.id_utang
             WHERE u.id_pelanggan = ? AND u.id_toko = ?',
            [$id, $t]
        )[0] ?? ['n' => 0, 'terakhir' => null];
        $batas = (float) $p['batas_utang'];

        return [
            'p' => $p,
            'nota' => $nota,
            'sisa' => $sisa,
            'bayar' => $bayar,
            'batas' => $batas,
            'sisa_plafon' => max(0, $batas - $sisa),
            'persen' => $batas > 0 ? min(100, round($sisa / $batas * 100)) : 100,
            'n_bayar' => (int) $pb['n'],
            'terakhir' => $pb['terakhir'],
        ];
    }

    // ---------- Satu email gabungan untuk satu proses pembayaran ----------
    private function kirimKonfirmasiPelunasan(array $daftarUtang): bool
    {
        if (!$daftarUtang) {
            return false;
        }

        $db = db_connect();
        $idPelanggan = (int) $daftarUtang[0]['id_pelanggan'];

        $pelanggan = $db->table('pelanggan')
            ->select('nama_pelanggan, email, pref_email')
            ->where('id_pelanggan', $idPelanggan)
            ->get()->getRowArray();

        $tujuan = trim((string) ($pelanggan['email'] ?? ''));
        if (empty($pelanggan['pref_email']) || !filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $idUtang = array_values(array_unique(array_map(
            static fn($u) => (int) $u['id_utang'],
            $daftarUtang
        )));

        $produkRows = $db->query(
            'SELECT u.id_utang, j.no_nota, d.jumlah, d.harga_satuan, d.subtotal,
                    b.nama_barang, sa.singkatan
             FROM utang u
             JOIN penjualan j ON j.id_penjualan = u.id_penjualan
             LEFT JOIN detail_penjualan d ON d.id_penjualan = j.id_penjualan
             LEFT JOIN barang b ON b.id_barang = d.id_barang
             LEFT JOIN satuan sa ON sa.id_satuan = b.id_satuan
             WHERE u.id_utang IN ?
             ORDER BY u.id_utang, d.id_detail_penjualan',
            [$idUtang]
        )->getResultArray();

        $produkPerUtang = [];
        $notaPerUtang = [];
        foreach ($produkRows as $r) {
            $key = (int) $r['id_utang'];
            $notaPerUtang[$key] = $r['no_nota'];

            if ($r['nama_barang'] !== null) {
                $produkPerUtang[$key][] = $r;
            }
        }

        $totalUtang = 0.0;
        $totalDibayar = 0.0;
        $bagianTransaksi = '';

        foreach ($daftarUtang as $u) {
            $key = (int) $u['id_utang'];
            $totalUtang += (float) $u['total_utang'];
            $totalDibayar += (float) $u['total_dibayar'];

            $noNota = esc((string) ($notaPerUtang[$key] ?? 'Transaksi'));
            $barisProduk = '';

            foreach ($produkPerUtang[$key] ?? [] as $produk) {
                $namaProduk = esc((string) $produk['nama_barang']);
                $jumlahProduk = rtrim(rtrim(number_format((float) $produk['jumlah'], 3, ',', '.'), '0'), ',');
                $satuanProduk = esc((string) ($produk['singkatan'] ?? ''));
                $hargaProduk = 'Rp' . number_format((float) $produk['harga_satuan'], 0, ',', '.');
                $subtotalProduk = 'Rp' . number_format((float) $produk['subtotal'], 0, ',', '.');

                $barisProduk .= "<tr>
                    <td style='padding:7px;border:1px solid #ddd'>{$namaProduk}</td>
                    <td style='padding:7px;border:1px solid #ddd;text-align:center'>{$jumlahProduk} {$satuanProduk}</td>
                    <td style='padding:7px;border:1px solid #ddd;text-align:right'>{$hargaProduk}</td>
                    <td style='padding:7px;border:1px solid #ddd;text-align:right'>{$subtotalProduk}</td>
                </tr>";
            }

            $tabelProduk = $barisProduk !== ''
                ? "<table style='border-collapse:collapse;width:100%;margin:8px 0 16px'>
                    <thead><tr>
                      <th style='padding:7px;border:1px solid #ddd;text-align:left'>Produk</th>
                      <th style='padding:7px;border:1px solid #ddd'>Jumlah</th>
                      <th style='padding:7px;border:1px solid #ddd;text-align:right'>Harga Satuan</th>
                      <th style='padding:7px;border:1px solid #ddd;text-align:right'>Subtotal</th>
                    </tr></thead><tbody>{$barisProduk}</tbody></table>"
                : '<p>Rincian produk tidak tersedia.</p>';

            $bagianTransaksi .= "<h3>Nota {$noNota}</h3>{$tabelProduk}
                <p>Total utang transaksi: <strong>Rp" .
                number_format((float) $u['total_utang'], 0, ',', '.') .
                "</strong></p>";
        }

        $nama = esc((string) ($pelanggan['nama_pelanggan'] ?? 'Pelanggan'));
        $totalUtangFormat = 'Rp' . number_format($totalUtang, 0, ',', '.');
        $totalDibayarFormat = 'Rp' . number_format($totalDibayar, 0, ',', '.');
        $jumlahTransaksi = count($daftarUtang);

        $email = Services::email();
        $email->clear(true);
        $email->setTo($tujuan);
        $email->setSubject('Konfirmasi Pelunasan Utang Grosir Bu Dewi');

        $pesan = "<h2>Konfirmasi Pelunasan Utang</h2>
            <p>Yth. {$nama},</p>
            <p>Kami mengonfirmasi bahwa pembayaran Anda telah melunasi {$jumlahTransaksi} transaksi utang di Grosir Bu Dewi.</p>
            {$bagianTransaksi}
            <p>Total utang yang dilunasi: <strong>{$totalUtangFormat}</strong></p>
            <p>Total dibayar untuk transaksi yang lunas: <strong>{$totalDibayarFormat}</strong></p>
            <p>Sisa utang pada transaksi tersebut: <strong>Rp0</strong></p>
            <p>Status: <strong>LUNAS</strong></p>
            <p>Terima kasih telah berbelanja di Grosir Bu Dewi.</p>";

        $email->setMessage($pesan);

        if (!$email->send()) {
            throw new \RuntimeException(
                strip_tags((string) $email->printDebugger(['headers']))
            );
        }

        return true;
    }

    // ---------- Catat pembayaran ----------
    public function bayar()
    {
        helper('karyawan');
        $db = db_connect();
        $toko = kry_toko_id();
        $idUser = (int) session('id_pengguna');
        $idPelanggan = (int) $this->request->getPost('id_pelanggan');
        $kembali = base_url('karyawan/utang' . ($idPelanggan ? '?pelanggan=' . $idPelanggan : '') . '#form');

        try {
            if (!$this->izinUtang()) {
                throw new \DomainException('Akun kamu tidak memiliki izin mencatat setoran utang.');
            }

            $jumlah = (float) preg_replace('/\D/', '', (string) $this->request->getPost('jumlah'));
            $metode = (string) $this->request->getPost('metode');
            $catatan = mb_substr(trim((string) $this->request->getPost('catatan')), 0, 255);

            if ($idPelanggan <= 0 || $jumlah <= 0) {
                throw new \DomainException('Pilih pelanggan dan masukkan nominal pembayaran yang valid.');
            }
            if (!in_array($metode, self::METODE, true)) {
                throw new \DomainException('Pilih metode pembayaran yang valid.');
            }

            $db->transBegin();
            $pelanggan = $db->query(
                'SELECT id_pelanggan, kode_pelanggan, nama_pelanggan FROM pelanggan WHERE id_pelanggan = ? FOR UPDATE',
                [$idPelanggan]
            )->getRowArray();
            if (!$pelanggan) {
                throw new \DomainException('Pelanggan tidak ditemukan.');
            }

            $daftarUtang = $db->query(
                'SELECT * FROM utang
                 WHERE id_pelanggan = ? AND id_toko = ? AND sisa_utang > 0
                 ORDER BY jatuh_tempo NULLS LAST, id_utang
                 FOR UPDATE',
                [$idPelanggan, $toko]
            )->getResultArray();
            if (!$daftarUtang) {
                throw new \DomainException('Pelanggan ini tidak memiliki utang berjalan.');
            }

            $totalSisa = array_sum(array_map(static fn($r) => (float) $r['sisa_utang'], $daftarUtang));
            if ($jumlah > $totalSisa + 0.001) {
                throw new \DomainException('Nominal melebihi sisa utang Rp' . number_format($totalSisa, 0, ',', '.') . '.');
            }

            // Pembayaran QRIS utang langsung disetujui setelah karyawan mengunggah bukti.
            // Bukti tetap disimpan agar dapat dilihat pada halaman Verifikasi Pembayaran.
            if ($metode === 'QRIS') {
                $file = $this->request->getFile('bukti_qris');
                if (!$file || !$file->isValid() || $file->hasMoved()) {
                    throw new \DomainException('Unggah bukti pembayaran QRIS yang valid.');
                }
                $mulai = (int) $this->request->getPost('waktu_mulai_qris');
                if ($mulai <= 0 || time() - $mulai < 0 || time() - $mulai > 60) {
                    throw new \DomainException('Waktu pembayaran QRIS telah habis. Silakan mulai ulang.');
                }
                if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true) || $file->getSizeByUnit('mb') > 5) {
                    throw new \DomainException('Bukti harus JPG, PNG, atau WEBP maksimal 5 MB.');
                }

                $folder = WRITEPATH . 'uploads/bukti_utang_qris/';
                if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
                    throw new \RuntimeException('Folder bukti QRIS tidak dapat dibuat.');
                }

                $namaFile = $file->getRandomName();
                $file->move($folder, $namaFile);

                try {
                    $prefix = 'BYR-UTG-' . date('Ymd') . '-';
                    $nomor = (int) ($db->query(
                        'SELECT COUNT(DISTINCT kode_bukti) AS n FROM pembayaran_utang WHERE kode_bukti LIKE ?',
                        [$prefix . '%']
                    )->getRowArray()['n'] ?? 0) + 1;
                    $kode = $prefix . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);

                    $sisaBayar = $jumlah;
                    $utangLunas = [];
                    $waktu = date('Y-m-d H:i:s');

                    foreach ($daftarUtang as $utang) {
                        if ($sisaBayar <= 0.001) {
                            break;
                        }

                        $sisaLama = (float) $utang['sisa_utang'];
                        $bayarNota = min($sisaBayar, $sisaLama);
                        $sisaBaru = max(0, round($sisaLama - $bayarNota, 2));
                        $totalDibayarBaru = round((float) $utang['total_dibayar'] + $bayarNota, 2);
                        $lunas = $sisaBaru <= 0.001;

                        $db->table('pembayaran_utang')->insert([
                            'id_utang' => (int) $utang['id_utang'],
                            'tanggal_bayar' => $waktu,
                            'jumlah_bayar' => $bayarNota,
                            'metode_bayar' => 'QRIS',
                            'id_pengguna' => $idUser,
                            'catatan' => $catatan !== '' ? $catatan : null,
                            'kode_bukti' => $kode,
                            'status_verifikasi' => 'disetujui',
                            'bukti_pembayaran' => $namaFile,
                            'id_verifikator' => $idUser,
                            'waktu_verifikasi' => $waktu,
                            'alasan_penolakan' => null,
                        ]);

                        $db->table('utang')->where('id_utang', (int) $utang['id_utang'])->update([
                            'total_dibayar' => $totalDibayarBaru,
                            'sisa_utang' => $sisaBaru,
                            'status_utang' => $lunas ? 'Lunas' : 'Belum Lunas',
                            'updated_at' => $waktu,
                        ]);

                        if ($lunas) {
                            if ($db->tableExists('reminder_utang')) {
                                $db->table('reminder_utang')
                                    ->where('id_utang', (int) $utang['id_utang'])
                                    ->where('status_kirim', 'Menunggu')
                                    ->update([
                                        'status_kirim' => 'Dibatalkan',
                                        'pesan_error' => 'Utang telah dilunasi.',
                                    ]);
                            }
                            $utang['total_dibayar'] = $totalDibayarBaru;
                            $utangLunas[] = $utang;
                        }

                        $sisaBayar -= $bayarNota;
                    }

                    $db->table('log_aktivitas')->insert([
                        'id_pengguna' => $idUser,
                        'aksi' => 'Bayar Utang QRIS',
                        'nama_tabel' => 'pembayaran_utang',
                        'id_rekaman' => $idPelanggan,
                        'keterangan' => $kode . ' ' . $pelanggan['kode_pelanggan'] . ' Rp' . number_format($jumlah, 0, ',', '.') . ' (QRIS disetujui otomatis)',
                        'ip_address' => $this->request->getIPAddress(),
                    ]);

                    if ($db->transStatus() === false) {
                        throw new \RuntimeException('Gagal menyimpan pembayaran QRIS.');
                    }
                    $db->transCommit();
                } catch (\Throwable $e) {
                    if (is_file($folder . $namaFile)) {
                        @unlink($folder . $namaFile);
                    }
                    throw $e;
                }

                if ($utangLunas) {
                    try {
                        $this->kirimKonfirmasiPelunasan($utangLunas);
                    } catch (\Throwable $emailError) {
                        log_message('error', 'Email konfirmasi pelunasan QRIS ' . $kode . ' gagal: ' . $emailError->getMessage());
                    }
                }

                $sisaAkhir = max(0, $totalSisa - $jumlah);
                return redirect()->to(base_url('karyawan/utang?id=' . $idPelanggan))
                    ->with('sukses', 'Pembayaran QRIS Rp' . number_format($jumlah, 0, ',', '.') . ' langsung disetujui. Bukti tersimpan dan sisa utang pelanggan Rp' . number_format($sisaAkhir, 0, ',', '.') . '.');
            }

            $prefix = 'BYR-UTG-' . date('Ymd') . '-';
            $nomor = (int) ($db->query(
                'SELECT COUNT(DISTINCT kode_bukti) AS n FROM pembayaran_utang WHERE kode_bukti LIKE ?',
                [$prefix . '%']
            )->getRowArray()['n'] ?? 0) + 1;
            $kode = $prefix . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);

            $sisaBayar = $jumlah;
            $utangLunas = [];
            foreach ($daftarUtang as $utang) {
                if ($sisaBayar <= 0.001) {
                    break;
                }
                $sisaLama = (float) $utang['sisa_utang'];
                $bayarNota = min($sisaBayar, $sisaLama);
                $sisaBaru = max(0, round($sisaLama - $bayarNota, 2));
                $totalDibayarBaru = round((float) $utang['total_dibayar'] + $bayarNota, 2);
                $lunas = $sisaBaru <= 0.001;

                $db->table('pembayaran_utang')->insert([
                    'id_utang' => (int) $utang['id_utang'],
                    'tanggal_bayar' => date('Y-m-d H:i:s'),
                    'jumlah_bayar' => $bayarNota,
                    'metode_bayar' => $metode,
                    'id_pengguna' => $idUser,
                    'catatan' => $catatan !== '' ? $catatan : null,
                    'kode_bukti' => $kode,
                ]);

                $db->table('utang')->where('id_utang', (int) $utang['id_utang'])->update([
                    'total_dibayar' => $totalDibayarBaru,
                    'sisa_utang' => $sisaBaru,
                    'status_utang' => $lunas ? 'Lunas' : 'Belum Lunas',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                if ($lunas) {
                    if ($db->tableExists('reminder_utang')) {
                        $db->table('reminder_utang')
                            ->where('id_utang', (int) $utang['id_utang'])
                            ->where('status_kirim', 'Menunggu')
                            ->update([
                                'status_kirim' => 'Dibatalkan',
                                'pesan_error' => 'Utang telah dilunasi.',
                            ]);
                    }
                    $utang['total_dibayar'] = $totalDibayarBaru;
                    $utangLunas[] = $utang;
                }
                $sisaBayar -= $bayarNota;
            }

            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser,
                'aksi' => 'Bayar Utang',
                'nama_tabel' => 'utang',
                'id_rekaman' => $idPelanggan,
                'keterangan' => $kode . ' ' . $pelanggan['kode_pelanggan'] . ' Rp' . number_format($jumlah, 0, ',', '.') . ' (' . $metode . ')',
                'ip_address' => $this->request->getIPAddress(),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi pembayaran gagal disimpan.');
            }
            $db->transCommit();

            // Satu email gabungan dikirim setelah seluruh pembayaran dalam bukti ini commit.
            if ($utangLunas) {
                try {
                    $this->kirimKonfirmasiPelunasan($utangLunas);
                } catch (\Throwable $emailError) {
                    $daftarIdLunas = implode(',', array_map(
                        static fn($u) => (int) $u['id_utang'],
                        $utangLunas
                    ));
                    log_message(
                        'error',
                        'Email konfirmasi pelunasan bukti ' . $kode .
                            ' untuk utang ID ' . $daftarIdLunas .
                            ' gagal: ' . $emailError->getMessage()
                    );
                }
            }

            $sisaAkhir = max(0, $totalSisa - $jumlah);
            return redirect()->to(base_url('karyawan/utang?id=' . $idPelanggan))
                ->with('sukses', 'Pembayaran Rp' . number_format($jumlah, 0, ',', '.') . ' tercatat dalam satu bukti ' . $kode . '. Jika ada beberapa transaksi yang lunas, konfirmasi dikirim dalam satu email gabungan. Sisa seluruh utang pelanggan Rp' . number_format($sisaAkhir, 0, ',', '.') . '.');
        } catch (\DomainException $e) {
            $db->transRollback();
            return redirect()->to($kembali)->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Pembayaran utang karyawan: ' . $e->getMessage());
            return redirect()->to($kembali)->withInput()->with('error', 'Pembayaran gagal disimpan. Periksa log aplikasi untuk detailnya.');
        }
    }

    // ---------- Cetak kuitansi ----------
    public function kuitansi(string $kode)
    {
        helper('karyawan');
        $rows = kry_rows(
            "SELECT pu.jumlah_bayar, pu.tanggal_bayar, pu.metode_bayar, pu.catatan, j.no_nota,
                    pl.id_pelanggan, pl.kode_pelanggan, pl.nama_pelanggan, pl.nama_toko, pl.no_hp, us.nama_lengkap AS kasir
             FROM pembayaran_utang pu
             JOIN utang u ON u.id_utang = pu.id_utang
             JOIN penjualan j ON j.id_penjualan = u.id_penjualan
             JOIN pelanggan pl ON pl.id_pelanggan = u.id_pelanggan
             LEFT JOIN pengguna us ON us.id_pengguna = pu.id_pengguna
             WHERE pu.kode_bukti = ? AND u.id_toko = ? AND pu.status_verifikasi = 'disetujui' ORDER BY pu.id_pembayaran",
            [$kode, kry_toko_id()]
        );
        if (! $rows) {
            throw PageNotFoundException::forPageNotFound();
        }
        return view('karyawan/utang/cetak_rekap', [
            'mode' => 'kuitansi',
            'kode' => $kode,
            'rows' => $rows,
            'toko' => kry_rows('SELECT nama_toko, alamat FROM toko WHERE id_toko = ?', [kry_toko_id()])[0] ?? ['nama_toko' => 'Grosir Bu Dewi', 'alamat' => ''],
            'sisaKini' => kry_scalar('SELECT COALESCE(SUM(sisa_utang), 0) FROM utang WHERE id_pelanggan = ?', [(int) $rows[0]['id_pelanggan']]),
            'cetak' => (bool) $this->request->getGet('cetak'),
        ]);
    }

    // ---------- Cetak buku utang ----------
    public function buku(int $id)
    {
        helper('karyawan');
        $d = $this->detail($id, kry_toko_id());
        if (! $d) {
            throw PageNotFoundException::forPageNotFound();
        }
        return view('karyawan/utang/cetak_rekap', [
            'mode' => 'buku',
            'd' => $d,
            'toko' => kry_rows('SELECT nama_toko, alamat FROM toko WHERE id_toko = ?', [kry_toko_id()])[0] ?? ['nama_toko' => 'Grosir Bu Dewi', 'alamat' => ''],
            'bayarList' => kry_rows(
                "SELECT pu.tanggal_bayar, pu.jumlah_bayar, pu.metode_bayar, pu.kode_bukti, j.no_nota
                 FROM pembayaran_utang pu JOIN utang u ON u.id_utang = pu.id_utang JOIN penjualan j ON j.id_penjualan = u.id_penjualan
                 WHERE u.id_pelanggan = ? AND u.id_toko = ? AND pu.status_verifikasi = 'disetujui' ORDER BY pu.tanggal_bayar DESC, pu.id_pembayaran DESC LIMIT 20",
                [$id, kry_toko_id()]
            ),
            'cetak' => (bool) $this->request->getGet('cetak'),
        ]);
    }

    // ---------- Cetak rekap lengkap utang pelanggan ----------
    public function rekap()
    {
        helper('karyawan');
        $t = kry_toko_id();

        $toko = kry_rows(
            'SELECT nama_toko, alamat FROM toko WHERE id_toko = ?',
            [$t]
        )[0] ?? ['nama_toko' => 'Grosir Bu Dewi', 'alamat' => ''];

        $ringkasan = kry_rows(
            "SELECT
                COUNT(DISTINCT u.id_pelanggan) FILTER (WHERE u.sisa_utang > 0) AS pelanggan_berutang,
                COUNT(u.id_utang) AS jumlah_nota,
                COALESCE(SUM(u.total_utang), 0) AS total_utang_awal,
                COALESCE(SUM(u.total_dibayar), 0) AS total_dibayar,
                COALESCE(SUM(u.sisa_utang), 0) AS total_sisa,
                COUNT(u.id_utang) FILTER (WHERE u.sisa_utang > 0) AS nota_belum_lunas,
                COUNT(u.id_utang) FILTER (WHERE u.sisa_utang <= 0) AS nota_lunas,
                COUNT(u.id_utang) FILTER (
                    WHERE u.sisa_utang > 0 AND u.jatuh_tempo < CURRENT_DATE
                ) AS nota_lewat_tempo
             FROM utang u
             WHERE u.id_toko = ?",
            [$t]
        )[0] ?? [];

        $pelanggan = kry_rows(
            "SELECT
                p.id_pelanggan, p.kode_pelanggan, p.nama_pelanggan,
                p.nama_toko, p.no_hp, p.batas_utang,
                COUNT(u.id_utang) AS jumlah_nota,
                COALESCE(SUM(u.total_utang), 0) AS total_utang_awal,
                COALESCE(SUM(u.total_dibayar), 0) AS total_dibayar,
                COALESCE(SUM(u.sisa_utang), 0) AS sisa_utang,
                MIN(u.jatuh_tempo) FILTER (WHERE u.sisa_utang > 0) AS jatuh_tempo_terdekat
             FROM pelanggan p
             JOIN utang u ON u.id_pelanggan = p.id_pelanggan
             WHERE u.id_toko = ?
             GROUP BY p.id_pelanggan, p.kode_pelanggan, p.nama_pelanggan,
                      p.nama_toko, p.no_hp, p.batas_utang
             ORDER BY sisa_utang DESC, p.nama_pelanggan ASC",
            [$t]
        );

        $nota = kry_rows(
            "SELECT
                u.id_utang, u.tanggal_utang, u.jatuh_tempo,
                u.total_utang, u.total_dibayar, u.sisa_utang,
                p.kode_pelanggan, p.nama_pelanggan, p.nama_toko,
                j.no_nota, j.tanggal_penjualan,
                pg.nama_lengkap AS kasir,
                CASE
                    WHEN u.sisa_utang <= 0 THEN 'Lunas'
                    WHEN u.jatuh_tempo < CURRENT_DATE THEN 'Lewat Tempo'
                    ELSE 'Belum Lunas'
                END AS status
             FROM utang u
             JOIN pelanggan p ON p.id_pelanggan = u.id_pelanggan
             LEFT JOIN penjualan j ON j.id_penjualan = u.id_penjualan
             LEFT JOIN pengguna pg ON pg.id_pengguna = j.id_pengguna
             WHERE u.id_toko = ?
             ORDER BY u.tanggal_utang DESC, u.id_utang DESC",
            [$t]
        );

        $pembayaran = kry_rows(
            "SELECT
                pu.id_pembayaran, pu.kode_bukti, pu.tanggal_bayar,
                pu.jumlah_bayar, pu.metode_bayar, pu.catatan,
                p.kode_pelanggan, p.nama_pelanggan, p.nama_toko,
                j.no_nota, pg.nama_lengkap AS kasir
             FROM pembayaran_utang pu
             JOIN utang u ON u.id_utang = pu.id_utang
             JOIN pelanggan p ON p.id_pelanggan = u.id_pelanggan
             LEFT JOIN penjualan j ON j.id_penjualan = u.id_penjualan
             LEFT JOIN pengguna pg ON pg.id_pengguna = pu.id_pengguna
             WHERE u.id_toko = ? AND pu.status_verifikasi = 'disetujui'
             ORDER BY pu.tanggal_bayar DESC, pu.id_pembayaran DESC",
            [$t]
        );

        return view('karyawan/utang/cetak_rekap', [
            'toko' => $toko,
            'ringkasan' => $ringkasan,
            'pelanggan' => $pelanggan,
            'nota' => $nota,
            'pembayaran' => $pembayaran,
            'tanggalCetak' => date('d/m/Y H:i'),
            'namaPetugas' => (string) (session('nama_lengkap') ?: 'Karyawan'),
        ]);
    }
}
