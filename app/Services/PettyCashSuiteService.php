<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\PettyCashCharge;
use App\Models\PettyCashExpense;
use App\Models\PettyCashFund;
use App\Models\PettyCashPeriod;

/**
 * 🚀 (v5.46) مجموعه کامل تنخواه:
 *  ۱) closePeriod / reopenPeriod — بستن دوره (ماه/فصل/سال) با مانده انتقالی و قفل رکوردها
 *  ۲) postExpenseToGl — سند حسابداری دوبل خودکار از هزینه تاییدشده
 *  ۳) runAlerts — هشدار مانده کم + هزینه‌های معطل در صف بازبینی
 *  ۴) ocrReceipt — استخراج مبلغ/تاریخ از متن رسید (رونوشت پیامک بانک/متن رسید)
 */
class PettyCashSuiteService
{
    /* ═══════════ ۱) بستن دوره ═══════════ */

    /** بازه شمسی یک دوره: month «1404/05» | quarter «1404-Q2» | year «1404» */
    public static function periodRange(string $mode, int $jyear, int $part): array
    {
        return match ($mode) {
            'month' => [
                'key' => sprintf('%d/%02d', $jyear, $part),
                'label' => BankTxnClassifier::MONTHS[$part] . ' ' . $jyear,
                'from' => sprintf('%d/%02d/01', $jyear, $part),
                'to' => sprintf('%d/%02d/31', $jyear, $part),
            ],
            'quarter' => [
                'key' => $jyear . '-Q' . $part,
                'label' => BankTxnClassifier::QUARTERS[$part] . ' ' . $jyear,
                'from' => sprintf('%d/%02d/01', $jyear, ($part - 1) * 3 + 1),
                'to' => sprintf('%d/%02d/31', $jyear, $part * 3),
            ],
            'year' => [
                'key' => (string) $jyear,
                'label' => 'سال ' . $jyear,
                'from' => $jyear . '/01/01',
                'to' => $jyear . '/12/31',
            ],
        };
    }

    /** پیش‌نمایش دوره: ارقام بدون ثبت — برای صفحه تایید بستن */
    public static function periodPreview(PettyCashFund $fund, string $mode, int $jyear, int $part): array
    {
        $rng = self::periodRange($mode, $jyear, $part);

        // مانده ابتدای دوره = مانده انتقالی آخرین دوره بسته قبل از این بازه، یا جمع تاریخچه قبل از دوره
        $prev = PettyCashPeriod::where('fund_id', $fund->id)->where('to_jdate', '<', $rng['from'])
            ->orderByDesc('to_jdate')->first();
        if ($prev) {
            $opening = (int) $prev->closing_balance
                + (int) $fund->charges()->whereNull('period_id')->where('jdate', '>', $prev->to_jdate)->where('jdate', '<', $rng['from'])->sum('amount')
                - (int) $fund->expenses()->whereNull('period_id')->where('review_status', '!=', 'rejected')->where('jdate', '>', $prev->to_jdate)->where('jdate', '<', $rng['from'])->sum('amount');
        } else {
            $opening = (int) $fund->charges()->where('jdate', '<', $rng['from'])->sum('amount')
                - (int) $fund->expenses()->where('review_status', '!=', 'rejected')->where('jdate', '<', $rng['from'])->sum('amount');
        }

        $chargesQ = $fund->charges()->whereNull('period_id')->where('jdate', '>=', $rng['from'])->where('jdate', '<=', $rng['to'] . 'z');
        $expensesQ = $fund->expenses()->whereNull('period_id')->where('review_status', '!=', 'rejected')
            ->where('jdate', '>=', $rng['from'])->where('jdate', '<=', $rng['to'] . 'z');
        $pending = $fund->expenses()->whereNull('period_id')->where('review_status', 'pending')
            ->where('jdate', '>=', $rng['from'])->where('jdate', '<=', $rng['to'] . 'z')->count();

        $charges = (int) (clone $chargesQ)->sum('amount');
        $expenses = (int) (clone $expensesQ)->sum('amount');

        return $rng + [
            'opening' => $opening,
            'charges' => $charges, 'charges_count' => (clone $chargesQ)->count(),
            'expenses' => $expenses, 'expenses_count' => (clone $expensesQ)->count(),
            'closing' => $opening + $charges - $expenses,
            'pending_count' => $pending,
            'already_closed' => PettyCashPeriod::where('fund_id', $fund->id)->where('period_key', $rng['key'])->exists(),
        ];
    }

