<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\InsuranceHistory;
use App\Models\Personnel;
use App\Services\SeniorityService;
use Illuminate\Http\Request;

/**
 * سنوات — سوابق بیمه تامین اجتماعی + محاسبه حق سنوات (ماده ۲۴ قانون کار)
 */
class SeniorityController extends Controller
{
    /** فهرست سنوات همه پرسنل */
    public function index(Request $r)
    {
        $q = Personnel::where('status', 'active')->with(['jobTitle']);
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('first_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%")
                ->orWhere('national_code', 'like', "%$s%")->orWhere('code', 'like', "%$s%"));
        }
        $personnel = $q->orderBy('code')->get()->map(function ($p) {
            $calc = SeniorityService::calculate($p);
            $p->seniority = $calc;
            return $p;
        });

        return view('seniority.index', [
            'personnel' => $personnel,
            'workshopName' => AppSetting::get('company_workshop_name', 'شرکت فن آوران دریا'),
            'workshopCode' => AppSetting::get('company_workshop_code', ''),
            'totals' => [
                'people' => $personnel->count(),
                'with_history' => $personnel->filter(fn ($p) => $p->seniority['all_days'] > 0)->count(),
                'total_amount' => $personnel->sum(fn ($p) => $p->seniority['amount']),
            ],
        ]);
    }

    /** پرونده سنوات یک پرسنل: سوابق + آپلود + محاسبه */
    public function show(Personnel $person)
    {
        return view('seniority.show', [
            'person' => $person,
            'histories' => InsuranceHistory::where('personnel_id', $person->id)
                ->orderBy('jyear')->orderBy('record_type')->get(),
            'calc' => SeniorityService::calculate($person),
            'months' => InsuranceHistory::MONTHS,
            'workshopName' => AppSetting::get('company_workshop_name', 'شرکت فن آوران دریا'),
            'workshopCode' => AppSetting::get('company_workshop_code', ''),
        ]);
    }

    /** ذخیره نام + شماره کارگاه شرکت (مبنای تشخیص سوابق مرتبط) */
    public function saveWorkshop(Request $r)
    {
        $r->validate([
            'company_workshop_name' => 'required|string|max:180',
            'company_workshop_code' => 'nullable|string|max:120',
        ], [], ['company_workshop_name' => 'نام کارگاه', 'company_workshop_code' => 'شماره کارگاه']);
        AppSetting::set('company_workshop_name', trim($r->company_workshop_name));
        // چند شماره کارگاه با کاما (کارخانه بندرجاسک + دفتر شیراز) — فقط ارقام نگه داشته می‌شود
        $codes = collect(explode(',', (string) $r->input('company_workshop_code', '')))
            ->map(fn ($c) => preg_replace('/\D/', '', $c))->filter()->implode(',');
        AppSetting::set('company_workshop_code', $codes);
        return back()->with('ok', 'مشخصات کارگاه شرکت ذخیره شد — تطبیق سوابق: اول «شماره کارگاه» (ملاک قاطع در مغایرت نام)، سپس نام کارگاه.');
    }

    /** بازتطبیق همه سوابق موجود با نام/شماره کارگاه فعلی (پس از تغییر تنظیمات) */
    public function rematchAll()
    {
        $name = (string) AppSetting::get('company_workshop_name', '');
        $codes = (string) AppSetting::get('company_workshop_code', '');
        $changed = 0;
        foreach (\App\Models\InsuranceHistory::all() as $h) {
            $should = \App\Models\InsuranceHistory::defaultCounted($h->record_type, $h->workshop_name, $name, $h->workshop_code, $codes);
            if ((bool) $h->counted !== $should) { $h->update(['counted' => $should]); $changed++; }
        }
        foreach (\App\Models\Personnel::whereHas('insuranceHistories')->get() as $p) {
            \App\Services\SeniorityService::refreshCache($p);
        }
        return back()->with('ok', $changed
            ? "بازتطبیق انجام شد — وضعیت «لحاظ در سنوات» {$changed} سطر بر اساس شماره/نام کارگاه اصلاح شد."
            : 'بازتطبیق انجام شد — همه سطرها از قبل درست بودند.');
    }

    /**
     * درون‌ریزی گروهی: آپلود چند فایل PDF یکجا —
     * صاحب هر فایل از روی «کد ملی ← شماره بیمه ← نام + تاریخ تولد» داخل خود PDF شناسایی می‌شود.
     */
    public function bulkUpload(Request $r)
    {
        $r->validate([
            'files' => 'required|array|min:1|max:40',
            'files.*' => 'file|mimes:pdf|max:10240',
        ], [], ['files' => 'فایل‌های سوابق', 'files.*' => 'فایل PDF']);

        @set_time_limit(600);
        $report = [];

        foreach ($r->file('files') as $file) {
            $orig = $file->getClientOriginalName();
            try {
                $path = $file->getRealPath();

                // ۱) شناسایی صاحب فایل از هدر PDF
                $raw = \App\Services\SeniorityService::rawText($path);
                $identity = \App\Services\SeniorityService::extractIdentity($raw);
                [$person, $method] = \App\Services\SeniorityService::matchPersonnel($identity);

                if (!$person) {
                    $report[] = [
                        'file' => $orig, 'status' => 'failed',
                        'msg' => 'صاحب فایل شناسایی نشد — کد ملی: ' . ($identity['national_code'] ?: '؟')
                               . '، بیمه: ' . ($identity['insurance_number'] ?: '؟')
                               . '. این فایل را از پرونده خود پرسنل به‌صورت تکی آپلود کنید.',
                    ];
                    continue;
                }

                // ۲) استخراج سوابق و ذخیره
                $res = \App\Services\SeniorityService::extractFromPdf($path);
                if (empty($res['rows'])) {
                    $report[] = ['file' => $orig, 'status' => 'failed', 'msg' => 'سطر سابقه‌ای در فایل پیدا نشد.'];
                    continue;
                }
                $saved = \App\Services\SeniorityService::saveRows($person, $res['rows'], $res['engine'] === 'pdftotext' ? 'pdf' : 'pdf-php');

                // ۳) تکمیل شماره بیمه پرونده پرسنل در صورت خالی بودن
                if (!$person->insurance_number && $identity['insurance_number']) {
                    $person->update(['insurance_number' => $identity['insurance_number']]);
                }

                $calc = \App\Services\SeniorityService::calculate($person->fresh());
                $report[] = [
                    'file' => $orig, 'status' => 'ok',
                    'person' => $person->full_name, 'person_id' => $person->id, 'method' => $method,
                    'msg' => "{$saved['saved']} سال جدید + {$saved['updated']} به‌روزرسانی — جمع لحاظ‌شده: " . number_format($calc['counted_days']) . ' روز'
                           . (($saved['review'] ?? 0) > 0 ? " (⚠ {$saved['review']} سطر نیاز به بازبینی)" : ''),
                ];
            } catch (\Throwable $e) {
                $report[] = ['file' => $orig, 'status' => 'failed', 'msg' => 'خطا: ' . $e->getMessage()];
            }
        }

        $ok = count(array_filter($report, fn ($x) => $x['status'] === 'ok'));
        $fail = count($report) - $ok;

        return back()
            ->with($fail === 0 ? 'ok' : ($ok > 0 ? 'ok' : 'err'),
                "درون‌ریزی گروهی: $ok فایل با موفقیت تخصیص یافت" . ($fail ? "، $fail فایل ناموفق (جزئیات در جدول زیر)" : '.'))
            ->with('bulk_report', $report);
    }

    /** آپلود PDF گزارش سوابق تامین اجتماعی برای یک پرسنل */
    public function upload(Request $r, Personnel $person)
    {
        $r->validate(['file' => 'required|file|mimes:pdf|max:10240'], [], ['file' => 'فایل گزارش سوابق']);

        try {
            $res = SeniorityService::extractFromPdf($r->file('file')->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('err', 'خواندن PDF ناموفق بود: ' . $e->getMessage());
        }

        if (empty($res['rows'])) {
            return back()->with('err', 'هیچ سطر سابقه‌ای در فایل پیدا نشد — مطمئن شوید فایل «گزارش کلیه سوابق» رسمی سامانه تامین اجتماعی است.');
        }

        $saved = SeniorityService::saveRows($person, $res['rows'], $res['engine'] === 'pdftotext' ? 'pdf' : 'pdf-php');

        $msg = "سوابق بیمه ایمپورت شد: {$saved['saved']} سال جدید + {$saved['updated']} سال به‌روزرسانی.";
        if (($saved['review'] ?? 0) > 0) {
            $msg .= " ⚠ {$saved['review']} سطر نیاز به بازبینی چینش ماه‌ها دارد (جمع سال صحیح است) — در جدول ویرایش کنید.";
        }
        return back()->with('ok', $msg);
    }

    /** افزودن/ویرایش دستی یک سطر سابقه */
    public function storeRow(Request $r, Personnel $person)
    {
        $data = $this->validatedRow($r);
        $row = InsuranceHistory::create($data + ['personnel_id' => $person->id, 'source' => 'manual']);
        $row->recalcTotal();
        SeniorityService::refreshCache($person);
        return back()->with('ok', 'سطر سابقه سال ' . $data['jyear'] . ' ثبت شد.');
    }

    public function updateRow(Request $r, InsuranceHistory $history)
    {
        $data = $this->validatedRow($r);
        $history->update($data);
        $history->recalcTotal();
        SeniorityService::refreshCache($history->personnel);
        return back()->with('ok', 'سطر سابقه به‌روزرسانی شد.');
    }

    public function destroyRow(InsuranceHistory $history)
    {
        $p = $history->personnel;
        $history->delete();
        SeniorityService::refreshCache($p);
        return back()->with('ok', 'سطر سابقه حذف شد.');
    }

    /** تغییر وضعیت «لحاظ در سنوات» */
    public function toggleCounted(InsuranceHistory $history)
    {
        $history->update(['counted' => !$history->counted]);
        SeniorityService::refreshCache($history->personnel);
        return back()->with('ok', $history->counted
            ? 'این سابقه در محاسبه سنوات لحاظ می‌شود.'
            : 'این سابقه از محاسبه سنوات خارج شد.');
    }

    /** اصلاح دستی روزها + یادداشت */
    public function saveAdjust(Request $r, Personnel $person)
    {
        $r->validate([
            'seniority_adjust_days' => 'required|integer|min:-10000|max:20000',
            'seniority_notes' => 'nullable|string|max:1000',
        ], [], ['seniority_adjust_days' => 'روزهای اصلاحی', 'seniority_notes' => 'یادداشت']);

        $person->update($r->only('seniority_adjust_days', 'seniority_notes'));
        SeniorityService::refreshCache($person);
        return back()->with('ok', 'اصلاحیه سنوات ذخیره شد.');
    }

    /** خروجی اکسل سنوات همه پرسنل */
    public function export()
    {
        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('سنوات پرسنل');
        $headers = ['کد پرسنلی', 'نام و نام خانوادگی', 'کد ملی', 'روز کارکرد لحاظ‌شده', 'سنوات (سال/ماه/روز)',
            'مزد روزانه (ریال)', 'حق سنوات هر سال (ریال)', 'ذخیره سنوات کل (ریال)', 'روزهای اصلاحی', 'یادداشت'];
        $sheet->fromArray($headers, null, 'A1');
        $row = 2;
        foreach (Personnel::where('status', 'active')->orderBy('code')->get() as $p) {
            $c = SeniorityService::calculate($p);
            $b = $c['breakdown'];
            $sheet->fromArray([
                $p->code, $p->full_name, $p->national_code, $c['counted_days'],
                "{$b['years']} سال و {$b['months']} ماه و {$b['days']} روز",
                $c['daily_wage'], $c['per_year'], $c['amount'], $c['adjust_days'], $p->seniority_notes,
            ], null, "A$row");
            $row++;
        }
        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A5F']],
        ]);
        foreach (range(1, 10) as $ci) $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        $path = storage_path('app/seniority_export.xlsx');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($path);
        return response()->download($path, 'سنوات-پرسنل-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ---------------- helpers ---------------- */

    private function validatedRow(Request $r): array
    {
        $rules = [
            'jyear' => 'required|integer|min:1300|max:1500',
            'record_type' => 'required|string|max:60',
            'branch_name' => 'nullable|string|max:100',
            'workshop_code' => 'nullable|string|max:20',
            'workshop_name' => 'nullable|string|max:180',
            'counted' => 'nullable|boolean',
        ];
        for ($m = 1; $m <= 12; $m++) $rules['m' . $m] = 'nullable|integer|min:0|max:31';
        $data = $r->validate($rules, [], ['jyear' => 'سال', 'record_type' => 'نوع سابقه']);
        for ($m = 1; $m <= 12; $m++) $data['m' . $m] = (int) ($data['m' . $m] ?? 0);
        $data['counted'] = $r->boolean('counted');
        $data['total_days'] = 0;
        for ($m = 1; $m <= 12; $m++) $data['total_days'] += $data['m' . $m];
        return $data;
    }
}
