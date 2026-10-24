<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAlert;
use Morilog\Jalali\Jalalian;

/**
 * 🔔 مرکز اعلان داخلی (v5.49)
 *
 * چرا؟ تا این نسخه اطلاع‌رسانی فقط از کانال‌های بیرونی (پیامک/ربات) بود؛
 * اگر پنل پیامک شارژ نداشت یا ربات فعال نبود، کاربر «داخل سامانه» از هیچ
 * رویدادی باخبر نمی‌شد. این سرویس هر رویداد را به‌صورت اعلان داخلی هم
 * ثبت می‌کند: زنگوله 🔔 هدر + صفحه «اعلان‌های من».
 *
 * اصول:
 *  - خطاناپذیر: شکست ثبت اعلان هرگز جریان اصلی را نمی‌شکند.
 *  - ضدتکرار: با event_key یکتا (مثل cheque-due:12:1405/07/03) هر رویداد
 *    فقط یک‌بار برای هر کاربر اعلان می‌سازد — امن برای فراخوانی مکرر از کرون.
 *  - سبک: فقط INSERT؛ خواندن با ایندکس (user_id, read_at).
 */
class AlertCenter
{
    /** ثبت اعلان برای یک کاربر — $eventKey برای ضدتکرار (اختیاری) */
    public static function push(?int $userId, string $title, string $body = '', ?string $url = null,
                                string $kind = 'info', ?string $eventKey = null): ?UserAlert
    {
        if (!$userId) return null;
        try {
            if ($eventKey && UserAlert::where('user_id', $userId)->where('event_key', $eventKey)->exists()) {
                return null; // قبلاً برای همین رویداد اعلان ساخته شده
            }
            return UserAlert::create([
                'user_id' => $userId,
                'kind' => in_array($kind, ['info', 'success', 'warning', 'danger']) ? $kind : 'info',
                'title' => mb_substr($title, 0, 200),
                'body' => $body ?: null,
                'url' => $url,
                'event_key' => $eventKey,
                'jdt' => Jalalian::now()->format('Y/m/d H:i'),
            ]);
        } catch (\Throwable) {
            return null; // اعلان داخلی هرگز جریان اصلی را نمی‌شکند
        }
    }

    /** ثبت اعلان از روی پرسنل (کاربر متصل به پرونده پیدا می‌شود) */
    public static function pushToPersonnel(?int $personnelId, string $title, string $body = '', ?string $url = null,
                                           string $kind = 'info', ?string $eventKey = null): void
    {
        if (!$personnelId) return;
        try {
            foreach (User::where('personnel_id', $personnelId)->where('is_active', true)->pluck('id') as $uid) {
                self::push($uid, $title, $body, $url, $kind, $eventKey ? $eventKey . ':u' . $uid : null);
            }
        } catch (\Throwable) {
        }
    }

    /** ثبت اعلان برای همه دارندگان یک مجوز (مدیران/حسابداری) */
    public static function pushToPermission(string $permission, string $title, string $body = '', ?string $url = null,
                                            string $kind = 'info', ?string $eventKey = null): void
    {
        try {
            foreach (User::where('is_active', true)->where('approval_status', 'approved')->get() as $u) {
                if ($u->hasPermission($permission)) {
                    self::push($u->id, $title, $body, $url, $kind, $eventKey ? $eventKey . ':u' . $u->id : null);
                }
            }
        } catch (\Throwable) {
        }
    }

    /** تعداد خوانده‌نشده‌های کاربر — برای شمارنده زنگوله (کش سبک ۶۰ ثانیه‌ای در session نمی‌گذاریم؛ کوئری ایندکس‌دار ارزان است) */
    public static function unreadCount(?int $userId): int
    {
        if (!$userId) return 0;
        try {
            return UserAlert::where('user_id', $userId)->whereNull('read_at')->count();
        } catch (\Throwable) {
            return 0; // پیش از مایگریشن/نصب
        }
    }

    /** پاکسازی اعلان‌های قدیمی (کرون) — پیش‌فرض ۶ ماه */
    public static function prune(int $months = 6): int
    {
        try {
            return UserAlert::where('created_at', '<', now()->subMonths(max(1, $months)))->delete();
        } catch (\Throwable) {
            return 0;
        }
    }
}
