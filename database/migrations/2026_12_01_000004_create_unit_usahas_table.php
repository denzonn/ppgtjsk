<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Master Unit Usaha: jasa/produk/sewa yang ditawarkan PPGT, tampil di halaman publik Unit Usaha. Tidak per periode. */
    public function up(): void
    {
        Schema::create('unit_usahas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('jenis', 10); // jasa | produk | sewa
            $table->string('ringkasan', 200);
            $table->text('deskripsi')->nullable();
            $table->string('harga', 100)->nullable(); // teks bebas, mis. "Mulai Rp 150.000 / hari"
            $table->string('foto')->nullable();
            $table->string('nama_kontak', 100);
            $table->string('no_wa', 20);
            $table->boolean('tersedia')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_usahas');
    }
};
