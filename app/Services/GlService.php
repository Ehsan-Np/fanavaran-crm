<?php

namespace App\Services;

use App\Models\GlAccount;
use App\Models\GlEntry;
use App\Models\GlLine;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  حسابداری دوبل ساده (v5.13) — دفتر روزنامه و کل
 * ═══════════════════════════════════════════════════════════════
 *  - کدینگ پیش‌فرض استاندارد ایرانی (قابل ویرایش)
 *  - سند دستی + سند خودکار از فیش حقوقی و فاکتور فروش
 *  - تراز آزمایشی + دفتر کل هر حساب + خروجی اکسل (اسناد مثبته
 *    برای تحریر دفاتر قانونی موضوع آیین‌نامه م۹۵ ق.م.م)
 *  - اصل توازن: جمع بدهکار = جمع بستانکار در هر سند (اجبار در کد)
 */
class GlService
{
    /** کدینگ پیش‌فرض: [کد، نام، نوع] */
    public const DEFAULT_ACCOUNTS = [
        // دارایی‌ها
        ['1101', 'موجودی نقد و بانک', 'asset'],
        ['1102', 'حساب‌های دریافتنی تجاری', 'asset'],
        ['1103', 'موجودی کالا', 'asset'],
        ['1104', 'پیش‌پرداخت‌ها و تنخواه‌گردان', 'asset'],
        ['1201', 'دارایی‌های ثابت (ماشین‌آلات/ساختمان)', 'asset'],
        // بدهی‌ها
        ['2101', 'حساب‌های پرداختنی تجاری', 'liability'],
        ['2102', 'حقوق پرداختنی', 'liability'],
        ['2103', 'بیمه پرداختنی (تامین اجتماعی)', 'liability'],
        ['2104', 'مالیات پرداختنی', 'liability'],
        ['2105', 'مالیات بر ارزش افزوده پرداختنی', 'liability'],
        ['2106', 'ذخیره عیدی و سنوات', 'liability'],
        // حقوق صاحبان سهام
        ['3101', 'سرمایه', 'equity'],
        ['3102', 'سود (زیان) انباشته', 'equity'],
        // درآمدها
        ['4101', 'فروش محصولات (پودر و روغن ماهی)', 'income'],
        ['4102', 'سایر درآمدها', 'income'],
        // هزینه‌ها
        ['5101', 'هزینه حقوق و دستمزد', 'expense'],
        ['5102', 'هزینه بیمه سهم کارفرما', 'expense'],
        ['5103', 'هزینه مواد اولیه (ماهی)', 'expense'],
        ['5104', 'هزینه حمل و نقل', 'expense'],
        ['5105', 'هزینه‌های عمومی و اداری', 'expense'],
        ['5106', 'هزینه استهلاک', 'expense'],
    ];

    public const TYPES = ['asset' => 'دارایی', 'liability' => 'بدهی', 'equity' => 'حقوق صاحبان سهام', 'income' => 'درآمد', 'expense' => 'هزینه'];

    /** ساخت کدینگ پیش‌فرض برای یک شرکت (idempotent) */
    public static function seedAccounts(?int $companyId = null): int
    {
        $n = 0;
        foreach (self::DEFAULT_ACCOUNTS as [$code, $name, $type]) {
            GlAccount::firstOrCreate(
                ['company_id' => $companyId, 'code' => $code],
                ['name' => $name, 'type' => $type]
            );
            $n++;
        }
        return $n;
    }

    /** شماره سند بعدی */
    public static function nextNo(?int $companyId = null): int
    {
        return (int) GlEntry::where('company_id', $companyId)->max('no') + 1;
    }

    /**
     * ثبت سند با اجبار توازن — $lines: [[account_id, debit, credit, description?], ...]
     * @throws \InvalidArgumentException اگر بدهکار ≠ بستانکار
     */
    public static function post(string $jdate, string $memo, array $lines, ?string $sourceType = null, ?int $sourceId = null, ?int $companyId = null): GlEntry
    {
        $debit = 0; $credit = 0;
        foreach ($lines as $l) { $debit += (int) ($l['debit'] ?? 0); $credit += (int) ($l['credit'] ?? 0); }
        if ($debit !== $credit || $debit === 0) {
            throw new \InvalidArgumentException("سند تراز نیست: بدهکار " . number_format($debit) . " ≠ بستانکار " . number_format($credit));
        }

        // ضدتکرار سند خودکار: هر منبع فقط یک سند
        if ($sourceType && $sourceId) {
            $exists = GlEntry::where('source_type', $sourceType)->where('source_id', $sourceId)->first();
            if ($exists) return $exists;
        }

        $j = str_replace('-', '/', AttendanceImportService::normalizeDigits($jdate));
        preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m);
        $date = $m ? (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString() : now()->toDateString();

        /* 🛡 (v5.49) تراکنش اتمیک: سربرگ سند + همه سطرها «با هم» ثبت می‌شوند —
         * اگر وسط کار اتصال دیتابیس قطع شود (رایج روی هاست اشتراکی) هیچ سند
         * نیمه‌کاره‌ای (سربرگ بدون سطر = سند ناتراز) باقی نمی‌ماند. */
        $entry = \Illuminate\Support\Facades\DB::transaction(function () use ($companyId, $j, $date, $memo, $sourceType, $sourceId, $lines) {
            $entry = GlEntry::create([
                'company_id' => $companyId, 'no' => self::nextNo($companyId),
                'jdate' => $j, 'date' => $date, 'memo' => $memo,
                'source_type' => $sourceType, 'source_id' => $sourceId,
                'created_by' => auth()->id(),
            ]);
            foreach ($lines as $l) {
                if ((int)($l['debit'] ?? 0) === 0 && (int)($l['credit'] ?? 0) === 0) continue;
                GlLine::create([
                    'entry_id' => $entry->id, 'account_id' => $l['account_id'],
                    'debit' => (int) ($l['debit'] ?? 0), 'credit' => (int) ($l['credit'] ?? 0),
                    'description' => $l['description'] ?? null,
                ]);
            }
            return $entry;
        });
        return $entry;
    }

