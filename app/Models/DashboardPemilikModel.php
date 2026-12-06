<?php

namespace App\Models;

use CodeIgniter\Model;

class DashboardPemilikModel extends Model
{
    protected $DBGroup = 'default';

    private function db()
    {
        return \Config\Database::connect();
    }

    /**
     * Daftar toko aktif untuk filter dashboard.
     */
    public function getDaftarToko(): array
    {
        return $this->db()->table('toko')
            ->select('id_toko, nama_toko')
            ->where('status_aktif', true)
            ->orderBy('nama_toko', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getNamaToko(?int $idToko): string
    {
        if ($idToko === null) {
            return 'Semua Toko';
        }

        $row = $this->db()->table('toko')
            ->select('nama_toko')
            ->where('id_toko', $idToko)
            ->get()
            ->getRowArray();

        return $row['nama_toko'] ?? 'Toko tidak ditemukan';
    }

    /**
     * Membuat kondisi filter toko dan parameter query.
     * Alias harus berasal dari query internal, bukan input pengguna.
     */
    private function filterToko(?int $idToko, string $alias): array
    {
        if ($idToko === null) {
            return ['', []];
        }

        return [" AND {$alias}.id_toko = ?", [$idToko]];
    }

    public function getStatistik(?int $idToko = null): array
    {
        $db = $this->db();

        [$filterPenjualan, $paramPenjualan] = $this->filterToko($idToko, 'p');
        [$filterPesanan, $paramPesanan] = $this->filterToko($idToko, 'p');
        [$filterStok, $paramStok] = $this->filterToko($idToko, 's');
        [$filterUtang, $paramUtang] = $this->filterToko($idToko, 'u');

        $penjualan = $db->query(
            "SELECT COALESCE(SUM(p.total_belanja), 0) AS pendapatan,
                    COUNT(*) AS jumlah_transaksi
             FROM penjualan p
             WHERE DATE(p.tanggal_penjualan) = CURRENT_DATE
               AND p.status_penjualan = 'Selesai' {$filterPenjualan}",
            $paramPenjualan
        )->getRowArray();

        $pesanan = $db->query(
            "SELECT COUNT(*) AS jumlah
             FROM pesanan p
             WHERE p.status_pesanan NOT IN ('Selesai', 'Dibatalkan')
             {$filterPesanan}",
            $paramPesanan
        )->getRowArray();

        $stokMenipis = $db->query(
            "SELECT COUNT(*) AS jumlah
             FROM (
                SELECT b.id_barang, b.stok_minimum
                FROM barang b
                LEFT JOIN stok s
                    ON s.id_barang = b.id_barang
                   AND (?::integer IS NULL OR s.id_toko = ?)
                WHERE b.status_aktif = TRUE
                GROUP BY b.id_barang, b.stok_minimum
                HAVING COALESCE(SUM(s.jumlah), 0) <= b.stok_minimum
             ) AS stok_rendah",
            [$idToko, $idToko]
        )->getRowArray();

        $utang = $db->query(
            "SELECT COALESCE(SUM(u.sisa_utang), 0) AS total,
                    COUNT(*) FILTER (WHERE u.sisa_utang > 0) AS jumlah_pelanggan
             FROM utang u
             WHERE u.sisa_utang > 0 {$filterUtang}",
            $paramUtang
        )->getRowArray();

        $barang = $db->query(
            "SELECT COUNT(*) AS jumlah FROM barang WHERE status_aktif = TRUE"
        )->getRowArray();

        $kategori = $db->query(
            "SELECT COUNT(*) AS jumlah FROM kategori WHERE status_aktif = TRUE"
        )->getRowArray();

        $pelanggan = $db->query(
            "SELECT COUNT(*) AS jumlah FROM pelanggan WHERE status_aktif = TRUE"
        )->getRowArray();

        $penjualanBulan = $db->query(
            "SELECT COALESCE(SUM(p.total_belanja), 0) AS total
             FROM penjualan p
             WHERE DATE_TRUNC('month', p.tanggal_penjualan) = DATE_TRUNC('month', CURRENT_DATE)
               AND p.status_penjualan = 'Selesai' {$filterPenjualan}",
            $paramPenjualan
        )->getRowArray();

        $stok = $db->query(
            "SELECT COALESCE(SUM(s.jumlah) FILTER (WHERE s.lokasi = 'Toko'), 0) AS stok_toko,
                    COALESCE(SUM(s.jumlah) FILTER (WHERE s.lokasi = 'Gudang'), 0) AS stok_gudang,
                    COUNT(DISTINCT s.id_barang) AS jenis_barang
             FROM stok s WHERE 1 = 1 {$filterStok}",
            $paramStok
        )->getRowArray();

        $pesananHariIni = $db->query(
            "SELECT COUNT(*) AS jumlah,
                    COUNT(*) FILTER (WHERE p.sumber_pesanan ILIKE '%WhatsApp%') AS whatsapp,
                    COUNT(*) FILTER (WHERE p.sumber_pesanan NOT ILIKE '%WhatsApp%') AS online
             FROM pesanan p
             WHERE DATE(p.tanggal_pesanan) = CURRENT_DATE {$filterPesanan}",
            $paramPesanan
        )->getRowArray();

        return [
            'pendapatan_hari_ini' => (float) ($penjualan['pendapatan'] ?? 0),
            'jumlah_transaksi' => (int) ($penjualan['jumlah_transaksi'] ?? 0),
            'pesanan_aktif' => (int) ($pesanan['jumlah'] ?? 0),
            'stok_menipis' => (int) ($stokMenipis['jumlah'] ?? 0),
            'total_utang' => (float) ($utang['total'] ?? 0),
            'jumlah_pelanggan_berutang' => (int) ($utang['jumlah_pelanggan'] ?? 0),
            'total_barang' => (int) ($barang['jumlah'] ?? 0),
            'total_kategori' => (int) ($kategori['jumlah'] ?? 0),
            'total_pelanggan' => (int) ($pelanggan['jumlah'] ?? 0),
            'penjualan_bulan' => (float) ($penjualanBulan['total'] ?? 0),
            'stok_toko' => (float) ($stok['stok_toko'] ?? 0),
            'stok_gudang' => (float) ($stok['stok_gudang'] ?? 0),
            'jenis_barang_tersedia' => (int) ($stok['jenis_barang'] ?? 0),
            'pesanan_hari_ini' => (int) ($pesananHariIni['jumlah'] ?? 0),
            'pesanan_whatsapp_hari_ini' => (int) ($pesananHariIni['whatsapp'] ?? 0),
            'pesanan_online_hari_ini' => (int) ($pesananHariIni['online'] ?? 0),
        ];
    }

    public function getGrafikPenjualan(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'p');

        $rows = $this->db()->query(
            "SELECT DATE(p.tanggal_penjualan) AS tanggal,
                    COALESCE(SUM(p.total_belanja), 0) AS total,
                    COUNT(*) AS transaksi
             FROM penjualan p
             WHERE p.tanggal_penjualan >= CURRENT_DATE - INTERVAL '6 days'
               AND p.tanggal_penjualan < CURRENT_DATE + INTERVAL '1 day'
               AND p.status_penjualan = 'Selesai' {$filter}
             GROUP BY DATE(p.tanggal_penjualan)
             ORDER BY tanggal",
            $params
        )->getResultArray();

        $hasil = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = date('Y-m-d', strtotime("-{$i} days"));
            $hasil[$tanggal] = [
                'tanggal' => $tanggal,
                'total' => 0,
                'transaksi' => 0
            ];
        }

        foreach ($rows as $row) {
            $key = date('Y-m-d', strtotime($row['tanggal']));
            if (isset($hasil[$key])) {
                $hasil[$key]['total'] = (float) $row['total'];
                $hasil[$key]['transaksi'] = (int) $row['transaksi'];
            }
        }

        return array_values($hasil);
    }

