<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Morilog\Jalali\Jalalian;

/**
 * (v5.22) درج خودکار مرخصیِ تاییدشده در جدول حضور و غیاب —
 *
 * پس از تایید نهایی درخواست مرخصی، برای هر روزِ بازه، رکورد حضورغیاب همان روز
 * ساخته/به‌روزرسانی می‌شود (day_type = daily_leave / hourly_leave / sick_leave)
 * و شیفت و ساعت کاری انتخابی کاربر در یادداشت رکورد درج می‌گردد.
 *
 * 🔒 ضد تداخل: قبل از درج، «نام و کد ملی» اسنپ‌شات‌شده روی درخواست با پرونده
 * پرسنل تطبیق داده می‌شود؛ اگر مغایرت باشد (مثلاً پرونده عوض شده باشد) درج
 * انجام نمی‌شود و خطا برمی‌گردد — چون در شرایط خاص، درخواست توسط مدیران به
 * نیابت ثبت می‌شود و باید مطمئن باشیم مرخصی در پروفایل شخصِ درست می‌نشیند.
 */
class LeaveAttendanceSync
{
    /** نگاشت نوع مرخصی به day_type حضورغیاب */
    private const DAY_TYPES = [
        'daily' => 'daily_leave',
        'hourly' => 'hourly_leave',
        'sick' => 'sick_leave',
        'marriage' => 'daily_leave',
        'bereavement' => 'daily_leave',
        'maternity' => 'daily_leave',
        'paternity' => 'daily_leave',
        'unpaid' => 'daily_leave',
    ];

    /** درج/به‌روزرسانی رکوردهای حضورغیاب بازه مرخصی. خروجی: [ok, msg] */
    public static function apply(LeaveRequest $leave): array
    {
        $p = $leave->personnel;
        if (!$p) return ['ok' => false, 'msg' => 'پرسنل درخواست یافت نشد.'];

        // ── تطابق نام و کد ملی (اسنپ‌شات لحظه ثبت ↔ پرونده فعلی) ──
        $normName = fn ($s) => preg_replace('/\s+/u', ' ', trim(str_replace(['ي', 'ك', 'ۀ'], ['ی', 'ک', 'ه'], (string) $s)));
        if ($leave->snap_full_name && $normName($leave->snap_full_name) !== $normName($p->full_name)) {
            return ['ok' => false, 'msg' => "⚠ تطابق هویتی ناموفق: نام ثبت‌شده در درخواست («{$leave->snap_full_name}») با پرونده فعلی پرسنل («{$p->full_name}») یکی نیست — مرخصی در حضورغیاب درج نشد."];
        }
        if ($leave->snap_national_code && $p->national_code && trim($leave->snap_national_code) !== trim($p->national_code)) {
            return ['ok' => false, 'msg' => '⚠ تطابق هویتی ناموفق: کد ملی درخواست با پرونده فعلی پرسنل یکی نیست — مرخصی در حضورغیاب درج نشد.'];
        }

        $from = Carbon::parse($leave->from_date)->startOfDay();
        $to = $leave->to_date ? Carbon::parse($leave->to_date)->startOfDay() : $from->copy();
        if ($to->lt($from)) $to = $from->copy();

        $dayType = self::DAY_TYPES[$leave->type] ?? 'daily_leave';
        $noteParts = ['مرخصی ' . LeaveRequest::typeLabel($leave->type) . " — درخواست #{$leave->id}"];
        if ($leave->shift_title) $noteParts[] = 'شیفت: ' . $leave->shift_title;
        if ($leave->shift_hours) $noteParts[] = 'ساعت کاری شیفت: ' . $leave->shift_hours;
        $note = implode(' | ', $noteParts);

        $n = 0;
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $rec = AttendanceRecord::firstOrNew(['personnel_id' => $p->id, 'date' => $d->toDateString()]);
            $rec->jdate = Jalalian::fromCarbon($d)->format('Y/m/d');
            $rec->day_type = $dayType;
            $rec->source = $rec->exists ? $rec->source : 'leave_request';
            // مرخصی ساعتی: ساعت شروع/پایان و دقایق مرخصی ساعتی محاسبه شود؛ رکورد کاری روز دست‌نخورده بماند
            if ($leave->type === 'hourly' && $leave->from_time && $leave->to_time) {
                $minutes = max(0, (strtotime($leave->to_time) - strtotime($leave->from_time)) / 60);
                $rec->hourly_leave_minutes = (int) $minutes;
            } else {
                $rec->check_in = null;
                $rec->check_out = null;
                $rec->worked_minutes = 0;
                $rec->overtime_minutes = 0;
                $rec->night_minutes = 0;
            }
            $rec->note = trim(($rec->note && !str_contains((string) $rec->note, "درخواست #{$leave->id}") ? $rec->note . ' | ' : '') . $note);
            $rec->save();
            $n++;
        }

        $leave->forceFill(['attendance_synced_at' => now()])->saveQuietly();
        return ['ok' => true, 'msg' => "مرخصی در جدول حضور و غیاب درج شد ({$n} روز — با تطابق نام و کد ملی ✓)."];
    }
}
