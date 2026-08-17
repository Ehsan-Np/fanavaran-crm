<?php

namespace App\Http\Controllers;

use App\Models\Mission;
use App\Models\MissionExpense;
use App\Models\MissionExtension;
use App\Models\Personnel;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * ماموریت‌های کاری — چرخه کامل:
 * صدور توسط مدیر ← پذیرش/رد مامور ← شروع ← گزارش روند + هزینه‌ها (بنزین/خودرو/تعمیرات/اجاره/اداری...)
 * ← درخواست تمدید ← گزارش پایانی ← بررسی هزینه‌ها و خاتمه توسط مدیر ← اطلاع‌رسانی در هر مرحله
 */
class MissionController extends Controller
{
    public function index(Request $r)
    {
        $q = Mission::with(['personnel', 'assigner'])->withCount('expenses');
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);

        return view('missions.index', [
            'missions' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'stats' => [
                'active' => Mission::whereIn('status', ['accepted', 'in_progress', 'report_submitted'])->count(),
                'pending' => Mission::where('status', 'pending')->count(),
                'month_cost' => MissionExpense::where('review_status', '!=', 'rejected')
                    ->where('date', '>=', now()->startOfMonth())->sum('amount'),
            ],
        ]);
    }

    /** صدور ماموریت توسط مدیر */
    public function store(Request $r)
    {
        $r->validate([
            'title' => 'required|string|max:250',
            'personnel_id' => 'required|exists:personnel,id',
            'assigned_by' => 'required|exists:personnel,id',
            'destination' => 'required|string|max:200',
            'start_jdate' => 'required', 'end_jdate' => 'required',
        ]);
        $start = $this->jToC($r->start_jdate);
        $end = $this->jToC($r->end_jdate);
        if (!$start || !$end) return back()->withErrors(['start_jdate' => 'تاریخ شمسی نامعتبر است.']);
        if ($end->lt($start)) return back()->withErrors(['end_jdate' => 'پایان نمی‌تواند قبل از شروع باشد.']);

        $m = Mission::create([
            'title' => $r->title, 'objective' => $r->objective,
            'personnel_id' => $r->personnel_id, 'assigned_by' => $r->assigned_by,
            'origin' => $r->origin, 'destination' => $r->destination,
            'start_date' => $start, 'start_jdate' => $this->fa2en($r->start_jdate),
            'end_date' => $end, 'end_jdate' => $this->fa2en($r->end_jdate),
            'start_time' => $r->start_time, 'vehicle' => $r->vehicle, 'vehicle_plate' => $r->vehicle_plate,
            'daily_allowance' => (float)$r->input('daily_allowance', 0),
            'advance_amount' => (float)$r->input('advance_amount', 0),
            'accommodation_provided' => $r->boolean('accommodation_provided'),
            'status' => 'pending',
        ]);
        $m->logs()->create(['personnel_id' => $r->assigned_by, 'kind' => 'status', 'body' => 'ماموریت صادر شد.']);

        $p = $m->personnel;
        NotificationService::send(['kavenegar'],
            "همکار گرامی {$p->full_name}\nماموریت جدید: «{$m->title}»\nمقصد: {$m->destination} | از {$m->start_jdate} تا {$m->end_jdate}" . ($m->start_time ? " ساعت {$m->start_time}" : '') . "\nلطفاً در سامانه پذیرش یا رد کنید.\nشرکت فن آوران دریا",
            NotificationService::recipientFromPersonnel($p));

        return back()->with('ok', 'ماموریت صادر و به ' . $p->full_name . ' اطلاع‌رسانی شد.');
    }

    public function show(Mission $mission)
    {
        $mission->load(['personnel', 'assigner', 'closer', 'extensions.decider', 'logs.personnel', 'expenses.reviewer']);
        return view('missions.show', [
            'mission' => $mission,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'categories' => Mission::categories(),
        ]);
    }

    /** پذیرش / رد توسط مامور */
    public function respond(Request $r, Mission $mission)
    {
        $r->validate(['action' => 'required|in:accept,decline', 'decline_reason' => 'required_if:action,decline|nullable|string|max:500'],
            ['decline_reason.required_if' => 'برای رد ماموریت، نوشتن دلیل الزامی است.']);

        if ($r->action === 'accept') {
            $mission->update(['status' => 'accepted', 'accepted_at' => now()]);
            $mission->logs()->create(['personnel_id' => $mission->personnel_id, 'kind' => 'status', 'body' => 'ماموریت توسط مامور پذیرفته شد.']);
            $msg = "ماموریت «{$mission->title}» توسط {$mission->personnel->full_name} پذیرفته شد ✓";
        } else {
            $mission->update(['status' => 'declined', 'decline_reason' => $r->decline_reason]);
            $mission->logs()->create(['personnel_id' => $mission->personnel_id, 'kind' => 'status', 'body' => 'رد شد — دلیل: ' . $r->decline_reason]);
            $msg = "ماموریت «{$mission->title}» توسط {$mission->personnel->full_name} رد شد.\nدلیل: {$r->decline_reason}";
        }
        if ($mission->assigner) {
            NotificationService::send(['kavenegar'], $msg, NotificationService::recipientFromPersonnel($mission->assigner));
        }
        return back()->with('ok', 'پاسخ ثبت و به صادرکننده اطلاع داده شد.');
    }

    /** شروع ماموریت (حضور در محل) */
    public function start(Mission $mission)
    {
        $mission->update(['status' => 'in_progress']);
        $mission->logs()->create(['personnel_id' => $mission->personnel_id, 'kind' => 'status', 'body' => 'مامور در محل ماموریت حاضر شد — شروع کار.']);
        return back()->with('ok', 'شروع ماموریت ثبت شد.');
    }

    /** ثبت گزارش روند کار */
    public function addLog(Request $r, Mission $mission)
    {
        $r->validate(['body' => 'required|string|max:2000', 'attachment' => 'nullable|file|max:8192']);
        $data = ['personnel_id' => $r->input('personnel_id') ?: $mission->personnel_id, 'kind' => 'progress', 'body' => $r->body];
        if ($r->hasFile('attachment')) $data['attachment_path'] = $r->file('attachment')->store('missions', 'public');
        $mission->logs()->create($data);
        return back()->with('ok', 'گزارش روند کار ثبت شد.');
    }

    /** ثبت هزینه با جزئیات */
    public function addExpense(Request $r, Mission $mission)
    {
        $r->validate([
            'category' => 'required|string|max:60',
            'title' => 'required|string|max:200',
            'amount' => 'required|numeric|min:1000',
            'jdate' => 'required',
            'receipt' => 'nullable|image|max:6144',
        ]);
        $date = $this->jToC($r->jdate);
        if (!$date) return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);

        $data = [
            'category' => $r->category, 'title' => $r->title, 'amount' => (float)$r->amount,
            'date' => $date, 'jdate' => $this->fa2en($r->jdate),
            'vendor' => $r->vendor, 'invoice_no' => $r->invoice_no,
            'odometer_km' => $r->odometer_km ?: null, 'fuel_liters' => $r->fuel_liters ?: null,
            'description' => $r->description, 'review_status' => 'pending',
        ];
        if ($r->hasFile('receipt')) $data['receipt_path'] = $r->file('receipt')->store('missions', 'public');
        $mission->expenses()->create($data);
        return back()->with('ok', 'هزینه ثبت شد و در صف بررسی حسابداری/مدیر قرار گرفت.');
    }

    /** بررسی هزینه توسط مدیر/حسابداری */
    public function reviewExpense(Request $r, MissionExpense $expense)
    {
        $r->validate([
            'action' => 'required|in:approved,rejected',
            'reviewer_id' => 'required|exists:personnel,id',
            'review_note' => 'required_if:action,rejected|nullable|string|max:500',
        ], ['review_note.required_if' => 'برای رد هزینه، دلیل الزامی است.']);
        $expense->update([
            'review_status' => $r->action, 'reviewed_by' => $r->reviewer_id, 'review_note' => $r->review_note,
        ]);
        return back()->with('ok', $r->action === 'approved' ? 'هزینه تایید شد.' : 'هزینه رد شد.');
    }

    /** درخواست تمدید زمان */
    public function requestExtension(Request $r, Mission $mission)
    {
        $r->validate(['new_end_jdate' => 'required', 'reason' => 'required|string|max:500']);
        $newEnd = $this->jToC($r->new_end_jdate);
        if (!$newEnd) return back()->withErrors(['new_end_jdate' => 'تاریخ نامعتبر است.']);
        if ($newEnd->lte($mission->end_date)) return back()->withErrors(['new_end_jdate' => 'تاریخ جدید باید بعد از پایان فعلی (' . $mission->end_jdate . ') باشد.']);

        $mission->extensions()->create([
            'new_end_date' => $newEnd, 'new_end_jdate' => $this->fa2en($r->new_end_jdate),
            'reason' => $r->reason, 'status' => 'pending',
        ]);
        if ($mission->assigner) {
            NotificationService::send(['kavenegar'],
                "درخواست تمدید ماموریت «{$mission->title}» تا {$this->fa2en($r->new_end_jdate)}\nدلیل: {$r->reason}\nمامور: {$mission->personnel->full_name}",
                NotificationService::recipientFromPersonnel($mission->assigner));
        }
        return back()->with('ok', 'درخواست تمدید ثبت و به صادرکننده اطلاع داده شد.');
    }

    /** تصمیم مدیر درباره تمدید */
    public function decideExtension(Request $r, MissionExtension $extension)
    {
        $r->validate(['action' => 'required|in:approved,rejected', 'decided_by' => 'required|exists:personnel,id']);
        $extension->update([
            'status' => $r->action, 'decided_by' => $r->decided_by,
            'decided_at' => now(), 'decision_note' => $r->decision_note,
        ]);
        $mission = $extension->mission;
        if ($r->action === 'approved') {
            $mission->update(['end_date' => $extension->new_end_date, 'end_jdate' => $extension->new_end_jdate]);
            $mission->logs()->create(['personnel_id' => $r->decided_by, 'kind' => 'status', 'body' => 'تمدید تا ' . $extension->new_end_jdate . ' تایید شد.']);
        }
        NotificationService::send(['kavenegar'],
            "تمدید ماموریت «{$mission->title}»: " . ($r->action === 'approved' ? "تایید شد ✓ — پایان جدید: {$extension->new_end_jdate}" : "رد شد." . ($r->decision_note ? "\nتوضیح: {$r->decision_note}" : '')),
            NotificationService::recipientFromPersonnel($mission->personnel));
        return back()->with('ok', 'تصمیم ثبت و به مامور اطلاع داده شد.');
    }

    /** ثبت گزارش پایانی توسط مامور */
    public function submitReport(Request $r, Mission $mission)
    {
        $r->validate(['final_report' => 'required|string|min:20']);
        $mission->update(['status' => 'report_submitted', 'final_report' => $r->final_report, 'report_at' => now()]);
        $mission->logs()->create(['personnel_id' => $mission->personnel_id, 'kind' => 'status', 'body' => 'گزارش پایانی ثبت شد.']);
        if ($mission->assigner) {
            NotificationService::send(['kavenegar'],
                "گزارش پایانی ماموریت «{$mission->title}» توسط {$mission->personnel->full_name} ثبت شد.\nجمع هزینه‌ها: " . number_format($mission->totalExpenses()) . " ریال\nجهت بررسی و خاتمه به سامانه مراجعه کنید.",
                NotificationService::recipientFromPersonnel($mission->assigner));
        }
        return back()->with('ok', 'گزارش پایانی ثبت و برای صادرکننده ارسال شد.');
    }

    /** خاتمه/لغو ماموریت توسط مدیر */
    public function close(Request $r, Mission $mission)
    {
        $r->validate(['action' => 'required|in:completed,cancelled', 'closed_by' => 'required|exists:personnel,id']);
        $mission->update([
            'status' => $r->action, 'closed_by' => $r->closed_by,
            'closed_at' => now(), 'close_note' => $r->close_note,
        ]);
        $mission->logs()->create(['personnel_id' => $r->closed_by, 'kind' => 'status',
            'body' => ($r->action === 'completed' ? 'ماموریت خاتمه یافت و تایید شد.' : 'ماموریت لغو شد.') . ($r->close_note ? ' — ' . $r->close_note : '')]);
        NotificationService::send(['kavenegar'],
            "ماموریت «{$mission->title}» " . ($r->action === 'completed' ? 'با موفقیت خاتمه یافت ✓' : 'لغو شد.') . ($r->close_note ? "\nیادداشت مدیر: {$r->close_note}" : ''),
            NotificationService::recipientFromPersonnel($mission->personnel));
        return back()->with('ok', 'ماموریت بسته شد و به مامور اطلاع داده شد.');
    }

    public function destroy(Mission $mission)
    {
        $mission->delete();
        return redirect()->route('missions.index')->with('ok', 'ماموریت حذف شد.');
    }

    private function jToC(?string $j): ?\Carbon\Carbon
    {
        $j = $this->fa2en($j ?? '');
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }

    private function fa2en(string $s): string
    {
        return str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($s));
    }
}
