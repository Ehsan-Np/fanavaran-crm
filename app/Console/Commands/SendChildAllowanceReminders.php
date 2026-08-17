<?php

namespace App\Console\Commands;

use App\Services\ChildAllowanceService;
use Illuminate\Console\Command;

/**
 * ارسال پیامک‌های یادآوری ۶ماهه کنترل وضعیت تاهل فرزندان دختر (حق اولاد — ماده ۸۶)
 * اجرا: php artisan payroll:child-allowance-reminders
 * (در هاست اشتراکی: کرون‌جاب روزانه یا اجرای خودکار هنگام باز شدن بخش حقوق)
 */
class SendChildAllowanceReminders extends Command
{
    protected $signature = 'payroll:child-allowance-reminders';
    protected $description = 'ارسال یادآوری ۶ماهه ارائه شناسنامه فرزندان دختر برای کنترل حق اولاد';

    public function handle(): int
    {
        $sent = ChildAllowanceService::sendReminders();
        $this->info($sent ? "پیامک یادآوری برای {$sent} فرزند دختر ارسال شد." : 'موردی در موعد یادآوری نبود.');
        return self::SUCCESS;
    }
}
