<?php

namespace App\Http\Controllers;

use App\Models\BankTransaction;
use App\Models\Budget;
use App\Models\DepreciationRun;
use App\Models\FixedAsset;
use App\Models\GlAccount;
use App\Models\GlEntry;
use App\Models\GlLine;
use App\Services\GlService;
use App\Services\PersianFileConverter;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 💼 مالی پیشرفته —
 * ① تطبیق بانکی خودکار (گردش بانک ↔ سند حسابداری)
 * ② صورت سود و زیان (P&L) + ترازنامه استاندارد از GL
 * ③ اموال و استهلاک ماهانه (م۱۴۹ ق.م.م) با سند خودکار
 * ④ بودجه‌بندی سرفصل‌ها + هشدار انحراف
 */
class FinanceProController extends Controller
{
    /* ═══════════ ① تطبیق بانکی ═══════════ */

    public function reconcile(Request $r)
    {
        // گردش‌های بانکی تطبیق‌نشده
        $txns = BankTransaction::with(['statement', 'topic'])
            ->whereNull('reconciled_at')
            ->where('status', '!=', 'excluded')
            ->orderByDesc('date')->paginate(40)->withQueryString();

        // اسناد GL تطبیق‌نشده که خط بانکی (1101) دارند
        $bankAcc = GlAccount::where('code', '1101')->first();
        $entries = collect();
        if ($bankAcc) {
            $entries = GlEntry::whereNull('bank_reconciled_at')
                ->whereHas('lines', fn ($q) => $q->where('account_id', $bankAcc->id))
                ->with('lines')->orderByDesc('id')->take(200)->get();
        }

        return view('financepro.reconcile', [
            'txns'     => $txns,
            'entries'  => $entries,
            'stats'    => [
                'unreconciled_txns'    => BankTransaction::whereNull('reconciled_at')->where('status', '!=', 'excluded')->count(),
                'reconciled_txns'      => BankTransaction::whereNotNull('reconciled_at')->count(),
                'unreconciled_entries' => $entries->count(),
            ],
        ]);
    }

    /**
     * تطبیق خودکار: گردش بانکی ↔ سند GL با «مبلغ برابر + تاریخ نزدیک (±۳ روز)»
     * گردش‌های بی‌سند = «ثبت‌نشده در دفاتر» علامت می‌خورند.
     */
    public function autoReconcile()
    {
        $bankAcc = GlAccount::where('code', '1101')->first();
        if (!$bankAcc) return back()->with('err', 'حساب بانک (1101) در کدینگ نیست.');

        $entries = GlEntry::whereNull('bank_reconciled_at')
            ->whereHas('lines', fn ($q) => $q->where('account_id', $bankAcc->id))
            ->with(['lines' => fn ($q) => $q->where('account_id', $bankAcc->id)])->get();

        $matched = 0;
        foreach (BankTransaction::whereNull('reconciled_at')->where('status', '!=', 'excluded')->whereNotNull('date')->get() as $txn) {
            $amount = (float) $txn->withdrawal > 0 ? (float) $txn->withdrawal : (float) $txn->deposit;
            if ($amount <= 0) continue;
            $isOut = (float) $txn->withdrawal > 0;

            foreach ($entries as $entry) {
                if ($entry->bank_reconciled_at) continue;
                $line = $entry->lines->first();
                if (!$line) continue;
                // برداشت بانک = بستانکار 1101 | واریز = بدهکار 1101
                $entryAmount = $isOut ? (float) $line->credit : (float) $line->debit;
                if ($entryAmount <= 0 || abs($entryAmount - $amount) > 0.5) continue;
                if (!$entry->date || abs(now()->parse($entry->date)->diffInDays($txn->date, false)) > 3) continue;

                $txn->update(['reconciled_at' => now(), 'reconciled_entry_id' => $entry->id]);
                $entry->update(['bank_reconciled_at' => now()]);
                $matched++;
                break;
            }
        }

        $unmatched = BankTransaction::whereNull('reconciled_at')->where('status', '!=', 'excluded')->count();
        return back()->with('ok', "تطبیق خودکار: {$matched} جفت تطبیق خورد ✓ | {$unmatched} گردش بانکی هنوز سند حسابداری ندارد (ثبت‌نشده در دفاتر — بررسی کنید).");
    }

    /** تطبیق دستی یک جفت */
    public function manualReconcile(Request $r)
    {
        $data = $r->validate(['txn_id' => 'required|exists:bank_transactions,id', 'entry_id' => 'required|exists:gl_entries,id']);
        BankTransaction::find($data['txn_id'])->update(['reconciled_at' => now(), 'reconciled_entry_id' => $data['entry_id']]);
        GlEntry::find($data['entry_id'])->update(['bank_reconciled_at' => now()]);
        return back()->with('ok', 'تطبیق دستی ثبت شد.');
    }

