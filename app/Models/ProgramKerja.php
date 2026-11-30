<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramKerja extends Model
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode, HasFactory;

    protected $table = 'program_kerjas';

    protected $fillable = [
        'periode_id',
        'name',
        'description',
        'bidang_id',
        'tahun',
    ];

    protected static function booted(): void
    {
        // Tanpa tahun → tahun berjalan (dijepit ke rentang periode).
        static::creating(function (self $p) {
            $p->tahun ??= Periode::find($p->periode_id)?->tahunBawaan() ?? Periode::aktif()?->tahunBawaan() ?? now()->year;
        });
        // Kegiatan selalu ikut tahun program kerjanya.
        static::updated(function (self $p) {
            if ($p->wasChanged('tahun')) {
                Kegiatan::withoutGlobalScopes()->where('program_id', $p->id)->update(['tahun' => $p->tahun]);
            }
        });
    }

    public function kegiatan()
    {
        return $this->hasMany(Kegiatan::class, 'program_id', 'id');
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'bidang_id', 'id');
    }
}
