<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Personnel;
use Carbon\Carbon;

/**
 * 🛡 (v5.54) گاردهای صنعتی حضور و غیاب
 *
 * ① استراحت قانونی ماده ۵۳ ق.کار: پس از شیفت شب (خروج بامدادی/کار شبانه)،
 *    ثبت ورود جدید تا گذشت «att_rest_hours» ساعت (پیش‌فرض ۱۱) مسدود است —
 *    ضد جریمه بازرسی کار در شیفت‌های چرخی cycle_12_24 (تیم ب: ۱۹ تا ۷ صبح).
 *    مدیر می‌تواند با تیک صریح override (ثبت دستی اضطراری) عبور کند — با ثبت در نوت.
 *
 * ② ارفاق تاخیر (Grace) به تفکیک واحد: تاخیر خام همیشه در کاردکس ثبت می‌شود
 *    (شفافیت)، اما «کسر کار» فقط برای مازاد بر ارفاق واحد محاسبه می‌شود —
 *    اداری شیراز و تولید جاسک هرکدام ارفاق خودشان را دارند
 *    (departments.grace_in_minutes؛ ۰ = پیش‌فرض سراسری att_grace_minutes).
 */
class AttendanceGuard
{
    /** ساعت استراحت اجباری پس از کار شبانه — ۰ = غیرفعال */
    public static function restHours(): int
    {
        try {
            return max(0, (int) \App\Http\Controllers\SettingsController::adv('att_rest_hours'));
        } catch (\Throwable) {
            return 11;
        }
    }

    /**
     * بررسی ماده ۵۳: آیا ورودِ جدید زودتر از پایان استراحت قانونی است؟
     * @return array|null null=مجاز | ['until'=>Carbon,'last_exit'=>Carbon,'msg'=>string]
     */
    public static function restViolation(Personnel $p, Carbon $date, ?string $checkIn): ?array
    {
        $hours = self::restHours();
        if ($hours <= 0 || !$checkIn) return null;

        $newIn = $date->copy()->setTimeFromTimeString($checkIn . (strlen($checkIn) === 5 ? ':00' : ''));

        /* آخرین رکورد «کار شبانه» در ۲ روز اخیر (شیفت شب = night_minutes>0 یا خروج بامدادی روز بعد) */
        $prev = AttendanceRecord::where('personnel_id', $p->id)
            ->whereBetween('date', [$date->copy()->subDays(2)->toDateString(), $date->copy()->toDateString()])
            ->whereNotNull('check_out')
            ->where(fn ($q) => $q->where('night_minutes', '>', 0)->orWhere('check_out_next_day', true))
            ->orderByDesc('date')->first();
        if (!$prev) return null;

        $exit = Carbon::parse($prev->date)->setTimeFromTimeString(substr((string) $prev->check_out, 0, 5) . ':00');
        if ($prev->check_out_next_day) $exit->addDay();
        if ($exit->greaterThanOrEqualTo($newIn)) return null; // رکورد همان بازه/آینده — بی‌ربط

        $restEnd = $exit->copy()->addHours($hours);
        if ($newIn->lessThan($restEnd)) {
            return [
                'until' => $restEnd,
                'last_exit' => $exit,
                'msg' => "⛔ ماده ۵۳ قانون کار: {$p->full_name} شیفت شب بوده (خروج "
                    . Jalali($exit) . ") و تا " . Jalali($restEnd)
                    . " ({$hours} ساعت استراحت قانونی) مجاز به شروع کار جدید نیست — ضد جریمه بازرسی کار.",
            ];
        }
        return null;
    }

    /** ارفاق موثر واحد (دقیقه): مقدار واحد؛ اگر ۰ بود پیش‌فرض سراسری */
    public static function graceFor(Personnel $p): int
    {
        $dept = (int) ($p->department->grace_in_minutes ?? 0);
        if ($dept > 0) return $dept;
        try {
            return max(0, (int) \App\Http\Controllers\SettingsController::adv('att_grace_minutes'));
        } catch (\Throwable) {
            return 10;
        }
    }

    /**
     * محاسبه تاخیر و کسرکار نسبت به شیفت موردانتظار همان روز
     * @return array{late:int,penalty:int} تاخیر خام (کاردکس) و کسرکار (مازاد بر ارفاق)
     */
    public static function lateAndPenalty(Personnel $p, Carbon $date, ?string $checkIn): array
    {
        if (!$checkIn) return ['late' => 0, 'penalty' => 0];

        /* شیفت موردانتظار: اول override دستی روز، بعد الگوی تخصیص فعال */
        $expectedStart = null;
        $ov = \App\Models\ShiftOverride::where('personnel_id', $p->id)->whereDate('date', $date)->first();
        if ($ov && $ov->start_time) {
            $expectedStart = $ov->start_time;
        }
        if (!$expectedStart) {
            foreach ($p->shiftAssignments()->with('pattern')->orderByDesc('id')->get() as $as) {
                if ($as->end_date && Carbon::parse($as->end_date)->lt($date)) continue;
                if (Carbon::parse($as->start_date)->gt($date)) continue;
                $shift = ShiftEngine::expectedShift($as, $date->copy());
                if ($shift && !empty($shift['start'])) { $expectedStart = $shift['start']; break; }
            }
        }
        if (!$expectedStart) return ['late' => 0, 'penalty' => 0]; // بدون شیفت تعریف‌شده — تاخیر بی‌معنی

        $late = ShiftEngine::toMin(substr($checkIn, 0, 5)) - ShiftEngine::toMin(substr($expectedStart, 0, 5));
        if ($late <= 0) return ['late' => 0, 'penalty' => 0];
        if ($late > 300) return ['late' => 0, 'penalty' => 0]; // >۵ ساعت = احتمالاً شیفت دیگر، نه تاخیر

        $grace = self::graceFor($p);
        return ['late' => $late, 'penalty' => max(0, $late - $grace)];
    }
}

/** کمکی محلی: نمایش شمسی خوانا */
if (!function_exists('Jalali')) {
    function Jalali(\Carbon\Carbon $c): string
    {
        return \Morilog\Jalali\Jalalian::fromCarbon($c)->format('Y/m/d H:i');
    }
}
