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

    /** Hapus di database berantai (cascade), jadi ditolak selama masih dipakai supaya riwayat pengurus tidak ikut hilang. */
    protected static function booted()
    {
        static::deleting(function (self $m) {
            if (AnggotaBidang::withoutGlobalScope('periode')->where('kelompok_id', $m->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hapus' => "{$m->nama} tidak bisa dihapus karena masih dipakai pengurus (termasuk riwayat). Ubah namanya saja bila perlu.",
                ]);
            }
        });
    }

    /** Koordinator & Wakil Koordinator kelompok ini. */
    public function pengurus()
    {
        // Disimpan di tabel pengurus yang sama dengan pengurus bidang (anggota_bidangs), hanya yang masih menjabat.
        return $this->hasMany(AnggotaBidang::class, 'kelompok_id')->withoutGlobalScope('periode')->whereNull('selesai')->orderBy('peran_kelompok');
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
