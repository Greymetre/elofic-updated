<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Console\Commands\EveryNight;
use App\Console\Commands\AutoPunchOut;
use App\Console\Commands\AddressUpdate;
use App\Models\User;

class Kernel extends ConsoleKernel
{

    protected $commands = [
        \App\Console\Commands\SendPendingTaskNotification::class,
    ];

  
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        //$schedule->command(EveryNight::class, ['--force'])->dailyAt('13:00');
        // $schedule->command(EveryNight::class)->timezone('Asia/Kolkata')->dailyAt('23:00');
        // $schedule->command(AutoPunchOut::class)->timezone('Asia/Kolkata')->dailyAt('22:30');
        // $schedule->command(AddressUpdate::class)->timezone('Asia/Kolkata')->everyFourHours();
        // $schedule->command('backup:run')->monthlyOn(1, '00:00');
        // $schedule->command('update:leave-balance')->monthlyOn(1, '00:00');
        // $schedule->command('sales:send-primary')->timezone('Asia/Kolkata')->dailyAt('00:00');
        // $schedule->command('send:all-users')->timezone('Asia/Kolkata')->dailyAt('01:00');
        // $schedule->command('send:all-users-goly')->timezone('Asia/Kolkata')->dailyAt('02:00');
        // $schedule->command('send:all-users-target')->timezone('Asia/Kolkata')->dailyAt('02:15');
        // $schedule->command('send:all-branch-goly')->timezone('Asia/Kolkata')->dailyAt('02:30');
        // $schedule->command('tasks:send-pending-today')->everyMinute();
        $schedule->command('sync:products')
            ->timezone('Asia/Kolkata')
            ->twiceDaily(...\App\Console\Commands\SyncProducts::SCHEDULE_HOURS)
            ->withoutOverlapping();
        // attendance push alerts: not punched in by 09:30, not punched out by 20:30
        $schedule->command('attendance:reminders punchin')
            ->timezone('Asia/Kolkata')
            ->dailyAt('09:30')
            ->withoutOverlapping()
            ->runInBackground();
        $schedule->command('attendance:reminders punchout')
            ->timezone('Asia/Kolkata')
            ->dailyAt('20:30')
            ->withoutOverlapping()
            ->runInBackground();
        // safety net for live locations stored without an address (geocode failed or per request cap hit)
        $schedule->command('locations:update-address')
            ->timezone('Asia/Kolkata')
            ->hourly()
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
