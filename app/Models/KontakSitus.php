<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Alamat sekretariat & kontak pengurus di footer publik, satu baris per periode. */
class KontakSitus extends Model
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode;

    protected $table = 'kontak_situs';

    protected $fillable = ['periode_id', 'alamat', 'petunjuk', 'maps_url', 'kontak', 'instagram', 'youtube'];

    protected $casts = ['kontak' => 'array'];

    /** Isian bawaan bila belum ada periode yang mengisi (sama dengan footer lama). */
    const BAWAAN = [
        'alamat' => 'Jl. Satria Kasih, Paccerakkang, Kec. Biringkanaya, Kota Makassar, Sulawesi Selatan 90245',
        'petunjuk' => 'Masuk Telkomas lalu belok kiri di samping Funsit atau Dallah',
        'maps_url' => 'https://www.google.com/maps/search/?api=1&query=PPGT+Jemaat+Satria+Kasih',
        'kontak' => [
            ['jabatan' => 'Ketua', 'nama' => 'Resky Palimbinan', 'wa' => '082346484775'],
            ['jabatan' => 'Sekretaris', 'nama' => 'Hardianto Tandiseno', 'wa' => '085155032260'],
        ],
        'instagram' => 'https://www.instagram.com/ppgtsatriakasih',
        'youtube' => 'https://www.youtube.com/@ppgtsatriakasih1038',
    ];

    /**
     * Kontak yang berlaku untuk periode $p: isian periode itu sendiri, atau isian periode
     * sebelumnya yang terakhir (diteruskan), atau bawaan. Tidak pernah null.
     */
    public static function berlaku(?Periode $p): self
    {
        $baris = null;
        if ($p && Schema::hasTable('kontak_situs')) {
            $baris = static::withoutGlobalScopes()->select('kontak_situs.*')
                ->join('periodes', 'periodes.id', '=', 'kontak_situs.periode_id')
                ->where('periodes.tahun_mulai', '<=', $p->tahun_mulai)
                ->orderByDesc('periodes.tahun_mulai')->first();
        }

        return $baris ?? new static(self::BAWAAN);
    }

    /** "082346484775" → "6282346484775" untuk tautan wa.me. */
    public static function nomorWa(?string $no): string
    {
        $no = preg_replace('/\D/', '', (string) $no);

        return str_starts_with($no, '0') ? '62' . substr($no, 1) : $no;
    }

    /** "082346484775" → "0823-4648-4775" untuk ditampilkan. */
    public static function nomorTampil(?string $no): string
    {
        $no = preg_replace('/\D/', '', (string) $no);

        return trim(implode('-', str_split($no, 4)), '-');
    }
}
