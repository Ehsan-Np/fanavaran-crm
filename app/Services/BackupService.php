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
            $sql = "-- CRM فن آوران دریا — بک‌آپ کامل دیتابیس\n-- تاریخ: " . $jnow->format('Y/m/d H:i') . "\n\n";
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

    private static function tableToSql(string $table, $rows): string
    {
        $sql = "-- ---------- $table (" . $rows->count() . " رکورد) ----------\n";
        foreach ($rows as $row) {
            $arr = (array)$row;
            $cols = implode('`, `', array_keys($arr));
            $vals = implode(', ', array_map(function ($v) {
                if ($v === null) return 'NULL';
                if (is_numeric($v) && !preg_match('/^0[0-9]/', (string)$v)) return (string)$v;
                return "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string)$v) . "'";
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
