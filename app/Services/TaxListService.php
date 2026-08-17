<?php

namespace App\Services;

use App\Models\Payslip;

/**
 * فهرست مالیات حقوق ماهانه — ماده ۸۶ قانون مالیات‌های مستقیم:
 * «پرداخت‌کنندگان حقوق مکلفند فهرست حقوق‌بگیران را تا پایان ماه بعد
 *  به اداره امور مالیاتی (سامانه salary.tax.gov.ir) ارسال و مالیات متعلق را بپردازند.»
 *
 * خروجی: ردیف‌های سازگار با فایل اکسل بارگذاری سامانه مالیات حقوق
 * (کد ملی، نام، حقوق مشمول/غیرمشمول، معافیت‌ها، مالیات متعلق).
 */
class TaxListService
{
    /** @return array{rows:array, totals:array} */
    public static function build(int $jYear, int $jMonth): array
    {
        $slips = Payslip::with('personnel.jobTitle')
            ->where('year', $jYear)->where('month', $jMonth)->get()
            ->filter(fn ($s) => $s->personnel)
            ->sortBy(fn ($s) => (int) $s->personnel->code)->values();

        $rows = [];
        foreach ($slips as $s) {
            $p = $s->personnel;
            // مطابق PayrollEngine: مشمول = کل درآمد − حق اولاد − بیمه سهم کارگر
            $exempt = (int) $s->child_allowance + (int) $s->insurance_deduction;
            $taxable = max(0, (int) $s->total_earnings - $exempt);
            $rows[] = [
                'national_code' => $p->national_code,
                'insurance_no' => (string) ($p->insurance_number ?: ''),
                'name' => $p->full_name,
                'job' => $p->jobTitle->name ?? '',
                'work_days' => (int) $s->work_days,
                'total_earnings' => (int) $s->total_earnings,
                'child_allowance_exempt' => (int) $s->child_allowance,
                'insurance_exempt' => (int) $s->insurance_deduction,
                'taxable' => $taxable,
                'tax' => (int) $s->tax_deduction,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'count' => count($rows),
                'total_earnings' => array_sum(array_column($rows, 'total_earnings')),
                'taxable' => array_sum(array_column($rows, 'taxable')),
                'tax' => array_sum(array_column($rows, 'tax')),
            ],
        ];
    }
}
