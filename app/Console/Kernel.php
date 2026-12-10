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
        if (config('payment.pending_sync.enabled', true)) {
            $schedule->command('payment:sync-pending')
                ->everyFiveMinutes()
                ->withoutOverlapping(10);
        }

        // Saku Kebaikan: konsistensi buku besar diperiksa tiap jam, posisi
        // harian dicatat pagi hari untuk dicocokkan petugas keuangan.
        $schedule->command('wallet:check-balances')->hourly()->withoutOverlapping(5);
        $schedule->command('wallet:reconcile')->dailyAt('03:00')->withoutOverlapping(10);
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
