<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Program kerja & kegiatan dicatat per tahun (dalam rentang periode). Tahun kegiatan mengikuti program kerjanya.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['program_kerjas', 'kegiatans'] as $tabel) {
            Schema::table($tabel, function (Blueprint $t) {
                $t->unsignedSmallInteger('tahun')->nullable()->after('periode_id')->index();
            });
        }

        // Data lama: tahun dibuat, dijepit ke rentang periodenya.
        $periode = DB::table('periodes')->get()->keyBy('id');
        $jepit = function ($row) use ($periode) {
            $p = $periode[$row->periode_id] ?? null;
            $t = $row->created_at ? (int) substr($row->created_at, 0, 4) : (int) date('Y');

            return $p ? max($p->tahun_mulai, min($p->tahun_selesai, $t)) : $t;
        };
        foreach (DB::table('program_kerjas')->get(['id', 'periode_id', 'created_at']) as $r) {
            DB::table('program_kerjas')->where('id', $r->id)->update(['tahun' => $jepit($r)]);
        }
        $tahunProgram = DB::table('program_kerjas')->pluck('tahun', 'id');
        foreach (DB::table('kegiatans')->get(['id', 'program_id', 'periode_id', 'created_at']) as $r) {
            DB::table('kegiatans')->where('id', $r->id)->update(['tahun' => $tahunProgram[$r->program_id] ?? $jepit($r)]);
        }
    }

    public function down(): void
    {
        foreach (['program_kerjas', 'kegiatans'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn('tahun'));
        }
    }
};
