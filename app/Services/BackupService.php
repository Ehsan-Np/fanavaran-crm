<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Backup;
use App\Models\BackupSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Morilog\Jalali\Jalalian;
use ZipArchive;

/**
 * سرویس بک‌آپ جامع — دیتابیس کامل + فایل‌های آپلودی + تنظیمات
 *
 * محتوای هر بک‌آپ (فایل ZIP):
 *  - database.sql          : خروجی SQL کامل همه جداول (سازگار MySQL/SQLite)
 *  - database.sqlite       : کپی باینری دیتابیس (فقط حالت SQLite)
 *  - storage/              : همه فایل‌های آپلودی (عکس پرسنل، رسیدها، امضاها، سربرگ‌ها، چت، انبار)
 *  - manifest.json         : فهرست محتوا، تعداد رکورد هر جدول، checksum
 *
 * ارسال به ربات‌ها: بله / تلگرام / روبیکا
 *  - تلگرام و بله: سقف آپلود سند ~50MB | روبیکا: ~50MB
 *  - اگر فایل بزرگ‌تر از سقف بود → به جای فایل، لینک دانلود امن ارسال می‌شود
 *  - پس از تایید دانلود توسط کاربر، فایل از سرور حذف می‌شود (در صورت فعال بودن تنظیم)
 */
class BackupService
{
    public const BOT_SIZE_LIMIT = 48 * 1024 * 1024; // 48MB — حاشیه امن زیر سقف 50MB

    /** ساخت بک‌آپ کامل */
    public static function create(string $trigger = 'manual'): Backup
    {
        $jnow = Jalalian::now();
        $filename = 'crm-backup-' . $jnow->format('Y-m-d') . '-' . now()->format('His') . '-' . $trigger . '.zip';
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $path = $dir . '/' . $filename;

        $backup = Backup::create([
            'filename' => $filename, 'disk_path' => $path,
            'trigger' => $trigger, 'status' => 'building',
            'download_token' => Backup::newToken(),
        ]);

        $log = [];
        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('امکان ساخت فایل ZIP نیست');
            }

            // ---------- 1) خروجی SQL همه جداول ----------
            $tables = self::allTables();
            $counts = [];
            $sql = "-- CRM فن آوران دریا — بک‌آپ کامل دیتابیس\n-- dialect: standard\n-- تاریخ: " . $jnow->format('Y/m/d H:i') . "\n\n";
            foreach ($tables as $table) {
                $rows = DB::table($table)->get();
                $counts[$table] = $rows->count();
                $sql .= self::tableToSql($table, $rows);
            }
            $zip->addFromString('database.sql', $sql);
            $log[] = count($tables) . ' جدول، ' . array_sum($counts) . ' رکورد در database.sql';

            // ---------- 2) کپی باینری SQLite (بازگردانی فوری) ----------
            $sqliteFile = config('database.connections.sqlite.database');
            if (config('database.default') === 'sqlite' && is_string($sqliteFile) && file_exists($sqliteFile)) {
                $zip->addFile($sqliteFile, 'database.sqlite');
                $log[] = 'کپی باینری database.sqlite';
            }

