<?php

use App\Models\DataAnggota;
use App\Models\Iuran;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Satu baris = satu anggota di satu tahun; bulan = daftar bulan yang sudah dibayar, mis. [1,2,3].
        Schema::table('iurans', function (Blueprint $table) {
            $table->foreignId('data_anggota_id')->nullable()->after('id')->constrained('data_anggotas')->nullOnDelete();
            $table->unsignedSmallInteger('tahun')->nullable()->after('data_anggota_id');
            $table->json('bulan')->nullable()->after('tahun');
        });

        // Data lama: keterangan "Januari-Mei" → [1..5]; nama dicocokkan ke anggota (hanya bila tepat satu yang cocok).
        $anggota = DataAnggota::get(['id', 'nama'])->groupBy(fn ($a) => DataAnggota::namaNormal($a->nama));
        foreach (DB::table('iurans')->get() as $i) {
            $cocok = $anggota[DataAnggota::namaNormal($i->nama)] ?? collect();
            DB::table('iurans')->where('id', $i->id)->update([
                'tahun' => $i->created_at ? (int) substr($i->created_at, 0, 4) : now()->year,
                'bulan' => json_encode(Iuran::bulanDariTeks($i->keterangan)),
                'data_anggota_id' => $cocok->count() === 1 ? $cocok->first()->id : null,
            ]);
        }
    }

    public function down()
    {
        Schema::table('iurans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('data_anggota_id');
            $table->dropColumn(['tahun', 'bulan']);
        });
    }
};