    /** حساب با کد (برای سندهای خودکار) */
    public static function acc(string $code, ?int $companyId = null): ?int
    {
        return GlAccount::where('company_id', $companyId)->where('code', $code)->value('id');
    }

    /**
     * 🧮 (v5.54) سند تعهدی ماهانه ذخیره عیدی و سنوات — ۱/۱۲ هر ماه:
     * برای هر فیش نهایی/پرداختی ماه، بر پایه «مزد مستمر ماه» (monthly_wage):
     *  عیدی ماهانه = min(2×مزد ماه، 3×حداقل ماهانه) ÷ 12  (م واحده قانون عیدی)
     *  سنوات ماهانه = مزد ماه ÷ 12                       (م ۲۴ ق.کار)
     * سند: بدهکار «هزینه حقوق و دستمزد» / بستانکار «ذخیره عیدی و سنوات (2106)»
     * ضدتکرار با source=payroll_accrual و شناسه سال×100+ماه — ترازنامه مدیرعامل
     * هر ماه سود و زیان «واقعی تعهدی» را نشان می‌دهد.
     */
    public static function postAccrualMonth(int $year, int $month, ?int $companyId = null): ?GlEntry
    {
        $slips = \App\Models\Payslip::where('year', $year)->where('month', $month)
            ->whereIn('status', ['final', 'paid'])->get();
        if ($slips->isEmpty()) return null;

        $settings = \App\Models\PayrollSetting::forYear($year);
        $minMonthly = (float) ($settings->min_daily_wage ?? 0) * 30;

        $eydi = 0; $sev = 0;
        foreach ($slips as $s) {
            $mw = (float) $s->monthly_wage;
            if ($mw <= 0) continue;
            $cap = $minMonthly > 0 ? min(2 * $mw, 3 * $minMonthly) : 2 * $mw;
            $eydi += (int) round($cap / 12);
            $sev  += (int) round($mw / 12);
        }
        $total = $eydi + $sev;
        if ($total <= 0) return null;

        self::seedAccounts($companyId);
        $expAcc = self::acc('5101', $companyId) ?: self::acc('5105', $companyId); // هزینه حقوق
        $resAcc = self::acc('2106', $companyId);                                  // ذخیره عیدی و سنوات
        if (!$expAcc || !$resAcc) return null;

        $monthName = \App\Models\Payslip::monthName($month);
        return self::post(
            "{$year}/" . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '/29',
            "سند تعهدی ذخیره عیدی و سنوات {$monthName} {$year} — " . $slips->count() . ' پرسنل (۱/۱۲ ماهانه)',
            [
                ['account_id' => $expAcc, 'debit' => $total, 'credit' => 0,
                 'description' => 'هزینه تعهدی عیدی ' . number_format($eydi) . ' + سنوات ' . number_format($sev)],
                ['account_id' => $resAcc, 'debit' => 0, 'credit' => $total,
                 'description' => 'افزایش ذخیره عیدی و سنوات'],
            ],
            'payroll_accrual', $year * 100 + $month, $companyId
        );
    }

    /**
     * 📈 (v5.49) صورت سود و زیان ساده — از تراز آزمایشی:
     *  درآمدها (income، مانده بستانکار) − هزینه‌ها (expense، مانده بدهکار) = سود/زیان دوره
     * برای مدیر و حسابدار شیراز: دید فوری سودآوری بدون خروج از سامانه.
     */
    public static function profitLoss(?int $companyId = null, ?string $fromJ = null, ?string $toJ = null): array
    {
        $rows = self::trialBalance($companyId, $fromJ, $toJ);
        $income = array_values(array_filter($rows, fn ($r) => $r['type'] === 'income'));
        $expense = array_values(array_filter($rows, fn ($r) => $r['type'] === 'expense'));
        // درآمد ماهیت بستانکار دارد → credit − debit؛ هزینه ماهیت بدهکار → debit − credit
        $totalIncome = array_sum(array_map(fn ($r) => $r['credit'] - $r['debit'], $income));
        $totalExpense = array_sum(array_map(fn ($r) => $r['debit'] - $r['credit'], $expense));
        return [
            'income' => $income, 'expense' => $expense,
            'total_income' => $totalIncome, 'total_expense' => $totalExpense,
            'net' => $totalIncome - $totalExpense,
        ];
    }

