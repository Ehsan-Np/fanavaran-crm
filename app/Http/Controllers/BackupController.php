<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Backup;
use App\Models\BackupSetting;
use App\Services\BackupService;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function index()
    {
        // اجرای زمان‌بندی خودکار (fallback بدون cron برای هاست اشتراکی)
        BackupService::runSchedule();

        return view('backups.index', [
            'backups' => Backup::orderByDesc('id')->paginate(20),
            'settings' => BackupSetting::get(),
            'chatIds' => [
                'telegram' => AppSetting::get('backup_chat_telegram', ''),
                'bale' => AppSetting::get('backup_chat_bale', ''),
                'rubika' => AppSetting::get('backup_chat_rubika', ''),
            ],
            'stats' => [
                'total' => Backup::count(),
                'completed' => Backup::whereIn('status', ['completed', 'sent'])->count(),
                'disk_usage' => Backup::whereNotIn('status', ['deleted'])->sum('size_bytes'),
            ],
        ]);
    }

    /** بک‌آپ دستی فوری */
    public function create(Request $r)
    {
        set_time_limit(300);
        $backup = BackupService::create('manual');
        if ($backup->status === 'failed') {
            return back()->with('err', 'ساخت بک‌آپ ناموفق: ' . $backup->log);
        }
        $msg = 'بک‌آپ ساخته شد: ' . $backup->filename . ' (' . $backup->humanSize() . ')';
        // ارسال فوری به ربات‌ها در صورت انتخاب
        if ($r->filled('channels')) {
            $res = BackupService::sendToBots($backup, $r->channels);
            $ok = collect($res)->where('ok', true)->count();
            $sim = collect($res)->where('simulated', true)->count();
            $msg .= " — ارسال به {$ok} ربات موفق" . ($sim ? " ({$sim} شبیه‌سازی — توکن ثبت نشده)" : '');
        }
        return back()->with('ok', $msg);
    }

    /** ارسال مجدد به ربات‌ها */
    public function send(Request $r, Backup $backup)
    {
        $r->validate(['channels' => 'required|array|min:1']);
        $res = BackupService::sendToBots($backup, $r->channels);
        $ok = collect($res)->where('ok', true)->count();
        return back()->with('ok', "ارسال انجام شد — {$ok} کانال موفق. جزئیات در ستون «ارسال ربات‌ها»");
    }

    /** دانلود با توکن امن (بدون نیاز به لاگین — لینک داخل ربات) */
    public function download(string $token)
    {
        $backup = Backup::where('download_token', $token)->firstOrFail();
        if (!file_exists($backup->disk_path)) {
            abort(410, 'فایل بک‌آپ حذف شده است.');
        }
        return response()->download($backup->disk_path, $backup->filename);
    }

    /** تایید دانلود → حذف فایل از سرور */
    public function confirmDownload(Backup $backup)
    {
        BackupService::confirmDownloaded($backup);
        $deleted = BackupSetting::get()->delete_after_download;
        return back()->with('ok', 'دانلود تایید شد' . ($deleted ? ' و فایل از سرور حذف گردید.' : '.'));
    }

    public function destroy(Backup $backup)
    {
        BackupService::deleteFile($backup);
        return back()->with('ok', 'فایل بک‌آپ حذف شد (رکورد سابقه حفظ است).');
    }

    /* ═══════════ ♻️ (v5.49) بازیابی بکاپ از پنل ═══════════ */

    /** پیش‌نمایش بازیابی: راستی‌آزمایی سلامت فایل + آمار محتوا (بدون هیچ تغییری) */
    public function verifyBackup(Backup $backup)
    {
        $check = BackupService::verify($backup);
        if (!$check['ok']) {
            return back()->with('err', '⚠ این بکاپ قابل بازیابی نیست: ' . implode(' | ', $check['issues']));
        }
        return back()->with('ok', "✅ بکاپ سالم است: {$check['tables']} جدول | " . number_format($check['inserts'])
            . ' رکورد | فایل‌های آپلودی: ' . ($check['has_storage'] ? 'دارد' : 'ندارد')
            . ' — برای بازیابی، دکمه «♻️ بازیابی» را بزنید (رمز مدیر لازم است).');
    }

    /**
     * ♻️ بازیابی کامل — حفاظ سه‌لایه:
     *  ① فقط system.manage (میدل‌ور گروه)  ② رمز عبور مدیر همین لحظه  ③ تیک تأیید صریح
     *  + بکاپ اضطراری خودکار از وضعیت فعلی داخل BackupService::restore
     */
    public function restore(Request $r, Backup $backup)
    {
        $r->validate([
            'confirm_restore' => 'required|in:1',
            'admin_password' => 'required|string',
        ], ['confirm_restore.required' => 'تیک تأیید بازیابی الزامی است.',
            'admin_password.required' => 'برای بازیابی، رمز عبور خود را وارد کنید.']);

        // ② احراز مجدد هویت مدیر — جلوگیری از بازیابی با نشستِ جامانده روی سیستم باز
        if (!\Illuminate\Support\Facades\Hash::check($r->admin_password, (string) $r->user()->password)) {
            return back()->with('err', 'رمز عبور مدیر اشتباه است — بازیابی انجام نشد.');
        }

        $res = BackupService::restore($backup);
        \App\Services\AuditLogger::created(new \App\Models\AppSetting([
            'key' => '__backup_restore', 'value' => $backup->filename . ' → ' . ($res['ok'] ? 'ok' : 'fail'),
        ]));
        return back()->with($res['ok'] ? 'ok' : 'err', $res['msg']);
    }

    /** ذخیره تنظیمات زمان‌بندی خودکار */
    public function saveSettings(Request $r)
    {
        $s = BackupSetting::get();
        $s->update([
            'auto_enabled' => $r->boolean('auto_enabled'),
            'daily_enabled' => $r->boolean('daily_enabled'),
            'daily_time' => $r->input('daily_time', '02:00'),
            'weekly_enabled' => $r->boolean('weekly_enabled'),
            'weekly_day' => (int)$r->input('weekly_day', 5),
            'monthly_enabled' => $r->boolean('monthly_enabled'),
            'monthly_jday' => (int)$r->input('monthly_jday', 1),
            'yearly_enabled' => $r->boolean('yearly_enabled'),
            'yearly_jmonth' => (int)$r->input('yearly_jmonth', 1),
            'yearly_jday' => (int)$r->input('yearly_jday', 1),
            'channels' => $r->input('channels', []),
            'keep_count' => max(1, (int)$r->input('keep_count', 10)),
            'delete_after_download' => $r->boolean('delete_after_download'),
        ]);
        // شناسه چت مقصد بک‌آپ هر ربات
        foreach (['telegram', 'bale', 'rubika'] as $ch) {
            AppSetting::set('backup_chat_' . $ch, (string)$r->input('chat_' . $ch, ''));
        }
        return back()->with('ok', 'تنظیمات بک‌آپ خودکار ذخیره شد.');
    }
}
