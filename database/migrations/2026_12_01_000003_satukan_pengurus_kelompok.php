<?php

use App\Models\DataAnggota;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu tabel pengurus untuk bidang DAN kelompok, supaya PAW/reshuffle, riwayat, aturan 2 hari,
 * dan pemilihan dari data keanggotaan berlaku sama untuk keduanya.
 *   - pengurus bidang   : bidangs_id + jabatans_id
 *   - pengurus kelompok : kelompok_id + peran_kelompok (koordinator | wakil)
 *   - data_anggota_id   : nama pengurus diambil dari data keanggotaan
 * Isi tabel pengurus_kelompok dipindahkan ke anggota_bidangs, lalu tabelnya dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota_bidangs', function (Blueprint $t) {
            $t->foreignId('data_anggota_id')->nullable()->after('id')->constrained('data_anggotas')->nullOnDelete();
            $t->foreignId('kelompok_id')->nullable()->after('bidangs_id')->constrained('kelompoks')->cascadeOnDelete();
            $t->string('peran_kelompok', 20)->nullable()->after('kelompok_id');
            $t->unsignedBigInteger('bidangs_id')->nullable()->change();
            $t->unsignedBigInteger('jabatans_id')->nullable()->change();
        });

        // Tautkan pengurus lama ke data anggota bila namanya cocok tepat satu orang.
        $anggota = DataAnggota::get(['id', 'nama'])->groupBy(fn ($a) => DataAnggota::namaNormal($a->nama));
        foreach (DB::table('anggota_bidangs')->whereNull('data_anggota_id')->get(['id', 'nama_anggota']) as $p) {
            $cocok = $anggota[DataAnggota::namaNormal($p->nama_anggota)] ?? collect();
            if ($cocok->count() === 1) {
                DB::table('anggota_bidangs')->where('id', $p->id)->update(['data_anggota_id' => $cocok->first()->id]);
            }
        }

        if (Schema::hasTable('pengurus_kelompok')) {
            foreach (DB::table('pengurus_kelompok')->join('kelompoks', 'kelompoks.id', '=', 'pengurus_kelompok.kelompok_id')
                ->get(['pengurus_kelompok.*', 'kelompoks.periode_id']) as $p) {
                DB::table('anggota_bidangs')->insert([
                    'periode_id' => $p->periode_id, 'kelompok_id' => $p->kelompok_id, 'peran_kelompok' => $p->peran,
                    'data_anggota_id' => $p->data_anggota_id, 'nama_anggota' => $p->nama, 'jenis' => 'awal',
                    'created_at' => $p->created_at, 'updated_at' => $p->updated_at,
                ]);
            }
            Schema::drop('pengurus_kelompok');
        }
    }

    public function down(): void
    {
        Schema::create('pengurus_kelompok', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelompok_id')->constrained('kelompoks')->cascadeOnDelete();
            $t->string('peran', 20);
            $t->foreignId('data_anggota_id')->nullable()->constrained('data_anggotas')->nullOnDelete();
            $t->string('nama');
            $t->timestamps();
            $t->unique(['kelompok_id', 'peran']);
        });
        foreach (DB::table('anggota_bidangs')->whereNotNull('kelompok_id')->whereNull('selesai')->get() as $p) {
            DB::table('pengurus_kelompok')->insertOrIgnore(['kelompok_id' => $p->kelompok_id, 'peran' => $p->peran_kelompok,
                'data_anggota_id' => $p->data_anggota_id, 'nama' => $p->nama_anggota, 'created_at' => $p->created_at, 'updated_at' => $p->updated_at]);
        }
        DB::table('anggota_bidangs')->whereNotNull('kelompok_id')->delete();
        Schema::table('anggota_bidangs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('data_anggota_id');
            $t->dropConstrainedForeignId('kelompok_id');
            $t->dropColumn('peran_kelompok');
        });
    }
};
