<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('panduan_selesai_at')->nullable();
        });
        // Akun lama dianggap sudah kenal alurnya; tur wajib hanya untuk akun baru.
        DB::table('users')->update(['panduan_selesai_at' => now()]);
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('panduan_selesai_at');
        });
    }
};
