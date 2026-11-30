<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Video renungan diambil otomatis dari video terbaru sebuah channel YouTube (feed RSS publik, tanpa API key).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('renungan', function (Blueprint $t) {
            $t->boolean('youtube_otomatis')->default(false);
            $t->string('youtube_channel')->nullable();     // yang diketik admin: link channel / @handle / ID
            $t->string('youtube_channel_id', 40)->nullable(); // hasil terjemahan ke ID "UC…", disimpan supaya tidak dicari ulang
            $t->string('youtube_kata_kunci')->nullable();  // opsional, dipisah koma
            $t->timestamp('youtube_dicek_at')->nullable();
            $t->string('youtube_status')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('renungan', function (Blueprint $t) {
            $t->dropColumn(['youtube_otomatis', 'youtube_channel', 'youtube_channel_id', 'youtube_kata_kunci', 'youtube_dicek_at', 'youtube_status']);
        });
    }
};
