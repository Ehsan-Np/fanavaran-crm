<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Services\EydiService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * اشتغال (ترک کار/اخراج)، طب کار، خدمت سربازی + گزارش عیدی و سنوات
 */
class EmploymentController extends Controller
{
    /* ================= ترک کار / اخراج ================= */

    public function terminate(Request $r, Personnel $person)
    {
        $r->validate([
            'termination_jdate' => 'required',
            'termination_type' => 'required|in:resigned,fired,retired,contract_end',
            'termination_reason' => 'nullable|string|max:1000',
        ]);
        $date = $this->jToC($r->termination_jdate);
        if (!$date) return back()->withErrors(['termination_jdate' => 'تاریخ شمسی نامعتبر است.']);
        if ($person->hire_date && $date->lt($person->hire_date)) {
            return back()->withErrors(['termination_jdate' => 'تاریخ ترک کار نمی‌تواند قبل از تاریخ استخدام (' . $person->jdate('hire_date') . ') باشد.']);
        }

        $person->update([
            'termination_date' => $date,
            'termination_type' => $r->termination_type,
            'termination_reason' => $r->termination_reason,
            'status' => 'inactive',
        ]);
        // بستن دوره اشتغال جاری در سوابق
        $person->employmentRecords()->whereNull('end_date')->latest('start_date')->first()?->update([
            'end_date' => $date, 'end_jdate' => $this->fa2en($r->termination_jdate),
            'end_type' => $r->termination_type, 'end_reason' => $r->termination_reason,
        ]) ?: $person->employmentRecords()->create([
            'start_date' => $person->hire_date ?? $date,
            'start_jdate' => $person->hire_date ? Jalalian::fromDateTime($person->hire_date)->format('Y/m/d') : $this->fa2en($r->termination_jdate),
            'end_date' => $date, 'end_jdate' => $this->fa2en($r->termination_jdate),
            'end_type' => $r->termination_type, 'end_reason' => $r->termination_reason,
            'registered_by' => $r->user()?->id,
        ]);
        // بستن تخصیص شیفت
        $person->shiftAssignments()->whereNull('end_date')->update(['end_date' => $date]);

        /* ═══ قطع کامل دسترسی به سامانه ═══
         * حساب غیرفعال + وضعیت «مسدود» + ابطال همه نشست‌های فعال (خروج فوری از همه دستگاه‌ها)
         * شماره موبایل برای پیامک/اطلاعیه در پرونده پرسنلی محفوظ می‌ماند. */
        foreach (\App\Models\User::where('personnel_id', $person->id)->get() as $u) {
            $u->update(['is_active' => false, 'approval_status' => 'blocked']);
            \DB::table('sessions')->where('user_id', $u->id)->delete();
        }

        $labels = ['resigned' => 'ترک کار', 'fired' => 'اخراج', 'retired' => 'بازنشستگی', 'contract_end' => 'پایان قرارداد'];

        // ایجاد خودکار فیش تسویه حساب (پیش‌نویس) برای واحد حسابداری
        $settlement = null;
        if (!\App\Models\Settlement::where('personnel_id', $person->id)->whereIn('status', ['draft', 'final'])->exists()) {
            try {
                $settlement = app(\App\Http\Controllers\SettlementController::class)
                    ->createForTermination($person, $r->termination_jdate, $r->user());
            } catch (\Throwable $e) {
                \Log::warning('auto settlement failed: ' . $e->getMessage());
            }
        }

        // 🔔 اطلاع فوری به واحد حسابداری/مدیریت برای تسویه حساب
        \App\Services\ManagementNotifier::notify(
            'ترک کار پرسنل — نیاز به تسویه حساب',
            "پرسنل: {$person->full_name} (کد {$person->code})\n"
            . "نوع خاتمه: {$labels[$r->termination_type]} — تاریخ: {$r->termination_jdate}\n"
            . ($r->termination_reason ? "علت: {$r->termination_reason}\n" : '')
            . ($settlement ? "فیش تسویه {$settlement->number} به‌صورت خودکار ایجاد شد — لطفاً بررسی و نهایی کنید.\n" : '')
            . 'دسترسی پرسنل به سامانه قطع شد؛ اسناد ترک کار از پرونده پرسنل قابل چاپ است.'
        );

        // پیامک اطلاع به خود پرسنل (تنها کانال باقی‌مانده پس از قطع دسترسی)
        if ($person->phone) {
            \App\Services\NotificationService::send(['kavenegar'],
                "همکار گرامی {$person->full_name}\n{$labels[$r->termination_type]} شما در تاریخ {$r->termination_jdate} در سامانه ثبت شد.\n"
                . "جهت تکمیل فرم‌های تسویه حساب و دریافت مطالبات، با واحد حسابداری هماهنگ فرمایید.\n"
                . \App\Services\Branding::get('sms_footer'),
                \App\Services\NotificationService::recipientFromPersonnel($person), $r->user()?->id);
        }

        return redirect()->route('personnel.show', $person)->with('ok',
            $labels[$r->termination_type] . ' ' . $person->full_name . ' در تاریخ ' . $r->termination_jdate . ' ثبت شد. '
            . '✓ دسترسی سامانه قطع شد ✓ حسابداری مطلع شد'
            . ($settlement ? ' ✓ فیش تسویه ' . $settlement->number . ' ایجاد شد' : '')
            . ' — اسناد ترک کار (تسویه/استعفا/گواهی کار) از تب «پرسنل ترک کار» قابل چاپ است.');
    }