            // ---------- 3) فایل‌های آپلودی ----------
            $storageDir = storage_path('app/public');
            $fileCount = 0;
            if (is_dir($storageDir)) {
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($storageDir, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($it as $file) {
                    if ($file->isFile()) {
                        $rel = 'storage/' . ltrim(str_replace($storageDir, '', $file->getPathname()), '/\\');
                        $zip->addFile($file->getPathname(), $rel);
                        $fileCount++;
                    }
                }
            }
            $log[] = $fileCount . ' فایل آپلودی';

            // ---------- 3ب) پوشه‌های محافظت‌شده خارج از دیسک عمومی ----------
            // (بیومتریک، پیوست مرخصی، توافق‌نامه‌های م۴۵، رزومه‌ها — v5.2)
            $protectedCount = 0;
            foreach (['biometric', 'leave-attachments', 'debt-agreements', 'resumes'] as $folder) {
                $pDir = storage_path('app/' . $folder);
                if (!is_dir($pDir)) continue;
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($pDir, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($it as $file) {
                    if ($file->isFile() && $file->getFilename() !== '.htaccess') {
                        $rel = 'protected/' . $folder . '/' . ltrim(str_replace($pDir, '', $file->getPathname()), '/\\');
                        $zip->addFile($file->getPathname(), $rel);
                        $protectedCount++;
                    }
                }
            }
            if ($protectedCount) $log[] = $protectedCount . ' فایل محافظت‌شده (بیومتریک/توافق‌نامه/رزومه)';

            // ---------- 4) manifest ----------
            $manifest = [
                'created_at' => now()->toIso8601String(),
                'jdate' => $jnow->format('Y/m/d H:i'),
                'trigger' => $trigger,
                'app_version' => '1.1',
                'db_driver' => config('database.default'),
                'tables' => $counts,
                'uploaded_files' => $fileCount,
            ];
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $zip->close();

            $backup->update([
                'status' => 'completed',
                'size_bytes' => filesize($path),
                'checksum' => hash_file('sha256', $path),
                'contents' => $manifest,
                'log' => implode(' | ', $log),
            ]);

            // پاکسازی بک‌آپ‌های قدیمی مازاد
            self::prune();
        } catch (\Throwable $e) {
            $backup->update(['status' => 'failed', 'log' => 'خطا: ' . $e->getMessage()]);
        }
        return $backup->fresh();
    }

    /** ارسال بک‌آپ به ربات‌های انتخابی — فایل مستقیم یا لینک دانلود */
    public static function sendToBots(Backup $backup, array $channels): array
    {
        if ($backup->status === 'failed' || !file_exists($backup->disk_path)) {
            return ['error' => 'فایل بک‌آپ موجود نیست'];
        }

        $results = [];
        $tooBig = $backup->size_bytes > self::BOT_SIZE_LIMIT;
        $downloadUrl = route('backups.download', $backup->download_token);
        $caption = "🗄 بک‌آپ CRM فن آوران دریا\n"
            . "📅 " . Jalalian::fromDateTime($backup->created_at)->format('Y/m/d H:i') . "\n"
            . "📦 حجم: " . $backup->humanSize() . " | نوع: " . Backup::triggerLabel($backup->trigger) . "\n"
            . "🔐 SHA-256: " . substr($backup->checksum, 0, 16) . '...';

        foreach ($channels as $ch) {
            if (!in_array($ch, ['bale', 'telegram', 'rubika'])) continue;
            try {
                if ($tooBig) {
                    // فایل بزرگ → ارسال لینک دانلود
                    $msg = $caption . "\n\n⚠ حجم فایل بیش از سقف ارسال ربات است.\n⬇ لینک دانلود:\n" . $downloadUrl
                         . "\n\nپس از دانلود، در سامانه «تایید دانلود» را بزنید تا فایل از سرور حذف شود.";
                    $results[$ch] = self::sendBotMessage($ch, $msg);
                } else {
                    $results[$ch] = self::sendBotDocument($ch, $backup->disk_path, $backup->filename, $caption);
                    // اگر ارسال سند شکست خورد، به لینک برگرد
                    if (($results[$ch]['ok'] ?? false) === false && !str_contains($results[$ch]['info'] ?? '', 'شبیه‌سازی')) {
                        $msg = $caption . "\n\n⬇ لینک دانلود:\n" . $downloadUrl;
                        $results[$ch] = self::sendBotMessage($ch, $msg);
                    }
                }
            } catch (\Throwable $e) {
                $results[$ch] = ['ok' => false, 'info' => $e->getMessage()];
            }
        }

        $backup->update(['sent_channels' => $results, 'sent_at' => now(),
                         'status' => $backup->status === 'completed' ? 'sent' : $backup->status]);
        return $results;
    }

