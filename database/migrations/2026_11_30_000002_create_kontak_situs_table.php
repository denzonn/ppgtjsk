<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Alamat sekretariat & kontak di footer publik, diatur pengurus tiap periode.
// Periode yang belum mengisi otomatis memakai isian periode sebelumnya (lihat KontakSitus::berlaku).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontak_situs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('periode_id')->unique()->constrained('periodes')->cascadeOnDelete();
            $t->string('alamat', 500);
            $t->string('petunjuk', 500)->nullable();
            $t->string('maps_url', 500)->nullable();
            $t->json('kontak')->nullable(); // [{jabatan, nama, wa}]
            $t->string('instagram')->nullable();
            $t->string('youtube')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontak_situs');
    }
};
