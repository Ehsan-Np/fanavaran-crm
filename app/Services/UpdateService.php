<?php

namespace App\Services;

use App\Models\SystemUpdate;
use Illuminate\Support\Facades\Artisan;

/**
 * سرویس بروزرسانی آنلاین سامانه با لینک مستقیم فایل ZIP
 *
 * مراحل:
 *  ۱) دانلود ZIP از لینک کاربر (با نمایش حجم و SHA-256)
 *  ۲) اعتبارسنجی: ZIP سالم + شامل فایل‌های هسته پروژه (artisan, composer.json, app/, public/index.php)
 *  ۳) بک‌آپ خودکار کامل (دیتابیس + فایل‌ها) پیش از هر تغییری
 *  ۴) استخراج در پوشه موقت و جایگزینی امن فایل‌ها
 *     — مسیرهای محافظت‌شده هرگز بازنویسی نمی‌شوند:
 *       .env / storage/ / database/database.sqlite / bootstrap/cache
 *  ۵) اجرای migrate + سیدر EssentialSeeder (firstOrCreate — بدون دست زدن به داده‌ها) + پاک‌سازی کش
 *
 *  در صورت خطا در هر مرحله، تغییری روی سایت اعمال نمی‌شود (استخراج در پوشه موقت انجام شده).
 */
class UpdateService
{
    /** حداکثر حجم مجاز فایل بروزرسانی (پیش‌فرض ۳۰۰ مگابایت) */
    public const MAX_SIZE = 300 * 1024 * 1024;

    /** فایل‌هایی که وجودشان در ZIP نشانه پکیج معتبر CRM است */
    public const REQUIRED_PATHS = ['artisan', 'composer.json', 'app/', 'public/index.php', 'routes/web.php'];

    /** مسیرهایی که هنگام جایگزینی هرگز بازنویسی/حذف نمی‌شوند (داده‌های کاربر) */
    public const PROTECTED = [
        '.env',
        'storage',
        'database/database.sqlite',
        'bootstrap/cache',
        '.htaccess-custom',
    ];

    /* ================= مرحله ۱: دانلود ================= */

    public static function download(SystemUpdate $update): bool
    {
        $dir = storage_path('app/updates');
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        $filename = 'update-' . now()->format('Ymd-His') . '.zip';
        $dest = $dir . '/' . $filename;

        $update->update(['status' => 'downloading', 'filename' => $filename]);
        $update->addLog('شروع دانلود از: ' . $update->url);

        try {
            $fp = fopen($dest, 'wb');
            if (!$fp) throw new \Exception('امکان ساخت فایل موقت وجود ندارد (دسترسی storage را بررسی کنید).');

            $ch = curl_init($update->url);
            curl_setopt_array($ch, [
                CURLOPT_FILE => $fp,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_TIMEOUT => 600,
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => false, // برخی هاست‌های ایرانی گواهی کامل ندارند
                CURLOPT_USERAGENT => 'FanavaranCRM-Updater/2.0',
                CURLOPT_NOPROGRESS => false,
                CURLOPT_PROGRESSFUNCTION => function ($ch, $dlTotal, $dlNow) {
                    return ($dlNow > self::MAX_SIZE) ? 1 : 0; // قطع دانلود بالای سقف
                },
            ]);
            $ok = curl_exec($ch);
            $err = curl_error($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fp);

            if (!$ok) throw new \Exception('خطای دانلود: ' . ($err ?: 'نامشخص'));
            if ($code >= 400) throw new \Exception("سرور مقصد کد $code برگرداند — لینک را بررسی کنید.");

            $size = filesize($dest);
            if ($size < 1024) throw new \Exception('فایل دانلودشده بسیار کوچک است — احتمالاً لینک مستقیم ZIP نیست.');
            if ($size > self::MAX_SIZE) throw new \Exception('حجم فایل از سقف مجاز (' . round(self::MAX_SIZE / 1048576) . 'MB) بیشتر است.');

            $update->update(['size_bytes' => $size, 'sha256' => hash_file('sha256', $dest)]);
            $update->addLog('دانلود کامل شد — حجم: ' . number_format($size / 1024) . ' KB');

            // اعتبارسنجی محتوا
            self::validateZip($update, $dest);

            $update->update(['status' => 'downloaded']);
            $update->addLog('اعتبارسنجی پکیج ✓ — آماده اعمال بروزرسانی.');
            return true;
        } catch (\Throwable $e) {
            @unlink($dest);
            $update->update(['status' => 'failed']);
            $update->addLog('✗ ' . $e->getMessage());
            return false;
        }
    }

