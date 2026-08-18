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
        $q = MoneyRequest::with(['personnel', 'approvals.approver'])->where('type', $type);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);

        $flow = ApprovalFlow::for($type);
        return view($view, [
            'requests' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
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

    /** تایید/رد در مرحله فعلی */
    public function act(Request $r, MoneyRequest $moneyRequest)
    {
        $r->validate([
            'approver_id' => 'required|exists:personnel,id',
            'action' => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:500',
        ]);
        $approver = Personnel::findOrFail($r->approver_id);
        $res = ApprovalEngine::act($moneyRequest->type, $moneyRequest, $approver, $r->action, $r->comment);
        return back()->with($res['ok'] ? 'ok' : 'err', $res['msg']);
    }

    public function destroy(MoneyRequest $moneyRequest)
    {
        $moneyRequest->delete();
        return back()->with('ok', 'درخواست حذف شد.');
    }

    /* ================= درخواست مرخصی با گردش کار ================= */

    public function leaves(Request $r)
    {
        $q = LeaveRequest::with(['personnel'])->orderByDesc('id');
        if ($r->filled('flow_status')) $q->where('flow_status', $r->flow_status);

        return view('requests.leaves', [
            'requests' => $q->paginate(20)->withQueryString(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'flow' => ApprovalFlow::for('leave'),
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
        ], [], ['attachment' => 'پیوست گواهی']);
        $from = $this->jToC($r->from_jdate);
        if (!$from) return back()->withErrors(['from_jdate' => 'تاریخ شمسی نامعتبر است.']);

        /* استعلاجی (ماده ۷۴ ق.کار + ماده ۶۲ ق.تامین اجتماعی):
         * تا ۳ روز گواهی پزشک معالج کافی است؛ بیش از ۳ روز نیازمند تایید
         * پزشک معتمد تامین اجتماعی است — پیوست گواهی برای مستندسازی الزامی است. */
        if ($r->type === 'sick' && !$r->hasFile('attachment')) {
            return back()->withInput()->withErrors(['attachment' =>
                'برای مرخصی استعلاجی، پیوست گواهی استراحت پزشکی الزامی است (تا ۳ روز: گواهی پزشک معالج؛ بیش از ۳ روز: تایید پزشک معتمد تامین اجتماعی — ماده ۷۴ قانون کار).']);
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
        ]);
        $res = ApprovalEngine::start('leave', $leave);

        \App\Services\ManagementNotifier::notify(
            'درخواست مرخصی جدید',
            "پرسنل {$leave->personnel->full_name} (کد {$leave->personnel->code}) درخواست مرخصی " . \App\Models\LeaveRequest::typeLabel($r->type) . " ثبت کرد."
        );
        return back()->with($res['ok'] ? 'ok' : 'err', $res['msg']);
    }

    public function actLeave(Request $r, LeaveRequest $leave)
    {
        $r->validate([
            'approver_id' => 'required|exists:personnel,id',
            'action' => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:500',
        ]);
        $approver = Personnel::findOrFail($r->approver_id);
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
        return view('requests.print-money', ['req' => $moneyRequest->load('personnel.jobTitle', 'personnel.department', 'approvals.approver')]);
    }

    /* ═══ چاپ فرم درخواست مرخصی ═══ */
    public function printLeave(\App\Models\LeaveRequest $leave)
    {
        $me = optional(auth()->user())->personnel;
        $isManager = auth()->user()?->hasPermission('requests.approve') || auth()->user()?->hasPermission('requests.manage');
        abort_unless($me && ($leave->personnel_id === $me->id || $isManager), 403);
        return view('requests.print-leave', ['leave' => $leave->load('personnel.jobTitle', 'personnel.department', 'approvals.approver')]);
    }

    private function jToC(?string $j)
    {
        if (!$j) return null;
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }
}
