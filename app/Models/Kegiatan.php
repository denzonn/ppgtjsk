<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;

use App\Casts\PublicUrl;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kegiatan extends Model
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode, HasFactory;

    protected $table = 'kegiatans';

    protected $fillable = [
        'periode_id',
        'name',
        'slug',
        'program_id',
        'bidang_id',
        'description',
        'photo',
        'link_drive',
        'checked',
        'tahun',
    ];

    protected static function booted(): void
    {
        // Tahun kegiatan = tahun program kerjanya.
        static::saving(function (self $k) {
            if ($k->program_id && ($k->isDirty('program_id') || ! $k->tahun)) {
                $k->tahun = ProgramKerja::withoutGlobalScopes()->whereKey($k->program_id)->value('tahun') ?? $k->tahun;
            }
        });
    }

    public function galeri()
    {
        return $this->hasMany(GalleryKegiatan::class, 'kegiatan_id', 'id');
    }

    /** URL lengkap berbasis APP_URL saat dibaca; database tetap menyimpan path relatif. */
    protected $casts = [
        'photo' => PublicUrl::class,
    ];

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function program()
    {
        return $this->belongsTo(ProgramKerja::class, 'program_id', 'id');
    }
}
