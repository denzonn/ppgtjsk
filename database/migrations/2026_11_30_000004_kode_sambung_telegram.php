<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Penerima Telegram tersambung lewat tautan t.me/<bot>?start=<kode>; chat ID terisi otomatis saat penerima menekan Start.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerima_notifikasi', function (Blueprint $t) {
            $t->string('kode', 20)->nullable()->unique()->after('tujuan');
            $t->string('tujuan', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('penerima_notifikasi', function (Blueprint $t) {
            $t->dropColumn('kode');
        });
    }
};
