<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Payslip;
use App\Models\PayrollSetting;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  تولید لیست بیمه ماهانه تامین اجتماعی — ماده ۳۹ قانون تامین اجتماعی
 * ═══════════════════════════════════════════════════════════════
 *
 *  کارفرما مکلف است حداکثر تا آخرین روز ماه بعد، لیست حقوق و حق بیمه را
 *  به شعبه ارسال کند (جریمه تاخیر: ۲٪ حق بیمه به ازای هر ماه تاخیر).
 *
 *  خروجی این سرویس دو فایل استاندارد سامانه مکانیزه لیست بیمه است:
 *   - DSKKAR00.DBF-سازگار (رکورد کارگاه)  → اینجا نسخه CSV/TXT سازگار با «نرم‌افزار ListDisk»
 *   - DSKWOR00 (رکورد کارکنان)
 *  + یک اکسل فارسی خوانا برای بایگانی داخلی.
 *
 *  ساختار فیلدها مطابق «راهنمای ساخت فایل لیست بیمه» سازمان تامین اجتماعی:
 *  DSKKAR: DSK_ID, DSK_NAME, DSK_FARM, DSK_ADRS, DSK_KIND, DSK_YY, DSK_MM,
 *          DSK_LISTNO, DSK_DISC, DSK_NUM, DSK_TDD, DSK_TROOZ, DSK_TMAH,
 *          DSK_TMAZ, DSK_TMASH, DSK_TTOTL, DSK_TBIME, DSK_TKOSO, DSK_BIC,
 *          DSK_RATE, DSK_PRATE, DSK_BIMH
 *  DSKWOR: DSW_ID, DSW_YY, DSW_MM, DSW_LISTNO, DSW_ID1(شماره بیمه), DSW_FNAME,
 *          DSW_LNAME, DSW_DNAME(نام پدر), DSW_IDNO(شناسنامه), DSW_IDPLC,
 *          DSW_IDATE, DSW_BDATE, DSW_SEX, DSW_NAT, DSW_OCP(شغل), DSW_SDATE,
 *          DSW_EDATE, DSW_DD(کارکرد), DSW_ROOZ(دستمزد روزانه), DSW_MAH(ماهانه),
 *          DSW_MAZ(مزایا), DSW_MASH(مشمول), DSW_TOTL(جمع), DSW_BIME(سهم کارگر),
 *          DSW_PRATE, DSW_JOB, PER_NATCOD(کد ملی)
 */
class InsuranceListService
{
    /** نرخ‌های استاندارد */
    public const WORKER_RATE = 0.07;   // سهم کارگر
    public const TOTAL_RATE = 0.30;    // ۷٪ کارگر + ۲۰٪ کارفرما + ۳٪ بیکاری

