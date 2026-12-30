<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Foto bukti pembayaran iuran. Berupa daftar, karena satu baris iuran = setahun dan bisa dibayar beberapa kali.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iurans', fn (Blueprint $t) => $t->json('bukti')->nullable()->after('catatan'));
    }

    public function down(): void
    {
        Schema::table('iurans', fn (Blueprint $t) => $t->dropColumn('bukti'));
    }
};