    /** بستن دوره: ثبت صورت وضعیت نهایی + قفل رکوردهای دوره (period_id) */
    public static function closePeriod(PettyCashFund $fund, string $mode, int $jyear, int $part, ?int $userId = null, ?string $notes = null): PettyCashPeriod
    {
        $p = self::periodPreview($fund, $mode, $jyear, $part);
        if ($p['already_closed']) throw new \RuntimeException("دوره «{$p['label']}» قبلاً بسته شده است.");
        if ($p['pending_count'] > 0) {
            throw new \RuntimeException("{$p['pending_count']} هزینه این دوره هنوز «در انتظار بررسی» است — ابتدا تایید/رد کنید تا صورت وضعیت قطعی شود.");
        }

        /* 🛡 (v5.49) اتمیک: ساخت رکورد دوره + قفل شارژها + قفل هزینه‌ها «با هم» —
         * قطع اتصال وسط کار، دوره نیمه‌قفل (رکورد دوره بدون قفل رکوردها) نمی‌سازد. */
        $period = \Illuminate\Support\Facades\DB::transaction(function () use ($fund, $p, $userId, $notes) {
            $period = PettyCashPeriod::create([
                'fund_id' => $fund->id, 'period_key' => $p['key'], 'period_label' => $p['label'],
                'from_jdate' => $p['from'], 'to_jdate' => $p['to'],
                'opening_balance' => $p['opening'], 'total_charges' => $p['charges'], 'total_expenses' => $p['expenses'],
                'closing_balance' => $p['closing'], 'expenses_count' => $p['expenses_count'], 'charges_count' => $p['charges_count'],
                'closed_by' => $userId, 'closed_at' => now(), 'notes' => $notes,
            ]);

            // قفل رکوردهای دوره
            $fund->charges()->whereNull('period_id')->where('jdate', '>=', $p['from'])->where('jdate', '<=', $p['to'] . 'z')
                ->update(['period_id' => $period->id]);
            $fund->expenses()->whereNull('period_id')->where('jdate', '>=', $p['from'])->where('jdate', '<=', $p['to'] . 'z')
                ->update(['period_id' => $period->id]);
            return $period;
        });

        AuditLogger::created($period);
        return $period;
    }

    /** بازگشایی دوره (فقط حسابداری — مثلاً برای اصلاح): قفل برداشته می‌شود
     * (v5.47) گارد زنجیره: فقط «آخرین» دوره بسته قابل بازگشایی است —
     * بازگشایی دوره میانی، مانده انتقالی دوره‌های بعدی را نامعتبر می‌کند. */
    public static function reopenPeriod(PettyCashPeriod $period): void
    {
        $newer = PettyCashPeriod::where('fund_id', $period->fund_id)
            ->where('to_jdate', '>', $period->to_jdate)->orderBy('to_jdate')->first();
        if ($newer) {
            throw new \RuntimeException("🔗 دوره «{$newer->period_label}» بعد از این دوره بسته شده و مانده انتقالی‌اش به این دوره وابسته است — ابتدا آن را بازگشایی کنید (بازگشایی از آخر به اول).");
        }
        /* 🛡 (v5.49) اتمیک: آزادسازی شارژها + هزینه‌ها + حذف دوره «با هم» —
         * وگرنه قطع وسط کار، دوره‌ای می‌گذارد که بخشی از رکوردهایش آزاد شده‌اند. */
        AuditLogger::deleted($period);
        \Illuminate\Support\Facades\DB::transaction(function () use ($period) {
            PettyCashCharge::where('period_id', $period->id)->update(['period_id' => null]);
            PettyCashExpense::where('period_id', $period->id)->update(['period_id' => null]);
            $period->delete();
        });
    }

    /** آیا رکورد در دوره بسته قفل است؟ (گارد ویرایش/حذف) */
    public static function isLocked($model): bool
    {
        return !empty($model->period_id);
    }

    /** 🛡 (v5.47) آیا تاریخ شمسی داخل یکی از دوره‌های بسته این تنخواه است؟
     * جلوگیری از ثبت شارژ/هزینه جدید با تاریخ گذشته داخل دوره بسته —
     * وگرنه رکورد نه عضو دوره است نه در زنجیره مانده انتقالی درست حساب می‌شود. */
    public static function dateInClosedPeriod(PettyCashFund $fund, ?string $jdate): ?PettyCashPeriod
    {
        $j = mb_substr(trim((string) $jdate), 0, 10);
        if (!preg_match('#^\d{4}/\d{2}/\d{2}$#', $j)) return null;
        return PettyCashPeriod::where('fund_id', $fund->id)
            ->where('from_jdate', '<=', $j)->where('to_jdate', '>=', $j)->first();
    }

    /* ═══════════ ۲) سند حسابداری خودکار (GL) ═══════════ */

    /** نگاشت دسته هزینه تنخواه → کد حساب هزینه دفتر کل */
    public const CATEGORY_GL = [
        'قطعات و لوازم فنی' => '5105', 'ملزومات مصرفی' => '5105', 'حمل و نقل' => '5104',
        'سوخت' => '5104', 'پذیرایی و غذا' => '5105', 'تعمیرات' => '5105', 'اداری' => '5105', 'متفرقه' => '5105',
    ];

