<?php

namespace App\Services;

use App\Models\AppSetting;

/**
 * سرویس برندینگ و شخصی‌سازی — منبع واحد هویت بصری در کل سامانه
 *
 * لوگوهای پیش‌فرض در public/assets/logo/ قرار دارند و کاربر می‌تواند از
 * «تنظیمات و شخصی‌سازی» لوگوی دلخواه آپلود کند (در storage/app/public/branding).
 */
class Branding
{
    /** کش درخواست‌جاری برای جلوگیری از کوئری تکراری */
    private static ?array $cache = null;

    public const DEFAULTS = [
        // هویت
        'company_name' => 'شرکت فن آوران دریا',
        'company_type' => '(سهامی خاص)',
        'company_slogan' => 'تولید کننده پودر و روغن ماهی',
        'system_title' => 'سامانه مدیریت یکپارچه — CRM',
        // لوگوها (مسیر نسبی از ریشه سایت)
        'logo_icon' => 'assets/logo/logo-128.png',       // علامت مربعی — سایدبار
        'logo_full' => 'assets/logo/logo-name-600.png',  // علامت + نام — صفحات ورود/عمومی
        'logo_print' => 'assets/logo/logo-128.png',      // چاپ (نامه/صورتجلسه/فیش)
        'favicon' => 'assets/logo/favicon-32.png',
        // رنگ‌ها
        'color_primary' => '#1e3a5f',   // سرمه‌ای — سایدبار و هدرها
        'color_primary_dark' => '#162d4a',
        'color_accent' => '#c9a227',    // طلایی — دکمه‌ها
        'color_bg' => '#f4f6f9',
        // اطلاعات تماس (چاپ و پیامک‌ها)
        'company_address_factory' => 'کارخانه: بندرجاسک',
        'company_address_office' => 'دفتر: شیراز',
        'company_phone' => '',
        'company_website' => '',
        // سیستم
        'sidebar_show_logo' => '1',
        'login_show_logo' => '1',
        'print_show_logo' => '1',
        'date_show_gregorian' => '0',   // نمایش میلادی کنار شمسی
        'pagination_per_page' => '30',
        'sms_footer' => 'شرکت فن آوران دریا',
    ];

    /** خواندن یک تنظیم برندینگ (با پیش‌فرض) */
    public static function get(string $key): string
    {
        if (self::$cache === null) {
            try {
                self::$cache = AppSetting::whereIn('key', array_map(fn ($k) => 'brand_' . $k, array_keys(self::DEFAULTS)))
                    ->pluck('value', 'key')->all();
            } catch (\Throwable) {
                self::$cache = []; // پیش از نصب/مایگریشن
            }
        }
        $v = self::$cache['brand_' . $key] ?? null;
        return ($v !== null && $v !== '') ? $v : (self::DEFAULTS[$key] ?? '');
    }

    /** ذخیره یک تنظیم */
    public static function set(string $key, string $value): void
    {
        AppSetting::set('brand_' . $key, $value);
        self::$cache = null;
    }

    /** URL کامل لوگو (پشتیبانی از فایل آپلودی storage یا فایل پیش‌فرض assets) */
    public static function logoUrl(string $which = 'icon'): string
    {
        $path = self::get('logo_' . $which);
        if ($which === 'favicon' || $path === '') $path = $path ?: self::get('favicon');
        if (str_starts_with($path, 'branding/')) {
            return url('storage/' . $path); // فایل آپلودی کاربر
        }
        return url($path); // فایل پیش‌فرض داخل public
    }

    public static function faviconUrl(): string
    {
        $path = self::get('favicon');
        return str_starts_with($path, 'branding/') ? url('storage/' . $path) : url($path);
    }

    /** آیا لوگوی آپلودی است یا پیش‌فرض؟ */
    public static function isCustom(string $which): bool
    {
        return str_starts_with(self::get($which), 'branding/');
    }

    /** همه تنظیمات به‌صورت آرایه (برای فرم تنظیمات) */
    public static function all(): array
    {
        $out = [];
        foreach (self::DEFAULTS as $k => $d) $out[$k] = self::get($k);
        return $out;
    }

    /** بازنشانی کش (پس از ذخیره تنظیمات) */
    public static function flush(): void
    {
        self::$cache = null;
    }
}
