<?php

namespace App\Console;

use App\Jobs\CheckAppCompanyStatus;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Laravel\Tinker\Console\TinkerCommand;

class Kernel extends ConsoleKernel
{
    // protected $commands = [
    //     //
    //     \Laravel\Tinker\Console\TinkerCommand::class,
    // ];
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */

    protected function schedule(Schedule $schedule)
    {
        $schedule->command('app:close-status')->everyMinute()->withoutOverlapping();
        $schedule->command('app:close-master-status')->everyMinute()->withoutOverlapping();
        $schedule->command('app:close-comzone-status')->everyMinute()->withoutOverlapping();
        $schedule->command('app:close-company-status')->everyMinute()->withoutOverlapping();
        $schedule->command('app:close-web-status')->everyMinute()->withoutOverlapping();
        $schedule->command('sms:check-delivery')->everyMinute()->withoutOverlapping();
        // $schedule->command('queue:work --stop-when-empty')->everyMinute();
        $schedule->job(new CheckAppCompanyStatus)
        ->everyMinute()
        ->withoutOverlapping();

        $schedule->command('pixel:sync-pending')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // Opérations Pixel sans référence (jamais transmises) : passées en ERROR
        $schedule->command('pixel:cleanup-orphans')
            ->everyTenMinutes()
            ->withoutOverlapping();

        // Transferts Mobile Zone : relance du Cash In ou remboursement automatique de l'expéditeur
        $schedule->command('pixel:reconcile-transfers --execute')
            ->everyFiveMinutes()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
