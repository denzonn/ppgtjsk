<?php

use App\Models\DataAnggota;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengurus kelompok (Koordinator & Wakil Koordinator) melekat ke Kelompok, bukan lagi bidang "Kelompok-Kelompok".
 * Data lama dipindahkan: jabatan "Koordinator Kelompok 1" di bidang kelompok → koordinator Kelompok 1, dst.
 * Bidang/jabatan kelompok yang sudah kosong dihapus; yang tidak bisa dicocokkan dibiarkan (tidak ada data hilang).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengurus_kelompok', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelompok_id')->constrained('kelompoks')->cascadeOnDelete();
            $t->string('peran', 20); // koordinator | wakil
            $t->foreignId('data_anggota_id')->nullable()->constrained('data_anggotas')->nullOnDelete();
            $t->string('nama');
            $t->timestamps();
            $t->unique(['kelompok_id', 'peran']);
        });

        $anggota = DataAnggota::get(['id', 'nama'])->groupBy(fn ($a) => DataAnggota::namaNormal($a->nama));

        foreach (DB::table('bidangs')->where('nama_bidang', 'like', '%kelompok%')->get() as $bidang) {
            $kelompok = DB::table('kelompoks')->where('periode_id', $bidang->periode_id)->get();
            $orang = DB::table('anggota_bidangs')->join('jabatan_bidangs', 'jabatan_bidangs.id', '=', 'anggota_bidangs.jabatans_id')
                ->where('anggota_bidangs.bidangs_id', $bidang->id)
                ->get(['anggota_bidangs.id', 'anggota_bidangs.nama_anggota', 'anggota_bidangs.jabatans_id', 'jabatan_bidangs.nama_jabatan']);

            foreach ($orang as $o) {
                $jab = mb_strtolower($o->nama_jabatan);
                $peran = str_contains($jab, 'wakil') ? 'wakil' : (str_contains($jab, 'koordinator') || str_contains($jab, 'ketua') ? 'koordinator' : null);
                // Kelompok: nama kelompok tertulis di jabatan, atau angka yang sama ("Koordinator Kelompok 2" → "Kelompok 2").
                $k = $kelompok->first(fn ($k) => str_contains($jab, mb_strtolower($k->nama)))
                    ?? (preg_match('/(\d+)\s*$/', $jab, $m) ? $kelompok->first(fn ($k) => preg_match('/(\d+)\s*$/', $k->nama, $n) && $n[1] === $m[1]) : null);
                if (! $peran || ! $k || DB::table('pengurus_kelompok')->where(['kelompok_id' => $k->id, 'peran' => $peran])->exists()) {
                    continue; // tidak bisa dicocokkan → tetap di bidang lama
                }
                $cocok = $anggota[DataAnggota::namaNormal($o->nama_anggota)] ?? collect();
                DB::table('pengurus_kelompok')->insert([
                    'kelompok_id' => $k->id, 'peran' => $peran, 'nama' => $o->nama_anggota,
                    'data_anggota_id' => $cocok->count() === 1 ? $cocok->first()->id : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('anggota_bidangs')->where('id', $o->id)->delete();
            }

            if (! DB::table('anggota_bidangs')->where('bidangs_id', $bidang->id)->exists()) {
                DB::table('bidangs')->where('id', $bidang->id)->delete();
            }
        }

        // Jabatan khusus kelompok yang tidak lagi dipegang siapa pun.
        DB::table('jabatan_bidangs')->where('nama_jabatan', 'like', '%koordinator%kelompok%')
            ->whereNotIn('id', DB::table('anggota_bidangs')->select('jabatans_id'))->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('pengurus_kelompok');
    }
};