    public function getPenjualanKategori(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'p');

        return $this->db()->query(
            "SELECT k.nama_kategori,
                    COALESCE(SUM(dp.subtotal), 0) AS total,
                    COALESCE(SUM(dp.jumlah), 0) AS jumlah
             FROM detail_penjualan dp
             JOIN penjualan p ON p.id_penjualan = dp.id_penjualan
             JOIN barang b ON b.id_barang = dp.id_barang
             JOIN kategori k ON k.id_kategori = b.id_kategori
             WHERE p.status_penjualan = 'Selesai'
               AND DATE_TRUNC('month', p.tanggal_penjualan) = DATE_TRUNC('month', CURRENT_DATE)
               {$filter}
             GROUP BY k.id_kategori, k.nama_kategori
             ORDER BY total DESC LIMIT 6",
            $params
        )->getResultArray();
    }

    public function getProdukTerlaris(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'p');

        return $this->db()->query(
            "SELECT b.nama_barang, b.kode_barang, k.nama_kategori,
                    COALESCE(SUM(dp.jumlah), 0) AS jumlah_terjual,
                    COALESCE(SUM(dp.subtotal), 0) AS total_penjualan
             FROM detail_penjualan dp
             JOIN penjualan p ON p.id_penjualan = dp.id_penjualan
             JOIN barang b ON b.id_barang = dp.id_barang
             LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
             WHERE p.status_penjualan = 'Selesai'
               AND DATE_TRUNC('month', p.tanggal_penjualan) = DATE_TRUNC('month', CURRENT_DATE)
               {$filter}
             GROUP BY b.id_barang, b.nama_barang, b.kode_barang, k.nama_kategori
             ORDER BY jumlah_terjual DESC LIMIT 5",
            $params
        )->getResultArray();
    }

    public function getProdukPerluPerhatian(?int $idToko = null): array
    {
        return $this->db()->query(
            "SELECT b.id_barang, b.kode_barang, b.nama_barang, b.stok_minimum,
                    k.nama_kategori, sa.singkatan,
                    COALESCE(SUM(s.jumlah), 0) AS stok_total,
                    COALESCE(SUM(s.jumlah) FILTER (WHERE s.lokasi = 'Toko'), 0) AS stok_toko,
                    COALESCE(SUM(s.jumlah) FILTER (WHERE s.lokasi = 'Gudang'), 0) AS stok_gudang
             FROM barang b
             JOIN kategori k ON k.id_kategori = b.id_kategori
             JOIN satuan sa ON sa.id_satuan = b.id_satuan
             LEFT JOIN stok s
                ON s.id_barang = b.id_barang
               AND (?::integer IS NULL OR s.id_toko = ?)
             WHERE b.status_aktif = TRUE
             GROUP BY b.id_barang, b.kode_barang, b.nama_barang, b.stok_minimum,
                      k.nama_kategori, sa.singkatan
             HAVING COALESCE(SUM(s.jumlah), 0) <= b.stok_minimum
             ORDER BY stok_total ASC LIMIT 8",
            [$idToko, $idToko]
        )->getResultArray();
    }

    public function getRingkasanStok(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 's');

        return $this->db()->query(
            "SELECT COALESCE(SUM(s.jumlah) FILTER (WHERE s.lokasi = 'Toko'), 0) AS stok_toko,
                    COALESCE(SUM(s.jumlah) FILTER (WHERE s.lokasi = 'Gudang'), 0) AS stok_gudang,
                    COUNT(DISTINCT s.id_barang) AS jenis_barang
             FROM stok s WHERE 1 = 1 {$filter}",
            $params
        )->getRowArray() ?? [];
    }

    public function getPesananTerbaru(?int $idToko = null, ?string $sumber = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'p');
        $filterSumber = '';

        if ($sumber === 'WhatsApp') {
            $filterSumber = " AND p.sumber_pesanan ILIKE '%WhatsApp%'";
        } elseif ($sumber === 'Online') {
            $filterSumber = " AND p.sumber_pesanan NOT ILIKE '%WhatsApp%'";
        }

        return $this->db()->query(
            "SELECT p.id_pesanan, p.kode_pesanan, p.sumber_pesanan,
                    p.tanggal_pesanan, p.status_pesanan, p.total_pesanan,
                    p.metode_pembayaran, p.status_pembayaran,
                    pl.nama_pelanggan, pl.no_hp
             FROM pesanan p
             LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
             WHERE 1 = 1 {$filter} {$filterSumber}
             ORDER BY p.tanggal_pesanan DESC LIMIT 5",
            $params
        )->getResultArray();
    }

    public function getUtangTerbaru(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'u');

        return $this->db()->query(
            "SELECT u.id_utang, u.tanggal_utang, u.jatuh_tempo,
                    u.total_utang, u.total_dibayar, u.sisa_utang,
                    u.status_utang, pl.nama_pelanggan, pl.no_hp
             FROM utang u
             JOIN pelanggan pl ON pl.id_pelanggan = u.id_pelanggan
             WHERE u.sisa_utang > 0 {$filter}
             ORDER BY u.tanggal_utang DESC LIMIT 5",
            $params
        )->getResultArray();
    }

    public function getPembelianTerbaru(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'pb');

        return $this->db()->query(
            "SELECT pb.id_pembelian, pb.no_faktur, pb.sumber_pembelian,
                    pb.tanggal_pembelian, pb.total_pembelian,
                    pb.status_pembayaran, sp.nama_supplier
             FROM pembelian pb
             LEFT JOIN supplier sp ON sp.id_supplier = pb.id_supplier
             WHERE 1 = 1 {$filter}
             ORDER BY pb.tanggal_pembelian DESC, pb.id_pembelian DESC LIMIT 5",
            $params
        )->getResultArray();
    }

    public function getBarangRusak(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'br');

        return $this->db()->query(
            "SELECT br.id_kerusakan, br.jenis, br.jumlah, br.tanggal_catat,
                    br.tindakan, br.nilai_kerugian, b.nama_barang, sa.singkatan
             FROM barang_rusak_kedaluwarsa br
             JOIN barang b ON b.id_barang = br.id_barang
             JOIN satuan sa ON sa.id_satuan = b.id_satuan
             WHERE 1 = 1 {$filter}
             ORDER BY br.tanggal_catat DESC LIMIT 5",
            $params
        )->getResultArray();
    }

    /**
     * log_aktivitas tidak menyimpan id_toko.
     * Untuk filter toko, aktivitas dihubungkan melalui penugasan aktif pengguna.
     */
    public function getAktivitasTerbaru(?int $idToko = null): array
    {
        $filter = '';
        $params = [];

        if ($idToko !== null) {
            $filter = " WHERE EXISTS (
                SELECT 1 FROM penugasan_toko pt
                WHERE pt.id_pengguna = l.id_pengguna
                  AND pt.id_toko = ?
            )";
            $params[] = $idToko;
        }

        return $this->db()->query(
            "SELECT l.aksi, l.nama_tabel, l.keterangan, l.created_at,
                    pg.nama_lengkap
             FROM log_aktivitas l
             LEFT JOIN pengguna pg ON pg.id_pengguna = l.id_pengguna
             {$filter}
             ORDER BY l.created_at DESC LIMIT 6",
            $params
        )->getResultArray();
    }

    /**
     * Total biaya operasional hari ini.
     */
    public function getPengeluaranHariIni(?int $idToko = null): float
    {
        [$filter, $params] = $this->filterToko($idToko, 'bo');

        $row = $this->db()->query(
            "SELECT COALESCE(SUM(bo.jumlah_biaya), 0) AS total
             FROM biaya_operasional bo
             WHERE bo.tanggal_biaya = CURRENT_DATE {$filter}",
            $params
        )->getRowArray();

        return (float) ($row['total'] ?? 0);
    }

    /**
     * Rekap kas yang ditampilkan secara langsung dari tabel transaksi.
     *
     * kas_awal dan kas_fisik tetap diisi manual pada rekap_kas_harian.
     * Penjualan, pembayaran utang, dan pengeluaran dihitung dari tabel
     * transaksi agar dashboard tidak bergantung pada proses sinkronisasi
     * tambahan yang berisiko membuat angka tercatat dua kali.
     *
     * Catatan: total_pengeluaran di sini mencakup biaya_operasional dan
     * jumlah_dibayar pada pembelian yang tanggal pembeliannya hari ini.
     * Karena tabel biaya_operasional tidak memiliki kolom metode pembayaran,
     * dan rekap belum memisahkan pembayaran utang tunai dengan QRIS,
     * selisih kas tetap dibaca dari nilai yang tersimpan di rekap_kas_harian.
     * Nilai selisih belum dihitung otomatis oleh fungsi ini.
     */
    public function getRekapKasHariIni(?int $idToko = null): array
    {
        $db = $this->db();

        $filterPenjualan = '';
        $filterPembayaranUtang = '';
        $filterBiaya = '';
        $filterPembelian = '';
        $filterRekap = '';
        $paramsPenjualan = [];
        $paramsPembayaranUtang = [];
        $paramsBiaya = [];
        $paramsPembelian = [];
        $paramsRekap = [];

        if ($idToko !== null) {
            $filterPenjualan = ' AND p.id_toko = ?';
            $filterPembayaranUtang = ' AND u.id_toko = ?';
            $filterBiaya = ' AND bo.id_toko = ?';
            $filterPembelian = ' AND pb.id_toko = ?';
            $filterRekap = ' AND rk.id_toko = ?';

            $paramsPenjualan[] = $idToko;
            $paramsPembayaranUtang[] = $idToko;
            $paramsBiaya[] = $idToko;
            $paramsPembelian[] = $idToko;
            $paramsRekap[] = $idToko;
        }

        $penjualan = $db->query(
            "SELECT
                COALESCE(SUM(GREATEST(p.jumlah_bayar - p.kembalian, 0)) FILTER (
                    WHERE LOWER(p.metode_pembayaran) = 'tunai'
                ), 0) AS total_tunai,
                COALESCE(SUM(p.jumlah_bayar) FILTER (
                    WHERE LOWER(p.metode_pembayaran) = 'qris'
                ), 0) AS total_qris
             FROM penjualan p
             WHERE DATE(p.tanggal_penjualan) = CURRENT_DATE
               AND p.status_penjualan = 'Selesai'
               {$filterPenjualan}",
            $paramsPenjualan
        )->getRowArray() ?? [];

        $pembayaranUtang = $db->query(
            "SELECT
                COALESCE(SUM(pu.jumlah_bayar), 0) AS total
             FROM pembayaran_utang pu
             JOIN utang u ON u.id_utang = pu.id_utang
             WHERE DATE(pu.tanggal_bayar) = CURRENT_DATE
               {$filterPembayaranUtang}",
            $paramsPembayaranUtang
        )->getRowArray() ?? [];

        $biaya = $db->query(
            "SELECT COALESCE(SUM(bo.jumlah_biaya), 0) AS total
             FROM biaya_operasional bo
             WHERE bo.tanggal_biaya = CURRENT_DATE
               {$filterBiaya}",
            $paramsBiaya
        )->getRowArray() ?? [];

        $pembelian = $db->query(
            "SELECT COALESCE(SUM(COALESCE(pb.jumlah_dibayar, 0)), 0) AS total
             FROM pembelian pb
             WHERE pb.tanggal_pembelian = CURRENT_DATE
               {$filterPembelian}",
            $paramsPembelian
        )->getRowArray() ?? [];

        $rekapManual = $db->query(
            "SELECT
                COALESCE(SUM(rk.kas_awal), 0) AS kas_awal,
                COALESCE(SUM(rk.kas_fisik), 0) AS kas_fisik,
                COALESCE(SUM(rk.selisih_kas), 0) AS selisih_kas,
                COALESCE(STRING_AGG(rk.catatan, '; '), '') AS catatan
             FROM rekap_kas_harian rk
             WHERE rk.tanggal_rekap = CURRENT_DATE
               {$filterRekap}",
            $paramsRekap
        )->getRowArray() ?? [];

        $totalTunai = (float) ($penjualan['total_tunai'] ?? 0);
        $totalQris = (float) ($penjualan['total_qris'] ?? 0);
        $totalBayarUtang = (float) ($pembayaranUtang['total'] ?? 0);
        $totalPengeluaran = (float) ($biaya['total'] ?? 0)
            + (float) ($pembelian['total'] ?? 0);

        return [
            'kas_awal' => (float) ($rekapManual['kas_awal'] ?? 0),
            'total_penjualan_tunai' => $totalTunai,
            'total_penjualan_qris' => $totalQris,
            'total_bayar_utang' => $totalBayarUtang,
            'total_pengeluaran' => $totalPengeluaran,
            'kas_fisik' => (float) ($rekapManual['kas_fisik'] ?? 0),
            'selisih_kas' => (float) ($rekapManual['selisih_kas'] ?? 0),
            'catatan' => (string) ($rekapManual['catatan'] ?? ''),
        ];
    }

    public function getPembayaranUtangHariIni(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'u');

        return $this->db()->query(
            "SELECT COALESCE(SUM(pu.jumlah_bayar), 0) AS total,
                    COUNT(DISTINCT pu.id_utang) AS jumlah_utang
             FROM pembayaran_utang pu
             JOIN utang u ON u.id_utang = pu.id_utang
             WHERE DATE(pu.tanggal_bayar) = CURRENT_DATE {$filter}",
            $params
        )->getRowArray() ?? [];
    }

    public function getSumberPesanan(?int $idToko = null): array
    {
        [$filter, $params] = $this->filterToko($idToko, 'p');

        return $this->db()->query(
            "SELECT p.sumber_pesanan, COUNT(*) AS jumlah
             FROM pesanan p
             WHERE DATE(p.tanggal_pesanan) = CURRENT_DATE {$filter}
             GROUP BY p.sumber_pesanan
             ORDER BY jumlah DESC",
            $params
        )->getResultArray();
    }
}