    public function unreconcile(BankTransaction $txn)
    {
        if ($txn->reconciled_entry_id) GlEntry::where('id', $txn->reconciled_entry_id)->update(['bank_reconciled_at' => null]);
        $txn->update(['reconciled_at' => null, 'reconciled_entry_id' => null]);
        return back()->with('ok', 'تطبیق باز شد.');
    }

    /* ═══════════ ② صورت‌های مالی: P&L + ترازنامه ═══════════ */

    public function statements(Request $r)
    {
        $year = (int) $r->input('year', Jalalian::now()->getYear());
        $monthFrom = (int) $r->input('from', 1);
        $monthTo = (int) $r->input('to', 12);

        $data = $this->accountTotals($year, $monthFrom, $monthTo);

        // P&L
        $income  = $data->where('type', 'income');
        $expense = $data->where('type', 'expense');
        $totalIncome  = (float) $income->sum('net_credit');
        $totalExpense = (float) $expense->sum('net_debit');

        // ترازنامه (تجمعی از ابتدا تا پایان دوره)
        $bs = $this->accountTotals(null, null, null, $year, $monthTo);
        $assets      = $bs->where('type', 'asset');
        $liabilities = $bs->where('type', 'liability');
        $equity      = $bs->where('type', 'equity');
        $retained    = ($bsIncome = (float) $bs->where('type', 'income')->sum('net_credit')) - ($bsExpense = (float) $bs->where('type', 'expense')->sum('net_debit'));

        return view('financepro.statements', [
            'year' => $year, 'from' => $monthFrom, 'to' => $monthTo,
            'income' => $income, 'expense' => $expense,
            'totalIncome' => $totalIncome, 'totalExpense' => $totalExpense,
            'netProfit' => $totalIncome - $totalExpense,
            'assets' => $assets, 'liabilities' => $liabilities, 'equity' => $equity,
            'totalAssets' => (float) $assets->sum('net_debit'),
            'totalLiab' => (float) $liabilities->sum('net_credit'),
            'totalEquity' => (float) $equity->sum('net_credit') + $retained,
            'retained' => $retained,
        ]);
    }

    /** جمع گردش حساب‌ها در بازه (year/monthFrom..monthTo) یا تجمعی تا (uptoYear/uptoMonth) */
    private function accountTotals(?int $year, ?int $from, ?int $to, ?int $uptoYear = null, ?int $uptoMonth = null)
    {
        return GlAccount::orderBy('code')->get()->map(function ($acc) use ($year, $from, $to, $uptoYear, $uptoMonth) {
            $q = GlLine::where('account_id', $acc->id)->whereHas('entry', function ($e) use ($year, $from, $to, $uptoYear, $uptoMonth) {
                if ($year) {
                    $e->where('jdate', '>=', sprintf('%04d/%02d', $year, $from))
                      ->where('jdate', '<=', sprintf('%04d/%02d/99', $year, $to));
                } elseif ($uptoYear) {
                    $e->where('jdate', '<=', sprintf('%04d/%02d/99', $uptoYear, $uptoMonth));
                }
            });
            $debit = (float) (clone $q)->sum('debit');
            $credit = (float) (clone $q)->sum('credit');
            return (object) [
                'code' => $acc->code, 'name' => $acc->name, 'type' => $acc->type,
                'debit' => $debit, 'credit' => $credit,
                'net_debit' => max(0, $debit - $credit), 'net_credit' => max(0, $credit - $debit),
            ];
        })->filter(fn ($a) => $a->debit > 0 || $a->credit > 0)->values();
    }

    /* ═══════════ ③ اموال و استهلاک ═══════════ */

    public function assets()
    {
        return view('financepro.assets', [
            'assets' => FixedAsset::with('machine')->orderByDesc('active')->orderBy('id')->get(),
            'runs' => DepreciationRun::orderByDesc('year')->orderByDesc('month')->take(24)->get(),
            'machines' => \App\Models\Machine::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeAsset(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:200', 'machine_id' => 'nullable|exists:machines,id',
            'cost' => 'required|numeric|min:1', 'salvage' => 'nullable|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:60',
            'purchase_jdate' => 'required|string|max:12', 'note' => 'nullable|string|max:300',
        ], [], ['name' => 'نام دارایی', 'cost' => 'بهای تحصیل', 'useful_life_years' => 'عمر مفید']);

        $j = PersianFileConverter::toJdate($data['purchase_jdate']);
        if (!$j) return back()->with('err', 'تاریخ خرید شمسی نامعتبر است.');
        preg_match('#^(\d{4})/(\d{2})/(\d{2})$#', $j, $m);
        $gd = null;
        try { $gd = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); } catch (\Throwable) {}

        FixedAsset::create($data + ['purchase_jdate' => $j, 'purchase_date' => $gd, 'salvage' => (float) ($data['salvage'] ?? 0), 'active' => true]);
        return back()->with('ok', 'دارایی ثابت ثبت شد.');
    }

