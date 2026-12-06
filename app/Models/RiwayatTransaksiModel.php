<?php
namespace App\Models;

/**
 * Data halaman Riwayat Transaksi.
 * Kategori metode dan status dihitung dari isi kolom transaksi.
 */
class RiwayatTransaksiModel
{
    private $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Query dasar.
     * nama_usaha dipertahankan sebagai alias NULL karena kolom tersebut
     * tidak tersedia pada tabel pelanggan yang digunakan saat ini.
     */
    private function dasar(): string
    {
        return "SELECT
            p.id_penjualan,
            p.no_nota,
            p.id_toko,
            p.id_pelanggan,
            p.sumber_penjualan,
            p.tanggal_penjualan,
            p.subtotal,
            p.pembulatan,
            p.total_belanja,
            p.metode_pembayaran,
            p.jumlah_bayar,
            p.kembalian,
            p.status_penjualan,
            p.id_pengguna,
            p.catatan,
            pl.nama_pelanggan,
            NULL::text AS nama_usaha,
            pl.kode_pelanggan,
            NULL::text AS kat_pelanggan,
            pl.no_hp,
            pg.nama_lengkap AS kasir,
            COALESCE(u.sisa, 0) AS utang_sisa,
            COALESCE(u.total, 0) AS utang_total,
            u.tenor,
            (
                SELECT COUNT(*)
                FROM detail_penjualan d
                WHERE d.id_penjualan = p.id_penjualan
            ) AS n_sku,
            (
                SELECT COALESCE(SUM(d.jumlah), 0)
                FROM detail_penjualan d
                WHERE d.id_penjualan = p.id_penjualan
            ) AS n_unit,
            (
                SELECT string_agg(b.nama_barang, ' & ' ORDER BY d.id_detail_penjualan)
                FROM detail_penjualan d
                JOIN barang b ON b.id_barang = d.id_barang
                WHERE d.id_penjualan = p.id_penjualan
            ) AS nama_item,
            CASE
                WHEN LOWER(COALESCE(p.status_penjualan, '')) ~ '(batal|void)' THEN 'batal'
                WHEN LOWER(COALESCE(p.status_penjualan, '')) ~ '(menunggu|verifikasi|pending)' THEN 'menunggu'
                WHEN COALESCE(u.sisa, 0) > 0 THEN 'tempo'
                ELSE 'selesai'
            END AS kat_status,
            CASE
                WHEN COALESCE(u.total, 0) > 0
                    OR LOWER(COALESCE(p.metode_pembayaran, '')) ~ '(utang|tempo|ngebon|kredit)' THEN 'tempo'
                WHEN LOWER(COALESCE(p.metode_pembayaran, '')) ~ '(tunai|cash)' THEN 'tunai'
                WHEN LOWER(COALESCE(p.metode_pembayaran, '')) ~ 'qris' THEN 'qris'
                WHEN LOWER(COALESCE(p.metode_pembayaran, '')) ~ '(transfer|bank|bca|bni|bri|mandiri|midtrans|virtual)' THEN 'transfer'
                ELSE 'lain'
            END AS kat_metode
        FROM penjualan p
        LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
        LEFT JOIN pengguna pg ON pg.id_pengguna = p.id_pengguna
        LEFT JOIN (
            SELECT
                id_penjualan,
                SUM(COALESCE(sisa_utang, total_utang - total_dibayar)) AS sisa,
                SUM(total_utang) AS total,
                MAX(jatuh_tempo - tanggal_utang) AS tenor
            FROM utang
            GROUP BY id_penjualan
        ) u ON u.id_penjualan = p.id_penjualan";
    }

    /** Syarat WHERE. */
    private function where(array $f, ?int $toko): array
    {
        $w = ['1=1'];
        $b = [];

        if ($toko) {
            $w[] = 'x.id_toko = ?';
            $b[] = $toko;
        }

        if ($f['tanggal'] !== '') {
            $w[] = 'CAST(x.tanggal_penjualan AS date) = ?';
            $b[] = $f['tanggal'];
        }

        $tab = [
            'lunas' => 'selesai',
            'tempo' => 'tempo',
            'menunggu' => 'menunggu',
        ][$f['tab']] ?? null;

        if ($tab) {
            $w[] = 'x.kat_status = ?';
            $b[] = $tab;
        }

        if ($f['q'] !== '') {
            $w[] = "(
                LOWER(COALESCE(x.no_nota, '')) LIKE ?
                OR LOWER(COALESCE(x.nama_pelanggan, '')) LIKE ?
                OR LOWER(COALESCE(x.kode_pelanggan, '')) LIKE ?
            )";
            $s = '%' . mb_strtolower($f['q']) . '%';
            array_push($b, $s, $s, $s);
        }

