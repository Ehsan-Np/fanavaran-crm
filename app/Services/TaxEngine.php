<?php

namespace App\Services;

/**
 * ═══════════════════════════════════════════════════════════════
 *  (v5.23) موتور متمرکز مالیات حقوق — منبع واحد حقیقت مالیاتی
 * ═══════════════════════════════════════════════════════════════
 *
 * ⚖ مبانی قانونی (راستی‌آزمایی‌شده با نسخه اصلی آرا):
 *
 * ① مواد ۸۲ و ۸۳ ق.م.م: درآمد مشمول مالیات حقوق = «مقرری یا مزد یا حقوق اصلی»
 *    و «مزایای مربوط به شغل» (مستمر/غیرمستمر) پس از کسر معافیت‌ها.
 *
 * ② آرای هیات عمومی دیوان عدالت اداری — مزایای رفاهی/انگیزشی «به تبع شاغل»
 *    از تعریف ماده ۸۳ خارج و مشمول مالیات حقوق نیست (بدون حصر مصادیق):
 *    ▸ دادنامه ۶۰۱ مورخ ۱۳۸۹/۱۲/۹ + اصلاحی ۷۳ مورخ ۱۳۹۸/۱/۲۷ (تسری به همه حقوق‌بگیران)
 *    ▸ دادنامه ۱۹۵۶-۱۹۵۷ مورخ ۱۳۹۹/۱۲/۱۹ (مصادیق حصری نیست)
 *    ▸ دادنامه ۱۴۰۱۰۹۹۷۰۹۰۵۸۱۱۱۸۵ مورخ ۱۴۰۱/۶/۲۹ (مسکن/خواربار/اولاد/پاداش افزایش تولید/سود سالانه)
 *    ▸ دادنامه ۱۴۰۳۳۱۳۹۰۰۰۱۰۶۵۴۱۱ مورخ ۱۴۰۳/۵/۹ (ابطال حصر مصادیق سازمان مالیاتی)
 *    ▸ دادنامه ۱۴۰۴۳۱۳۹۰۰۰۰۷۰۸۱۸۹ مورخ ۱۴۰۴/۳/۲۰ (ابطال شمول مالیات بر مسکن/بن/اولاد/عائله‌مندی)
 *    ▸ دادنامه ۱۴۰۵۳۱۳۹۰۰۰۰۸۷۶۵۴۶ مورخ ۱۴۰۵/۴/۹ — ابلاغی ۱۴۰۵/۵/۲۸ (ابطال بخشنامه
 *      ۲۱۰/۱۷۸۰۵/ص از تاریخ تصویب؛ عائله‌مندی/اولاد حتی با استناد به بودجه مشمول نیست)
 *    ▸ بخشنامه ۲۰۰/۱۴۰۳/۳۹ مورخ ۱۴۰۳/۹/۲۰ رئیس سازمان امور مالیاتی (پذیرش رسمی)
 *
 * ③ تبصره ۳ ماده ۳۶ ق.کار: «مزایای رفاهی و انگیزه‌ای از قبیل کمک‌هزینه مسکن،
 *    خواربار و کمک عائله‌مندی، پاداش افزایش تولید و سود سالانه» جزو مزد ثابت نیست.
 *
 * ④ حق بیمه سهم کارگر: از درآمد مشمول کسر می‌شود (ماده ۱۳۷ ق.م.م + رای ۱۴۱۵ هیات عمومی
 *    — حق بیمه پرداختی حقوق‌بگیر از درآمد مشمول مالیات قابل کسر است).
 *
 * ⑤ عیدی: بند ۱۰ ماده ۹۱ ق.م.م — تا سقف معافیت یک ماه م۸۴ معاف (در EydiService).
 *
 * 🔴 تفکیک ظریف پاداش:
 *    ▸ «پاداش افزایش تولید» = مزایای انگیزه‌ای تبصره ۳ م۳۶ ق.کار → معاف (دادنامه ۱۱۸۵)
 *    ▸ «پاداش موردی/عملکردی» = در قوانین بودجه اخیر صراحتاً در ردیف اقلام مشمول → مشمول
 *      (دادنامه ۷۰۸۱۸۹: «در قانون بودجه ۱۴۰۳، پاداش به‌عنوان مصداق بارز مزایای انگیزشی
 *       مشمول مالیات حقوق قرار گرفته») — فیلد reward در فیش مشمول می‌ماند.
 *
 * کلید سیاست: payroll_settings.welfare_tax_exempt (پیش‌فرض روشن = منطبق با آرای دیوان).
 * خاموش‌کردن آن فقط برای کارگاه‌هایی است که به هر دلیل رویه سازمان امور مالیاتی
 * استان خود را ملاک قرار می‌دهند (محافظه‌کارانه — مالیات بیشتر کسر می‌شود).
 */
