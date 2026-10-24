<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Holiday;
use App\Models\Personnel;
use App\Models\ShiftAssignment;
use Carbon\Carbon;
use Morilog\Jalali\Jalalian;

/**
 * موتور شیفت — هسته هوشمند تشخیص شیفت، شب‌کاری، تعطیل‌کاری و اضافه‌کاری
 *
 * انواع شیفت پشتیبانی‌شده:
 *  - fixed          : ساعت ثابت اداری (مثلاً 8 تا 16)
 *  - cycle_12_24    : ۱۲ ساعت کار / ۲۴ ساعت استراحت (تیم الف 07-19، تیم ب 19-07، تیم پ روز بعد)
 *  - cycle_48_48    : ۴۸ ساعت کار / ۴۸ ساعت استراحت (تعویض شیفت ساعت 16)
 *  - offshore_20_10 : اقماری ۲۰ روز کار (حداقل ۱۲ ساعت/روز) / ۱۰ روز مرخصی
 *  - rotating_8h    : گردشی ۸ ساعته؛ هفته صبح (08-16)، هفته عصر (16-24)، هفته شب (24-08)
 */
class ShiftEngine
{
    /** شب‌کاری قانونی: 22:00 تا 06:00 */
    public const NIGHT_START = 22 * 60;   // دقیقه از نیمه‌شب
    public const NIGHT_END   = 6 * 60;

    /**
     * محاسبه دقایق شب‌کاری بین دو لحظه (بر حسب دقیقه از نیمه‌شبِ روز شروع)
     * $endAbs می‌تواند بیش از 1440 باشد (خروج در روز بعد)
     */
    public static function nightMinutes(int $startAbs, int $endAbs): int
    {
        $night = 0;
        // بازه‌های شب را در محور مطلق دقیقه‌ها بررسی می‌کنیم (تا 3 روز)
        for ($day = 0; $day <= 2; $day++) {
            $offset = $day * 1440;
            // شب اول: 00:00 تا 06:00
            $night += self::overlap($startAbs, $endAbs, $offset, $offset + self::NIGHT_END);
            // شب دوم: 22:00 تا 24:00
            $night += self::overlap($startAbs, $endAbs, $offset + self::NIGHT_START, $offset + 1440);
        }
        return $night;
    }

    private static function overlap(int $aStart, int $aEnd, int $bStart, int $bEnd): int
    {
        return max(0, min($aEnd, $bEnd) - max($aStart, $bStart));
    }

    /**
     * برنامه شیفت پیش‌بینی‌شده برای یک پرسنل در یک روز مشخص
     * خروجی: null (استراحت/تعطیل) یا ['start' => 'HH:MM', 'end' => 'HH:MM', 'crosses_midnight' => bool, 'expected_minutes' => int]
     */
    public static function expectedShift(ShiftAssignment $assignment, Carbon $date): ?array
    {
        $pattern = $assignment->pattern;
        $cfg = $pattern->config ?? [];
        $anchor = Carbon::parse($cfg['anchor_date'] ?? $assignment->start_date);
        $daysSince = $anchor->startOfDay()->diffInDays($date->copy()->startOfDay(), false);
        if ($daysSince < 0) return null;

        switch ($pattern->type) {
            case 'fixed':
                $workDays = $cfg['work_days'] ?? [6, 0, 1, 2, 3]; // شنبه تا چهارشنبه (Carbon: Sat=6)
                if (!in_array($date->dayOfWeek, $workDays)) return null;
                return self::shiftArr($cfg['start'] ?? '08:00', $cfg['end'] ?? '16:00');

            case 'cycle_12_24':
                // چرخه ۳ روزه: تیم الف روز ۰ (07-19)، تیم ب روز ۰ (19-07)، تیم پ روز ۱ (07-19) ...
                $team = (int)($cfg['team_offset'] ?? self::teamOffset($assignment->team));
                $cycle = ($daysSince - $team) % 3;
                if ($cycle < 0) $cycle += 3;
                $isNight = (bool)($cfg['night_team'] ?? self::isNightTeam($assignment->team));
                if ($cycle !== 0) return null;
                return $isNight
                    ? self::shiftArr($cfg['night_start'] ?? '19:00', $cfg['night_end'] ?? '07:00')
                    : self::shiftArr($cfg['day_start'] ?? '07:00', $cfg['day_end'] ?? '19:00');

            case 'cycle_48_48':
                // چرخه ۴ روزه: ۲ روز کار، ۲ روز استراحت — تعویض ساعت 16
                $cycle = $daysSince % 4;
                $sw = $cfg['switch_time'] ?? '16:00';
                if ($cycle === 0) return self::shiftArr($sw, '24:00');          // شروع از 16
                if ($cycle === 1) return self::shiftArr('00:00', '24:00');      // تمام روز
                if ($cycle === 2) return self::shiftArr('00:00', $sw);          // تا 16
                return null;

            case 'offshore_20_10':
                // چرخه ۳۰ روزه: ۲۰ روز کار / ۱۰ روز مرخصی
                $cycle = $daysSince % 30;
                if ($cycle >= 20) return null;
                return self::shiftArr($cfg['start'] ?? '07:00', $cfg['end'] ?? '19:00');

            case 'rotating_8h':
                // هفته صبح، هفته عصر، هفته شب
                $week = intdiv($daysSince, 7) % 3;
                $week = ($week + (int)($cfg['week_offset'] ?? 0)) % 3;
                $slots = $cfg['slots'] ?? [
                    ['08:00', '16:00'],
                    ['16:00', '24:00'],
                    ['00:00', '08:00'], // شب: از 24 روز قبل — عملاً بامداد همین روز
                ];
                [$s, $e] = $slots[$week];
                return self::shiftArr($s, $e);

            default:
                if (isset($cfg['start'], $cfg['end'])) {
                    return self::shiftArr($cfg['start'], $cfg['end']);
                }
                return null;
        }
    }