    /**
     * سند خودکار حقوق یک ماه (از فیش‌های نهایی):
     *  بدهکار: هزینه حقوق (ناخالص) + بیمه کارفرما ۲۳٪
     *  بستانکار: حقوق پرداختنی (خالص) + بیمه پرداختنی + مالیات پرداختنی + سایر کسور
     */
    public static function postPayrollMonth(int $year, int $month, ?int $companyId = null): ?GlEntry
    {
        $slips = \App\Models\Payslip::where('year', $year)->where('month', $month)
            ->whereIn('status', ['final', 'paid'])->get();
        if ($slips->isEmpty()) return null;

        $gross = (int) $slips->sum('total_earnings');
        $net = (int) $slips->sum('net_pay');
        $ins = (int) $slips->sum('insurance_deduction');
        $tax = (int) $slips->sum('tax_deduction');
        $other = $gross - $net - $ins - $tax; // سایر کسور (وام/مساعده/غذا و...)
        $employerIns = (int) round($ins / 0.07 * 0.23); // سهم کارفرما+بیکاری از پایه مشمول

        $monthName = \App\Models\Payslip::monthName($month);
        return self::post(
            Jalalian::now()->format('Y/m/d'),
            "سند حقوق {$monthName} {$year} — {$slips->count()} پرسنل",
            [
                ['account_id' => self::acc('5101', $companyId), 'debit' => $gross, 'credit' => 0, 'description' => 'ناخالص حقوق'],
                ['account_id' => self::acc('5102', $companyId), 'debit' => $employerIns, 'credit' => 0, 'description' => 'بیمه سهم کارفرما ۲۰٪+۳٪'],
                ['account_id' => self::acc('2102', $companyId), 'debit' => 0, 'credit' => $net, 'description' => 'خالص پرداختنی'],
                ['account_id' => self::acc('2103', $companyId), 'debit' => 0, 'credit' => $ins + $employerIns, 'description' => 'بیمه پرداختنی (کارگر+کارفرما)'],
                ['account_id' => self::acc('2104', $companyId), 'debit' => 0, 'credit' => $tax, 'description' => 'مالیات حقوق'],
                ['account_id' => self::acc('2101', $companyId), 'debit' => 0, 'credit' => $other, 'description' => 'سایر کسور (وام/مساعده/...)'],
            ],
            'payroll', $year * 100 + $month, $companyId
        );
    }

    /** سند خودکار فاکتور فروش: بدهکار دریافتنی — بستانکار فروش + VAT */
    public static function postInvoice(\App\Models\Invoice $inv, ?int $companyId = null): GlEntry
    {
        $companyId = $companyId ?? $inv->company_id;
        return self::post(
            $inv->jdate ?: Jalalian::now()->format('Y/m/d'),
            "فاکتور فروش {$inv->invoice_no} — " . ($inv->buyer_name ?: 'مصرف‌کننده نهایی'),
            [
                ['account_id' => self::acc('1102', $companyId), 'debit' => (int) $inv->grand_total, 'credit' => 0, 'description' => 'طلب از خریدار'],
                ['account_id' => self::acc('4101', $companyId), 'debit' => 0, 'credit' => (int) $inv->grand_total - (int) $inv->total_vat, 'description' => 'فروش'],
                ['account_id' => self::acc('2105', $companyId), 'debit' => 0, 'credit' => (int) $inv->total_vat, 'description' => 'ارزش افزوده'],
            ],
            'invoice', $inv->id, $companyId
        );
    }

    /** تراز آزمایشی: [حساب → جمع بدهکار/بستانکار/مانده] */
    public static function trialBalance(?int $companyId = null, ?string $fromJ = null, ?string $toJ = null): array
    {
        $q = GlLine::query()
            ->join('gl_entries', 'gl_entries.id', '=', 'gl_lines.entry_id')
            ->join('gl_accounts', 'gl_accounts.id', '=', 'gl_lines.account_id')
            ->where('gl_entries.status', 'posted');
        if ($companyId !== null) $q->where('gl_entries.company_id', $companyId);
        else $q->whereNull('gl_entries.company_id');
        if ($fromJ) $q->where('gl_entries.jdate', '>=', $fromJ);
        if ($toJ) $q->where('gl_entries.jdate', '<=', $toJ);

        return $q->groupBy('gl_accounts.id', 'gl_accounts.code', 'gl_accounts.name', 'gl_accounts.type')
            ->orderBy('gl_accounts.code')
            ->selectRaw('gl_accounts.id, gl_accounts.code, gl_accounts.name, gl_accounts.type,
                SUM(gl_lines.debit) as sum_debit, SUM(gl_lines.credit) as sum_credit')
            ->get()->map(fn ($r) => [
                'id' => $r->id, 'code' => $r->code, 'name' => $r->name, 'type' => $r->type,
                'debit' => (int) $r->sum_debit, 'credit' => (int) $r->sum_credit,
                'balance' => (int) $r->sum_debit - (int) $r->sum_credit,
            ])->all();
    }
}
