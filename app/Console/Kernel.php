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
        // یادآوری ۶ماهه کنترل وضعیت تاهل فرزندان دختر (حق اولاد — ماده ۸۶)
        $schedule->command('payroll:child-allowance-reminders')->dailyAt('09:00');

        // بروزرسانی خودکار بانک پروکسی تلگرام/واتساپ از مخازن گیت‌هاب (v5.6)
        // در پس‌زمینه اجرا می‌شود و مسیر کاربر را کند نمی‌کند
        $schedule->call(fn () => \App\Services\ProxyFetchService::refresh(true))
            ->everySixHours()->name('proxy-bank-refresh')->withoutOverlapping();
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
