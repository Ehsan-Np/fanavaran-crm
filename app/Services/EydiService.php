<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\PayrollSetting;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;

/**
 * محاسبه عیدی و پاداش سالانه + حق سنوات — طبق قانون کار ایران
 *
 * ── عیدی و پاداش (مصوبه ۱۳۷۰ مجلس) ──
 *   عیدی سالانه = ۲ × پایه حقوق ماهانه (۶۰ روز مزد)
 *   سقف: ۳ × حداقل حقوق ماهانه قانونی (۹۰ روز حداقل مزد)
 *   کف عملی: اگر ۲×مزد خودِ کارگر کمتر از ۲×حداقل بود، همان ۲×مزد خودش (حداقل قانونی برای حداقل‌بگیر)
 *   کارکرد کمتر از سال: به نسبت مدت کارکرد (پرورِیت روزهای کارکرد به ۳۶۵)
 *
 * ── حق سنوات (ماده ۲۴ قانون کار) ──
 *   هر سال کار = ۳۰ روز آخرین مزد (پایه + مزایای ثابت مشمول)
 *   کارکرد کمتر از سال: به نسبت
 *
 * مبنای «روزهای کارکرد»: روزهای دارای رکورد کارکرد/مرخصی استحقاقی/استعلاجی/ماموریت
 * (طبق رویه، مرخصی استحقاقی و استعلاجی جزو سابقه است) — یا در نبود رکورد، بازه استخدام.
 */
class EydiService
{
    /**
     * محاسبه عیدی سال شمسی برای یک پرسنل.
     * خروجی شامل جزئیات کامل فرمول برای شفافیت.
     */
    public static function calculateEydi(Personnel $p, int $jYear): array
    {
        $settings = PayrollSetting::forYear($jYear);
        $minDaily = (float)($settings->min_daily_wage ?? 0);
        $dailyWage = (float)($p->base_daily_wage ?: $minDaily);
        $seniorityDaily = (float)($p->seniority_daily ?: 0);
        $baseDaily = $dailyWage + $seniorityDaily; // مزد مبنا روزانه

        $monthlyBase = $baseDaily * 30;
        $minMonthly = $minDaily * 30;

        // عیدی کامل سال = ۲ برابر پایه ماهانه، با سقف ۳ برابر حداقل ماهانه
        $fullEydi = min($monthlyBase * 2, $minMonthly * 3);
        // کف: برای کسی که مزدش زیر حداقل ثبت شده، حداقل ۲×حداقل ماهانه
        if ($monthlyBase >= $minMonthly) {
            $fullEydi = max($fullEydi, $minMonthly * 2);
        }

        // روزهای کارکرد در سال
        [$workedDays, $totalDays] = self::servedDaysInYear($p, $jYear);
        $ratio = $totalDays > 0 ? min(1, $workedDays / 365) : 0;
        $eydi = round($fullEydi * $ratio);

        /* ═══ مالیات عیدی — بند ۱۰ ماده ۹۱ ق.م.م (v5.11) ═══
         * عیدی تا سقف «یک‌دوازدهم معافیت سالانه ماده ۸۴» معاف است؛
         * مازاد به نرخ اولین پلکان غیرصفر جدول مالیات حقوق مشمول می‌شود.
         * معافیت سالانه = ۱۲ × سقف پلکان صفر (معافیت ماهانه) از تنظیمات همان سال. */
        $brackets = $settings->tax_brackets ?? [];
        $monthlyExempt = 0.0; $firstRate = 0.10;
        foreach ($brackets as $i => $b) {
            if ((float)($b['rate'] ?? 0) == 0.0) { $monthlyExempt = (float)($b['up_to'] ?? 0); continue; }
            $firstRate = (float)$b['rate'];
            break;
        }
        $eydiExemptCap = $monthlyExempt; // یک‌دوازدهم معافیت سالانه = معافیت یک ماه
        $eydiTaxable = max(0, $eydi - $eydiExemptCap);
        $eydiTax = (int) round($eydiTaxable * $firstRate);

        return [
            'year' => $jYear,
            'daily_wage' => $dailyWage,
            'seniority_daily' => $seniorityDaily,
            'monthly_base' => round($monthlyBase),
            'min_monthly' => round($minMonthly),
            'full_eydi' => round($fullEydi),           // عیدی سال کامل
            'cap' => round($minMonthly * 3),           // سقف قانونی
            'worked_days' => $workedDays,
            'ratio' => round($ratio * 100, 1),
            'eydi' => $eydi,                           // عیدی متناسب با کارکرد
            // مالیات عیدی — بند ۱۰ ماده ۹۱ ق.م.م
            'tax_exempt_cap' => round($eydiExemptCap), // سقف معافیت عیدی (معافیت یک ماه م۸۴)
            'taxable' => round($eydiTaxable),          // مازاد مشمول
            'tax' => $eydiTax,                         // مالیات متعلق
            'net_eydi' => $eydi - $eydiTax,            // خالص پرداختی عیدی
            'formula' => 'min(۲×پایه ماهانه، ۳×حداقل ماهانه) × (روزهای کارکرد ÷ ۳۶۵) — مالیات: مازاد بر معافیت یک ماه م۸۴ × نرخ پلکان اول',
        ];
    }

