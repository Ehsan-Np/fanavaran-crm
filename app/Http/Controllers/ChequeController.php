<?php

namespace App\Http\Controllers;

use App\Models\Cheque;
use App\Models\ChequeEvent;
use App\Services\GlService;
use App\Services\PersianFileConverter;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 🧾 مدیریت چک — دریافتی/پرداختی، گردش وضعیت کامل، هشدار سررسید و برگشتی،
 * سند حسابداری خودکار (اسناد دریافتنی/پرداختنی ← بانک) و تاریخچه رخدادها.
 */
class ChequeController extends Controller
{
    public function index(Request $r)
    {
        $q = Cheque::query();
        if ($r->filled('kind')) $q->where('kind', $r->kind);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn ($w) => $w->where('cheque_no', 'like', "%$s%")->orWhere('party_name', 'like', "%$s%")
                ->orWhere('sayad_no', 'like', "%$s%")->orWhere('bank_name', 'like', "%$s%"));
        }

        return view('cheques.index', [
            'cheques' => $q->orderByRaw("CASE WHEN status IN ('portfolio','deposited') THEN 0 ELSE 1 END")->orderBy('due_date')->paginate(25)->withQueryString(),
            'dueSoon' => Cheque::dueSoon(7),
            'stats' => [
                'received_open'  => (float) Cheque::where('kind', 'received')->whereIn('status', ['portfolio', 'deposited'])->sum('amount'),
                'issued_open'    => (float) Cheque::where('kind', 'issued')->whereIn('status', ['portfolio', 'deposited'])->sum('amount'),
                'bounced'        => Cheque::where('status', 'bounced')->count(),
                'bounced_amount' => (float) Cheque::where('status', 'bounced')->sum('amount'),
            ],
            'fishermen' => \App\Models\Fisherman::orderBy('name')->get(['id', 'name']),
            'drivers'   => \App\Models\Driver::orderBy('name')->get(['id', 'name']),
            'customers' => \App\Models\Customer::orderBy('name')->get(['id', 'name']),
            'suppliers' => \App\Models\Supplier::orderBy('name')->get(['id', 'name']),
            'personnel' => \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'kind'        => 'required|in:received,issued',
            'cheque_no'   => 'required|string|max:40',
            'sayad_no'    => 'nullable|string|max:20',
            'bank_name'   => 'required|string|max:100',
            'branch'      => 'nullable|string|max:100',
            'account_no'  => 'nullable|string|max:40',
            'amount'      => 'required|numeric|min:1000',
            'issue_jdate' => 'nullable|string|max:12',
            'due_jdate'   => 'required|string|max:12',
            'party_type'  => 'nullable|in:customer,supplier,fisherman,driver,personnel,other',
            'party_id'    => 'nullable|integer',
            'party_name'  => 'required|string|max:200',
            'description' => 'nullable|string|max:500',
            'make_gl'     => 'nullable|boolean',
        ], [], ['cheque_no' => 'شماره چک', 'bank_name' => 'بانک', 'amount' => 'مبلغ', 'due_jdate' => 'سررسید', 'party_name' => 'طرف']);

        $due = PersianFileConverter::toJdate($data['due_jdate']);
        if (!$due) return back()->with('err', 'تاریخ سررسید شمسی نامعتبر است (نمونه: 1405/07/15).');
        preg_match('#^(\d{4})/(\d{2})/(\d{2})$#', $due, $m);
        $dueDate = null;
        try { $dueDate = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); } catch (\Throwable) {}

        $cheque = Cheque::create([
            'kind'        => $data['kind'],
            'cheque_no'   => PersianFileConverter::normalizeFa($data['cheque_no']),
            'sayad_no'    => PersianFileConverter::normalizeFa((string) ($data['sayad_no'] ?? '')) ?: null,
            'bank_name'   => $data['bank_name'],
            'branch'      => $data['branch'] ?? null,
            'account_no'  => $data['account_no'] ?? null,
            'amount'      => (float) $data['amount'],
            'issue_jdate' => PersianFileConverter::toJdate($data['issue_jdate'] ?? '') ,
            'due_jdate'   => $due,
            'due_date'    => $dueDate,
            'party_type'  => $data['party_type'] ?? null,
            'party_id'    => $data['party_id'] ?? null,
            'party_name'  => $data['party_name'],
            'status'      => 'portfolio',
            'description' => $data['description'] ?? null,
            'created_by'  => auth()->id(),
        ]);

        ChequeEvent::create(['cheque_id' => $cheque->id, 'from_status' => null, 'to_status' => 'portfolio',
            'jdate' => Jalalian::now()->format('Y/m/d H:i'), 'note' => 'ثبت اولیه', 'by_user' => auth()->id()]);

        // سند حسابداری ثبت اولیه: دریافتی = بدهکار اسناد دریافتنی (1102) / بستانکار طرف (1102 خودش — ساده: حساب دریافتنی)؛
        // برای شفافیت: دریافتی → بد 1105 اسناد دریافتنی / بس 1102 | پرداختی → بد 2101 / بس 2107 اسناد پرداختنی
        if ($r->boolean('make_gl')) {
            $this->postInitialGl($cheque);
        }

        return back()->with('ok', "چک {$cheque->kindLabel()} به شماره {$cheque->cheque_no} ثبت شد — سررسید {$due}.");
    }

    /** حساب‌های اسناد در کدینگ (در نبود، ساخته می‌شوند) */
    private function ensureChequeAccounts(): void
    {
        GlService::seedAccounts(null);
        foreach ([['1105', 'اسناد دریافتنی (چک)', 'asset'], ['2107', 'اسناد پرداختنی (چک)', 'liability']] as [$code, $name, $type]) {
            \App\Models\GlAccount::firstOrCreate(['company_id' => null, 'code' => $code], ['name' => $name, 'type' => $type]);
        }
    }

    private function postInitialGl(Cheque $cheque): void
    {
        try {
            $this->ensureChequeAccounts();
            $amount = (int) $cheque->amount;
            if ($cheque->kind === 'received') {
                $entry = GlService::post(Jalalian::now()->format('Y/m/d'), "دریافت چک {$cheque->cheque_no} از {$cheque->party_name}", [
                    ['account_id' => GlService::acc('1105'), 'debit' => $amount, 'credit' => 0, 'description' => 'اسناد دریافتنی'],
                    ['account_id' => GlService::acc('1102'), 'debit' => 0, 'credit' => $amount, 'description' => "کاهش طلب از {$cheque->party_name}"],
                ], 'cheque_init', $cheque->id);
            } else {
                $entry = GlService::post(Jalalian::now()->format('Y/m/d'), "صدور چک {$cheque->cheque_no} در وجه {$cheque->party_name}", [
                    ['account_id' => GlService::acc('2101'), 'debit' => $amount, 'credit' => 0, 'description' => "کاهش بدهی به {$cheque->party_name}"],
                    ['account_id' => GlService::acc('2107'), 'debit' => 0, 'credit' => $amount, 'description' => 'اسناد پرداختنی'],
                ], 'cheque_init', $cheque->id);
            }
            $cheque->update(['gl_entry_id' => $entry->id]);
        } catch (\Throwable) {
        }
    }

    /* ================= تغییر وضعیت ================= */

    public function setStatus(Request $r, Cheque $cheque)
    {
        $data = $r->validate([
            'status' => 'required|in:portfolio,deposited,cleared,bounced,spent,returned',
            'note'   => 'nullable|string|max:300',
        ], [], ['status' => 'وضعیت']);

        $from = $cheque->status;
        if ($from === $data['status']) return back()->with('err', 'وضعیت تغییری نکرد.');

        $cheque->update(['status' => $data['status']]);
        ChequeEvent::create(['cheque_id' => $cheque->id, 'from_status' => $from, 'to_status' => $data['status'],
            'jdate' => Jalalian::now()->format('Y/m/d H:i'), 'note' => $data['note'] ?? null, 'by_user' => auth()->id()]);

        // سند وصول/پاس خودکار
        if ($data['status'] === 'cleared' && !$cheque->clear_gl_entry_id) {
            try {
                $this->ensureChequeAccounts();
                $amount = (int) $cheque->amount;
                if ($cheque->kind === 'received') {
                    $entry = GlService::post(Jalalian::now()->format('Y/m/d'), "وصول چک {$cheque->cheque_no}", [
                        ['account_id' => GlService::acc('1101'), 'debit' => $amount, 'credit' => 0, 'description' => 'واریز به بانک'],
                        ['account_id' => GlService::acc('1105'), 'debit' => 0, 'credit' => $amount, 'description' => 'خروج از اسناد دریافتنی'],
                    ], 'cheque_clear', $cheque->id);
                } else {
                    $entry = GlService::post(Jalalian::now()->format('Y/m/d'), "پاس شدن چک {$cheque->cheque_no}", [
                        ['account_id' => GlService::acc('2107'), 'debit' => $amount, 'credit' => 0, 'description' => 'خروج از اسناد پرداختنی'],
                        ['account_id' => GlService::acc('1101'), 'debit' => 0, 'credit' => $amount, 'description' => 'برداشت از بانک'],
                    ], 'cheque_clear', $cheque->id);
                }
                $cheque->update(['clear_gl_entry_id' => $entry->id]);
            } catch (\Throwable) {
            }
        }

        $msg = 'وضعیت چک به «' . Cheque::STATUSES[$data['status']] . '» تغییر کرد.';
        if ($data['status'] === 'bounced') $msg .= ' ⚠ چک برگشتی — پیگیری حقوقی/تماس با طرف را فراموش نکنید.';
        return back()->with('ok', $msg);
    }

    public function update(Request $r, Cheque $cheque)
    {
        $data = $r->validate([
            'cheque_no' => 'required|string|max:40', 'sayad_no' => 'nullable|string|max:20',
            'bank_name' => 'required|string|max:100', 'amount' => 'required|numeric|min:1000',
            'due_jdate' => 'required|string|max:12', 'party_name' => 'required|string|max:200',
            'description' => 'nullable|string|max:500',
        ]);
        $due = PersianFileConverter::toJdate($data['due_jdate']);
        if (!$due) return back()->with('err', 'تاریخ سررسید نامعتبر.');
        preg_match('#^(\d{4})/(\d{2})/(\d{2})$#', $due, $m);
        $dueDate = null;
        try { $dueDate = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); } catch (\Throwable) {}
        $cheque->update($data + ['due_jdate' => $due, 'due_date' => $dueDate]);
        return back()->with('ok', 'چک ویرایش شد.');
    }

    public function destroy(Cheque $cheque)
    {
        $cheque->events()->delete();
        $cheque->delete();
        return back()->with('ok', 'چک حذف شد (سندهای حسابداری صادرشده باقی ماندند).');
    }

    /** برون‌بری CSV فارسی UTF-8 */
    public function export(Request $r)
    {
        $rows = Cheque::orderBy('due_date')->get();
        $out = PersianFileConverter::csvBom();
        $out .= "نوع,شماره چک,صیادی,بانک,مبلغ (ریال),سررسید,طرف,وضعیت,توضیح\n";
        foreach ($rows as $c) {
            $out .= implode(',', [$c->kindLabel(), $c->cheque_no, $c->sayad_no, $c->bank_name, (float) $c->amount, $c->due_jdate,
                '"' . str_replace('"', '""', $c->party_name) . '"', $c->statusLabel(), '"' . str_replace('"', '""', (string) $c->description) . '"']) . "\n";
        }
        return response($out, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="cheques.csv"']);
    }
}
