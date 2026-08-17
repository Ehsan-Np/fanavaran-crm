<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

/**
 * نسخه 5.2 — امنیت رسانه و اصلاحات انطباق (بخش ۴ گزارش):
 * ۱) .htaccess منع دسترسی مستقیم روی پوشه‌های حساس آپلود (پزشکی، نظام‌وظیفه،
 *    رسیدها، چت، مکاتبات، ماموریت، تنخواه، مدارک فرزندان) — فایل‌ها از این پس
 *    فقط از مسیر امن /media با احراز هویت + مجوز نقش سرو می‌شوند.
 * ۲) انتقال تصاویر امضا/اثرانگشت (بیومتریک) از دیسک عمومی به پوشه محافظت‌شده
 *    storage/app/biometric + بروزرسانی مسیرهای ثبت‌شده در پرونده پرسنل.
 * ۳) letters.attachment_path برای پیوست واقعی نامه رسمی (پیش‌تر فقط متن «دارد/ندارد» بود).
 */
return new class extends Migration
{
    public function up(): void
    {
        /* ۱) دفاع لایه دوم: منع دسترسی مستقیم وب به پوشه‌های حساس */
        try {
            \App\Services\Media::writeDenyHtaccess();
        } catch (\Throwable $e) {
            \Log::warning('media htaccess failed: ' . $e->getMessage());
        }

        /* ۲) انتقال بیومتریک (امضا/اثرانگشت پرسنل) به خارج از دیسک عمومی */
        try {
            $dest = storage_path('app/biometric');
            if (!is_dir($dest)) @mkdir($dest, 0750, true);
            @file_put_contents($dest . '/.htaccess', "Require all denied\n");

            foreach (\Illuminate\Support\Facades\DB::table('personnel')
                ->where(fn ($q) => $q->whereNotNull('signature_image')->orWhereNotNull('fingerprint_image'))
                ->get(['id', 'signature_image', 'fingerprint_image']) as $p) {
                $upd = [];
                foreach (['signature_image', 'fingerprint_image'] as $col) {
                    $old = (string) $p->{$col};
                    if ($old === '' || str_starts_with($old, 'biometric/')) continue;
                    $src = storage_path('app/public/' . $old);
                    if (!is_file($src)) continue;
                    $new = 'biometric/' . basename($old);
                    if (@rename($src, storage_path('app/' . $new))) $upd[$col] = $new;
                }
                if ($upd) \Illuminate\Support\Facades\DB::table('personnel')->where('id', $p->id)->update($upd);
            }
        } catch (\Throwable $e) {
            \Log::warning('biometric move failed: ' . $e->getMessage());
        }

        /* ۳) پیوست واقعی نامه رسمی */
        Schema::table('letters', function (Blueprint $t) {
            if (!Schema::hasColumn('letters', 'attachment_path')) {
                $t->string('attachment_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('letters', fn (Blueprint $t) => Schema::hasColumn('letters', 'attachment_path') ? $t->dropColumn('attachment_path') : null);
    }
};