    public function updateAsset(Request $r, FixedAsset $asset)
    {
        $data = $r->validate([
            'name' => 'required|string|max:200', 'cost' => 'required|numeric|min:1',
            'salvage' => 'nullable|numeric|min:0', 'useful_life_years' => 'required|integer|min:1|max:60',
            'note' => 'nullable|string|max:300',
        ]);
        $asset->update($data + ['salvage' => (float) ($data['salvage'] ?? 0), 'active' => $r->boolean('active', true)]);
        return back()->with('ok', 'دارایی ویرایش شد.');
    }

    public function destroyAsset(FixedAsset $asset)
    {
        $asset->delete();
        return back()->with('ok', 'دارایی حذف شد.');
    }

    /** اجرای استهلاک ماه: محاسبه همه دارایی‌های فعال + سند خودکار (بد 5106 / بس ذخیره استهلاک) */
    public function runDepreciation(Request $r)
    {
        $year = (int) $r->input('year', Jalalian::now()->getYear());
        $month = (int) $r->input('month', Jalalian::now()->getMonth());

        if (DepreciationRun::where('year', $year)->where('month', $month)->exists()) {
            return back()->with('err', "استهلاک {$year}/{$month} قبلاً اجرا شده است.");
        }

        $details = [];
        $total = 0;
        foreach (FixedAsset::where('active', true)->get() as $asset) {
            $dep = $asset->monthlyDepreciation();
            if ($dep <= 0) continue;
            $asset->update(['accumulated' => (float) $asset->accumulated + $dep]);
            $details[] = ['id' => $asset->id, 'name' => $asset->name, 'amount' => $dep];
            $total += $dep;
        }
        if ($total <= 0) return back()->with('err', 'هیچ دارایی فعالی با استهلاک باقیمانده نیست.');

        // سند: بد 5106 هزینه استهلاک / بس 1202 استهلاک انباشته
        $entryId = null;
        try {
            GlService::seedAccounts(null);
            GlAccount::firstOrCreate(['company_id' => null, 'code' => '1202'], ['name' => 'استهلاک انباشته دارایی‌ها', 'type' => 'asset']);
            $entry = GlService::post(sprintf('%04d/%02d/28', $year, $month), "استهلاک ماهانه {$year}/{$month} (م۱۴۹ ق.م.م)", [
                ['account_id' => GlService::acc('5106'), 'debit' => (int) $total, 'credit' => 0, 'description' => 'هزینه استهلاک ماه'],
                ['account_id' => GlService::acc('1202'), 'debit' => 0, 'credit' => (int) $total, 'description' => 'استهلاک انباشته'],
            ], 'depreciation_run', $year * 100 + $month);
            $entryId = $entry->id;
        } catch (\Throwable) {
        }

        DepreciationRun::create(['year' => $year, 'month' => $month, 'total_amount' => $total,
            'gl_entry_id' => $entryId, 'details' => json_encode($details, JSON_UNESCAPED_UNICODE)]);

        return back()->with('ok', 'استهلاک ' . count($details) . ' دارایی به مبلغ ' . number_format($total) . ' ریال ثبت شد' . ($entryId ? ' + سند حسابداری' : '') . '.');
    }

    /* ═══════════ ④ بودجه‌بندی ═══════════ */

    public function budgets(Request $r)
    {
        $year = (int) $r->input('year', Jalalian::now()->getYear());
        $budgets = Budget::where('year', $year)->orderBy('gl_code')->get()->map(function ($b) {
            $b->actual_amount = $b->actual();
            $b->variance = (float) $b->amount - $b->actual_amount;
            $b->pct = (float) $b->amount > 0 ? round($b->actual_amount / (float) $b->amount * 100) : 0;
            return $b;
        });
        return view('financepro.budgets', [
            'year' => $year, 'budgets' => $budgets,
            'accounts' => GlAccount::whereIn('type', ['expense'])->orderBy('code')->get(['code', 'name']),
            'overruns' => $budgets->filter(fn ($b) => $b->pct >= 90),
        ]);
    }

    public function storeBudget(Request $r)
    {
        $data = $r->validate([
            'year' => 'required|integer', 'month' => 'nullable|integer|min:1|max:12',
            'gl_code' => 'required|string|max:10', 'amount' => 'required|numeric|min:1',
            'note' => 'nullable|string|max:200',
        ], [], ['gl_code' => 'سرفصل', 'amount' => 'سقف بودجه']);
        Budget::updateOrCreate(
            ['year' => $data['year'], 'month' => $data['month'] ?? null, 'gl_code' => $data['gl_code']],
            ['amount' => $data['amount'], 'note' => $data['note'] ?? null]
        );
        return back()->with('ok', 'بودجه ثبت/بروزرسانی شد.');
    }

    public function destroyBudget(Budget $budget)
    {
        $budget->delete();
        return back()->with('ok', 'بودجه حذف شد.');
    }
}
