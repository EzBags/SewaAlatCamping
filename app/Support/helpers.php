<?php

use Illuminate\Support\Carbon;

/*
 * Helper global kecil untuk tampilan. Didaftarkan lewat "autoload.files" di composer.json.
 */

if (! function_exists('rupiah')) {
    /** Format integer rupiah: 125000 → "Rp125.000". */
    function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((int) $amount, 0, ',', '.');
    }
}

if (! function_exists('tanggal')) {
    /** Format tanggal Indonesia singkat: "12 Des 2026". */
    function tanggal(DateTimeInterface|string|null $date, string $format = 'j M Y'): string
    {
        if ($date === null) {
            return '–';
        }

        return Carbon::parse($date)->translatedFormat($format);
    }
}
