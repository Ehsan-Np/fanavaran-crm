<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankStatement;
use App\Models\BankTransaction;
use App\Models\BankTxnTopic;
use App\Models\Driver;
use App\Models\DriverPayment;
use App\Models\Fisherman;
use App\Models\FishermanPayment;
use App\Models\Personnel;
use App\Models\PettyCashFund;
use App\Services\BankStatementImportService;
use App\Services\GlService;
use App\Services\PersianFileConverter;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 🏦 مالی بانکی یکپارچه —
 * درون‌ریزی صورتحساب بانک (CSV/XLS/XLSX/PDF فارسی UTF-8 تضمینی)،
 * تطبیق شماره حساب با اشخاص، طبقه‌بندی گردش‌ها به موضوعات،
 * اتصال هر گردش به صیاد/راننده/پرسنل/تنخواه‌دار/خرید،
 * حذف گروهی اقلام غیرمرتبط با شرکت، و صدور خودکار سند حسابداری دوبل.
 */
class BankFinanceController extends Controller
{
    /* ================= فهرست صورتحساب‌ها + آپلود ================= */

    public function index(Request $r)
    {
        BankTxnTopic::seedDefaults();
        return view('bankfinance.index', [
            // (v5.36) ضد پراکندگی: صورتحساب‌های تنخواه (fund_id) فقط در بخش «تنخواه‌گردان» مدیریت می‌شوند
            // (v5.39) صفحه‌بندی انتخابی ۵۰/۱۰۰/۲۵۰/۵۰۰/۱۰۰۰ — پیش‌فرض ۱۰۰
            'statements' => BankStatement::with('importer')->withCount('transactions')
                ->whereNull('fund_id')->orderByDesc('id')->paginate(PettyCashController::perPage($r))->withQueryString(),
            'pettyStatementsCount' => BankStatement::whereNotNull('fund_id')->count(),
            'perPageOptions' => PettyCashController::PER_PAGE_OPTIONS,
        ]);
    }

    /** درون‌ریزی فایل صورتحساب — هر ۴ فرمت؛ همیشه از موتور تبدیل فارسی UTF-8 عبور می‌کند */
    public function import(Request $r)
    {
        $r->validate([
            'file' => 'required|file|max:20480|mimes:csv,txt,xls,xlsx,pdf',
        ], [], ['file' => 'فایل صورتحساب']);

        $file = $r->file('file');
        try {
            $statement = BankStatementImportService::import(
                $file->getRealPath(),
                $file->getClientOriginalExtension(),
                $file->getClientOriginalName(),
                auth()->id()
            );
        } catch (\Throwable $e) {
            return back()->with('err', 'درون‌ریزی ناموفق: ' . $e->getMessage());
        }

        $ownerMsg = $statement->matchedOwnerName()
            ? ' — تطبیق خودکار حساب: ' . $statement->matchedOwnerName()
            : ' — شماره حساب با هیچ شخصی تطبیق نخورد (در «حساب‌های بانکی» ثبت کنید).';

        return redirect()->route('bankfinance.show', $statement)
            ->with('ok', "صورتحساب «{$statement->holder_name}» با {$statement->rows_count} گردش درون‌ریزی شد{$ownerMsg}");
    }

    /* ================= مشاهده و مدیریت گردش‌های یک صورتحساب ================= */

