<?php

if (! function_exists('rupiah')) {
    function rupiah($n): string { return 'Rp' . number_format((float) $n, 0, ',', '.'); }
}
if (! function_exists('angka')) {
    /** 12.000 -> "12", 2.500 -> "2,5" */
    function angka($n): string { return rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ','); }
}