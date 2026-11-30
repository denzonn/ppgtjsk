<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    const KOLOM = ['nik', 'email', 'no_hp', 'tempat_lahir', 'jenis_kelamin', 'golongan_darah', 'rhesus', 'bersedia', 'status',
        'keanggotaan', 'pendidikan', 'pekerjaan', 'domisili', 'nama_ayah', 'nama_ibu', 'keterangan_tinggal', 'wilayah'];

    public function up()
    {
        // Data hasil import (mis. Database Lampiran.xlsx) tidak punya NIK, email, no HP, dll.
        Schema::table('data_anggotas', function (Blueprint $table) {
            foreach (self::KOLOM as $k) {
                $table->string($k)->nullable()->change();
            }
            $table->date('tanggal_lahir')->nullable()->change();
            $table->longText('alamat')->nullable()->change();
        });

        // Pasangan yang sudah dicek admin dan dinyatakan BUKAN orang yang sama.
        Schema::create('anggota_bukan_ganda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_a')->constrained('data_anggotas')->cascadeOnDelete();
            $table->foreignId('anggota_b')->constrained('data_anggotas')->cascadeOnDelete();
            $table->unique(['anggota_a', 'anggota_b']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('anggota_bukan_ganda');
        // Kolom dibiarkan nullable: data hasil import bisa saja kosong.
    }
};
