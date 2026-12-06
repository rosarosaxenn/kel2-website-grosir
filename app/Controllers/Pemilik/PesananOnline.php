<?php

namespace App\Controllers\Pemilik;

use App\Controllers\BaseController;

class PesananOnline extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Halaman utama pesanan online.
     */
    public function index()
    {
        $db = $this->db;

        $keyword = trim((string) $this->request->getGet('q'));
        $status = trim((string) $this->request->getGet('status'));
        $detailId = $this->request->getGet('detail');

        $builder = $db->table('pesanan p')
            ->select('
                p.*,
                pl.nama_pelanggan,
                pl.no_hp,
                pl.email
            ')
            ->join(
                'pelanggan pl',
                'pl.id_pelanggan = p.id_pelanggan',
                'left'
            )
            ->where('LOWER(p.sumber_pesanan)', 'website')
            ->orderBy('p.tanggal_pesanan', 'DESC');

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('p.kode_pesanan', $keyword)
                ->orLike('pl.nama_pelanggan', $keyword)
                ->orLike('pl.no_hp', $keyword)
                ->groupEnd();
        }

        if ($status !== '') {
            $builder->where('p.status_pesanan', $status);
        }

        $pesanan = $builder->get()->getResultArray();

        // Ringkasan status pesanan.
        $ringkasan = [
            'baru' => 0,
            'menunggu' => 0,
            'proses' => 0,
            'siap' => 0,
            'selesai' => 0,
            'dibatalkan' => 0,
        ];

        foreach ($pesanan as $item) {
            $st = strtolower(trim($item['status_pesanan'] ?? ''));

            if (str_contains($st, 'menunggu')) {
                $ringkasan['menunggu']++;
                $ringkasan['baru']++;
            } elseif (str_contains($st, 'proses')) {
                $ringkasan['proses']++;
            } elseif (str_contains($st, 'siap')) {
                $ringkasan['siap']++;
            } elseif (str_contains($st, 'selesai')) {
                $ringkasan['selesai']++;
            } elseif (str_contains($st, 'batal')) {
                $ringkasan['dibatalkan']++;
            }
        }

        // Jika tidak ada detail yang dipilih, pilih pesanan pertama.
        if (!$detailId && !empty($pesanan)) {
            $detailId = $pesanan[0]['id_pesanan'];
        }

        $pesananAktif = null;
        $detailPesanan = [];

        if ($detailId) {
            $pesananAktif = $db->table('pesanan p')
                ->select('
                    p.*,
                    pl.nama_pelanggan,
                    pl.no_hp,
                    pl.email,
                    pl.alamat
                ')
                ->join(
                    'pelanggan pl',
                    'pl.id_pelanggan = p.id_pelanggan',
                    'left'
                )
                ->where('p.id_pesanan', $detailId)
                ->get()
                ->getRowArray();

            if ($pesananAktif) {
                $detailPesanan = $db->table('detail_pesanan dp')
                    ->select('
                        dp.*,
                        b.nama_barang,
                        b.kode_barang,
                        s.nama_satuan AS satuan,
                        s.singkatan AS singkatan_satuan
                    ')
                    ->join(
                        'barang b',
                        'b.id_barang = dp.id_barang',
                        'left'
                    )
                    ->join(
                        'satuan s',
                        's.id_satuan = b.id_satuan',
                        'left'
                    )
                    ->where('dp.id_pesanan', $detailId)
                    ->orderBy('dp.id_detail_pesanan', 'ASC')
                    ->get()
                    ->getResultArray();

                // Ambil stok tersedia per barang di toko pesanan.
                foreach ($detailPesanan as &$baris) {
                    $stok = $db->table('stok')
                        ->selectSum('jumlah', 'total_stok')
                        ->where('id_toko', $pesananAktif['id_toko'])
                        ->where('id_barang', $baris['id_barang'])
                        ->get()
                        ->getRowArray();

                    $baris['stok_tersedia'] =
                        (float) ($stok['total_stok'] ?? 0);
                }
                unset($baris);
            }
        }

        return view('pemilik/pesanan-online/index', [
            'pesanan' => $pesanan,
            'ringkasan' => $ringkasan,
            'pesananAktif' => $pesananAktif,
            'detailPesanan' => $detailPesanan,
            'keyword' => $keyword,
            'statusFilter' => $status,
        ]);
    }



    /**
     * Cetak lembar pengambilan pesanan dalam format struk PDF menggunakan Dompdf.
     */
    public function cetakLembarAmbil($id)
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            log_message('error', 'Dompdf belum tersedia untuk cetak lembar ambil.');
            return redirect()->back()->with('error', 'Library Dompdf belum terpasang. Jalankan composer require dompdf/dompdf.');
        }

        $pesanan = $this->db->table('pesanan p')
            ->select('p.*, pl.nama_pelanggan, pl.no_hp, pl.alamat, pl.email')
            ->join('pelanggan pl', 'pl.id_pelanggan = p.id_pelanggan', 'left')
            ->where('p.id_pesanan', (int) $id)
            ->where('LOWER(p.sumber_pesanan)', 'website')
            ->get()
            ->getRowArray();

        if (!$pesanan) {
            return redirect()->to(site_url('pemilik/pesanan-online'))
                ->with('error', 'Pesanan tidak ditemukan atau bukan pesanan online.');
        }

        $detail = $this->db->table('detail_pesanan dp')
            ->select('dp.*, b.nama_barang, b.kode_barang, s.singkatan AS satuan')
            ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
            ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
            ->where('dp.id_pesanan', (int) $id)
            ->orderBy('dp.id_detail_pesanan', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($detail)) {
            return redirect()->to(site_url('pemilik/pesanan-online?detail=' . (int) $id))
                ->with('error', 'Detail barang pesanan tidak ditemukan.');
        }

        $esc = static fn($value) => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
        $rupiah = static fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $tanggal = !empty($pesanan['tanggal_pesanan'])
            ? date('d/m/Y H:i', strtotime($pesanan['tanggal_pesanan']))
            : '-';

        $barisBarang = '';
        foreach ($detail as $item) {
            $jumlah = rtrim(rtrim(number_format((float) $item['jumlah'], 2, ',', '.'), '0'), ',');
            $satuan = trim((string) ($item['satuan'] ?? ''));
            $nama = $esc($item['nama_barang'] ?? 'Barang');
            $sku = $esc($item['kode_barang'] ?? '-');
            $harga = $rupiah($item['harga_satuan'] ?? 0);
            $subtotal = $rupiah($item['subtotal'] ?? ((float) ($item['jumlah'] ?? 0) * (float) ($item['harga_satuan'] ?? 0)));

            $barisBarang .= '
                <div class="item">
                    <div class="item-name">' . $nama . '</div>
                    <div class="muted">SKU: ' . $sku . '</div>
                    <div class="item-calc">
                        <span>' . $jumlah . ($satuan !== '' ? ' ' . $esc($satuan) : '') . ' x ' . $harga . '</span>
                        <strong>' . $subtotal . '</strong>
                    </div>
                </div>';
        }

        $total = $rupiah($pesanan['total_pesanan'] ?? 0);
        $kode = $esc($pesanan['kode_pesanan'] ?? ('ORD-' . $id));
        $namaPelanggan = $esc($pesanan['nama_pelanggan'] ?? '-');
        $noHp = $esc($pesanan['no_hp'] ?? '-');
        $metode = $esc($pesanan['metode_pembayaran'] ?? '-');
        $statusBayar = $esc($pesanan['status_pembayaran'] ?? '-');
        $statusPesanan = $esc($pesanan['status_pesanan'] ?? '-');
        $alamat = trim((string) ($pesanan['alamat'] ?? ''));
        $catatan = trim((string) ($pesanan['catatan_pelanggan'] ?? ''));

        $html = '<!DOCTYPE html>
        <html lang="id"><head><meta charset="UTF-8"><style>
            @page { margin: 5mm 4mm; }
            * { box-sizing: border-box; }
            body { font-family: DejaVu Sans, sans-serif; color: #222; font-size: 9px; margin: 0; }
            .receipt { width: 100%; }
            .center { text-align: center; }
            .brand { font-size: 15px; font-weight: bold; letter-spacing: .4px; color: #30216f; }
            .tagline { font-size: 8px; color: #555; margin-top: 3px; }
            .rule { border-top: 1px dashed #555; margin: 8px 0; }
            .title { font-size: 11px; font-weight: bold; text-align: center; margin: 8px 0; }
            .row { width: 100%; margin: 3px 0; }
            .row:after { content: ""; display: block; clear: both; }
            .left { float: left; width: 42%; color: #555; }
            .right { float: right; width: 58%; text-align: right; font-weight: bold; }
            .item { padding: 6px 0; border-bottom: 1px dotted #aaa; }
            .item-name { font-size: 9px; font-weight: bold; }
            .muted { font-size: 7px; color: #666; margin-top: 2px; }
            .item-calc { margin-top: 4px; width: 100%; }
            .item-calc span { display: inline-block; width: 62%; font-size: 8px; }
            .item-calc strong { display: inline-block; width: 36%; text-align: right; font-size: 8px; }
            .total { font-size: 12px; font-weight: bold; color: #30216f; }
            .note { font-size: 8px; line-height: 1.5; }
            .footer { text-align: center; font-size: 8px; line-height: 1.5; margin-top: 10px; }
            .status { text-align: center; border: 1px solid #30216f; padding: 5px; font-weight: bold; margin: 8px 0; }
        </style></head><body><div class="receipt">
            <div class="center">
                <div class="brand">GROSIR BU DEWI</div>
                <div class="tagline">LEMBAR PENGAMBILAN PESANAN</div>
            </div>
            <div class="rule"></div>
            <div class="center"><strong>' . $kode . '</strong><br>' . $esc($tanggal) . ' WIB</div>
            <div class="rule"></div>
            <div class="row"><span class="left">Pelanggan</span><span class="right">' . $namaPelanggan . '</span></div>
            <div class="row"><span class="left">WhatsApp</span><span class="right">' . $noHp . '</span></div>
            ' . ($alamat !== '' ? '<div class="row"><span class="left">Alamat</span><span class="right">' . $esc($alamat) . '</span></div>' : '') . '
            <div class="rule"></div>
            <div class="title">RINCIAN BARANG</div>
            ' . $barisBarang . '
            <div class="rule"></div>
            <div class="row"><span class="left">TOTAL PESANAN</span><span class="right total">' . $total . '</span></div>
            <div class="rule"></div>
            <div class="row"><span class="left">Pembayaran</span><span class="right">' . $metode . '</span></div>
            <div class="row"><span class="left">Status Bayar</span><span class="right">' . $statusBayar . '</span></div>
            <div class="status">STATUS: ' . $statusPesanan . '</div>
            ' . ($catatan !== '' ? '<div class="note"><strong>Catatan pelanggan:</strong><br>' . nl2br($esc($catatan)) . '</div><div class="rule"></div>' : '') . '
            <div class="footer">
                Tunjukkan lembar ini kepada petugas saat pengambilan barang.<br>
                Terima kasih telah berbelanja di Grosir Bu Dewi.
            </div>
        </div></body></html>';

        $dompdf = new \Dompdf\Dompdf([
            'isRemoteEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ]);
        $dompdf->loadHtml($html, 'UTF-8');
        // Ukuran struk 80 mm, panjang 200 mm.
        $dompdf->setPaper([0, 0, 226.77, 566.93]);
        $dompdf->render();
        $dompdf->stream('Lembar_Ambil_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($pesanan['kode_pesanan'] ?? $id)) . '.pdf', [
            'Attachment' => true,
        ]);
        exit;
    }

    /**
     * Ekspor laporan pesanan online ke PDF menggunakan Dompdf.
     * Filter pencarian dan status mengikuti filter pada halaman.
     */
    public function ekspor()
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            log_message('error', 'Dompdf belum tersedia. Jalankan composer require dompdf/dompdf.');
            return redirect()->back()->with('error', 'Library Dompdf belum terpasang. Jalankan composer require dompdf/dompdf.');
        }

        $keyword = trim((string) $this->request->getGet('q'));
        $status = trim((string) $this->request->getGet('status'));

        $builder = $this->db->table('pesanan p')
            ->select('p.id_pesanan, p.kode_pesanan, p.tanggal_pesanan, p.sumber_pesanan,
                      p.status_pesanan, p.metode_pembayaran, p.status_pembayaran,
                      p.total_pesanan, pl.nama_pelanggan, pl.no_hp')
            ->join('pelanggan pl', 'pl.id_pelanggan = p.id_pelanggan', 'left')
            ->where('LOWER(p.sumber_pesanan)', 'website')
            ->orderBy('p.tanggal_pesanan', 'DESC');

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('p.kode_pesanan', $keyword)
                ->orLike('pl.nama_pelanggan', $keyword)
                ->orLike('pl.no_hp', $keyword)
                ->groupEnd();
        }
        if ($status !== '') {
            $builder->where('p.status_pesanan', $status);
        }

        $pesanan = $builder->get()->getResultArray();
        $rupiah = static fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $esc = static fn($v) => htmlspecialchars((string) ($v ?? '-'), ENT_QUOTES, 'UTF-8');

        $htmlRows = '';
        $grandTotal = 0;
        foreach ($pesanan as $i => $p) {
            $grandTotal += (float) ($p['total_pesanan'] ?? 0);
            $tanggal = !empty($p['tanggal_pesanan'])
                ? date('d/m/Y H:i', strtotime($p['tanggal_pesanan'])) : '-';

            $detail = $this->db->table('detail_pesanan dp')
                ->select('b.nama_barang, dp.jumlah, dp.harga_satuan, dp.subtotal, s.singkatan')
                ->join('barang b', 'b.id_barang = dp.id_barang', 'left')
                ->join('satuan s', 's.id_satuan = b.id_satuan', 'left')
                ->where('dp.id_pesanan', $p['id_pesanan'])
                ->orderBy('dp.id_detail_pesanan', 'ASC')
                ->get()->getResultArray();

            $itemsHtml = '';
            foreach ($detail as $d) {
                $qty = rtrim(rtrim(number_format((float) $d['jumlah'], 2, ',', '.'), '0'), ',');
                $unit = trim((string) ($d['singkatan'] ?? ''));
                $itemsHtml .= '<div>' . $esc($d['nama_barang']) . ' (' . $qty .
                    ($unit !== '' ? ' ' . $esc($unit) : '') . ')<br><small>' .
                    $rupiah($d['harga_satuan']) . ' x ' . $qty . ' = ' .
                    $rupiah($d['subtotal']) . '</small></div>';
            }

            $htmlRows .= '<tr><td>' . ($i + 1) . '</td>
                <td><strong>' . $esc($p['kode_pesanan']) . '</strong><br><small>' . $esc($tanggal) . '</small></td>
                <td>' . $esc($p['nama_pelanggan']) . '<br><small>' . $esc($p['no_hp']) . '</small></td>
                <td>' . ($itemsHtml !== '' ? $itemsHtml : '-') . '</td>
                <td>' . $rupiah($p['total_pesanan']) . '</td>
                <td>' . $esc($p['metode_pembayaran']) . '<br><small>' . $esc($p['status_pembayaran']) . '</small></td>
                <td>' . $esc($p['status_pesanan']) . '</td></tr>';
        }

        $labelFilter = $status !== '' ? $esc($status) : 'Semua Status';
        $labelKeyword = $keyword !== '' ? $esc($keyword) : 'Tidak ada';
        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>
            @page { margin: 28px 30px; }
            body { font-family: DejaVu Sans, sans-serif; color:#263238; font-size:9px; }
            h1 { color:#30216f; font-size:19px; margin:0 0 5px; }
            .sub { color:#667085; margin-bottom:16px; }
            .meta { background:#f3f0fa; padding:9px 12px; margin-bottom:14px; line-height:1.7; }
            table { width:100%; border-collapse:collapse; }
            th { background:#30216f; color:#fff; padding:8px 6px; text-align:left; }
            td { border:1px solid #ddd8e8; padding:7px 6px; vertical-align:top; line-height:1.5; }
            tr:nth-child(even) td { background:#faf9fc; }
            .total { margin-top:13px; text-align:right; font-size:12px; font-weight:bold; color:#30216f; }
            .footer { margin-top:25px; color:#777; font-size:8px; text-align:center; }
            small { color:#626262; font-size:8px; }
        </style></head><body>
        <h1>LAPORAN PESANAN ONLINE</h1><div class="sub">Grosir Bu Dewi</div>
        <div class="meta">Dicetak: ' . $esc(date('d/m/Y H:i')) . '<br>
        Filter status: ' . $labelFilter . '<br>Kata kunci: ' . $labelKeyword .
        '<br>Jumlah pesanan: ' . count($pesanan) . '</div>
        <table><thead><tr>
        <th style="width:4%">No</th><th style="width:14%">Kode dan Tanggal</th>
        <th style="width:14%">Pelanggan</th><th style="width:29%">Rincian Barang</th>
        <th style="width:12%">Total</th><th style="width:13%">Pembayaran</th>
        <th style="width:14%">Status Pesanan</th></tr></thead><tbody>' .
        ($htmlRows !== '' ? $htmlRows : '<tr><td colspan="7" style="text-align:center">Tidak ada data pesanan.</td></tr>') .
        '</tbody></table><div class="total">Total nilai pesanan: ' . $rupiah($grandTotal) .
        '</div><div class="footer">Dokumen dibuat otomatis oleh sistem Grosir Bu Dewi.</div>
        </body></html>';

        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream('Laporan_Pesanan_Online_' . date('Ymd_His') . '.pdf', ['Attachment' => true]);
        exit;
    }

    /**
     * Konfirmasi pesanan setelah validasi stok. Stok baru dikurangi saat pembayaran selesai.
     */
    public function konfirmasi($id)
    {
        $db = $this->db;
        $transaksiAktif = false;
        $db->transBegin();
        $transaksiAktif = true;
        try {
            $pesanan = $db->query(
                'SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE', [$id]
            )->getRowArray();
            if (!$pesanan) throw new \RuntimeException('Pesanan tidak ditemukan.');
            if (($pesanan['status_pesanan'] ?? '') !== 'Menunggu Konfirmasi') {
                throw new \RuntimeException('Pesanan tidak berada pada status Menunggu Konfirmasi.');
            }
            $detail = $db->table('detail_pesanan')->where('id_pesanan', $id)->get()->getResultArray();
            if (!$detail) throw new \RuntimeException('Detail barang pada pesanan kosong.');

            foreach ($detail as $item) {
                $stok = $db->query(
                    "SELECT COALESCE(SUM(jumlah), 0) AS total FROM stok
                     WHERE id_toko = ? AND id_barang = ? AND lokasi = 'Toko'",
                    [$pesanan['id_toko'], $item['id_barang']]
                )->getRowArray();
                if ((float) ($stok['total'] ?? 0) < (float) $item['jumlah']) {
                    throw new \RuntimeException('Stok rak untuk barang ID ' . $item['id_barang'] . ' tidak mencukupi. Pindahkan stok gudang ke rak terlebih dahulu.');
                }
            }

            $db->table('pesanan')->where('id_pesanan', $id)->update([
                'status_pesanan' => 'Sedang Diproses',
                'id_pengguna_konfirmasi' => session()->get('id_pengguna'),
                'waktu_konfirmasi' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) throw new \RuntimeException('Gagal menyimpan konfirmasi pesanan.');
            $db->transCommit();
            $transaksiAktif = false;
            return redirect()->to(site_url('pemilik/pesanan-online?detail=' . $id))
                ->with('success', 'Pesanan berhasil dikonfirmasi. Stok akan dikurangi setelah pembayaran berhasil dicatat saat pengambilan.');
        } catch (\Throwable $e) {
            if ($transaksiAktif) {
                $db->transRollback();
                $transaksiAktif = false;
            }
            log_message('error', 'Konfirmasi pesanan online pemilik: ' . $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Ubah status menjadi Siap Diambil.
     */
    public function siapDiambil($id)
    {
        $pesanan = $this->db->table('pesanan')
            ->where('id_pesanan', $id)
            ->get()
            ->getRowArray();

        if (!$pesanan) {
            return redirect()->back()
                ->with('error', 'Pesanan tidak ditemukan.');
        }

        if (($pesanan['status_pesanan'] ?? '') !== 'Sedang Diproses') {
            return redirect()->back()
                ->with('error', 'Pesanan belum berada pada tahap proses.');
        }

        $hasilUpdate = $this->db->table('pesanan')
            ->where('id_pesanan', $id)
            ->where('status_pesanan', 'Sedang Diproses')
            ->update([
                'status_pesanan' => 'Siap Diambil',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        if ($hasilUpdate && $this->db->affectedRows() > 0) {
            $this->kirimEmailPesananSiapDiambil((int) $id);
        }

        return redirect()->to(
            site_url('pemilik/pesanan-online?detail=' . $id)
        )->with('success', 'Pesanan sekarang berstatus Siap Diambil.');
    }

    /**
     * Selesaikan pesanan, catat pembayaran, buat nota, dan mutasi stok secara atomik.
     */
    public function selesaikan($id)
    {
        $db = $this->db;
        $idUser = (int) session()->get('id_pengguna');
        $metode = strtoupper(trim((string) $this->request->getPost('metode')));
        if (!in_array($metode, ['TUNAI', 'QRIS'], true)) {
            return redirect()->back()->with('error', 'Pilih metode pembayaran Tunai atau QRIS.');
        }

        $transaksiAktif = false;
        try {
            $db->transBegin();
            $transaksiAktif = true;
            $db->query('SELECT pg_advisory_xact_lock(?)', [740101]);
            $pesanan = $db->query('SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE', [$id])->getRowArray();
            if (!$pesanan) throw new \DomainException('Pesanan tidak ditemukan.');
            if (($pesanan['status_pesanan'] ?? '') !== 'Siap Diambil') {
                throw new \DomainException('Pesanan harus berstatus Siap Diambil sebelum pembayaran dicatat.');
            }
            if (strtolower((string) ($pesanan['status_pembayaran'] ?? '')) === 'lunas') {
                throw new \DomainException('Pesanan ini sudah lunas. Periksa transaksi penjualannya.');
            }
            $ada = $db->table('penjualan')->where('id_pesanan', $id)->get()->getRowArray();
            if ($ada) throw new \DomainException('Transaksi penjualan untuk pesanan ini sudah pernah dibuat.');

            $items = $db->query(
                'SELECT d.id_detail_pesanan, d.id_barang, d.jumlah, d.harga_satuan, d.subtotal,
                        b.nama_barang, b.harga_beli
                 FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang
                 WHERE d.id_pesanan = ? ORDER BY d.id_detail_pesanan FOR UPDATE OF d', [$id]
            )->getResultArray();
            if (!$items) throw new \DomainException('Detail barang pada pesanan kosong.');

            $total = 0.0;
            $kebutuhan = [];
            foreach ($items as $item) {
                $barangId = (int) $item['id_barang'];
                $jumlah = (float) $item['jumlah'];
                if ($jumlah <= 0) throw new \DomainException('Jumlah barang tidak valid.');
                $total += (float) $item['subtotal'];
                $kebutuhan[$barangId] = ($kebutuhan[$barangId] ?? 0) + $jumlah;
            }
            $total = round($total, 2);

            $stokTerkunci = [];
            foreach ($kebutuhan as $barangId => $dibutuhkan) {
                $barisStok = $db->query(
                    "SELECT id_stok, jumlah FROM stok WHERE id_toko = ? AND id_barang = ?
                     AND lokasi = 'Toko' ORDER BY id_stok FOR UPDATE",
                    [$pesanan['id_toko'], $barangId]
                )->getResultArray();
                $tersedia = array_sum(array_map(static fn($r) => (float) $r['jumlah'], $barisStok));
                if ($tersedia < $dibutuhkan) throw new \DomainException('Stok rak barang ID ' . $barangId . ' tidak mencukupi. Tersedia ' . $tersedia . ', dibutuhkan ' . $dibutuhkan . '.');
                $stokTerkunci[$barangId] = $barisStok;
            }

            $prefix = 'TRX-' . date('ymd') . '-';
            $urut = (int) $db->query('SELECT COUNT(*) AS n FROM penjualan WHERE no_nota LIKE ?', [$prefix . '%'])->getRowArray()['n'] + 1;
            $noNota = $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
            $db->table('penjualan')->insert([
                'no_nota' => $noNota,
                'id_toko' => (int) $pesanan['id_toko'],
                'id_pelanggan' => (int) $pesanan['id_pelanggan'],
                'id_pesanan' => (int) $id,
                'sumber_penjualan' => $pesanan['sumber_pesanan'] ?? 'Website',
                'tanggal_penjualan' => date('Y-m-d H:i:s'),
                'subtotal' => $total,
                'pembulatan' => 0,
                'total_belanja' => $total,
                'metode_pembayaran' => $metode === 'QRIS' ? 'QRIS Statis' : 'Tunai',
                'jumlah_bayar' => $total,
                'kembalian' => 0,
                'status_penjualan' => 'Selesai',
                'id_pengguna' => $idUser,
                'catatan' => 'Pesanan ' . $pesanan['kode_pesanan'],
            ]);
            if ($db->affectedRows() < 1) throw new \RuntimeException('Gagal membuat transaksi penjualan.');
            $idJual = (int) $db->insertID();
            if ($idJual < 1) {
                $rowJual = $db->table('penjualan')->select('id_penjualan')->where('no_nota', $noNota)->get()->getRowArray();
                $idJual = (int) ($rowJual['id_penjualan'] ?? 0);
            }
            if ($idJual < 1) throw new \RuntimeException('ID transaksi penjualan tidak berhasil diperoleh.');

            foreach ($items as $item) {
                $db->table('detail_penjualan')->insert([
                    'id_penjualan' => $idJual,
                    'id_barang' => (int) $item['id_barang'],
                    'jumlah' => (float) $item['jumlah'],
                    'harga_satuan' => (float) $item['harga_satuan'],
                    'harga_beli_saat_transaksi' => (float) $item['harga_beli'],
                    'subtotal' => (float) $item['subtotal'],
                ]);
            }

            foreach ($kebutuhan as $barangId => $dibutuhkan) {
                $sisa = (float) $dibutuhkan;
                foreach ($stokTerkunci[$barangId] as $baris) {
                    if ($sisa <= 0) break;
                    $awal = (float) $baris['jumlah'];
                    $ambil = min($awal, $sisa);
                    if ($ambil <= 0) continue;
                    $db->table('stok')->where('id_stok', $baris['id_stok'])->update([
                        'jumlah' => $awal - $ambil, 'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $sisa -= $ambil;
                }
                if ($sisa > 0) throw new \RuntimeException('Pengurangan stok gagal.');
                $db->table('mutasi_stok')->insert([
                    'id_toko' => (int) $pesanan['id_toko'],
                    'id_barang' => (int) $barangId,
                    'lokasi' => 'Toko',
                    'jenis_mutasi' => 'Penjualan',
                    'jumlah' => (float) $dibutuhkan,
                    'tipe_referensi' => 'penjualan',
                    'id_referensi' => $idJual,
                    'id_pengguna' => $idUser,
                    'keterangan' => 'Nota ' . $noNota . ' untuk pesanan ' . $pesanan['kode_pesanan'],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $db->table('pesanan')->where('id_pesanan', $id)->update([
                'status_pesanan' => 'Selesai',
                'status_pembayaran' => 'Lunas',
                'metode_pembayaran' => $metode === 'QRIS' ? 'QRIS' : 'Tunai',
                'total_pesanan' => $total,
                'id_penjualan' => $idJual,
                'no_nota' => $noNota,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $db->table('log_aktivitas')->insert([
                'id_pengguna' => $idUser,
                'aksi' => 'Selesaikan Pesanan Online',
                'nama_tabel' => 'pesanan',
                'id_rekaman' => (int) $id,
                'keterangan' => 'Pesanan ' . $pesanan['kode_pesanan'] . ' dibayar ' . $metode . ' dan dibuat menjadi nota ' . $noNota,
                'ip_address' => $this->request->getIPAddress(),
            ]);
            if ($db->transStatus() === false) throw new \RuntimeException('Database menolak salah satu proses penyelesaian pesanan.');
            $db->transCommit();
            $transaksiAktif = false;
        } catch (\DomainException $e) {
            if ($transaksiAktif) {
                $db->transRollback();
                $transaksiAktif = false;
            }
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($transaksiAktif) {
                $db->transRollback();
                $transaksiAktif = false;
            }
            log_message('error', 'Selesaikan pesanan online pemilik: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Pesanan gagal diselesaikan. Tidak ada perubahan transaksi yang disimpan. Periksa log aplikasi.');
        }

        return redirect()->to(site_url('pemilik/penjualan/struk/' . $idJual))
            ->with('success', 'Pembayaran berhasil dicatat. Nota ' . $noNota . ' telah dibuat.');
    }

    /**
     * Batalkan pesanan yang belum dikonfirmasi.
     */
    public function batalkan($id)
    {
        $pesanan = $this->db->table('pesanan')
            ->where('id_pesanan', $id)
            ->get()
            ->getRowArray();

        if (!$pesanan) {
            return redirect()->back()
                ->with('error', 'Pesanan tidak ditemukan.');
        }

        if (($pesanan['status_pesanan'] ?? '') !== 'Menunggu Konfirmasi') {
            return redirect()->back()
                ->with('error', 'Hanya pesanan yang menunggu konfirmasi yang dapat dibatalkan melalui tindakan ini.');
        }

        $alasan = trim((string) $this->request->getPost('alasan'));

        $this->db->table('pesanan')
            ->where('id_pesanan', $id)
            ->update([
                'status_pesanan' => 'Dibatalkan',
                'alasan_pembatalan' => $alasan ?: 'Dibatalkan oleh Pemilik',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        return redirect()->to(
            site_url('pemilik/pesanan-online')
        )->with('success', 'Pesanan berhasil dibatalkan.');
    }




    /**
     * Kirim email ketika pesanan berhasil berubah menjadi Siap Diambil.
     * Kegagalan email tidak membatalkan perubahan status pesanan.
     */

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