    /**
     * داده لیست بیمه یک ماه از روی فیش‌های همان ماه.
     * @return array{workshop:array, rows:array, totals:array}
     */
    public static function build(int $jYear, int $jMonth): array
    {
        $slips = Payslip::with('personnel.jobTitle')
            ->where('year', $jYear)->where('month', $jMonth)
            ->get()
            ->filter(fn ($s) => $s->personnel)
            ->sortBy(fn ($s) => (int) $s->personnel->code)
            ->values();

        $daysInMonth = (new Jalalian($jYear, $jMonth, 1))->getMonthDays();
        $settings = PayrollSetting::forYear($jYear);
        $capDaily = (float) ($settings->insurance_daily_cap ?? 0);

        $rows = [];
        foreach ($slips as $s) {
            $p = $s->personnel;

            // دستمزد ماهانه (مبنای بیمه) و مزایای مشمول — همان اجزای PayrollEngine
            $monthlyWage = (int) $s->monthly_wage;
            $benefits = (int) $s->shift_amount + (int) $s->overtime_amount + (int) $s->night_amount
                + (int) $s->friday_amount + (int) $s->holiday_amount
                + (int) $s->housing_allowance + (int) $s->grocery_allowance
                + (int) $s->attraction_allowance;
            $insurable = $monthlyWage + $benefits;
            if ($capDaily > 0) $insurable = min($insurable, (int) round($capDaily * $daysInMonth));

            $workerShare = (int) $s->insurance_deduction; // همان کسر فیش (سازگار رقم‌به‌رقم)

            $bd = $p->birth_date ? Jalalian::fromDateTime($p->birth_date)->format('Y/m/d') : '';
            // پرسنل ترک‌کار: در لیست بیمه ماهِ خاتمه با تاریخ ترک کار مشخص می‌شود
            $terminated = $p->status === 'inactive' && $p->termination_date;
            $rows[] = [
                'terminated' => $terminated,
                'termination_jdate' => $terminated ? Jalalian::fromDateTime($p->termination_date)->format('Y/m/d') : null,
                'termination_label' => $terminated
                    ? (['resigned' => 'ترک کار', 'fired' => 'اخراج', 'retired' => 'بازنشستگی', 'contract_end' => 'پایان قرارداد'][$p->termination_type] ?? 'خاتمه')
                    : null,
                'insurance_no' => (string) ($p->insurance_number ?: ''),
                'national_code' => (string) $p->national_code,
                'first_name' => $p->first_name,
                'last_name' => $p->last_name,
                'father_name' => (string) ($p->father_name ?: ''),
                'id_number' => (string) ($p->id_number ?: ''),
                'birth_jdate' => $bd,
                'gender' => $p->gender === 'female' ? 'زن' : 'مرد',
                'job' => $p->jobTitle->name ?? '',
                'work_days' => (int) $s->work_days,
                'daily_wage' => (int) $s->daily_wage + (int) $s->seniority_base,
                'monthly_wage' => $monthlyWage,
                'benefits' => $benefits,
                'insurable' => $insurable,
                'total' => $monthlyWage + $benefits,
                'worker_share' => $workerShare,
                'missing_insurance_no' => !$p->insurance_number,
                'hard_job' => (bool) ($p->hard_job ?? false), // مشاغل سخت م۷۶ — ۴٪ مازاد کارفرما
            ];
        }

        $totals = [
            'count' => count($rows),
            'work_days' => array_sum(array_column($rows, 'work_days')),
            'monthly_wage' => array_sum(array_column($rows, 'monthly_wage')),
            'benefits' => array_sum(array_column($rows, 'benefits')),
            'insurable' => array_sum(array_column($rows, 'insurable')),
            'total' => array_sum(array_column($rows, 'total')),
            'worker_share' => array_sum(array_column($rows, 'worker_share')),
            'employer_share' => (int) round(array_sum(array_column($rows, 'insurable')) * 0.20),
            'unemployment_share' => (int) round(array_sum(array_column($rows, 'insurable')) * 0.03),
        ];
        $totals['total_premium'] = $totals['worker_share'] + $totals['employer_share'] + $totals['unemployment_share'];

        return [
            'workshop' => [
                'code' => AppSetting::get('workshop_code', ''),
                'name' => AppSetting::get('company_workshop_name', Branding::get('company_name')),
                'employer' => AppSetting::get('settlement_employer_name', ''),
                'address' => Branding::get('company_address_factory'),
                'year' => $jYear, 'month' => $jMonth, 'days_in_month' => $daysInMonth,
            ],
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /** فایل DSKKAR (کارگاه) + DSKWOR (کارکنان) با ساختار فیلد استاندارد — خروجی TXT جدا شده با | */
    public static function toDiskFiles(array $data): array
    {
        $w = $data['workshop']; $t = $data['totals'];
        $yy = $w['year'] % 100;

        $kar = implode('|', [
            'DSK_ID=' . $w['code'], 'DSK_NAME=' . $w['name'], 'DSK_FARM=' . $w['employer'],
            'DSK_ADRS=' . $w['address'], 'DSK_KIND=0',
            'DSK_YY=' . str_pad($yy, 2, '0', STR_PAD_LEFT), 'DSK_MM=' . str_pad($w['month'], 2, '0', STR_PAD_LEFT),
            'DSK_LISTNO=01', 'DSK_NUM=' . $t['count'], 'DSK_TDD=' . $t['work_days'],
            'DSK_TMAH=' . $t['monthly_wage'], 'DSK_TMAZ=' . $t['benefits'],
            'DSK_TMASH=' . $t['insurable'], 'DSK_TTOTL=' . $t['total'],
            'DSK_TBIME=' . $t['worker_share'], 'DSK_RATE=20', 'DSK_PRATE=0', 'DSK_BIMH=3',
        ]);

        $wor = [];
        foreach ($data['rows'] as $i => $r) {
            $wor[] = implode('|', [
                'DSW_ID=' . $w['code'], 'DSW_YY=' . str_pad($yy, 2, '0', STR_PAD_LEFT),
                'DSW_MM=' . str_pad($w['month'], 2, '0', STR_PAD_LEFT), 'DSW_LISTNO=01',
                'DSW_ID1=' . $r['insurance_no'], 'DSW_FNAME=' . $r['first_name'],
                'DSW_LNAME=' . $r['last_name'], 'DSW_DNAME=' . $r['father_name'],
                'DSW_IDNO=' . $r['id_number'], 'DSW_BDATE=' . str_replace('/', '', $r['birth_jdate']),
                'DSW_SEX=' . ($r['gender'] === 'زن' ? '1' : '0'), 'DSW_NAT=0',
                'DSW_OCP=' . $r['job'], 'DSW_DD=' . $r['work_days'],
                'DSW_ROOZ=' . $r['daily_wage'], 'DSW_MAH=' . $r['monthly_wage'],
                'DSW_MAZ=' . $r['benefits'], 'DSW_MASH=' . $r['insurable'],
                'DSW_TOTL=' . $r['total'], 'DSW_BIME=' . $r['worker_share'],
                'DSW_PRATE=0', 'PER_NATCOD=' . $r['national_code'],
            ]);
        }

        return ['DSKKAR00.TXT' => $kar, 'DSKWOR00.TXT' => implode("\r\n", $wor)];
    }
}