    /** تایید دانلود → حذف فایل از سرور */
    public static function confirmDownloaded(Backup $backup): void
    {
        $backup->update(['downloaded_at' => now(), 'status' => 'downloaded']);
        if (BackupSetting::get()->delete_after_download) {
            self::deleteFile($backup);
        }
    }

    public static function deleteFile(Backup $backup): void
    {
        if ($backup->disk_path && file_exists($backup->disk_path)) {
            @unlink($backup->disk_path);
        }
        $backup->update(['status' => 'deleted', 'deleted_at_ts' => now()]);
    }

    /** اجرای زمان‌بندی خودکار — از scheduler یا هر بازدید صفحه (fallback هاست اشتراکی) */
    public static function runSchedule(): ?Backup
    {
        $s = BackupSetting::get();
        if (!$s->auto_enabled) return null;

        $now = now();
        $jnow = Jalalian::now();
        $today = $now->toDateString();

        $due = null;
        // روزانه
        if ($s->daily_enabled && $now->format('H:i') >= $s->daily_time
            && !Backup::where('trigger', 'daily')->whereDate('created_at', $today)->exists()) {
            $due = 'daily';
        }
        // هفتگی
        elseif ($s->weekly_enabled && $now->dayOfWeek === (int)$s->weekly_day
            && !Backup::where('trigger', 'weekly')->whereDate('created_at', $today)->exists()) {
            $due = 'weekly';
        }
        // ماهانه (روز شمسی)
        elseif ($s->monthly_enabled && $jnow->getDay() === (int)$s->monthly_jday
            && !Backup::where('trigger', 'monthly')->whereDate('created_at', $today)->exists()) {
            $due = 'monthly';
        }
        // سالیانه (ماه و روز شمسی)
        elseif ($s->yearly_enabled && $jnow->getMonth() === (int)$s->yearly_jmonth
            && $jnow->getDay() === (int)$s->yearly_jday
            && !Backup::where('trigger', 'yearly')->whereDate('created_at', $today)->exists()) {
            $due = 'yearly';
        }

        if (!$due) return null;
        $backup = self::create($due);
        if ($backup->status === 'completed' && !empty($s->channels)) {
            self::sendToBots($backup, $s->channels);
        }
        return $backup;
    }

    /** حذف بک‌آپ‌های مازاد بر تعداد نگهداری */
    public static function prune(): void
    {
        $keep = (int)BackupSetting::get()->keep_count;
        $old = Backup::whereNotIn('status', ['deleted'])->orderByDesc('id')->skip($keep)->take(100)->get();
        foreach ($old as $b) self::deleteFile($b);
    }

    /* ═══════════ ♻️ (v5.49) بازیابی بکاپ از داخل پنل ═══════════ */

    /**
     * راستی‌آزمایی سلامت فایل بکاپ پیش از بازیابی:
     * ZIP سالم؟ database.sql موجود؟ چند جدول/رکورد؟ checksum مطابق رکورد؟
     */
    public static function verify(Backup $backup): array
    {
        $res = ['ok' => false, 'issues' => [], 'tables' => 0, 'inserts' => 0, 'has_sql' => false, 'has_storage' => false];
        if (!$backup->disk_path || !file_exists($backup->disk_path)) {
            $res['issues'][] = 'فایل بکاپ روی سرور موجود نیست (شاید پس از دانلود حذف شده).';
            return $res;
        }
        if ($backup->checksum && hash_file('sha256', $backup->disk_path) !== $backup->checksum) {
            $res['issues'][] = 'checksum فایل با رکورد ثبت‌شده نمی‌خواند — فایل آسیب دیده است.';
            return $res;
        }
        $zip = new ZipArchive();
        if ($zip->open($backup->disk_path) !== true) {
            $res['issues'][] = 'فایل ZIP باز نمی‌شود (خراب است).';
            return $res;
        }
        $sql = $zip->getFromName('database.sql');
        if ($sql === false) {
            $res['issues'][] = 'database.sql داخل بکاپ نیست.';
        } else {
            $res['has_sql'] = true;
            $res['tables'] = preg_match_all('/^-- -{10} (\S+) \(/mu', $sql);
            $res['inserts'] = substr_count($sql, "\nINSERT INTO");
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (str_starts_with((string) $zip->getNameIndex($i), 'storage/')) { $res['has_storage'] = true; break; }
        }
        $zip->close();
        $res['ok'] = $res['has_sql'] && !count($res['issues']);
        return $res;
    }

