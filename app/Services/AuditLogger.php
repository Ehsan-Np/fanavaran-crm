<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * ═══════════════════════════════════════════════════════════════
 *  ثبت تاریخچه تغییرات (Audit Trail)
 * ═══════════════════════════════════════════════════════════════
 *  هر تغییر روی رکوردهای حساس (هزینه تنخواه، شیفت، فیش، بدهی و...)
 *  با «چه کسی، از کجا، چه چیزی از چه مقداری به چه مقداری» ثبت می‌شود.
 *  نسخه نهایی رکورد همان است که در سامانه نمایش داده می‌شود؛
 *  تاریخچه از دکمه «🕐 تاریخچه» هر رکورد قابل مشاهده است.
 */
class AuditLogger
{
    /** برچسب فارسی فیلدهای رایج */
    public const LABELS = [
        'title' => 'عنوان', 'amount' => 'مبلغ', 'category' => 'دسته', 'date' => 'تاریخ',
        'jdate' => 'تاریخ شمسی', 'vendor' => 'فروشنده', 'invoice_no' => 'شماره فاکتور',
        'description' => 'توضیحات', 'review_status' => 'وضعیت بررسی', 'review_note' => 'یادداشت بررسی',
        'receipt_path' => 'رسید', 'label' => 'برچسب شیفت', 'start_time' => 'ساعت شروع',
        'end_time' => 'ساعت پایان', 'note' => 'توضیح', 'check_in' => 'ورود', 'check_out' => 'خروج',
        'day_type' => 'نوع روز', 'worked_minutes' => 'دقایق کارکرد', 'overtime_minutes' => 'دقایق اضافه‌کار',
        'night_minutes' => 'دقایق شب‌کاری', 'remaining' => 'مانده', 'monthly_installment' => 'قسط ماهانه',
        'status' => 'وضعیت', 'team' => 'تیم', 'team_offset' => 'آفست تیم', 'start_date' => 'تاریخ شروع',
        'end_date' => 'تاریخ پایان', 'shift_pattern_id' => 'الگوی شیفت', 'crosses_midnight' => 'عبور از نیمه‌شب',
        'fund_id' => 'تنخواه', 'machine_id' => 'دستگاه', 'hourly_leave_minutes' => 'دقایق مرخصی ساعتی',
    ];

    /** ثبت ایجاد رکورد */
    public static function created(Model $m, string $via = 'web'): void
    {
        self::write($m, 'created', ['__new' => ['from' => null, 'to' => 'رکورد ایجاد شد']], $via);
    }

    /** ثبت تغییرات (فقط فیلدهای واقعاً تغییرکرده) — قبل از save صدا بزنید یا dirty بدهید */
    public static function updated(Model $m, array $original, string $via = 'web'): void
    {
        $changes = [];
        foreach ($m->getAttributes() as $key => $newVal) {
            if (in_array($key, ['updated_at', 'created_at'])) continue;
            $oldVal = $original[$key] ?? null;
            if ((string) $oldVal === (string) $newVal) continue;
            $changes[$key] = [
                'label' => self::LABELS[$key] ?? $key,
                'from' => self::human($key, $oldVal),
                'to' => self::human($key, $newVal),
            ];
        }
        if ($changes) self::write($m, 'updated', $changes, $via);
    }

    /** ثبت حذف رکورد (با اسنپ‌شات مقادیر) */
    public static function deleted(Model $m, string $via = 'web'): void
    {
        $snap = [];
        foreach (['title', 'amount', 'jdate', 'label', 'start_time', 'end_time'] as $k) {
            if (isset($m->{$k})) $snap[$k] = ['label' => self::LABELS[$k] ?? $k, 'from' => self::human($k, $m->{$k}), 'to' => '(حذف شد)'];
        }
        self::write($m, 'deleted', $snap ?: ['__del' => ['from' => 'رکورد', 'to' => 'حذف شد']], $via);
    }

    private static function write(Model $m, string $action, array $changes, string $via): void
    {
        try {
            $user = auth()->user();
            AuditLog::create([
                'model_type' => get_class($m),
                'model_id' => $m->getKey() ?? 0,
                'action' => $action,
                'changes' => $changes,
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? ($via !== 'web' ? 'ربات ' . self::viaLabel($via) : 'سیستم'),
                'via' => $via,
                'ip' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('audit log failed: ' . $e->getMessage());
        }
    }

    /** مقدار خوانا برای نمایش تاریخچه */
    private static function human(string $key, $val): ?string
    {
        if ($val === null || $val === '') return '—';
        if ($key === 'amount' || str_contains($key, 'remaining') || str_contains($key, 'installment')) {
            return is_numeric($val) ? number_format((float) $val) . ' ریال' : (string) $val;
        }
        if ($key === 'review_status') {
            return ['pending' => 'در انتظار بررسی', 'approved' => 'تایید شده', 'rejected' => 'رد شده'][$val] ?? (string) $val;
        }
        if ($key === 'day_type') {
            return \App\Models\AttendanceRecord::dayTypeLabel((string) $val);
        }
        return mb_strimwidth((string) $val, 0, 120, '…');
    }

    public static function viaLabel(string $via): string
    {
        return ['web' => 'وب', 'telegram' => 'تلگرام', 'bale' => 'بله', 'rubika' => 'روبیکا', 'system' => 'سیستم'][$via] ?? $via;
    }

    /** تاریخچه یک رکورد */
    public static function historyFor(Model $m)
    {
        return AuditLog::where('model_type', get_class($m))
            ->where('model_id', $m->getKey())
            ->orderByDesc('id')->get();
    }
}
