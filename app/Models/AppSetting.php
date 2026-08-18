<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * تنظیمات کلید-مقدار سامانه
 *
 * ⚡ بهینه‌سازی سرعت (v5.7): همه تنظیمات با «یک کوئری» در اولین فراخوانی
 * خوانده و در حافظه همان درخواست کش می‌شوند؛ قبلاً هر AppSetting::get یک
 * کوئری جدا می‌زد (ده‌ها کوئری تکراری در هر بارگذاری صفحه چاپ/تنظیمات).
 */
class AppSetting extends Model {
    protected $guarded = [];

    /** کش درون-درخواستی همه تنظیمات: [key => value] */
    private static ?array $all = null;

    private static function loadAll(): array {
        if (self::$all === null) {
            try {
                self::$all = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                self::$all = []; // پیش از نصب/مایگریشن
            }
        }
        return self::$all;
    }

    public static function get(string $key, $default = null) {
        // دقیقاً همان سمانتیک قبلی (?? $default) — فقط بدون کوئری تکراری
        return self::loadAll()[$key] ?? $default;
    }

    public static function set(string $key, $value): void {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        if (self::$all !== null) self::$all[$key] = $value;
    }

    /** پاک‌سازی کش (برای تست‌ها) */
    public static function flushCache(): void {
        self::$all = null;
    }
}
