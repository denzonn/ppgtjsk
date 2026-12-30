<?php

namespace App\Console\Commands;

use App\Models\DataAnggota;
use App\Models\PenerimaNotifikasi;
use App\Models\Periode;
use App\Support\Notifikasi;
use App\Support\UlangTahun;
use Illuminate\Console\Command;

/** Dijalankan scheduler tiap pagi: kirim daftar anggota yang berulang tahun H-n ke tiap penerima. */
class KirimUlangTahun extends Command
{
    protected $signature = 'notifikasi:ulang-tahun {--paksa : Kirim ulang walau hari ini sudah terkirim}';

    protected $description = 'Kirim pengingat ulang tahun anggota ke Telegram/WhatsApp penerima periode berjalan';

    public function handle(): int
    {
        PenerimaNotifikasi::sambungDariTelegram(); // tangkap penerima yang baru menekan Start
        $hariIni = now('Asia/Makassar')->startOfDay();
        $penerima = PenerimaNotifikasi::where('periode_id', Periode::berjalan()?->id)->where('aktif', true)->whereNotNull('tujuan')->get();
        $anggota = DataAnggota::where('status_active', true)->get(['nama', 'tanggal_lahir', 'wilayah', 'no_hp']);

        foreach ($penerima as $p) {
            if (! $this->option('paksa') && $p->terakhir_kirim?->isSameDay($hariIni)) {
                continue;
            }
            $tanggal = $hariIni->copy()->addDays($p->hari);
            $ultah = UlangTahun::pada($anggota, $tanggal);
            if (! $ultah) {
                continue; // tidak ada yang berulang tahun → tidak perlu mengganggu
            }
            if (! $this->option('paksa') && ! $p->ambilGiliran($hariIni->toDateString())) {
                continue; // sedang/sudah dikirim proses lain
            }

            [$ok, $ket] = Notifikasi::kirim($p->saluran, $p->tujuan, UlangTahun::pesan($ultah, $tanggal, $p->hari, $p->saluran === 'telegram'));
            $p->catatKirim($ok, ($ok ? '' : 'Gagal: ') . $ket . ' (' . count($ultah) . ' anggota)');
            $this->line(($ok ? '✓ ' : '✗ ') . "{$p->nama} ({$p->saluran}): {$ket}");
        }

        return self::SUCCESS;
    }
}
