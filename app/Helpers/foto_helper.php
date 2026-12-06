<?php

/**
 * Helper foto produk.
 * Lokasi: app/Helpers/foto_helper.php
 * Pakai: helper('foto'); lalu foto_produk($gambar, $nama)
 *
 * Mengembalikan path relatif terhadap public/assets/images/produk/.
 * Mendukung gambar di dalam subfolder, misalnya part 2/AQUA BESAR.webp.
 */
if (! function_exists('foto_produk')) {
    function foto_produk(?string $gambar, string $nama): string
    {
        $folder = rtrim(FCPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'images'
            . DIRECTORY_SEPARATOR . 'produk'
            . DIRECTORY_SEPARATOR;

        // Folder upload dari fitur Tambah dan Edit Produk.
        $folderUpload = rtrim(FCPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'produk'
            . DIRECTORY_SEPARATOR;

        $gambar = trim((string) $gambar);
        $gambar = str_replace('\\', '/', $gambar);
        $gambar = ltrim($gambar, '/');

        // Cegah path keluar dari folder produk.
        $bagian = array_filter(explode('/', $gambar), static fn ($p) => $p !== '' && $p !== '.');
        if (in_array('..', $bagian, true)) {
            $bagian = [];
        }
        $relative = implode('/', $bagian);

        // Prioritaskan foto hasil upload baru di public/uploads/produk/.
        // Database biasanya menyimpan nama file acak, bukan URL lengkap.
        $namaUpload = basename(str_replace('\\', '/', $relative));
        if ($namaUpload !== '' && is_file($folderUpload . $namaUpload)) {
            return 'uploads/produk/' . $namaUpload;
        }

        // Cek dahulu path yang tersimpan di database, termasuk subfolder.
        if ($relative !== '') {
            $candidate = $folder . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (is_file($candidate)) {
                return $relative;
            }

            // Jika database hanya menyimpan nama file, cari nama tersebut di seluruh subfolder.
            $namaFile = basename($relative);
            if ($namaFile !== '' && is_dir($folder)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $file) {
                    if ($file->isFile() && strcasecmp($file->getFilename(), $namaFile) === 0) {
                        return str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($folder)));
                    }
                }
            }
        }

        // Siapkan daftar gambar dari folder utama dan seluruh subfolder.
        static $daftarFile = null;
        if ($daftarFile === null) {
            $daftarFile = [];
            if (is_dir($folder)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)
                );

                foreach ($iterator as $file) {
                    if (! $file->isFile() || ! preg_match('/\.(jpe?g|png|webp)$/i', $file->getFilename())) {
                        continue;
                    }

                    $pathRelatif = str_replace(
                        DIRECTORY_SEPARATOR,
                        '/',
                        substr($file->getPathname(), strlen($folder))
                    );
                    $daftarFile[$pathRelatif] = $file->getFilename();
                }
            }
        }

        $norm = static fn (string $s): string => preg_replace('/[^a-z0-9]+/', '', strtolower($s));
        $normProduk = static fn (string $s): string => preg_replace('/([a-z])\1+/', '$1', $norm($s));
        $namaNormal = $normProduk($nama);

        if (strlen($namaNormal) >= 3) {
            $terbaik = null;
            $skorTerbaik = 0;

            foreach ($daftarFile as $path => $namaFile) {
                $namaGambar = $normProduk(pathinfo($namaFile, PATHINFO_FILENAME));

                if ($namaGambar === $namaNormal) {
                    $skor = 100;
                } elseif (str_contains($namaGambar, $namaNormal) || str_contains($namaNormal, $namaGambar)) {
                    $skor = 90;
                } else {
                    similar_text($namaNormal, $namaGambar, $skor);
                }

                if ($skor > $skorTerbaik) {
                    $skorTerbaik = $skor;
                    $terbaik = $path;
                }
            }

            if ($terbaik !== null && $skorTerbaik >= 70) {
                return $terbaik;
            }
        }

        return 'data:image/svg+xml;utf8,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><rect width="400" height="400" fill="#f2ebe3"/></svg>'
        );
    }
}
