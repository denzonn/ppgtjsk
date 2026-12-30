<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;

use App\Casts\HtmlBersih;
use App\Casts\PublicUrl;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Artikel extends Model implements HasMedia
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode, HasFactory, InteractsWithMedia;

    protected $fillable = [
        'periode_id',
        'judul',
        'slug',
        'photo',
        'isi',
        'tags',
        'tanggal',
        'penulis',
    ];

    /** URL lengkap berbasis APP_URL saat dibaca; database tetap menyimpan path relatif. */
    protected $casts = [
        'photo' => PublicUrl::class,
        'isi' => HtmlBersih::class,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            if ($a->isDirty('slug')) {
                $a->slug = slug_unik($a, $a->slug);
            }
        });
    }
}
