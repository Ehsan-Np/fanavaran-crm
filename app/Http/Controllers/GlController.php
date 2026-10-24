<?php

namespace App\Http\Controllers;

use App\Models\GlAccount;
use App\Models\GlEntry;
use App\Services\GlService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * حسابداری دوبل ساده (v5.13) — دفتر روزنامه، دفتر کل، تراز آزمایشی،
 * سند دستی و سندهای خودکار (حقوق ماهانه + فاکتور فروش)
 */
class GlController extends Controller
{
    public function index(Request $r)
    {
        // اطمینان از وجود کدینگ پیش‌فرض
        if (GlAccount::whereNull('company_id')->count() === 0) GlService::seedAccounts(null);

        $q = GlEntry::with(['lines.account', 'creator'])->whereNull('company_id');
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('memo', 'like', "%$s%")->orWhere('no', $s));
        }
        if ($r->filled('from')) $q->where('jdate', '>=', str_replace('-', '/', $r->from));
        if ($r->filled('to')) $q->where('jdate', '<=', str_replace('-', '/', $r->to));

        return view('gl.index', [
            'entries' => $q->orderByDesc('no')->paginate(20)->withQueryString(),
            'accounts' => GlAccount::whereNull('company_id')->where('active', 1)->orderBy('code')->get(),
            'nextNo' => GlService::nextNo(null),
            'stats' => [
                'entries' => GlEntry::whereNull('company_id')->count(),
                'this_month' => GlEntry::whereNull('company_id')->where('jdate', 'like', Jalalian::now()->format('Y/m') . '%')->count(),
            ],
        ]);
    }

    /** ثبت سند دستی */
    public function store(Request $r)
    {
        $r->validate([
            'jdate' => 'required|string|max:12',
            'memo' => 'required|string|max:300',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:gl_accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
        ], [], ['memo' => 'شرح سند', 'lines' => 'آرتیکل‌ها']);

        try {
            $entry = GlService::post($r->jdate, $r->memo, $r->lines, null, null, null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('err', $e->getMessage())->withInput();
        }
        return back()->with('ok', "سند شماره {$entry->no} ثبت شد (تراز ✓).");
    }

    /** سند خودکار حقوق ماه */
    public function postPayroll(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $entry = GlService::postPayrollMonth((int) $r->year, (int) $r->month, null);
        if (!$entry) return back()->with('err', 'برای این ماه فیش نهایی‌شده وجود ندارد.');
        return back()->with('ok', "سند حقوق با شماره {$entry->no} صادر شد (اگر قبلاً صادر شده بود، همان برگشت — ضدتکرار).");
    }

    /** 🧮 (v5.54) سند تعهدی ماهانه ذخیره عیدی و سنوات — ۱/۱۲ */
    public function postAccrual(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $entry = GlService::postAccrualMonth((int) $r->year, (int) $r->month, null);
        if (!$entry) return back()->with('err', 'برای این ماه فیش نهایی‌شده‌ای وجود ندارد یا حساب‌های پایه ناقص‌اند.');
        return back()->with('ok', "سند تعهدی ذخیره عیدی و سنوات با شماره {$entry->no} صادر شد (ضدتکرار: صدور دوباره همان سند را برمی‌گرداند).");
    }

    /** سند خودکار همه فاکتورهای یک ماه */
    public function postInvoices(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $prefix = sprintf('%d/%02d', $r->year, $r->month);
        $invoices = \App\Models\Invoice::where('jdate', 'like', $prefix . '%')->where('status', '!=', 'void')->get();
        if ($invoices->isEmpty()) return back()->with('err', 'فاکتوری در این ماه نیست.');
        $n = 0;
        foreach ($invoices as $inv) { GlService::postInvoice($inv, null); $n++; }
        return back()->with('ok', "سند {$n} فاکتور صادر/تاییدشده (تکراری‌ها خودکار رد شدند).");
    }

    /** حذف سند (فقط دستی — سند خودکار با منبع محافظت می‌شود مگر تایید صریح) */
    public function destroy(Request $r, GlEntry $entry)
    {
        \App\Services\AuditLogger::deleted($entry);
        $entry->delete();
        return back()->with('ok', "سند {$entry->no} حذف شد.");
    }

    /** تراز آزمایشی */
    public function trial(Request $r)
    {
        $rows = GlService::trialBalance(null,
            $r->filled('from') ? str_replace('-', '/', $r->from) : null,
            $r->filled('to') ? str_replace('-', '/', $r->to) : null);
        return view('gl.trial', ['rows' => $rows, 'from' => $r->from, 'to' => $r->to]);
    }

    /** 📈 (v5.49) صورت سود و زیان ساده — پیش‌فرض: سال شمسی جاری */
    public function profitLoss(Request $r)
    {
        $jy = \Morilog\Jalali\Jalalian::now()->getYear();
        $from = $r->filled('from') ? str_replace('-', '/', $r->from) : "{$jy}/01/01";
        $to = $r->filled('to') ? str_replace('-', '/', $r->to) : "{$jy}/12/29";
        return view('gl.profit-loss', ['pl' => GlService::profitLoss(null, $from, $to), 'from' => $from, 'to' => $to]);
    }

    /** دفتر کل یک حساب */
    public function ledger(Request $r, GlAccount $account)
    {
        $lines = \App\Models\GlLine::with('entry')
            ->where('account_id', $account->id)
            ->whereHas('entry', function ($q) use ($r) {
                if ($r->filled('from')) $q->where('jdate', '>=', str_replace('-', '/', $r->from));
                if ($r->filled('to')) $q->where('jdate', '<=', str_replace('-', '/', $r->to));
            })
            ->get()->sortBy(fn ($l) => [$l->entry->jdate, $l->entry->no])->values();

        $running = 0;
        $rows = $lines->map(function ($l) use (&$running) {
            $running += (int) $l->debit - (int) $l->credit;
            return ['line' => $l, 'balance' => $running];
        });

        return view('gl.ledger', ['account' => $account, 'rows' => $rows, 'from' => $r->from, 'to' => $r->to]);
    }

    /** خروجی اکسل دفتر روزنامه (اسناد مثبته برای تحریر دفاتر قانونی) */
    public function exportJournal(Request $r)
    {
        $entries = GlEntry::with('lines.account')->whereNull('company_id')->orderBy('no')->get();
        if ($entries->isEmpty()) return back()->with('err', 'سندی ثبت نشده است.');

        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setRightToLeft(true);
        $sh->setTitle('دفتر روزنامه');
        $sh->fromArray(['شماره سند', 'تاریخ', 'کد حساب', 'نام حساب', 'شرح', 'بدهکار (ریال)', 'بستانکار (ریال)'], null, 'A1');
        $sh->getStyle('A1:G1')->getFont()->setBold(true);
        $row = 2;
        foreach ($entries as $e) {
            foreach ($e->lines as $l) {
                $sh->fromArray([$e->no, $e->jdate, $l->account->code ?? '', $l->account->name ?? '',
                    $l->description ?: $e->memo, (int) $l->debit, (int) $l->credit], null, 'A' . $row);
                $row++;
            }
        }
        foreach (range('A', 'G') as $c) $sh->getColumnDimension($c)->setAutoSize(true);
        $path = storage_path('app/gl-journal.xlsx');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($path);
        return response()->download($path, 'دفتر-روزنامه-' . Jalalian::now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
    }
}
