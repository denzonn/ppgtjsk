<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JabatanBidang extends Model
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode, HasFactory;

    protected $table = 'jabatan_bidangs';

    protected $fillable = [
        'periode_id',
        'nama_jabatan',
    ];

    /** Hapus di database berantai (cascade), jadi ditolak selama masih dipakai supaya riwayat pengurus tidak ikut hilang. */
    protected static function booted()
    {
        static::deleting(function (self $m) {
            if (AnggotaBidang::withoutGlobalScope('periode')->where('jabatans_id', $m->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hapus' => "Jabatan {$m->nama_jabatan} tidak bisa dihapus karena masih dipakai pengurus (termasuk riwayat). Ubah namanya saja bila perlu.",
                ]);
            }
        });
    }
}
