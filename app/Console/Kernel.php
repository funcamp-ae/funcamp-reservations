<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{



    protected $commands = [
        Commands\crud::class,
        Commands\SendSurveyEmails::class,
        Commands\CheckPaymentStatus::class,
        Commands\FastPaymentStatusCheck::class,
        Commands\SendWhatsAppEvaluationCommand::class,
        Commands\SendWhatsAppBookingReminderCommand::class,
        Commands\SendWhatsAppBookingEndingReminderCommand::class,
        Commands\ShowRedisFailedJobs::class,
    ];
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
      
        // فحص حالة المدفوعات كل دقيقتين
        $schedule->command('payments:check-status')->everyMinute();
        $schedule->command('store:broadcast-fulfillments')->everyMinute()->withoutOverlapping(5);
        $schedule->command('store:send-customer-whatsapp')->everyMinute()->withoutOverlapping(20)->runInBackground();
        $schedule->command('store:restore-rental-stock')->everyMinute()->withoutOverlapping(20);
        $schedule->command('reservations:translate-names')->dailyAt('18:17')
            ->timezone('Asia/Dubai')->withoutOverlapping();


        $schedule->command('survey:send-emails')
            ->everyMinute()
            ->appendOutputTo(storage_path('logs/survey.log'));

        $schedule->command('whatsapp:send-evaluation')
            ->everyMinute()
            ->appendOutputTo(storage_path('logs/whatsapp-evaluation.log'));

        $schedule->command('whatsapp:send-booking-reminder')
            ->dailyAt('09:00')
            ->appendOutputTo(storage_path('logs/whatsapp-booking-reminder.log'));

        $schedule->command('whatsapp:send-booking-ending-reminder')
            ->everyMinute()
            ->appendOutputTo(storage_path('logs/whatsapp-booking-ending-reminder.log'));

        // Process queued export jobs each minute via scheduler-triggered worker.
        $schedule->command('queue:work --queue=default --stop-when-empty --tries=1 --timeout=1200')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/laravel.log'));

        // Clear expired password reset tokens every hour
        $schedule->command('auth:clear-resets')->hourly();

        // * * * * * php /home/USERNAME/yourproject/artisan schedule:run >> /dev/null 2>&1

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
