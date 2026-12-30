<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Menu Kegiatan dilebur ke Program Kerja: akun yang punya akses "kegiatan" mendapat akses "program-kerja".
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->whereNotNull('akses')->get(['id', 'akses']) as $u) {
            $akses = (array) json_decode($u->akses, true);
            if (in_array('kegiatan', $akses, true)) {
                $baru = array_values(array_unique(array_map(fn ($m) => $m === 'kegiatan' ? 'program-kerja' : $m, $akses)));
                DB::table('users')->where('id', $u->id)->update(['akses' => json_encode($baru)]);
            }
        }
    }

    public function down(): void
    {
        // Tidak bisa dibedakan lagi siapa yang dulu hanya punya "kegiatan".
    }
};
