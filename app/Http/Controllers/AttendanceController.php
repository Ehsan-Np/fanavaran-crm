<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Personnel;
use App\Services\AttendanceImportService;
use App\Services\ExcelService;
use App\Services\ShiftEngine;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class AttendanceController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();
        $year = (int)$r->input('year', $now->getYear());
        $month = (int)$r->input('month', $now->getMonth());

        $start = (new Jalalian($year, $month, 1))->toCarbon();
        $days = (new Jalalian($year, $month, 1))->getMonthDays();
        $end = (new Jalalian($year, $month, $days))->toCarbon();

        $q = AttendanceRecord::with(['personnel.shiftAssignments'])->whereBetween('date', [$start, $end]);
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);
        if ($r->filled('team')) {
            $q->whereHas('personnel.shiftAssignments', fn ($w) => $w->where('team', $r->team));
        }
        $records = $q->orderBy('date')->orderBy('personnel_id')->paginate(100)->withQueryString();

        // گروه‌بندی رکوردها بر اساس تیم شیفت پرسنل (الف/ب/پ/بدون گروه)
        $grouped = $records->getCollection()->groupBy(function ($rec) {
            return optional($rec->personnel?->shiftAssignments?->last())->team ?: 'بدون گروه';
        })->sortKeysUsing(function ($a, $b) {
            $order = ['الف' => 0, 'ب' => 1, 'پ' => 2, 'بدون گروه' => 9];
            return ($order[$a] ?? 5) <=> ($order[$b] ?? 5);
        });

        $teamColors = [
            'الف' => \App\Models\AppSetting::get('team_color_alef', '#dbeafe'),
            'ب' => \App\Models\AppSetting::get('team_color_be', '#dcfce7'),
            'پ' => \App\Models\AppSetting::get('team_color_pe', '#fef3c7'),
            'بدون گروه' => '#f1f5f9',
        ];

        return view('attendance.index', [
            'records' => $records, 'grouped' => $grouped, 'teamColors' => $teamColors,
            'year' => $year, 'month' => $month,
            'personnel' => Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
        ]);
    }

    /** جدول حضورغیاب ماهانه یک پرسنل (مطابق فرم «گزارش حضور کارکنان» شرکت) */
    public function monthly(Request $r, Personnel $person)
    {
        $now = Jalalian::now();
        $year = (int) $r->input('year', $now->getYear());
        $month = (int) $r->input('month', $now->getMonth());
        $daysInMonth = (new Jalalian($year, $month, 1))->getMonthDays();

        $start = (new Jalalian($year, $month, 1))->toCarbon();
        $end = (new Jalalian($year, $month, $daysInMonth))->toCarbon()->endOfDay();

        $records = AttendanceRecord::with('sessions')->where('personnel_id', $person->id)
            ->whereBetween('date', [$start, $end])->get()
            ->keyBy(fn ($rec) => (int) explode('/', $rec->jdate)[2]);

        // نام روز هفته هر روز ماه
        $weekdays = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $weekdays[$d] = (new Jalalian($year, $month, $d))->format('%A');
        }
        // تعطیلات رسمی ماه
        $holidays = \App\Models\Holiday::where('jdate', 'like', sprintf('%d/%02d/%%', $year, $month))->get()
            ->keyBy(fn ($h) => (int) explode('/', $h->jdate)[2]);

        return view('attendance.monthly', [
            'person' => $person->load('jobTitle', 'department', 'shiftAssignments.pattern'),
            'records' => $records, 'weekdays' => $weekdays, 'holidays' => $holidays,
            'year' => $year, 'month' => $month, 'daysInMonth' => $daysInMonth,
        ]);
    }

    /** درون‌ریزی فایل حضورغیاب با فرمت رسمی شرکت (شناسایی خودکار پرسنل/ماه/سال از هدر) */
    public function importCompany(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv'], [], ['file' => 'فایل حضورغیاب']);
        $res = \App\Services\CompanyAttendanceImport::import(
            $r->file('file')->getRealPath(),
            $r->filled('personnel_id') ? (int) $r->personnel_id : null
        );

        if (!$res['personnel']) {
            return back()->with('err', implode(' ', $res['errors']))->with('import_errors', $res['errors']);
        }

        $monthName = \App\Models\Payslip::monthName($res['jmonth']);
        return redirect()->route('attendance.monthly', ['person' => $res['personnel']->id, 'year' => $res['jyear'], 'month' => $res['jmonth']])
            ->with('ok', "فایل فرمت شرکت ایمپورت شد: {$res['saved']} روز برای {$res['personnel']->full_name} — {$monthName} {$res['jyear']}")
            ->with('import_errors', $res['errors']);
    }

    public function store(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'jdate' => 'required',
            'day_type' => 'required',
        ]);
        $p = Personnel::findOrFail($r->personnel_id);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        $date = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon();

        $existing = AttendanceRecord::where('personnel_id', $p->id)->whereDate('date', $date)->first();
        $original = $existing?->getOriginal();

        /* ═══ (v5.14) بازه‌های چندگانه ورود/خروج (مرخصی ساعتی وسط شیفت) ═══
         * sessions[] = [{in, out, gap_reason}, ...] — اگر چند بازه ارسال شود:
         *  - check_in = اولین ورود، check_out = آخرین خروج
         *  - جمع دقایق «فاصله‌های با علت مرخصی ساعتی» → hourly_leave_minutes خودکار
         *  - کارکرد واقعی = جمع بازه‌ها (موتور از hourly_leave کسر می‌کند) */
        $sessions = collect((array) $r->input('sessions', []))
            ->map(fn ($s) => [
                'in' => AttendanceImportService::normalizeTime($s['in'] ?? ''),
                'out' => AttendanceImportService::normalizeTime($s['out'] ?? ''),
                'gap_reason' => in_array($s['gap_reason'] ?? '', ['hourly_leave', 'mission', 'break', 'other']) ? $s['gap_reason'] : null,
            ])
            ->filter(fn ($s) => $s['in'] || $s['out'])
            ->values();

        $checkIn = AttendanceImportService::normalizeTime($r->check_in);
        $checkOut = AttendanceImportService::normalizeTime($r->check_out);
        $hourlyLeave = (int) $r->input('hourly_leave_minutes', 0);

        if ($sessions->count() >= 2) {
            // چند بازه: اولین ورود و آخرین خروج + محاسبه خودکار مرخصی ساعتی از گپ‌ها
            $checkIn = $sessions->first()['in'] ?: $checkIn;
            $checkOut = $sessions->last()['out'] ?: $checkOut;
            $gapLeave = 0;
            for ($i = 0; $i < $sessions->count() - 1; $i++) {
                $outT = $sessions[$i]['out']; $inNext = $sessions[$i + 1]['in'];
                if ($outT && $inNext && ($sessions[$i]['gap_reason'] ?? '') === 'hourly_leave') {
                    $gapLeave += max(0, (strtotime($inNext) - strtotime($outT)) / 60);
                }
            }
            if ($gapLeave > 0) $hourlyLeave = (int) round($gapLeave);
        } elseif ($sessions->count() === 1) {
            $checkIn = $sessions[0]['in'] ?: $checkIn;
            $checkOut = $sessions[0]['out'] ?: $checkOut;
        }

        /* 🛡 (v5.54) گارد استراحت ماده ۵۳: پس از شیفت شب، ورود جدید تا پایان
         * استراحت قانونی مسدود — مدیر با تیک صریح «override_rest» (اضطراری) عبور می‌کند
         * که در نوت رکورد هم ثبت می‌شود (ردپای ممیزی). */
        $note = $r->note;
        if ($r->day_type === 'work' && $checkIn) {
            $violation = \App\Services\AttendanceGuard::restViolation($p, $date->copy(), $checkIn);
            if ($violation) {
                if (!$r->boolean('override_rest')) {
                    return back()->withInput()->withErrors(['check_in' => $violation['msg']
                        . ' برای ثبت اضطراری، تیک «ثبت با وجود استراحت قانونی» را بزنید.']);
                }
                $note = trim(($note ? $note . ' | ' : '') . '⚠ ثبت با override ماده ۵۳ توسط ' . ($r->user()->name ?? 'مدیر'));
            }
        }

        $rec = ShiftEngine::upsertAttendance($p, $date, [
            'day_type' => $r->day_type,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'check_out_next_day' => $r->boolean('check_out_next_day'),
            'hourly_leave_minutes' => $hourlyLeave,
            'note' => $note,
            'source' => 'manual',
        ]);

        // ذخیره بازه‌ها (جایگزینی کامل — idempotent)
        \App\Models\AttendanceSession::where('attendance_record_id', $rec->id)->delete();
        foreach ($sessions as $i => $s) {
            \App\Models\AttendanceSession::create([
                'attendance_record_id' => $rec->id, 'seq' => $i + 1,
                'in_time' => $s['in'] ?: null, 'out_time' => $s['out'] ?: null,
                'gap_reason' => $i < $sessions->count() - 1 ? $s['gap_reason'] : null,
            ]);
        }

        if ($original) \App\Services\AuditLogger::updated($rec, $original);
        else \App\Services\AuditLogger::created($rec);
        return back()->with('ok', ($original ? 'رکورد حضور ویرایش شد' : 'رکورد حضور ثبت شد')
            . ($sessions->count() >= 2 ? ' — ' . $sessions->count() . ' بازه ورود/خروج و ' . $hourlyLeave . ' دقیقه مرخصی ساعتی خودکار محاسبه شد.' : '.'));
    }

    public function destroy(AttendanceRecord $record)
    {
        \App\Services\AuditLogger::deleted($record);
        $record->delete();
        return back()->with('ok', 'رکورد حذف شد.');
    }

    public function template()
    {
        $path = storage_path('app/attendance_template.xlsx');
        ExcelService::attendanceTemplate($path);
        return response()->download($path, 'قالب-حضور-غیاب-با-نمونه-شیفت‌ها.xlsx');
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $res = AttendanceImportService::import($r->file('file')->getRealPath());
        return back()->with('ok', "{$res['saved']} رکورد حضور ثبت شد.")->with('import_errors', $res['errors']);
    }
}