    /** صدور سند دوبل از هزینه تاییدشده: بدهکار «هزینه» / بستانکار «تنخواه‌گردان 1104» — ضدتکرار */
    public static function postExpenseToGl(PettyCashExpense $expense): \App\Models\GlEntry
    {
        if ($expense->review_status !== 'approved') {
            throw new \RuntimeException('فقط هزینه «تاییدشده» قابل صدور سند است — ابتدا بازبینی را کامل کنید.');
        }
        GlService::seedAccounts();
        $expAcc = GlService::acc(self::CATEGORY_GL[$expense->category] ?? '5105');
        $pettyAcc = GlService::acc('1104');
        if (!$expAcc || !$pettyAcc) throw new \RuntimeException('حساب‌های پایه دفتر کل یافت نشد.');

        $jdate = mb_substr((string) $expense->jdate, 0, 10);
        $entry = GlService::post(
            $jdate ?: \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
            "هزینه تنخواه #{$expense->id} — {$expense->title} ({$expense->fund->name})",
            [
                ['account_id' => $expAcc, 'debit' => (int) $expense->amount, 'credit' => 0, 'description' => $expense->title],
                ['account_id' => $pettyAcc, 'debit' => 0, 'credit' => (int) $expense->amount, 'description' => 'کاهش تنخواه ' . $expense->fund->name],
            ],
            'petty_expense', $expense->id
        );
        if (!$expense->gl_entry_id) $expense->update(['gl_entry_id' => $entry->id]);
        return $entry;
    }

    /* ═══════════ ۳) هشدارهای هوشمند ═══════════ */

    /**
     * اجرای هشدارها برای همه تنخواه‌های فعال (فراخوانی از صفحه تنخواه یا cron):
     *  - مانده < alert_low_balance → پیامک به تنخواه‌دار + حسابداری
     *  - هزینه در انتظار بیش از alert_pending_days روز → پیامک یادآوری به بازبین/حسابداری
     * ضد اسپم: حداکثر یک هشدار در ۲۴ ساعت برای هر تنخواه.
     */
    public static function runAlerts(): array
    {
        $sent = []; $checked = 0;
        foreach (PettyCashFund::where('status', 'active')->with('holder')->get() as $fund) {
            $checked++;
            $msgs = [];

            if ((float) $fund->alert_low_balance > 0 && (float) $fund->balance < (float) $fund->alert_low_balance) {
                $msgs[] = '⚠ مانده تنخواه «' . $fund->name . '» به ' . number_format((float) $fund->balance)
                    . ' ریال رسید (کمتر از حد ' . number_format((float) $fund->alert_low_balance) . ') — نیاز به شارژ.';
            }
            if ((int) $fund->alert_pending_days > 0) {
                $stale = $fund->expenses()->where('review_status', 'pending')
                    ->where('created_at', '<', now()->subDays((int) $fund->alert_pending_days))->count();
                if ($stale > 0) {
                    $msgs[] = "⏳ {$stale} هزینه تنخواه «{$fund->name}» بیش از {$fund->alert_pending_days} روز در صف بازبینی مانده است.";
                }
            }

            if ($msgs && (!$fund->last_alert_at || $fund->last_alert_at->lt(now()->subDay()))) {
                $body = implode("\n", $msgs) . "\nشرکت فن آوران دریا";
                if ($fund->holder) {
                    NotificationService::send([NotificationService::smsChannel()], $body,
                        NotificationService::recipientFromPersonnel($fund->holder));
                }
                $fund->forceFill(['last_alert_at' => now()])->saveQuietly();
                $sent[] = ['fund' => $fund->name, 'messages' => $msgs];
            }
        }
        return ['checked' => $checked, 'alerts' => $sent];
    }

    /* ═══════════ ۴) OCR سبک رسید (استخراج از متن) ═══════════ */

