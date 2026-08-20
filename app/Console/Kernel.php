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

        /* ☁️ بک‌آپ خودکار شبانه + آپلود ابری (v5.21) —
         * فعال‌سازی: تنظیمات ← بک‌آپ ← «بک‌آپ خودکار». روی هاست اشتراکی، کرون
         * `* * * * * php artisan schedule:run` را در cPanel تنظیم کنید. */
        $schedule->call(function () {
            if (\App\Models\AppSetting::get('backup_auto_enabled', '0') !== '1') return;
            try {
                $backup = \App\Services\BackupService::create('scheduled');
                if (\App\Services\CloudBackupService::isConfigured()) {
                    \App\Services\CloudBackupService::upload($backup);
                }
                // نگهداری فقط ۱۰ بک‌آپ خودکار آخر (مدیریت فضای هاست)
                \App\Models\Backup::where('trigger', 'scheduled')->orderByDesc('id')->skip(10)->take(100)->get()
                    ->each(function ($old) {
                        @unlink(storage_path('app/' . $old->disk_path));
                        $old->delete();
                    });
            } catch (\Throwable $e) {
                \Log::error('بک‌آپ خودکار ناموفق: ' . $e->getMessage());
            }
        })->dailyAt('02:30')->name('auto-backup')->withoutOverlapping();

        // 🔔 یادآورهای روزانه: چک سررسید + سرنخ پیگیری + گواهینامه منقضی + حادثه گزارش‌نشده
        $schedule->call(function () {
            try {
                $msgs = [];
                if (($n = \App\Models\Cheque::dueSoon(3)->count()) > 0) $msgs[] = "🧾 {$n} چک تا ۳ روز آینده سررسید می‌شود";
                if (($n = \App\Models\Lead::dueFollowups()->count()) > 0) $msgs[] = "🎯 {$n} سرنخ فروش منتظر پیگیری امروز است";
                if (($n = \App\Models\PersonnelTraining::expiringSoon(30)->count()) > 0) $msgs[] = "🎓 {$n} گواهینامه پرسنل تا ۳۰ روز آینده منقضی می‌شود";
                if (($n = \App\Models\HseIncident::pendingTaReport()->count()) > 0) $msgs[] = "🦺 {$n} حادثه جرحی هنوز به تامین اجتماعی گزارش نشده (مهلت ۳ روز م۶۵!)";
                if ($msgs) \App\Services\ManagementNotifier::notify('یادآورهای روزانه سامانه', implode("\n", $msgs));
            } catch (\Throwable) {
            }
        })->dailyAt('08:00')->name('daily-reminders')->withoutOverlapping();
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
