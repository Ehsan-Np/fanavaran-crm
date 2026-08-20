<?php

namespace App\Services;

use App\Models\Payslip;

/**
 * فهرست مالیات حقوق ماهانه — ماده ۸۶ قانون مالیات‌های مستقیم:
 * «پرداخت‌کنندگان حقوق مکلفند فهرست حقوق‌بگیران را تا پایان ماه بعد
 *  به اداره امور مالیاتی (سامانه salary.tax.gov.ir) ارسال و مالیات متعلق را بپردازند.»
 *
 * (v5.23) منطبق با آرای هیات عمومی دیوان عدالت اداری درباره معافیت مزایای
 * رفاهی/انگیزشی: ستون «مزایای رفاهی معاف» از فیلد ذخیره‌شده فیش
 * (tax_exempt_welfare) خوانده می‌شود تا فهرست ارسالی دقیقاً همان مبنای
 * محاسبه مالیات فیش باشد (رقم‌به‌رقم، بدون واگرایی).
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
            /* (v5.23) مبنای معافیت — دقیقاً مطابق فیش:
             * اگر فیش با موتور جدید محاسبه شده (taxable_income پر است) از همان
             * استفاده می‌شود؛ فیش‌های قدیمی به روش سابق (اولاد + بیمه) بازسازی می‌شوند. */
            $welfareExempt = (int) $s->tax_exempt_welfare;
            $insuranceExempt = (int) $s->insurance_deduction;
            if ((int) $s->taxable_income > 0 || $welfareExempt > 0) {
                $taxable = (int) $s->taxable_income;
            } else {
                $welfareExempt = (int) $s->child_allowance;
                $taxable = max(0, (int) $s->total_earnings - $welfareExempt - $insuranceExempt);
            }
            $rows[] = [
                'national_code' => $p->national_code,
                'insurance_no' => (string) ($p->insurance_number ?: ''),
                'name' => $p->full_name,
                'job' => $p->jobTitle->name ?? '',
                'work_days' => (int) $s->work_days,
                'total_earnings' => (int) $s->total_earnings,
                'welfare_exempt' => $welfareExempt,          // مزایای رفاهی معاف (آرای دیوان)
                'child_allowance_exempt' => (int) $s->child_allowance, // نمایشی (زیرمجموعه رفاهیات)
                'insurance_exempt' => $insuranceExempt,      // حق بیمه سهم کارگر (م۱۳۷ + رای ۱۴۱۵)
                'taxable' => $taxable,
                'tax' => (int) $s->tax_deduction,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'count' => count($rows),
                'total_earnings' => array_sum(array_column($rows, 'total_earnings')),
                'welfare_exempt' => array_sum(array_column($rows, 'welfare_exempt')),
                'taxable' => array_sum(array_column($rows, 'taxable')),
                'tax' => array_sum(array_column($rows, 'tax')),
            ],
            'legal_basis' => TaxEngine::legalBasis(),
        ];
    }
}
