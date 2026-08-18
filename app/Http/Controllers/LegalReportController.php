<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AttendanceRecord;
use App\Models\Personnel;
use App\Services\InsuranceListService;
use App\Services\LeaveBalanceService;
use App\Services\TaxListService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * گزارش‌های قانونی ماهانه:
 *  - لیست بیمه تامین اجتماعی (ماده ۳۹ ق.ت.ا) + فایل دیسکت
 *  - فهرست مالیات حقوق (ماده ۸۶ ق.م.م)
 *  - کارت مرخصی سالانه (مواد ۶۴/۶۶/۷۱ ق.کار)
 *  - پایش سقف اضافه‌کاری ۴ ساعت (تبصره ماده ۵۹)
 *  - پرسنل فعال بدون شماره بیمه (ماده ۱۴۸)
 */
class LegalReportController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();
        $year = (int) $r->input('year', $now->getYear());
        $month = (int) $r->input('month', max(1, $now->getMonth() - 1)); // پیش‌فرض: ماه قبل (مهلت ارسال)

        $insurance = InsuranceListService::build($year, $month);
        $tax = TaxListService::build($year, $month);

        // پایش تبصره ماده ۵۹: روزهایی که اضافه‌کار > ۴ ساعت بوده
        $daysInMonth = (new Jalalian($year, $month, 1))->getMonthDays();
        $start = (new Jalalian($year, $month, 1))->toCarbon()->startOfDay();
        $end = (new Jalalian($year, $month, $daysInMonth))->toCarbon()->endOfDay();
        $otViolations = AttendanceRecord::with('personnel')
            ->whereBetween('date', [$start, $end])
            ->where('overtime_minutes', '>', 240)
            ->get()
            ->filter(fn ($rec) => $rec->personnel)
            ->groupBy('personnel_id')
            ->map(fn ($g) => [
                'personnel' => $g->first()->personnel,
                'days' => $g->count(),
                'max_hours' => round($g->max('overtime_minutes') / 60, 1),
            ])->values();

        // ماده ۱۴۸: پرسنل فعال بدون شماره بیمه
        $noInsurance = Personnel::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('insurance_number')->orWhere('insurance_number', ''))
            ->orderByRaw('CAST(code AS INTEGER) ASC')->get();

        // کارت مرخصی همه پرسنل فعال
        $leaveCards = Personnel::where('status', 'active')
            ->orderByRaw('CAST(code AS INTEGER) ASC')->get()
            ->map(fn ($p) => ['personnel' => $p, 'card' => LeaveBalanceService::card($p, $year)]);

        return view('payroll.legal-reports', [
            'year' => $year, 'month' => $month,
            'insurance' => $insurance, 'tax' => $tax,
            'otViolations' => $otViolations,
            'noInsurance' => $noInsurance,
            'leaveCards' => $leaveCards,
            'workshopCode' => AppSetting::get('workshop_code', ''),
        ]);
    }

    /**
     * (v5.6) فرم چاپی رسمی لیست بیمه — «صورت دستمزد و حقوق و مزایا» ماده ۳۹ ق.ت.ا
     * A4 افقی چندبرگی با مشخصات کارگاه در همه برگ‌ها + خلاصه حق بیمه + امضاها
     */
    public function printInsuranceList(Request $r)
    {
        $year = (int) $r->input('year', Jalalian::now()->getYear());
        $month = (int) $r->input('month', max(1, Jalalian::now()->getMonth() - 1));
        return view('payroll.insurance-list-print', [
            'year' => $year, 'month' => $month,
            'insurance' => InsuranceListService::build($year, $month),
        ]);
    }

    /** دانلود فایل‌های دیسکت لیست بیمه (DSKKAR/DSKWOR) به‌صورت ZIP */
    public function downloadInsuranceDisk(Request $r)
    {
        $year = (int) $r->input('year');
        $month = (int) $r->input('month');
        $data = InsuranceListService::build($year, $month);
        if (!count($data['rows'])) return back()->with('err', 'برای این ماه فیش حقوقی صادر نشده است.');

        $files = InsuranceListService::toDiskFiles($data);
        $zipPath = storage_path("app/insurance-list-{$year}-{$month}.zip");
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, mb_convert_encoding($content, 'UTF-8'));
        }
        $zip->close();
        return response()->download($zipPath, "لیست-بیمه-{$year}-{$month}.zip")->deleteFileAfterSend();
    }

    /** دانلود اکسل فهرست مالیات حقوق */
    public function downloadTaxExcel(Request $r)
    {
        $year = (int) $r->input('year');
        $month = (int) $r->input('month');
        $tax = TaxListService::build($year, $month);
        if (!count($tax['rows'])) return back()->with('err', 'برای این ماه فیش حقوقی صادر نشده است.');

        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle("مالیات $year-$month");
        $headers = ['ردیف', 'کد ملی', 'نام و نام خانوادگی', 'شغل', 'کارکرد (روز)', 'کل حقوق و مزایا', 'حق اولاد (معاف)', 'بیمه سهم کارگر (معاف)', 'درآمد مشمول مالیات', 'مالیات متعلق'];
        $sheet->fromArray($headers, null, 'A1');
        $rowNum = 2;
        foreach ($tax['rows'] as $i => $row) {
            $sheet->fromArray([
                $i + 1, $row['national_code'], $row['name'], $row['job'], $row['work_days'],
                $row['total_earnings'], $row['child_allowance_exempt'], $row['insurance_exempt'],
                $row['taxable'], $row['tax'],
            ], null, 'A' . $rowNum);
            $sheet->getCell('B' . $rowNum)->setValueExplicit($row['national_code'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $rowNum++;
        }
        $sheet->fromArray(['', '', 'جمع کل', '', '', $tax['totals']['total_earnings'], '', '', $tax['totals']['taxable'], $tax['totals']['tax']], null, 'A' . $rowNum);

        $path = storage_path("app/tax-list-{$year}-{$month}.xlsx");
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($path);
        return response()->download($path, "فهرست-مالیات-حقوق-{$year}-{$month}.xlsx")->deleteFileAfterSend();
    }

    /** ذخیره کد کارگاه بیمه */
    public function saveWorkshopCode(Request $r)
    {
        $r->validate(['workshop_code' => 'nullable|string|max:20']);
        AppSetting::set('workshop_code', (string) $r->input('workshop_code', ''));
        return back()->with('ok', 'کد کارگاه بیمه ذخیره شد.');
    }
}
