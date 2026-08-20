<?php

namespace App\Services;

/**
 * ═══════════════════════════════════════════════════════════════
 *  سرویس رسانه امن — دسترسی نقش‌محور به فایل‌های آپلودی
 * ═══════════════════════════════════════════════════════════════
 *
 *  مشکل (گزارش انطباق — بخش ۴): فایل‌های حساس (پرونده پزشکی، کارت نظام‌وظیفه،
 *  امضا/اثرانگشت بیومتریک، رسیدها) از مسیر عمومی /storage/... با لینک مستقیم
 *  و «بدون احراز هویت» قابل دانلود بودند (ماده ۱۷ ق.جرایم رایانه‌ای —
 *  افشای داده شخصی + ماده ۵۹ ق.تجارت الکترونیکی).
 *
 *  راه‌حل: همه ارجاع‌های ویوها به فایل‌های حساس از این سرویس عبور می‌کنند؛
 *  مسیر /media/{encoded} پس از احراز هویت و کنترل مجوزِ پوشه، فایل را از
 *  طریق PHP سرو می‌کند. پوشه‌های فوق‌حساس با .htaccess از دسترسی مستقیم
 *  وب هم مسدود می‌شوند (دفاع لایه‌ای روی هاست‌های Apache).
 */
class Media
{
    /** نقشه «پوشه ← مجوزهای مجاز» — نبودن در نقشه یعنی فقط ورود به سامانه کافی است */
    public const FOLDER_PERMS = [
        'medical'    => ['personnel.view'],                    // پرونده پزشکی (داده حساس سلامت)
        'military'   => ['personnel.view'],                    // کارت پایان خدمت
        'biometric'  => ['personnel.view', 'payroll.view'],    // امضا/اثرانگشت پرسنل (بیومتریک)
        'personnel-photos' => ['personnel.view', 'payroll.view'], // (v5.24) عکس پرسنلی ۳×۴
        'dependents' => ['personnel.view', 'payroll.view'],    // گواهی تحصیلی/مدارک فرزندان
    ];

    /** پوشه‌های مجاز برای سرو از این مسیر (وایت‌لیست ضد Path Traversal) */
    public const ALLOWED_FOLDERS = [
        'medical', 'military', 'biometric', 'dependents', 'personnel-photos',
        'chat', 'receipts', 'pettycash', 'missions', 'correspondence',
        'warehouse', 'letterheads', 'signatures', 'branding',
    ];

    /** پوشه‌هایی که فایل‌شان در storage/app (خارج از دیسک عمومی) است */
    public const LOCAL_DISK_FOLDERS = ['biometric', 'personnel-photos'];

    /** پوشه‌هایی که .htaccess منع دسترسی مستقیم می‌گیرند (دفاع لایه دوم) */
    public const HTACCESS_DENY = [
        'medical', 'military', 'dependents', 'receipts', 'pettycash',
        'chat', 'correspondence', 'missions',
    ];

    /** آدرس امن فایل برای استفاده در ویوها — جایگزین asset('storage/...') */
    public static function url(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') return '';
        return route('media.file', ['encoded' => rtrim(strtr(base64_encode($path), '+/', '-_'), '=')]);
    }

    /** رمزگشایی و اعتبارسنجی مسیر درخواستی */
    public static function decode(string $encoded): ?string
    {
        $rel = base64_decode(strtr($encoded, '-_', '+/'), true);
        if (!$rel || str_contains($rel, '..') || str_starts_with($rel, '/')) return null;
        $folder = explode('/', $rel)[0] ?? '';
        return in_array($folder, self::ALLOWED_FOLDERS, true) ? $rel : null;
    }

    /** آیا کاربر جاری مجاز به این پوشه است؟ */
    public static function authorized(string $rel, $user): bool
    {
        if (!$user) return false;
        $folder = explode('/', $rel)[0];
        $perms = self::FOLDER_PERMS[$folder] ?? null;
        if ($perms === null) return true; // فقط ورود کافی است
        foreach ($perms as $perm) {
            if ($user->hasPermission($perm)) return true;
        }
        return false;
    }

    /** مسیر فیزیکی فایل */
    public static function absolutePath(string $rel): string
    {
        $folder = explode('/', $rel)[0];
        return in_array($folder, self::LOCAL_DISK_FOLDERS, true)
            ? storage_path('app/' . $rel)
            : storage_path('app/public/' . $rel);
    }

    /** ساخت فایل‌های .htaccess منع دسترسی مستقیم (idempotent — در مایگریشن/نصب) */
    public static function writeDenyHtaccess(): int
    {
        $written = 0;
        $deny = "# دسترسی مستقیم وب ممنوع — فایل‌ها فقط از مسیر امن /media با احراز هویت سرو می‌شوند\n"
            . "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n  Order deny,allow\n  Deny from all\n</IfModule>\n";
        foreach (self::HTACCESS_DENY as $folder) {
            $dir = storage_path('app/public/' . $folder);
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            if (is_dir($dir) && @file_put_contents($dir . '/.htaccess', $deny) !== false) $written++;
        }
        return $written;
    }
}