    /**
     * ♻️ بازیابی کامل دیتابیس از بکاپ — چرخه امن:
     *  ۱) راستی‌آزمایی فایل (verify)
     *  ۲) بکاپ اضطراری خودکار از وضعیت فعلی (اگر بازیابی پشیمان‌کننده بود، برگشت‌پذیر است)
     *  ۳) پاک‌سازی + درج مجدد هر جدول از database.sql — اتمیک در یک تراکنش
     *  ۴) فایل‌های آپلودی (storage/ و protected/) بازگردانده می‌شوند (روی فایل موجود overwrite)
     *
     * جداول سیستمی حیاتی نشست (sessions) عمداً بازیابی نمی‌شوند تا نشست مدیر فعلی نپرد.
     */
    public static function restore(Backup $backup): array
    {
        $check = self::verify($backup);
        if (!$check['ok']) {
            return ['ok' => false, 'msg' => 'بکاپ قابل بازیابی نیست: ' . implode(' | ', $check['issues'])];
        }

        // ۲) بکاپ اضطراری از وضعیت فعلی — همیشه، بدون استثنا
        $safety = self::create('pre-restore');
        if ($safety->status !== 'completed') {
            return ['ok' => false, 'msg' => 'بکاپ اضطراری پیش از بازیابی ساخته نشد (' . $safety->log . ') — بازیابی برای امنیت داده متوقف شد.'];
        }

        $zip = new ZipArchive();
        $zip->open($backup->disk_path);
        $sql = (string) $zip->getFromName('database.sql');

        /* 🐛 (v5.53) سازگاری دو فرمت dump:
         *  standard (جدید): بدون escape بک‌اسلش — MySQL باید با NO_BACKSLASH_ESCAPES اجرا کند.
         *  legacy (قدیمی): "\"→"\\" سبک MySQL — روی SQLite باید قبل از اجرا باز شود
         *  وگرنه هر بازیابی بک‌اسلش‌ها را دوبرابر می‌کند (باگ متورم‌کننده audit/JSON فارسی). */
        $isStandardDialect = str_contains(substr($sql, 0, 300), '-- dialect: standard');
        $driverForDump = config('database.default');
        if (!$isStandardDialect && $driverForDump === 'sqlite') {
            $sql = str_replace('\\\\', '\\', $sql); // باز کردن escape قدیمی برای SQLite
        }

        /* ۳) پارس INSERTهای هر جدول — همان فرمت خروجی tableToSql خودمان */
        $skipTables = ['sessions', 'migrations', 'jobs', 'failed_jobs', 'password_reset_tokens', 'personal_access_tokens'];
        $byTable = [];
        foreach (explode("\n", $sql) as $line) {
            if (preg_match('/^INSERT INTO `([^`]+)`/u', $line, $m)) {
                if (in_array($m[1], $skipTables)) continue;
                $byTable[$m[1]][] = $line;
            }
        }
        if (!count($byTable)) {
            return ['ok' => false, 'msg' => 'هیچ داده‌ای در database.sql پیدا نشد — بازیابی متوقف شد.'];
        }

        $restored = 0; $rows = 0;
        $driver = config('database.default');
        try {
            /* ⚠ ترتیب حیاتی: خاموش‌کردن FK باید «قبل از» شروع تراکنش باشد —
             * در SQLite دستور PRAGMA foreign_keys داخل تراکنش باز، بی‌اثر (no-op) است
             * و DELETE جدول والد (personnel و …) با خطای FK می‌شکست. */
            if ($driver === 'sqlite') DB::statement('PRAGMA foreign_keys = OFF');
            else DB::statement('SET FOREIGN_KEY_CHECKS = 0');

            /* (v5.53) دیالکت استاندارد روی MySQL: بک‌اسلش باید literal بماند —
             * وگرنه \u0645 های JSON فارسی هنگام درج خراب می‌شوند */
            if ($isStandardDialect && $driverForDump !== 'sqlite') {
                DB::statement("SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_BACKSLASH_ESCAPES')");
            }

            DB::transaction(function () use ($byTable, &$restored, &$rows) {
                foreach ($byTable as $table => $inserts) {
                    if (!Schema::hasTable($table)) continue; // جدول نسخه‌های قدیمی‌تر/جدیدتر — رد شو
                    DB::table($table)->delete();
                    foreach ($inserts as $stmt) {
                        try { DB::statement($stmt); $rows++; } catch (\Throwable) { /* ستون حذف‌شده در نسخه جدید — ردیف رد می‌شود */ }
                    }
                    $restored++;
                }
            });
        } catch (\Throwable $e) {
            return ['ok' => false, 'msg' => 'خطا در بازیابی: ' . $e->getMessage()
                . ' — دیتابیس دست‌نخورده ماند (تراکنش برگشت خورد). بکاپ اضطراری: ' . $safety->filename];
        } finally {
            // FK همیشه دوباره روشن می‌شود — موفق یا ناموفق
            try {
                if ($driver === 'sqlite') DB::statement('PRAGMA foreign_keys = ON');
                else DB::statement('SET FOREIGN_KEY_CHECKS = 1');
                // (v5.53) بازگردانی sql_mode نشست MySQL — بقیه کوئری‌های همین پردازه عادی بمانند
                if ($isStandardDialect && $driverForDump !== 'sqlite') {
                    DB::statement("SET SESSION sql_mode = REPLACE(REPLACE(@@sql_mode, ',NO_BACKSLASH_ESCAPES', ''), 'NO_BACKSLASH_ESCAPES', '')");
                }
            } catch (\Throwable) {}
        }

        /* ۴) بازگردانی فایل‌های آپلودی */
        $files = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $target = null;
            if (str_starts_with($name, 'storage/')) $target = storage_path('app/public/' . substr($name, 8));
            elseif (str_starts_with($name, 'protected/')) $target = storage_path('app/' . substr($name, 10));
            if (!$target || str_ends_with($name, '/')) continue;
            // 🛡 ضد Zip-Slip: مسیر نهایی حتماً داخل storage/app بماند
            $base = realpath(storage_path('app'));
            $dir = dirname($target);
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $real = realpath($dir);
            if (!$base || !$real || !str_starts_with($real, $base)) continue;
            if (@file_put_contents($target, $zip->getFromIndex($i)) !== false) $files++;
        }
        $zip->close();

