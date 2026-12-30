<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Pengingat ulang tahun anggota ke Telegram/WhatsApp (menu Sistem > Notifikasi).
        // Jam 08.00 & 09.00 hanya mencoba lagi yang gagal terkirim; yang sudah terkirim hari ini dilewati.
        $schedule->command('notifikasi:ulang-tahun')->cron('0 7-9 * * *')->timezone('Asia/Makassar')->withoutOverlapping();
        // Video renungan otomatis dari channel YouTube (admin > Beranda > Renungan).
        $schedule->command('renungan:youtube')->hourly()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
