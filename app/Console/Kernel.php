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
        $schedule->command('notifikasi:ulang-tahun')->dailyAt('07:00')->timezone('Asia/Makassar')->withoutOverlapping();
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