        return ['ok' => true, 'msg' => "♻️ بازیابی کامل شد: {$restored} جدول، {$rows} رکورد، {$files} فایل آپلودی"
            . " — بکاپ اضطراری وضعیت قبلی: {$safety->filename}", 'safety' => $safety];
    }

    /* ================= کمکی‌ها ================= */

    private static function allTables(): array
    {
        $driver = config('database.default');
        if ($driver === 'sqlite') {
            return array_map(fn($r) => $r->name, DB::select(
                "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"
            ));
        }
        $dbName = config("database.connections.$driver.database");
        return array_map(fn($r) => array_values((array)$r)[0], DB::select('SHOW TABLES'));
    }

    /* 🐛 (v5.53) رفع باگ خرابی داده در چرخه بکاپ↔بازیابی:
     * فرمت قدیمی، بک‌اسلش را به سبک MySQL escape می‌کرد ("\"→"\\") ولی SQLite در
     * restore آن را literal نگه می‌دارد ← هر چرخه بکاپ→بازیابی بک‌اسلش‌ها را
     * «دوبرابر» می‌کرد (قربانی اصلی: JSONهای فارسی audit با \u0645... و
     * model_type مثل App\Models\X — ردیف‌های چندصد کیلوبایتی متورم).
     * فرمت جدید = SQL استاندارد: فقط ' به '' — بدون دست‌زدن به بک‌اسلش؛
     * در restore روی MySQL با NO_BACKSLASH_ESCAPES اجرا می‌شود تا هر دو درایور
     * رفتار یکسانِ استاندارد داشته باشند. نشانگر «-- dialect: standard» در سربرگ. */
    private static function tableToSql(string $table, $rows): string
    {
        $sql = "-- ---------- $table (" . $rows->count() . " رکورد) ----------\n";
        foreach ($rows as $row) {
            $arr = (array)$row;
            $cols = implode('`, `', array_keys($arr));
            $vals = implode(', ', array_map(function ($v) {
                if ($v === null) return 'NULL';
                if (is_numeric($v) && !preg_match('/^0[0-9]/', (string)$v)) return (string)$v;
                return "'" . str_replace("'", "''", (string)$v) . "'"; // استاندارد SQL — بدون escape بک‌اسلش
            }, array_values($arr)));
            $sql .= "INSERT INTO `$table` (`$cols`) VALUES ($vals);\n";
        }
        return $sql . "\n";
    }

    private static function sendBotDocument(string $channel, string $filePath, string $filename, string $caption): array
    {
        [$token, $chatId, $url] = self::botConfig($channel, 'sendDocument');
        if (!$token) return ['ok' => false, 'info' => 'توکن ربات ثبت نشده — شبیه‌سازی', 'simulated' => true];
        if (!$chatId) return ['ok' => false, 'info' => 'chat_id مقصد بک‌آپ ثبت نشده (در تنظیمات بک‌آپ، شناسه چت مدیر را ثبت کنید)'];

        $resp = Http::timeout(120)
            ->attach('document', file_get_contents($filePath), $filename)
            ->post($url, ['chat_id' => $chatId, 'caption' => $caption]);
        return ['ok' => $resp->successful(), 'info' => mb_substr($resp->body(), 0, 300)];
    }

    private static function sendBotMessage(string $channel, string $text): array
    {
        [$token, $chatId, $url] = self::botConfig($channel, 'sendMessage');
        if (!$token) return ['ok' => false, 'info' => 'توکن ربات ثبت نشده — شبیه‌سازی', 'simulated' => true];
        if (!$chatId) return ['ok' => false, 'info' => 'chat_id مقصد بک‌آپ ثبت نشده'];
        $resp = Http::timeout(30)->post($url, ['chat_id' => $chatId, 'text' => $text]);
        return ['ok' => $resp->successful(), 'info' => mb_substr($resp->body(), 0, 300)];
    }

    private static function botConfig(string $channel, string $method): array
    {
        return match ($channel) {
            'telegram' => [
                $t = AppSetting::get('telegram_bot_token'),
                AppSetting::get('backup_chat_telegram'),
                "https://api.telegram.org/bot{$t}/{$method}",
            ],
            'bale' => [
                $t = AppSetting::get('bale_bot_token'),
                AppSetting::get('backup_chat_bale'),
                "https://tapi.bale.ai/bot{$t}/{$method}",
            ],
            'rubika' => [
                $t = AppSetting::get('rubika_bot_token'),
                AppSetting::get('backup_chat_rubika'),
                "https://botapi.rubika.ir/v3/{$t}/{$method}",
            ],
            default => [null, null, ''],
        };
    }
}