    public function show(Request $r, BankStatement $statement)
    {
        $q = $statement->transactions()->with('topic');
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('kind')) $r->kind === 'deposit' ? $q->where('deposit', '>', 0) : $q->where('withdrawal', '>', 0);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn ($w) => $w->where('description', 'like', "%$s%")->orWhere('doc_no', 'like', "%$s%")->orWhere('jdate', 'like', "%$s%"));
        }

        return view('bankfinance.show', [
            'statement' => $statement,
            'txns'      => $q->orderBy('row_no')->paginate(PettyCashController::perPage($r))->withQueryString(), // (v5.39)
            'perPageOptions' => PettyCashController::PER_PAGE_OPTIONS,
            'topics'    => BankTxnTopic::where('active', true)->orderBy('sort')->get(),
            'fishermen' => Fisherman::orderBy('name')->get(['id', 'name', 'code']),
            'drivers'   => Driver::orderBy('name')->get(['id', 'name']),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
            'funds'     => PettyCashFund::with('holder')->get(),
            'stats'     => [
                'total'    => $statement->transactions()->count(),
                'pending'  => $statement->transactions()->where('status', 'pending')->count(),
                'linked'   => $statement->transactions()->where('status', 'linked')->count(),
                'excluded' => $statement->transactions()->where('status', 'excluded')->count(),
                'deposit'  => (float) $statement->transactions()->sum('deposit'),
                'withdraw' => (float) $statement->transactions()->sum('withdrawal'),
            ],
        ]);
    }

    /** حذف کل صورتحساب (فقط مدیر مالی) */
    public function destroy(BankStatement $statement)
    {
        // سندهای حسابداری صادرشده دست نمی‌خورند؛ فقط داده خام حذف می‌شود
        $statement->transactions()->delete();
        $statement->delete();
        return redirect()->route('bankfinance.index')->with('ok', 'صورتحساب و گردش‌های آن حذف شد (سندهای حسابداری صادرشده باقی ماندند).');
    }

    /* ================= عملیات روی یک گردش ================= */

    /** ویرایش گردش: یادداشت/توضیحات */
    public function updateTxn(Request $r, BankTransaction $txn)
    {
        $data = $r->validate(['note' => 'nullable|string|max:300', 'description' => 'nullable|string|max:500']);
        $txn->update($data);
        return back()->with('ok', 'گردش ویرایش شد.');
    }

    /** حذف یک گردش */
    public function destroyTxn(BankTransaction $txn)
    {
        $txn->delete();
        return back()->with('ok', 'گردش حذف شد.');
    }

    /**
     * اتصال گردش به طرف + موضوع — قلب سیستم:
     * صیاد → واریزی صیاد خودکار | راننده → واریزی راننده | پرسنل → (وام/مساعده از دفتر بدهی جدا ثبت می‌شود)
     * تنخواه‌دار → شارژ تنخواه خودکار | + سند حسابداری دوبل (در صورت انتخاب)
     */
    public function linkTxn(Request $r, BankTransaction $txn)
    {
        $data = $r->validate([
            'link_type' => 'required|in:fisherman,driver,personnel,pettycash,purchase,other',
            'link_id'   => 'nullable|integer',
            'topic_id'  => 'nullable|exists:bank_txn_topics,id',
            'make_gl'   => 'nullable|boolean',
        ], [], ['link_type' => 'نوع طرف', 'topic_id' => 'موضوع']);

        // برای طرف‌های شخصی، شناسه الزامی است
        if (in_array($data['link_type'], ['fisherman', 'driver', 'personnel', 'pettycash']) && empty($data['link_id'])) {
            return back()->with('err', 'برای این نوع اتصال، انتخاب شخص الزامی است.');
        }

        $txn->update([
            'link_type' => $data['link_type'],
            'link_id'   => $data['link_id'] ?? null,
            'topic_id'  => $data['topic_id'] ?? null,
            'status'    => 'linked',
        ]);

        $made = [];

        /* ── برداشت از حساب شرکت به نفع طرف = پرداختی به او ── */
        $amount = (float) $txn->withdrawal > 0 ? (float) $txn->withdrawal : (float) $txn->deposit;

        if ((float) $txn->withdrawal > 0 && $amount > 0) {
            // صیاد: واریزی صیاد (تسویه خودکار بارها با همین رکورد انجام می‌شود — FIFO در صورتحساب)
            if ($data['link_type'] === 'fisherman' && !$txn->fisherman_payment_id) {
                $pay = FishermanPayment::create([
                    'fisherman_id'  => $data['link_id'],
                    'amount'        => $amount,
                    'date'          => $txn->date ?: now()->toDateString(),
                    'jdate'         => $txn->jdate,
                    'bank_name'     => $txn->statement->bank_name,
                    'reference_no'  => $txn->doc_no,
                    'source'        => 'manual',
                    'notes'         => 'درون‌ریزی بانکی: ' . mb_substr((string) $txn->description, 0, 200),
                    'registered_by' => auth()->id(),
                ]);
                $txn->update(['fisherman_payment_id' => $pay->id]);
                $made[] = 'واریزی صیاد';
            }
            // راننده: واریزی راننده
            if ($data['link_type'] === 'driver' && !$txn->driver_payment_id) {
                $pay = DriverPayment::create([
                    'driver_id'     => $data['link_id'],
                    'amount'        => $amount,
                    'date'          => $txn->date ?: now()->toDateString(),
                    'jdate'         => $txn->jdate,
                    'bank_name'     => $txn->statement->bank_name,
                    'reference_no'  => $txn->doc_no,
                    'source'        => 'bank_import',
                    'notes'         => 'درون‌ریزی بانکی: ' . mb_substr((string) $txn->description, 0, 200),
                    'registered_by' => auth()->id(),
                ]);
                $txn->update(['driver_payment_id' => $pay->id]);
                $made[] = 'واریزی راننده';
            }
            // تنخواه‌دار: شارژ تنخواه خودکار
            if ($data['link_type'] === 'pettycash') {
                $fund = PettyCashFund::find($data['link_id']);
                if ($fund) {
                    $fund->charges()->create([
                        'amount'            => $amount,
                        'date'              => $txn->date ?: now()->toDateString(),
                        'jdate'             => $txn->jdate,
                        'payment_reference' => $txn->doc_no,
                        'charged_by'        => auth()->user()?->personnel_id,
                        'notes'             => 'شارژ از درون‌ریزی بانکی',
                    ]);
                    $fund->recalcBalance();
                    $made[] = 'شارژ تنخواه';
                }
            }
        }

        /* ── سند حسابداری دوبل ── */
        if ($r->boolean('make_gl') && !$txn->gl_entry_id) {
            $entry = $this->postGl($txn);
            if ($entry) {
                $txn->update(['gl_entry_id' => $entry->id]);
                $made[] = "سند حسابداری {$entry->no}";
            }
        }

        return back()->with('ok', '✓ گردش متصل شد' . ($made ? ' + ' . implode(' + ', $made) : '') . '.');
    }

    /** سند دوبل گردش: برداشت = بدهکار حساب موضوع / بستانکار بانک؛ واریز = برعکس */
    private function postGl(BankTransaction $txn): ?\App\Models\GlEntry
    {
        $code = $txn->topic?->gl_code ?: '5105';
        $bankCode = '1101';
        $amount = (int) ((float) $txn->withdrawal > 0 ? $txn->withdrawal : $txn->deposit);
        if ($amount <= 0) return null;

        $who = $txn->linkedName();
        $memo = ($txn->topic?->name ?: 'گردش بانکی') . ($who ? " — {$who}" : '') . " | سند بانک {$txn->doc_no} ({$txn->jdate})";

        // حل کد معین → شناسه حساب (کدینگ در صورت نبود، seed می‌شود)
        GlService::seedAccounts(null);
        $accId = GlService::acc($code) ?: GlService::acc('5105');
        $bankId = GlService::acc($bankCode);
        if (!$accId || !$bankId) return null;

        try {
            if ((float) $txn->withdrawal > 0) {
                return GlService::post($txn->jdate, $memo, [
                    ['account_id' => $accId, 'debit' => $amount, 'credit' => 0, 'description' => $memo],
                    ['account_id' => $bankId, 'debit' => 0, 'credit' => $amount, 'description' => 'پرداخت از بانک'],
                ], 'bank_txn', $txn->id);
            }
            return GlService::post($txn->jdate, $memo, [
                ['account_id' => $bankId, 'debit' => $amount, 'credit' => 0, 'description' => 'واریز به بانک'],
                ['account_id' => $accId, 'debit' => 0, 'credit' => $amount, 'description' => $memo],
            ], 'bank_txn', $txn->id);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** علامت‌گذاری یک گردش به‌عنوان «غیرمرتبط با شرکت» */
    public function excludeTxn(BankTransaction $txn)
    {
        $txn->update(['status' => $txn->status === 'excluded' ? 'pending' : 'excluded']);
        return back()->with('ok', $txn->status === 'excluded' ? 'گردش «غیرمرتبط با شرکت» علامت خورد.' : 'گردش به حالت بررسی برگشت.');
    }

    /** 🧹 حذف گروهی همه گردش‌های «غیرمرتبط با شرکت» — با یک دکمه */
    public function purgeExcluded(BankStatement $statement)
    {
        $n = $statement->transactions()->where('status', 'excluded')->delete();
        return back()->with('ok', "🧹 {$n} گردش غیرمرتبط با شرکت حذف شد — فقط اقلام شرکت باقی ماندند.");
    }

    /* ================= موضوعات (قابل ایجاد/ویرایش کاربر) ================= */

    public function topics()
    {
        BankTxnTopic::seedDefaults();
        return view('bankfinance.topics', [
            'topics'   => BankTxnTopic::orderBy('sort')->orderBy('name')->get(),
            'accounts' => \App\Models\GlAccount::orderBy('code')->get(['code', 'name']),
        ]);
    }

    public function storeTopic(Request $r)
    {
        $data = $r->validate([
            'name'      => 'required|string|max:150',
            'link_type' => 'nullable|in:fisherman,driver,personnel,pettycash,purchase',
            'gl_code'   => 'nullable|string|max:10',
        ], [], ['name' => 'نام موضوع']);
        BankTxnTopic::create($data + ['active' => true, 'sort' => (int) BankTxnTopic::max('sort') + 1]);
        return back()->with('ok', 'موضوع جدید ثبت شد.');
    }

    public function updateTopic(Request $r, BankTxnTopic $topic)
    {
        $data = $r->validate([
            'name'      => 'required|string|max:150',
            'link_type' => 'nullable|in:fisherman,driver,personnel,pettycash,purchase',
            'gl_code'   => 'nullable|string|max:10',
        ]);
        $topic->update($data + ['active' => $r->boolean('active', true)]);
        return back()->with('ok', 'موضوع ویرایش شد.');
    }

    public function destroyTopic(BankTxnTopic $topic)
    {
        if (BankTransaction::where('topic_id', $topic->id)->exists()) {
            $topic->update(['active' => false]);
            return back()->with('ok', 'موضوع در گردش‌ها استفاده شده — به‌جای حذف، غیرفعال شد.');
        }
        $topic->delete();
        return back()->with('ok', 'موضوع حذف شد.');
    }

    /* ================= دفتر حساب‌های بانکی اشخاص ================= */

    public function accounts(Request $r)
    {
        $q = BankAccount::query();
        if ($r->filled('owner_type')) $q->where('owner_type', $r->owner_type);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn ($w) => $w->where('account_no', 'like', "%$s%")->orWhere('iban', 'like', "%$s%")
                ->orWhere('card_no', 'like', "%$s%")->orWhere('bank_name', 'like', "%$s%")->orWhere('title', 'like', "%$s%"));
        }
        return view('bankfinance.accounts', [
            'accounts'  => $q->orderByDesc('id')->paginate(PettyCashController::perPage($r))->withQueryString(), // (v5.39)
            'perPageOptions' => PettyCashController::PER_PAGE_OPTIONS,
            'fishermen' => Fisherman::orderBy('name')->get(['id', 'name', 'code']),
            'drivers'   => Driver::orderBy('name')->get(['id', 'name']),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
            'customers' => \App\Models\Customer::orderBy('name')->get(['id', 'name']),
            'suppliers' => \App\Models\Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeAccount(Request $r)
    {
        $data = $r->validate([
            'owner_type' => 'required|in:personnel,fisherman,driver,customer,supplier,company',
            'owner_id'   => 'required|integer',
            'bank_name'  => 'required|string|max:100',
            'account_no' => 'nullable|string|max:40',
            'iban'       => 'nullable|string|max:34',
            'card_no'    => 'nullable|string|max:20',
            'title'      => 'nullable|string|max:150',
        ], [], ['owner_type' => 'نوع مالک', 'owner_id' => 'شخص', 'bank_name' => 'نام بانک']);

        if (!$data['account_no'] && !$data['iban'] && !$data['card_no']) {
            return back()->with('err', 'حداقل یکی از شماره حساب / شبا / کارت را وارد کنید.');
        }

        $data = array_map(fn ($v) => is_string($v) ? PersianFileConverter::normalizeFa($v) : $v, $data);

        if ($r->boolean('is_default')) {
            BankAccount::where('owner_type', $data['owner_type'])->where('owner_id', $data['owner_id'])->update(['is_default' => false]);
        }
        BankAccount::create($data + ['is_default' => $r->boolean('is_default'), 'active' => true]);
        return back()->with('ok', 'حساب بانکی ثبت شد.');
    }

    public function updateAccount(Request $r, BankAccount $account)
    {
        $data = $r->validate([
            'bank_name'  => 'required|string|max:100',
            'account_no' => 'nullable|string|max:40',
            'iban'       => 'nullable|string|max:34',
            'card_no'    => 'nullable|string|max:20',
            'title'      => 'nullable|string|max:150',
        ]);
        $data = array_map(fn ($v) => is_string($v) ? PersianFileConverter::normalizeFa($v) : $v, $data);
        if ($r->boolean('is_default')) {
            BankAccount::where('owner_type', $account->owner_type)->where('owner_id', $account->owner_id)
                ->where('id', '!=', $account->id)->update(['is_default' => false]);
        }
        $account->update($data + ['is_default' => $r->boolean('is_default'), 'active' => $r->boolean('active', true)]);
        return back()->with('ok', 'حساب بانکی ویرایش شد.');
    }

    public function destroyAccount(BankAccount $account)
    {
        $account->delete();
        return back()->with('ok', 'حساب بانکی حذف شد.');
    }

    /* ================= برون‌بری گردش‌ها (UTF-8 + BOM تضمینی) ================= */

    public function exportTxns(BankStatement $statement)
    {
        $rows = $statement->transactions()->with('topic')->orderBy('row_no')->get();
        $out = PersianFileConverter::csvBom();
        $out .= "ردیف,تاریخ,زمان,واریز (ریال),برداشت (ریال),شماره سند,توضیحات,وضعیت,نوع طرف,طرف,موضوع\n";
        foreach ($rows as $t) {
            $out .= implode(',', [
                $t->row_no, $t->jdate, $t->time,
                (float) $t->deposit, (float) $t->withdrawal, $t->doc_no,
                '"' . str_replace('"', '""', (string) $t->description) . '"',
                $t->statusLabel(), $t->linkTypeLabel() ?: '', $t->linkedName() ?: '', $t->topic->name ?? '',
            ]) . "\n";
        }
        return response($out, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bank-txns-' . $statement->id . '.csv"',
        ]);
    }
}