    /**
     * حق سنوات سال (ماده ۲۴): ۳۰ روز مزد به ازای هر سال، متناسب با کارکرد.
     */
    public static function calculateSeverance(Personnel $p, int $jYear): array
    {
        $settings = PayrollSetting::forYear($jYear);
        $minDaily = (float)($settings->min_daily_wage ?? 0);
        $baseDaily = (float)($p->base_daily_wage ?: $minDaily) + (float)($p->seniority_daily ?: 0);

        [$workedDays] = self::servedDaysInYear($p, $jYear);
        $ratio = min(1, $workedDays / 365);
        $severance = round($baseDaily * 30 * $ratio);

        return [
            'year' => $jYear,
            'base_daily' => $baseDaily,
            'worked_days' => $workedDays,
            'ratio' => round($ratio * 100, 1),
            'severance' => $severance,
            'formula' => '۳۰ روز مزد مبنا × (روزهای کارکرد ÷ ۳۶۵)',
        ];
    }

    /**
     * روزهای سابقه در سال شمسی:
     * ۱) اگر رکورد حضور دارد: روزهای کارکرد + مرخصی استحقاقی/استعلاجی + ماموریت + استراحت شیفت
     * ۲) در نبود رکورد کافی: از بازه استخدام تا پایان سال/ترک کار
     */
    public static function servedDaysInYear(Personnel $p, int $jYear): array
    {
        $yearStart = (new Jalalian($jYear, 1, 1))->toCarbon()->startOfDay();
        $yearDays = Jalalian::fromCarbon($yearStart)->isLeapYear() ? 366 : 365;
        $yearEnd = (new Jalalian($jYear, 12, Jalalian::fromCarbon($yearStart)->isLeapYear() ? 30 : 29))->toCarbon()->endOfDay();
        $today = now()->endOfDay();
        $effectiveEnd = $yearEnd->min($today);

        // بازه استخدام موثر
        $empStart = $p->hire_date ? \Carbon\Carbon::parse($p->hire_date)->startOfDay() : null;
        $empEnd = $p->termination_date ? \Carbon\Carbon::parse($p->termination_date)->endOfDay() : null;

        $from = $empStart && $empStart->gt($yearStart) ? $empStart : $yearStart;
        $to = $empEnd && $empEnd->lt($effectiveEnd) ? $empEnd : $effectiveEnd;
        if ($from->gt($to)) return [0, $yearDays];

        // روش ۱: شمارش رکوردهای حضور معتبر
        $recorded = AttendanceRecord::where('personnel_id', $p->id)
            ->whereBetween('date', [$from, $to])
            ->whereIn('day_type', ['work', 'daily_leave', 'sick_leave', 'mission', 'rest', 'holiday'])
            ->count();

        // روش ۲: بازه تقویمی استخدام
        $calendarDays = (int)$from->diffInDays($to) + 1;

        // اگر رکوردها پوشش قابل قبولی دارند (>= 50٪ بازه) همان ملاک است، وگرنه بازه استخدام
        $worked = ($recorded >= $calendarDays * 0.5) ? $recorded : $calendarDays;
        return [min($worked, $yearDays), $yearDays];
    }

    /**
     * گزارش عیدی/سنوات همه پرسنل فعال + ترک‌کارکرده‌های همان سال
     */
    public static function yearReport(int $jYear): array
    {
        $yearStart = (new Jalalian($jYear, 1, 1))->toCarbon();
        $people = Personnel::where(function ($q) use ($yearStart) {
            $q->where('status', 'active')
              ->orWhere('termination_date', '>=', $yearStart); // ترک‌کار همان سال هم عیدی دوره کارکردش را دارد
        })->orderBy('last_name')->get();

        $rows = [];
        foreach ($people as $p) {
            $eydi = self::calculateEydi($p, $jYear);
            $sev = self::calculateSeverance($p, $jYear);
            $rows[] = ['personnel' => $p, 'eydi' => $eydi, 'severance' => $sev];
        }
        return $rows;
    }
}
