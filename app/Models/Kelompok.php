<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Kelompok/wilayah pelayanan per periode. Anggota terhubung lewat nama: data_anggotas.wilayah = kelompoks.nama. */
class Kelompok extends Model
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode;

    protected $fillable = ['periode_id', 'nama', 'keterangan'];

    /** Koordinator & Wakil Koordinator kelompok ini. */
    public function pengurus()
    {
        // Disimpan di tabel pengurus yang sama dengan pengurus bidang (anggota_bidangs), hanya yang masih menjabat.
        return $this->hasMany(AnggotaBidang::class, 'kelompok_id')->withoutGlobalScope('periode')->whereNull('selesai')->orderByRaw("FIELD(peran_kelompok, 'koordinator', 'wakil')");
    }

    /**
     * Kelompok periode berjalan, untuk pilihan di form anggota (admin & publik).
     * Periode yang belum mengisi kelompok sendiri meneruskan kelompok periode terakhir sebelumnya yang punya data.
     */
    public static function pilihan(): Collection
    {
        $periode = Periode::aktif() ?? Periode::berjalan();
        if (! $periode) {
            return collect();
        }

        $sumber = static::withoutGlobalScope('periode')->select('kelompoks.periode_id')
            ->join('periodes', 'periodes.id', '=', 'kelompoks.periode_id')
            ->where('periodes.tahun_mulai', '<=', $periode->tahun_mulai)
            ->orderByDesc('periodes.tahun_mulai')->value('kelompoks.periode_id');

        return static::withoutGlobalScope('periode')->where('periode_id', $sumber)->orderBy('nama')->get();
    }
}
