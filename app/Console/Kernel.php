<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // butuh cron: * * * * * php artisan schedule:run
        // sinkron unit SI-DARA -> fakultas & prodi setiap malam
        $schedule->command('sidara:sync-units')->dailyAt('02:00')->withoutOverlapping();
        // pengingat tracer study otomatis setiap pagi
        $schedule->command('tracer:send-reminders')->dailyAt('08:00')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
