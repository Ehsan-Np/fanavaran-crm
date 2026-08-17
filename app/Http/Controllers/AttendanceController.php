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

        $records = AttendanceRecord::where('personnel_id', $person->id)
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
        $rec = ShiftEngine::upsertAttendance($p, $date, [
            'day_type' => $r->day_type,
            'check_in' => AttendanceImportService::normalizeTime($r->check_in),
            'check_out' => AttendanceImportService::normalizeTime($r->check_out),
            'check_out_next_day' => $r->boolean('check_out_next_day'),
            'hourly_leave_minutes' => (int)$r->input('hourly_leave_minutes', 0),
            'note' => $r->note,
            'source' => 'manual',
        ]);
        if ($original) \App\Services\AuditLogger::updated($rec, $original);
        else \App\Services\AuditLogger::created($rec);
        return back()->with('ok', $original ? 'رکورد حضور ویرایش شد — تغییرات در تاریخچه ثبت گردید.' : 'رکورد حضور ثبت شد.');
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
