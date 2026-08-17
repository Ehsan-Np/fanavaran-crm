<?php

namespace App\Services;

use App\Models\Personnel;
use App\Models\ShiftAssignment;
use App\Models\ShiftPattern;
use Carbon\Carbon;
use Morilog\Jalali\Jalalian;

/**
 * موتور برنامه‌ریز شیفت (Roster) — جدول شیفت خودکار ماهانه
 *
 * چرخش صحیح ۱۲ ساعت کار / ۲۴ ساعت استراحت (سه تیم):
 *   هر «اسلات» ۱۲ ساعته است: صبح (۰۷-۱۹) و شب (۱۹-۰۷ روز بعد).
 *   ترتیب چرخش دائمی تیم‌ها روی اسلات‌های متوالی:
 *     روز ۱ صبح: الف | روز ۱ شب: ب | روز ۲ صبح: پ | روز ۲ شب: الف | روز ۳ صبح: ب | ...
 *   یعنی هر تیم: ۱۲ ساعت کار → ۲۴ ساعت استراحت → ۱۲ ساعت کار (یک‌بار صبح، بار بعد شب).
 *
 * فرمول: شماره اسلات از مبدا = (روزها از مبدا × ۲) + (شب؟ ۱ : ۰)
 *        تیمِ اسلات = (شماره اسلات % ۳) → 0=الف 1=ب 2=پ (وقتی مبدا = صبحِ تیم الف)
 *   هر تیم با «آفست» مشخص می‌شود؛ کاربر فقط تعیین می‌کند تیمش در تاریخ مبدا چه شیفتی داشته.
 *
 * سایر الگوها (گردشی هفتگی ۸ ساعته، اقماری ۲۰/۱۰، نگهبانی ۴۸/۴۸، ثابت) هم
 * از همان anchor_date + تنظیمات تیم برنامه ماه را کامل تولید می‌کنند.
 */
class RosterEngine
{
    /** برچسب اسلات‌های چرخش 12/24 */
    public const SLOT_DAY = 'day';       // ۰۷ تا ۱۹
    public const SLOT_NIGHT = 'night';   // ۱۹ تا ۰۷ روز بعد

    /**
     * شیفت یک پرسنل در یک روز مشخص طبق تخصیص فعالش.
     * خروجی: null (استراحت) یا
     * ['label'=>'صبح|شب|...', 'start'=>'07:00', 'end'=>'19:00', 'crosses_midnight'=>bool, 'expected_minutes'=>int]
     */
    public static function shiftFor(ShiftAssignment $assignment, Carbon $date): ?array
    {
        $pattern = $assignment->pattern;
        $cfg = $pattern->config ?? [];
        $anchor = Carbon::parse($assignment->anchor_date ?? $cfg['anchor_date'] ?? $assignment->start_date)->startOfDay();
        $d = $date->copy()->startOfDay();
        $days = $anchor->diffInDays($d, false);
        if ($days < 0) return null;

        switch ($pattern->type) {
            /* ---------- چرخش سه‌تیمی ۱۲/۲۴ ---------- */
            case 'cycle_12_24':
                // آفست تیم: تیمی که در anchor صبح است آفست 0، شب همان روز آفست 1، صبح روز بعد آفست 2
                $offset = (int)($assignment->team_offset ?? $cfg['team_offset'] ?? 0);
                $dayStart = $cfg['day_start'] ?? '07:00';
                $dayEnd = $cfg['day_end'] ?? '19:00';

                // اسلات صبحِ این روز
                $slotMorning = $days * 2;
                // اسلات شبِ این روز
                $slotNight = $days * 2 + 1;

                if (self::mod($slotMorning - $offset, 3) === 0) {
                    return self::mk('صبح', $dayStart, $dayEnd);
                }
                if (self::mod($slotNight - $offset, 3) === 0) {
                    return self::mk('شب', $dayEnd, $dayStart); // 19:00 → 07:00 (+1)
                }
                return null; // استراحت

            /* ---------- گردشی هفتگی ۸ ساعته ---------- */
            case 'rotating_8h':
                $week = self::mod(intdiv($days, 7) + (int)($assignment->team_offset ?? $cfg['week_offset'] ?? 0), 3);
                $slots = $cfg['slots'] ?? [['08:00', '16:00', 'صبح'], ['16:00', '24:00', 'عصر'], ['00:00', '08:00', 'شب']];
                [$s, $e, $lbl] = array_pad($slots[$week], 3, ['صبح', 'عصر', 'شب'][$week]);
                return self::mk($lbl ?: ['صبح','عصر','شب'][$week], $s, $e);

            /* ---------- اقماری ۲۰ روز کار / ۱۰ روز مرخصی ---------- */
            case 'offshore_20_10':
                $cycle = self::mod($days + (int)($assignment->team_offset ?? 0), 30);
                if ($cycle >= 20) return null; // دوره مرخصی
                return self::mk('اقماری', $cfg['start'] ?? '07:00', $cfg['end'] ?? '19:00');

            /* ---------- نگهبانی/فنی ۴۸ کار / ۴۸ استراحت (تعویض ۱۶) ---------- */
            case 'cycle_48_48':
                $cycle = self::mod($days + (int)($assignment->team_offset ?? 0), 4);
                $sw = $cfg['switch_time'] ?? '16:00';
                if ($cycle === 0) return self::mk('شروع ۴۸س', $sw, '24:00');
                if ($cycle === 1) return self::mk('ادامه ۴۸س', '00:00', '24:00');
                if ($cycle === 2) return self::mk('پایان ۴۸س', '00:00', $sw);
                return null;

            /* ---------- ثابت اداری ---------- */
            case 'fixed':
                $workDays = $cfg['work_days'] ?? [6, 0, 1, 2, 3]; // شنبه تا چهارشنبه
                if (!in_array($date->dayOfWeek, $workDays)) return null;
                return self::mk('اداری', $cfg['start'] ?? '08:00', $cfg['end'] ?? '16:00');

            default:
                if (isset($cfg['start'], $cfg['end'])) return self::mk($pattern->name, $cfg['start'], $cfg['end']);
                return null;
        }
    }