class TaxEngine
{
    /**
     * تفکیک اقلام فیش به «رفاهی معاف» و «مشمول» + محاسبه مالیات پلکانی.
     *
     * @param array $earnings  اقلام درآمد ماه: کلید => مبلغ
     *   کلیدهای رفاهی (معاف در حالت قانونی): housing, grocery, child_allowance,
     *   marriage_allowance, food_allowance, production_bonus, sick_pay,
     *   welfare_allowances (جمع ردیف‌های nature=welfare سطوح مزدی)
     *   کلیدهای مشمول: monthly_wage, overtime, friday, night, holiday, shift,
     *   unused_leave, reward, attraction, job_allowances
     * @param float $insurance  حق بیمه سهم کارگر (قابل کسر از مشمول)
     * @param array $brackets   پلکان مالیات سال [['up_to'=>..,'rate'=>..],...]
     * @param bool  $welfareExempt  سیاست معافیت رفاهیات (آرای دیوان) — پیش‌فرض true
     *
     * @return array{taxable: float, tax: float, exempt_welfare: float, breakdown: array}
     */
    public static function compute(array $earnings, float $insurance, array $brackets, bool $welfareExempt = true): array
    {
        // اقلام رفاهی/انگیزشی «به تبع شاغل» — معاف طبق آرای هیات عمومی دیوان عدالت اداری
        $welfareKeys = ['housing', 'grocery', 'child_allowance', 'marriage_allowance',
                        'food_allowance', 'production_bonus', 'sick_pay', 'welfare_allowances'];

        $welfareSum = 0.0;
        $total = 0.0;
        $breakdown = ['welfare' => [], 'taxable' => []];
        foreach ($earnings as $key => $amount) {
            $amount = (float) $amount;
            $total += $amount;
            if (in_array($key, $welfareKeys, true)) {
                $welfareSum += $amount;
                if ($amount != 0) $breakdown['welfare'][$key] = $amount;
            } elseif ($amount != 0) {
                $breakdown['taxable'][$key] = $amount;
            }
        }

        /* حالت قانونی (پیش‌فرض): مشمول = کل − رفاهیات معاف − بیمه سهم کارگر
         * حالت محافظه‌کارانه: فقط حق اولاد (نص م۹۱) و بیمه کسر می‌شود. */
        if ($welfareExempt) {
            $taxable = max(0, $total - $welfareSum - $insurance);
            $exempt = $welfareSum;
        } else {
            $childOnly = (float) ($earnings['child_allowance'] ?? 0);
            $taxable = max(0, $total - $childOnly - $insurance);
            $exempt = $childOnly;
        }

        return [
            'taxable' => round($taxable),
            'tax' => self::bracketTax($taxable, $brackets),
            'exempt_welfare' => round($exempt),
            'breakdown' => $breakdown,
        ];
    }

    /** مالیات پلکانی ماهانه — دقیق رقم‌به‌رقم روی پلکان‌های تنظیمات سال */
    public static function bracketTax(float $taxable, array $brackets): float
    {
        if (empty($brackets) || $taxable <= 0) return 0;
        $tax = 0; $prev = 0;
        foreach ($brackets as $b) {
            $cap = $b['up_to'] ?? null;
            $rate = (float) ($b['rate'] ?? 0);
            $upper = $cap === null ? $taxable : min($taxable, (float) $cap);
            if ($upper > $prev) $tax += ($upper - $prev) * $rate;
            if ($cap !== null && $taxable <= (float) $cap) break;
            $prev = $cap !== null ? (float) $cap : $prev;
        }
        return round($tax);
    }

    /** خلاصه مستندات قانونی برای نمایش در فیش/گزارش‌ها */
    public static function legalBasis(): string
    {
        return 'معافیت مزایای رفاهی/انگیزشی: آرای هیات عمومی دیوان عدالت اداری '
            . '(۶۰۱-۱۳۸۹، اصلاحی ۷۳-۱۳۹۸، ۱۹۵۶/۷-۱۳۹۹، ۱۱۸۵-۱۴۰۱، ۱۰۶۵۴۱۱-۱۴۰۳/۵/۹، '
            . '۷۰۸۱۸۹-۱۴۰۴/۳/۲۰، ۸۷۶۵۴۶-۱۴۰۵/۴/۹) + بخشنامه ۲۰۰/۱۴۰۳/۳۹ سازمان امور مالیاتی';
    }
}
