<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Saran extends Model
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory;

    protected $table = 'sarans';

    protected $fillable = ['nama', 'saran', 'perlu_dicek', 'alasan_cek', 'iseng', 'pengirim'];

    /** Hash pengirim hanya untuk penyaring, tidak ikut keluar di API. */
    protected $hidden = ['pengirim'];

    protected $casts = ['perlu_dicek' => 'boolean', 'iseng' => 'boolean'];

    /**
     * Kata kasar/umpatan (Indonesia & Makassar). Saran berisi kata ini tetap disimpan tapi masuk "Perlu dicek".
     * Tambahkan kata baru di sini (huruf kecil).
     */
    public const KATA_KASAR = [
        'anjing', 'anjir', 'anjay', 'babi', 'bangsat', 'bajingan', 'brengsek', 'kampret', 'keparat', 'tolol', 'goblok', 'goblog',
        'bego', 'idiot', 'tai', 'taik', 'asu', 'jancuk', 'jancok', 'kontol', 'memek', 'ngentot', 'entot', 'pepek', 'puki',
        'pukimak', 'kimak', 'cuki', 'cukimai', 'sundala', 'tailaso', 'telaso', 'lasso', 'pantat', 'bencong', 'lonte', 'pelacur',
        'fuck', 'shit', 'bitch',
    ];

    /** Kata kasar pertama yang ditemukan di $teks (tahan ejaan angka: 4nj1ng, b4b1, dst.), atau null. */
    public static function kataKasar(string $teks): ?string
    {
        $teks = strtr(mb_strtolower($teks), ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's']);
        $teks = preg_replace('/(.)\1{2,}/u', '$1', $teks); // anjiiiing → anjing

        foreach (self::KATA_KASAR as $kata) {
            if (preg_match('/(?<![a-z])' . preg_quote($kata, '/') . '(?![a-z])/u', $teks)) {
                return $kata;
            }
        }

        return null;
    }

    /** Teks asal-ketik: huruf diulang-ulang (wkwkwkwk, aaaaaa) atau satu "kata" super panjang (asdfghjkl…). */
    public static function asalKetik(string $teks): bool
    {
        $rapat = preg_replace('/\s+/u', '', mb_strtolower($teks));
        $panjang = mb_strlen($rapat);
        $unik = count(array_unique(mb_str_split($rapat)));

        return ($panjang >= 8 && $unik / $panjang < 0.2)
            || preg_match('/\S{30,}/u', $teks)
            || preg_match('/(.{1,4})\1{4,}/u', mb_strtolower($teks)); // pola yang diulang 5x+, mis. "wkwkwkwkwk"
    }
}
