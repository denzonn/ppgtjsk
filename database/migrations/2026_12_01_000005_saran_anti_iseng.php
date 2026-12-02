<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penyaring kotak saran: saran mencurigakan masuk "Perlu dicek", admin bisa menandai iseng.
     * pengirim = hash IP (bukan IP asli) untuk mengenali pengirim yang pernah ditandai iseng.
     */
    public function up(): void
    {
        Schema::table('sarans', function (Blueprint $table) {
            // Nama di form boleh kosong (anonim); sebelumnya kolom ini NOT NULL sehingga saran anonim gagal tersimpan.
            $table->string('nama')->nullable()->change();
            $table->boolean('perlu_dicek')->default(false)->after('saran');
            $table->string('alasan_cek', 150)->nullable()->after('perlu_dicek');
            $table->boolean('iseng')->default(false)->after('alasan_cek');
            $table->string('pengirim', 64)->nullable()->index()->after('iseng');
        });
    }

    public function down(): void
    {
        Schema::table('sarans', function (Blueprint $table) {
            $table->dropColumn(['perlu_dicek', 'alasan_cek', 'iseng', 'pengirim']);
        });
    }
};
