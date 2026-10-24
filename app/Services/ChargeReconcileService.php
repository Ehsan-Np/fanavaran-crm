<?php

namespace App\Services;

use App\Models\BankTransaction;
use App\Models\PettyCashCharge;
use App\Models\PettyCashFund;

/**
 * ⚖ (v5.41) مغایرت‌گیری گردش مالی تنخواه:
 * «شارژهای دفتری ثبت‌شده» ↔ «واریزهای واقعی صورتحساب بانکی»
 *
 * خروجی دقیق و شفاف:
 *  - matched:            شارژ دفتری ↔ واریز بانکی تطبیق‌خورده (خودکار یا دستی)
 *  - unmatchedCharges:   شارژ ثبت شده ولی واریز بانکی متناظر پیدا نشد (ثبت اشتباه؟ واریز نقدی؟)
 *  - unmatchedDeposits:  واریز بانکی هست ولی شارژی ثبت نشده (شارژ فراموش‌شده — قابل ثبت یک‌کلیکی)
 *  - سرجمع‌ها: جمع شارژ دفتری، جمع واریز بانکی، هزینه دفتری، برداشت بانکی و «اختلاف حساب» رقم‌به‌رقم
 *
 * قاعده تطبیق خودکار:
 *  مبلغ برابر + تاریخ در بازه ±۳ روز؛ اگر چند کاندید → نزدیک‌ترین تاریخ؛
 *  هر تراکنش فقط به یک شارژ وصل می‌شود (و برعکس). تطبیق دستی همیشه ممکن است.
 */
class ChargeReconcileService
{
    public const DATE_TOLERANCE_DAYS = 3;

    /** واریزهای بانکی «قابل شارژ» تنخواه: deposit>0 و عضو هزینه سرجمع نبودن */
    private static function depositsQ(PettyCashFund $fund)
    {
        return BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->where('deposit', '>', 0);
    }

    /**
     * تطبیق خودکار: برای هر شارژ بدون تطبیق، واریز هم‌مبلغ در بازه ±۳ روز.
     * @return int تعداد تطبیق جدید
     */
    public static function autoMatch(PettyCashFund $fund): int
    {
        $matched = 0;
        $usedTxn = PettyCashCharge::where('fund_id', $fund->id)->whereNotNull('txn_id')->pluck('txn_id')->all();

        $charges = PettyCashCharge::where('fund_id', $fund->id)->whereNull('txn_id')->orderBy('date')->get();
        $deposits = self::depositsQ($fund)->whereNotIn('id', $usedTxn ?: [0])->orderBy('date')->get();

        foreach ($charges as $charge) {
            $chargeDate = $charge->date?->toDateString();
            $best = null; $bestDiff = PHP_INT_MAX;
            foreach ($deposits as $d) {
                if (in_array($d->id, $usedTxn)) continue;
                if ((int) $d->deposit !== (int) $charge->amount) continue;
                // فاصله روز (اگر تاریخ میلادی تراکنش موجود؛ وگرنه فقط مبلغ)
                $diff = 0;
                if ($chargeDate && $d->date) {
                    $diff = abs(strtotime($chargeDate) - strtotime((string) $d->date)) / 86400;
                    if ($diff > self::DATE_TOLERANCE_DAYS) continue;
                }
                if ($diff < $bestDiff) { $best = $d; $bestDiff = $diff; }
            }
            if ($best) {
                $charge->update(['txn_id' => $best->id, 'matched_at' => now(), 'match_type' => 'auto']);
                $usedTxn[] = $best->id;
                $matched++;
            }
        }
        return $matched;
    }

    /** تطبیق دستی شارژ ↔ تراکنش واریزی (وقتی مبلغ/تاریخ کمی فرق دارد ولی کاربر مطمئن است) */
    public static function manualMatch(PettyCashCharge $charge, BankTransaction $txn): bool
    {
        if ((float) $txn->deposit <= 0) return false;
        if (PettyCashCharge::where('txn_id', $txn->id)->where('id', '!=', $charge->id)->exists()) return false;
        $charge->update(['txn_id' => $txn->id, 'matched_at' => now(), 'match_type' => 'manual']);
        return true;
    }

    /** لغو تطبیق */
    public static function unmatch(PettyCashCharge $charge): void
    {
        $charge->update(['txn_id' => null, 'matched_at' => null, 'match_type' => null]);
    }

    /**
     * گزارش کامل مغایرت‌گیری — همه ارقام رقم‌به‌رقم.
     */
    public static function report(PettyCashFund $fund): array
    {
        $charges = PettyCashCharge::where('fund_id', $fund->id)->orderBy('date')->get();
        $deposits = self::depositsQ($fund)->orderBy('date')->orderBy('time')->get();

        $matchedTxnIds = $charges->whereNotNull('txn_id')->pluck('txn_id')->all();
        $txnById = $deposits->keyBy('id');

        $matched = $charges->whereNotNull('txn_id')->map(fn ($c) => [
            'charge' => $c, 'txn' => $txnById[$c->txn_id] ?? BankTransaction::find($c->txn_id),
        ])->values();

        $unmatchedCharges = $charges->whereNull('txn_id')->values();
        $unmatchedDeposits = $deposits->reject(fn ($d) => in_array($d->id, $matchedTxnIds))->values();

        /* سرجمع‌های دقیق */
        $totBankDeposits = (int) $deposits->sum('deposit');                        // کل واریز واقعی بانک
        $totCharges = (int) $charges->sum('amount');                               // کل شارژ دفتری
        $totExpensesBook = (int) $fund->expenses()->where('review_status', '!=', 'rejected')->sum('amount'); // هزینه دفتری
        $totBankWithdrawals = (int) BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->where('withdrawal', '>', 0)->sum('withdrawal');                       // کل برداشت واقعی بانک

        return [
            'matched' => $matched,
            'unmatchedCharges' => $unmatchedCharges,
            'unmatchedDeposits' => $unmatchedDeposits,
            'totals' => [
                'bank_deposits' => $totBankDeposits,
                'book_charges' => $totCharges,
                'charge_diff' => $totBankDeposits - $totCharges,          // اختلاف واریز بانکی − شارژ دفتری
                'bank_withdrawals' => $totBankWithdrawals,
                'book_expenses' => $totExpensesBook,
                'expense_diff' => $totBankWithdrawals - $totExpensesBook, // اختلاف برداشت بانکی − هزینه دفتری
                'matched_count' => $matched->count(),
                'matched_amount' => (int) $matched->sum(fn ($m) => (int) $m['charge']->amount),
                'unmatched_charges_amount' => (int) $unmatchedCharges->sum('amount'),
                'unmatched_deposits_amount' => (int) $unmatchedDeposits->sum('deposit'),
            ],
        ];
    }
}
