<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Personnel;

/**
 * اطلاع‌رسانی خودکار رویدادهای مهم به مدیریت/حسابداری
 * (امضای قرارداد/تسویه/فیش، ثبت درخواست مساعده/وام/مرخصی، کسر قسط و ...)
 *
 * گیرندگان از «تنظیمات و شخصی‌سازی» قابل تنظیم‌اند:
 *  - mgmt_notify_numbers: شماره‌های پیامک (با کاما جدا)
 *  - mgmt_notify_channels: کانال‌ها (kavenegar,bale,telegram,rubika)
 *  خالی = پیش‌فرض: مدیرعامل + حسابداری از پرونده پرسنلی
 */
class ManagementNotifier
{
    public static function notify(string $event, string $message): void
    {
        try {
            $channels = array_filter(array_map('trim', explode(',', (string) AppSetting::get('mgmt_notify_channels', 'kavenegar,bale,telegram'))));
            if (!count($channels)) $channels = ['kavenegar'];

            $numbers = array_filter(array_map('trim', explode(',', (string) AppSetting::get('mgmt_notify_numbers', ''))));

            // پیش‌فرض: مدیرعامل (آرش) + حسابداری (سمانه) در دمو — در نصب واقعی از تنظیمات
            if (!count($numbers)) {
                $defaults = Personnel::whereHas('jobTitle', fn ($q) => $q->where('name', 'like', '%مدیر%')->orWhere('name', 'like', '%حسابدار%'))
                    ->whereNotNull('phone')->limit(3)->pluck('phone')->all();
                $numbers = $defaults;
            }

            $footer = Branding::get('sms_footer');
            $body = "🔔 {$event}\n{$message}\n{$footer}";

            foreach ($numbers as $phone) {
                $p = Personnel::where('phone', $phone)->first();
                NotificationService::send($channels, $body, $p
                    ? NotificationService::recipientFromPersonnel($p)
                    : ['type' => 'management', 'id' => null, 'name' => 'مدیریت', 'phone' => $phone]);
            }
        } catch (\Throwable) {
            // اطلاع‌رسانی نباید جریان اصلی را بشکند
        }
    }
}
