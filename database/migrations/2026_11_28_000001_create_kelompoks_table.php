<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Kelompok per periode; anggota menyimpan NAMA kelompok di data_anggotas.wilayah,
        // jadi kelompok yang dilanjutkan ke periode berikutnya otomatis tetap terhubung.
        Schema::create('kelompoks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periodes')->cascadeOnDelete();
            $table->string('nama');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['periode_id', 'nama']);
        });

        $awal = [
            ['Kelompok 1', 'Wilayah Kelompok 1, 8, 9 (sekitar daerah depan Telkomas & luar Telkomas)'],
            ['Kelompok 2', 'Wilayah Kelompok 2, 3, 4, 5, 6, 7 (daerah Telkomas)'],
        ];
        foreach (DB::table('periodes')->pluck('id') as $periodeId) {
            foreach ($awal as [$nama, $ket]) {
                DB::table('kelompoks')->insert(['periode_id' => $periodeId, 'nama' => $nama, 'keterangan' => $ket, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach (['1', '2'] as $no) {
            DB::table('data_anggotas')->where('wilayah', $no)->update(['wilayah' => 'Kelompok '.$no]);
        }
    }

    public function down()
    {
        DB::table('data_anggotas')->whereIn('wilayah', ['Kelompok 1', 'Kelompok 2'])->update(['wilayah' => DB::raw("REPLACE(wilayah, 'Kelompok ', '')")]);
        Schema::dropIfExists('kelompoks');
    }
};
