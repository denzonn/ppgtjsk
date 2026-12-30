<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KegiatanMingguan extends Model
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory;

    protected $table = 'kegiatan_mingguans';

    protected $fillable = [
        'tanggal',
        'kegiatan_id',
        'waktu',
        'tempat',
        'maps',
    ];

    protected $casts = ['tempat' => \App\Casts\HtmlBersih::class];

    /** Agenda mingguan berlanjut antar periode, jadi kegiatannya bisa milik periode lain. */
    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id', 'id')->withoutGlobalScope('periode');
    }
}
