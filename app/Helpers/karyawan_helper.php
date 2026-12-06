<?php

/** Format rupiah: 2450000 -> Rp2.450.000 */
function kry_rp($n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

/** Satu nilai dari query; kalau gagal kembalikan 0 (dashboard tetap tampil). */
function kry_scalar(string $sql, array $bind = []): float
{
    try {
        $row = db_connect()->query($sql, $bind)->getRowArray();
        return $row ? (float) array_values($row)[0] : 0;
    } catch (\Throwable $e) {
        log_message('error', 'kry_scalar: ' . $e->getMessage());
        return 0;
    }
}

/** Beberapa baris dari query; kalau gagal kembalikan array kosong. */
function kry_rows(string $sql, array $bind = []): array
{
    try {
        return db_connect()->query($sql, $bind)->getResultArray();
    } catch (\Throwable $e) {
        log_message('error', 'kry_rows: ' . $e->getMessage());
        return [];
    }
}

/** Toko tempat karyawan yang login ditugaskan (default toko 1). */
function kry_toko_id(): int
{
    static $id = null;
    if ($id === null) {
        $id = (int) kry_scalar(
            'SELECT id_toko FROM penugasan_toko WHERE id_pengguna = ? AND status_aktif = TRUE ORDER BY tanggal_mulai DESC LIMIT 1',
            [(int) session('id_pengguna')]
        ) ?: 1;
    }
    return $id;
}

/** Jumlah untuk badge sidebar + peringatan. */
function kry_hitungan(): array
{
    static $h = null;
    if ($h !== null) {
        return $h;
    }
    $t = kry_toko_id();
    $join = "LEFT JOIN stok st ON st.id_barang = b.id_barang AND st.id_toko = $t AND st.lokasi = 'Toko'";
    return $h = [
        'menipis' => (int) kry_scalar("SELECT COUNT(*) FROM barang b $join WHERE b.status_aktif AND b.stok_minimum > 0 AND COALESCE(st.jumlah,0) <= b.stok_minimum"),
        'kosong'  => (int) kry_scalar("SELECT COUNT(*) FROM barang b $join WHERE b.status_aktif AND COALESCE(st.jumlah,0) = 0"),
        'online'  => (int) kry_scalar("SELECT COUNT(*) FROM pesanan WHERE id_toko = $t AND status_pesanan = 'Menunggu Konfirmasi'"),
        'wa'      => (int) kry_scalar("SELECT COUNT(*) FROM pesan_whatsapp WHERE id_toko = $t AND arah_pesan = 'Masuk' AND status_proses = 'Baru'"),
    ];
}