    /**
     * استخراج مبلغ و تاریخ از «متن» رسید/پیامک بانک (بدون نیاز به سرویس بیرونی):
     * پشتیبانی: «مبلغ: 1,250,000 ریال»، «-1250000»، «150,000 تومان»، تاریخ 1404/05/17 یا 04/05/17
     * @return array{amount: ?int, jdate: ?string, guessed: array}
     */
    public static function ocrReceiptText(?string $text): array
    {
        $t = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٬','،'], ['0','1','2','3','4','5','6','7','8','9',',',','], (string) $text);
        $amount = null; $jdate = null; $guessed = [];

        // تاریخ شمسی کامل یا کوتاه
        if (preg_match('#(1[34]\d{2})[/\-](\d{1,2})[/\-](\d{1,2})#', $t, $m)) {
            $jdate = sprintf('%d/%02d/%02d', $m[1], $m[2], $m[3]);
        } elseif (preg_match('#(?<!\d)(0[0-9])[/\-](\d{1,2})[/\-](\d{1,2})(?!\d)#', $t, $m)) {
            $jdate = sprintf('14%02d/%02d/%02d', $m[1], $m[2], $m[3]); // 04/05/17 → 1404/05/17
        }

        // مبلغ: اولویت با برچسب «مبلغ»؛ سپس بزرگ‌ترین عدد ≥ 1000
        if (preg_match('#مبلغ\s*[:=]?\s*([\d,]+)#u', $t, $m)) {
            $amount = (int) str_replace(',', '', $m[1]);
        } else {
            preg_match_all('#(?<![\d/\-])([\d,]{4,20})(?![\d/])#', $t, $all);
            $nums = array_map(fn ($x) => (int) str_replace(',', '', $x), $all[1] ?? []);
            $nums = array_filter($nums, fn ($n) => $n >= 1000 && $n < 100000000000);
            if ($nums) { $amount = max($nums); $guessed[] = 'amount'; }
        }
        // تومان → ریال
        if ($amount && preg_match('#تومان#u', $t) && !preg_match('#ریال#u', $t)) {
            $amount *= 10;
            $guessed[] = 'toman_to_rial';
        }

        return ['amount' => $amount, 'jdate' => $jdate, 'guessed' => $guessed];
    }

    /* ═══════════ داشبورد (داده‌ها) ═══════════ */

    /** داده‌های داشبورد تنخواه: روند ماهانه، سهم دسته‌ها، مقایسه تنخواه‌ها، مخاطبین پرمراوده */
    public static function dashboardData($fundIds): array
    {
        /* روند ۱۲ ماه اخیر (شارژ و هزینه به تفکیک ماه شمسی از jdate) */
        $expByMonth = PettyCashExpense::whereIn('fund_id', $fundIds)->where('review_status', '!=', 'rejected')
            ->selectRaw("SUBSTR(jdate, 1, 7) as jm, SUM(amount) as total, COUNT(*) as cnt")
            ->groupBy('jm')->orderBy('jm')->get()->keyBy('jm');
        $chgByMonth = PettyCashCharge::whereIn('fund_id', $fundIds)
            ->selectRaw("SUBSTR(jdate, 1, 7) as jm, SUM(amount) as total")
            ->groupBy('jm')->orderBy('jm')->get()->keyBy('jm');
        $months = $expByMonth->keys()->merge($chgByMonth->keys())->unique()->sort()->slice(-12)->values();
        $trend = $months->map(fn ($jm) => [
            'month' => $jm,
            'label' => (($p = BankTxnClassifier::jmonth($jm . '/01')) ? $p['label'] : $jm),
            'expenses' => (int) ($expByMonth[$jm]->total ?? 0),
            'charges' => (int) ($chgByMonth[$jm]->total ?? 0),
            'count' => (int) ($expByMonth[$jm]->cnt ?? 0),
        ])->values();

        /* سهم دسته‌ها */
        $byCategory = PettyCashExpense::whereIn('fund_id', $fundIds)->where('review_status', '!=', 'rejected')
            ->selectRaw("COALESCE(category, 'متفرقه') as cat, SUM(amount) as total, COUNT(*) as cnt")
            ->groupBy('cat')->orderByDesc('total')->get();

        /* مقایسه تنخواه‌ها */
        $funds = PettyCashFund::whereIn('id', $fundIds)->with('holder')->get()->map(fn ($f) => [
            'name' => $f->name, 'holder' => $f->holder->full_name ?? '',
            'balance' => (int) $f->balance, 'ceiling' => (int) $f->ceiling,
            'expenses' => (int) $f->expenses()->where('review_status', '!=', 'rejected')->sum('amount'),
            'pending' => $f->expenses()->where('review_status', 'pending')->count(),
        ]);

        /* ۵ مخاطب پرمراوده */
        $topContacts = \App\Models\BankTransaction::whereNotNull('contact_id')
            ->whereHas('statement', fn ($q) => $q->whereIn('fund_id', $fundIds))
            ->selectRaw('contact_id, SUM(deposit) as dep, SUM(withdrawal) as wd, COUNT(*) as cnt')
            ->groupBy('contact_id')->orderByDesc('cnt')->limit(5)->get()
            ->map(function ($row) {
                $c = \App\Models\PettyCashContact::find($row->contact_id);
                return ['name' => $c?->name ?? '—', 'fund_id' => $c?->fund_id, 'id' => $row->contact_id,
                        'deposit' => (int) $row->dep, 'withdrawal' => (int) $row->wd, 'count' => (int) $row->cnt];
            });

        return ['trend' => $trend, 'byCategory' => $byCategory, 'funds' => $funds, 'topContacts' => $topContacts];
    }
}
