<?php

namespace App\Http\Controllers;

use App\Models\ApprovalFlow;
use App\Models\LeaveRequest;
use App\Models\MoneyRequest;
use App\Models\Personnel;
use App\Services\ApprovalEngine;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * درخواست‌های مساعده (advance) و وام (loan) — دو بخش جداگانه با یک هسته مشترک
 * + درخواست مرخصی با گردش کار (بخش جدا)
 */
class MoneyRequestController extends Controller
{
    /* ================= مساعده ================= */

    public function advances(Request $r)
    {
        return $this->listPage($r, 'advance', 'requests.advances');
    }

    /* ================= وام ================= */

    public function loans(Request $r)
    {
        return $this->listPage($r, 'loan', 'requests.loans');
    }

    private function listPage(Request $r, string $type, string $view)
    {
        $q = MoneyRequest::with(['personnel', 'approvals.approver', 'views.user'])->where('type', $type);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);

        /* (v5.27 امنیتی — حریم خصوصی داده مالی): پرسنل عادی فقط درخواست‌های خودش را
         * می‌بیند؛ مدیران (approve/manage) و تاییدکننده‌های زنجیره، همه را. */
        $u = $r->user();
        $isManager = $u?->hasPermission('requests.approve') || $u?->hasPermission('requests.manage');
        $isApprover = $u?->personnel && ApprovalFlow::for($type)?->steps->contains('approver_id', $u->personnel->id);
        if (!$isManager && !$isApprover) {
            $q->where('personnel_id', $u?->personnel_id ?? 0);
        }

        $requests = $q->orderByDesc('id')->paginate(20)->withQueryString();
        // (v5.22) تاریخچه شفاف رویت: نمایش این فهرست = مشاهده درخواست‌های آن
        foreach ($requests->items() as $req) \App\Models\RequestView::track('money_request', $req->id);