        if ($f['metode'] !== '') {
            $w[] = 'x.kat_metode = ?';
            $b[] = $f['metode'];
        }

        if ($f['status'] !== '') {
            $w[] = 'x.kat_status = ?';
            $b[] = $f['status'];
        }

        return [implode(' AND ', $w), $b];
    }

    private function polos(string $tanggal): array
    {
        return [
            'tab' => 'semua',
            'q' => '',
            'tanggal' => $tanggal,
            'metode' => '',
            'status' => '',
        ];
    }

    public function ringkasan(string $tanggal, ?int $toko): array
    {
        [$w, $b] = $this->where($this->polos($tanggal), $toko);

        return $this->db->query(
            "SELECT
                COUNT(*) FILTER (WHERE x.kat_status <> 'batal') AS n,
                COUNT(*) FILTER (WHERE x.kat_status NOT IN ('batal', 'menunggu')) AS n_valid,
                COALESCE(SUM(x.total_belanja) FILTER (WHERE x.kat_status <> 'batal'), 0) AS omzet,
                COUNT(*) FILTER (WHERE x.kat_status <> 'batal' AND x.kat_metode = 'tunai') AS n_tunai,
                COALESCE(SUM(x.total_belanja) FILTER (WHERE x.kat_status <> 'batal' AND x.kat_metode = 'tunai'), 0) AS tunai,
                COUNT(*) FILTER (WHERE x.kat_status <> 'batal' AND x.kat_metode IN ('qris', 'transfer')) AS n_nontunai,
                COALESCE(SUM(x.total_belanja) FILTER (WHERE x.kat_status <> 'batal' AND x.kat_metode IN ('qris', 'transfer')), 0) AS nontunai,
                COUNT(*) FILTER (WHERE x.kat_status <> 'batal' AND x.utang_total > 0) AS n_tempo,
                COALESCE(SUM(x.utang_total) FILTER (WHERE x.kat_status <> 'batal' AND x.utang_total > 0), 0) AS tempo
            FROM (" . $this->dasar() . ") x
            WHERE " . $w,
            $b
        )->getRowArray();
    }

    public function tabCounts(string $tanggal, ?int $toko): array
    {
        [$w, $b] = $this->where($this->polos($tanggal), $toko);

        return $this->db->query(
            "SELECT
                COUNT(*) AS semua,
                COUNT(*) FILTER (WHERE x.kat_status = 'selesai') AS lunas,
                COUNT(*) FILTER (WHERE x.kat_status = 'tempo') AS tempo,
                COUNT(*) FILTER (WHERE x.kat_status = 'menunggu') AS menunggu
            FROM (" . $this->dasar() . ") x
            WHERE " . $w,
            $b
        )->getRowArray();
    }

    public function daftar(array $f, ?int $toko, int $page, int $per): array
    {
        [$w, $b] = $this->where($f, $toko);

        $total = (int) $this->db->query(
            'SELECT COUNT(*) AS n FROM (' . $this->dasar() . ') x WHERE ' . $w,
            $b
        )->getRow()->n;

        $rows = $this->db->query(
            'SELECT * FROM (' . $this->dasar() . ') x WHERE ' . $w .
            ' ORDER BY x.tanggal_penjualan DESC, x.id_penjualan DESC LIMIT ' .
            (int) $per . ' OFFSET ' . (((int) $page - 1) * (int) $per),
            $b
        )->getResultArray();

        return [$rows, $total];
    }

    public function semua(array $f, ?int $toko): array
    {
        [$w, $b] = $this->where($f, $toko);

        return $this->db->query(
            'SELECT * FROM (' . $this->dasar() . ') x WHERE ' . $w .
            ' ORDER BY x.tanggal_penjualan DESC, x.id_penjualan DESC',
            $b
        )->getResultArray();
    }

    public function detail(int $id): ?array
    {
        return $this->db->query(
            'SELECT * FROM (' . $this->dasar() . ') x WHERE x.id_penjualan = ?',
            [$id]
        )->getRowArray() ?: null;
    }

    public function items(int $id): array
    {
        return $this->db->query(
            "SELECT
                d.id_detail_penjualan,
                d.jumlah,
                d.harga_satuan,
                d.subtotal,
                b.kode_barang,
                b.nama_barang,
                COALESCE(k.nama_kategori, '-') AS kategori,
                COALESCE(s.nama_satuan, 'unit') AS satuan,
                COALESCE(s.singkatan, s.nama_satuan, 'unit') AS sat_pendek
            FROM detail_penjualan d
            JOIN barang b ON b.id_barang = d.id_barang
            LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
            LEFT JOIN satuan s ON s.id_satuan = b.id_satuan
            WHERE d.id_penjualan = ?
            ORDER BY d.id_detail_penjualan",
            [$id]
        )->getResultArray();
    }

    public function toko(?int $id): ?array
    {
        if ($id) {
            return $this->db->query(
                'SELECT * FROM toko WHERE id_toko = ?',
                [$id]
            )->getRowArray() ?: null;
        }

        return $this->db->query(
            'SELECT * FROM toko WHERE status_aktif IS NOT FALSE ORDER BY id_toko LIMIT 1'
        )->getRowArray() ?: null;
    }

    public function tokoPengguna(int $idPengguna): ?int
    {
        $r = $this->db->query(
            'SELECT id_toko FROM penugasan_toko
             WHERE id_pengguna = ? AND status_aktif IS NOT FALSE
             ORDER BY id_penugasan LIMIT 1',
            [$idPengguna]
        )->getRowArray();

        return $r ? (int) $r['id_toko'] : null;
    }

    /** Rekap kasir per shift. */
    public function rekapShift(string $tanggal, ?int $toko): array
    {
        [$w, $b] = $this->where($this->polos($tanggal), $toko);

        return $this->db->query(
            "SELECT
                CASE
                    WHEN EXTRACT(HOUR FROM x.tanggal_penjualan) < 15 THEN 'Shift Pagi'
                    ELSE 'Shift Siang'
                END AS shift,
                COUNT(*) AS n,
                COALESCE(SUM(x.total_belanja), 0) AS omzet,
                COALESCE(SUM(x.total_belanja) FILTER (WHERE x.kat_metode = 'tunai'), 0) AS tunai,
                COALESCE(SUM(x.total_belanja) FILTER (WHERE x.kat_metode IN ('qris', 'transfer')), 0) AS nontunai,
                COALESCE(SUM(x.utang_total), 0) AS tempo
            FROM (" . $this->dasar() . ") x
            WHERE " . $w . " AND x.kat_status <> 'batal'
            GROUP BY 1
            ORDER BY 1",
            $b
        )->getResultArray();
    }

    /** Angka kecil untuk lencana sidebar. */
    public function badge(): array
    {
        $o = [
            'menipis' => 0,
            'exp' => 0,
        ];

        try {
            $o['menipis'] = (int) $this->db->query(
                "SELECT COUNT(*) AS n
                FROM barang b
                WHERE b.status_aktif IS NOT FALSE
                AND COALESCE((
                    SELECT SUM(s.jumlah)
                    FROM stok s
                    WHERE s.id_barang = b.id_barang
                    AND (
                        LOWER(s.lokasi) LIKE '%toko%'
                        OR LOWER(s.lokasi) LIKE '%etalase%'
                        OR LOWER(s.lokasi) LIKE '%jual%'
                    )
                ), 0) <= COALESCE(b.stok_minimum, 0)"
            )->getRow()->n;
        } catch (\Throwable $e) {
            // Nilai lencana tetap nol jika tabel atau kolom stok belum tersedia.
        }

        try {
            $o['exp'] = (int) $this->db->query(
                "SELECT COUNT(*) AS n
                FROM catatan_rusak
                WHERE jenis = 'kedaluwarsa'
                AND status IN ('menunggu_pemeriksaan', 'menunggu_penanganan')"
            )->getRow()->n;
        } catch (\Throwable $e) {
            // Nilai lencana tetap nol jika tabel catatan rusak belum tersedia.
        }

        return $o;
    }
}
