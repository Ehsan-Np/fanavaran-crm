<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🩺 (v5.57) صفحه سلامت سامانه — یک نگاه، همه شریان‌های حیاتی
 *
 * برای مدیر روی هاست اشتراکی (بدون SSH) پاسخ می‌دهد:
 *  ▸ کرون schedule:run کار می‌کند؟ (ضربان health_last_schedule — هر دقیقه مهر می‌خورد)
 *  ▸ صف پیام‌ها عقب افتاده؟ Job شکست‌خورده داریم؟
 *  ▸ دیتابیس/دیسک چقدر پر شده؟ آخرین بک‌آپ کی بود؟
 *  ▸ خطاهای امروز لاگ + راستی‌آزمایی کش و پوشه‌های قابل‌نوشتن و افزونه‌های PHP
 *  ▸ نشست‌های فعال کاربران + «قطع تکی» هر دستگاه
 */
class HealthController extends Controller
{
    public function index(Request $r)
    {
        $checks = [];

        /* ── ⏰ ضربان کران (schedule:run هر دقیقه باید این مهر را تازه کند) ── */
        $lastCron = AppSetting::get('health_last_schedule');
        $cronLag = $lastCron ? now()->diffInMinutes(\Carbon\Carbon::parse($lastCron)) : null;
        $checks['cron'] = [
            'label' => 'کران زمان‌بند (schedule:run)',
            'ok' => $cronLag !== null && $cronLag <= 5,
            'value' => $lastCron
                ? ('آخرین ضربان: ' . \Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($lastCron))->format('Y/m/d H:i') . " ({$cronLag} دقیقه پیش)")
                : 'هرگز اجرا نشده',
            'hint' => 'در cPanel کرون «* * * * * php artisan schedule:run» را تنظیم کنید — بک‌آپ شبانه، یادآورها و خلاصه صبحگاهی به آن وابسته‌اند.',
        ];

        /* ── 📤 صف پیام‌ها ── */
        $pendingJobs = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;
        $checks['queue'] = [
            'label' => 'صف ارسال پیام‌ها',
            'ok' => $failedJobs === 0 && $pendingJobs < 200,
            'value' => "در صف: {$pendingJobs} — شکست‌خورده: {$failedJobs}",
            'hint' => $failedJobs > 0 ? 'Job شکست‌خورده دارید — درگاه‌های ارسال (توکن ربات/پیامک) را بررسی کنید.' : 'سالم — صف با همان کران دقیقه‌ای تخلیه می‌شود.',
        ];

        /* ── 🗄 دیتابیس ── */
        $driver = DB::connection()->getDriverName();
        $dbSize = 0;
        try {
            if ($driver === 'sqlite') {
                $path = DB::connection()->getDatabaseName();
                $dbSize = is_file($path) ? filesize($path) : 0;
            } else {
                $dbSize = (int) DB::table('information_schema.TABLES')
                    ->whereRaw('table_schema = DATABASE()')
                    ->selectRaw('SUM(data_length + index_length) s')->value('s');
            }
        } catch (\Throwable) {
        }
        $auditRows = Schema::hasTable('audit_logs') ? (int) DB::table('audit_logs')->count() : 0;
        $checks['db'] = [
            'label' => 'دیتابیس (' . ($driver === 'sqlite' ? 'SQLite' : 'MySQL/MariaDB') . ')',
            'ok' => $dbSize < 500 * 1024 * 1024,
            'value' => 'حجم: ' . self::fmtBytes($dbSize) . " — ردیف‌های لاگ ممیزی: " . number_format($auditRows),
            'hint' => 'با سیاست نگهداشت (تنظیمات ← پیشرفته) لاگ‌های کهنه خودکار هرس می‌شوند.',
        ];

        /* ── 💽 دیسک هاست ── */
        $free = @disk_free_space(base_path()) ?: 0;
        $total = @disk_total_space(base_path()) ?: 0;
        $usedPct = $total > 0 ? round((1 - $free / $total) * 100) : 0;
        $checks['disk'] = [
            'label' => 'فضای دیسک هاست',
            'ok' => $free > 200 * 1024 * 1024,
            'value' => 'آزاد: ' . self::fmtBytes($free) . ' از ' . self::fmtBytes($total) . " ({$usedPct}٪ پر)",
            'hint' => 'کمتر از ۲۰۰ مگابایت آزاد = خطر شکست بک‌آپ و آپلود.',
        ];

