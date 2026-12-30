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
        // Kolom description tidak boleh null di database.
        static::saving(function (self $p) {
            $p->description ??= '';
        });
        // Kegiatan selalu ikut tahun & bidang program kerjanya.
        static::updated(function (self $p) {
            if ($p->wasChanged(['tahun', 'bidang_id'])) {
                Kegiatan::withoutGlobalScopes()->where('program_id', $p->id)->update(['tahun' => $p->tahun, 'bidang_id' => $p->bidang_id]);
            }
        });
        // Lewat model (bukan cascade database) supaya foto kegiatan ikut dibersihkan & tercatat di log.
        static::deleting(function (self $p) {
            Kegiatan::withoutGlobalScopes()->where('program_id', $p->id)->get()->each->delete();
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
