<?php

namespace RTR\Console;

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
        //
        'RTR\Console\Commands\UpdateCoberturaRFV'
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('UpdateCoberturaRFV') 
            ->dailyAt('23:50'); // Ejecuta diario a las 11:50 PM, esto no aplica al mmento de montarlo en el cron, ya que ese establece cuando se va a ejecutar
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
//la ruta a la que apunta el cron es al archivo schedule.log