        /* ── 📦 حجم پیوست‌ها و بک‌آپ‌ها (storage/app) ── */
        $storageSize = self::dirSize(storage_path('app'));
        $checks['storage'] = [
            'label' => 'فایل‌های سامانه (storage/app)',
            'ok' => true,
            'value' => self::fmtBytes($storageSize),
            'hint' => 'شامل پیوست‌ها، مدارک پرسنلی و بک‌آپ‌ها.',
        ];

        /* ── 🗄️ آخرین بک‌آپ ── */
        $lastBackup = null;
        try {
            $lastBackup = \App\Models\Backup::orderByDesc('id')->first();
        } catch (\Throwable) {
        }
        $backupAge = $lastBackup ? now()->diffInHours($lastBackup->created_at) : null;
        $checks['backup'] = [
            'label' => 'آخرین بک‌آپ',
            'ok' => $backupAge !== null && $backupAge <= 48,
            'value' => $lastBackup
                ? \Morilog\Jalali\Jalalian::fromCarbon($lastBackup->created_at)->format('Y/m/d H:i') . " ({$backupAge} ساعت پیش)"
                : 'هیچ بک‌آپی وجود ندارد!',
            'hint' => 'بک‌آپ خودکار شبانه را در بخش بک‌آپ‌گیری فعال نگه دارید.',
        ];

        /* ── 🧾 لاگ خطا ── */
        $logPath = storage_path('logs/laravel.log');
        $logSize = is_file($logPath) ? filesize($logPath) : 0;
        $todayErrors = self::todayErrorCount($logPath);
        $checks['log'] = [
            'label' => 'لاگ خطای سامانه',
            'ok' => $todayErrors === 0,
            'value' => 'حجم فایل: ' . self::fmtBytes($logSize) . " — خطاهای امروز: {$todayErrors}",
            'hint' => $todayErrors > 0 ? 'ریز خطاها در storage/logs/laravel.log — در پایین صفحه، آخرین‌ها آمده است.' : 'امروز خطایی ثبت نشده.',
        ];

        /* ── ⚡ کش ── */
        $cacheOk = false;
        try {
            \Cache::put('health_probe', 'ok', 30);
            $cacheOk = \Cache::get('health_probe') === 'ok';
        } catch (\Throwable) {
        }
        $checks['cache'] = [
            'label' => 'کش برنامه (' . config('cache.default') . ')',
            'ok' => $cacheOk,
            'value' => $cacheOk ? 'نوشتن/خواندن سالم' : 'خطا در کش!',
            'hint' => 'کش داشبوردها و تنظیمات روی همین درایور است.',
        ];

        /* ── 📂 پوشه‌های قابل‌نوشتن ── */
        $dirs = ['storage/app', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'];
        $badDirs = array_values(array_filter($dirs, fn ($d) => !is_writable(base_path($d))));
        $checks['writable'] = [
            'label' => 'مجوز نوشتن پوشه‌ها',
            'ok' => !count($badDirs),
            'value' => count($badDirs) ? ('غیرقابل نوشتن: ' . implode('، ', $badDirs)) : 'هر ۵ پوشه حیاتی قابل نوشتن',
            'hint' => 'روی هاست: مجوز 755/775 و مالک صحیح فایل‌ها.',
        ];

        /* ── 🧩 افزونه‌های PHP ── */
        $needExt = ['mbstring', 'gd', 'zip', 'curl', 'intl', 'bcmath', $driver === 'sqlite' ? 'pdo_sqlite' : 'pdo_mysql'];
        $missing = array_values(array_filter($needExt, fn ($e) => !extension_loaded($e)));
        $checks['php'] = [
            'label' => 'PHP ' . PHP_VERSION . ' + افزونه‌ها',
            'ok' => !count($missing),
            'value' => count($missing) ? ('افزونه غایب: ' . implode('، ', $missing)) : 'همه افزونه‌های لازم فعال',
            'hint' => 'memory_limit: ' . ini_get('memory_limit') . ' — upload_max_filesize: ' . ini_get('upload_max_filesize'),
        ];

        /* ── 🖥 نشست‌های فعال (۳۰ دقیقه اخیر = آنلاین) ── */
        $sessions = UserSession::with('user')->orderByDesc('last_seen')->limit(100)->get();
        $onlineCount = $sessions->where('last_seen', '>=', now()->subMinutes(30))->count();

        /* ── ✂️ آخرین خطاهای لاگ (فقط سطرهای ERROR — حداکثر ۱۵) ── */
        $recentErrors = self::tailErrors($logPath, 15);

        return view('health.index', [
            'checks' => $checks,
            'sessions' => $sessions,
            'onlineCount' => $onlineCount,
            'recentErrors' => $recentErrors,
            'currentSid' => $r->session()->getId(),
            'okCount' => collect($checks)->where('ok', true)->count(),
        ]);
    }

