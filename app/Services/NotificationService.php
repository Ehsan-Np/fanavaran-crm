<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Http;

/**
 * سرویس اطلاع‌رسانی چندکاناله — پیامک (کاوه‌نگار / ملی پیامک) + ربات‌های بله / تلگرام / روبیکا
 *
 * هر کانال اگر کلید API در تنظیمات ثبت نشده باشد، در حالت «شبیه‌سازی» کار می‌کند:
 * پیام در لاگ ثبت می‌شود با وضعیت simulated تا جریان کاری کامل قابل تست باشد.
 */
class NotificationService
{
    public const CHANNELS = ['kavenegar', 'mellipayamak', 'bale', 'telegram', 'rubika'];

    /**
     * ارسال یک پیام به یک گیرنده از طریق چند کانال انتخابی (چک‌باکس‌ها)
     */
    public static function send(array $channels, string $message, array $recipient, ?int $sentBy = null): array
    {
        $results = [];
        foreach ($channels as $channel) {
            if (!in_array($channel, self::CHANNELS)) continue;

            $log = NotificationLog::create([
                'recipient_type' => $recipient['type'] ?? 'manual',
                'recipient_id' => $recipient['id'] ?? null,
                'recipient_name' => $recipient['name'] ?? null,
                'phone' => $recipient['phone'] ?? null,
                'channel' => $channel,
                'message' => $message,
                'status' => 'pending',
                'sent_by' => $sentBy,
            ]);

            try {
                $res = match ($channel) {
                    'kavenegar' => self::viaKavenegar($recipient['phone'] ?? '', $message),
                    'mellipayamak' => self::viaMelliPayamak($recipient['phone'] ?? '', $message),
                    'bale' => self::viaBale($recipient['chat_id_bale'] ?? null, $message),
                    'telegram' => self::viaTelegram($recipient['chat_id_telegram'] ?? null, $message),
                    'rubika' => self::viaRubika($recipient['chat_id_rubika'] ?? null, $message),
                };
                $log->update([
                    'status' => $res['status'],
                    'provider_response' => $res['response'] ?? null,
                    'sent_at' => now(),
                ]);
            } catch (\Throwable $e) {
                $log->update(['status' => 'failed', 'provider_response' => $e->getMessage()]);
            }
            $results[$channel] = $log->fresh();
        }
        return $results;
    }

    /* ------------------- کاوه‌نگار ------------------- */
    private static function viaKavenegar(string $phone, string $message): array
    {
        $apiKey = AppSetting::get('kavenegar_api_key');
        $sender = AppSetting::get('kavenegar_sender', '');
        if (!$apiKey) return ['status' => 'simulated', 'response' => 'کلید API کاوه‌نگار ثبت نشده — حالت شبیه‌سازی'];
        if (!$phone) return ['status' => 'failed', 'response' => 'شماره موبایل گیرنده خالی است'];

        $resp = Http::timeout(15)->asForm()->post(
            "https://api.kavenegar.com/v1/{$apiKey}/sms/send.json",
            ['receptor' => $phone, 'message' => $message, 'sender' => $sender]
        );
        $ok = $resp->successful() && ($resp->json('return.status') === 200);
        return ['status' => $ok ? 'sent' : 'failed', 'response' => mb_substr($resp->body(), 0, 500)];
    }

    /* ------------------- ملی پیامک ------------------- */
    private static function viaMelliPayamak(string $phone, string $message): array
    {
        $username = AppSetting::get('mellipayamak_username');
        $password = AppSetting::get('mellipayamak_password');
        $from = AppSetting::get('mellipayamak_sender', '');
        if (!$username || !$password) return ['status' => 'simulated', 'response' => 'اطلاعات ملی پیامک ثبت نشده — حالت شبیه‌سازی'];
        if (!$phone) return ['status' => 'failed', 'response' => 'شماره موبایل گیرنده خالی است'];

        $resp = Http::timeout(15)->asJson()->post('https://rest.payamak-panel.com/api/SendSMS/SendSMS', [
            'username' => $username, 'password' => $password,
            'to' => $phone, 'from' => $from, 'text' => $message, 'isflash' => false,
        ]);
        $ok = $resp->successful() && ((int)$resp->json('RetStatus') === 1);
        return ['status' => $ok ? 'sent' : 'failed', 'response' => mb_substr($resp->body(), 0, 500)];
    }

    /* ------------------- ربات بله ------------------- */
    private static function viaBale(?string $chatId, string $message): array
    {
        $token = AppSetting::get('bale_bot_token');
        if (!$token) return ['status' => 'simulated', 'response' => 'توکن ربات بله ثبت نشده — حالت شبیه‌سازی'];
        if (!$chatId) return ['status' => 'failed', 'response' => 'کاربر هنوز در ربات بله ثبت‌نام نکرده است'];

        $resp = Http::timeout(15)->post("https://tapi.bale.ai/bot{$token}/sendMessage", [
            'chat_id' => $chatId, 'text' => $message,
        ]);
        return ['status' => $resp->successful() ? 'sent' : 'failed', 'response' => mb_substr($resp->body(), 0, 500)];
    }

    /* ------------------- ربات تلگرام ------------------- */
    private static function viaTelegram(?string $chatId, string $message): array
    {
        $token = AppSetting::get('telegram_bot_token');
        if (!$token) return ['status' => 'simulated', 'response' => 'توکن ربات تلگرام ثبت نشده — حالت شبیه‌سازی'];
        if (!$chatId) return ['status' => 'failed', 'response' => 'کاربر هنوز در ربات تلگرام ثبت‌نام نکرده است'];

        $resp = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId, 'text' => $message,
        ]);
        return ['status' => $resp->successful() ? 'sent' : 'failed', 'response' => mb_substr($resp->body(), 0, 500)];
    }

    /* ------------------- ربات روبیکا ------------------- */
    private static function viaRubika(?string $chatId, string $message): array
    {
        $token = AppSetting::get('rubika_bot_token');
        if (!$token) return ['status' => 'simulated', 'response' => 'توکن ربات روبیکا ثبت نشده — حالت شبیه‌سازی'];
        if (!$chatId) return ['status' => 'failed', 'response' => 'کاربر هنوز در ربات روبیکا ثبت‌نام نکرده است'];

        $resp = Http::timeout(15)->post("https://botapi.rubika.ir/v3/{$token}/sendMessage", [
            'chat_id' => $chatId, 'text' => $message,
        ]);
        return ['status' => $resp->successful() ? 'sent' : 'failed', 'response' => mb_substr($resp->body(), 0, 500)];
    }

    /**
     * ساخت آرایه گیرنده از مدل پرسنل (شامل chat_id ربات‌ها)
     */
    public static function recipientFromPersonnel(\App\Models\Personnel $p): array
    {
        $bots = $p->relationLoaded('botRegistrations')
            ? $p->botRegistrations
            : \App\Models\BotRegistration::where('personnel_id', $p->id)->get();

        return [
            'type' => 'personnel', 'id' => $p->id, 'name' => $p->full_name, 'phone' => $p->phone,
            'chat_id_bale' => $bots->firstWhere('channel', 'bale')?->chat_id,
            'chat_id_telegram' => $bots->firstWhere('channel', 'telegram')?->chat_id,
            'chat_id_rubika' => $bots->firstWhere('channel', 'rubika')?->chat_id,
        ];
    }
}
