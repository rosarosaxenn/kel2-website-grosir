<?php
$statusBayar = strtolower((string) (
    $pembayaran['status_pembayaran']
    ?? $pesanan['status_pembayaran']
    ?? ''
));

$kedaluwarsa = $statusBayar === 'kedaluwarsa';
$menunggu = $statusBayar === 'menunggu_pembayaran';
?>

<section class="pb-card" style="margin-top:20px;padding:20px">

    <h3>Unggah Bukti Pembayaran</h3>

    <?php if ($kedaluwarsa): ?>

        <div class="pb-alert">
            <b>Waktu pembayaran telah berakhir.</b>
            <p>
                Pesanan ini tidak dapat dilanjutkan.
                Silakan checkout ulang.
            </p>
        </div>

        <a href="<?= base_url('pelanggan/keranjang') ?>"
           class="btn btn--dark">
            Checkout Ulang
        </a>

    <?php elseif ($menunggu): ?>

        <p>Unggah bukti pembayaran sebelum waktu habis.</p>

        <div id="pb-countdown"
             style="font-size:24px;font-weight:bold">
            01:00
        </div>

        <form
            id="pb-form"
            action="<?= base_url(
                'pelanggan/pembayaran/unggah/' .
                rawurlencode($kode)
            ) ?>"
            method="post"
            enctype="multipart/form-data">

            <?= csrf_field() ?>

            <input
                type="file"
                name="bukti_pembayaran"
                id="pb-file"
                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                required
            >

            <small>
                Format JPG atau PNG, maksimal 5 MB.
            </small>

            <button
                type="submit"
                id="pb-submit"
                class="btn btn--dark">
                Kirim Bukti Pembayaran
            </button>

        </form>

        <script>
        (() => {
            const urlStatus = <?= json_encode(
                base_url(
                    'pelanggan/pembayaran/status/' .
                    rawurlencode($kode)
                )
            ) ?>;

            const timer = document.getElementById(
                'pb-countdown'
            );

            const form = document.getElementById(
                'pb-form'
            );

            const input = document.getElementById(
                'pb-file'
            );

            let selesai = false;

            input.addEventListener('change', () => {
                const file = input.files[0];

                if (!file) {
                    return;
                }

                const tipeValid = [
                    'image/jpeg',
                    'image/png'
                ];

                if (
                    !tipeValid.includes(file.type) ||
                    file.size > 5 * 1024 * 1024
                ) {
                    alert(
                        'File harus JPG atau PNG dengan ukuran maksimal 5 MB.'
                    );

                    input.value = '';
                }
            });

            form.addEventListener('submit', event => {
                if (selesai) {
                    event.preventDefault();

                    alert(
                        'Waktu pembayaran telah berakhir.'
                    );
                }
            });

            async function perbaruiTimer() {
                try {
                    const response = await fetch(urlStatus, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const data = await response.json();

                    if (
                        !data.ok ||
                        data.status_pembayaran === 'kedaluwarsa'
                    ) {
                        selesai = true;
                        timer.textContent = 'KEDALUWARSA';
                        form.remove();
                        location.reload();
                        return;
                    }

                    if (
                        data.status_pembayaran !==
                        'menunggu_pembayaran'
                    ) {
                        selesai = true;
                        form.remove();

                        timer.textContent =
                            data.pesan ||
                            data.status_pembayaran;

                        return;
                    }

                    const sisa = Math.max(
                        0,
                        Number(data.sisa_detik || 0)
                    );

                    const menit = String(
                        Math.floor(sisa / 60)
                    ).padStart(2, '0');

                    const detik = String(
                        sisa % 60
                    ).padStart(2, '0');

                    timer.textContent =
                        `${menit}:${detik}`;

                    if (sisa <= 0) {
                        selesai = true;
                        form.remove();
                        location.reload();
                    }

                } catch (error) {
                    console.error(
                        'Gagal memeriksa status pembayaran:',
                        error
                    );
                }
            }

            perbaruiTimer();

            setInterval(perbaruiTimer, 1000);
        })();
        </script>

    <?php else: ?>

        <p>
            Status pembayaran:
            <?= esc($statusBayar ?: 'Belum tersedia') ?>
        </p>

    <?php endif; ?>

</section>