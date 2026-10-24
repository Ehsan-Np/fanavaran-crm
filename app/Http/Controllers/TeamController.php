<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\LeaveRequest;
use App\Models\MoneyRequest;
use App\Models\Personnel;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 👥 (v5.56) داشبورد سرپرست «تیم من» — سوار بر چارت پویا (personnel.supervisor_id از v5.54)
 *
 * هر سرپرست (بدون نیاز به هیچ مجوز اداری) فقط زیرمجموعه‌های «مستقیم» خودش را می‌بیند:
 *  ▸ وضعیت امروز: حاضر / غایب / مرخصی / شیفت موردانتظار (override یا الگوی چرخشی)
 *  ▸ مانده مرخصی استحقاقی سال جاری (LeaveBalanceService — همان منطق فیش)
 *  ▸ تاخیر و کسرکار ماه جاری (کاردکس late/penalty از v5.54)
 *  ▸ درخواست‌های باز (مرخصی/مساعده/وام در گردش) + تسک‌های باز
 * هیچ داده مزدی (حقوق/فیش) نمایش داده نمی‌شود — حریم مزدی فقط با مجوز payroll.
 */
class TeamController extends Controller
{
    public function index(Request $r)
    {
        $me = auth()->user()?->personnel_id;
        abort_unless($me, 403, 'حساب شما به پرونده پرسنلی متصل نیست.');

        $team = Personnel::with('department', 'jobTitle')
            ->where('supervisor_id', $me)->where('status', 'active')
            ->orderByRaw('CAST(code AS INTEGER) ASC')->get();

        $now = Jalalian::now();
        $today = now()->startOfDay();
        $todayJ = $now->format('Y/m/d');
        $monthStart = (new Jalalian($now->getYear(), $now->getMonth(), 1))->toCarbon()->startOfDay();
        $ids = $team->pluck('id');

        /* یک کوئری برای هر مجموعه — نه N+1 */
        $todayRecords = AttendanceRecord::whereIn('personnel_id', $ids)->whereDate('date', $today)->get()->keyBy('personnel_id');
        $monthAgg = AttendanceRecord::whereIn('personnel_id', $ids)->where('date', '>=', $monthStart)
            ->selectRaw('personnel_id, SUM(late_minutes) late, SUM(penalty_minutes) penalty, SUM(worked_minutes) worked, SUM(overtime_minutes) ot')
            ->groupBy('personnel_id')->get()->keyBy('personnel_id');
        $openLeaves = LeaveRequest::whereIn('personnel_id', $ids)->whereIn('status', ['pending', 'in_approval'])
            ->selectRaw('personnel_id, COUNT(*) n')->groupBy('personnel_id')->pluck('n', 'personnel_id');
        $openMoney = MoneyRequest::whereIn('personnel_id', $ids)->whereIn('status', ['pending', 'in_approval'])
            ->selectRaw('personnel_id, COUNT(*) n')->groupBy('personnel_id')->pluck('n', 'personnel_id');
        $openTasks = \App\Models\Task::whereIn('assigned_to', $ids)->whereNotIn('status', ['done', 'cancelled'])
            ->selectRaw('assigned_to, COUNT(*) n')->groupBy('assigned_to')->pluck('n', 'assigned_to');
        $overrides = \App\Models\ShiftOverride::whereIn('personnel_id', $ids)->whereDate('date', $today)->get()->keyBy('personnel_id');

        $rows = $team->map(function (Personnel $p) use ($todayRecords, $monthAgg, $openLeaves, $openMoney, $openTasks, $overrides, $today, $now) {
            /* شیفت موردانتظار امروز: اول override روز، بعد الگوی تخصیص فعال */
            $shiftLabel = '—';
            if ($ov = $overrides->get($p->id)) {
                $shiftLabel = $ov->label . ($ov->start_time ? " {$ov->start_time}-{$ov->end_time}" : '');
            } else {
                $as = $p->shiftAssignments()
                    ->where('start_date', '<=', $today)
                    ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today))
                    ->latest('start_date')->first();
                if ($as && ($sh = \App\Services\ShiftEngine::expectedShift($as, $today->copy()))) {
                    $shiftLabel = "{$sh['start']}-{$sh['end']}";
                } elseif ($as) {
                    $shiftLabel = 'استراحت';
                }
            }

            $rec = $todayRecords->get($p->id);
            $status = match (true) {
                $rec && $rec->day_type === 'work' && $rec->check_in => '✅ حاضر' . ($rec->check_in ? " ({$rec->check_in})" : ''),
                $rec && in_array($rec->day_type, ['daily_leave', 'hourly_leave']) => '🏖 مرخصی',
                $rec && $rec->day_type === 'absence' => '❌ غایب',
                (bool) $rec => '📋 ' . $rec->day_type,
                default => '⏳ ثبت نشده',
            };

            $agg = $monthAgg->get($p->id);
            return (object) [
                'p' => $p,
                'status' => $status,
                'shift' => $shiftLabel,
                'leave_remaining' => round(\App\Services\LeaveBalanceService::remaining($p, $now->getYear()), 1),
                'late' => (int) ($agg->late ?? 0),
                'penalty' => (int) ($agg->penalty ?? 0),
                'worked_h' => round((int) ($agg->worked ?? 0) / 60),
                'ot_h' => round((int) ($agg->ot ?? 0) / 60, 1),
                'open_requests' => (int) ($openLeaves[$p->id] ?? 0) + (int) ($openMoney[$p->id] ?? 0),
                'open_tasks' => (int) ($openTasks[$p->id] ?? 0),
            ];
        });

        /* درخواست‌های در گردش که مرحله فعلی‌شان منتظر «تایید من» است —
         * تاییدکننده موثر مرحله با approverFor (سرپرست پویا یا شخص ثابت) حل می‌شود */
        $awaitingMe = 0;
        try {
            foreach (MoneyRequest::with('personnel')->where('status', 'in_approval')->get() as $mr) {
                $flow = \App\Models\ApprovalFlow::for($mr->type);
                $step = $flow?->steps->firstWhere('step_order', (int) $mr->current_step) ?? $flow?->steps->skip(((int) $mr->current_step) - 1)->first();
                if ($step && \App\Services\ApprovalEngine::approverFor($step, $mr)->id === $me) $awaitingMe++;
            }
            foreach (LeaveRequest::with('personnel')->where('flow_status', 'in_approval')->get() as $lr) {
                $flow = \App\Models\ApprovalFlow::for('leave');
                $step = $flow?->steps->firstWhere('step_order', (int) $lr->current_step) ?? $flow?->steps->skip(((int) $lr->current_step) - 1)->first();
                if ($step && \App\Services\ApprovalEngine::approverFor($step, $lr)->id === $me) $awaitingMe++;
            }
        } catch (\Throwable) {
        }

        return view('team.index', [
            'rows' => $rows,
            'now' => $now,
            'todayJ' => $todayJ,
            'awaitingMe' => $awaitingMe,
            'presentCount' => $rows->filter(fn ($x) => str_starts_with($x->status, '✅'))->count(),
        ]);
    }
}
