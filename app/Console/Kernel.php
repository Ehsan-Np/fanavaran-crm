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

        /* 🔔 (v5.22) اطلاع‌رسانی خودکار سرویس‌های دوره‌ای به نفرات فنی —
         * برای هر سرویسِ دارای «نفر فنی»، از N روز قبل از سررسید، پیامک/پیام‌رسان
         * ارسال می‌شود (هر سررسید فقط یک‌بار — گارد last_notified_jdate). */
        $schedule->call(function () {
            try {
                $today = \Morilog\Jalali\Jalalian::now()->format('Y/m/d');
                \App\Models\MachineService::with(['machine', 'notifyPersonnel'])
                    ->where('active', true)->whereNotNull('notify_personnel_id')->whereNotNull('next_due')
                    ->get()->each(function ($svc) use ($today) {
                        $days = $svc->daysToDue();
                        if ($days === null || $days > (int) ($svc->notify_days_before ?? 3)) return;
                        if ($svc->last_notified_jdate === $svc->next_due_jdate) return; // ضد تکرار: هر سررسید یک‌بار
                        if (!$svc->notifyPersonnel) return;
                        $when = $days < 0 ? abs($days) . ' روز از سررسید گذشته!' : ($days === 0 ? 'امروز سررسید است.' : $days . ' روز تا سررسید مانده.');
                        \App\Services\NotificationService::send(['kavenegar', 'bale', 'telegram'],
                            "🔧 یادآور سرویس دوره‌ای\nهمکار گرامی {$svc->notifyPersonnel->full_name}\nدستگاه: {$svc->machine->name}\nسرویس: {$svc->title}\nسررسید: {$svc->next_due_jdate} — {$when}\nپس از انجام، در سامانه «✔ انجام شد» را بزنید.\nشرکت فن آوران دریا",
                            \App\Services\NotificationService::recipientFromPersonnel($svc->notifyPersonnel));
                        $svc->forceFill(['last_notified_jdate' => $svc->next_due_jdate])->saveQuietly();
                    });
            } catch (\Throwable $e) {
                \Log::error('اطلاع‌رسانی PM ناموفق: ' . $e->getMessage());
            }
        })->dailyAt('07:30')->name('pm-service-notify')->withoutOverlapping();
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
