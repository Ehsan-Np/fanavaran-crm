<?php

namespace App\Services;

use App\Models\DebtInstallment;
use App\Models\Payslip;
use App\Models\PayslipDeduction;

/**
 * ═══════════════════════════════════════════════════════════════
 *  همگام‌ساز مالی فیش حقوقی — منبع واحد حقیقت (Single Source of Truth)
 * ═══════════════════════════════════════════════════════════════
 *
 *  اصل معماری:
 *   ۱) «دفتر بدهی» (personnel_debts + debt_installments) تنها مرجع وام/مساعده است.
 *      فیلدهای loan_installment و advance فیش هرگز دستی وارد نمی‌شوند؛
 *      همیشه از جمع اقساطِ متصل به همین فیش «مشتق» می‌شوند.
 *   ۲) کسورات دستی (payslip_deductions) جدول مستقل خودش را دارد.
 *   ۳) این متد idempotent است: هر بار اجرا شود همان نتیجه را می‌دهد —
 *      بنابراین «محاسبه مجدد فیش» هیچ قسط یا کسری را نمی‌پراند و
 *      هیچ مبلغی دوبار کسر نمی‌شود.
 *
 *  فرمول نهایی:
 *   جمع کسورات = کسورات پایه موتور (بیمه+مالیات+غیبت+غذا+خوابگاه+بیمه تکمیلی+متفرقه)
 *              + اقساط وام این فیش (از دفتر)
 *              + اقساط مساعده این فیش (از دفتر)
 *              + کسورات دستی (از جدول)
 *   خالص = جمع مزایا − جمع کسورات
 */
class PayslipLedgerSync
{
    /** بازسازی کامل و قطعی جمع‌های فیش از اجزای واقعی */
    public static function apply(Payslip $slip): Payslip
    {
        // ۱) اقساط متصل به این فیش از دفتر بدهی — به تفکیک نوع
        $installments = DebtInstallment::where('payslip_id', $slip->id)->with('debt')->get();
        $ledgerLoan = (int) $installments->filter(fn ($i) => optional($i->debt)->kind === 'loan')->sum('amount');
        $ledgerAdvance = (int) $installments->filter(fn ($i) => optional($i->debt)->kind === 'advance')->sum('amount');

        // ۲) کسورات دستی از جدول مستقل
        $manualDeductions = (int) PayslipDeduction::where('payslip_id', $slip->id)->sum('amount');

        // ۳) کسورات پایه موتور (بدون وام/مساعده/دستی)
        $baseDeductions = (int) $slip->insurance_deduction
            + (int) $slip->tax_deduction
            + (int) $slip->absence_deduction
            + (int) $slip->food_cost
            + (int) $slip->dorm_rent
            + (int) $slip->supplementary_insurance
            + (int) $slip->misc_deduction;

        $totalDeductions = $baseDeductions + $ledgerLoan + $ledgerAdvance + $manualDeductions;

        /* ═══ کنترل ماده ۴۴ قانون کار (v5.11) ═══
         * در قبال دیون کارگر (وام/مساعده/کسور توافقی) فقط تا «یک‌چهارم مزد»
         * پس از کسر قانونی‌ها (بیمه/مالیات) قابل برداشت است.
         * اگر جمع دیون از سقف گذشت: پرچم هشدار روی فیش ثبت می‌شود تا
         * مسئول حقوق پیش از نهایی‌کردن، اقساط را تعدیل یا توافق کتبی اخذ کند. */
        $afterLegal = (int) $slip->total_earnings - (int) $slip->insurance_deduction - (int) $slip->tax_deduction;
        $debtCap = (int) floor(max(0, $afterLegal) * 0.25);
        $debtTotal = $ledgerLoan + $ledgerAdvance + $manualDeductions;
        $overCap = $debtTotal > $debtCap && $debtCap > 0;

        $notes = (string) $slip->notes;
        $flag = '⚖ هشدار ماده ۴۴: جمع اقساط دیون';
        $notes = trim(preg_replace('/⚖ هشدار ماده ۴۴[^\n]*/u', '', $notes));
        if ($overCap) {
            $notes = trim($notes . "\n" . $flag . ' (' . number_format($debtTotal) . ' ریال) از سقف یک‌چهارم مزد ('
                . number_format($debtCap) . ' ریال) بیشتر است — تعدیل اقساط یا توافق کتبی لازم است.');
        }

        $slip->forceFill([
            'loan_installment' => $ledgerLoan,
            'advance' => $ledgerAdvance,
            'manual_deductions' => $manualDeductions,
            'total_deductions' => $totalDeductions,
            'net_pay' => (int) $slip->total_earnings - $totalDeductions,
            'notes' => $notes ?: null,
        ])->save();

        return $slip->refresh();
    }

