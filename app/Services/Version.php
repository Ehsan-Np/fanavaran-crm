<?php

namespace App\Services;

/**
 * دسترسی واحد به نسخه سامانه — همه بخش‌ها فقط از این کلاس می‌خوانند.
 * منبع: config/version.php (+ fallback به version.txt ریشه پکیج)
 */
class Version
{
    /** شماره نسخه فعلی سامانه */
    public static function current(): string
    {
        $v = (string) config('version.number', '');
        if ($v !== '') return $v;
        $txt = base_path('version.txt');
        return is_file($txt) ? trim((string) file_get_contents($txt)) : '—';
    }

    /** تاریخ انتشار نسخه فعلی (شمسی) */
    public static function date(): string
    {
        return (string) config('version.date', '');
    }

    /** تاریخچه کامل تغییرات — [نسخه => [date, title, changes[]]] */
    public static function changelog(): array
    {
        return (array) config('version.changelog', []);
    }

    /** تغییرات نسخه فعلی */
    public static function currentChanges(): array
    {
        return self::changelog()[self::current()] ?? [];
    }

    /** برچسب نمایشی: «نسخه ۴.۴» با ارقام فارسی */
    public static function label(): string
    {
        return 'نسخه ' . self::fa(self::current());
    }

    /** تبدیل ارقام به فارسی */
    public static function fa(string $s): string
    {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], $s);
    }
}
