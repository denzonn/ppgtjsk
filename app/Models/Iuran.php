<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Iuran satu anggota dalam satu tahun. `bulan` = bulan yang sudah dibayar ([1, 2, 3] = Januari–Maret).
 * `keterangan` diisi otomatis dari `bulan` (dipakai halaman publik & API lama); sebaliknya API lama yang
 * hanya mengirim keterangan "Januari-Mei" tetap diubah menjadi daftar bulan.
 */
class Iuran extends Model
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory;

    protected $table = 'iurans';

    const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    // ponytail: tarif tetap Rp5.000/bulan (dari data lama 60.000/tahun); jadikan pengaturan kalau tarif berubah per periode.
    const TARIF = 5000;

    protected $fillable = [
        'data_anggota_id',
        'tahun',
        'bulan',
        'nama',
        'kelompok',
        'keterangan',
        'jumlah',
        'catatan',
    ];

    protected $casts = ['bulan' => 'array'];

    protected static function booted()
    {
        static::saving(function (Iuran $i) {
            $bulan = $i->bulan ?: static::bulanDariTeks($i->keterangan);
            $i->bulan = collect($bulan)->map(fn ($b) => (int) $b)->filter(fn ($b) => $b >= 1 && $b <= 12)->unique()->sort()->values()->all();
            $i->keterangan = static::ringkas($i->bulan);
            $i->tahun ??= now()->year;
            $i->jumlah = (string) nominal($i->jumlah);
        });
    }

    public function anggota()
    {
        return $this->belongsTo(DataAnggota::class, 'data_anggota_id');
    }

    /** "Januari-Mei" → [1..5]; "Januari, Maret" → [1, 3]. */
    public static function bulanDariTeks(?string $teks): array
    {
        $no = array_flip(array_map('mb_strtolower', self::BULAN));
        $bulan = [];
        foreach (preg_split('/\s*,\s*/', mb_strtolower(trim((string) $teks))) as $bagian) {
            $ujung = array_map('trim', preg_split('/\s*[-–]\s*/', $bagian));
            if (isset($no[$ujung[0]])) {
                $bulan = array_merge($bulan, range($no[$ujung[0]], $no[end($ujung)] ?? $no[$ujung[0]]));
            }
        }

        return array_values(array_unique($bulan));
    }

    /** [1, 2, 3, 5] → "Januari-Maret, Mei"; [] → "Belum bayar". */
    public static function ringkas(array $bulan): string
    {
        $bagian = [];
        foreach ($bulan as $b) {
            if ($bagian && end($bagian)[1] === $b - 1) {
                $bagian[array_key_last($bagian)][1] = $b;
            } else {
                $bagian[] = [$b, $b];
            }
        }

        return implode(', ', array_map(fn ($r) => self::BULAN[$r[0]].($r[1] !== $r[0] ? '-'.self::BULAN[$r[1]] : ''), $bagian)) ?: 'Belum bayar';
    }
}
