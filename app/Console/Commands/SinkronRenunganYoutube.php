<?php

namespace App\Console\Commands;

use App\Models\RenunganHarian;
use Illuminate\Console\Command;

/** Dijalankan scheduler tiap jam: ganti video renungan dengan video terbaru dari channel YouTube yang diatur. */
class SinkronRenunganYoutube extends Command
{
    protected $signature = 'renungan:youtube';

    protected $description = 'Perbarui video renungan harian dari video terbaru channel YouTube';

    public function handle(): int
    {
        foreach (RenunganHarian::where('youtube_otomatis', true)->whereNotNull('youtube_channel')->get() as $r) {
            $this->line("Renungan #{$r->id}: " . $r->sinkronYoutube());
        }

        return self::SUCCESS;
    }
}
