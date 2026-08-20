<?php

namespace App\Services;

use App\Models\AppSetting;
use Carbon\Carbon;

/**
 * ═══════════════════════════════════════════════════════════════
 *  (v5.24) تقویم کاری کارگاه — تعطیل هفتگی قابل تنظیم (جایگزین جمعه)
 * ═══════════════════════════════════════════════════════════════
 *
 * ⚖ مبنای قانونی — ماده ۶۲ قانون کار:
 *  «روز جمعه، روز تعطیل هفتگی کارگران با استفاده از مزد می‌باشد.»
 *  تبصره ۱: «در امور مربوط به خدمات عمومی... و یا کارگاه‌هایی که حسب نوع
 *  یا ضرورت کار و یا توافق طرفین، به‌طور مستمر روز دیگری برای تعطیل تعیین
 *  شود، همان روز در حکم تعطیل هفتگی خواهد بود و به هر حال تعطیل یک روز
 *  معین در هفته اجباری است.» کارگرانی که به هر عنوان روز جمعه کار کنند،
 *  در مقابل عدم استفاده از تعطیل آن روز، ۴۰٪ اضافه بر مزد دریافت می‌کنند.
 *
 * کاربرد صنعتی: قطعی برق برنامه‌ریزی‌شده واحدهای صنعتی — کارفرما می‌تواند
 * به‌جای جمعه، روز اعلامی خاموشی را تعطیل هفتگی کارگاه قرار دهد (با توافق
 * مستمر طرفین طبق تبصره ۱ م۶۲ — بدون ایراد قانونی).
 *
 * پیش‌فرض: جمعه (Carbon::FRIDAY = 5). تغییر از «تقویم و تعطیلات».
 * فوق‌العاده ۴۰٪ «جمعه‌کاری» (friday_factor) به کارکرد در «روز تعطیل هفتگی
 * تعیین‌شده» تعلق می‌گیرد — دقیقاً در حکم جمعه (تبصره ۱ م۶۲).
 */
class WorkCalendar
{
    /** نام روزهای هفته به ترتیب Carbon dayOfWeek (0=یکشنبه ... 6=شنبه) */
    public const DAY_NAMES = [
        Carbon::SATURDAY  => 'شنبه',
        Carbon::SUNDAY    => 'یکشنبه',
        Carbon::MONDAY    => 'دوشنبه',
        Carbon::TUESDAY   => 'سه‌شنبه',
        Carbon::WEDNESDAY => 'چهارشنبه',
        Carbon::THURSDAY  => 'پنجشنبه',
        Carbon::FRIDAY    => 'جمعه',
    ];

    private static ?int $cache = null;

    /** شماره Carbon روز تعطیل هفتگی کارگاه (پیش‌فرض: جمعه = 5) */
    public static function restDay(): int
    {
        if (self::$cache !== null) return self::$cache;
        try {
            $v = (string) AppSetting::get('weekly_rest_day', '');
        } catch (\Throwable) {
            $v = '';
        }
        return self::$cache = ($v !== '' && is_numeric($v) && (int) $v >= 0 && (int) $v <= 6)
            ? (int) $v : Carbon::FRIDAY;
    }

    /** آیا این تاریخ، روز تعطیل هفتگی کارگاه است؟ (در حکم جمعه — م۶۲) */
    public static function isRestDay(Carbon $date): bool
    {
        return $date->dayOfWeek === self::restDay();
    }

    /** نام فارسی روز تعطیل هفتگی فعلی */
    public static function restDayName(): string
    {
        return self::DAY_NAMES[self::restDay()] ?? 'جمعه';
    }

    /** آیا تعطیل هفتگی از جمعه تغییر کرده است؟ */
    public static function isCustomized(): bool
    {
        return self::restDay() !== Carbon::FRIDAY;
    }

    /** ذخیره روز تعطیل هفتگی جدید */
    public static function setRestDay(int $day): void
    {
        AppSetting::set('weekly_rest_day', (string) max(0, min(6, $day)));
        self::$cache = null;
    }

    /** برچسب فوق‌العاده کار در تعطیل هفتگی (برای فیش/گزارش‌ها) */
    public static function restWorkLabel(): string
    {
        return self::isCustomized()
            ? 'تعطیل‌کاری هفتگی (' . self::restDayName() . ' — در حکم جمعه، تبصره ۱ م۶۲)'
            : 'جمعه‌کاری (ماده ۶۲)';
    }
}
