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
        /*
        |--------------------------------------------------------------------------
        | Scheduled Commands
        |--------------------------------------------------------------------------
        |
        | This is where you define recurring tasks.
        | We’ll run the automated email job every day at 9:00 AM.
        |
        */
        $schedule->command('emails:automate')->dailyAt('09:00');

        // Example: cleanup logs weekly
        // $schedule->command('logs:prune')->weekly();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Command Registration
        |--------------------------------------------------------------------------
        |
        | This loads all Artisan commands inside app/Console/Commands
        | and also includes any routes defined in console.php (if you use them).
        |
        */
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
