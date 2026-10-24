<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\BotRegistration;
use App\Models\Personnel;
use Illuminate\Support\Str;

/**
 * 🤖 (v5.48) فعال‌سازی خودکار ربات‌های بله/تلگرام/روبیکا برای پرسنل
 *
 * گردش:
 *  ۱) هنگام تایید حساب (یا دعوت)، برای هر کانال یک «توکن فعال‌سازی» یکتا ساخته می‌شود
 *  ۲) لینک deep-link پیامک می‌شود: https://t.me/Bot?start=TOKEN | https://ble.ir/Bot?start=TOKEN
 *  ۳) پرسنل روی لینک می‌زند و Start می‌کند ← وبهوک ربات پیام «/start TOKEN» را می‌گیرد
 *  ۴) توکن با bot_registrations تطبیق و chat_id «خودکار» ثبت می‌شود (status=registered)
 *  ۵) از این پس همه پیام‌های سامانه (اطلاعیه/فیش/هشدار) در همان ربات به او می‌رسد
 */
class BotActivationService
{
    public const CHANNELS = ['bale', 'telegram', 'rubika'];

    /** ساخت/بازیابی توکن فعال‌سازی یک پرسنل در یک کانال */
    public static function tokenFor(Personnel $p, string $channel): string
    {
        $reg = BotRegistration::firstOrCreate(
            ['personnel_id' => $p->id, 'channel' => $channel],
            ['status' => 'invited', 'invited_at' => now()]
        );
        if (!$reg->activation_token) {
            $reg->update(['activation_token' => strtolower(Str::random(24))]);
        }
        return $reg->activation_token;
    }

    /** لینک فعال‌سازی deep-link یک کانال (null اگر لینک ربات در تنظیمات نیست) */
    public static function activationLink(Personnel $p, string $channel): ?string
    {
        $base = trim((string) AppSetting::get($channel . '_bot_link', ''));
        if ($base === '') return null;
        $token = self::tokenFor($p, $channel);
        // deep-link استاندارد: تلگرام و بله «?start=»؛ روبیکا هم همین قالب را می‌پذیرد
        return rtrim($base, '/') . '?start=' . $token;
    }

    /** خطوط پیامک فعال‌سازی همه کانال‌های پیکربندی‌شده (برای پیامک تایید حساب) */
    public static function activationLinesFor(Personnel $p): string
    {
        $labels = ['bale' => 'بله', 'telegram' => 'تلگرام', 'rubika' => 'روبیکا'];
        $lines = [];
        foreach (self::CHANNELS as $ch) {
            $link = self::activationLink($p, $ch);
            if ($link) $lines[] = $labels[$ch] . ': ' . $link;
        }
        return implode("\n", $lines);
    }

    /**
     * پردازش «/start TOKEN» از وبهوک ربات: ثبت خودکار chat_id
     * @return Personnel|null پرسنل فعال‌شده (null = توکن نامعتبر)
     */
    public static function activateByToken(string $channel, string $token, string $chatId): ?Personnel
    {
        $token = strtolower(trim($token));
        if ($token === '' || $chatId === '') return null;

        $reg = BotRegistration::where('channel', $channel)->where('activation_token', $token)->first();
        if (!$reg) return null;

        $reg->update([
            'chat_id' => $chatId,
            'status' => 'registered',
            'registered_at' => now(),
        ]);
        return Personnel::find($reg->personnel_id);
    }

    /** ارسال پیامک دعوت/فعال‌سازی ربات به یک پرسنل (استفاده در دعوت گروهی) */
    public static function sendActivationSms(Personnel $p): array
    {
        $lines = self::activationLinesFor($p);
        if ($lines === '') {
            return ['status' => 'failed', 'response' => 'لینک هیچ رباتی در تنظیمات ثبت نشده است.'];
        }
        $res = NotificationService::send([NotificationService::smsChannel()],
            "همکار گرامی {$p->full_name}\nبرای دریافت اطلاعیه‌های شرکت فن آوران دریا، ربات را فعال کنید (روی لینک بزنید و Start کنید):\n{$lines}",
            NotificationService::recipientFromPersonnel($p));
        $log = collect($res)->first();
        return ['status' => $log?->status ?? 'failed', 'response' => $log?->provider_response];
    }
}
