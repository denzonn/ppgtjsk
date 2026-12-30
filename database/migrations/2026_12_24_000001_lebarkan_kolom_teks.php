<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kolom ini hanya muat 255 karakter, padahal isian formulirnya lebih panjang (MySQL menolak dengan error 500).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sarans', fn (Blueprint $t) => $t->text('saran')->change());
        Schema::table('faqs', fn (Blueprint $t) => $t->text('jawaban')->change());
        Schema::table('program_kerjas', fn (Blueprint $t) => $t->text('description')->change());
        Schema::table('link_terkaits', fn (Blueprint $t) => $t->string('link', 500)->change());
        Schema::table('kegiatan_mingguans', fn (Blueprint $t) => $t->string('maps', 500)->nullable()->change());
    }

    public function down(): void
    {
        // Sengaja tidak dikecilkan lagi: isi yang lebih dari 255 karakter akan terpotong.
    }
};
