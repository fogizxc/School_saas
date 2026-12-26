<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\SendMorningAbsenceAlerts::class,
        \App\Console\Commands\SendMonthlyFeeDunning::class,
        \App\Console\Commands\ProcessDailyPenaltiesAndDunning::class,
        \App\Console\Commands\AuditLedgerIntegrityCommand::class,
        \App\Console\Commands\WarmSystemCacheCommand::class,
        \App\Console\Commands\BackupCloudCommand::class,
        \App\Console\Commands\ProcessSubscriptionExpirationsCommand::class,
        \App\Console\Commands\ProductionReadinessCheckCommand::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('attendance:morning-absence-alerts')->dailyAt('09:15')->withoutOverlapping();
        $schedule->command('fees:monthly-dunning')->monthlyOn(1, '09:00')->withoutOverlapping();
        $schedule->command('fees:process-daily-penalties-and-dunning')->dailyAt('00:05')->withoutOverlapping();
        $schedule->command('lumora:check-subscriptions')->dailyAt('00:15')->withoutOverlapping();
        $schedule->command('lumora:backup-cloud --prune')->dailyAt('02:00')->withoutOverlapping();
        $schedule->job(new \App\Jobs\GenerateMonthlyCommissionInvoicesJob())->monthlyOn(1, '01:00')->withoutOverlapping();
        $schedule->command('lumora:warm-cache --prune')->dailyAt('04:00')->withoutOverlapping();
        $schedule->command('lumora:audit-integrity')->dailyAt('23:55')->withoutOverlapping();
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
