<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\Personnel;
use App\Models\PettyCashCharge;
use App\Models\PettyCashExpense;
use App\Models\PettyCashFund;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * تنخواه‌گردان — دو نما:
 *  - تنخواه‌دار: ثبت هزینه با فاکتور، مشاهده مانده و وضعیت بررسی هر هزینه
 *  - مدیر حسابداری: مشاهده کامل همه تنخواه‌ها، شارژ، بررسی (تایید/رد) هزینه‌ها با دلیل
 */
class PettyCashController extends Controller
{
    public function index(Request $r)
    {
        $user = $r->user();
        $isFinance = $user && ($user->hasPermission('finance.*') || $user->hasPermission('pettycash.manage'));
        $myPersonnelId = $user?->personnel_id;

        $fundsQ = PettyCashFund::with('holder')->withCount('expenses');
        // تنخواه‌دار فقط تنخواه‌های خودش را می‌بیند؛ حسابداری همه را
        if (!$isFinance && $myPersonnelId) {
            $fundsQ->where('holder_id', $myPersonnelId);
        }

        return view('pettycash.index', [
            'funds' => $fundsQ->get(),
            'isFinance' => $isFinance,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'pendingCount' => PettyCashExpense::where('review_status', 'pending')->count(),
            'stats' => [
                'total_balance' => PettyCashFund::where('status', 'active')->sum('balance'),
                'month_expenses' => PettyCashExpense::where('review_status', '!=', 'rejected')
                    ->where('date', '>=', now()->startOfMonth())->sum('amount'),
                'pending_amount' => PettyCashExpense::where('review_status', 'pending')->sum('amount'),
            ],
        ]);
    }

    /** ایجاد تنخواه (حسابداری/مدیر) */
    public function storeFund(Request $r)
    {
        $r->validate([
            'name' => 'required|string|max:150',
            'holder_id' => 'required|exists:personnel,id',
            'ceiling' => 'required|numeric|min:0',
        ]);
        PettyCashFund::create($r->only(['name', 'holder_id', 'ceiling', 'notes']));
        return back()->with('ok', 'تنخواه ایجاد شد — حالا از بخش شارژ، موجودی اولیه را واریز کنید.');
    }

    public function show(Request $r, PettyCashFund $fund)
    {
        $user = $r->user();
        $isFinance = $user && ($user->hasPermission('finance.*') || $user->hasPermission('pettycash.manage'));
        $isHolder = $user && $user->personnel_id === $fund->holder_id;
        abort_unless($isFinance || $isHolder, 403, 'شما به این تنخواه دسترسی ندارید.');

        $fund->load(['holder', 'charges.chargedBy', 'expenses.machine', 'expenses.reviewer']);
        \App\Models\BankTxnTopic::seedDefaults();
        return view('pettycash.show', [
            'fund' => $fund,
            'isFinance' => $isFinance,
            'isHolder' => $isHolder,
            'machines' => Machine::orderBy('name')->get(['id', 'name']),
            'accountants' => Personnel::whereHas('department', fn($q) => $q->where('name', 'like', '%حسابدار%'))->get(),
            'categories' => PettyCashExpense::categories(),
            'topics' => \App\Models\BankTxnTopic::where('active', true)->orderBy('sort')->get(),
            'fishermen' => \App\Models\Fisherman::orderBy('name')->get(['id', 'name', 'code']),
            'drivers' => \App\Models\Driver::orderBy('name')->get(['id', 'name']),
            'allPersonnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
        ]);
    }

    /** شارژ تنخواه توسط حسابداری */
    public function charge(Request $r, PettyCashFund $fund)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        $r->validate([
            'amount' => 'required|numeric|min:1000',
            'charged_by' => 'required|exists:personnel,id',
            'receipt' => 'nullable|image|max:6144',
        ]);
        $data = [
            'amount' => (float)$r->amount,
            'date' => now(), 'jdate' => Jalalian::now()->format('Y/m/d'),
            'payment_reference' => $r->payment_reference,
            'charged_by' => $r->charged_by,
            'notes' => $r->notes,
        ];
        if ($r->hasFile('receipt')) $data['receipt_path'] = $r->file('receipt')->store('pettycash', 'public');
        $fund->charges()->create($data);
        $fund->recalcBalance();

        // اطلاع به تنخواه‌دار
        NotificationService::send(['kavenegar'],
            "تنخواه‌دار گرامی {$fund->holder->full_name}\nتنخواه «{$fund->name}» به مبلغ " . number_format((float)$r->amount) . " ریال شارژ شد.\nمانده جدید: " . number_format((float)$fund->fresh()->balance) . " ریال\nشرکت فن آوران دریا",
            NotificationService::recipientFromPersonnel($fund->holder));

