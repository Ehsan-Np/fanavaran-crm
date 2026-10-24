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
    /** (v5.49) پیش‌فرض هوشمند: آخرین ماهی که فیش حقوقی دارد — نه کورکورانه «ماه قبل»
     * (اگر ماه قبل فیش نداشته باشد، گزارش بی‌دلیل «فیشی صادر نشده» می‌داد) */
    private static function defaultPayslipMonth(): array
    {
        $last = \App\Models\Payslip::orderByDesc('year')->orderByDesc('month')->first();
        if ($last) return [(int) $last->year, (int) $last->month];
        return [Jalalian::now()->getYear(), max(1, Jalalian::now()->getMonth() - 1)];
    }

    public function downloadInsuranceDisk(Request $r)
    {
        // (v5.47) رفع 500 + (v5.49) پیش‌فرض هوشمند = آخرین ماه دارای فیش
        [$dy, $dm] = self::defaultPayslipMonth();
        $year = (int) $r->input('year', $dy);
        $month = (int) $r->input('month', $dm);
        if ($month < 1 || $month > 12 || $year < 1300) {
            return back()->with('err', 'سال/ماه گزارش بیمه نامعتبر است.');
        }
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
        // (v5.47) رفع 500 + (v5.49) پیش‌فرض هوشمند = آخرین ماه دارای فیش
        [$dy, $dm] = self::defaultPayslipMonth();
        $year = (int) $r->input('year', $dy);
        $month = (int) $r->input('month', $dm);
        if ($month < 1 || $month > 12 || $year < 1300) {
            return back()->with('err', 'سال/ماه گزارش مالیات نامعتبر است.');
        }
        $tax = TaxListService::build($year, $month);
        if (!count($tax['rows'])) return back()->with('err', 'برای این ماه فیش حقوقی صادر نشده است.');

        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle("مالیات $year-$month");
        // (v5.23) ستون «مزایای رفاهی معاف» طبق آرای هیات عمومی دیوان عدالت اداری
        $headers = ['ردیف', 'کد ملی', 'نام و نام خانوادگی', 'شغل', 'کارکرد (روز)', 'کل حقوق و مزایا', 'مزایای رفاهی معاف (آرای دیوان)', 'بیمه سهم کارگر (معاف)', 'درآمد مشمول مالیات', 'مالیات متعلق'];
        $sheet->fromArray($headers, null, 'A1');
        $rowNum = 2;
        foreach ($tax['rows'] as $i => $row) {
            $sheet->fromArray([
                $i + 1, $row['national_code'], $row['name'], $row['job'], $row['work_days'],
                $row['total_earnings'], $row['welfare_exempt'], $row['insurance_exempt'],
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

    /* ═══════════ (v5.12) گزارش معاملات فصلی ماده ۱۶۹ ق.م.م ═══════════ */

    /** فصل شمسی جاری/انتخابی → بازه ماه‌ها */
    private static function quarterMonths(int $q): array
    {
        return [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]][$q] ?? [1, 2, 3];
    }

    /**
     * صفحه گزارش‌های مالیاتی فصلی: معاملات م۱۶۹ + تجمیع ارزش افزوده
     * منبع: فاکتورهای فروش سامانه (invoices) در بازه فصل
     */
    public function quarterly(Request $r)
    {
        $now = Jalalian::now();
        $year = (int) $r->input('year', $now->getYear());
        $quarter = (int) $r->input('quarter', (int) ceil($now->getMonth() / 3));
        $months = self::quarterMonths($quarter);

        // فاکتورهای فصل (بر اساس تاریخ شمسی ذخیره‌شده jdate=Y/m/d)
        $prefixes = array_map(fn ($m) => sprintf('%d/%02d', $year, $m), $months);
        $invoices = \App\Models\Invoice::with('items')
            ->where(function ($w) use ($prefixes) {
                foreach ($prefixes as $p) $w->orWhere('jdate', 'like', $p . '%');
            })
            ->where('status', '!=', 'void')
            ->orderBy('jdate')->get();

        // م۱۶۹: تفکیک بر اساس خریدار (حقیقی/حقوقی) + جمع هر طرف حساب
        $byBuyer = $invoices->groupBy(fn ($i) => ($i->bid ?: '—') . '|' . ($i->buyer_name ?: 'مصرف‌کننده نهایی'))
            ->map(function ($group) {
                $first = $group->first();
                return [
                    'buyer_name' => $first->buyer_name ?: 'مصرف‌کننده نهایی',
                    'buyer_id' => $first->bid ?: '',
                    'buyer_tob' => (int) $first->tob,            // 1=حقیقی 2=حقوقی
                    'economic_code' => $first->tinb ?: '',
                    'count' => $group->count(),
                    'sum_after_discount' => (int) $group->sum('total_after_discount'),
                    'sum_vat' => (int) $group->sum('total_vat'),
                    'sum_total' => (int) $group->sum('grand_total'),
                ];
            })->values();

        // تجمیع VAT: فروش مشمول (vat>0) / معاف (vat=0) + مالیات دریافتی
        $vat = [
            'taxable_sales' => (int) $invoices->filter(fn ($i) => (float) $i->total_vat > 0)->sum('total_after_discount'),
            'exempt_sales' => (int) $invoices->filter(fn ($i) => (float) $i->total_vat == 0)->sum('total_after_discount'),
            'output_vat' => (int) $invoices->sum('total_vat'),
            'invoice_count' => $invoices->count(),
        ];

        return view('payroll.quarterly-tax', [
            'year' => $year, 'quarter' => $quarter,
            'byBuyer' => $byBuyer, 'vat' => $vat,
            'invoices' => $invoices,
        ]);
    }

    /** خروجی اکسل استاندارد صورت معاملات فصلی (قالب فروش ماده ۱۶۹) */
    public function quarterlyExcel(Request $r)
    {
        $year = (int) $r->input('year');
        $quarter = (int) $r->input('quarter', 1);
        $months = self::quarterMonths($quarter);
        $prefixes = array_map(fn ($m) => sprintf('%d/%02d', $year, $m), $months);
        $invoices = \App\Models\Invoice::where(function ($w) use ($prefixes) {
                foreach ($prefixes as $p) $w->orWhere('jdate', 'like', $p . '%');
            })->where('status', '!=', 'void')->orderBy('jdate')->get();

        if ($invoices->isEmpty()) return back()->with('err', 'در این فصل فاکتوری ثبت نشده است.');

        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setRightToLeft(true);
        $sh->setTitle("فروش فصل $quarter-$year");
        // ستون‌های قالب رسمی صورت معاملات فصلی (فروش)
        $sh->fromArray(['ردیف', 'نوع خریدار (۱=حقیقی ۲=حقوقی)', 'کد ملی/شناسه ملی خریدار', 'شماره اقتصادی',
            'نام خریدار', 'شماره فاکتور', 'تاریخ', 'مبلغ کالا/خدمت (پس از تخفیف)', 'مالیات و عوارض ارزش افزوده', 'مبلغ کل'], null, 'A1');
        $sh->getStyle('A1:J1')->getFont()->setBold(true);
        $row = 2;
        foreach ($invoices as $i => $inv) {
            $sh->fromArray([
                $i + 1, (int) $inv->tob ?: 1, '', $inv->tinb ?: '',
                $inv->buyer_name ?: 'مصرف‌کننده نهایی', $inv->invoice_no, $inv->jdate,
                (int) $inv->total_after_discount, (int) $inv->total_vat, (int) $inv->grand_total,
            ], null, 'A' . $row);
            $sh->getCell('C' . $row)->setValueExplicit((string) ($inv->bid ?: ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }
        $sh->fromArray(['', '', '', '', 'جمع کل فصل', '', '',
            (int) $invoices->sum('total_after_discount'), (int) $invoices->sum('total_vat'), (int) $invoices->sum('grand_total')], null, 'A' . $row);
        $sh->getStyle("A$row:J$row")->getFont()->setBold(true);
        foreach (range('A', 'J') as $c) $sh->getColumnDimension($c)->setAutoSize(true);

        $path = storage_path("app/quarterly-169-{$year}-q{$quarter}.xlsx");
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($path);
        return response()->download($path, "صورت-معاملات-فصلی-فروش-{$year}-فصل{$quarter}.xlsx")->deleteFileAfterSend();
    }

    /** ذخیره کد کارگاه بیمه */
    public function saveWorkshopCode(Request $r)
    {
        $r->validate(['workshop_code' => 'nullable|string|max:20']);
        AppSetting::set('workshop_code', (string) $r->input('workshop_code', ''));
        return back()->with('ok', 'کد کارگاه بیمه ذخیره شد.');
    }
}