    private static function shiftArr(string $start, string $end): array
    {
        $s = self::toMin($start);
        $e = self::toMin($end);
        $crosses = $e <= $s;
        $expected = $crosses ? (1440 - $s + $e) : ($e - $s);
        return [
            'start' => $start, 'end' => $end,
            'crosses_midnight' => $crosses,
            'expected_minutes' => $expected,
        ];
    }

    public static function toMin(string $hhmm): int
    {
        if ($hhmm === '24:00') return 1440;
        [$h, $m] = array_pad(explode(':', $hhmm), 2, 0);
        return (int)$h * 60 + (int)$m;
    }

    private static function teamOffset(?string $team): int
    {
        return ['الف' => 0, 'ب' => 0, 'پ' => 1, 'a' => 0, 'b' => 0, 'c' => 1][$team] ?? 0;
    }

    private static function isNightTeam(?string $team): bool
    {
        return in_array($team, ['ب', 'b', 'B']);
    }

    /**
     * پردازش یک رکورد خام ورود/خروج و تفکیک دقایق (عادی/شب/جمعه/تعطیل/اضافه‌کار)
     */
    public static function computeRecord(Personnel $p, Carbon $date, ?string $in, ?string $out, bool $outNextDay = false): array
    {
        $result = [
            'worked_minutes' => 0, 'night_minutes' => 0, 'overtime_minutes' => 0,
            'friday_minutes' => 0, 'holiday_minutes' => 0,
        ];
        if (!$in || !$out) return $result;

        $startAbs = self::toMin($in);
        $endAbs   = self::toMin($out) + ($outNextDay ? 1440 : 0);
        if ($endAbs <= $startAbs) $endAbs += 1440; // خروج روز بعد به صورت ضمنی

        $worked = $endAbs - $startAbs;
        $result['worked_minutes'] = $worked;
        $result['night_minutes'] = self::nightMinutes($startAbs, $endAbs);

        // جمعه‌کاری و تعطیل‌کاری — بخشی از بازه که در جمعه/تعطیل رسمی قرار می‌گیرد
        $isFriday  = \App\Services\WorkCalendar::isRestDay($date); // (v5.24) تعطیل هفتگی کارگاه
        $isHoliday = Holiday::whereDate('date', $date)->exists();
        $nextDay = $date->copy()->addDay();
        $nextFriday  = \App\Services\WorkCalendar::isRestDay($nextDay);
        $nextHoliday = Holiday::whereDate('date', $nextDay)->exists();

        $day1 = self::overlap($startAbs, $endAbs, 0, 1440);
        $day2 = self::overlap($startAbs, $endAbs, 1440, 2880);

        if ($isFriday)  $result['friday_minutes'] += $day1;
        elseif ($isHoliday) $result['holiday_minutes'] += $day1;
        if ($nextFriday)  $result['friday_minutes'] += $day2;
        elseif ($nextHoliday) $result['holiday_minutes'] += $day2;

        // اضافه‌کاری: مازاد بر شیفت پیش‌بینی‌شده (پیش‌فرض 8 ساعت اگر شیفتی تعریف نشده)
        $assignment = $p->shiftAssignments()
            ->where('start_date', '<=', $date)
            ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $date))
            ->latest('start_date')->first();

        $expected = 8 * 60;
        if ($assignment && ($shift = self::expectedShift($assignment, $date))) {
            $expected = $shift['expected_minutes'];
        }
        $result['overtime_minutes'] = max(0, $worked - $expected);

        return $result;
    }

    /**
     * ذخیره/به‌روزرسانی رکورد حضور با محاسبه خودکار
     * (جستجو با whereDate تا با هر فرمت ذخیره تاریخ در دیتابیس سازگار باشد)
     */
    public static function upsertAttendance(Personnel $p, Carbon $date, array $data): AttendanceRecord
    {
        $calc = [];
        if (($data['day_type'] ?? 'work') === 'work' && !empty($data['check_in']) && !empty($data['check_out'])) {
            $calc = self::computeRecord($p, $date, $data['check_in'], $data['check_out'], $data['check_out_next_day'] ?? false);
        }

        /* ⏱ (v5.54) کاردکس تاخیر + ارفاق واحد: تاخیر خام همیشه ثبت؛ کسرکار فقط مازاد بر Grace */
        if (($data['day_type'] ?? 'work') === 'work' && !empty($data['check_in'])) {
            $lp = \App\Services\AttendanceGuard::lateAndPenalty($p, $date->copy(), $data['check_in']);
            $calc['late_minutes'] = $lp['late'];
            $calc['penalty_minutes'] = $lp['penalty'];
        }

        $attributes = array_merge([
            'jdate' => Jalalian::fromCarbon($date)->format('Y/m/d'),
        ], $data, $calc);

        $record = AttendanceRecord::where('personnel_id', $p->id)
            ->whereDate('date', $date->toDateString())->first();

        if ($record) {
            $record->update($attributes);
            return $record;
        }
        return AttendanceRecord::create(array_merge(
            ['personnel_id' => $p->id, 'date' => $date->toDateString()],
            $attributes
        ));
    }
}
