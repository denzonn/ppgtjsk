<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Penerima pesan otomatis (pengingat ulang tahun anggota) lewat Telegram / WhatsApp, per periode.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerima_notifikasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('periode_id')->constrained('periodes')->cascadeOnDelete();
            $t->string('nama', 100);
            $t->string('saluran', 20); // telegram | whatsapp
            $t->string('tujuan', 50);  // chat id Telegram / nomor WA
            $t->unsignedTinyInteger('hari')->default(2); // kirim H-berapa sebelum ulang tahun
            $t->boolean('aktif')->default(true);
            $t->date('terakhir_kirim')->nullable();
            $t->string('terakhir_status')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerima_notifikasi');
    }
};
