<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menu yang boleh dibuka akun ini di aplikasi mobile (App\Support\Menu::MOBILE). null = mengikuti akses web.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->json('akses_mobile')->nullable()->after('akses'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('akses_mobile'));
    }
};
