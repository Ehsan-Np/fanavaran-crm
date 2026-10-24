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

    /** ایجاد تنخواه (حسابداری/مدیر) — (v5.38) با بازبین پیش‌فرض (مدیر) برای گردش تایید */
    public function storeFund(Request $r)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        $r->validate([
            'name' => 'required|string|max:150',
            'holder_id' => 'required|exists:personnel,id',
            'ceiling' => 'required|numeric|min:0',
            'default_reviewer_id' => 'nullable|exists:personnel,id',
        ], [], ['default_reviewer_id' => 'بازبین پیش‌فرض']);
        $fund = PettyCashFund::create($r->only(['name', 'holder_id', 'ceiling', 'notes', 'default_reviewer_id']));
        \App\Services\AuditLogger::created($fund);
        return back()->with('ok', 'تنخواه ایجاد شد — حالا از بخش شارژ، موجودی اولیه را واریز کنید.');
    }

    /** ✏ (v5.38) ویرایش کامل مشخصات تنخواه: نام، تنخواه‌دار، سقف، بازبین پیش‌فرض، وضعیت */
    public function updateFund(Request $r, PettyCashFund $fund)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        $r->validate([
            'name' => 'required|string|max:150',
            'holder_id' => 'required|exists:personnel,id',
            'ceiling' => 'required|numeric|min:0',
            'default_reviewer_id' => 'nullable|exists:personnel,id',
            'status' => 'required|in:active,closed',
            'notes' => 'nullable|string|max:1000',
        ], [], ['name' => 'نام تنخواه', 'holder_id' => 'تنخواه‌دار', 'ceiling' => 'سقف', 'default_reviewer_id' => 'بازبین پیش‌فرض']);

        $original = $fund->getOriginal();
        $fund->update($r->only(['name', 'holder_id', 'ceiling', 'default_reviewer_id', 'status', 'notes'])
            + ['default_reviewer_id' => $r->default_reviewer_id ?: null,
               // 🔔 (v5.46) تنظیمات هشدار هوشمند
               'alert_low_balance' => (int) $r->input('alert_low_balance', 0),
               'alert_pending_days' => (int) $r->input('alert_pending_days', 0)]);
        \App\Services\AuditLogger::updated($fund, $original);
        return back()->with('ok', 'مشخصات تنخواه ویرایش شد — تغییرات در تاریخچه ثبت گردید.');
    }

    /** 🗑 (v5.38) حذف تنخواه — فقط وقتی هیچ سابقه مالی (هزینه/شارژ/صورتحساب) ندارد */
    public function destroyFund(Request $r, PettyCashFund $fund)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        if ($fund->expenses()->exists() || $fund->charges()->exists()
            || \App\Models\BankStatement::where('fund_id', $fund->id)->exists()) {
            return back()->withErrors(['fund' => 'این تنخواه سابقه مالی (هزینه/شارژ/صورتحساب) دارد و قابل حذف نیست — به‌جای حذف، وضعیت آن را «بسته» کنید.']);
        }
        \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->delete();
        \App\Services\AuditLogger::deleted($fund);
        $fund->delete();
        return redirect()->route('pettycash.index')->with('ok', 'تنخواه بدون سابقه مالی حذف شد.');
    }

    public function show(Request $r, PettyCashFund $fund)
    {
        $user = $r->user();
        $isFinance = $user && ($user->hasPermission('finance.*') || $user->hasPermission('pettycash.manage'));
        $isHolder = $user && $user->personnel_id === $fund->holder_id;
        abort_unless($isFinance || $isHolder, 403, 'شما به این تنخواه دسترسی ندارید.');

        $fund->load(['holder', 'defaultReviewer', 'charges.chargedBy', 'expenses.machine', 'expenses.reviewer', 'expenses.assignedReviewer']);
        \App\Models\BankTxnTopic::seedDefaults();
        return view('pettycash.show', [
            'fund' => $fund,
            'fundAccounts' => \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->where('active', true)->get(), // (v5.32) دفتر حساب‌های بانکی تنخواه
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
        // (v5.47) گارد دوره بسته: ثبت با تاریخ داخل دوره بسته، زنجیره مانده انتقالی را می‌شکند
        if ($p = \App\Services\PettyCashSuiteService::dateInClosedPeriod($fund, $data['jdate'])) {
            return back()->withErrors(['amount' => "🔒 تاریخ این شارژ داخل دوره بسته‌شده «{$p->period_label}» است — ابتدا دوره را بازگشایی کنید."]);
        }
        if ($r->hasFile('receipt')) $data['receipt_path'] = $r->file('receipt')->store('pettycash', 'public');
        $charge = $fund->charges()->create($data);
        \App\Services\AuditLogger::created($charge); // (v5.45) لاگ دائمی شارژ
        $fund->recalcBalance();

        // اطلاع به تنخواه‌دار
        NotificationService::send(['kavenegar'],
            "تنخواه‌دار گرامی {$fund->holder->full_name}\nتنخواه «{$fund->name}» به مبلغ " . number_format((float)$r->amount) . " ریال شارژ شد.\nمانده جدید: " . number_format((float)$fund->fresh()->balance) . " ریال\nشرکت فن آوران دریا",
            NotificationService::recipientFromPersonnel($fund->holder));

        return back()->with('ok', 'شارژ ثبت و به تنخواه‌دار اطلاع‌رسانی شد.');
    }

    /** ✏ (v5.38) ویرایش شارژ تنخواه (حسابداری) — مبلغ/تاریخ/پیگیری/واریزکننده + بازمحاسبه مانده */
    public function updateCharge(Request $r, PettyCashCharge $charge)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        // (v5.46) گارد قفل دوره بسته
        if ($charge->period_id) {
            return back()->withErrors(['amount' => '🔒 این شارژ عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.']);
        }
        $r->validate([
            'amount' => 'required|numeric|min:1000',
            'jdate' => 'required',
            'charged_by' => 'required|exists:personnel,id',
            'receipt' => 'nullable|image|max:6144',
        ], [], ['amount' => 'مبلغ', 'jdate' => 'تاریخ شمسی', 'charged_by' => 'واریزکننده']);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        // (v5.47) گارد دوره بسته: انتقال تاریخ شارژ به داخل دوره بسته ممنوع
        if ($p = \App\Services\PettyCashSuiteService::dateInClosedPeriod($charge->fund, $j)) {
            return back()->withErrors(['jdate' => "🔒 تاریخ انتخابی داخل دوره بسته‌شده «{$p->period_label}» است."]);
        }
        $original = $charge->getOriginal();
        $data = [
            'amount' => (float) $r->amount,
            'date' => (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(), 'jdate' => $j,
            'payment_reference' => $r->payment_reference,
            'charged_by' => $r->charged_by,
            'notes' => $r->notes,
        ];
        if ($r->hasFile('receipt')) $data['receipt_path'] = $r->file('receipt')->store('pettycash', 'public');
        $charge->update($data);
        \App\Services\AuditLogger::updated($charge, $original);
        $charge->fund->recalcBalance();
        return back()->with('ok', 'شارژ ویرایش و مانده تنخواه بازمحاسبه شد — تغییرات در تاریخچه ثبت گردید.');
    }

    /** 🗑 (v5.38) حذف شارژ تنخواه (حسابداری) + بازمحاسبه مانده */
    public function destroyCharge(Request $r, PettyCashCharge $charge)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        // (v5.46) گارد قفل دوره بسته
        if ($charge->period_id) {
            return back()->withErrors(['amount' => '🔒 این شارژ عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.']);
        }
        $fund = $charge->fund;
        \App\Services\AuditLogger::deleted($charge);
        $charge->delete();
        $fund->recalcBalance();
        return back()->with('ok', 'شارژ حذف و مانده تنخواه اصلاح شد.');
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
        // (v5.47) گارد دوره بسته
        if ($p = \App\Services\PettyCashSuiteService::dateInClosedPeriod($fund, $j)) {
            return back()->withErrors(['jdate' => "🔒 تاریخ این هزینه داخل دوره بسته‌شده «{$p->period_label}» است — ابتدا دوره را بازگشایی کنید."]);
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
            'reviewer_id' => $fund->default_reviewer_id, // (v5.38) ارجاع خودکار به بازبین پیش‌فرض تنخواه (مدیر)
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
        // (v5.47) گارد قفل دوره بسته — تغییر وضعیت، مانده و صورت وضعیت قطعی دوره را نامعتبر می‌کند
        if ($expense->period_id) {
            return back()->withErrors(['action' => '🔒 این هزینه عضو دوره بسته‌شده «' . ($expense->period->period_label ?? '') . '» است — برای تغییر وضعیت، ابتدا دوره را بازگشایی کنید.']);
        }
        $r->validate([
            'action' => 'required|in:approved,rejected',
            'reviewer_id' => 'required|exists:personnel,id',
            'review_note' => 'required_if:action,rejected|nullable|string|max:500',
        ], ['review_note.required_if' => 'برای رد هزینه، نوشتن دلیل الزامی است.']);

        $original = $expense->getOriginal();
        $expense->update([
            'review_status' => $r->action,
            'reviewer_id' => $r->reviewer_id,   // (v5.38) بازبین فعلی = همان تصمیم‌گیرنده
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
        // 🔔 (v5.49) اعلان داخلی — حتی بدون پنل پیامک، تنخواه‌دار داخل سامانه باخبر می‌شود
        \App\Services\AlertCenter::pushToPersonnel($holder?->id,
            ($r->action === 'approved' ? '✅ هزینه تنخواه تایید شد' : '❌ هزینه تنخواه رد شد'), $msg,
            route('pettycash.show', $expense->fund_id), $r->action === 'approved' ? 'success' : 'danger');

        return back()->with('ok', $r->action === 'approved' ? 'هزینه تایید شد.' : 'هزینه رد شد و به تنخواه‌دار اطلاع داده شد.');
    }

    /** 🔁 (v5.38) ارجاع بازبینی هزینه به شخص دیگر (مدیرعامل/حسابدار/...) — بدون تغییر وضعیت
     * گردش کار: تنخواه‌دار ثبت اولیه ← بازبین پیش‌فرض (مدیر) ← ارجاع به مدیرعامل/حسابدار برای بازبینی نهایی */
    public function assignReviewer(Request $r, PettyCashExpense $expense)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        // (v5.47) گارد قفل دوره بسته — ارجاع مجدد وضعیت را reset می‌کند
        if ($expense->period_id) {
            return back()->withErrors(['reviewer_id' => '🔒 این هزینه عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.']);
        }
        $r->validate(['reviewer_id' => 'required|exists:personnel,id'], [], ['reviewer_id' => 'بازبین']);

        $original = $expense->getOriginal();
        $expense->update([
            'reviewer_id' => (int) $r->reviewer_id,
            // اگر قبلاً تایید/رد شده بود، با ارجاع مجدد به صف بازبینی برمی‌گردد (بازبینی مجدد توسط شخص جدید)
            'review_status' => 'pending',
            'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null,
        ]);
        \App\Services\AuditLogger::updated($expense, $original);

        $reviewer = Personnel::find($r->reviewer_id);
        if ($reviewer) {
            NotificationService::send(['kavenegar'],
                "جناب {$reviewer->full_name}\nهزینه تنخواه «{$expense->title}» به مبلغ " . number_format((float)$expense->amount)
                . " ریال برای بازبینی به شما ارجاع شد.\nتنخواه: {$expense->fund->name}\nشرکت فن آوران دریا",
                NotificationService::recipientFromPersonnel($reviewer));
        }
        return back()->with('ok', 'هزینه برای بازبینی به «' . ($reviewer->full_name ?? '') . '» ارجاع شد' . ($original['review_status'] !== 'pending' ? ' و به صف بازبینی مجدد برگشت.' : '.'));
    }

    public function destroyExpense(Request $r, PettyCashExpense $expense)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        // (v5.46) گارد قفل دوره بسته
        if ($expense->period_id) {
            return back()->withErrors(['title' => '🔒 این هزینه عضو دوره بسته‌شده «' . ($expense->period->period_label ?? '') . '» است — برای اصلاح، ابتدا دوره را از «بستن دوره» بازگشایی کنید.']);
        }
        $fund = $expense->fund;
        // (v5.38) دقت مالی: تراکنش‌های بانکی متصل به هزینه سرجمع آزاد می‌شوند تا دوباره قابل تخصیص باشند
        $freed = \App\Models\BankTransaction::where('expense_id', $expense->id)
            ->update(['expense_id' => null, 'status' => 'pending', 'link_type' => null, 'link_id' => null]);
        \App\Services\AuditLogger::deleted($expense);
        $expense->delete(); // ریز اقلام با cascade حذف می‌شوند
        $fund->recalcBalance();
        return back()->with('ok', 'هزینه حذف و مانده اصلاح شد' . ($freed ? " — {$freed} تراکنش بانکی آزاد و دوباره قابل تخصیص شد." : '.'));
    }

    /** ویرایش هزینه (تنخواه‌دار تا قبل از تایید / حسابداری همیشه) + ثبت تاریخچه کامل تغییرات */
    public function updateExpense(Request $r, PettyCashExpense $expense)
    {
        $user = $r->user();
        $isFinance = $user?->hasPermission('finance.*') || $user?->hasPermission('pettycash.manage');
        $isHolder = $user && $user->personnel_id === $expense->fund->holder_id;
        abort_unless($isFinance || ($isHolder && $expense->review_status === 'pending'), 403,
            'فقط حسابداری (همیشه) یا تنخواه‌دار (تا قبل از بررسی) می‌تواند هزینه را ویرایش کند.');
        // (v5.46) گارد قفل دوره بسته
        if ($expense->period_id) {
            return back()->withErrors(['title' => '🔒 این هزینه عضو دوره بسته‌شده «' . ($expense->period->period_label ?? '') . '» است — برای اصلاح، ابتدا دوره را از «بستن دوره» بازگشایی کنید.']);
        }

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

        // (v5.47) گارد دوره بسته: انتقال تاریخ هزینه به داخل دوره بسته ممنوع
        if ($p = \App\Services\PettyCashSuiteService::dateInClosedPeriod($expense->fund, $j)) {
            return back()->withErrors(['jdate' => "🔒 تاریخ انتخابی داخل دوره بسته‌شده «{$p->period_label}» است."]);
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

    /* ═══════════════════════════════════════════════════════════════
     * (v5.31) تنخواه پیشرفته — درون‌ریزی بانکی، تفکیک، سرجمع، گزارش دوره‌ای
     * ═══════════════════════════════════════════════════════════════ */

    /** گارد مشترک: تنخواه‌دار همین تنخواه یا حسابداری */
    private function authorizeFund(Request $r, PettyCashFund $fund): array
    {
        $user = $r->user();
        $isFinance = $user && ($user->hasPermission('finance.*') || $user->hasPermission('pettycash.manage'));
        $isHolder = $user && $user->personnel_id === $fund->holder_id;
        abort_unless($isFinance || $isHolder, 403, 'شما به این تنخواه دسترسی ندارید.');
        return [$isFinance, $isHolder];
    }

    /** 📄 (v5.39) تعداد ردیف در هر صفحه — انتخاب کاربر از [۵۰، ۱۰۰، ۲۵۰، ۵۰۰، ۱۰۰۰]، پیش‌فرض ۱۰۰
     * برای حفظ سرعت لود، مقدار خارج از لیست مجاز به پیش‌فرض برمی‌گردد. */
    public const PER_PAGE_OPTIONS = [50, 100, 250, 500, 1000];
    public const PER_PAGE_DEFAULT = 100;

    public static function perPage(Request $r): int
    {
        $n = (int) $r->query('per_page', self::PER_PAGE_DEFAULT);
        return in_array($n, self::PER_PAGE_OPTIONS, true) ? $n : self::PER_PAGE_DEFAULT;
    }

    /** 🏦 (v5.32) دفتر حساب‌های بانکی تنخواه — تعریف حساب‌های بانک‌های مختلف تنخواه‌دار */
    public function storeAccount(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate([
            'bank_name' => 'required|string|max:100',
            'account_no' => 'required|string|max:40',
            'title' => 'nullable|string|max:150',
        ], [], ['bank_name' => 'نام بانک', 'account_no' => 'شماره حساب']);

        $accNo = \App\Services\BankTxnClassifier::normKey($r->account_no);
        if (!$accNo) return back()->withErrors(['account_no' => 'شماره حساب باید شامل ارقام باشد.']);

        $exists = \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)
            ->where('account_no', $accNo)->exists();
        if ($exists) return back()->withErrors(['account_no' => 'این شماره حساب قبلاً برای این تنخواه تعریف شده است.']);

        $bankName = \App\Models\BankAccount::normalizeBankName($r->bank_name); // (v5.45) رفاه = رفاه کارگران
        $newAccount = \App\Models\BankAccount::create([
            'owner_type' => 'pettycash', 'owner_id' => $fund->id,
            'bank_name' => $bankName, 'account_no' => $accNo,
            'title' => $r->title, 'active' => true,
            'is_default' => !\App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->exists(),
        ]);
        \App\Services\AuditLogger::created($newAccount); // (v5.45) لاگ دائمی
        return back()->with('ok', "حساب {$bankName} — {$accNo} به دفتر حساب‌های تنخواه اضافه شد.");
    }

    /** ✏ (v5.38) ویرایش حساب دفتر تنخواه — بانک/عنوان همیشه؛ شماره حساب فقط تا قبل از اولین درون‌ریزی */
    public function updateAccount(Request $r, PettyCashFund $fund, \App\Models\BankAccount $account)
    {
        $this->authorizeFund($r, $fund);
        abort_unless($account->owner_type === 'pettycash' && (int) $account->owner_id === (int) $fund->id, 404);
        $r->validate([
            'bank_name' => 'required|string|max:100',
            'account_no' => 'required|string|max:40',
            'title' => 'nullable|string|max:150',
        ], [], ['bank_name' => 'نام بانک', 'account_no' => 'شماره حساب']);

        $accNo = \App\Services\BankTxnClassifier::normKey($r->account_no);
        if (!$accNo) return back()->withErrors(['account_no' => 'شماره حساب باید شامل ارقام باشد.']);

        // تغییر شماره حساب فقط وقتی مجاز است که صورتحسابی با شماره قبلی درون‌ریزی نشده باشد (یکپارچگی مغایرت‌گیری)
        if ($accNo !== $account->account_no
            && \App\Models\BankStatement::where('fund_id', $fund->id)->where('account_no', $account->account_no)->exists()) {
            return back()->withErrors(['account_no' => 'با این حساب صورتحساب درون‌ریزی شده — شماره حساب قابل تغییر نیست (بانک و عنوان قابل ویرایش‌اند).']);
        }
        $dupe = \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)
            ->where('account_no', $accNo)->where('id', '!=', $account->id)->exists();
        if ($dupe) return back()->withErrors(['account_no' => 'این شماره حساب قبلاً برای این تنخواه تعریف شده است.']);

        $bankName = \App\Models\BankAccount::normalizeBankName($r->bank_name); // (v5.45)
        $originalAcc = $account->getOriginal();
        $account->update(['bank_name' => $bankName, 'account_no' => $accNo, 'title' => $r->title]);
        \App\Services\AuditLogger::updated($account, $originalAcc); // (v5.45) لاگ دائمی
        return back()->with('ok', "حساب به «{$bankName} — {$accNo}» ویرایش شد.");
    }

    /** حذف حساب از دفتر تنخواه (فقط اگر صورتحسابی با آن درون‌ریزی نشده) */
    public function destroyAccount(Request $r, PettyCashFund $fund, \App\Models\BankAccount $account)
    {
        $this->authorizeFund($r, $fund);
        abort_unless($account->owner_type === 'pettycash' && (int) $account->owner_id === (int) $fund->id, 404);
        if (\App\Models\BankStatement::where('fund_id', $fund->id)->where('account_no', $account->account_no)->exists()) {
            return back()->withErrors(['account_no' => 'با این حساب صورتحساب درون‌ریزی شده — حذف ممکن نیست.']);
        }
        \App\Services\AuditLogger::deleted($account); // (v5.45) لاگ دائمی
        $account->delete();
        return back()->with('ok', 'حساب از دفتر تنخواه حذف شد.');
    }

    /** 📥 درون‌ریزی صورتحساب بانکی تنخواه (CSV/XLS/XLSX/PDF)
     * (v5.32) انتخاب حساب از دفتر حساب‌های تنخواه یا ورود دستی + مغایرت‌گیری بین‌فرمتی لحظه‌ای */
    public function importStatement(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate([
            'file' => 'required|file|max:20480',
            'account_id' => 'nullable|integer',     // انتخاب از دفتر حساب‌ها
            'account_no' => 'nullable|string|max:40', // یا ورود دستی
        ], [], ['file' => 'فایل صورتحساب', 'account_no' => 'شماره حساب']);

        $file = $r->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'xls', 'xlsx', 'pdf', 'txt'])) {
            return back()->withErrors(['file' => 'فرمت مجاز: CSV / XLS / XLSX / PDF']);
        }

        // (v5.32) حساب انتخابی از دفتر حساب‌های همین تنخواه — بر ورود دستی مقدم است
        $manualAcc = $r->account_no;
        if ($r->filled('account_id')) {
            $acc = \App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)
                ->where('id', $r->account_id)->first();
            if ($acc) $manualAcc = $acc->account_no;
        }

        try {
            $statement = \App\Services\BankStatementImportService::import(
                $file->getRealPath(), $ext, $file->getClientOriginalName(), $r->user()?->id,
                ['fund_id' => $fund->id, 'account_no' => $manualAcc]
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        // ثبت خودکار حساب جدید در دفتر حساب‌های تنخواه (اگر نبود)
        if ($statement->account_no && !\App\Models\BankAccount::where('owner_type', 'pettycash')
                ->where('owner_id', $fund->id)->where('account_no', $statement->account_no)->exists()) {
            \App\Models\BankAccount::create([
                'owner_type' => 'pettycash', 'owner_id' => $fund->id,
                'bank_name' => $statement->bank_name ?: 'بانک', 'account_no' => $statement->account_no,
                'title' => 'ثبت خودکار از درون‌ریزی', 'active' => true,
                'is_default' => !\App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->exists(),
            ]);
        }

        \App\Services\AuditLogger::created($statement);
        $msg = "صورتحساب درون‌ریزی شد: {$statement->rows_count} تراکنش جدید";
        $exactDupes = (int) $statement->dupes_count - (int) $statement->cross_dupes_count;
        if ($exactDupes > 0) $msg .= " | {$exactDupes} تکراری همسان حذف شد";
        if ((int) $statement->cross_dupes_count > 0) $msg .= " | 🔍 مغایرت‌گیری: {$statement->cross_dupes_count} تراکنش که قبلاً از گزارش دیگری (با تطبیق تاریخ + مبلغ + شماره سند/رهگیری) وارد شده بود، حذف شد";
        /* (v5.41) همگام‌سازی خودکار دفترچه مخاطبین پس از هر درون‌ریزی */
        $sync = \App\Services\ContactSyncService::fullSync($fund);
        if ($sync['collected']) $msg .= " | 👥 {$sync['collected']} شماره طرف مقابل به دفترچه مخاطبین رفت";
        if ($sync['created']) $msg .= " | {$sync['created']} مخاطب خودکار ساخته شد";
        return redirect()->route('pettycash.statement', [$fund, $statement])->with('ok', $msg . '.');
    }

    /* ═══════════════════════════════════════════════════════════════
     * (v5.35) هاب تنخواه — صفحات مستقل منو: درون‌ریزی/صورتحساب‌ها/هزینه‌ها/گزارش‌ها/خروجی‌ها
     * ═══════════════════════════════════════════════════════════════ */

    /** تنخواه‌های قابل‌دسترس کاربر جاری (حسابداری: همه — تنخواه‌دار: خودش) */
    private function accessibleFunds(Request $r)
    {
        $user = $r->user();
        $isFinance = $user && ($user->hasPermission('finance.*') || $user->hasPermission('pettycash.manage'));
        $q = PettyCashFund::with('holder')->orderBy('name');
        if (!$isFinance && $user?->personnel_id) $q->where('holder_id', $user->personnel_id);
        return [$q->get(), $isFinance];
    }

    /** 📥 هاب: درون‌ریزی صورتحساب بانکی — فرم آپلود «همیشه فعال» حتی بدون تنخواه ساخته‌شده
     * (v5.37) گردش کار درست: اول صورتحساب آپلود می‌شود، بعد کاربر ماهیت تراکنش‌ها را مشخص می‌کند */
    public function hubImport(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        $fundIds = $funds->pluck('id');
        return view('pettycash.hub-import', [
            'funds' => $funds, 'isFinance' => $isFinance,
            'me' => $r->user()?->personnel,
            'accounts' => \App\Models\BankAccount::where('owner_type', 'pettycash')->whereIn('owner_id', $fundIds)->where('active', true)->get()->groupBy('owner_id'),
            'recent' => \App\Models\BankStatement::with('fund')->whereIn('fund_id', $fundIds)->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    /** 📥 (v5.37) درون‌ریزی سریع — بدون نیاز به تنخواه از قبل ساخته‌شده:
     * اگر کاربر تنخواه ندارد، «تنخواه شخصی» او خودکار ساخته می‌شود و صورتحساب
     * به آن متصل می‌گردد؛ سپس مستقیم به صفحه «تعیین ماهیت تراکنش‌ها» هدایت می‌شود. */
    public function quickImport(Request $r)
    {
        $user = $r->user();
        abort_unless($user && ($user->hasPermission('pettycash.own') || $user->hasPermission('pettycash.manage') || $user->hasPermission('finance.*')),
            403, 'دسترسی تنخواه ندارید.');
        abort_unless($user->personnel_id, 403, 'حساب شما به پرونده پرسنلی متصل نیست — با مدیر سامانه تماس بگیرید.');

        $r->validate([
            'file' => 'required|file|max:20480',
            'fund_id' => 'nullable|integer',
            'account_no' => 'nullable|string|max:40',
        ], [], ['file' => 'فایل صورتحساب', 'account_no' => 'شماره حساب']);

        $file = $r->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'xls', 'xlsx', 'pdf', 'txt'])) {
            return back()->withErrors(['file' => 'فرمت مجاز: CSV / XLS / XLSX / PDF']);
        }

        /* تعیین تنخواه مقصد:
         * ۱) اگر fund_id فرستاده شده و کاربر به آن دسترسی دارد → همان
         * ۲) وگرنه تنخواه خود کاربر (holder)
         * ۳) اگر هیچ تنخواهی ندارد → ساخت خودکار «تنخواه شخصی» با سقف صفر (سقف را حسابداری بعداً تنظیم می‌کند) */
        $isFinance = $user->hasPermission('finance.*') || $user->hasPermission('pettycash.manage');
        $fund = null;
        if ($r->filled('fund_id')) {
            $fund = PettyCashFund::find((int) $r->fund_id);
            if ($fund && !$isFinance && $fund->holder_id !== $user->personnel_id) $fund = null; // دسترسی ندارد
        }
        if (!$fund) $fund = PettyCashFund::where('holder_id', $user->personnel_id)->where('status', 'active')->first();
        $autoCreated = false;
        if (!$fund) {
            $fund = PettyCashFund::create([
                'name' => 'تنخواه ' . ($user->personnel->full_name ?? $user->name),
                'holder_id' => $user->personnel_id,
                'ceiling' => 0, 'status' => 'active',
                'notes' => 'ساخت خودکار هنگام اولین درون‌ریزی صورتحساب بانکی (v5.37) — سقف را حسابداری تنظیم کند.',
            ]);
            $autoCreated = true;
            \App\Services\AuditLogger::created($fund);
        }

        try {
            $statement = \App\Services\BankStatementImportService::import(
                $file->getRealPath(), $ext, $file->getClientOriginalName(), $user->id,
                ['fund_id' => $fund->id, 'account_no' => $r->account_no]
            );
        } catch (\Throwable $e) {
            // اگر تنخواه همین الان خودکار ساخته شد و درون‌ریزی شکست، تنخواه خالی نماند
            if ($autoCreated && !$fund->expenses()->exists() && !$fund->charges()->exists()
                && !\App\Models\BankStatement::where('fund_id', $fund->id)->exists()) {
                $fund->delete();
            }
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }

        // ثبت خودکار حساب در دفتر حساب‌های تنخواه (اگر نبود)
        if ($statement->account_no && !\App\Models\BankAccount::where('owner_type', 'pettycash')
                ->where('owner_id', $fund->id)->where('account_no', $statement->account_no)->exists()) {
            \App\Models\BankAccount::create([
                'owner_type' => 'pettycash', 'owner_id' => $fund->id,
                'bank_name' => $statement->bank_name ?: 'بانک', 'account_no' => $statement->account_no,
                'title' => 'ثبت خودکار از درون‌ریزی', 'active' => true,
                'is_default' => !\App\Models\BankAccount::where('owner_type', 'pettycash')->where('owner_id', $fund->id)->exists(),
            ]);
        }

        \App\Services\AuditLogger::created($statement);
        $msg = ($autoCreated ? "تنخواه شخصی شما خودکار ساخته شد ✓ | " : '')
            . "صورتحساب درون‌ریزی شد: {$statement->rows_count} تراکنش جدید";
        $exactDupes = (int) $statement->dupes_count - (int) $statement->cross_dupes_count;
        if ($exactDupes > 0) $msg .= " | {$exactDupes} تکراری همسان حذف شد";
        if ((int) $statement->cross_dupes_count > 0) $msg .= " | 🔍 مغایرت‌گیری: {$statement->cross_dupes_count} تراکنش تکراری بین‌فرمتی حذف شد";
        /* (v5.41) همگام‌سازی خودکار دفترچه مخاطبین پس از درون‌ریزی سریع */
        $sync = \App\Services\ContactSyncService::fullSync($fund);
        if ($sync['collected']) $msg .= " | 👥 {$sync['collected']} شماره طرف مقابل به دفترچه مخاطبین رفت";
        $msg .= ' — حالا برای هر تراکنش مشخص کنید مربوط به چه کاری است (عنوان هزینه‌کرد) و پرداخت‌های هم‌موضوع را به‌عنوان هزینه سرجمع ثبت کنید.';

        // گردش کار درست: مستقیم به صفحه تعیین ماهیت تراکنش‌ها
        return redirect()->route('pettycash.statement', [$fund, $statement])->with('ok', $msg);
    }

    /** 🏦 هاب: همه صورتحساب‌های بانکی درون‌ریزی‌شده تنخواه‌ها */
    public function hubStatements(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        $q = \App\Models\BankStatement::with('fund.holder')->withCount('transactions')
            ->whereIn('fund_id', $funds->pluck('id'))->orderByDesc('id');
        if ($r->filled('fund_id')) $q->where('fund_id', (int) $r->fund_id);
        return view('pettycash.hub-statements', [
            'funds' => $funds, 'isFinance' => $isFinance,
            'statements' => $q->paginate(self::perPage($r))->withQueryString(), // (v5.39) صفحه‌بندی انتخابی
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    /* ═══════════════════════════════════════════════════════════════
     * 🗂 (v5.43) آرشیو تفکیکی گردش حساب: سال ← شماره حساب ← ماه شمسی
     * ═══════════════════════════════════════════════════════════════ */

    /** ساخت درخت تفکیکی همه تراکنش‌های تنخواه‌های در دسترس:
     * [سال][شماره حساب] = [بانک، جمع سال، ماه‌ها: [ماه] = {count, deposit, withdrawal}]
     * ماه شمسی مستقیم از jdate (دقیق — بدون تبدیل میلادی) */
    private function buildLedgerTree($fundIds): array
    {
        $rows = \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->whereIn('fund_id', $fundIds))
            ->join('bank_statements', 'bank_transactions.statement_id', '=', 'bank_statements.id')
            ->selectRaw('SUBSTR(bank_transactions.jdate, 1, 4) as jyear,
                         SUBSTR(bank_transactions.jdate, 6, 2) as jmonth,
                         bank_statements.account_no, MAX(bank_statements.bank_name) as bank_name,
                         bank_statements.fund_id,
                         COUNT(*) as cnt, SUM(bank_transactions.deposit) as dep, SUM(bank_transactions.withdrawal) as wd')
            ->groupBy('jyear', 'jmonth', 'bank_statements.account_no', 'bank_statements.fund_id')
            ->orderByDesc('jyear')->orderBy('bank_statements.account_no')->orderBy('jmonth')
            ->get();

        $tree = [];
        foreach ($rows as $row) {
            if (!preg_match('/^\d{4}$/', (string) $row->jyear)) continue;
            $y = (string) $row->jyear;
            $acc = (string) $row->account_no;
            $m = (int) $row->jmonth;
            if ($m < 1 || $m > 12) continue;

            if (!isset($tree[$y])) $tree[$y] = ['accounts' => [], 'count' => 0, 'deposit' => 0, 'withdrawal' => 0];
            if (!isset($tree[$y]['accounts'][$acc])) {
                $tree[$y]['accounts'][$acc] = ['bank' => $row->bank_name, 'fund_id' => $row->fund_id,
                    'months' => [], 'count' => 0, 'deposit' => 0, 'withdrawal' => 0];
            }
            $tree[$y]['accounts'][$acc]['months'][$m] = [
                'count' => (int) $row->cnt, 'deposit' => (int) $row->dep, 'withdrawal' => (int) $row->wd,
            ];
            $tree[$y]['accounts'][$acc]['count'] += (int) $row->cnt;
            $tree[$y]['accounts'][$acc]['deposit'] += (int) $row->dep;
            $tree[$y]['accounts'][$acc]['withdrawal'] += (int) $row->wd;
            $tree[$y]['count'] += (int) $row->cnt;
            $tree[$y]['deposit'] += (int) $row->dep;
            $tree[$y]['withdrawal'] += (int) $row->wd;
        }
        krsort($tree); // جدیدترین سال اول
        return $tree;
    }

    /** 🗂 صفحه آرشیو تفکیکی: سال ← شماره حساب ← ماه (هر ماه لینک به دفتر ماهانه همان حساب) */
    public function ledger(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        return view('pettycash.ledger', [
            'funds' => $funds, 'isFinance' => $isFinance,
            'tree' => $this->buildLedgerTree($funds->pluck('id')),
            'months' => \App\Services\BankTxnClassifier::MONTHS,
        ]);
    }

    /** 📄 دفتر ماهانه یک حساب: «گردش حساب [ماه] [سال] — شماره حساب X» — همه تراکنش‌های آن ماهِ آن حساب
     * (از همه صورتحساب‌های درون‌ریزی‌شده همان حساب؛ مستقل از فایل مبدا) */
    public function ledgerMonth(Request $r, string $jyear, string $jmonth, string $account)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        abort_unless(preg_match('/^\d{4}$/', $jyear) && preg_match('/^\d{1,2}$/', $jmonth), 404);
        $m = (int) $jmonth;
        abort_unless($m >= 1 && $m <= 12, 404);
        $acc = \App\Services\BankTxnClassifier::normKey($account);
        abort_unless($acc, 404);

        $prefix = $jyear . '/' . str_pad((string) $m, 2, '0', STR_PAD_LEFT);
        $fundIds = $funds->pluck('id');

        // گارد دسترسی: این حساب باید متعلق به صورتحساب‌های تنخواه‌های در دسترس باشد
        $stIds = \App\Models\BankStatement::whereIn('fund_id', $fundIds)->where('account_no', $acc)->pluck('id');
        abort_unless($stIds->isNotEmpty(), 404, 'حسابی با این شماره در تنخواه‌های در دسترس شما نیست.');
        $bankName = \App\Models\BankStatement::whereIn('id', $stIds)->value('bank_name');
        $fund = PettyCashFund::find(\App\Models\BankStatement::whereIn('id', $stIds)->value('fund_id'));

        $q = \App\Models\BankTransaction::whereIn('statement_id', $stIds)
            ->where('jdate', 'like', $prefix . '%')
            ->orderBy('jdate')->orderBy('time');
        if ($kind = $r->query('kind')) $q->where('txn_kind', $kind);
        if ($r->query('dir') === 'in') $q->where('deposit', '>', 0);
        if ($r->query('dir') === 'out') $q->where('withdrawal', '>', 0);

        $all = \App\Models\BankTransaction::whereIn('statement_id', $stIds)
            ->where('jdate', 'like', $prefix . '%')
            ->get(['id', 'txn_kind', 'deposit', 'withdrawal', 'expense_id']);
        $byKind = $all->groupBy('txn_kind')->map(fn ($g) => [
            'count' => $g->count(), 'deposit' => (int) $g->sum('deposit'), 'withdrawal' => (int) $g->sum('withdrawal'),
        ])->sortByDesc('count');

        /* ماه‌های موجود همین حساب در همین سال — برای ناوبری ماه قبل/بعد */
        $accMonths = \App\Models\BankTransaction::whereIn('statement_id', $stIds)
            ->where('jdate', 'like', $jyear . '/%')
            ->selectRaw('DISTINCT SUBSTR(jdate, 6, 2) as m')->pluck('m')
            ->map(fn ($x) => (int) $x)->filter(fn ($x) => $x >= 1 && $x <= 12)->sort()->values();

        return view('pettycash.ledger-month', [
            'jyear' => $jyear, 'jmonth' => $m, 'account' => $acc, 'bankName' => $bankName, 'fund' => $fund,
            'monthName' => \App\Services\BankTxnClassifier::MONTHS[$m],
            'txns' => $q->with('contact')->paginate(self::perPage($r))->withQueryString(),
            'byKind' => $byKind, 'accMonths' => $accMonths,
            'kinds' => \App\Services\BankTxnClassifier::KINDS,
            'isFinance' => $isFinance,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => [
                'total' => $all->count(),
                'deposits' => (int) $all->sum('deposit'),
                'withdrawals' => (int) $all->sum('withdrawal'),
                'assigned' => $all->whereNotNull('expense_id')->count(),
            ],
        ]);
    }

    /** 💸 هاب: همه هزینه‌های تنخواه‌ها با فیلتر وضعیت/دسته/تنخواه */
    public function hubExpenses(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        $q = PettyCashExpense::with('fund.holder', 'reviewer', 'assignedReviewer')->whereIn('fund_id', $funds->pluck('id'))->orderByDesc('date');
        if ($r->filled('fund_id')) $q->where('fund_id', (int) $r->fund_id);
        if ($r->filled('status')) $q->where('review_status', $r->status);
        if ($r->filled('category')) $q->where('category', $r->category);
        if ($r->boolean('grouped')) $q->where('is_grouped', true);
        return view('pettycash.hub-expenses', [
            'funds' => $funds, 'isFinance' => $isFinance,
            'expenses' => $q->paginate(self::perPage($r))->withQueryString(), // (v5.39) صفحه‌بندی انتخابی
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'categories' => PettyCashExpense::categories(),
            'stats' => [
                'total' => (int) PettyCashExpense::whereIn('fund_id', $funds->pluck('id'))->where('review_status', '!=', 'rejected')->sum('amount'),
                'pending' => PettyCashExpense::whereIn('fund_id', $funds->pluck('id'))->where('review_status', 'pending')->count(),
            ],
        ]);
    }

    /** 📊 هاب: گزارش‌های دوره‌ای — انتخاب تنخواه و دوره */
    public function hubReports(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        return view('pettycash.hub-reports', ['funds' => $funds, 'isFinance' => $isFinance]);
    }

    /** 📤 هاب: مرکز خروجی‌های PDF/Excel همه بخش‌ها */
    public function hubExports(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        $fundIds = $funds->pluck('id');
        return view('pettycash.hub-exports', [
            'funds' => $funds, 'isFinance' => $isFinance,
            'statements' => \App\Models\BankStatement::with('fund')->whereIn('fund_id', $fundIds)->orderByDesc('id')->get(),
            'groupedExpenses' => PettyCashExpense::with('fund')->whereIn('fund_id', $fundIds)->where('is_grouped', true)->orderByDesc('date')->get(),
        ]);
    }

    /* ═══════════════════════════════════════════════════════════════
     * (v5.35) خروجی PDF و Excel همه بخش‌های تنخواه — PettyCashExportService
     * ═══════════════════════════════════════════════════════════════ */

    /** 📊 خروجی فهرست تنخواه‌ها — xlsx | pdf (حسابداری همه؛ تنخواه‌دار فقط در صورت داشتن تنخواه) */
    public function exportFunds(Request $r, string $format)
    {
        $user = $r->user();
        $isFinance = $user && ($user->hasPermission('finance.*') || $user->hasPermission('pettycash.manage'));
        abort_unless($isFinance, 403, 'خروجی فهرست همه تنخواه‌ها مخصوص حسابداری است.');
        return $format === 'xlsx'
            ? \App\Services\PettyCashExportService::fundsExcel()
            : \App\Services\PettyCashExportService::fundsPdf();
    }

    /** 📒 خروجی دفتر هزینه‌ها و شارژهای یک تنخواه — xlsx | pdf */
    public function exportFund(Request $r, PettyCashFund $fund, string $format)
    {
        $this->authorizeFund($r, $fund);
        return $format === 'xlsx'
            ? \App\Services\PettyCashExportService::fundExcel($fund)
            : \App\Services\PettyCashExportService::fundPdf($fund);
    }

    /** 🏦 خروجی صورتحساب بانکی درون‌ریزی‌شده — xlsx | pdf */
    public function exportStatement(Request $r, PettyCashFund $fund, \App\Models\BankStatement $statement, string $format)
    {
        $this->authorizeFund($r, $fund);
        abort_unless($statement->fund_id === $fund->id, 404);
        return $format === 'xlsx'
            ? \App\Services\PettyCashExportService::statementExcel($fund, $statement)
            : \App\Services\PettyCashExportService::statementPdf($fund, $statement);
    }

    /** 🧾 خروجی ریز اقلام هزینه سرجمع — xlsx | pdf */
    public function exportExpenseItems(Request $r, PettyCashExpense $expense, string $format)
    {
        $this->authorizeFund($r, $expense->fund);
        abort_unless($expense->is_grouped, 404, 'این هزینه ریز اقلام سرجمع ندارد.');
        return $format === 'xlsx'
            ? \App\Services\PettyCashExportService::expenseItemsExcel($expense)
            : \App\Services\PettyCashExportService::expenseItemsPdf($expense);
    }

    /** 📆 خروجی گزارش دوره‌ای (ماهانه/فصلی/سالانه) — xlsx | pdf */
    public function exportReport(Request $r, PettyCashFund $fund, string $format)
    {
        $this->authorizeFund($r, $fund);
        $mode = in_array($r->query('mode'), ['month', 'quarter', 'year']) ? $r->query('mode') : 'month';
        return $format === 'xlsx'
            ? \App\Services\PettyCashExportService::reportExcel($fund, $mode)
            : \App\Services\PettyCashExportService::reportPdf($fund, $mode);
    }

    /** ✏️ (v5.32) ثبت «عنوان هزینه‌کرد» روی یک تراکنش صورتحساب — دقیق و درجا */
    public function labelTxn(Request $r, \App\Models\BankTransaction $txn)
    {
        $fund = $txn->statement?->fund;
        abort_unless($fund, 404);
        $this->authorizeFund($r, $fund);
        $r->validate(['label' => 'nullable|string|max:200'], [], ['label' => 'عنوان هزینه‌کرد']);
        $originalTxn = $txn->getOriginal();
        $txn->update(['label' => trim((string) $r->label) ?: null]);
        \App\Services\AuditLogger::updated($txn, $originalTxn); // (v5.45) لاگ دائمی
        return back()->with('ok', $r->label ? 'عنوان هزینه‌کرد ثبت شد.' : 'عنوان هزینه‌کرد پاک شد.');
    }

    /** 📄 نمای صورتحساب بانکی تنخواه — تفکیک نوع تراکنش + فیلتر + انتخاب گروهی */
    public function statement(Request $r, PettyCashFund $fund, \App\Models\BankStatement $statement)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        abort_unless($statement->fund_id === $fund->id, 404);

        $q = $statement->transactions()->orderBy('date')->orderBy('time');
        // فیلتر نوع تراکنش (پوز/اینترنتی/کارت‌به‌کارت/انتقال/...)
        if ($kind = $r->query('kind')) $q->where('txn_kind', $kind);
        // فیلتر جهت: واریز / برداشت
        if ($r->query('dir') === 'in') $q->where('deposit', '>', 0);
        if ($r->query('dir') === 'out') $q->where('withdrawal', '>', 0);
        // فیلتر ماه شمسی (jdate با LIKE «1404/12%»)
        if (preg_match('#^\d{4}/\d{2}$#', (string) $r->query('jmonth'))) {
            $q->where('jdate', 'like', $r->query('jmonth') . '%');
        }
        if ($r->query('unassigned')) $q->whereNull('expense_id'); // فقط وصل‌نشده به هزینه
        // (v5.39) فیلتر دسته‌بندی دلیل واریز (حقوق/تنخواه/مساعده/قرض/...)
        if ($dc = $r->query('deposit_category')) $q->where('deposit_category', $dc);

        /* (v5.39) صفحه‌بندی دقیق: ۵۰/۱۰۰/۲۵۰/۵۰۰/۱۰۰۰ در هر صفحه — پیش‌فرض ۱۰۰ (حفظ سرعت لود) */
        $txns = $q->with(['contact', 'expense:id,period_id'])->paginate(self::perPage($r))->withQueryString(); // (v5.47) قفل دوره هزینه

        /* آمار تفکیکی کل صورتحساب (مستقل از فیلتر) — واریز/برداشت/تعداد به ازای هر نوع */
        $all = $statement->transactions()->get(['id', 'txn_kind', 'deposit', 'withdrawal', 'jdate', 'expense_id', 'deposit_category']);
        $byKind = $all->groupBy('txn_kind')->map(fn ($g) => [
            'count' => $g->count(),
            'deposit' => (int) $g->sum('deposit'),
            'withdrawal' => (int) $g->sum('withdrawal'),
        ])->sortByDesc('count');

        /* ماه‌های موجود در صورتحساب برای فیلتر ماهانه */
        $months = $all->map(fn ($t) => substr((string) $t->jdate, 0, 7))->unique()->sort()->values();

        return view('pettycash.statement', [
            'fund' => $fund, 'statement' => $statement,
            'txns' => $txns, 'byKind' => $byKind, 'months' => $months,
            'isFinance' => $isFinance, 'isHolder' => $isHolder,
            'kinds' => \App\Services\BankTxnClassifier::KINDS,
            'categories' => PettyCashExpense::categories(),
            // (v5.39) دسته‌بندی واریزها + مخاطبین دفترچه برای اتصال تراکنش
            'depositCategories' => \App\Services\ZohalService::DEPOSIT_CATEGORIES,
            'contacts' => \App\Models\PettyCashContact::where('fund_id', $fund->id)->orderBy('name')->get(['id', 'name', 'kind']),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            // (v5.38) هزینه‌های سرجمع این تنخواه — برای «افزودن تراکنش به گروه موجود» و ویرایش گروه
            'groupedExpenses' => PettyCashExpense::where('fund_id', $fund->id)->where('is_grouped', true)
                ->orderByDesc('date')->get(['id', 'title', 'category', 'amount', 'items_count', 'jdate', 'review_status', 'description', 'period_id']),
            'stats' => [
                'total' => $all->count(),
                'deposits' => (int) $all->sum('deposit'),
                'withdrawals' => (int) $all->sum('withdrawal'),
                'assigned' => $all->whereNotNull('expense_id')->count(),
                'categorized' => $all->whereNotNull('deposit_category')->count(),
            ],
        ]);
    }

    /* ═══════════════════════════════════════════════════════════════
     * (v5.39) دسته‌بندی واریزها + دفترچه مخاطبین + استعلام زحل
     * ═══════════════════════════════════════════════════════════════ */

    /** 🏷 ثبت دسته‌بندی/توضیح/مخاطب روی یک تراکنش (واریزی یا برداشتی) —
     * مثال: واریز ۵۰ میلیونی = «حقوق دریافتی» از مخاطب «شرکت فن آوران دریا» با توضیح دلخواه */
    public function classifyTxn(Request $r, \App\Models\BankTransaction $txn)
    {
        $fund = $txn->statement?->fund;
        abort_unless($fund, 404);
        $this->authorizeFund($r, $fund);
        $r->validate([
            'deposit_category' => 'nullable|string|in:' . implode(',', array_keys(\App\Services\ZohalService::DEPOSIT_CATEGORIES)),
            'user_note' => 'nullable|string|max:500',
            'contact_id' => 'nullable|integer',
        ], [], ['deposit_category' => 'دسته‌بندی', 'user_note' => 'توضیحات', 'contact_id' => 'مخاطب']);

        // مخاطب باید متعلق به همین تنخواه باشد
        $contactId = null;
        if ($r->filled('contact_id')) {
            $c = \App\Models\PettyCashContact::where('id', (int) $r->contact_id)->where('fund_id', $fund->id)->first();
            if (!$c) return back()->withErrors(['contact_id' => 'مخاطب انتخابی متعلق به این تنخواه نیست.']);
            $contactId = $c->id;
        }

        $original = $txn->getOriginal();
        $txn->update([
            'deposit_category' => $r->deposit_category ?: null,
            'user_note' => trim((string) $r->user_note) ?: null,
            'contact_id' => $contactId,
            // نام مخاطب انتخابی به‌عنوان نام طرف تراکنش (اگر استعلام نشده باشد)
            'counterparty_name' => $contactId ? \App\Models\PettyCashContact::find($contactId)->name : $txn->counterparty_name,
        ]);
        \App\Services\AuditLogger::updated($txn, $original);
        return back()->with('ok', 'دسته‌بندی و جزئیات تراکنش ثبت شد.');
    }

    /** 👥 (v5.40) هاب دفترچه مخاطبین — آیتم منو: اگر یک تنخواه در دسترس است مستقیم به دفترچه‌اش می‌رود؛
     * اگر چند تنخواه، فهرست انتخاب با شمار مخاطبین و شماره‌های بی‌نام هر کدام */
    public function hubContacts(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        if ($funds->count() === 1) {
            return redirect()->route('pettycash.contacts', $funds->first());
        }
        $fundIds = $funds->pluck('id');
        return view('pettycash.hub-contacts', [
            'funds' => $funds, 'isFinance' => $isFinance,
            'contactCounts' => \App\Models\PettyCashContact::whereIn('fund_id', $fundIds)
                ->selectRaw('fund_id, COUNT(*) as cnt')->groupBy('fund_id')->pluck('cnt', 'fund_id'),
            'unknownCounts' => \App\Models\PettyCashContactNumber::whereIn('fund_id', $fundIds)
                ->whereNull('owner_name')->selectRaw('fund_id, COUNT(*) as cnt')->groupBy('fund_id')->pluck('cnt', 'fund_id'),
            'zohalReady' => \App\Services\ZohalService::isConfigured(),
        ]);
    }

    /** 👥 دفترچه مخاطبین تنخواه — دو بخش: واریزکنندگان به حساب من + دریافت‌کنندگان از من */
    public function contacts(Request $r, PettyCashFund $fund)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);

        $contactsQ = \App\Models\PettyCashContact::where('fund_id', $fund->id)->with('numbers')
            ->withCount('txns')->orderBy('name');
        if (in_array($r->query('kind'), ['payer', 'receiver'])) {
            $contactsQ->whereIn('kind', [$r->query('kind'), 'both']);
        }

        /* شماره‌های بدون نام: استخراج‌شده از صورتحساب‌ها ولی هنوز استعلام/تخصیص نشده */
        $unknownNumbers = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)
            ->whereNull('contact_id')->whereNull('owner_name')->orderByDesc('id')->get();

        /* جمع واریز/برداشت هر مخاطب از تراکنش‌های متصل */
        $sums = \App\Models\BankTransaction::whereNotNull('contact_id')
            ->whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->selectRaw('contact_id, SUM(deposit) as dep, SUM(withdrawal) as wd, COUNT(*) as cnt')
            ->groupBy('contact_id')->get()->keyBy('contact_id');

        return view('pettycash.contacts', [
            'fund' => $fund->load('holder'),
            'contacts' => $contactsQ->paginate(self::perPage($r))->withQueryString(),
            'unknownNumbers' => $unknownNumbers,
            'sums' => $sums,
            'isFinance' => $isFinance, 'isHolder' => $isHolder,
            'zohalReady' => \App\Services\ZohalService::isConfigured(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    /** ➕ افزودن مخاطب به دفترچه (واریزکننده/دریافت‌کننده) + شماره‌های اولیه */
    public function storeContact(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate([
            'name' => 'required|string|max:150',
            'kind' => 'required|in:payer,receiver,both',
            'relation' => 'nullable|string|max:100',
            'mobile' => 'nullable|string|max:15',
            'numbers' => 'nullable|string|max:500', // چند شماره با خط جدید/کاما
        ], [], ['name' => 'نام مخاطب', 'kind' => 'نوع مخاطب', 'numbers' => 'شماره‌ها']);

        $contact = \App\Models\PettyCashContact::create([
            'fund_id' => $fund->id, 'kind' => $r->kind, 'name' => trim($r->name),
            'relation' => $r->relation, 'mobile' => $r->mobile, 'notes' => $r->notes,
        ]);

        // شماره‌های همراه (کارت/شبا/حساب — تشخیص خودکار نوع)
        $added = 0;
        foreach (preg_split('/[\n,،;]+/u', (string) $r->numbers) as $numRaw) {
            $num = \App\Services\ZohalService::normalizeNumber($numRaw);
            if ($num === '') continue;
            $type = \App\Services\ZohalService::detectType($num);
            if (!$type) continue;
            if ($type === 'iban' && preg_match('/^\d{24}$/', $num)) $num = 'IR' . $num;
            $exists = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)
                ->where('number_type', $type)->where('number', $num)->first();
            if ($exists) {
                // شماره قبلاً بدون مخاطب بود → به این مخاطب وصل می‌شود
                if (!$exists->contact_id) { $exists->update(['contact_id' => $contact->id]); $added++; }
                continue;
            }
            \App\Models\PettyCashContactNumber::create([
                'contact_id' => $contact->id, 'fund_id' => $fund->id,
                'number_type' => $type, 'number' => $num,
                'owner_name' => $contact->name, // نام مخاطب به‌عنوان نام اولیه (تا وقتی استعلام دقیق زحل بزند)
                'bank_name' => $type === 'card' ? \App\Services\ZohalService::bankFromCard($num)
                    : ($type === 'iban' ? \App\Services\ZohalService::bankFromIban($num) : null),
            ]);
            $added++;
        }

        \App\Services\AuditLogger::created($contact);
        return back()->with('ok', "مخاطب «{$contact->name}» به دفترچه اضافه شد" . ($added ? " ({$added} شماره ثبت شد)." : '.'));
    }

    /** ✏ ویرایش مخاطب دفترچه */
    public function updateContact(Request $r, PettyCashFund $fund, \App\Models\PettyCashContact $contact)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $contact->fund_id === (int) $fund->id, 404);
        $r->validate([
            'name' => 'required|string|max:150',
            'kind' => 'required|in:payer,receiver,both',
            'relation' => 'nullable|string|max:100',
            'mobile' => 'nullable|string|max:15',
        ], [], ['name' => 'نام مخاطب']);

        $original = $contact->getOriginal();
        $contact->update($r->only(['name', 'kind', 'relation', 'mobile', 'notes']));
        \App\Services\AuditLogger::updated($contact, $original);
        return back()->with('ok', 'مخاطب ویرایش شد.');
    }

    /** 🗑 حذف مخاطب — تراکنش‌های متصل آزاد می‌شوند (نام روی تراکنش می‌ماند) */
    public function destroyContact(Request $r, PettyCashFund $fund, \App\Models\PettyCashContact $contact)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $contact->fund_id === (int) $fund->id, 404);
        $freed = \App\Models\BankTransaction::where('contact_id', $contact->id)->update(['contact_id' => null]);
        \App\Services\AuditLogger::deleted($contact);
        $contact->delete(); // شماره‌ها با nullOnDelete بدون مخاطب می‌مانند (نام صاحب استعلام‌شده حفظ می‌شود)
        return back()->with('ok', 'مخاطب حذف شد' . ($freed ? " — {$freed} تراکنش از او جدا شد." : '.'));
    }

    /** ➕ افزودن شماره کارت/شبا/حساب به یک مخاطب (یا بدون مخاطب برای استعلام بعدی) */
    public function storeContactNumber(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate([
            'number' => 'required|string|max:40',
            'contact_id' => 'nullable|integer',
        ], [], ['number' => 'شماره کارت/شبا']);

        $num = \App\Services\ZohalService::normalizeNumber($r->number);
        $type = \App\Services\ZohalService::detectType($num);
        if (!$type) return back()->withErrors(['number' => 'شماره واردشده کارت ۱۶ رقمی، شبا یا شماره حساب معتبر نیست.']);
        if ($type === 'iban' && preg_match('/^\d{24}$/', $num)) $num = 'IR' . $num;
        if ($type === 'card' && !\App\Services\ZohalService::isValidCard($num)) {
            return back()->withErrors(['number' => 'شماره کارت نامعتبر است (رقم کنترل).']);
        }

        $contactId = null;
        if ($r->filled('contact_id')) {
            $c = \App\Models\PettyCashContact::where('id', (int) $r->contact_id)->where('fund_id', $fund->id)->first();
            if (!$c) return back()->withErrors(['contact_id' => 'مخاطب متعلق به این تنخواه نیست.']);
            $contactId = $c->id;
        }

        $exists = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)
            ->where('number_type', $type)->where('number', $num)->first();
        if ($exists) {
            if ($contactId && !$exists->contact_id) {
                $exists->update(['contact_id' => $contactId]);
                return back()->with('ok', 'شماره موجود به مخاطب انتخابی متصل شد.');
            }
            return back()->withErrors(['number' => 'این شماره قبلاً در دفترچه این تنخواه ثبت شده است.']);
        }

        $newNum = \App\Models\PettyCashContactNumber::create([
            'contact_id' => $contactId, 'fund_id' => $fund->id,
            'number_type' => $type, 'number' => $num,
            'owner_name' => $contactId ? \App\Models\PettyCashContact::find($contactId)->name : null,
            'bank_name' => $type === 'card' ? \App\Services\ZohalService::bankFromCard($num)
                : ($type === 'iban' ? \App\Services\ZohalService::bankFromIban($num) : null),
        ]);
        \App\Services\AuditLogger::created($newNum); // (v5.45) لاگ دائمی
        return back()->with('ok', 'شماره به دفترچه اضافه شد' . ($contactId ? '.' : ' — با «استعلام زحل» نام صاحب آن را دریافت کنید.'));
    }

    /** 🗑 حذف شماره از دفترچه */
    public function destroyContactNumber(Request $r, PettyCashFund $fund, \App\Models\PettyCashContactNumber $number)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $number->fund_id === (int) $fund->id, 404);
        \App\Services\AuditLogger::deleted($number); // (v5.45) لاگ دائمی
        $number->delete();
        return back()->with('ok', 'شماره از دفترچه حذف شد.');
    }

    /** 🔄 جمع‌آوری شماره‌های کارت/شبا طرف مقابل از تراکنش‌های صورتحساب‌های این تنخواه
     * → بخش «شماره‌های بدون نام» برای استعلام گروهی زحل */
    public function collectNumbers(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        /* (v5.41) همگام‌سازی کامل خودکار: جمع‌آوری شماره‌ها + ساخت مخاطب برای دارای‌نام‌ها + ادغام هم‌نام‌ها */
        $s = \App\Services\ContactSyncService::fullSync($fund);
        $parts = [];
        if ($s['collected']) $parts[] = "🔄 {$s['collected']} شماره جدید از تراکنش‌ها استخراج شد";
        if ($s['created']) $parts[] = "👥 {$s['created']} مخاطب خودکار ساخته شد";
        if ($s['linked']) $parts[] = "🔗 {$s['linked']} شماره به مخاطب هم‌نام متصل شد";
        if ($s['txns']) $parts[] = "{$s['txns']} تراکنش به مخاطب وصل شد";
        if ($s['merged']) $parts[] = "🔀 {$s['merged']} مخاطب هم‌نام ادغام شد";
        return back()->with('ok', $parts
            ? implode(' | ', $parts) . ' — شماره‌های بی‌نام را با «استعلام زحل» شناسایی کنید.'
            : 'همه‌چیز همگام است — شماره یا مخاطب جدیدی یافت نشد.');
    }

    /** 👤 (v5.41) پروفایل مخاطب: همه حساب‌ها + وضعیت کامل واریز/دریافت + ریز مراودات مالی */
    public function showContact(Request $r, PettyCashFund $fund, \App\Models\PettyCashContact $contact)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        abort_unless((int) $contact->fund_id === (int) $fund->id, 404);
        $contact->load('numbers');

        /* همه تراکنش‌های این مخاطب (متصل مستقیم یا از طریق شماره‌هایش) */
        $numbers = $contact->numbers->pluck('number')->all();
        $txnsQ = \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->where(fn ($q) => $q->where('contact_id', $contact->id)
                ->when($numbers, fn ($qq) => $qq->orWhereIn('counterparty_no', $numbers)))
            ->orderByDesc('date')->orderByDesc('time');

        /* (v5.43) شفافیت حساب من: هر تراکنش با شماره حساب و بانکِ «حساب من» (از صورتحساب مبدا) */
        $all = (clone $txnsQ)->with('statement:id,account_no,bank_name')
            ->get(['id', 'statement_id', 'deposit', 'withdrawal', 'jdate', 'counterparty_no', 'deposit_category']);

        /* تفکیک به ازای هر شماره حساب/کارت/شبا مخاطب (حساب‌ها تفکیک؛ مراودات یک‌جا) */
        $byNumber = $all->whereNotNull('counterparty_no')->groupBy('counterparty_no')->map(fn ($g) => [
            'count' => $g->count(),
            'deposit' => (int) $g->sum('deposit'),
            'withdrawal' => (int) $g->sum('withdrawal'),
        ]);

        /* (v5.43) تفکیک به ازای «حساب من»: به کدام حساب من واریز کرده / از کدام حساب من پرداخت شده */
        $byMyAccount = $all->groupBy(fn ($t) => $t->statement->account_no ?? '—')->map(fn ($g) => [
            'bank' => $g->first()->statement->bank_name ?? '',
            'count' => $g->count(),
            'deposit' => (int) $g->sum('deposit'),
            'withdrawal' => (int) $g->sum('withdrawal'),
        ]);

        return view('pettycash.contact-show', [
            'fund' => $fund->load('holder'), 'contact' => $contact,
            'txns' => $txnsQ->with('statement:id,account_no,bank_name')->paginate(self::perPage($r))->withQueryString(),
            'byNumber' => $byNumber,
            'byMyAccount' => $byMyAccount,
            'stats' => [
                'count' => $all->count(),
                'deposits' => (int) $all->sum('deposit'),       // جمع واریز او به حساب من
                'withdrawals' => (int) $all->sum('withdrawal'), // جمع پرداخت من به او
                'net' => (int) $all->sum('deposit') - (int) $all->sum('withdrawal'),
            ],
            'depositCategories' => \App\Services\ZohalService::DEPOSIT_CATEGORIES,
            'isFinance' => $isFinance, 'isHolder' => $isHolder,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    /* ═══════════════════════════════════════════════════════════════
     * ⚖ (v5.41) مغایرت‌گیری شارژ دفتری ↔ واریز بانکی
     * ═══════════════════════════════════════════════════════════════ */

    /** صفحه مغایرت‌گیری: تطبیق‌خورده‌ها + شارژهای بی‌واریز + واریزهای بی‌شارژ + سرجمع اختلاف */
    public function reconcile(Request $r, PettyCashFund $fund)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        $report = \App\Services\ChargeReconcileService::report($fund);
        return view('pettycash.reconcile', $report + [
            'fund' => $fund->load('holder'),
            'isFinance' => $isFinance, 'isHolder' => $isHolder,
        ]);
    }

    /** اجرای تطبیق خودکار (مبلغ برابر + بازه ±۳ روز) */
    public function reconcileAuto(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $n = \App\Services\ChargeReconcileService::autoMatch($fund);
        return back()->with('ok', $n
            ? "✅ تطبیق خودکار انجام شد: {$n} شارژ با واریز بانکی هم‌مبلغ (±۳ روز) تطبیق خورد."
            : 'مورد جدیدی برای تطبیق خودکار پیدا نشد — موارد باقی‌مانده را دستی تطبیق دهید یا شارژ جدید ثبت کنید.');
    }

    /** تطبیق دستی: شارژ انتخابی ↔ تراکنش واریزی انتخابی */
    public function reconcileMatch(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate(['charge_id' => 'required|integer', 'txn_id' => 'required|integer'],
            [], ['charge_id' => 'شارژ', 'txn_id' => 'تراکنش واریزی']);

        $charge = PettyCashCharge::where('fund_id', $fund->id)->findOrFail((int) $r->charge_id);
        $txn = \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->findOrFail((int) $r->txn_id);

        $originalCharge = $charge->getOriginal();
        if (!\App\Services\ChargeReconcileService::manualMatch($charge, $txn)) {
            return back()->withErrors(['txn_id' => 'این تراکنش واریزی نیست یا قبلاً به شارژ دیگری تطبیق خورده است.']);
        }
        \App\Services\AuditLogger::updated($charge->fresh(), $originalCharge); // (v5.45) لاگ دائمی تطبیق
        $diff = (int) $txn->deposit - (int) $charge->amount;
        return back()->with('ok', 'تطبیق دستی ثبت شد.' . ($diff !== 0 ? ' ⚠ اختلاف مبلغ: ' . number_format(abs($diff)) . ' ریال (' . ($diff > 0 ? 'واریز بیشتر از شارژ' : 'شارژ بیشتر از واریز') . ') — در گزارش لحاظ شده.' : ''));
    }

    /** لغو تطبیق یک شارژ */
    public function reconcileUnmatch(Request $r, PettyCashFund $fund, PettyCashCharge $charge)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $charge->fund_id === (int) $fund->id, 404);
        // (v5.47) گارد قفل دوره بسته
        if ($charge->period_id) {
            return back()->withErrors(['charge_id' => '🔒 این شارژ عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.']);
        }
        $originalCharge = $charge->getOriginal();
        \App\Services\ChargeReconcileService::unmatch($charge);
        \App\Services\AuditLogger::updated($charge->fresh(), $originalCharge); // (v5.45) لاگ دائمی لغو تطبیق
        return back()->with('ok', 'تطبیق لغو شد — شارژ و واریز دوباره در فهرست‌های بدون تطبیق قرار گرفتند.');
    }

    /** 💰 ثبت یک‌کلیکی واریز بانکی بی‌شارژ به‌عنوان «شارژ تنخواه» + تطبیق خودکار همان لحظه */
    public function reconcileCreateCharge(Request $r, PettyCashFund $fund)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403,
            'ثبت شارژ فقط توسط حسابداری ممکن است.');
        $r->validate(['txn_id' => 'required|integer'], [], ['txn_id' => 'تراکنش واریزی']);

        $txn = \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->where('deposit', '>', 0)->findOrFail((int) $r->txn_id);
        if (PettyCashCharge::where('txn_id', $txn->id)->exists()) {
            return back()->withErrors(['txn_id' => 'این واریز قبلاً به‌عنوان شارژ ثبت/تطبیق شده است.']);
        }
        // (v5.47) گارد دوره بسته
        if ($p = \App\Services\PettyCashSuiteService::dateInClosedPeriod($fund, $txn->jdate)) {
            return back()->withErrors(['txn_id' => "🔒 تاریخ این واریز ({$txn->jdate}) داخل دوره بسته‌شده «{$p->period_label}» است — ابتدا دوره را بازگشایی کنید."]);
        }

        /* 🛡 (v5.49) اتمیک: ساخت شارژ + تطبیق + بازمحاسبه مانده «با هم» */
        $charge = \DB::transaction(function () use ($fund, $txn) {
            $charge = $fund->charges()->create([
                'amount' => (int) $txn->deposit,
                'date' => $txn->date ?: now(),
                'jdate' => $txn->jdate,
                'payment_reference' => $txn->serial ?: $txn->doc_no,
                'notes' => 'ثبت خودکار از مغایرت‌گیری واریز بانکی — ' . mb_substr((string) $txn->description, 0, 150),
                'txn_id' => $txn->id, 'matched_at' => now(), 'match_type' => 'auto',
            ]);
            $fund->recalcBalance();
            return $charge;
        });
        \App\Services\AuditLogger::created($charge);
        return back()->with('ok', '💰 واریز ' . number_format((float) $txn->deposit) . ' ریال به‌عنوان شارژ تنخواه ثبت و همان لحظه تطبیق خورد — مانده بروزرسانی شد.');
    }

    /** 🔍 استعلام زحل — همه شماره‌های بدون نام یا فقط انتخابی‌ها (number_ids[])
     * نتیجه: owner_name + bank_name روی شماره + همگام‌سازی نام روی تراکنش‌های همان شماره */
    public function inquireNumbers(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate(['number_ids' => 'nullable|array', 'number_ids.*' => 'integer']);

        $q = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)->whereIn('number_type', ['card', 'iban']);
        if ($r->filled('number_ids')) {
            $q->whereIn('id', $r->number_ids); // استعلام گزینه‌های دلخواه
        } else {
            $q->whereNull('owner_name'); // استعلام همه بدون نام‌ها
        }
        $numbers = $q->limit(60)->get(); // سقف ایمنی هر درخواست (هزینه API)

        if ($numbers->isEmpty()) {
            return back()->withErrors(['number_ids' => 'شماره‌ای برای استعلام یافت نشد (شماره کارت یا شبا انتخاب/ثبت کنید).']);
        }

        $ok = 0; $fail = 0; $firstError = null;
        foreach ($numbers as $n) {
            $res = \App\Services\ZohalService::inquire($n->number);
            if ($res['ok']) {
                $n->update([
                    'owner_name' => $res['name'],
                    'bank_name' => $res['bank'] ?: $n->bank_name,
                    'inquiry_status' => 'ok', 'inquiry_message' => null, 'inquired_at' => now(),
                ]);
                // همگام‌سازی نام صاحب روی همه تراکنش‌های همین شماره (ستون «نام صاحب شماره کارت / شماره شبا»)
                \App\Models\BankTransaction::whereHas('statement', fn ($qq) => $qq->where('fund_id', $fund->id))
                    ->where('counterparty_no', $n->number)
                    ->update(['counterparty_name' => $res['name']]);
                $ok++;
            } else {
                $n->update(['inquiry_status' => 'failed', 'inquiry_message' => mb_substr($res['message'], 0, 300)]);
                $fail++;
                $firstError = $firstError ?: $res['message'];
            }
        }

        /* (v5.41) پس از استعلام موفق: ساخت خودکار مخاطب برای شماره‌های دارای نام
         * + ادغام همه حساب‌های هم‌نام زیر «مخاطب اصلی» (تمام مراودات یک شخص یک‌جا) */
        $sync = ['created' => 0, 'linked' => 0, 'txns' => 0, 'merged' => 0];
        if ($ok) {
            $auto = \App\Services\ContactSyncService::autoCreateContacts($fund);
            $sync['created'] = $auto['created']; $sync['linked'] = $auto['linked']; $sync['txns'] = $auto['txns'];
            $sync['merged'] = \App\Services\ContactSyncService::mergeByName($fund);
        }

        $msg = "استعلام زحل انجام شد: {$ok} موفق" . ($fail ? " | {$fail} ناموفق" : '');
        if ($sync['created']) $msg .= " | 👥 {$sync['created']} مخاطب جدید خودکار ساخته شد";
        if ($sync['linked']) $msg .= " | 🔗 {$sync['linked']} شماره به مخاطب هم‌نام موجود متصل شد";
        if ($sync['txns']) $msg .= " | {$sync['txns']} تراکنش به مخاطب وصل شد";
        if ($sync['merged']) $msg .= " | 🔀 {$sync['merged']} مخاطب تکراری هم‌نام ادغام شد";
        if ($fail && $firstError) $msg .= " — {$firstError}";
        return $ok ? back()->with('ok', $msg) : back()->withErrors(['number_ids' => $msg]);
    }

    /** ✏ ثبت/اصلاح دستی نام صاحب شماره (وقتی استعلام ممکن نیست) + اتصال به مخاطب */
    public function updateContactNumber(Request $r, PettyCashFund $fund, \App\Models\PettyCashContactNumber $number)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $number->fund_id === (int) $fund->id, 404);
        $r->validate([
            'owner_name' => 'nullable|string|max:150',
            'contact_id' => 'nullable|integer',
        ], [], ['owner_name' => 'نام صاحب']);

        $contactId = null;
        if ($r->filled('contact_id')) {
            $c = \App\Models\PettyCashContact::where('id', (int) $r->contact_id)->where('fund_id', $fund->id)->first();
            if (!$c) return back()->withErrors(['contact_id' => 'مخاطب متعلق به این تنخواه نیست.']);
            $contactId = $c->id;
        }

        $originalNum = $number->getOriginal();
        $number->update([
            'owner_name' => trim((string) $r->owner_name) ?: null,
            'contact_id' => $contactId ?: $number->contact_id,
        ]);
        \App\Services\AuditLogger::updated($number, $originalNum); // (v5.45) لاگ دائمی
        if ($number->owner_name) {
            \App\Models\BankTransaction::whereHas('statement', fn ($qq) => $qq->where('fund_id', $fund->id))
                ->where('counterparty_no', $number->number)
                ->update(['counterparty_name' => $number->owner_name]);
        }
        /* (v5.41) ثبت نام دستی هم مثل استعلام: ساخت خودکار مخاطب + ادغام هم‌نام‌ها */
        $extra = '';
        if ($number->owner_name && !$number->contact_id) {
            $auto = \App\Services\ContactSyncService::autoCreateContacts($fund);
            $merged = \App\Services\ContactSyncService::mergeByName($fund);
            if ($auto['created']) $extra = ' — 👥 مخاطب «' . \App\Services\ContactSyncService::normName($number->owner_name) . '» خودکار ساخته شد.';
            elseif ($auto['linked']) $extra = ' — 🔗 شماره به مخاطب هم‌نام موجود متصل شد.';
            if ($merged) $extra .= " (🔀 {$merged} تکراری ادغام شد)";
        }
        return back()->with('ok', 'اطلاعات شماره بروزرسانی شد' . ($extra ?: '.'));
    }

    /** ✏ (v5.42) ویرایش مشخصات صورتحساب ثبت‌شده: بانک / شماره حساب / نام صاحب حساب */
    public function updateStatement(Request $r, PettyCashFund $fund, \App\Models\BankStatement $statement)
    {
        $this->authorizeFund($r, $fund);
        abort_unless($statement->fund_id === $fund->id, 404);
        $r->validate([
            'bank_name' => 'required|string|max:100',
            'account_no' => 'required|string|max:40',
            'holder_name' => 'nullable|string|max:150',
        ], [], ['bank_name' => 'نام بانک', 'account_no' => 'شماره حساب', 'holder_name' => 'نام صاحب حساب']);

        $accNo = \App\Services\BankTxnClassifier::normKey($r->account_no);
        if (!$accNo) return back()->withErrors(['account_no' => 'شماره حساب باید شامل ارقام باشد.']);

        $original = $statement->getOriginal();
        $statement->update(['bank_name' => \App\Models\BankAccount::normalizeBankName($r->bank_name), 'account_no' => $accNo, 'holder_name' => $r->holder_name]); // (v5.45) نام واحد
        \App\Services\AuditLogger::updated($statement, $original);
        return back()->with('ok', 'مشخصات صورتحساب ویرایش شد — تغییرات در تاریخچه ثبت گردید.'
            . ($original['account_no'] !== $accNo ? ' ⚠ توجه: تغییر شماره حساب روی مغایرت‌گیری بین‌فرمتیِ درون‌ریزی‌های بعدی اثر دارد.' : ''));
    }

    /** 🧹 (v5.42) هسته مشترک حذف کامل یک صورتحساب — با آزادسازی/بازمحاسبه همه وابستگی‌ها:
     * هزینه‌های سرجمع متصل (بازمحاسبه یا حذف هزینه خالی) + لغو تطبیق شارژها + حذف تراکنش‌ها */
    private function purgeStatement(\App\Models\BankStatement $statement, PettyCashFund $fund): array
    {
        $txnIds = $statement->transactions()->pluck('id');

        // (v5.47) گارد قفل دوره: اگر هزینه سرجمع متصل یا شارژ تطبیق‌خورده‌ای عضو دوره بسته است، حذف ممنوع
        $lockedExp = PettyCashExpense::whereIn('id', $statement->transactions()->whereNotNull('expense_id')->pluck('expense_id'))
            ->whereNotNull('period_id')->count();
        $lockedChg = PettyCashCharge::whereIn('txn_id', $txnIds)->whereNotNull('period_id')->count();
        if ($lockedExp || $lockedChg) {
            throw new \RuntimeException('🔒 ' . ($lockedExp ? "{$lockedExp} هزینه متصل" : '') . ($lockedExp && $lockedChg ? ' و ' : '')
                . ($lockedChg ? "{$lockedChg} شارژ تطبیق‌خورده" : '') . ' به این صورتحساب عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.');
        }

        /* 🛡 (v5.49) اتمیک: جداسازی هزینه‌ها + لغو تطبیق شارژها + حذف تراکنش‌ها و صورتحساب
         * همگی «با هم» — قطع وسط کار، صورتحساب نیمه‌حذف (تراکنش‌های یتیم/هزینه ناهمگام) نمی‌گذارد. */
        return \DB::transaction(function () use ($statement, $fund, $txnIds) {

        /* ۱) هزینه‌های سرجمع متصل: تراکنش‌های این صورتحساب جدا می‌شوند؛
         *    هزینه اگر قلم دیگری (از صورتحساب دیگر) دارد بازمحاسبه، وگرنه حذف می‌شود */
        $expIds = $statement->transactions()->whereNotNull('expense_id')->pluck('expense_id')->unique();
        $expDeleted = 0; $expResynced = 0;
        foreach ($expIds as $eid) {
            $expense = PettyCashExpense::find($eid);
            if (!$expense) continue;
            \App\Models\BankTransaction::whereIn('id', $txnIds)->where('expense_id', $eid)
                ->update(['expense_id' => null, 'status' => 'pending', 'link_type' => null, 'link_id' => null]);
            // (v5.44) اقلام دستی هم قلم محسوب می‌شوند — هزینه فقط وقتی حذف می‌شود که کاملاً خالی بماند
            $remaining = \App\Models\BankTransaction::where('expense_id', $eid)->count()
                + $expense->items()->whereNull('txn_id')->count();
            if ($remaining === 0) {
                \App\Services\AuditLogger::deleted($expense);
                $expense->items()->delete();
                $expense->delete();
                $expDeleted++;
            } else {
                if ($expense->review_status !== 'pending') $expense->update(['review_status' => 'pending']);
                $this->resyncGroupedExpense($expense);
                $expResynced++;
            }
        }

        /* ۲) لغو تطبیق شارژهای مغایرت‌گیری متصل به تراکنش‌های این صورتحساب */
        $unmatched = PettyCashCharge::whereIn('txn_id', $txnIds)
            ->update(['txn_id' => null, 'matched_at' => null, 'match_type' => null]);

        /* ۳) حذف تراکنش‌ها و خود صورتحساب */
        $txnCount = $statement->transactions()->count();
        $statement->transactions()->delete();
        \App\Services\AuditLogger::deleted($statement);
        $statement->delete();
        $fund->recalcBalance();

        return ['txns' => $txnCount, 'exp_deleted' => $expDeleted, 'exp_resynced' => $expResynced, 'unmatched' => $unmatched];
        }); // پایان تراکنش اتمیک v5.49
    }

    /** پیام خلاصه نتیجه حذف صورتحساب */
    private function purgeMessage(array $res): string
    {
        $msg = "صورتحساب و {$res['txns']} تراکنش آن کامل حذف شد";
        if ($res['exp_deleted']) $msg .= " | 🗑 {$res['exp_deleted']} هزینه سرجمعِ فقط-از-این-صورتحساب حذف و مانده اصلاح شد";
        if ($res['exp_resynced']) $msg .= " | 🔧 {$res['exp_resynced']} هزینه سرجمع دارای اقلام دیگر، بازمحاسبه و به صف بازبینی برگشت";
        if ($res['unmatched']) $msg .= " | ⚖ تطبیق {$res['unmatched']} شارژ مغایرت‌گیری لغو شد";
        return $msg . '.';
    }

    /** حذف صورتحساب — (v5.42) بدون هزینه متصل مستقیم؛ با هزینه متصل نیاز به تایید force (شفافیت کامل) */
    public function destroyStatement(Request $r, PettyCashFund $fund, \App\Models\BankStatement $statement)
    {
        $this->authorizeFund($r, $fund);
        abort_unless($statement->fund_id === $fund->id, 404);

        $linkedCount = $statement->transactions()->whereNotNull('expense_id')->count();
        if ($linkedCount > 0 && !$r->boolean('force')) {
            return back()->withErrors(['file' => "{$linkedCount} تراکنش این صورتحساب به هزینه سرجمع متصل است — برای حذف کامل، گزینه «حذف کامل با وابستگی‌ها» را تایید کنید (هزینه‌های فقط-از-این-صورتحساب حذف و بقیه بازمحاسبه می‌شوند)."]);
        }

        try {
            $res = $this->purgeStatement($statement, $fund);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]); // (v5.47) قفل دوره بسته
        }
        return redirect()->route('pettycash.show', $fund)->with('ok', $this->purgeMessage($res));
    }

    /** 🗑 (v5.42) حذف گروهی صورتحساب‌های انتخابی از هاب — با همان منطق حذف کامل امن */
    public function bulkDestroyStatements(Request $r)
    {
        $r->validate([
            'statement_ids' => 'required|array|min:1',
            'statement_ids.*' => 'integer',
        ], [], ['statement_ids' => 'صورتحساب‌های انتخابی']);

        [$funds] = $this->accessibleFunds($r);
        $fundIds = $funds->pluck('id');

        $deleted = 0; $skipped = []; $totals = ['txns' => 0, 'exp_deleted' => 0, 'exp_resynced' => 0, 'unmatched' => 0];
        foreach (\App\Models\BankStatement::whereIn('id', $r->statement_ids)->whereIn('fund_id', $fundIds)->get() as $st) {
            $fund = PettyCashFund::find($st->fund_id);
            if (!$fund) continue;
            try {
                $res = $this->purgeStatement($st, $fund);
            } catch (\RuntimeException $e) {
                $skipped[] = "#{$st->id} ({$st->original_name}): " . $e->getMessage(); // (v5.47) قفل دوره
                continue;
            }
            foreach ($totals as $k => $v) $totals[$k] += $res[$k];
            $deleted++;
        }
        if (!$deleted && !$skipped) return back()->withErrors(['statement_ids' => 'هیچ صورتحساب در دسترسی برای حذف انتخاب نشده.']);
        if (!$deleted && $skipped) return back()->withErrors(['statement_ids' => implode(' | ', $skipped)]);

        return back()->with('ok', "🗑 {$deleted} صورتحساب با {$totals['txns']} تراکنش کامل حذف شد"
            . ($totals['exp_deleted'] ? " | {$totals['exp_deleted']} هزینه سرجمع حذف" : '')
            . ($totals['exp_resynced'] ? " | {$totals['exp_resynced']} هزینه بازمحاسبه" : '')
            . ($totals['unmatched'] ? " | تطبیق {$totals['unmatched']} شارژ لغو" : '')
            . ($skipped ? ' | 🔒 ردشده به‌دلیل دوره بسته: ' . implode(' ؛ ', $skipped) : '') . ' — مانده تنخواه‌ها اصلاح شد.');
    }

    /* ═══════════════════════════════════════════════════════════════
     * 🤖 (v5.45) ربات ثبت هزینه تنخواه — مدیریت کامل در بخش تنخواه
     * ═══════════════════════════════════════════════════════════════ */

    /** صفحه «ربات ثبت هزینه» در منوی تنخواه‌گردان: تنظیمات وبهوک/توکن‌ها + وضعیت عضویت تنخواه‌داران + آخرین ثبت‌های رباتی */
    public function botSettings(Request $r)
    {
        abort_unless($r->user()?->hasPermission('pettycash.manage') || $r->user()?->hasPermission('finance.*'), 403);

        $holders = PettyCashFund::where('status', 'active')->with('holder.botRegistrations')->get()
            ->pluck('holder')->filter()->unique('id')->values();

        return view('pettycash.bot-settings', [
            'settings' => [
                'petty_bot_webhook_token' => \App\Models\AppSetting::get('petty_bot_webhook_token', ''),
                'telegram_bot_token' => \App\Models\AppSetting::get('telegram_bot_token', ''),
                'bale_bot_token' => \App\Models\AppSetting::get('bale_bot_token', ''),
                'rubika_bot_token' => \App\Models\AppSetting::get('rubika_bot_token', ''),
                'telegram_bot_link' => \App\Models\AppSetting::get('telegram_bot_link', ''),
                'bale_bot_link' => \App\Models\AppSetting::get('bale_bot_link', ''),
                'rubika_bot_link' => \App\Models\AppSetting::get('rubika_bot_link', ''),
                'petty_bot_enabled' => \App\Models\AppSetting::get('petty_bot_enabled', '1'),
            ],
            'holders' => $holders,
            'recentBotExpenses' => PettyCashExpense::with('fund.holder')
                ->whereIn('via', ['telegram', 'bale', 'rubika'])->orderByDesc('id')->limit(15)->get(),
            'smsConfigured' => \App\Services\NotificationService::smsConfigured(),
        ]);
    }

    /** ذخیره تنظیمات ربات ثبت هزینه (از بخش تنخواه — مدیریت کامل) */
    public function saveBotSettings(Request $r)
    {
        abort_unless($r->user()?->hasPermission('pettycash.manage') || $r->user()?->hasPermission('finance.*'), 403);
        $r->validate(['petty_bot_webhook_token' => 'nullable|string|max:120'], [], ['petty_bot_webhook_token' => 'کلید وبهوک']);

        foreach (['petty_bot_webhook_token', 'telegram_bot_token', 'bale_bot_token', 'rubika_bot_token',
                  'telegram_bot_link', 'bale_bot_link', 'rubika_bot_link'] as $k) {
            \App\Models\AppSetting::set($k, trim((string) $r->input($k, '')));
        }
        \App\Models\AppSetting::set('petty_bot_enabled', $r->boolean('petty_bot_enabled') ? '1' : '0');
        \App\Services\AuditLogger::created(new \App\Models\AppSetting(['key' => '__petty_bot_settings', 'value' => 'saved']));
        return back()->with('ok', 'تنظیمات ربات ثبت هزینه تنخواه ذخیره شد'
            . ($r->boolean('petty_bot_enabled') ? '.' : ' — ⛔ ربات غیرفعال شد (وبهوک‌ها پاسخ نمی‌دهند).'));
    }

    /* ═══════════════════════════════════════════════════════════════
     * 🚀 (v5.46) مجموعه کامل: داشبورد + بستن دوره + الگوها + هشدار + GL + OCR + خروجی حسابداری
     * ═══════════════════════════════════════════════════════════════ */

    /** 📊 داشبورد تنخواه: روند ماهانه، سهم دسته‌ها، مقایسه تنخواه‌ها، مخاطبین پرمراوده */
    public function dashboard(Request $r)
    {
        [$funds, $isFinance] = $this->accessibleFunds($r);
        return view('pettycash.dashboard', \App\Services\PettyCashSuiteService::dashboardData($funds->pluck('id')) + [
            'isFinance' => $isFinance,
            'periodsCount' => \App\Models\PettyCashPeriod::whereIn('fund_id', $funds->pluck('id'))->count(),
        ]);
    }

    /** 🔔 اجرای دستی هشدارها (مانده کم + هزینه‌های معطل) — دکمه در داشبورد */
    public function runAlerts(Request $r)
    {
        abort_unless($r->user()?->hasPermission('pettycash.manage') || $r->user()?->hasPermission('finance.*'), 403);
        $res = \App\Services\PettyCashSuiteService::runAlerts();
        return back()->with('ok', $res['alerts']
            ? '🔔 ' . count($res['alerts']) . ' هشدار ارسال شد: ' . collect($res['alerts'])->pluck('fund')->implode('، ')
            : "بررسی {$res['checked']} تنخواه — هشداری لازم نبود (یا در ۲۴ ساعت اخیر ارسال شده).");
    }

    /** 🔒 صفحه بستن دوره: انتخاب دوره + پیش‌نمایش ارقام + فهرست دوره‌های بسته */
    public function periods(Request $r, PettyCashFund $fund)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        $preview = null;
        if ($r->filled('mode') && $r->filled('jyear') && $r->filled('part')) {
            $mode = in_array($r->query('mode'), ['month', 'quarter', 'year']) ? $r->query('mode') : 'month';
            $preview = \App\Services\PettyCashSuiteService::periodPreview($fund, $mode, (int) $r->query('jyear'), (int) $r->query('part'));
            $preview['mode'] = $mode; $preview['jyear'] = (int) $r->query('jyear'); $preview['part'] = (int) $r->query('part');
        }
        return view('pettycash.periods', [
            'fund' => $fund->load('holder'),
            'periods' => \App\Models\PettyCashPeriod::where('fund_id', $fund->id)->with('closedBy')->orderByDesc('to_jdate')->get(),
            'preview' => $preview,
            'isFinance' => $isFinance,
            'currentJYear' => (int) \Morilog\Jalali\Jalalian::now()->getYear(),
            'months' => \App\Services\BankTxnClassifier::MONTHS,
            'quarters' => \App\Services\BankTxnClassifier::QUARTERS,
        ]);
    }

    /** بستن دوره (حسابداری) — با پیش‌شرط نبود هزینه در انتظار */
    public function closePeriod(Request $r, PettyCashFund $fund)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403,
            'بستن دوره فقط توسط حسابداری ممکن است.');
        $r->validate([
            'mode' => 'required|in:month,quarter,year',
            'jyear' => 'required|integer|min:1390|max:1450',
            'part' => 'required|integer|min:1|max:12',
        ], [], ['jyear' => 'سال', 'part' => 'ماه/فصل']);
        try {
            $period = \App\Services\PettyCashSuiteService::closePeriod(
                $fund, $r->mode, (int) $r->jyear, (int) $r->part, $r->user()->id, $r->notes);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['mode' => $e->getMessage()]);
        }
        return back()->with('ok', "🔒 دوره «{$period->period_label}» بسته شد — مانده انتقالی: "
            . number_format((float) $period->closing_balance) . " ریال | {$period->expenses_count} هزینه و {$period->charges_count} شارژ قفل شدند.");
    }

    /** بازگشایی دوره (حسابداری — برای اصلاح) */
    public function reopenPeriod(Request $r, PettyCashFund $fund, \App\Models\PettyCashPeriod $period)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403);
        abort_unless((int) $period->fund_id === (int) $fund->id, 404);
        $label = $period->period_label;
        try {
            \App\Services\PettyCashSuiteService::reopenPeriod($period);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['mode' => $e->getMessage()]); // (v5.47) گارد زنجیره دوره‌ها
        }
        return back()->with('ok', "دوره «{$label}» بازگشایی شد — رکوردها از قفل خارج شدند (پس از اصلاح دوباره ببندید).");
    }

    /** 🖨 صورت وضعیت رسمی یک دوره بسته (چاپی) */
    public function printPeriod(Request $r, PettyCashFund $fund, \App\Models\PettyCashPeriod $period)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $period->fund_id === (int) $fund->id, 404);
        return view('pettycash.period-print', [
            'fund' => $fund->load('holder'), 'period' => $period->load('closedBy'),
            'expenses' => $period->expenses()->orderBy('jdate')->get(),
            'charges' => $period->charges()->orderBy('jdate')->get(),
        ]);
    }

    /** 📋 الگوهای هزینه تکرارشونده — فهرست/افزودن */
    public function templates(Request $r, PettyCashFund $fund)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        return view('pettycash.templates', [
            'fund' => $fund->load('holder'),
            'templates' => \App\Models\PettyCashTemplate::where('fund_id', $fund->id)->with('contact')
                ->orderByDesc('use_count')->orderBy('title')->get(),
            'contacts' => \App\Models\PettyCashContact::where('fund_id', $fund->id)->orderBy('name')->get(['id', 'name']),
            'categories' => PettyCashExpense::categories(),
            'isFinance' => $isFinance,
        ]);
    }

    public function storeTemplate(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate([
            'title' => 'required|string|max:200',
            'amount' => 'nullable|numeric|min:0',
            'category' => 'nullable|string|max:60',
            'contact_id' => 'nullable|integer',
        ], [], ['title' => 'عنوان الگو']);
        if ($r->filled('contact_id') && !\App\Models\PettyCashContact::where('id', (int) $r->contact_id)->where('fund_id', $fund->id)->exists()) {
            return back()->withErrors(['contact_id' => 'مخاطب متعلق به این تنخواه نیست.']);
        }
        $tpl = \App\Models\PettyCashTemplate::create([
            'fund_id' => $fund->id, 'title' => $r->title, 'category' => $r->category ?: null,
            'amount' => (int) ($r->amount ?: 0), 'contact_id' => $r->contact_id ?: null,
            'description' => $r->description, 'active' => true,
        ]);
        \App\Services\AuditLogger::created($tpl);
        return back()->with('ok', "الگوی «{$tpl->title}» ساخته شد — از این پس با یک کلیک ثبت می‌شود.");
    }

    public function updateTemplate(Request $r, PettyCashFund $fund, \App\Models\PettyCashTemplate $template)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $template->fund_id === (int) $fund->id, 404);
        $r->validate(['title' => 'required|string|max:200', 'amount' => 'nullable|numeric|min:0'], [], ['title' => 'عنوان الگو']);
        $original = $template->getOriginal();
        $template->update([
            'title' => $r->title, 'category' => $r->category ?: null,
            'amount' => (int) ($r->amount ?: 0), 'description' => $r->description,
            'active' => $r->boolean('active'),
        ]);
        \App\Services\AuditLogger::updated($template, $original);
        return back()->with('ok', 'الگو ویرایش شد.');
    }

    public function destroyTemplate(Request $r, PettyCashFund $fund, \App\Models\PettyCashTemplate $template)
    {
        $this->authorizeFund($r, $fund);
        abort_unless((int) $template->fund_id === (int) $fund->id, 404);
        \App\Services\AuditLogger::deleted($template);
        $template->delete();
        return back()->with('ok', 'الگو حذف شد.');
    }

    /** ⚡ ثبت هزینه یک‌کلیکی از الگو (مبلغ قابل اصلاح در همان فرم) */
    public function useTemplate(Request $r, PettyCashFund $fund, \App\Models\PettyCashTemplate $template)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        abort_unless((int) $template->fund_id === (int) $fund->id, 404);
        $amount = (int) ($r->input('amount') ?: $template->amount);
        if ($amount < 1000) return back()->withErrors(['amount' => 'مبلغ الگو تعیین نشده — مبلغ را وارد کنید (حداقل ۱۰۰۰ ریال).']);

        // (v5.47) گارد دوره بسته (تاریخ امروز به‌ندرت داخل دوره بسته است ولی برای سال‌های بسته‌شده کامل ممکن است)
        if ($p = \App\Services\PettyCashSuiteService::dateInClosedPeriod($fund, \Morilog\Jalali\Jalalian::now()->format('Y/m/d'))) {
            return back()->withErrors(['amount' => "🔒 تاریخ امروز داخل دوره بسته‌شده «{$p->period_label}» است — دوره را بازگشایی کنید."]);
        }
        $expense = $fund->expenses()->create([
            'title' => $template->title,
            'category' => $template->category,
            'amount' => $amount,
            'date' => now(), 'jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
            'description' => trim(($template->description ? $template->description . "\n" : '') . 'ثبت از الگوی تکرارشونده (v5.46)'),
            'review_status' => 'pending',
            'reviewer_id' => $fund->default_reviewer_id,
            'via' => 'template',
        ]);
        $template->increment('use_count');
        $fund->recalcBalance();
        \App\Services\AuditLogger::created($expense);
        return back()->with('ok', "⚡ هزینه «{$template->title}» به مبلغ " . number_format($amount) . ' ریال از الگو ثبت شد و در صف بررسی است.');
    }

    /** 📒 صدور سند حسابداری (GL) از هزینه تاییدشده — دکمه در دفتر هزینه‌ها */
    public function postExpenseGl(Request $r, PettyCashExpense $expense)
    {
        abort_unless($r->user()?->hasPermission('finance.*') || $r->user()?->hasPermission('pettycash.manage'), 403,
            'صدور سند فقط توسط حسابداری ممکن است.');
        try {
            $entry = \App\Services\PettyCashSuiteService::postExpenseToGl($expense);
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            return back()->withErrors(['title' => $e->getMessage()]);
        }
        return back()->with('ok', "📒 سند حسابداری #{$entry->no} صادر شد: بدهکار «هزینه» / بستانکار «تنخواه‌گردان ۱۱۰۴» به مبلغ "
            . number_format((float) $expense->amount) . ' ریال — در دفتر کل قابل مشاهده است.');
    }

    /** 🔍 OCR متن رسید: استخراج مبلغ/تاریخ (AJAX از فرم ثبت هزینه) */
    public function ocrReceipt(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate(['text' => 'required|string|max:2000'], [], ['text' => 'متن رسید']);
        return response()->json(\App\Services\PettyCashSuiteService::ocrReceiptText($r->text));
    }

    /** 📤 خروجی استاندارد حسابداری (اکسل قابل ورود به نرم‌افزارهای حسابداری):
     * ستون‌ها: ردیف/تاریخ/شرح/کد حساب/بدهکار/بستانکار — از هزینه‌های تاییدشده بازه */
    public function exportAccounting(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $expenses = $fund->expenses()->where('review_status', 'approved')
            ->when($r->query('from'), fn ($q) => $q->where('jdate', '>=', $r->query('from')))
            ->when($r->query('to'), fn ($q) => $q->where('jdate', '<=', $r->query('to') . 'z'))
            ->orderBy('jdate')->get();

        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('سند حسابداری تنخواه');
        $sheet->fromArray(['ردیف', 'تاریخ', 'شرح', 'کد حساب', 'نام حساب', 'بدهکار (ریال)', 'بستانکار (ریال)'], null, 'A1');
        $row = 2; $i = 1; $total = 0;
        foreach ($expenses as $e) {
            $code = \App\Services\PettyCashSuiteService::CATEGORY_GL[$e->category] ?? '5105';
            $sheet->fromArray([$i++, $e->jdate, "هزینه تنخواه #{$e->id} — {$e->title}", $code,
                'هزینه ' . ($e->category ?: 'عمومی'), (int) $e->amount, 0], null, 'A' . $row++);
            $total += (int) $e->amount;
        }
        // سطر بستانکار تجمیعی تنخواه
        $sheet->fromArray([$i, '', 'بستانکار: تنخواه‌گردان — ' . $fund->name, '1104', 'پیش‌پرداخت‌ها و تنخواه‌گردان', 0, $total], null, 'A' . $row++);
        $sheet->fromArray(['', '', 'جمع (تراز)', '', '', $total, $total], null, 'A' . $row);
        foreach (range('A', 'G') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

        $file = storage_path('app/petty-accounting-' . $fund->id . '.xlsx');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($file);
        return response()->download($file, 'سند-حسابداری-تنخواه-' . $fund->id . '.xlsx')->deleteFileAfterSend(true);
    }

    /** 👥 (v5.42) استخراج مخاطبین از یک صورتحساب با یک دکمه:
     * بررسی کامل تراکنش‌ها ← ثبت شماره‌های کارت/شبا/حساب در دفترچه ← ساخت خودکار مخاطبِ نام‌دارها
     * ← ادغام هم‌نام‌ها ← هدایت به دفترچه (ناشناس‌ها با دکمه استعلام تکی/انتخابی/همه) */
    public function extractContacts(Request $r, PettyCashFund $fund, \App\Models\BankStatement $statement)
    {
        $this->authorizeFund($r, $fund);
        abort_unless($statement->fund_id === $fund->id, 404);

        $s = \App\Services\ContactSyncService::fullSync($fund);
        $unknown = \App\Models\PettyCashContactNumber::where('fund_id', $fund->id)
            ->whereNull('owner_name')->count();

        $parts = ['👥 بررسی کامل صورتحساب انجام شد'];
        if ($s['collected']) $parts[] = "{$s['collected']} شماره کارت/شبا/حساب جدید از تراکنش‌ها استخراج شد";
        if ($s['created']) $parts[] = "{$s['created']} مخاطب نام‌دار خودکار ساخته شد";
        if ($s['linked']) $parts[] = "{$s['linked']} شماره به مخاطب هم‌نام موجود متصل شد";
        if ($s['txns']) $parts[] = "{$s['txns']} تراکنش به مخاطب وصل شد";
        if ($s['merged']) $parts[] = "🔀 {$s['merged']} مخاطب هم‌نام ادغام شد";
        $msg = implode(' | ', $parts);
        $msg .= $unknown
            ? " — 🔍 {$unknown} شماره بدون نام باقی است: با دکمه «استعلام» تکی، انتخابی یا «استعلام همه» نامشان را از زحل بگیرید."
            : ' — همه شماره‌ها نام‌دار و مخاطب‌دار هستند ✓';

        return redirect()->route('pettycash.contacts', $fund)->with('ok', $msg);
    }

    /** 🧾 ثبت «هزینه سرجمع» از چند تراکنش انتخابی صورتحساب
     * مثال: ۱۰ خرید بنزین → یک هزینه ۳۰۰ هزار تومانی «بنزین» + لیست ریز ۱۰ قلم */
    public function storeGroupedExpense(Request $r, PettyCashFund $fund)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        $r->validate([
            'title' => 'required|string|max:200',
            'category' => 'nullable|string|max:60',
            'txn_ids' => 'required|array|min:1',
            'txn_ids.*' => 'integer',
            'description' => 'nullable|string|max:1000',
        ], [], ['title' => 'عنوان هزینه', 'txn_ids' => 'تراکنش‌های انتخابی']);

        // فقط تراکنش‌های برداشتی صورتحساب‌های همین تنخواه + هنوز به هزینه‌ای وصل نشده
        $txns = \App\Models\BankTransaction::whereIn('id', $r->txn_ids)
            ->whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->whereNull('expense_id')
            ->where('withdrawal', '>', 0)
            ->orderBy('date')->orderBy('time')->get();

        if ($txns->isEmpty()) {
            return back()->withErrors(['txn_ids' => 'هیچ تراکنش برداشتی معتبری انتخاب نشده (تراکنش‌های واریزی یا قبلاً ثبت‌شده قابل انتخاب نیستند).']);
        }

        $total = (int) $txns->sum('withdrawal');
        $first = $txns->first();
        $last = $txns->last();

        // (v5.47) گارد دوره بسته: هزینه سرجمع با تاریخ داخل دوره بسته ثبت نشود
        if ($p = \App\Services\PettyCashSuiteService::dateInClosedPeriod($fund, $last->jdate)) {
            return back()->withErrors(['txn_ids' => "🔒 تاریخ تراکنش‌های انتخابی ({$last->jdate}) داخل دوره بسته‌شده «{$p->period_label}» است — ابتدا دوره را بازگشایی کنید."]);
        }

        /* 🛡 (v5.49) اتمیک: هزینه + ریز اقلام + اتصال دوطرفه تراکنش‌ها «با هم» ثبت می‌شوند —
         * قطع اتصال وسط کار، هزینه بدون قلم یا تراکنش نیمه‌متصل نمی‌سازد. */
        $expense = \DB::transaction(function () use ($r, $fund, $txns, $total, $first, $last) {
            $expense = $fund->expenses()->create([
                'title' => $r->title,
                'category' => $r->category,
                'amount' => $total,
                'date' => $last->date ?: now(),
                'jdate' => $last->jdate,
                'description' => trim(($r->description ? $r->description . "\n" : '')
                    . "سرجمع {$txns->count()} تراکنش بانکی از {$first->jdate} تا {$last->jdate}"),
                'review_status' => 'pending',
                'reviewer_id' => $fund->default_reviewer_id, // (v5.38) ارجاع خودکار به بازبین پیش‌فرض تنخواه
                'is_grouped' => true,
                'items_count' => $txns->count(),
                'via' => 'bank_import',
            ]);

            // ریز اقلام + اتصال دوطرفه تراکنش‌ها — (v5.32) «عنوان هزینه‌کرد» کاربر بر شرح بانک مقدم است
            foreach ($txns as $i => $t) {
                $expense->items()->create([
                    'jdate' => $t->jdate, 'time' => $t->time,
                    'description' => $t->label ?: ($t->description ?: ($t->kindLabel() . ($t->doc_no ? " — سند {$t->doc_no}" : ''))),
                    'amount' => (int) $t->withdrawal,
                    'txn_id' => $t->id, 'sort' => $i,
                ]);
                $t->update(['expense_id' => $expense->id, 'status' => 'linked', 'link_type' => 'pettycash', 'link_id' => $fund->id]);
            }
            return $expense;
        });

        $fund->recalcBalance();
        \App\Services\AuditLogger::created($expense);

        return back()->with('ok', "هزینه سرجمع «{$r->title}» با {$txns->count()} قلم به مبلغ " . number_format($total)
            . ' ریال ثبت شد — ریز اقلام از دکمه «🧾 ریز اقلام» قابل چاپ و ضمیمه است.');
    }

    /* ═══════════════════════════════════════════════════════════════
     * (v5.38) ویرایش تخصیص تراکنش ↔ هزینه سرجمع — پس از ثبت هم قابل تغییر
     * ═══════════════════════════════════════════════════════════════ */

    /** 🔧 بازمحاسبه کامل هزینه سرجمع پس از هر تغییر اقلام: مبلغ، تعداد، بازه تاریخ، شرح خودکار */
    private function resyncGroupedExpense(PettyCashExpense $expense): void
    {
        $txns = \App\Models\BankTransaction::where('expense_id', $expense->id)->orderBy('date')->orderBy('time')->get();

        /* (v5.44) همگام‌سازی هوشمند اقلام (به‌جای حذف و بازسازی — تا ویرایش‌های کاربر حفظ شود):
         *  - قلم بانکیِ تراکنشِ جداشده → حذف
         *  - تراکنش متصلِ بدون قلم → قلم جدید ساخته می‌شود
         *  - قلم بانکی موجود (شرح/مبلغ/تاریخ ویرایش‌شده کاربر) → دست‌نخورده می‌ماند
         *  - اقلام دستی (بدون txn_id) → همیشه حفظ */
        $txnIds = $txns->pluck('id');
        $expense->items()->whereNotNull('txn_id')->whereNotIn('txn_id', $txnIds->all() ?: [0])->delete();
        $existingTxnIds = $expense->items()->whereNotNull('txn_id')->pluck('txn_id')->all();
        $nextSort = (int) ($expense->items()->max('sort') ?? -1) + 1;
        foreach ($txns as $t) {
            if (in_array($t->id, $existingTxnIds)) continue;
            $expense->items()->create([
                'jdate' => $t->jdate, 'time' => $t->time,
                'description' => $t->label ?: ($t->description ?: ($t->kindLabel() . ($t->doc_no ? " — سند {$t->doc_no}" : ''))),
                'amount' => (int) $t->withdrawal,
                'txn_id' => $t->id, 'sort' => $nextSort++,
            ]);
        }

        $items = $expense->items()->get();
        $manualCount = $items->whereNull('txn_id')->count();

        $first = $txns->first();
        $last = $txns->last();
        // شرح خودکار «سرجمع N تراکنش ...» بروزرسانی می‌شود؛ توضیح دستی کاربر (سطرهای دیگر) حفظ می‌شود
        $manual = trim((string) preg_replace('#سرجمع \d+ (تراکنش بانکی از .+ تا .+( \+ \d+ قلم دستی)?|قلم دستی)#u', '', (string) $expense->description));
        $auto = $txns->count()
            ? "سرجمع {$txns->count()} تراکنش بانکی از {$first?->jdate} تا {$last?->jdate}" . ($manualCount ? ' + ' . $manualCount . ' قلم دستی' : '')
            : ($manualCount ? "سرجمع {$manualCount} قلم دستی" : '');
        $expense->update([
            'amount' => (int) $items->sum('amount'), // جمع «اقلام» (شامل ویرایش‌های کاربر) — رقم‌به‌رقم
            'items_count' => $items->count(),
            'date' => $last?->date ?: $expense->date,
            'jdate' => $last?->jdate ?: $expense->jdate,
            'description' => trim(($manual ? $manual . "\n" : '') . $auto),
        ]);
        $expense->fund->recalcBalance();
    }

    /** ➖ (v5.38) جداکردن یک تراکنش از هزینه سرجمع (از صفحه صورتحساب) — هزینه خودکار بازمحاسبه می‌شود */
    public function detachTxn(Request $r, \App\Models\BankTransaction $txn)
    {
        $fund = $txn->statement?->fund;
        abort_unless($fund, 404);
        $this->authorizeFund($r, $fund);
        abort_unless($txn->expense_id, 404, 'این تراکنش به هزینه‌ای متصل نیست.');

        $expense = PettyCashExpense::find($txn->expense_id);
        // (v5.47) گارد قفل دوره بسته — جداسازی، مبلغ هزینه دوره بسته را تغییر می‌دهد
        if ($expense && $expense->period_id) {
            return back()->withErrors(['txn_ids' => '🔒 هزینه «' . $expense->title . '» عضو دوره بسته‌شده «' . ($expense->period->period_label ?? '') . '» است — برای جداسازی، ابتدا دوره را بازگشایی کنید.']);
        }
        /* 🛡 (v5.49) اتمیک: آزادسازی تراکنش + حذف/بازمحاسبه هزینه «با هم» —
         * وگرنه قطع وسط کار، تراکنش آزاد ولی هزینه با مبلغ قدیمی می‌ماند (مغایرت). */
        $result = \DB::transaction(function () use ($txn, $expense, $fund) {
            $txn->update(['expense_id' => null, 'status' => 'pending', 'link_type' => null, 'link_id' => null]);

            if ($expense) {
                $original = $expense->getOriginal();
                // (v5.44) اقلام دستی هم قلم محسوب می‌شوند — هزینه فقط وقتی کاملاً خالی است حذف می‌شود
                $remaining = \App\Models\BankTransaction::where('expense_id', $expense->id)->count()
                    + $expense->items()->whereNull('txn_id')->count();
                if ($remaining === 0) {
                    // آخرین قلم جدا شد → هزینه خالی حذف می‌شود
                    \App\Services\AuditLogger::deleted($expense);
                    $expense->items()->delete();
                    $expense->delete();
                    return ['deleted', 0];
                }
                // ویرایش پس از تایید → برگشت به صف بازبینی (شفافیت مالی)
                if ($expense->review_status !== 'pending') $expense->update(['review_status' => 'pending']);
                $this->resyncGroupedExpense($expense);
                \App\Services\AuditLogger::updated($expense->fresh(), $original);
                return ['resynced', $remaining];
            }
            return ['freed', 0];
        });

        $fund->recalcBalance();
        if ($result[0] === 'deleted') {
            return back()->with('ok', 'تراکنش جدا شد — هزینه سرجمع خالی ماند و حذف گردید؛ مانده تنخواه اصلاح شد.');
        }
        if ($result[0] === 'resynced') {
            return back()->with('ok', "تراکنش از هزینه «{$expense->title}» جدا شد — مبلغ و ریز اقلام هزینه خودکار بازمحاسبه گردید ({$result[1]} قلم).");
        }
        return back()->with('ok', 'تراکنش آزاد شد و دوباره قابل تخصیص است.');
    }

    /** ➕ (v5.38) افزودن تراکنش‌های انتخابی به یک هزینه سرجمع موجود (تعمیم گروه به تراکنش‌های جدید) */
    public function attachTxns(Request $r, PettyCashFund $fund)
    {
        $this->authorizeFund($r, $fund);
        $r->validate([
            'expense_id' => 'required|integer',
            'txn_ids' => 'required|array|min:1',
            'txn_ids.*' => 'integer',
        ], [], ['expense_id' => 'هزینه سرجمع مقصد', 'txn_ids' => 'تراکنش‌های انتخابی']);

        $expense = PettyCashExpense::where('id', (int) $r->expense_id)
            ->where('fund_id', $fund->id)->where('is_grouped', true)->first();
        if (!$expense) return back()->withErrors(['expense_id' => 'هزینه سرجمع مقصد یافت نشد یا متعلق به این تنخواه نیست.']);
        // (v5.47) گارد قفل دوره بسته
        if ($expense->period_id) {
            return back()->withErrors(['expense_id' => '🔒 هزینه مقصد عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.']);
        }

        $txns = \App\Models\BankTransaction::whereIn('id', $r->txn_ids)
            ->whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->whereNull('expense_id')
            ->where('withdrawal', '>', 0)->get();
        if ($txns->isEmpty()) {
            return back()->withErrors(['txn_ids' => 'هیچ تراکنش برداشتی آزادی انتخاب نشده (واریزی‌ها و تراکنش‌های قبلاً ثبت‌شده قابل افزودن نیستند).']);
        }

        $original = $expense->getOriginal();
        /* 🛡 (v5.49) اتمیک: اتصال همه تراکنش‌ها + بازمحاسبه هزینه «با هم» */
        \DB::transaction(function () use ($txns, $expense, $fund) {
            foreach ($txns as $t) {
                $t->update(['expense_id' => $expense->id, 'status' => 'linked', 'link_type' => 'pettycash', 'link_id' => $fund->id]);
            }
            if ($expense->review_status !== 'pending') $expense->update(['review_status' => 'pending']);
            $this->resyncGroupedExpense($expense);
        });
        \App\Services\AuditLogger::updated($expense->fresh(), $original);

        $e = $expense->fresh();
        return back()->with('ok', "{$txns->count()} تراکنش به هزینه «{$e->title}» افزوده شد — سرجمع جدید: "
            . number_format((float) $e->amount) . " ریال ({$e->items_count} قلم)."
            . ($original['review_status'] !== 'pending' ? ' هزینه برای بازبینی مجدد به صف حسابداری برگشت.' : ''));
    }

    /** ✏ (v5.38) ویرایش مشخصات هزینه سرجمع از صفحه صورتحساب: عنوان/دسته/توضیح (اقلام از ➖/➕ مدیریت می‌شوند) */
    public function updateGroupedExpense(Request $r, PettyCashExpense $expense)
    {
        $fund = $expense->fund;
        $this->authorizeFund($r, $fund);
        abort_unless($expense->is_grouped, 404, 'این مسیر فقط برای هزینه‌های سرجمع است.');
        // (v5.47) گارد قفل دوره بسته
        if ($expense->period_id) {
            return back()->withErrors(['title' => '🔒 این هزینه عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.']);
        }
        $r->validate([
            'title' => 'required|string|max:200',
            'category' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:1000',
        ], [], ['title' => 'عنوان هزینه']);

        $original = $expense->getOriginal();
        // شرح خودکار سرجمع حفظ می‌شود و توضیح دستی جدید جایگزین بخش دستی قبلی
        $auto = '';
        if (preg_match('#سرجمع \d+ تراکنش بانکی از .+ تا .+#u', (string) $expense->description, $m)) $auto = $m[0];
        $expense->update([
            'title' => $r->title,
            'category' => $r->category ?: null,
            'description' => trim((trim((string) $r->description) ? trim((string) $r->description) . "\n" : '') . $auto),
        ]);
        \App\Services\AuditLogger::updated($expense, $original);
        return back()->with('ok', "مشخصات هزینه سرجمع «{$r->title}» ویرایش شد — تغییرات در تاریخچه ثبت گردید.");
    }

    /** 🖨 چاپ لیست ریز اقلام هزینه سرجمع (ضمیمه گردش مالی تنخواه) */
    public function printExpenseItems(Request $r, PettyCashExpense $expense)
    {
        $fund = $expense->fund;
        $this->authorizeFund($r, $fund);
        return view('pettycash.expense-items-print', [
            'expense' => $expense->load('items', 'fund.holder'),
            'fund' => $fund,
        ]);
    }

    /* ═══════════════════════════════════════════════════════════════
     * 🧾 (v5.44) مشاهده و ویرایش دقیق ریز اقلام هزینه در دفتر هزینه‌ها
     * ═══════════════════════════════════════════════════════════════ */

    /** صفحه ریز اقلام هزینه: مشاهده کامل + ویرایش درجای هر قلم + افزودن قلم دستی + حذف قلم */
    public function expenseItems(Request $r, PettyCashExpense $expense)
    {
        $fund = $expense->fund;
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);
        $expense->load(['items.txn.statement', 'fund.holder', 'assignedReviewer', 'reviewer']);

        return view('pettycash.expense-items', [
            'expense' => $expense, 'fund' => $fund,
            'isFinance' => $isFinance, 'isHolder' => $isHolder,
            'canEdit' => !$expense->period_id && ($isFinance || ($isHolder && $expense->review_status === 'pending')), // (v5.47) قفل دوره
            'itemsSum' => (int) $expense->items->sum('amount'),
        ]);
    }

    /** گارد مشترک ویرایش اقلام: حسابداری همیشه؛ تنخواه‌دار فقط تا قبل از بررسی */
    private function authorizeItemEdit(Request $r, PettyCashExpense $expense): void
    {
        $user = $r->user();
        $isFinance = $user?->hasPermission('finance.*') || $user?->hasPermission('pettycash.manage');
        $isHolder = $user && $user->personnel_id === $expense->fund->holder_id;
        abort_unless($isFinance || ($isHolder && $expense->review_status === 'pending'), 403,
            'ویرایش اقلام: حسابداری (همیشه) یا تنخواه‌دار (تا قبل از بررسی).');
        // (v5.46) قفل دوره بسته
        abort_if($expense->period_id, 423, '🔒 این هزینه عضو دوره بسته‌شده است — ابتدا دوره را بازگشایی کنید.');
    }

    /** پس از هر تغییر اقلام: جمع/تعداد هزینه بازمحاسبه + هزینه تاییدشده به صف بازبینی برمی‌گردد */
    private function afterItemChange(PettyCashExpense $expense): void
    {
        $items = $expense->items()->get();
        $data = [
            'amount' => (int) $items->sum('amount'),
            'items_count' => $items->count(),
        ];
        if ($expense->review_status !== 'pending') $data['review_status'] = 'pending'; // شفافیت مالی
        $expense->update($data);
        $expense->fund->recalcBalance();
    }

    /** ✏ ویرایش یک قلم: شرح/مبلغ/تاریخ — قلم بانکی هم قابل اصلاح است (مثلاً تصحیح شرح) */
    public function updateExpenseItem(Request $r, PettyCashExpense $expense, \App\Models\PettyCashExpenseItem $item)
    {
        $this->authorizeItemEdit($r, $expense);
        abort_unless((int) $item->expense_id === (int) $expense->id, 404);
        $r->validate([
            'description' => 'required|string|max:400',
            'amount' => 'required|numeric|min:1',
            'jdate' => 'required|string|max:10',
        ], [], ['description' => 'شرح قلم', 'amount' => 'مبلغ', 'jdate' => 'تاریخ شمسی']);

        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^\d{4}/\d{1,2}/\d{1,2}$#', $j)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است (مثال: 1404/05/17).']);
        }

        $original = $expense->getOriginal();
        $item->update(['description' => $r->description, 'amount' => (int) $r->amount, 'jdate' => $j]);
        $this->afterItemChange($expense);
        \App\Services\AuditLogger::updated($expense->fresh(), $original);

        return back()->with('ok', 'قلم ویرایش شد — جمع هزینه به ' . number_format((float) $expense->fresh()->amount) . ' ریال بازمحاسبه گردید'
            . ($original['review_status'] !== 'pending' ? ' و هزینه برای بازبینی مجدد به صف حسابداری برگشت.' : '.'));
    }

    /** ➕ افزودن قلم دستی (بدون تراکنش بانکی — مثلاً هزینه نقدی همراه همان گروه) */
    public function storeExpenseItem(Request $r, PettyCashExpense $expense)
    {
        $this->authorizeItemEdit($r, $expense);
        $r->validate([
            'description' => 'required|string|max:400',
            'amount' => 'required|numeric|min:1',
            'jdate' => 'required|string|max:10',
        ], [], ['description' => 'شرح قلم', 'amount' => 'مبلغ', 'jdate' => 'تاریخ شمسی']);

        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^\d{4}/\d{1,2}/\d{1,2}$#', $j)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است (مثال: 1404/05/17).']);
        }

        $original = $expense->getOriginal();
        $expense->items()->create([
            'jdate' => $j,
            'description' => $r->description,
            'amount' => (int) $r->amount,
            'txn_id' => null, // قلم دستی
            'sort' => (int) ($expense->items()->max('sort') ?? -1) + 1,
        ]);
        // هزینه غیرسرجمع با اولین قلم، سرجمع می‌شود (ریز اقلام برای همه هزینه‌ها فعال است)
        if (!$expense->is_grouped) $expense->update(['is_grouped' => true]);
        $this->afterItemChange($expense);
        \App\Services\AuditLogger::updated($expense->fresh(), $original);

        return back()->with('ok', '➕ قلم دستی اضافه شد — جمع هزینه: ' . number_format((float) $expense->fresh()->amount) . ' ریال'
            . ($original['review_status'] !== 'pending' ? ' | هزینه به صف بازبینی مجدد برگشت.' : '.'));
    }

    /** 🗑 حذف یک قلم — قلم بانکی: تراکنش آزاد می‌شود؛ آخرین قلم: هزینه خالی حذف می‌شود */
    public function destroyExpenseItem(Request $r, PettyCashExpense $expense, \App\Models\PettyCashExpenseItem $item)
    {
        $this->authorizeItemEdit($r, $expense);
        abort_unless((int) $item->expense_id === (int) $expense->id, 404);

        $fund = $expense->fund;
        $original = $expense->getOriginal();

        // قلم بانکی → تراکنش متصل آزاد و دوباره قابل تخصیص می‌شود
        $freedTxn = false;
        if ($item->txn_id) {
            \App\Models\BankTransaction::where('id', $item->txn_id)
                ->update(['expense_id' => null, 'status' => 'pending', 'link_type' => null, 'link_id' => null]);
            $freedTxn = true;
        }
        $item->delete();

        if ($expense->items()->count() === 0) {
            \App\Services\AuditLogger::deleted($expense);
            $expense->delete();
            $fund->recalcBalance();
            return redirect()->route('pettycash.show', $fund)
                ->with('ok', 'آخرین قلم حذف شد — هزینه خالی حذف و مانده تنخواه اصلاح گردید' . ($freedTxn ? ' (تراکنش بانکی آزاد شد).' : '.'));
        }

        $this->afterItemChange($expense);
        \App\Services\AuditLogger::updated($expense->fresh(), $original);
        return back()->with('ok', '🗑 قلم حذف شد' . ($freedTxn ? ' و تراکنش بانکی آزاد گردید' : '')
            . ' — جمع هزینه: ' . number_format((float) $expense->fresh()->amount) . ' ریال'
            . ($original['review_status'] !== 'pending' ? ' | هزینه به صف بازبینی مجدد برگشت.' : '.'));
    }

    /** 📊 گزارش دوره‌ای تنخواه — ماهانه / فصلی / سالانه با تفکیک نوع تراکنش
     * ماه شمسی هر تراکنش از jdate استخراج می‌شود (دقیق — بدون تبدیل میلادی) */
    public function report(Request $r, PettyCashFund $fund)
    {
        [$isFinance, $isHolder] = $this->authorizeFund($r, $fund);

        $mode = in_array($r->query('mode'), ['month', 'quarter', 'year']) ? $r->query('mode') : 'month';

        /* همه تراکنش‌های بانکی صورتحساب‌های این تنخواه */
        $txns = \App\Models\BankTransaction::whereHas('statement', fn ($q) => $q->where('fund_id', $fund->id))
            ->get(['id', 'jdate', 'txn_kind', 'deposit', 'withdrawal', 'expense_id']);

        /* دسته‌بندی دقیق بر اساس ماه شمسی (استخراج از jdate) */
        $buckets = [];
        foreach ($txns as $t) {
            $jm = \App\Services\BankTxnClassifier::jmonth($t->jdate);
            if (!$jm) continue;
            $key = match ($mode) {
                'month' => $jm['key'],                                           // 1404/12
                'quarter' => $jm['year'] . '-Q' . $jm['quarter'],                 // 1404-Q4
                'year' => (string) $jm['year'],                                   // 1404
            };
            $label = match ($mode) {
                'month' => $jm['label'],
                'quarter' => \App\Services\BankTxnClassifier::QUARTERS[$jm['quarter']] . ' ' . $jm['year'],
                'year' => 'سال ' . $jm['year'],
            };
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['label' => $label, 'deposit' => 0, 'withdrawal' => 0, 'count' => 0, 'kinds' => []];
            }
            $buckets[$key]['deposit'] += (int) $t->deposit;
            $buckets[$key]['withdrawal'] += (int) $t->withdrawal;
            $buckets[$key]['count']++;
            $k = $t->txn_kind ?: 'withdraw';
            if (!isset($buckets[$key]['kinds'][$k])) $buckets[$key]['kinds'][$k] = ['count' => 0, 'deposit' => 0, 'withdrawal' => 0];
            $buckets[$key]['kinds'][$k]['count']++;
            $buckets[$key]['kinds'][$k]['deposit'] += (int) $t->deposit;
            $buckets[$key]['kinds'][$k]['withdrawal'] += (int) $t->withdrawal;
        }
        ksort($buckets);

        /* هزینه‌های ثبت‌شده تنخواه (دفتری) هم به تفکیک همان دوره */
        $expBuckets = [];
        foreach ($fund->expenses()->where('review_status', '!=', 'rejected')->get(['jdate', 'amount']) as $e) {
            $jm = \App\Services\BankTxnClassifier::jmonth($e->jdate);
            if (!$jm) continue;
            $key = match ($mode) {
                'month' => $jm['key'],
                'quarter' => $jm['year'] . '-Q' . $jm['quarter'],
                'year' => (string) $jm['year'],
            };
            $expBuckets[$key] = ($expBuckets[$key] ?? 0) + (int) $e->amount;
        }

        return view('pettycash.report', [
            'fund' => $fund->load('holder'),
            'mode' => $mode,
            'buckets' => $buckets,
            'expBuckets' => $expBuckets,
            'kinds' => \App\Services\BankTxnClassifier::KINDS,
            'isFinance' => $isFinance,
        ]);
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