    /** 🔌 قطع تکی نشست (مدیر: هر نشستی جز نشست جاری خودش) */
    public function killSession(Request $r, UserSession $usession)
    {
        return self::terminate($r, $usession, true);
    }

    /** 🔌 قطع تکی نشست خود کاربر (صفحه امنیت حساب — فقط نشست‌های خودش) */
    public function killOwnSession(Request $r, UserSession $usession)
    {
        abort_unless((int) $usession->user_id === (int) auth()->id(), 403, 'این نشست متعلق به شما نیست.');
        return self::terminate($r, $usession, false);
    }

    private static function terminate(Request $r, UserSession $usession, bool $byAdmin)
    {
        if ($usession->sid === $r->session()->getId()) {
            return back()->with('err', 'این «نشست جاری» خود شماست — برای خروج از همین دستگاه از دکمه خروج استفاده کنید.');
        }
        try {
            /* حذف فایل نشست سرور → آن دستگاه در اولین درخواست بعدی به صفحه ورود می‌رود */
            app('session')->getHandler()->destroy($usession->sid);
        } catch (\Throwable) {
        }
        /* 🍪 چرخش توکن remember-me آن کاربر — وگرنه دستگاه قطع‌شده با کوکی
         * «مرا به خاطر بسپار» بی‌صدا دوباره وارد می‌شد و قطع بی‌اثر بود (کشف تست زنده).
         * اثر جانبی شفاف: ورود خودکارِ سایر دستگاه‌های همان کاربر هم پس از پایان
         * نشست فعلی‌شان نیاز به ورود مجدد دارد — نشست‌های باز فعلی دست‌نخورده می‌مانند. */
        try {
            if ($u = \App\Models\User::find($usession->user_id)) {
                $u->setRememberToken(\Illuminate\Support\Str::random(60));
                $u->saveQuietly();
            }
        } catch (\Throwable) {
        }
        \App\Services\AuditLogger::deleted($usession);
        $who = $usession->user?->name ?? ('کاربر #' . $usession->user_id);
        $usession->delete();
        return back()->with('ok', "🔌 نشست {$who} ({$usession->ip}) قطع شد — آن دستگاه باید دوباره وارد شود.");
    }

    /* ═══════════ ابزارهای کمکی ═══════════ */

    private static function fmtBytes(int|float $b): string
    {
        if ($b >= 1024 ** 3) return number_format($b / 1024 ** 3, 1) . ' گیگابایت';
        if ($b >= 1024 ** 2) return number_format($b / 1024 ** 2, 1) . ' مگابایت';
        if ($b >= 1024) return number_format($b / 1024) . ' کیلوبایت';
        return number_format($b) . ' بایت';
    }

    /** حجم بازگشتی پوشه — با سقف ۵۰هزار فایل (ضد هنگ روی آرشیوهای غول) */
    private static function dirSize(string $path): int
    {
        $size = 0;
        $n = 0;
        try {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile()) $size += $f->getSize();
                if (++$n > 50000) break;
            }
        } catch (\Throwable) {
        }
        return $size;
    }

    /** شمارش خطاهای «امروز» — فقط ۲۵۶ کیلوبایت انتهای فایل خوانده می‌شود (لاگ چندصدمگی هاست را نمی‌بلعد) */
    private static function todayErrorCount(string $path): int
    {
        $tail = self::tailFile($path, 256 * 1024);
        if ($tail === '') return 0;
        $today = now()->format('Y-m-d');
        return preg_match_all('/^\[' . preg_quote($today, '/') . '[^\]]*\]\s+\w+\.ERROR/m', $tail);
    }

    /** آخرین سطرهای ERROR لاگ (خط اول هر رخداد) */
    private static function tailErrors(string $path, int $limit): array
    {
        $tail = self::tailFile($path, 256 * 1024);
        if ($tail === '') return [];
        preg_match_all('/^\[[^\]]+\]\s+\w+\.ERROR:.*$/m', $tail, $m);
        return array_slice(array_reverse($m[0] ?? []), 0, $limit);
    }

    private static function tailFile(string $path, int $bytes): string
    {
        if (!is_file($path) || !($size = filesize($path))) return '';
        $fh = @fopen($path, 'r');
        if (!$fh) return '';
        if ($size > $bytes) fseek($fh, -$bytes, SEEK_END);
        $data = (string) stream_get_contents($fh);
        fclose($fh);
        return $data;
    }
}