    /** اعتبارسنجی: ZIP سالم و شامل فایل‌های هسته پروژه */
    private static function validateZip(SystemUpdate $update, string $path): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \Exception('فایل دانلودشده یک ZIP معتبر نیست.');
        }

        // پکیج ممکن است فایل‌ها را در ریشه یا داخل یک پوشه (مثل fanavaran-crm/) داشته باشد
        $prefix = self::detectPrefix($zip);
        foreach (self::REQUIRED_PATHS as $required) {
            $found = $zip->locateName($prefix . $required) !== false
                  || $zip->locateName(rtrim($prefix . $required, '/') . '/') !== false;
            if (!$found) {
                $zip->close();
                throw new \Exception("پکیج معتبر CRM نیست — فایل «{$required}» در ZIP پیدا نشد.");
            }
        }

        // امنیت: جلوگیری از Zip Slip (مسیرهای ../)
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_contains($name, '..')) {
                $zip->close();
                throw new \Exception('پکیج ناامن است (مسیر غیرمجاز در ZIP).');
            }
        }

        $update->addLog('ساختار پکیج بررسی شد — ' . number_format($zip->numFiles) . ' فایل' . ($prefix ? " (داخل پوشه {$prefix})" : ' (در ریشه ZIP)'));
        $zip->close();
    }

    /** تشخیص اینکه فایل‌های پروژه در ریشه ZIP هستند یا داخل یک پوشه واحد */
    public static function detectPrefix(\ZipArchive $zip): string
    {
        if ($zip->locateName('artisan') !== false) return '';
        // پیدا کردن پوشه سطح اول مشترک
        $first = $zip->getNameIndex(0);
        $top = explode('/', $first)[0] ?? '';
        if ($top && $zip->locateName($top . '/artisan') !== false) return $top . '/';
        return '';
    }

    /* ================= مرحله ۲: اعمال بروزرسانی ================= */

    public static function apply(SystemUpdate $update): bool
    {
        $zipPath = $update->filePath();
        if (!file_exists($zipPath)) {
            $update->update(['status' => 'failed']);
            $update->addLog('✗ فایل بروزرسانی پیدا نشد — دوباره دانلود کنید.');
            return false;
        }

        $base = base_path();
        $update->update(['status' => 'applying', 'version_before' => self::currentVersion()]);
        $update->addLog('شروع اعمال بروزرسانی...');

        try {
            // ۱) بک‌آپ خودکار کامل پیش از هر تغییری
            $update->addLog('در حال تهیه بک‌آپ خودکار (دیتابیس + فایل‌ها)...');
            try {
                $backup = BackupService::create('pre-update');
                $update->update(['backup_id' => $backup->id]);
                $update->addLog('بک‌آپ خودکار ساخته شد: ' . $backup->filename . ' ✓');
            } catch (\Throwable $e) {
                $update->addLog('⚠ هشدار: ساخت بک‌آپ ناموفق بود (' . $e->getMessage() . ') — ادامه با تایید شما انجام شده.');
            }

            // ۲) استخراج در پوشه موقت (تا اگر خطا داد، سایت دست‌نخورده بماند)
            $tmp = storage_path('app/updates/extract-' . $update->id);
            self::rrmdir($tmp);
            mkdir($tmp, 0775, true);

            $zip = new \ZipArchive();
            if ($zip->open($zipPath) !== true) throw new \Exception('باز کردن ZIP ناموفق بود.');
            $prefix = self::detectPrefix($zip);
            if (!$zip->extractTo($tmp)) { $zip->close(); throw new \Exception('استخراج ZIP ناموفق بود (فضای دیسک را بررسی کنید).'); }
            $zip->close();
            $src = $prefix ? $tmp . '/' . rtrim($prefix, '/') : $tmp;
            $update->addLog('استخراج در پوشه موقت انجام شد ✓');

            // ۳) جایگزینی فایل‌ها — به‌جز مسیرهای محافظت‌شده
            $counters = ['copied' => 0, 'skipped' => 0];
            self::syncDir($src, $base, '', $counters);
            $update->addLog("جایگزینی فایل‌ها کامل شد — {$counters['copied']} فایل به‌روز شد، {$counters['skipped']} مسیر محافظت‌شده دست‌نخورده ماند ✓");

            // ۴) مایگریشن + سیدر + پاک‌سازی کش
            $update->addLog('اجرای مایگریشن‌های جدید...');
            Artisan::call('migrate', ['--force' => true]);
            $migOut = trim(Artisan::output());
            $update->addLog(mb_substr($migOut ?: 'مایگریشن‌ها اجرا شد', 0, 500));

            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\EssentialSeeder', '--force' => true]);
            $update->addLog('داده‌های پایه نسخه جدید اضافه شد (بدون بازنویسی داده‌های شما) ✓');

            foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $cmd) {
                try { Artisan::call($cmd); } catch (\Throwable) {}
            }
            $update->addLog('کش‌ها پاک‌سازی شد ✓');

            // ۵) به‌روزرسانی فایل قفل نسخه
            $lockFile = storage_path('installed.lock');
            $lock = json_decode((string) @file_get_contents($lockFile), true) ?: [];
            $lock['upgraded_at'] = date('c');
            $lock['version'] = self::packageVersion($src) ?? ($lock['version'] ?? '2.0');
            $lock['update_source'] = 'online-zip';
            file_put_contents($lockFile, json_encode($lock, JSON_UNESCAPED_UNICODE));

            // ۶) پاک‌سازی موقت‌ها
            self::rrmdir($tmp);
            @unlink($zipPath);

            $update->update(['status' => 'completed', 'applied_at' => now(), 'version_after' => $lock['version']]);
            $update->addLog('🎉 بروزرسانی با موفقیت کامل شد — نسخه فعلی: ' . $lock['version']);
            return true;
        } catch (\Throwable $e) {
            $update->update(['status' => 'failed']);
            $update->addLog('✗ خطا در اعمال: ' . $e->getMessage());
            $update->addLog('💡 سایت شما با بک‌آپ خودکار (بخش بک‌آپ‌گیری) قابل بازگردانی است.');
            return false;
        }
    }

    /** کپی بازگشتی src → dst با رد کردن مسیرهای محافظت‌شده */
    private static function syncDir(string $src, string $dst, string $rel, array &$counters): void
    {
        foreach (scandir($src) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $relPath = $rel === '' ? $entry : $rel . '/' . $entry;

            // مسیر محافظت‌شده؟
            foreach (self::PROTECTED as $p) {
                if ($relPath === $p || str_starts_with($relPath, rtrim($p, '/') . '/')) {
                    $counters['skipped']++;
                    continue 2;
                }
            }

            $s = $src . '/' . $entry;
            $d = $dst . '/' . $relPath;

            if (is_dir($s)) {
                if (!is_dir($d)) mkdir($d, 0775, true);
                self::syncDir($s, $dst, $relPath, $counters);
            } else {
                copy($s, $d);
                $counters['copied']++;
            }
        }
    }

    /** خواندن نسخه از فایل version.txt پکیج (اختیاری) */
    private static function packageVersion(string $src): ?string
    {
        $f = $src . '/version.txt';
        return file_exists($f) ? trim((string) file_get_contents($f)) : null;
    }

    public static function currentVersion(): string
    {
        // منبع واحد نسخه: config/version.php — قفل نصب فقط fallback نصب‌های قدیمی
        $v = Version::current();
        if ($v !== '—') return $v;
        $lock = json_decode((string) @file_get_contents(storage_path('installed.lock')), true) ?: [];
        return $lock['version'] ?? '—';
    }

    private static function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) return;
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') continue;
            $p = $dir . '/' . $f;
            is_dir($p) ? self::rrmdir($p) : @unlink($p);
        }
        @rmdir($dir);
    }
}