    /** بازگشت به کار (استخدام مجدد) */
    public function rehire(Request $r, Personnel $person)
    {
        $r->validate(['rehire_jdate' => 'required']);
        $date = $this->jToC($r->rehire_jdate);
        if (!$date) return back()->withErrors(['rehire_jdate' => 'تاریخ نامعتبر است.']);

        $person->update([
            'hire_date' => $date, 'termination_date' => null,
            'termination_type' => null, 'termination_reason' => null, 'status' => 'active',
        ]);
        $person->employmentRecords()->create([
            'start_date' => $date, 'start_jdate' => $this->fa2en($r->rehire_jdate),
            'registered_by' => $r->user()?->id,
        ]);
        \App\Models\User::where('personnel_id', $person->id)->update(['is_active' => true]);
        return back()->with('ok', 'استخدام مجدد ' . $person->full_name . ' از ' . $r->rehire_jdate . ' ثبت شد.');
    }

    /* ================= طب کار ================= */

    public function updateMedical(Request $r, Personnel $person)
    {
        $r->validate([
            'medical_status' => 'required|in:has,missing',
            'medical_expire_jdate' => 'nullable',
            'medical_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:8192',
        ]);
        $data = ['medical_status' => $r->medical_status, 'medical_notes' => $r->medical_notes];
        if ($r->medical_status === 'has') {
            $exp = $this->jToC($r->medical_expire_jdate);
            $data['medical_expire_date'] = $exp?->toDateString();
            if ($r->hasFile('medical_file')) {
                $data['medical_file'] = $r->file('medical_file')->store('medical', 'public');
            }
        } else {
            // فاقد طب کار → اطلاع‌رسانی به پرسنل
            $data['medical_expire_date'] = null;
            NotificationService::send(['kavenegar'],
                "همکار گرامی {$person->full_name}\nطبق سوابق، شما فاقد گواهی «طب کار» معتبر هستید. لطفاً در اسرع وقت نسبت به دریافت گواهی طب کار اقدام و مدارک را به واحد منابع انسانی تحویل دهید.\nشرکت فن آوران دریا",
                NotificationService::recipientFromPersonnel($person), $r->user()?->id);
        }
        $person->update($data);
        return back()->with('ok', $r->medical_status === 'has'
            ? 'وضعیت طب کار ثبت و مدرک بارگذاری شد.'
            : 'وضعیت «فاقد طب کار» ثبت و پیامک اطلاع‌رسانی به پرسنل ارسال شد.');
    }

    /* ================= خدمت سربازی ================= */

    public function updateMilitary(Request $r, Personnel $person)
    {
        $r->validate([
            'military_served' => 'required|in:served,exempt,not_served',
            'military_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:8192',
        ]);
        $data = ['military_served' => $r->military_served];
        if (in_array($r->military_served, ['served', 'exempt']) && $r->hasFile('military_file')) {
            $data['military_file'] = $r->file('military_file')->store('military', 'public');
        }
        if ($r->military_served === 'not_served') $data['military_file'] = null;
        $person->update($data);
        return back()->with('ok', 'وضعیت خدمت سربازی ثبت شد.');
    }

    /* ================= گزارش عیدی و سنوات ================= */

    public function eydi(Request $r)
    {
        $year = (int)$r->input('year', Jalalian::now()->getYear());
        return view('employment.eydi', [
            'year' => $year,
            'rows' => EydiService::yearReport($year),
            'settings' => \App\Models\PayrollSetting::forYear($year),
        ]);
    }

    public function eydiExport(Request $r)
    {
        $year = (int)$r->input('year', Jalalian::now()->getYear());
        $rows = EydiService::yearReport($year);

        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('عیدی و سنوات ' . $year);
        $sheet->fromArray(['کد پرسنلی', 'نام و نام خانوادگی', 'کد ملی', 'مزد روزانه', 'پایه ماهانه',
            'روزهای کارکرد', 'درصد سال', 'عیدی سال کامل', 'سقف قانونی', 'عیدی قابل پرداخت',
            'حق سنوات قابل پرداخت', 'جمع عیدی و سنوات'], null, 'A1');
        $rIdx = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['personnel']->code, $row['personnel']->full_name, $row['personnel']->national_code,
                $row['eydi']['daily_wage'], $row['eydi']['monthly_base'],
                $row['eydi']['worked_days'], $row['eydi']['ratio'] . '%',
                $row['eydi']['full_eydi'], $row['eydi']['cap'], $row['eydi']['eydi'],
                $row['severance']['severance'], $row['eydi']['eydi'] + $row['severance']['severance'],
            ], null, 'A' . $rIdx++);
        }
        foreach (range('A', 'L') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);
        $sheet->getStyle('D2:L' . $rIdx)->getNumberFormat()->setFormatCode('#,##0');
        $path = storage_path("app/eydi_{$year}.xlsx");
        (new Xlsx($ss))->save($path);
        return response()->download($path, "عیدی-و-سنوات-{$year}.xlsx");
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
