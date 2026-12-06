<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        helper('karyawan');

        // ID toko diambil dari session karyawan yang sedang login.
        $t = (int) kry_toko_id();

        // Ringkasan penjualan hari ini.
        $jual = kry_rows(
            "SELECT COALESCE(SUM(total_belanja),0) AS total,
                    COUNT(*) AS jumlah,
                    MIN(tanggal_penjualan) AS pertama,
                    MAX(tanggal_penjualan) AS terakhir
             FROM penjualan
             WHERE id_toko = ?
               AND status_penjualan = 'Selesai'
               AND tanggal_penjualan::date = CURRENT_DATE",
            [$t]
        )[0] ?? [
            'total' => 0,
            'jumlah' => 0,
            'pertama' => null,
            'terakhir' => null
        ];

        // Rata-rata transaksi per jam sejak transaksi pertama hari ini.
        $perJam = 0;

        if ((int) $jual['jumlah'] > 0 && $jual['pertama']) {
            $jam = max(1, (time() - strtotime($jual['pertama'])) / 3600);
            $perJam = round($jual['jumlah'] / $jam, 1);
        }

        // Metode pembayaran yang benar-benar digunakan hari ini.
        $metode = array_column(
            kry_rows(
                "SELECT DISTINCT metode_pembayaran AS m
                 FROM penjualan
                 WHERE id_toko = ?
                   AND status_penjualan = 'Selesai'
                   AND tanggal_penjualan::date = CURRENT_DATE
                 ORDER BY 1",
                [$t]
            ),
            'm'
        );

        // Rentang grafik.
        $rentang = in_array(
            $this->request->getGet('rentang'),
            ['kemarin', '7-hari'],
            true
        ) ? $this->request->getGet('rentang') : 'hari-ini';

        $grafik = [];

        if ($rentang === '7-hari') {
            $map = array_column(
                kry_rows(
                    "SELECT tanggal_penjualan::date AS k,
                            SUM(total_belanja) AS v,
                            COUNT(*) AS n
                     FROM penjualan
                     WHERE id_toko = ?
                       AND status_penjualan = 'Selesai'
                       AND tanggal_penjualan::date >= CURRENT_DATE - 6
                     GROUP BY 1",
                    [$t]
                ),
                null,
                'k'
            );

            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i day"));

                $grafik[] = [
                    'label' => date('d/m', strtotime($d)),
                    'total' => (float) ($map[$d]['v'] ?? 0),
                    'trx' => (int) ($map[$d]['n'] ?? 0),
                ];
            }
        } else {
            $geser = $rentang === 'kemarin' ? 1 : 0;

            $map = array_column(
                kry_rows(
                    "SELECT EXTRACT(HOUR FROM tanggal_penjualan)::int AS k,
                            SUM(total_belanja) AS v,
                            COUNT(*) AS n
                     FROM penjualan
                     WHERE id_toko = ?
                       AND status_penjualan = 'Selesai'
                       AND tanggal_penjualan::date = CURRENT_DATE - ?
                     GROUP BY 1",
                    [$t, $geser]
                ),
                null,
                'k'
            );

            // Jam yang belum terjadi tidak ditampilkan pada grafik hari ini.
            $akhir = $rentang === 'hari-ini'
                ? max(6, min(21, (int) date('G')))
                : 21;

            for ($jamKe = 6; $jamKe <= $akhir; $jamKe++) {
                $grafik[] = [
                    'label' => sprintf('%02d:00', $jamKe),
                    'total' => (float) ($map[$jamKe]['v'] ?? 0),
                    'trx' => (int) ($map[$jamKe]['n'] ?? 0),
                ];
            }
        }

        // Ringkasan grafik dihitung dari data grafik yang sama.
        $totalGrafik = array_sum(array_column($grafik, 'total'));
        $trxGrafik = array_sum(array_column($grafik, 'trx'));

        // Join stok toko dan gudang untuk toko karyawan.
        $stokJoin = "LEFT JOIN stok st
                         ON st.id_barang = b.id_barang
                        AND st.id_toko = $t
                        AND st.lokasi = 'Toko'
                     LEFT JOIN stok sg
                         ON sg.id_barang = b.id_barang
                        AND sg.id_toko = $t
                        AND sg.lokasi = 'Gudang'";

        return view('karyawan/dashboard/index', [
            'title' => 'Dashboard',
            'aktif' => 'dashboard',

            'jual' => $jual,
            'per_jam' => $perJam,
            'metode' => $metode,

            'rentang' => $rentang,
            'grafik' => $grafik,
            'kurva' => $this->buatKurva($grafik),

            'ringkas_grafik' => [
                'total' => $totalGrafik,
                'trx' => $trxGrafik,
                'rata' => $trxGrafik > 0
                    ? $totalGrafik / $trxGrafik
                    : 0,
            ],

            // Empat pesanan online terbaru.
            'online' => kry_rows(
                "SELECT ps.kode_pesanan,
                        pl.nama_pelanggan,
                        ps.total_pesanan,
                        ps.status_pesanan,
                        ps.tanggal_pesanan,
                        (
                            SELECT COUNT(*)
                            FROM detail_pesanan d
                            WHERE d.id_pesanan = ps.id_pesanan
                        ) AS item
                 FROM pesanan ps
                 JOIN pelanggan pl
                   ON pl.id_pelanggan = ps.id_pelanggan
                 WHERE ps.id_toko = ?
                 ORDER BY ps.tanggal_pesanan DESC
                 LIMIT 4",
                [$t]
            ),

            'online_hari_ini' => (int) kry_scalar(
                "SELECT COUNT(*)
                 FROM pesanan
                 WHERE id_toko = $t
                   AND tanggal_pesanan::date = CURRENT_DATE"
            ),

            // Empat pesan WhatsApp masuk terbaru.
            'chat' => kry_rows(
                "SELECT nomor_wa,
                        isi_pesan,
                        waktu_pesan,
                        status_proses
                 FROM pesan_whatsapp
                 WHERE id_toko = ?
                   AND arah_pesan = 'Masuk'
                 ORDER BY waktu_pesan DESC
                 LIMIT 4",
                [$t]
            ),

            'wa_hari_ini' => (int) kry_scalar(
                "SELECT COUNT(*)
                 FROM pesan_whatsapp
                 WHERE id_toko = $t
                   AND arah_pesan = 'Masuk'
                   AND waktu_pesan::date = CURRENT_DATE"
            ),

            // Lima barang dengan posisi stok toko paling kritis.
            'stok' => kry_rows(
                "SELECT b.kode_barang,
                        b.nama_barang,
                        b.stok_minimum,
                        k.nama_kategori,
                        sa.singkatan,
                        COALESCE(st.jumlah,0) AS stok_toko,
                        COALESCE(sg.jumlah,0) AS stok_gudang
                 FROM barang b
                 JOIN kategori k
                   ON k.id_kategori = b.id_kategori
                 JOIN satuan sa
                   ON sa.id_satuan = b.id_satuan
                 $stokJoin
                 WHERE b.status_aktif
                 ORDER BY (COALESCE(st.jumlah,0) - b.stok_minimum) ASC
                 LIMIT 5"
            ),

            // Tiga barang paling kritis untuk informasi notifikasi.
            'menipis_detail' => kry_rows(
                "SELECT b.nama_barang,
                        sa.singkatan,
                        COALESCE(st.jumlah,0) AS stok_toko
                 FROM barang b
                 JOIN satuan sa
                   ON sa.id_satuan = b.id_satuan
                 $stokJoin
                 WHERE b.status_aktif
                   AND b.stok_minimum > 0
                   AND COALESCE(st.jumlah,0) <= b.stok_minimum
                 ORDER BY (COALESCE(st.jumlah,0) - b.stok_minimum) ASC
                 LIMIT 3"
            ),

            'jenis_toko' => (int) kry_scalar(
                "SELECT COUNT(*)
                 FROM stok
                 WHERE id_toko = $t
                   AND lokasi = 'Toko'"
            ),

            'jenis_gudang' => (int) kry_scalar(
                "SELECT COUNT(*)
                 FROM stok
                 WHERE id_toko = $t
                   AND lokasi = 'Gudang'"
            ),

            'gudang_menipis' => (int) kry_scalar(
                "SELECT COUNT(*)
                 FROM barang b
                 $stokJoin
                 WHERE b.status_aktif
                   AND b.stok_minimum > 0
                   AND COALESCE(sg.jumlah,0) <= b.stok_minimum"
            ),

            'gudang_kosong' => (int) kry_scalar(
                "SELECT COUNT(*)
                 FROM barang b
                 $stokJoin
                 WHERE b.status_aktif
                   AND COALESCE(sg.jumlah,0) = 0"
            ),

            // Lima transaksi kasir terbaru.
            'transaksi' => kry_rows(
                "SELECT p.no_nota,
                        p.tanggal_penjualan,
                        p.total_belanja,
                        p.metode_pembayaran,
                        p.status_penjualan,
                        COALESCE(
                            pl.nama_pelanggan,
                            'Pembeli Langsung (Umum)'
                        ) AS nama,
                        (
                            SELECT COUNT(*)
                            FROM detail_penjualan d
                            WHERE d.id_penjualan = p.id_penjualan
                        ) AS item
                 FROM penjualan p
                 LEFT JOIN pelanggan pl
                   ON pl.id_pelanggan = p.id_pelanggan
                 WHERE p.id_toko = ?
                 ORDER BY p.tanggal_penjualan DESC
                 LIMIT 5",
                [$t]
            ),
        ]);
    }

    /**
     * Mengubah data grafik menjadi path SVG kurva halus.
     * Ukuran kanvas: 1000 x 240.
     */
    private function buatKurva(array $grafik): array
    {
        $n = count($grafik);
        $maks = $n ? max(array_column($grafik, 'total')) : 0;

        $lebar = 1000;
        $tinggi = 240;
        $dasar = 225;
        $atas = 40;

        $titik = [];
        $puncak = null;

        foreach (array_values($grafik) as $i => $g) {
            $x = $n > 1
                ? $i / ($n - 1) * $lebar
                : $lebar / 2;

            $y = $maks > 0
                ? $dasar - ($g['total'] / $maks) * ($dasar - $atas)
                : $dasar;

            $titik[] = [
                'x' => round($x, 2),
                'y' => round($y, 2),
                'kiri' => round($x / $lebar * 100, 2),
                'atas' => round($y / $tinggi * 100, 2),
            ];

            if ($maks > 0 && $puncak === null && $g['total'] == $maks) {
                $puncak = $i;
            }
        }

        // Kurva Bezier dengan titik kontrol horizontal.
        $garis = '';

        foreach ($titik as $i => $p) {
            if ($i === 0) {
                $garis = "M{$p['x']},{$p['y']}";
                continue;
            }

            $q = $titik[$i - 1];
            $m = round(($q['x'] + $p['x']) / 2, 2);

            $garis .= " C{$m},{$q['y']} {$m},{$p['y']} {$p['x']},{$p['y']}";
        }

        $area = $n > 1
            ? $garis
                . " L{$titik[$n - 1]['x']},{$tinggi}"
                . " L{$titik[0]['x']},{$tinggi} Z"
            : '';

        return [
            'titik' => $titik,
            'garis' => $garis,
            'area' => $area,
            'puncak' => $puncak,
            'langkah' => $n > 10 ? 2 : 1,
        ];
    }
}
