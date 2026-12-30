<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Zona waktu aplikasi pindah dari UTC ke Asia/Makassar (WITA, UTC+8).
// Waktu lama tersimpan sebagai UTC → geser semua kolom timestamp/datetime +8 jam supaya tetap benar.
return new class extends Migration
{
    public function up(): void
    {
        $this->geser(8);
    }

    public function down(): void
    {
        $this->geser(-8);
    }

    private function geser(int $jam): void
    {
        if (DB::getDriverName() !== 'mysql') return; // tes (SQLite) selalu mulai dari database kosong
        $kolom = DB::select("SELECT table_name AS t, column_name AS c FROM information_schema.columns
            WHERE table_schema = DATABASE() AND data_type IN ('timestamp', 'datetime') AND table_name <> 'migrations'");
        foreach (collect($kolom)->groupBy('t') as $tabel => $daftar) {
            $set = $daftar->map(fn ($k) => "`{$k->c}` = DATE_ADD(`{$k->c}`, INTERVAL {$jam} HOUR)")->implode(', ');
            DB::statement("UPDATE `{$tabel}` SET {$set}");
        }
    }
};
