<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisInventaris extends Model
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory;

    protected $table = 'jenis_inventaris';

    protected $fillable = [
        'nama'
    ];

    protected static function booted()
    {
        // Foreign key inventaris memakai cascade: tanpa ini semua barang jenis tersebut ikut terhapus tanpa tercatat di log.
        static::deleting(function (JenisInventaris $j) {
            if ($n = Inventaris::where('jenis_id', $j->id)->count()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['jenis' => "Jenis \"{$j->nama}\" masih dipakai {$n} barang. Pindahkan atau hapus barangnya dulu."]);
            }
        });
    }
}