        $flow = ApprovalFlow::for($type);
        return view($view, [
            'requests' => $requests,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'flow' => $flow,
            'type' => $type,
            'stats' => [
                'pending' => MoneyRequest::where('type', $type)->whereIn('status', ['pending', 'in_approval'])->count(),
                'finance' => MoneyRequest::where('type', $type)->where('status', 'referred_finance')->count(),
                'paid_month' => MoneyRequest::where('type', $type)->where('status', 'paid')
                    ->where('paid_at', '>=', now()->startOfMonth())->sum('paid_amount'),
            ],
        ]);
    }

    public function store(Request $r)
    {
        $r->validate([
            'type' => 'required|in:advance,loan',
            'personnel_id' => 'required|exists:personnel,id',
            'amount' => 'required|numeric|min:1000',
            'installments' => 'nullable|integer|min:1|max:60',
            'reason' => 'nullable|string|max:1000',
        ]);
        $req = MoneyRequest::create([
            'type' => $r->type,
            'personnel_id' => $r->personnel_id,
            'amount' => (float)$r->amount,
            'installments' => $r->type === 'loan' ? (int)$r->input('installments', 1) : null,
            'reason' => $r->reason,
            'request_date' => now()->toDateString(),
            'request_jdate' => Jalalian::now()->format('Y/m/d'),
            'status' => 'pending',
            'public_token' => \Illuminate\Support\Str::random(48), // (v5.22) بارکد اختصاصی فرم چاپی
        ]);
        $res = ApprovalEngine::start($r->type, $req);

        // 🔔 اطلاع خودکار به مدیریت/حسابداری
        $typeLabel = $r->type === 'loan' ? 'وام' : 'مساعده';
        \App\Services\ManagementNotifier::notify(
            "درخواست {$typeLabel} جدید",
            "پرسنل {$req->personnel->full_name} (کد {$req->personnel->code}) درخواست {$typeLabel} به مبلغ " . number_format($req->amount) . " ریال ثبت کرد."
            . ($r->type === 'loan' && $req->installments ? " (بازپرداخت {$req->installments} قسط)" : '')
        );

        return back()->with($res['ok'] ? 'ok' : 'err', $res['msg']);
    }

    /** تایید/رد در مرحله فعلی —
     *  (v5.27 امنیتی) هویت تاییدکننده از «حساب لاگین‌شده» مشتق می‌شود، نه ورودی فرم:
     *  پیش از این approver_id از POST می‌آمد و قابل جعل بود؛ اکنون فقط شخصی که
     *  خودش تاییدکنندهٔ مرحله جاری است (یا requests.manage دارد) می‌تواند اقدام کند. */
    public function act(Request $r, MoneyRequest $moneyRequest)
    {
        $r->validate([
            'action' => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:500',
        ]);
        $approver = $this->resolveActor($r, $moneyRequest->type, (int) $moneyRequest->current_step, $moneyRequest);
        if (!$approver) return back()->with('err', 'نوبت تایید شما نیست — فقط تاییدکنندهٔ مرحله جاری (با حساب خودش) می‌تواند اقدام کند.');
        $res = ApprovalEngine::act($moneyRequest->type, $moneyRequest, $approver, $r->action, $r->comment);
        return back()->with($res['ok'] ? 'ok' : 'err', $res['msg']);
    }

    /** (v5.27 امنیتی) تعیین هویت واقعی اقدام‌کننده:
     *  ▸ اگر پرسنلِ متصل به حساب لاگین‌شده، تاییدکننده مرحله جاری باشد → خودش
     *  ▸ اگر کاربر مجوز requests.manage داشته باشد → اقدام «به نیابت» با ثبت هویت تاییدکننده مرحله
     *  ▸ در غیر این صورت → null (رد) */
    private function resolveActor(Request $r, string $type, int $currentStep, $request = null): ?Personnel
    {
        $me = optional($r->user())->personnel;
        $flow = ApprovalFlow::for($type);
        $step = $flow?->steps->firstWhere('step_order', $currentStep);
        if (!$step) return null;
        // 🌳 (v5.54) تاییدکننده موثر مرحله: سرپرست پویا (چارت) یا شخص ثابت
        $effective = $request ? ApprovalEngine::approverFor($step, $request) : $step->approver;
        if ($me && $effective->id === $me->id) return $me;                          // خودِ تاییدکننده
        if ($r->user()?->hasPermission('requests.manage')) return $effective;       // مدیر سامانه به نیابت
        return null;
    }

    /** (v5.22) ویرایش کامل درخواست مساعده/وام — با ثبت در Audit
     *  (v5.27 امنیتی) فقط صاحب درخواستِ در انتظار، یا دارنده requests.manage */
    public function update(Request $r, MoneyRequest $moneyRequest)
    {
        $me = optional($r->user())->personnel;
        $canManage = $r->user()?->hasPermission('requests.manage');
        abort_unless($canManage || ($me && $moneyRequest->personnel_id === $me->id && in_array($moneyRequest->status, ['pending', 'in_approval'])), 403,
            'فقط صاحب درخواستِ در جریان یا مدیر درخواست‌ها می‌تواند ویرایش کند.');
        $data = $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'amount' => 'required|numeric|min:1000',
            'installments' => 'nullable|integer|min:1|max:60',
            'reason' => 'nullable|string|max:1000',
        ], [], ['amount' => 'مبلغ', 'installments' => 'اقساط']);
        $original = $moneyRequest->getOriginal();
        $moneyRequest->update([
            'personnel_id' => $data['personnel_id'],
            'amount' => (float) $data['amount'],
            'installments' => $moneyRequest->type === 'loan' ? (int) ($data['installments'] ?? 1) : null,
            'reason' => $data['reason'] ?? null,
        ]);
        \App\Services\AuditLogger::updated($moneyRequest, $original);
        return back()->with('ok', 'درخواست ' . MoneyRequest::typeLabel($moneyRequest->type) . ' به‌طور کامل ویرایش شد (تغییرات در تاریخچه ثبت گردید).');
    }

    public function destroy(Request $r, MoneyRequest $moneyRequest)
    {
        // (v5.27 امنیتی) حذف فقط: صاحب درخواستِ هنوز تاییدنشده، یا مدیر درخواست‌ها
        $me = optional($r->user())->personnel;
        $canManage = $r->user()?->hasPermission('requests.manage');
        abort_unless($canManage || ($me && $moneyRequest->personnel_id === $me->id && in_array($moneyRequest->status, ['pending', 'in_approval'])), 403,
            'فقط صاحب درخواستِ در جریان یا مدیر درخواست‌ها می‌تواند حذف کند.');
        \App\Services\AuditLogger::deleted($moneyRequest);
        $moneyRequest->delete();
        return back()->with('ok', 'درخواست حذف شد.');
    }

    /* ================= درخواست مرخصی با گردش کار ================= */

    public function leaves(Request $r)
    {
        $q = LeaveRequest::with(['personnel', 'views.user'])->orderByDesc('id');
        if ($r->filled('flow_status')) $q->where('flow_status', $r->flow_status);

        // (v5.27 امنیتی) پرسنل عادی فقط مرخصی‌های خودش را می‌بیند
        $u = $r->user();
        $isManager = $u?->hasPermission('requests.approve') || $u?->hasPermission('requests.manage');
        $isApprover = $u?->personnel && ApprovalFlow::for('leave')?->steps->contains('approver_id', $u->personnel->id);
        if (!$isManager && !$isApprover) {
            $q->where('personnel_id', $u?->personnel_id ?? 0);
        }

        $requests = $q->paginate(20)->withQueryString();
        // (v5.22) تاریخچه شفاف رویت درخواست‌های مرخصی
        foreach ($requests->items() as $req) \App\Models\RequestView::track('leave_request', $req->id);

        return view('requests.leaves', [
            'requests' => $requests,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'flow' => ApprovalFlow::for('leave'),
            // 🔄 (v5.54) تعویض شیفت — پرسنل عادی فقط درخواست‌های مرتبط با خودش
            'swaps' => \App\Models\ShiftSwap::with(['requester', 'target', 'approver'])
                ->when(!$isManager, fn ($qq) => $qq->where(fn ($w) => $w->where('requester_id', $u?->personnel_id ?? 0)->orWhere('target_id', $u?->personnel_id ?? 0)))
                ->orderByDesc('id')->limit(30)->get(),
            'canApproveSwap' => (bool) $u?->hasPermission('requests.approve'),
        ]);
    }

    public function storeLeave(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            // انواع قانونی: استحقاقی روزانه/ساعتی، استعلاجی (م۷۴)، ازدواج/فوت بستگان درجه۱ (م۷۳: ۳ روز با مزد)،
            // زایمان، تولد فرزند برای پدر (ق.جوانی جمعیت)، بدون حقوق (م۷۲)
            'type' => 'required|in:daily,hourly,sick,marriage,bereavement,maternity,paternity,unpaid',
            'from_jdate' => 'required',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:8192',
            'shift_title' => 'nullable|string|max:100',
            'shift_hours' => 'nullable|string|max:40',
            'confirm_name' => 'required|string|max:180',
            'confirm_national' => 'required|string|max:10',
        ], [], ['attachment' => 'پیوست گواهی', 'confirm_name' => 'نام و نام خانوادگی (تطابق)', 'confirm_national' => 'کد ملی (تطابق)']);
        $from = $this->jToC($r->from_jdate);
        if (!$from) return back()->withErrors(['from_jdate' => 'تاریخ شمسی نامعتبر است.']);

        /* (v5.22) تطابق نام و کد ملی با پرسنل انتخابی — ضد تداخل هنگام ثبت نیابتی توسط مدیران:
         * درخواست فقط وقتی ثبت می‌شود که نام و کد ملی واردشده دقیقاً با پرونده پرسنل یکی باشد. */
        $p = Personnel::findOrFail($r->personnel_id);
        $normName = fn ($s) => preg_replace('/\s+/u', ' ', trim(str_replace(['ي', 'ك', 'ۀ'], ['ی', 'ک', 'ه'], (string) $s)));
        $normDigits = fn ($s) => str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim((string) $s));
        if ($normName($r->confirm_name) !== $normName($p->full_name)) {
            return back()->withInput()->withErrors(['confirm_name' =>
                "نام واردشده با پرونده پرسنل («{$p->full_name}») مطابقت ندارد — برای جلوگیری از تداخل، ثبت نشد."]);
        }
        if ($p->national_code && $normDigits($r->confirm_national) !== $normDigits($p->national_code)) {
            return back()->withInput()->withErrors(['confirm_national' =>
                'کد ملی واردشده با کد ملی پرونده این پرسنل مطابقت ندارد — برای جلوگیری از تداخل، ثبت نشد.']);
        }

        /* استعلاجی (ماده ۷۴ ق.کار + ماده ۶۲ ق.تامین اجتماعی):
         * تا ۳ روز گواهی پزشک معالج کافی است؛ بیش از ۳ روز نیازمند تایید
         * پزشک معتمد تامین اجتماعی است — پیوست گواهی برای مستندسازی الزامی است. */
        if ($r->type === 'sick' && !$r->hasFile('attachment')) {
            return back()->withInput()->withErrors(['attachment' =>
                'برای مرخصی استعلاجی، پیوست گواهی استراحت پزشکی الزامی است (تا ۳ روز: گواهی پزشک معالج؛ بیش از ۳ روز: تایید پزشک معتمد تامین اجتماعی — ماده ۷۴ قانون کار).']);
        }

        /* 🧮 (v5.54) قفل آنی مانده مرخصی استحقاقی (LeaveBalanceService):
         * اگر درخواست «روزانه» بیش از مانده باشد، خودکار به «بدون حقوق (ماده ۷۲)»
         * تبدیل می‌شود — با پیام شفاف؛ سرور مرجع نهایی است (JS فرم فقط راهنماست). */
        $autoUnpaidMsg = '';
        if ($r->type === 'daily') {
            $toC = $this->jToC($r->to_jdate) ?: $from;
            $reqDays = max(1, (int) $from->copy()->startOfDay()->diffInDays($toC->copy()->startOfDay()) + 1);
            $jy = (int) explode('/', \App\Services\AttendanceImportService::normalizeDigits($r->from_jdate))[0];
            $remaining = \App\Services\LeaveBalanceService::remaining($p, $jy);
            if ($reqDays > $remaining) {
                $r->merge(['type' => 'unpaid']);
                $autoUnpaidMsg = " ⚠ مانده مرخصی استحقاقی {$p->full_name} فقط {$remaining} روز است و {$reqDays} روز درخواست شد — نوع درخواست خودکار به «مرخصی بدون حقوق (ماده ۷۲)» تبدیل گردید.";
            }
        }

        /* 🛡 (v5.52) گارد هم‌پوشانی: همان پرسنل نمی‌تواند برای بازه‌ای که درخواست
         * «در جریان یا تاییدشده» دارد، درخواست جدید ثبت کند — ضد double-submit
         * و ضد مرخصی تکراری روی یک روز (مرخصی ساعتی از این گارد مستثناست). */
        if ($r->type !== 'hourly') {
            $to = $this->jToC($r->to_jdate) ?: $from;
            $overlap = LeaveRequest::where('personnel_id', $r->personnel_id)
                ->whereNotIn('flow_status', ['rejected'])
                ->where('type', '!=', 'hourly')
                ->whereDate('from_date', '<=', $to->toDateString())
                ->where(fn ($q) => $q->whereDate('to_date', '>=', $from->toDateString())
                    ->orWhere(fn ($w) => $w->whereNull('to_date')->whereDate('from_date', '>=', $from->toDateString())))
                ->first();
            if ($overlap) {
                return back()->withInput()->withErrors(['from_jdate' =>
                    '⛔ برای این بازه قبلاً درخواست مرخصی ثبت شده (#' . $overlap->id . ' — وضعیت: '
                    . ($overlap->flow_status === 'approved' ? 'تاییدشده' : 'در گردش تایید')
                    . ') — ابتدا آن را پیگیری یا حذف کنید.']);
            }
        }

        $leave = LeaveRequest::create([
            'personnel_id' => $r->personnel_id,
            'type' => $r->type,
            'from_date' => $from,
            'to_date' => $this->jToC($r->to_jdate),
            'from_time' => $r->from_time ?: null,
            'to_time' => $r->to_time ?: null,
            'reason' => $r->reason,
            'status' => 'pending',
            'flow_status' => 'pending',
            'attachment_path' => $r->hasFile('attachment') ? $r->file('attachment')->store('leave-attachments') : null,
            // (v5.22) شیفت دلخواه کاربر در روز مرخصی + ساعت کاری شیفت + اسنپ‌شات هویتی + بارکد فرم
            'shift_title' => $r->shift_title ?: null,
            'shift_hours' => $r->shift_hours ?: null,
            'snap_full_name' => $p->full_name,
            'snap_national_code' => $p->national_code,
            'public_token' => \Illuminate\Support\Str::random(48),
        ]);

        /* 🏥 (v5.54) استعلاجی بیش از ۳ روز — ماده ۷۴ ق.کار + م۶۲ ق.تامین اجتماعی:
         * پرچم sick_over3 + ارجاع/اعلان خودکار به منابع انسانی تا در دیسکت بیمه ماه،
         * نوع روز «استعلاجی» درج شود (از روز چهارم بار مالی با تامین اجتماعی است). */
        if ($r->type === 'sick') {
            $toC = $leave->to_date ? \Carbon\Carbon::parse($leave->to_date) : $from;
            $sickDays = max(1, (int) $from->copy()->startOfDay()->diffInDays($toC->copy()->startOfDay()) + 1);
            if ($sickDays > 3) {
                $leave->update(['sick_over3' => true]);
                \App\Services\AlertCenter::pushToPermission('personnel.manage',
                    '🏥 استعلاجی بیش از ۳ روز — نیازمند بررسی منابع انسانی',
                    "{$p->full_name} ({$sickDays} روز از {$r->from_jdate}) — گواهی باید تایید پزشک معتمد تامین اجتماعی داشته باشد؛ در دیسکت بیمه ماه، روزهای چهارم به بعد بدون بار مالی کارفرماست (م۶۲ ق.ت.ا).",
                    route('requests.leaves'), 'warning', "sick-over3:{$leave->id}");
            }
        }

        $res = ApprovalEngine::start('leave', $leave);

        \App\Services\ManagementNotifier::notify(
            'درخواست مرخصی جدید',
            "پرسنل {$leave->personnel->full_name} (کد {$leave->personnel->code}) درخواست مرخصی " . \App\Models\LeaveRequest::typeLabel($r->type) . " ثبت کرد."
        );
        return back()->with($res['ok'] ? 'ok' : 'err', $res['msg'] . $autoUnpaidMsg);
    }

    /** 🧮 (v5.54) مانده زنده مرخصی — برای فرم (JS) و راهنمای آنی کاربر */
    public function leaveBalance(Request $r)
    {
        $r->validate(['personnel_id' => 'required|exists:personnel,id', 'from_jdate' => 'nullable|string', 'to_jdate' => 'nullable|string']);
        $p = Personnel::findOrFail($r->personnel_id);
        $jy = (int) explode('/', \App\Services\AttendanceImportService::normalizeDigits((string) ($r->from_jdate ?: \Morilog\Jalali\Jalalian::now()->format('Y/m/d'))))[0] ?: \Morilog\Jalali\Jalalian::now()->getYear();
        $remaining = \App\Services\LeaveBalanceService::remaining($p, $jy);
        $days = null;
        $fromC = $this->jToC($r->from_jdate);
        $toC = $this->jToC($r->to_jdate) ?: $fromC;
        if ($fromC) $days = max(1, (int) $fromC->copy()->startOfDay()->diffInDays($toC->copy()->startOfDay()) + 1);
        return response()->json([
            'remaining' => $remaining, 'requested' => $days,
            'exceeds' => $days !== null && $days > $remaining,
            'hint' => $days !== null && $days > $remaining
                ? "مانده استحقاقی {$remaining} روز است — این درخواست خودکار «بدون حقوق (ماده ۷۲)» ثبت می‌شود."
                : "مانده مرخصی استحقاقی سال {$jy}: {$remaining} روز",
        ]);
    }

    /* ═══════════ 🔄 (v5.54) تعویض شیفت (Shift Swapping) ═══════════
     * پرسنل شیفت تولید، شیفت یک روز خود را با همکار هم‌رده جابجا می‌کند؛
     * با تایید سرپرست، برای هر دو نفر ShiftOverride ساخته می‌شود (شیفتِ همدیگر)
     * — موتور حقوق دست‌نخورده می‌ماند چون فقط «انتظار شیفت» عوض می‌شود و
     * کارکرد واقعی همچنان از حضورغیاب خوانده می‌شود. */

    public function storeShiftSwap(Request $r)
    {
        $r->validate([
            'requester_id' => 'required|exists:personnel,id',
            'target_id' => 'required|exists:personnel,id|different:requester_id',
            'jdate' => 'required|string',
            'note' => 'nullable|string|max:300',
        ], [], ['target_id' => 'همکار جایگزین', 'jdate' => 'تاریخ']);
        $me = optional($r->user())->personnel;
        // پرسنل عادی فقط برای خودش؛ مدیر برای همه
        if (!$r->user()->hasPermission('requests.manage') && (!$me || $me->id !== (int) $r->requester_id)) {
            return back()->with('err', 'فقط می‌توانید برای شیفت «خودتان» درخواست تعویض ثبت کنید.');
        }
        $date = $this->jToC($r->jdate);
        if (!$date) return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);

        $dup = \App\Models\ShiftSwap::whereDate('date', $date)->where('status', 'pending')
            ->where(fn ($q) => $q->whereIn('requester_id', [$r->requester_id, $r->target_id])
                ->orWhereIn('target_id', [$r->requester_id, $r->target_id]))->exists();
        if ($dup) return back()->with('err', 'برای این تاریخ، درخواست تعویض در انتظارِ دیگری برای یکی از دو نفر ثبت شده است.');

        $swap = \App\Models\ShiftSwap::create([
            'requester_id' => $r->requester_id, 'target_id' => $r->target_id,
            'date' => $date->toDateString(), 'jdate' => \Morilog\Jalali\Jalalian::fromCarbon($date)->format('Y/m/d'),
            'note' => $r->note,
        ]);
        \App\Services\AlertCenter::pushToPermission('requests.approve',
            '🔄 درخواست تعویض شیفت جدید',
            Personnel::find($r->requester_id)->full_name . ' ⇄ ' . Personnel::find($r->target_id)->full_name . " — {$swap->jdate}",
            route('requests.leaves'), 'info', "swap:{$swap->id}");
        return back()->with('ok', 'درخواست تعویض شیفت ثبت شد و در انتظار تایید سرپرست است.');
    }

    public function actShiftSwap(Request $r, \App\Models\ShiftSwap $swap)
    {
        $r->validate(['action' => 'required|in:approved,rejected', 'reject_reason' => 'nullable|string|max:300']);
        if ($swap->status !== 'pending') {
            return back()->with('err', 'این درخواست قبلاً تعیین تکلیف شده است.');
        }

        if ($r->action === 'rejected') {
            $swap->update(['status' => 'rejected', 'approver_id' => optional($r->user())->personnel_id,
                'reject_reason' => $r->reject_reason, 'acted_at' => now()]);
            \App\Services\AlertCenter::pushToPersonnel($swap->requester_id, '❌ تعویض شیفت رد شد',
                "تاریخ {$swap->jdate}" . ($r->reject_reason ? " — علت: {$r->reject_reason}" : ''), null, 'danger');
            return back()->with('ok', 'درخواست تعویض رد شد.');
        }

        /* تایید: شیفت موردانتظار هر نفر در آن روز پیدا و «برعکس» override می‌شود */
        $date = \Carbon\Carbon::parse($swap->date);
        $shifts = [];
        foreach (['requester_id', 'target_id'] as $k) {
            $person = Personnel::findOrFail($swap->{$k});
            $found = null;
            foreach ($person->shiftAssignments()->with('pattern')->orderByDesc('id')->get() as $as) {
                if ($as->end_date && \Carbon\Carbon::parse($as->end_date)->lt($date)) continue;
                if (\Carbon\Carbon::parse($as->start_date)->gt($date)) continue;
                $found = \App\Services\ShiftEngine::expectedShift($as, $date->copy());
                if ($found) break;
            }
            $shifts[$k] = $found; // null = آن روز استراحت است
        }

        \DB::transaction(function () use ($swap, $date, $shifts) {
            foreach ([['requester_id', 'target_id'], ['target_id', 'requester_id']] as [$who, $other]) {
                $s = $shifts[$other]; // شیفتِ نفر مقابل
                \App\Models\ShiftOverride::updateOrCreate(
                    ['personnel_id' => $swap->{$who}, 'date' => $date->toDateString()],
                    [
                        'jdate' => $swap->jdate,
                        'label' => $s ? 'تعویض شیفت' : 'استراحت',
                        'start_time' => $s['start'] ?? null,
                        'end_time' => $s['end'] ?? null,
                        'crosses_midnight' => $s ? (\App\Services\ShiftEngine::toMin($s['end']) <= \App\Services\ShiftEngine::toMin($s['start'])) : false,
                        'note' => "تعویض شیفت تاییدشده #{$swap->id}",
                        'created_by' => auth()->id(),
                    ]
                );
            }
            $swap->update(['status' => 'approved', 'approver_id' => optional(auth()->user())->personnel_id, 'acted_at' => now()]);
        });

        foreach ([$swap->requester_id, $swap->target_id] as $pid) {
            \App\Services\AlertCenter::pushToPersonnel($pid, '✅ تعویض شیفت تایید شد',
                "شیفت {$swap->jdate} شما با همکارتان جابجا شد — جدول شیفت به‌روز است.", null, 'success');
        }
        \App\Services\AuditLogger::created($swap->fresh());
        return back()->with('ok', "تعویض شیفت {$swap->jdate} تایید شد — شیفت هر دو نفر در جدول جابجا گردید (بدون اثر بر موتور حقوق).");
    }

    /** (v5.22) ویرایش کامل درخواست مرخصی — با تطابق مجدد هویت و Audit
     *  (v5.27 امنیتی) فقط صاحب درخواستِ در جریان، یا دارنده requests.manage */
    public function updateLeave(Request $r, LeaveRequest $leave)
    {
        $me = optional($r->user())->personnel;
        $canManage = $r->user()?->hasPermission('requests.manage');
        abort_unless($canManage || ($me && $leave->personnel_id === $me->id && in_array($leave->flow_status, ['pending', 'in_approval'])), 403,
            'فقط صاحب درخواستِ در جریان یا مدیر درخواست‌ها می‌تواند ویرایش کند.');
        $data = $r->validate([
            'type' => 'required|in:daily,hourly,sick,marriage,bereavement,maternity,paternity,unpaid',
            'from_jdate' => 'required',
            'to_jdate' => 'nullable',
            'from_time' => 'nullable|string|max:5',
            'to_time' => 'nullable|string|max:5',
            'reason' => 'nullable|string|max:1000',
            'shift_title' => 'nullable|string|max:100',
            'shift_hours' => 'nullable|string|max:40',
        ]);
        $from = $this->jToC($data['from_jdate']);
        if (!$from) return back()->withErrors(['from_jdate' => 'تاریخ شمسی نامعتبر است.']);

        $original = $leave->getOriginal();
        $leave->update([
            'type' => $data['type'],
            'from_date' => $from,
            'to_date' => $this->jToC($data['to_jdate'] ?? null),
            'from_time' => $data['from_time'] ?: null,
            'to_time' => $data['to_time'] ?: null,
            'reason' => $data['reason'] ?? null,
            'shift_title' => $data['shift_title'] ?: null,
            'shift_hours' => $data['shift_hours'] ?: null,
        ]);
        \App\Services\AuditLogger::updated($leave, $original);

        // اگر قبلاً در حضورغیاب درج شده بود، با اطلاعات جدید دوباره همگام شود
        if ($leave->attendance_synced_at && $leave->flow_status === 'approved') {
            \App\Services\LeaveAttendanceSync::apply($leave->fresh());
        }
        return back()->with('ok', 'درخواست مرخصی به‌طور کامل ویرایش شد (تغییرات در تاریخچه ثبت گردید).');
    }

    public function actLeave(Request $r, LeaveRequest $leave)
    {
        $r->validate([
            'action' => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:500',
        ]);
        // (v5.27 امنیتی) هویت تاییدکننده از حساب لاگین‌شده — approver_id فرم دیگر پذیرفته نمی‌شود
        $approver = $this->resolveActor($r, 'leave', (int) $leave->current_step, $leave);
        if (!$approver) return back()->with('err', 'نوبت تایید شما نیست — فقط تاییدکنندهٔ مرحله جاری (با حساب خودش) می‌تواند اقدام کند.');
        $res = ApprovalEngine::act('leave', $leave, $approver, $r->action, $r->comment);
        return back()->with($res['ok'] ? 'ok' : 'err', $res['msg']);
    }

    /* ================= تنظیم گردش‌های تایید (مدیر CRM) ================= */

    public function flows()
    {
        $flows = [];
        foreach (['leave', 'advance', 'loan'] as $type) {
            $flows[$type] = ApprovalFlow::with('steps.approver')->where('request_type', $type)->first();
        }
        return view('requests.flows', [
            'flows' => $flows,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    public function saveFlow(Request $r)
    {
        // (v5.27 امنیتی) تعریف زنجیره تایید فقط با مجوز مدیریتی
        abort_unless($r->user()?->hasPermission('requests.manage') || $r->user()?->hasPermission('users.manage'), 403,
            'تنظیم گردش‌های تایید فقط با مجوز مدیریتی مجاز است.');
        $r->validate([
            'request_type' => 'required|in:leave,advance,loan',
            'steps' => 'required|array|min:1',
            'steps.*.title' => 'required|string|max:100',
            'steps.*.approver_id' => 'required|exists:personnel,id',
        ]);
        $flow = ApprovalFlow::updateOrCreate(
            ['request_type' => $r->request_type],
            [
                'name' => 'گردش تایید ' . ApprovalFlow::typeLabel($r->request_type),
                'active' => true,
                'auto_refer_finance' => $r->boolean('auto_refer_finance'),
            ]
        );
        $flow->steps()->delete();
        foreach (array_values($r->steps) as $i => $step) {
            $flow->steps()->create([
                'step_order' => $i + 1,
                'title' => $step['title'],
                'approver_id' => $step['approver_id'],
                // 🌳 (v5.54) مرحله «سرپرست مستقیم» — تاییدکننده از چارت سازمانی درخواست‌دهنده
                'dynamic_supervisor' => !empty($step['dynamic_supervisor']),
            ]);
        }
        return back()->with('ok', 'زنجیره تایید «' . ApprovalFlow::typeLabel($r->request_type) . '» با ' . count($r->steps) . ' مرحله ذخیره شد.');
    }

    /* ═══ چاپ فرم درخواست وام/مساعده (A4 با گردش تایید) ═══ */
    public function printMoney(\App\Models\MoneyRequest $moneyRequest)
    {
        $me = optional(auth()->user())->personnel;
        $isManager = auth()->user()?->hasPermission('requests.approve') || auth()->user()?->hasPermission('requests.manage');
        abort_unless($me && ($moneyRequest->personnel_id === $me->id || $isManager), 403);
        \App\Models\RequestView::track('money_request', $moneyRequest->id);
        return view('requests.print-money', ['req' => $moneyRequest->load('personnel.jobTitle', 'personnel.department', 'approvals.approver')]);
    }

    /* ═══ چاپ فرم درخواست مرخصی ═══ */
    public function printLeave(\App\Models\LeaveRequest $leave)
    {
        $me = optional(auth()->user())->personnel;
        $isManager = auth()->user()?->hasPermission('requests.approve') || auth()->user()?->hasPermission('requests.manage');
        abort_unless($me && ($leave->personnel_id === $me->id || $isManager), 403);
        \App\Models\RequestView::track('leave_request', $leave->id);
        return view('requests.print-leave', ['leave' => $leave->load('personnel.jobTitle', 'personnel.department', 'approvals.approver')]);
    }

    /* ═══ (v5.22) نسخه آنلاین عمومی فرم‌ها — با اسکن بارکد اختصاصی، بدون لاگین ═══ */
    public function publicLeaveForm(string $token)
    {
        $leave = \App\Models\LeaveRequest::where('public_token', $token)->firstOrFail();
        return view('requests.print-leave', ['leave' => $leave->load('personnel.jobTitle', 'personnel.department', 'approvals.approver')]);
    }

    public function publicMoneyForm(string $token)
    {
        $req = MoneyRequest::where('public_token', $token)->firstOrFail();
        return view('requests.print-money', ['req' => $req->load('personnel.jobTitle', 'personnel.department', 'approvals.approver')]);
    }

    private function jToC(?string $j)
    {
        if (!$j) return null;
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }
}
