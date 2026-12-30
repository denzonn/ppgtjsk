<?php

if (! function_exists('nominal')) {
    /**
     * Nominal rupiah dari angka/teks: 60000, "60.000", "Rp 60.000" → 60000.
     * Rupiah tidak pakai desimal; hanya "123.45" / "123.00" yang dibaca sebagai desimal.
     */
    function nominal($nilai): int
    {
        if (is_float($nilai)) return (int) round($nilai);
        $teks = trim((string) $nilai);

        return preg_match('/^-?\d+\.\d{1,2}$/', $teks) ? (int) round((float) $teks) : (int) preg_replace('/(?!^-)\D/', '', $teks);
    }
}

if (! function_exists('slug_unik')) {
    /** Slug untuk alamat halaman publik: tidak pernah kosong dan tidak kembar di tabel $m ("natal", "natal-2", …). */
    function slug_unik(\Illuminate\Database\Eloquent\Model $m, ?string $teks): string
    {
        $dasar = mb_substr(\Illuminate\Support\Str::slug((string) $teks), 0, 240) ?: strtolower(class_basename($m));
        for ($slug = $dasar, $n = 2; $m->newQueryWithoutScopes()->whereKeyNot($m->getKey())->where('slug', $slug)->exists(); $n++) {
            $slug = "{$dasar}-{$n}";
        }

        return $slug;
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
