<?php

namespace App\Services;

use App\Models\BotStatus;

/**
 * سرویس رهگیری وضعیت ربات‌های اطلاع‌رسانی برای همه مخاطبین
 * - ثبت دعوت / فعال‌سازی / توقف
 * - پیامک خودکار هشدار هنگام توقف ربات توسط کاربر
 */
class BotStatusService
{
    /** ثبت دعوت (پیامک لینک ربات ارسال شد) */
    public static function invited(string $type, int $id, string $channel): BotStatus
    {
        // اگر قبلاً فعال بوده، دعوت مجدد وضعیت active را خراب نمی‌کند
        $prev = BotStatus::where(['subject_type' => $type, 'subject_id' => $id, 'channel' => $channel])->value('status');
        return BotStatus::updateOrCreate(
            ['subject_type' => $type, 'subject_id' => $id, 'channel' => $channel],
            ['invited_at' => now(), 'status' => $prev === 'active' ? 'active' : 'invited']
        );
    }

    /** ثبت فعال‌سازی (کاربر ربات را استارت کرد) */
    public static function activated(string $type, int $id, string $channel, ?string $chatId = null): BotStatus
    {
        $bs = BotStatus::firstOrNew(['subject_type' => $type, 'subject_id' => $id, 'channel' => $channel]);
        $bs->status = 'active';
        $bs->activated_at = now();
        $bs->stopped_at = null;
        $bs->stop_notified_at = null;
        if ($chatId) $bs->chat_id = $chatId;
        $bs->save();
        return $bs;
    }

    /** ثبت توقف ربات + پیامک هشدار خودکار */
    public static function stopped(string $type, int $id, string $channel, bool $notifyBySms = true): BotStatus
    {
        $bs = BotStatus::firstOrNew(['subject_type' => $type, 'subject_id' => $id, 'channel' => $channel]);
        $wasActive = $bs->exists && $bs->status === 'active';
        $bs->status = 'stopped';
        $bs->stopped_at = now();
        $bs->save();

        if ($notifyBySms && $wasActive) {
            self::notifyStopped($bs);
        }
        return $bs;
    }

    /** پیامک هشدار غیرفعال‌سازی ربات */
    public static function notifyStopped(BotStatus $bs): void
    {
        $info = $bs->subjectInfo();
        if (empty($info['phone'])) return;

        $label = BotStatus::CHANNELS[$bs->channel] ?? $bs->channel;
        $link = \App\Models\AppSetting::get($bs->channel . '_bot_link', '');

        $tpl = \App\Models\MessageTemplate::where('key', 'bot_stopped')->first();
        $body = $tpl->body ?? "{name} گرامی\nشما ربات اطلاع‌رسانی {channel} کارخانه فن آوران دریا را غیرفعال کرده‌اید.\nبرای دریافت اطلاعیه‌های مهم، لطفاً نسبت به فعال‌سازی مجدد ربات اقدام کنید:\n{link}\nشرکت فن آوران دریا";

        $msg = strtr($body, [
            '{name}' => $info['name'],
            '{channel}' => $label,
            '{link}' => $link ?: '(لینک ربات در تنظیمات ثبت نشده)',
        ]);

        NotificationService::send(['kavenegar'], $msg, [
            'type' => 'bot_stop_alert', 'id' => $bs->id,
            'name' => $info['name'], 'phone' => $info['phone'],
        ]);
        $bs->update(['stop_notified_at' => now()]);
    }

    /** آمار کلی برای داشبورد ربات‌ها */
    public static function stats(): array
    {
        $out = [];
        foreach (BotStatus::CHANNELS as $ch => $label) {
            $out[$ch] = [
                'label' => $label,
                'active' => BotStatus::where('channel', $ch)->where('status', 'active')->count(),
                'invited' => BotStatus::where('channel', $ch)->where('status', 'invited')->count(),
                'stopped' => BotStatus::where('channel', $ch)->where('status', 'stopped')->count(),
            ];
        }
        return $out;
    }
}
