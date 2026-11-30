<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Daftar modul yang boleh dibuka (App\Support\Menu). null = semua menu (akun lama tidak berubah).
        Schema::table('users', function (Blueprint $table) {
            $table->json('akses')->nullable();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('akses');
        });
    }
};