    /**
     * جدول شیفت یک ماه شمسی برای فهرستی از پرسنل.
     * خروجی: [personnel_id => ['personnel'=>..., 'assignment'=>..., 'days'=>[1..31 => shift|null]]]
     */
    public static function monthRoster($personnelList, int $jYear, int $jMonth): array
    {
        $daysInMonth = (new Jalalian($jYear, $jMonth, 1))->getMonthDays();
        $roster = [];
        foreach ($personnelList as $p) {
            $assignment = $p->shiftAssignments()
                ->with('pattern')
                ->where('start_date', '<=', (new Jalalian($jYear, $jMonth, $daysInMonth))->toCarbon())
                ->where(fn($q) => $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', (new Jalalian($jYear, $jMonth, 1))->toCarbon()))
                ->latest('start_date')->first();
            if (!$assignment) continue;

            $days = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date = (new Jalalian($jYear, $jMonth, $d))->toCarbon();
                // پیش از تاریخ شروع تخصیص → بدون شیفت
                $days[$d] = $date->lt(Carbon::parse($assignment->start_date)->startOfDay())
                    ? null
                    : self::shiftFor($assignment, $date);
            }
            $roster[$p->id] = ['personnel' => $p, 'assignment' => $assignment, 'days' => $days];
        }
        return $roster;
    }

    /**
     * محاسبه آفست تیم برای cycle_12_24 از انتخاب کاربر:
     * کاربر می‌گوید: «این تیم در تاریخ مبدا، شیفت X داشته»
     *   صبحِ روز مبدا  → offset 0
     *   شبِ روز مبدا   → offset 1
     *   صبحِ روز بعد   → offset 2 (استراحت در روز مبدا)
     */
    public static function offsetFromStart(string $startSlot): int
    {
        return ['morning' => 0, 'night' => 1, 'rest' => 2][$startSlot] ?? 0;
    }

    /* ---------------- helpers ---------------- */

    private static function mk(string $label, string $start, string $end): array
    {
        $s = ShiftEngine::toMin($start);
        $e = ShiftEngine::toMin($end);
        $crosses = $e <= $s && $e !== 1440 && !($s === 0 && $e === 1440);
        if ($end === '24:00') $crosses = false;
        $expected = $crosses ? (1440 - $s + $e) : max(0, $e - $s);
        if ($s === 0 && $e === 1440) $expected = 1440;
        return [
            'label' => $label,
            'start' => $start === '24:00' ? '00:00' : $start,
            'end' => $end,
            'crosses_midnight' => $crosses,
            'expected_minutes' => $expected,
        ];
    }

    private static function mod(int $a, int $m): int
    {
        return (($a % $m) + $m) % $m;
    }
}
