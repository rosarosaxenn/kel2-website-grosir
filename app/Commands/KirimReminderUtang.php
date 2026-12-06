<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Services;

class KirimReminderUtang extends BaseCommand
{
    protected $group       = 'Utang';
    protected $name        = 'utang:kirim-reminder';
    protected $description = 'Mengirim pengingat email utang pelanggan pada jadwal H-3 dan H-1.';

    public function run(array $params)
    {
        $db = db_connect();

        // Jadwal yang telah lewat tidak dikirim sekaligus pada hari berikutnya.
        $db->query(
            "UPDATE reminder_utang
             SET status_kirim = 'Dibatalkan',
                 pesan_error = 'Tanggal pengingat telah lewat.'
             WHERE status_kirim = 'Menunggu'
               AND tanggal_kirim::date < CURRENT_DATE"
        );

        $rows = $db->query(
            "SELECT r.id_reminder, r.id_utang, r.jenis_reminder,
                    r.email_tujuan, u.id_penjualan, u.jatuh_tempo, u.sisa_utang,
                    p.nama_pelanggan, j.no_nota
             FROM reminder_utang r
             JOIN utang u ON u.id_utang = r.id_utang
             JOIN pelanggan p ON p.id_pelanggan = u.id_pelanggan
             JOIN penjualan j ON j.id_penjualan = u.id_penjualan
             WHERE r.status_kirim = 'Menunggu'
               AND r.tanggal_kirim::date = CURRENT_DATE
               AND r.email_tujuan IS NOT NULL
               AND r.email_tujuan <> ''
               AND u.sisa_utang > 0
               AND u.status_utang <> 'Lunas'
             ORDER BY r.tanggal_kirim, r.id_reminder"
        )->getResultArray();

        $email = Services::email();
        $berhasil = 0;
        $gagal = 0;

        foreach ($rows as $row) {
            $idReminder = (int) $row['id_reminder'];

            try {
                if (!filter_var($row['email_tujuan'], FILTER_VALIDATE_EMAIL)) {
                    throw new \RuntimeException('Alamat email pelanggan tidak valid.');
                }

                // Ambil nama produk untuk nota utang yang sedang diingatkan.
                $produk = $db->query(
                    'SELECT d.jumlah, d.harga_satuan, d.subtotal,
                            b.nama_barang, s.singkatan
                     FROM detail_penjualan d
                     JOIN barang b ON b.id_barang = d.id_barang
                     JOIN satuan s ON s.id_satuan = b.id_satuan
                     WHERE d.id_penjualan = ?
                     ORDER BY d.id_detail_penjualan',
                    [(int) $row['id_penjualan']]
                )->getResultArray();

                $email->clear(true);
                $email->setTo($row['email_tujuan']);
                $email->setSubject('Pengingat Pembayaran Utang Grosir Bu Dewi');

                $namaPelanggan = esc($row['nama_pelanggan']);
                $jenisReminder = esc($row['jenis_reminder']);
                $noNota = esc($row['no_nota']);
                $jatuhTempo = date('d-m-Y', strtotime($row['jatuh_tempo']));
                $sisaUtang = 'Rp' . number_format((float) $row['sisa_utang'], 0, ',', '.');

                $barisProduk = '';
                foreach ($produk as $item) {
                    $namaProduk = esc($item['nama_barang']);
                    $jumlah = rtrim(rtrim(number_format((float) $item['jumlah'], 3, ',', '.'), '0'), ',');
                    $satuan = esc($item['singkatan']);
                    $harga = 'Rp' . number_format((float) $item['harga_satuan'], 0, ',', '.');
                    $subtotal = 'Rp' . number_format((float) $item['subtotal'], 0, ',', '.');

                    $barisProduk .= "<tr>
                        <td style='padding:8px;border:1px solid #ddd'>{$namaProduk}</td>
                        <td style='padding:8px;border:1px solid #ddd;text-align:center'>{$jumlah} {$satuan}</td>
                        <td style='padding:8px;border:1px solid #ddd;text-align:right'>{$harga}</td>
                        <td style='padding:8px;border:1px solid #ddd;text-align:right'>{$subtotal}</td>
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
                         </tr></thead><tbody>{$barisProduk}</tbody>
                       </table>"
                    : '<p>Rincian produk tidak tersedia.</p>';

                $pesan = "
                    <h2>Pengingat Pembayaran Utang</h2>
                    <p>Yth. {$namaPelanggan},</p>
                    <p>Ini adalah pengingat pembayaran utang Anda di Grosir Bu Dewi ({$jenisReminder}).</p>
                    <p>Nomor nota: <strong>{$noNota}</strong></p>
                    {$tabelProduk}
                    <p>Sisa utang: <strong>{$sisaUtang}</strong></p>
                    <p>Tanggal jatuh tempo: <strong>{$jatuhTempo}</strong></p>
                    <p>Pembayaran dapat dilakukan langsung di toko.</p>
                    <p>Terima kasih.</p>
                ";

                $email->setMessage($pesan);

                if (!$email->send()) {
                    throw new \RuntimeException(
                        strip_tags((string) $email->printDebugger(['headers']))
                    );
                }

                $db->table('reminder_utang')
                    ->where('id_reminder', $idReminder)
                    ->where('status_kirim', 'Menunggu')
                    ->update([
                        'status_kirim' => 'Terkirim',
                        'pesan_error' => null,
                    ]);

                $berhasil++;
            } catch (\Throwable $e) {
                $db->table('reminder_utang')
                    ->where('id_reminder', $idReminder)
                    ->where('status_kirim', 'Menunggu')
                    ->update([
                        'status_kirim' => 'Gagal',
                        'pesan_error' => mb_substr($e->getMessage(), 0, 4000),
                    ]);

                log_message(
                    'error',
                    'Pengiriman reminder utang ID ' . $idReminder . ' gagal: ' . $e->getMessage()
                );

                $gagal++;
            }
        }

        CLI::write('Jumlah reminder diproses: ' . count($rows));
        CLI::write('Berhasil dikirim: ' . $berhasil);
        CLI::write('Gagal dikirim: ' . $gagal);
    }
}
