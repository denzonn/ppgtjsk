<?php

if (! function_exists('nominal')) {
    /**
     * Nominal rupiah dari angka/teks: 60000, "60.000", "Rp 60.000" → 60000.
     * Rupiah tidak pakai desimal; hanya "123.45" / "123.00" yang dibaca sebagai desimal.
     */
    function nominal($nilai): int
    {
        $teks = trim((string) $nilai);

        return preg_match('/^-?\d+\.\d{1,2}$/', $teks) ? (int) round((float) $teks) : (int) preg_replace('/(?!^-)\D/', '', $teks);
    }
}

if (! function_exists('rupiah')) {
    /** 60000 → "Rp 60.000" (pemisah ribuan titik, tanpa desimal). */
    function rupiah($nilai, bool $denganRp = true): string
    {
        $angka = number_format(nominal($nilai), 0, ',', '.');

        return $denganRp ? 'Rp '.$angka : $angka;
    }
}
