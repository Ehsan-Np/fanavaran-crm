<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * 🩹 (v5.58) خود-ترمیمی اسکیما — رفع ریشه‌ای «بعد از نصب نسخه جدید، خطا می‌گیرم»
 *
 * سناریوی واقعی گزارش‌شده کارفرما: فایل‌های نسخه جدید روی هاست کپی می‌شوند
 * (FTP/فایل‌منیجر/اکسترکت ZIP روی نسخه قبلی) ولی «مایگریشن دیتابیس» هرگز اجرا
 * نمی‌شود → کد جدید + دیتابیس قدیمی → ورود انجام می‌شود اما صفحات (پروفایل،
 * اعلان‌ها، درخواست‌ها و …) خطای ۵۰۰ می‌دهند و «صفحه بارگذاری نمی‌شود».
 *
 * راه‌حل: با هر تغییر نسخهٔ فایل‌ها (version.txt — عمداً نه config که ممکن است
 * config:cache کهنه داشته باشد)، در «اولین درخواست» یک‌بار:
 *  ① کش‌های کهنه bootstrap (config/routes) حذف می‌شوند (نسخه قبلی کش شده بود)
 *  ② php artisan migrate --force (مایگریشن واحد گاردشده/idempotent — امن برای اجرای مکرر)
 *  ③ سیدر EssentialSeeder (مجوزها/سرفصل‌های جدید — firstOrCreate، بدون دست‌زدن به داده‌ها)
 * سپس فایل نشانگر نوشته می‌شود تا درخواست‌های بعدی فقط یک is_file بپردازند (~صفر هزینه).
 *
 * ایمنی:
 *  ▸ قفل flock ضد اجرای همزمان (دو بازدیدکننده همزمان پس از آپلود) — دومی منتظر اولی می‌ماند.
 *  ▸ شکست → نشانگر خطا با مهلت ۱۰ دقیقه (به‌جای کوبیدن دیتابیس در هر درخواست) + ثبت در لاگ.
 *  ▸ پیش از نصب (بدون installed.lock یا .env) هیچ کاری نمی‌کند — ویزارد نصب مسئول است.
 */
class EnsureSchemaCurrent
{
    /** مهلت تلاش مجدد پس از شکست (ثانیه) */
    private const RETRY_SECONDS = 600;

    public function handle(Request $request, Closure $next)
    {
        try {
            $version = self::filesVersion();
            if ($version === '' || is_file(self::markerPath($version))) {
                return $next($request); // حالت عادی: فقط یک is_file — بدون هیچ کوئری
            }
            $this->heal($version);
        } catch (\Throwable $e) {
            // خود-ترمیمی هرگز نباید سامانه را از دسترس خارج کند
            try {
                Log::warning('schema self-heal skipped: ' . $e->getMessage());
            } catch (\Throwable) {
            }
        }

        return $next($request);
    }

    /** نسخه فایل‌های مستقرشده — همیشه از version.txt (مصون از config:cache کهنه) */
    public static function filesVersion(): string
    {
        $v = @file_get_contents(base_path('version.txt'));
        return preg_replace('/[^0-9.]/', '', (string) $v);
    }

    public static function markerPath(string $version): string
    {
        return storage_path('framework/schema-ok-' . $version . '.marker');
    }

    private function heal(string $version): void
    {
        // پیش از نصب: ویزارد نصب خودش migrate می‌زند — دخالت نمی‌کنیم
        if (!is_file(storage_path('installed.lock')) || !is_file(base_path('.env'))) {
            return;
        }

        // شکست اخیر؟ تا ۱۰ دقیقه تلاش مجدد نکن (سایت با همان وضعیت بالا می‌ماند و لاگ راهنماست)
        $failMarker = storage_path('framework/schema-heal-failed.marker');
        if (is_file($failMarker) && (time() - (int) @filemtime($failMarker)) < self::RETRY_SECONDS) {
            return;
        }

        // 🔒 قفل بین‌پردازشی: فقط یک درخواست ترمیم می‌کند؛ بقیه منتظر می‌مانند و با نشانگر آماده رد می‌شوند
        $lockFile = storage_path('framework/schema-heal.lock');
        $fh = @fopen($lockFile, 'c');
        if (!$fh) return;
        try {
            if (!flock($fh, LOCK_EX)) return;
            if (is_file(self::markerPath($version))) return; // درخواست موازی قبلاً ترمیم کرد

            /* ① کش‌های bootstrap نسخه قبلی — config کش‌شده شماره/کلیدهای قدیمی دارد */
            foreach (['config.php', 'routes-v7.php', 'events.php'] as $stale) {
                @unlink(base_path('bootstrap/cache/' . $stale));
            }

            /* ② مایگریشن — مایگریشن واحد با گارد hasTable/hasColumn؛ اجرای تکراری = No-op سریع */
            Artisan::call('migrate', ['--force' => true]);

            /* ③ داده‌های ضروری نسخه جدید (مجوزها، سرفصل‌ها …) — firstOrCreate، داده کاربر دست‌نخورده */
            try {
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\EssentialSeeder', '--force' => true]);
            } catch (\Throwable $e) {
                Log::warning('schema self-heal seeder: ' . $e->getMessage());
            }

            /* ویوهای کامپایل‌شده قدیمی پاک شوند (هم‌نام ولی متفاوت — بلید هش‌محور است ولی پاکسازی مطمئن‌تر است) */
            try {
                Artisan::call('view:clear');
            } catch (\Throwable) {
            }

            /* ④ نشانگر موفقیت + پاکسازی نشانگرهای نسخه‌های قبلی و نشانگر خطا */
            foreach ((array) glob(storage_path('framework/schema-ok-*.marker')) as $old) @unlink($old);
            @unlink($failMarker);
            @file_put_contents(self::markerPath($version), date('c'));
            Log::info("✅ خود-ترمیمی اسکیما: دیتابیس با نسخه {$version} همگام شد (migrate + essential seed).");
        } catch (\Throwable $e) {
            @file_put_contents($failMarker, $e->getMessage());
            Log::error('⛔ خود-ترمیمی اسکیما ناموفق: ' . $e->getMessage()
                . ' — تا ' . (self::RETRY_SECONDS / 60) . ' دقیقه دیگر دوباره تلاش می‌شود. (اجرای دستی: php artisan migrate --force)');
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }
}