        return back()->with('ok', 'شارژ ثبت و به تنخواه‌دار اطلاع‌رسانی شد.');
    }

    /** ثبت هزینه توسط تنخواه‌دار */
    public function storeExpense(Request $r, PettyCashFund $fund)
    {
        $user = $r->user();
        abort_unless(
            ($user && $user->personnel_id === $fund->holder_id) || $user?->hasPermission('pettycash.manage') || $user?->hasPermission('finance.*'),
            403, 'فقط تنخواه‌دار این تنخواه می‌تواند هزینه ثبت کند.'
        );
        $r->validate([
            'title' => 'required|string|max:200',
            'amount' => 'required|numeric|min:1000',
            'jdate' => 'required',
            'category' => 'nullable|string|max:60',
            'receipt' => 'nullable|image|max:6144',
            'link_type' => 'nullable|in:fisherman,driver,personnel,purchase',
            'link_id' => 'nullable|integer',
            'topic_id' => 'nullable|exists:bank_txn_topics,id',
        ]);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        if ((float)$r->amount > (float)$fund->balance) {
            return back()->withErrors(['amount' => 'مبلغ هزینه از مانده تنخواه (' . number_format((float)$fund->balance) . ' ریال) بیشتر است!']);
        }
        $data = [
            'title' => $r->title, 'category' => $r->category,
            'amount' => (float)$r->amount,
            'date' => (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(),
            'jdate' => $j,
            'vendor' => $r->vendor, 'invoice_no' => $r->invoice_no,
            'machine_id' => $r->machine_id ?: null,
            'description' => $r->description,
            'review_status' => 'pending',
        ];
        if ($r->hasFile('receipt')) $data['receipt_path'] = $r->file('receipt')->store('pettycash', 'public');

        // 🔗 اتصال هزینه تنخواه به طرف (صیاد/راننده/پرسنل/خرید) + موضوع
        $data['link_type'] = $r->link_type ?: null;
        $data['link_id'] = $r->link_type ? ($r->link_id ?: null) : null;
        $data['topic_id'] = $r->topic_id ?: null;

        $expense = $fund->expenses()->create($data);
        $fund->recalcBalance();

        // پرداختی تنخواه به صیاد/راننده = واریزی خودکار در پرونده مالی او (نمایان در صورتحساب)
        $extra = '';
        if ($data['link_type'] === 'fisherman' && $data['link_id']) {
            \App\Models\FishermanPayment::create([
                'fisherman_id' => $data['link_id'], 'amount' => $data['amount'],
                'date' => $data['date'], 'jdate' => $data['jdate'],
                'bank_name' => 'تنخواه: ' . ($fund->title ?: ($fund->holder->full_name ?? '')),
                'reference_no' => 'PCE-' . $expense->id, 'source' => 'manual',
                'notes' => 'پرداخت از تنخواه — ' . $r->title, 'registered_by' => auth()->id(),
            ]);
            $extra = ' + ثبت در پرونده مالی صیاد';
        } elseif ($data['link_type'] === 'driver' && $data['link_id']) {
            \App\Models\DriverPayment::create([
                'driver_id' => $data['link_id'], 'amount' => $data['amount'],
                'date' => $data['date'], 'jdate' => $data['jdate'],
                'bank_name' => 'تنخواه: ' . ($fund->title ?: ($fund->holder->full_name ?? '')),
                'reference_no' => 'PCE-' . $expense->id, 'source' => 'manual',
                'notes' => 'پرداخت از تنخواه — ' . $r->title, 'registered_by' => auth()->id(),
            ]);
            $extra = ' + ثبت در پرونده مالی راننده';
        }

        \App\Services\AuditLogger::created($expense);
        return back()->with('ok', 'هزینه ثبت شد و در صف بررسی مدیر حسابداری قرار گرفت' . $extra . '.');
    }

    /** بررسی هزینه توسط مدیر حسابداری: تایید یا رد با دلیل */
    public function reviewExpense(Request $r, PettyCashExpense $expense)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        $r->validate([
            'action' => 'required|in:approved,rejected',
            'reviewer_id' => 'required|exists:personnel,id',
            'review_note' => 'required_if:action,rejected|nullable|string|max:500',
        ], ['review_note.required_if' => 'برای رد هزینه، نوشتن دلیل الزامی است.']);

        $original = $expense->getOriginal();
        $expense->update([
            'review_status' => $r->action,
            'reviewed_by' => $r->reviewer_id,
            'reviewed_at' => now(),
            'review_note' => $r->review_note,
        ]);
        \App\Services\AuditLogger::updated($expense, $original);
        $expense->fund->recalcBalance();

        // اطلاع به تنخواه‌دار
        $holder = $expense->fund->holder;
        $msg = $r->action === 'approved'
            ? "هزینه «{$expense->title}» به مبلغ " . number_format((float)$expense->amount) . " ریال توسط حسابداری تایید شد ✓"
            : "هزینه «{$expense->title}» رد شد.\nدلیل: {$r->review_note}\nمبلغ به مانده تنخواه شما برگشت.";
        NotificationService::send(['kavenegar'], "تنخواه‌دار گرامی {$holder->full_name}\n{$msg}\nشرکت فن آوران دریا",
            NotificationService::recipientFromPersonnel($holder));

        return back()->with('ok', $r->action === 'approved' ? 'هزینه تایید شد.' : 'هزینه رد شد و به تنخواه‌دار اطلاع داده شد.');
    }

    public function destroyExpense(Request $r, PettyCashExpense $expense)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        $fund = $expense->fund;
        \App\Services\AuditLogger::deleted($expense);
        $expense->delete();
        $fund->recalcBalance();
        return back()->with('ok', 'هزینه حذف و مانده اصلاح شد.');
    }

    /** ویرایش هزینه (تنخواه‌دار تا قبل از تایید / حسابداری همیشه) + ثبت تاریخچه کامل تغییرات */
    public function updateExpense(Request $r, PettyCashExpense $expense)
    {
        $user = $r->user();
        $isFinance = $user?->hasPermission('finance.*') || $user?->hasPermission('pettycash.manage');
        $isHolder = $user && $user->personnel_id === $expense->fund->holder_id;
        abort_unless($isFinance || ($isHolder && $expense->review_status === 'pending'), 403,
            'فقط حسابداری (همیشه) یا تنخواه‌دار (تا قبل از بررسی) می‌تواند هزینه را ویرایش کند.');

        $r->validate([
            'title' => 'required|string|max:200',
            'amount' => 'required|numeric|min:1000',
            'jdate' => 'required',
            'category' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:1000',
            'receipt' => 'nullable|image|max:6144',
        ]);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\\d{4})/(\\d{1,2})/(\\d{1,2})#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }

        $original = $expense->getOriginal();
        $data = [
            'title' => $r->title, 'category' => $r->category,
            'amount' => (float) $r->amount,
            'date' => (new Jalalian((int) $m[1], (int) $m[2], (int) $m[3]))->toCarbon(),
            'jdate' => $j,
            'vendor' => $r->vendor, 'invoice_no' => $r->invoice_no,
            'description' => $r->description,
        ];
        if ($r->hasFile('receipt')) $data['receipt_path'] = $r->file('receipt')->store('pettycash', 'public');
        // ویرایش پس از تایید توسط حسابداری → برگشت به صف بررسی (شفافیت مالی)
        if ($expense->review_status !== 'pending') $data['review_status'] = 'pending';

        $expense->update($data);
        \App\Services\AuditLogger::updated($expense, $original);
        $expense->fund->recalcBalance();

        return back()->with('ok', 'هزینه ویرایش شد — تغییرات در «🕐 تاریخچه» ثبت گردید'
            . ($original['review_status'] !== 'pending' && $expense->review_status === 'pending' ? ' و برای بررسی مجدد به صف حسابداری برگشت.' : '.'));
    }

    /* ═══ چاپ صورت وضعیت تنخواه (فرم رسمی شرکت) ═══
     * دریافت‌ها (شارژ) و پرداخت‌ها (هزینه) در یک جدول زمانی — قابل فیلتر بازه */
    public function printStatement(Request $r, PettyCashFund $fund)
    {
        $me = optional($r->user())->personnel;
        $isFinance = $r->user()?->hasPermission('pettycash.manage') || $r->user()?->hasPermission('finance.view');
        abort_unless($me && ($fund->holder_id === $me->id || $isFinance), 403);

        $from = $r->query('from'); // شمسی Y/m/d اختیاری
        $to = $r->query('to');
        $j2g = function (?string $j) {
            $j = \App\Services\AttendanceImportService::normalizeDigits(trim((string) $j));
            if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
            try { return (new \Morilog\Jalali\Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(); } catch (\Throwable) { return null; }
        };
        $fromG = $j2g($from);
        $toG = $j2g($to);

        $charges = $fund->charges()
            ->when($fromG, fn ($q) => $q->where('date', '>=', $fromG))
            ->when($toG, fn ($q) => $q->where('date', '<=', $toG))->get()
            ->map(fn ($c) => ['kind' => 'charge', 'date' => $c->date, 'jdate' => $c->jdate,
                'title' => 'شارژ تنخواه' . ($c->payment_reference ? ' — ' . $c->payment_reference : ''),
                'invoice_no' => null, 'amount' => (int) $c->amount, 'status' => 'approved']);
        $expenses = $fund->expenses()->where('review_status', '!=', 'rejected')
            ->when($fromG, fn ($q) => $q->where('date', '>=', $fromG))
            ->when($toG, fn ($q) => $q->where('date', '<=', $toG))->get()
            ->map(fn ($e) => ['kind' => 'expense', 'date' => $e->date, 'jdate' => $e->jdate,
                'title' => $e->title . ($e->vendor ? ' — ' . $e->vendor : ''),
                'invoice_no' => $e->invoice_no, 'amount' => (int) $e->amount, 'status' => $e->review_status]);

        $rows = $charges->concat($expenses)->sortBy('date')->values();

        return view('pettycash.print', [
            'fund' => $fund->load('holder'),
            'rows' => $rows,
            'totalCharges' => (int) $charges->sum('amount'),
            'totalExpenses' => (int) $expenses->sum('amount'),
            'fromJ' => $from ?: ($rows->first()['jdate'] ?? '—'),
            'toJ' => $to ?: \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
        ]);
    }
}