<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;

use App\Casts\HtmlBersih;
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

    /** Kolom wajib tanpa nilai bawaan di database. */
    protected $attributes = ['checked' => false];

    /** Foto galeri yang barisnya ikut terhapus (cascade) saat kegiatan ini dihapus. */
    private array $fotoGaleri = [];

    protected static function booted(): void
    {
        static::saving(function (self $k) {
            if ($k->isDirty('slug')) {
                $k->slug = slug_unik($k, $k->slug);
            }
        });
        // Baris galeri dihapus database (cascade), jadi filenya dibersihkan di sini.
        static::deleting(function (self $k) {
            $k->fotoGaleri = $k->galeri()->withoutGlobalScopes()->toBase()->pluck('photo')->all();
        });
        static::deleted(function (self $k) {
            PublicUrl::hapusFile($k, 'photo', $k->getRawOriginal('photo'));
            foreach ($k->fotoGaleri as $foto) {
                PublicUrl::hapusFile(new GalleryKegiatan, 'photo', $foto);
            }
        });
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
        'description' => HtmlBersih::class,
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
