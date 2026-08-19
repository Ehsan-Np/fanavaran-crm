<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\NtswApiLog;
use Illuminate\Support\Facades\Http;

/**
 * ═══════════════════════════════════════════════════════════════
 *  کلاینت کارگزاری سامانه جامع تجارت (v5.13)
 * ═══════════════════════════════════════════════════════════════
 *  NTSW فقط از مسیر «تفاهم‌نامه کارگزاری با مرکز توسعه تجارت
 *  الکترونیکی وزارت صمت» سرویس ماشینی می‌دهد. این کلاینت لایه آماده
 *  اتصال است: تنظیمات (آدرس پایه/کلید/شناسه کارگزار) + احراز توکن +
 *  متدهای استاندارد استعلام/همگام‌سازی + حالت شبیه‌سازی برای تست
 *  گردش کار پیش از دریافت دسترسی رسمی + لاگ کامل تماس‌ها.
 */
class NtswApiClient
{
    public const SETTING_KEYS = [
        'ntsw_api_base' => 'آدرس پایه سرویس کارگزاری (از تفاهم‌نامه صمت)',
        'ntsw_api_key' => 'کلید/توکن کارگزار',
        'ntsw_broker_id' => 'شناسه کارگزار',
        'ntsw_api_mode' => 'حالت (simulate | real)',
    ];

    public static function settings(): array
    {
        return [
            'base' => rtrim((string) AppSetting::get('ntsw_api_base', ''), '/'),
            'key' => (string) AppSetting::get('ntsw_api_key', ''),
            'broker' => (string) AppSetting::get('ntsw_broker_id', ''),
            'mode' => AppSetting::get('ntsw_api_mode', 'simulate') === 'real' ? 'real' : 'simulate',
        ];
    }

    public static function isReal(): bool
    {
        $s = self::settings();
        return $s['mode'] === 'real' && $s['base'] !== '' && $s['key'] !== '';
    }

    /** تماس خام با لاگ کامل */
    private static function call(string $action, string $path, array $payload = []): array
    {
        $s = self::settings();

        if (!self::isReal()) {
            // شبیه‌سازی: پاسخ نمونه برای تست گردش کار
            $sim = self::simulate($action, $payload);
            NtswApiLog::create(['action' => $action, 'request_body' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'response_body' => json_encode($sim, JSON_UNESCAPED_UNICODE), 'http_status' => 200, 'ok' => true]);
            return ['ok' => true, 'simulated' => true, 'data' => $sim];
        }

        try {
            $resp = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . $s['key'],
                'X-Broker-Id' => $s['broker'],
            ])->post($s['base'] . $path, $payload);

            NtswApiLog::create(['action' => $action, 'request_body' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'response_body' => mb_substr($resp->body(), 0, 5000), 'http_status' => $resp->status(), 'ok' => $resp->successful()]);

            return ['ok' => $resp->successful(), 'simulated' => false, 'data' => $resp->json() ?? []];
        } catch (\Throwable $e) {
            NtswApiLog::create(['action' => $action, 'request_body' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'response_body' => $e->getMessage(), 'http_status' => 0, 'ok' => false]);
            return ['ok' => false, 'simulated' => false, 'data' => ['error' => $e->getMessage()]];
        }
    }

    /** استعلام وضعیت ثبت سفارش با شماره ۸ رقمی */
    public static function orderStatus(string $orderNo): array
    {
        return self::call('order-status', '/api/broker/order-status', ['orderNo' => $orderNo]);
    }

    /** استعلام کارت بازرگانی */
    public static function tradeCard(string $nationalId): array
    {
        return self::call('trade-card', '/api/broker/trade-card', ['nationalId' => $nationalId]);
    }

    /** همگام‌سازی وضعیت پرونده داخلی با NTSW (در حالت واقعی) */
    public static function syncOrder(\App\Models\NtswOrder $order): array
    {
        if (!$order->order_no) return ['ok' => false, 'data' => ['error' => 'شماره ثبت سفارش NTSW ثبت نشده است.']];
        $res = self::orderStatus($order->order_no);
        if ($res['ok'] && !empty($res['data']['status'])) {
            $map = ['approved' => 'approved', 'currency' => 'currency', 'customs' => 'customs', 'cleared' => 'cleared'];
            if (isset($map[$res['data']['status']]) && !in_array($order->status, ['closed', 'canceled'])) {
                $order->update(['status' => $map[$res['data']['status']]]);
            }
        }
        return $res;
    }

    /** پاسخ‌های شبیه‌سازی (تست گردش کار پیش از دسترسی رسمی) */
    private static function simulate(string $action, array $payload): array
    {
        return match ($action) {
            'order-status' => ['orderNo' => $payload['orderNo'] ?? '', 'status' => 'approved',
                'statusFa' => 'تایید شده (شبیه‌سازی)', 'expireDate' => '1405/09/30', 'currencyAllocated' => true],
            'trade-card' => ['nationalId' => $payload['nationalId'] ?? '', 'valid' => true,
                'expire' => '1406/04/15', 'holder' => 'شرکت فن آوران دریا (شبیه‌سازی)'],
            default => ['note' => 'simulated'],
        };
    }
}