    /**
     * راستی‌آزمایی یکپارچگی مالی — گزارش هر مغایرت
     * @return array<int, array{level:string, subject:string, msg:string}>
     */
    public static function integrityCheck(): array
    {
        $issues = [];

        // الف) هر بدهی: اصل = مانده + جمع اقساط
        foreach (\App\Models\PersonnelDebt::with('installments', 'personnel')->get() as $debt) {
            $paid = (int) $debt->installments->sum('amount');
            if ((int) $debt->principal !== (int) $debt->remaining + $paid) {
                $issues[] = [
                    'level' => 'خطا',
                    'subject' => 'بدهی #' . $debt->id . ' — ' . ($debt->personnel->full_name ?? ''),
                    'msg' => 'اصل ' . number_format($debt->principal) . ' ≠ مانده ' . number_format($debt->remaining) . ' + اقساط ' . number_format($paid),
                ];
            }
            if ($debt->remaining == 0 && $debt->status !== 'settled') {
                $issues[] = ['level' => 'هشدار', 'subject' => 'بدهی #' . $debt->id,
                    'msg' => 'مانده صفر است اما وضعیت «تسویه» نشده.'];
            }
            if ($debt->remaining > 0 && $debt->status === 'settled') {
                $issues[] = ['level' => 'خطا', 'subject' => 'بدهی #' . $debt->id,
                    'msg' => 'وضعیت تسویه ولی مانده ' . number_format($debt->remaining) . ' ریال!'];
            }
        }

        // ب) هر فیش: جمع کسورات = اجزا؟ و وام/مساعده فیش = دفتر؟
        foreach (Payslip::with('personnel')->get() as $slip) {
            $inst = DebtInstallment::where('payslip_id', $slip->id)->with('debt')->get();
            $ledgerLoan = (int) $inst->filter(fn ($i) => optional($i->debt)->kind === 'loan')->sum('amount');
            $ledgerAdvance = (int) $inst->filter(fn ($i) => optional($i->debt)->kind === 'advance')->sum('amount');
            $manual = (int) PayslipDeduction::where('payslip_id', $slip->id)->sum('amount');

            $who = ($slip->personnel->full_name ?? '') . ' — ' . Payslip::monthName($slip->month) . ' ' . $slip->year;

            if ((int) $slip->loan_installment !== $ledgerLoan) {
                $issues[] = ['level' => 'خطا', 'subject' => 'فیش ' . $who,
                    'msg' => 'قسط وام فیش ' . number_format($slip->loan_installment) . ' ≠ دفتر بدهی ' . number_format($ledgerLoan)];
            }
            if ((int) $slip->advance !== $ledgerAdvance) {
                $issues[] = ['level' => 'خطا', 'subject' => 'فیش ' . $who,
                    'msg' => 'مساعده فیش ' . number_format($slip->advance) . ' ≠ دفتر بدهی ' . number_format($ledgerAdvance)];
            }
            if ((int) $slip->manual_deductions !== $manual) {
                $issues[] = ['level' => 'خطا', 'subject' => 'فیش ' . $who,
                    'msg' => 'کسورات دستی فیش ' . number_format($slip->manual_deductions) . ' ≠ جدول ' . number_format($manual)];
            }

            $expectedTotal = (int) $slip->insurance_deduction + (int) $slip->tax_deduction
                + (int) $slip->absence_deduction + (int) $slip->food_cost + (int) $slip->dorm_rent
                + (int) $slip->supplementary_insurance + (int) $slip->misc_deduction
                + $ledgerLoan + $ledgerAdvance + $manual;
            if ((int) $slip->total_deductions !== $expectedTotal) {
                $issues[] = ['level' => 'خطا', 'subject' => 'فیش ' . $who,
                    'msg' => 'جمع کسورات ' . number_format($slip->total_deductions) . ' ≠ جمع اجزا ' . number_format($expectedTotal)];
            }
            if ((int) $slip->net_pay !== (int) $slip->total_earnings - (int) $slip->total_deductions) {
                $issues[] = ['level' => 'خطا', 'subject' => 'فیش ' . $who,
                    'msg' => 'خالص ' . number_format($slip->net_pay) . ' ≠ مزایا − کسورات'];
            }
        }

        // ج) تسویه‌های نهایی: بدهی‌های تسویه‌شده توسط آن‌ها نباید باز باشند
        foreach (\App\Models\Settlement::whereIn('status', ['final', 'signed'])->get() as $st) {
            foreach ($st->deductions ?? [] as $d) {
                if (!empty($d['debt_id'])) {
                    $debt = \App\Models\PersonnelDebt::find($d['debt_id']);
                    if ($debt && $debt->status === 'open' && $debt->remaining > 0) {
                        $issues[] = ['level' => 'هشدار', 'subject' => 'تسویه ' . $st->number,
                            'msg' => 'بدهی #' . $debt->id . ' در تسویه نهایی کسر شده اما هنوز باز است — احتمال کسر دوباره از فیش!'];
                    }
                }
            }
        }

        return $issues;
    }

    /** ترمیم خودکار: همه فیش‌ها را با دفتر همگام می‌کند */
    public static function repairAll(): int
    {
        $fixed = 0;
        foreach (Payslip::all() as $slip) {
            $before = [(int) $slip->loan_installment, (int) $slip->advance, (int) $slip->total_deductions, (int) $slip->net_pay];
            self::apply($slip);
            $after = [(int) $slip->loan_installment, (int) $slip->advance, (int) $slip->total_deductions, (int) $slip->net_pay];
            if ($before !== $after) $fixed++;
        }
        return $fixed;
    }
}
