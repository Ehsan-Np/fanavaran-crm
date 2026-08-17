<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Personnel;
use App\Models\ShiftPattern;
use App\Services\AttendanceImportService;
use App\Services\RosterEngine;
use App\Services\ShiftEngine;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * جدول شیفت‌بندی ماهانه (Roster) + حضور و غیاب آنلاین روی همان جدول
 *
 * - تخصیص شیفت با تعیین «تیم در تاریخ مبدا چه شیفتی داشته» → برنامه کل ماه خودکار
 * - ثبت سریع ورود/خروج/مرخصی ساعتی از داخل جدول (پیش‌فرض = ساعت شیفت برنامه‌ریزی‌شده)
 */
class RosterController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();
        $year = (int)$r->input('year', $now->getYear());
        $month = (int)$r->input('month', $now->getMonth());
        $daysInMonth = (new Jalalian($year, $month, 1))->getMonthDays();

        $q = Personnel::where('status', 'active')->whereHas('shiftAssignments')->with('jobTitle');
        if ($r->filled('pattern_id')) {
            $q->whereHas('shiftAssignments', fn($w) => $w->where('shift_pattern_id', $r->pattern_id)
                ->where(fn($x) => $x->whereNull('end_date')->orWhere('end_date', '>=', now())));
        }
        if ($r->filled('team')) {
            $q->whereHas('shiftAssignments', fn($w) => $w->where('team', $r->team));
        }
        // مرتب‌سازی بر اساس گروه (الف → ب → پ → بدون تیم) سپس کد پرسنلی عددی
        $personnel = $q->with('shiftAssignments')->get()->sortBy(function ($p) {
            $team = optional($p->shiftAssignments->last())->team;
            $teamOrder = ['الف' => 0, 'ب' => 1, 'پ' => 2][$team] ?? 9;
            return sprintf('%d-%06d', $teamOrder, (int) $p->code);
        })->values();

        $roster = RosterEngine::monthRoster($personnel, $year, $month);

        // اعمال ویرایش‌های دستی شیفت (override) روی برنامه چرخشی
        $startD = (new Jalalian($year, $month, 1))->toCarbon();
        $endD = (new Jalalian($year, $month, $daysInMonth))->toCarbon()->endOfDay();
        $overrides = \App\Models\ShiftOverride::whereIn('personnel_id', $personnel->pluck('id'))
            ->whereBetween('date', [$startD, $endD])->get();
        foreach ($overrides as $ov) {
            $d = (int) explode('/', $ov->jdate)[2];
            if (!isset($roster[$ov->personnel_id])) continue;
            $roster[$ov->personnel_id]['days'][$d] = $ov->label === 'استراحت' ? null : [
                'label' => $ov->label,
                'start' => $ov->start_time ?: '—',
                'end' => $ov->end_time ?: '—',
                'crosses_midnight' => $ov->crosses_midnight,
                'override' => true,
            ];
            $roster[$ov->personnel_id]['overrides'][$d] = true;
        }

        // رنگ گروه‌ها (قابل تنظیم از تنظیمات)
        $teamColors = [
            'الف' => \App\Models\AppSetting::get('team_color_alef', '#dbeafe'),
            'ب' => \App\Models\AppSetting::get('team_color_be', '#dcfce7'),
            'پ' => \App\Models\AppSetting::get('team_color_pe', '#fef3c7'),
        ];

        // حضور ثبت‌شده ماه برای رنگ‌بندی سلول‌ها
        $start = (new Jalalian($year, $month, 1))->toCarbon();
        $end = (new Jalalian($year, $month, $daysInMonth))->toCarbon()->endOfDay();
        $attendance = AttendanceRecord::whereIn('personnel_id', $personnel->pluck('id'))
            ->whereBetween('date', [$start, $end])->get()
            ->groupBy(fn($rec) => $rec->personnel_id . '-' . (int)explode('/', $rec->jdate)[2]);

        return view('roster.index', [
            'roster' => $roster,
            'attendance' => $attendance,
            'year' => $year, 'month' => $month, 'daysInMonth' => $daysInMonth,
            'patterns' => ShiftPattern::where('active', 1)->get(),
            'allPersonnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'today' => [$now->getYear(), $now->getMonth(), $now->getDay()],
            'teamColors' => $teamColors,
        ]);
    }

    /** ذخیره رنگ دلخواه گروه‌ها */
    public function saveTeamColors(Request $r)
    {
        $r->validate([
            'team_color_alef' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'team_color_be' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'team_color_pe' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [], ['team_color_alef' => 'رنگ گروه الف', 'team_color_be' => 'رنگ گروه ب', 'team_color_pe' => 'رنگ گروه پ']);
        foreach (['team_color_alef', 'team_color_be', 'team_color_pe'] as $k) {
            \App\Models\AppSetting::set($k, $r->input($k));
        }
        return back()->with('ok', 'رنگ گروه‌ها ذخیره شد.');
    }

    /** ویرایش دستی شیفت یک روز (override) */
    public function overrideShift(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'year' => 'required|integer', 'month' => 'required|integer', 'day' => 'required|integer',
            'label' => 'required|in:صبح,عصر,شب,استراحت,حذف',
            'start_time' => 'nullable|string|max:5',
            'end_time' => 'nullable|string|max:5',
            'note' => 'nullable|string|max:200',
        ], [], ['label' => 'نوع شیفت']);

        $j = new Jalalian((int) $r->year, (int) $r->month, (int) $r->day);
        $date = $j->toCarbon()->toDateString();
        $jdate = $j->format('Y/m/d');

        if ($r->label === 'حذف') {
            $ov = \App\Models\ShiftOverride::where('personnel_id', $r->personnel_id)->whereDate('date', $date)->first();
            if ($ov) { \App\Services\AuditLogger::deleted($ov); $ov->delete(); }
            return back()->with('ok', 'ویرایش دستی حذف شد — برنامه چرخشی خودکار برگشت.');
        }

        $crosses = $r->label === 'شب' || ($r->start_time && $r->end_time && $r->end_time < $r->start_time);
        $existing = \App\Models\ShiftOverride::where('personnel_id', $r->personnel_id)->whereDate('date', $date)->first();
        $original = $existing?->getOriginal();
        $payload = ['jdate' => $jdate, 'label' => $r->label,
             'start_time' => $r->start_time ?: match ($r->label) { 'صبح' => '07:00', 'شب' => '19:00', 'عصر' => '15:00', default => null },
             'end_time' => $r->end_time ?: match ($r->label) { 'صبح' => '19:00', 'شب' => '07:00', 'عصر' => '23:00', default => null },
             'crosses_midnight' => $crosses, 'note' => $r->note,
             'created_by' => $r->user()?->id];
        // نکته: updateOrCreate با رشته تاریخ، رکوردِ ذخیره‌شده با ساعت 00:00:00 را
        // پیدا نمی‌کرد و درج تکراری → خطای UNIQUE می‌داد؛ update مستقیم امن است.
        if ($existing) { $existing->update($payload); $ov = $existing; }
        else { $ov = \App\Models\ShiftOverride::create($payload + ['personnel_id' => $r->personnel_id, 'date' => $date]); }
        // تاریخچه: چه کسی شیفت را از چه به چه تغییر داد
        if ($original) \App\Services\AuditLogger::updated($ov, $original);
        else \App\Services\AuditLogger::created($ov);
        return back()->with('ok', 'شیفت روز ' . $r->day . ' به «' . $r->label . '» ویرایش شد — تغییر در تاریخچه ثبت گردید.');
    }

    /** تخصیص/تغییر شیفت با تعیین وضعیت تیم در تاریخ مبدا */
    public function assign(Request $r)
    {
        $r->validate([
            'personnel_ids' => 'required|array|min:1',
            'shift_pattern_id' => 'required|exists:shift_patterns,id',
            'anchor_jdate' => 'required',
            'start_slot' => 'required',
        ]);
        $anchor = $this->jToC($r->anchor_jdate);
        if (!$anchor) return back()->withErrors(['anchor_jdate' => 'تاریخ مبدا نامعتبر است.']);

        $pattern = ShiftPattern::findOrFail($r->shift_pattern_id);
        // آفست بر اساس نوع الگو
        $offset = match ($pattern->type) {
            'cycle_12_24' => RosterEngine::offsetFromStart($r->start_slot), // morning|night|rest
            'rotating_8h' => (int)$r->start_slot,                          // 0|1|2 هفته صبح/عصر/شب
            default => (int)$r->start_slot,                                // جابجایی روز چرخه
        };

        $count = 0;
        foreach (Personnel::whereIn('id', $r->personnel_ids)->get() as $p) {
            // بستن تخصیص قبلی
            $p->shiftAssignments()->whereNull('end_date')->update(['end_date' => $anchor->copy()->subDay()]);
            $p->shiftAssignments()->create([
                'shift_pattern_id' => $pattern->id,
                'team' => $r->team ?: null,
                'start_date' => $anchor,
                'anchor_date' => $anchor,
                'team_offset' => $offset,
            ]);
            $count++;
        }
        return back()->with('ok', "شیفت «{$pattern->name}» برای {$count} نفر از تاریخ {$r->anchor_jdate} تنظیم شد — برنامه تا پایان ماه خودکار محاسبه می‌شود.");
    }

    /** ثبت سریع حضور از داخل جدول شیفت (ورود/خروج/مرخصی/غیبت) */
    public function attendance(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'year' => 'required|integer', 'month' => 'required|integer', 'day' => 'required|integer',
            'action' => 'required|in:present,absent,daily_leave,rest,custom',
        ]);
        $p = Personnel::findOrFail($r->personnel_id);
        $date = (new Jalalian((int)$r->year, (int)$r->month, (int)$r->day))->toCarbon();

        // شیفت برنامه‌ریزی‌شده این روز (برای پر کردن پیش‌فرض ساعت‌ها)
        $assignment = $p->shiftAssignments()->with('pattern')
            ->where('start_date', '<=', $date)
            ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $date))
            ->latest('start_date')->first();
        $planned = $assignment ? RosterEngine::shiftFor($assignment, $date) : null;

        $data = match ($r->action) {
            'present' => [
                'day_type' => 'work',
                'check_in' => AttendanceImportService::normalizeTime($r->input('check_in')) ?? ($planned['start'] ?? '07:00'),
                'check_out' => AttendanceImportService::normalizeTime($r->input('check_out')) ?? ($planned['end'] === '24:00' ? '00:00' : ($planned['end'] ?? '19:00')),
                'check_out_next_day' => $r->has('check_out_next_day')
                    ? $r->boolean('check_out_next_day')
                    : (bool)($planned['crosses_midnight'] ?? false),
                'hourly_leave_minutes' => (int)$r->input('hourly_leave_minutes', 0),
                'note' => $r->input('note'),
                'source' => 'roster',
            ],
            'absent' => ['day_type' => 'absence', 'check_in' => null, 'check_out' => null, 'source' => 'roster', 'note' => $r->input('note')],
            'daily_leave' => ['day_type' => 'daily_leave', 'check_in' => null, 'check_out' => null, 'source' => 'roster', 'note' => $r->input('note')],
            'rest' => ['day_type' => 'rest', 'check_in' => null, 'check_out' => null, 'source' => 'roster', 'note' => $r->input('note')],
            'custom' => [
                'day_type' => 'work',
                'check_in' => AttendanceImportService::normalizeTime($r->input('check_in')),
                'check_out' => AttendanceImportService::normalizeTime($r->input('check_out')),
                'check_out_next_day' => $r->boolean('check_out_next_day'),
                'hourly_leave_minutes' => (int)$r->input('hourly_leave_minutes', 0),
                'note' => $r->input('note'),
                'source' => 'roster',
            ],
        };

        ShiftEngine::upsertAttendance($p, $date, $data);
        return back()->with('ok', 'حضور ' . $p->full_name . ' برای ' . $r->year . '/' . str_pad($r->month, 2, '0', STR_PAD_LEFT) . '/' . str_pad($r->day, 2, '0', STR_PAD_LEFT) . ' ثبت شد.');
    }

    private function jToC(?string $j): ?\Carbon\Carbon
    {
        if (!$j) return null;
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }
}
