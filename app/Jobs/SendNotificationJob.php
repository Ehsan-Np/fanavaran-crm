<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * 📤 (v5.49) ارسال پیام در پس‌زمینه — برای ارسال‌های «گروهی» (دعوت ربات، اطلاع حقوق و …)
 *
 * چرا؟ هر کانال تا ۱۵ ثانیه timeout دارد؛ ارسال به ۲۷ پرسنل × ۲ کانال در حین درخواست
 * وب یعنی احتمال انتظار چند دقیقه‌ای کاربر. با صف database (سازگار cPanel):
 *  - QUEUE_CONNECTION=database در .env
 *  - همان کران موجود `php artisan schedule:run` هر دقیقه، صف را هم تخلیه می‌کند (Kernel)
 * اگر صف فعال نباشد (sync پیش‌فرض)، NotificationService::sendQueued همانجا ارسال می‌کند —
 * هیچ پیامی هرگز معطل صف نمی‌ماند.
 */
class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;        // یک تلاش مجدد در خطای موقت شبکه
    public int $timeout = 120;    // سقف کل اجرای Job

    public function __construct(
        public array $channels,
        public string $message,
        public array $recipient,
        public ?int $sentBy = null,
    ) {
    }

    public function handle(): void
    {
        \App\Services\NotificationService::send($this->channels, $this->message, $this->recipient, $this->sentBy);
    }
}
