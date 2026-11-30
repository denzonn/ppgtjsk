<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Masa tugas pengurus untuk Reshuffle & PAW (Pergantian Antar Waktu). Baris lama tidak dihapus,
 * hanya ditutup (selesai + alasan), sehingga riwayat kepengurusan tetap tercatat.
 *   jenis: awal | paw (menggantikan orang lain) | reshuffle (orang sama pindah posisi)
 *   sebelumnya_id: PAW → baris yang digantikan; reshuffle → posisi lama orang itu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota_bidangs', function (Blueprint $t) {
            $t->date('mulai')->nullable()->after('bidangs_id');           // null = sejak awal periode
            $t->date('selesai')->nullable()->after('mulai')->index();      // null = masih menjabat
            $t->string('alasan_selesai', 60)->nullable()->after('selesai');
            $t->string('catatan', 500)->nullable()->after('alasan_selesai');
            $t->string('jenis', 20)->default('awal')->after('catatan');
            $t->foreignId('sebelumnya_id')->nullable()->after('jenis')->constrained('anggota_bidangs')->nullOnDelete();
            $t->string('foto')->nullable()->change(); // pengganti PAW boleh belum punya foto
        });
    }

    public function down(): void
    {
        Schema::table('anggota_bidangs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('sebelumnya_id');
            $t->dropColumn(['mulai', 'selesai', 'alasan_selesai', 'catatan', 'jenis']);
        });
    }
};
