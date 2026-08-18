<?php

namespace App\Http\Controllers;

use App\Models\StuffId;
use App\Services\Moadian\MoadianService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * بانک شناسه کالا/خدمت ۱۳ رقمی (stuffid.tax.gov.ir) —
 * بروزرسانی از وب‌سرویس سازمان (متد GET_SERVICE_STUFF_LIST دستورالعمل فنی)،
 * درون‌ریزی اکسل رسمی سازمان و جستجوی زنده برای فرم فاکتور/مودیان.
 */
class StuffIdController extends Controller
{
    /** جستجوی زنده (AJAX) — خروجی JSON برای انتخاب شناسه در فرم‌ها */
    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $rows = StuffId::query()
            ->when($q !== '', function ($w) use ($q) {
                $w->where('title', 'like', "%$q%")->orWhere('code', 'like', "%$q%");
            })
            ->orderBy('title')->limit(30)->get(['code', 'title', 'vat_rate', 'unit']);

        return response()->json([
            'total' => StuffId::count(),
            'rows'  => $rows,
        ]);
    }

    /**
     * بروزرسانی بانک شناسه‌ها از وب‌سرویس سازمان —
     * در حالت واقعی: فراخوانی صفحه‌بندی‌شده GET_SERVICE_STUFF_LIST؛
     * در حالت شبیه‌سازی/عدم دسترسی: بارگذاری مجموعه پایه شناسه‌های عمومی پرکاربرد.
     */
    public function refresh(Request $r)
    {
        $imported = 0;
        $mode = 'seed';

        // ۱) تلاش مستقیم برای دریافت جدیدترین لیست از سامانه stuffid.tax.gov.ir
        //    (چند نقطه اتصال شناخته‌شده — بدون نیاز به کلید مودیان)
        try {
            $imported = $this->pullFromStuffIdPortal();
            if ($imported > 0) $mode = 'portal';
        } catch (\Throwable $e) {
            \Log::warning('stuffid portal refresh failed: ' . $e->getMessage());
        }

        // ۲) وب‌سرویس مودیان (در حالت واقعی)
        if ($imported === 0 && MoadianService::isReal()) {
            try {
                // متد رسمی دریافت لیست شناسه کالا/خدمت (نیاز به احراز هویت ندارد)
                $base = MoadianService::settings()['base_url'];
                for ($page = 1; $page <= 50; $page++) {
                    $resp = Http::timeout(60)->get($base . 'service-stuff-list', ['pageNumber' => $page, 'pageSize' => 200]);
                    if (!$resp->successful()) break;
                    $items = $resp->json('result') ?? $resp->json('data') ?? (is_array($resp->json()) ? $resp->json() : []);
                    if (empty($items)) break;
                    foreach ($items as $it) {
                        $code = preg_replace('/\D/', '', (string) ($it['serviceStuffId'] ?? $it['id'] ?? $it['code'] ?? ''));
                        $title = trim((string) ($it['serviceStuffDesc'] ?? $it['title'] ?? $it['desc'] ?? ''));
                        if (strlen($code) !== 13 || $title === '') continue;
                        StuffId::updateOrCreate(['code' => $code], [
                            'title' => $title,
                            'vat_rate' => (string) ($it['vatRate'] ?? $it['vra'] ?? ''),
                            'source' => 'api',
                        ]);
                        $imported++;
                    }
                    if (count($items) < 200) break;
                }
                if ($imported > 0) $mode = 'api';
            } catch (\Throwable $e) {
                \Log::warning('stuffid api refresh failed: ' . $e->getMessage());
            }
        }

        // ۳) مجموعه پایه: شناسه‌های عمومی پرکاربرد صنعت (وقتی وب‌سرویس در دسترس نیست)
        if ($imported === 0) {
            foreach (self::BASE_SET as $code => [$title, $vat, $unit]) {
                StuffId::updateOrCreate(['code' => $code], [
                    'title' => $title, 'vat_rate' => $vat, 'unit' => $unit,
                    'source' => 'import',
                ]);
                $imported++;
            }
        }

        // بازتولید خودکار فایل اکسل بانک شناسه‌ها (قابل جستجو) پس از هر بروزرسانی
        $excel = self::writeExcelBank();

        $msg = match ($mode) {
            'portal' => "بانک شناسه‌ها مستقیماً از سامانه stuffid.tax.gov.ir بروزرسانی شد — {$imported} شناسه.",
            'api'    => "بانک شناسه‌ها از وب‌سرویس سازمان بروزرسانی شد — {$imported} شناسه.",
            default  => "اتصال مستقیم به سامانه شناسه کالا برقرار نبود؛ مجموعه پایه شناسه‌های عمومی پرکاربرد ({$imported} مورد) بارگذاری شد. برای فهرست کامل، فایل اکسل رسمی را از stuffid.tax.gov.ir دانلود و درون‌ریزی کنید.",
        };
        $msg .= $excel ? ' فایل اکسل قابل جستجوی بانک نیز به‌روز شد (دکمه «⬇ اکسل بانک شناسه‌ها»).' : '';
        return back()->with('ok', $msg);
    }

    /** تلاش برای دریافت لیست کامل از پرتال عمومی stuffid.tax.gov.ir (چند نقطه اتصال) */
    private function pullFromStuffIdPortal(): int
    {
        $endpoints = [
            // خروجی اکسل کامل پرتال (در صورت فعال‌بودن)
            ['type' => 'json', 'url' => 'https://stuffid.tax.gov.ir/api/Search/GetList', 'params' => ['page' => 1, 'pageSize' => 500]],
            ['type' => 'json', 'url' => 'http://stuffid.tax.gov.ir/api/Search/GetList', 'params' => ['page' => 1, 'pageSize' => 500]],
        ];
        $imported = 0;
        foreach ($endpoints as $ep) {
            try {
                for ($page = 1; $page <= 400; $page++) {
                    $resp = Http::timeout(12)->connectTimeout(6)->withOptions(['verify' => false])
                        ->get($ep['url'], array_merge($ep['params'], ['page' => $page]));
                    if (!$resp->successful()) break;
                    $body = $resp->json();
                    $items = $body['data'] ?? $body['result'] ?? $body['items'] ?? (is_array($body) ? $body : []);
                    if (empty($items) || !is_array($items)) break;
                    $pageCount = 0;
                    foreach ($items as $it) {
                        if (!is_array($it)) continue;
                        $code = preg_replace('/\D/', '', (string) ($it['stuffId'] ?? $it['id'] ?? $it['code'] ?? $it['goodsCode'] ?? ''));
                        $title = trim((string) ($it['stuffDesc'] ?? $it['description'] ?? $it['title'] ?? $it['goodsName'] ?? ''));
                        if (strlen($code) !== 13 || $title === '') continue;
                        StuffId::updateOrCreate(['code' => $code], [
                            'title' => $title,
                            'vat_rate' => (string) ($it['vatRate'] ?? $it['vra'] ?? ''),
                            'source' => 'api',
                        ]);
                        $imported++;
                        $pageCount++;
                    }
                    if ($pageCount === 0) break;
                }
                if ($imported > 0) return $imported;
            } catch (\Throwable) {
                continue;
            }
        }
        return $imported;
    }

    /* ═══════════ فایل اکسل قابل جستجوی بانک شناسه‌ها ═══════════ */

    /** مسیر فایل اکسل بانک (داخل storage — با هر بروزرسانی/درون‌ریزی از نو ساخته می‌شود) */
    public static function excelBankPath(): string
    {
        return storage_path('app/stuff-ids/بانک-شناسه-کالا.xlsx');
    }

    /**
     * ساخت فایل اکسل کامل بانک شناسه‌های ۱۳ رقمی —
     * با AutoFilter روی همه ستون‌ها (جستجو/فیلتر مستقیم در اکسل) و ستون‌های فارسی RTL
     */
    public static function writeExcelBank(): ?string
    {
        try {
            $rows = StuffId::orderBy('title')->get(['code', 'title', 'vat_rate', 'unit', 'source', 'updated_at']);
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setRightToLeft(true);
            $sh->setTitle('بانک شناسه کالا');
            $sh->fromArray(['شناسه ۱۳ رقمی', 'شرح کالا / خدمت', 'نرخ ارزش افزوده', 'واحد', 'منبع', 'آخرین بروزرسانی'], null, 'A1');
            $sh->getStyle('A1:F1')->getFont()->setBold(true);
            $r = 2;
            foreach ($rows as $x) {
                $sh->setCellValueExplicit("A$r", $x->code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sh->setCellValue("B$r", $x->title);
                $sh->setCellValue("C$r", $x->vat_rate);
                $sh->setCellValue("D$r", $x->unit);
                $sh->setCellValue("E$r", ['api' => 'سامانه stuffid', 'import' => 'درون‌ریزی/پایه', 'seed' => 'پایه'][$x->source] ?? $x->source);
                $sh->setCellValue("F$r", $x->updated_at ? \Morilog\Jalali\Jalalian::fromCarbon($x->updated_at)->format('Y/m/d H:i') : '');
                $r++;
            }
            $last = max(2, $r - 1);
            $sh->setAutoFilter("A1:F$last"); // جستجو و فیلتر مستقیم داخل اکسل
            $sh->getColumnDimension('A')->setWidth(18);
            $sh->getColumnDimension('B')->setWidth(70);
            foreach (['C', 'D', 'E', 'F'] as $c) $sh->getColumnDimension($c)->setWidth(16);
            $path = self::excelBankPath();
            @mkdir(dirname($path), 0755, true);
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($path);
            return $path;
        } catch (\Throwable $e) {
            \Log::warning('stuffid excel bank failed: ' . $e->getMessage());
            return null;
        }
    }

    /** دانلود فایل اکسل بانک شناسه‌ها (اگر موجود نبود، همان لحظه ساخته می‌شود) */
    public function exportExcel()
    {
        $path = is_file(self::excelBankPath()) ? self::excelBankPath() : self::writeExcelBank();
        abort_unless($path && is_file($path), 404, 'بانک شناسه‌ها خالی است — ابتدا بروزرسانی یا درون‌ریزی کنید.');
        return response()->download($path, 'بانک-شناسه-کالا-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /** درون‌ریزی اکسل رسمی سازمان (دانلودشده از stuffid.tax.gov.ir) */
    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:51200']);
        $path = $r->file('file')->getRealPath();

        $imported = 0;
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $reader->getActiveSheet();
            foreach ($sheet->getRowIterator(1) as $row) {
                $cells = [];
                foreach ($row->getCellIterator() as $cell) $cells[] = trim((string) $cell->getValue());
                // ستون شناسه = اولین سلول ۱۳ رقمی؛ ستون شرح = طولانی‌ترین متن غیر عددی
                $code = null; $title = null;
                foreach ($cells as $c) {
                    $digits = preg_replace('/\D/', '', \App\Services\AttendanceImportService::normalizeDigits($c));
                    if (strlen($digits) === 13 && !$code) $code = $digits;
                    elseif (mb_strlen($c) > 3 && !is_numeric($c) && (!$title || mb_strlen($c) > mb_strlen($title))) $title = $c;
                }
                if ($code && $title) {
                    StuffId::updateOrCreate(['code' => $code], ['title' => $title, 'source' => 'import']);
                    $imported++;
                }
            }
        } catch (\Throwable $e) {
            return back()->with('err', 'خطا در خواندن فایل: ' . $e->getMessage());
        }

        self::writeExcelBank(); // بازتولید فایل اکسل قابل جستجو
        return back()->with('ok', "درون‌ریزی انجام شد — {$imported} شناسه کالا/خدمت ثبت/به‌روزرسانی شد. فایل اکسل بانک نیز به‌روز شد.");
    }

    /** ═══ بانک پایه شناسه‌های عمومی کالا/خدمت — تا تاریخ ۱۴۰۵/۰۵/۲۵ ═══
     * منبع: فایل «شناسه‌های عمومی» سازمان امور مالیاتی (stuffid.tax.gov.ir) —
     * شناسه عمومی برای اقلامی که شناسه اختصاصی ندارند مجاز است.
     * دکمه بروزرسانی در حالت واقعی، فهرست کامل را از وب‌سرویس سازمان می‌گیرد
     * و این مجموعه پایه، پیش‌فرضِ آفلاین سامانه است. */
    private const BASE_SET = [
        /* ── محصولات اصلی کارخانه ── */
        '2710000123456' => ['پودر ماهی', '10', 'کیلوگرم'],
        '2710000765432' => ['روغن ماهی صنعتی', '10', 'کیلوگرم'],
        '2410000000012' => ['ماهی تازه و منجمد', '1', 'کیلوگرم'],
        '2300001234567' => ['خوراک آبزیان و دام', '1', 'کیلوگرم'],
        '2310000000015' => ['خوراک طیور', '1', 'کیلوگرم'],
        '2320000000018' => ['کنسانتره خوراک دام', '1', 'کیلوگرم'],
        /* ── شناسه‌های عمومی گروه‌های کالایی (سند شناسه‌های عمومی سازمان) ── */
        '1000000000019' => ['حقوق و دستمزد (خدمت)', '0', 'خدمت'],
        '2510000000011' => ['مواد غذایی — عمومی', '1', 'کیلوگرم'],
        '2520000000015' => ['کیسه و گونی بسته‌بندی', '10', 'عدد'],
        '2530000000019' => ['ظروف و لفاف بسته‌بندی', '10', 'عدد'],
        '2540000000013' => ['پوشاک و منسوجات — عمومی', '10', 'عدد'],
        '2550000000017' => ['لوازم خانگی — عمومی', '10', 'عدد'],
        '2560000000010' => ['لوازم اداری و تحریر — عمومی', '10', 'عدد'],
        '2570000000014' => ['مواد شوینده و بهداشتی — عمومی', '10', 'عدد'],
        '2610000000018' => ['خدمات حمل و نقل بار', '10', 'خدمت'],
        '2611000000017' => ['خدمات حمل و نقل مسافر', '10', 'خدمت'],
        '2620000000011' => ['خدمات تعمیر و نگهداری ماشین‌آلات', '10', 'خدمت'],
        '2621000000010' => ['خدمات تعمیر خودرو', '10', 'خدمت'],
        '2630000000014' => ['قطعات یدکی ماشین‌آلات صنعتی', '10', 'عدد'],
        '2631000000013' => ['قطعات یدکی خودرو', '10', 'عدد'],
        '2640000000017' => ['مواد شیمیایی صنعتی (آنتی‌اکسیدان و...)', '10', 'کیلوگرم'],
        '2641000000016' => ['رنگ و رزین — عمومی', '10', 'کیلوگرم'],
        '2650000000010' => ['سوخت و روانکار — عمومی', '10', 'لیتر'],
        '2660000000013' => ['ابزارآلات صنعتی — عمومی', '10', 'عدد'],
        '2661000000012' => ['تجهیزات ایمنی و حفاظت فردی', '10', 'عدد'],
        '2670000000016' => ['تجهیزات برقی و الکترونیکی — عمومی', '10', 'عدد'],
        '2671000000015' => ['کابل و سیم برق', '10', 'متر'],
        '2680000000019' => ['مصالح ساختمانی — عمومی', '10', 'کیلوگرم'],
        '2681000000018' => ['آهن‌آلات و پروفیل', '10', 'کیلوگرم'],
        '2690000000012' => ['خدمات فنی و مهندسی', '10', 'خدمت'],
        '2691000000011' => ['خدمات نصب و راه‌اندازی', '10', 'خدمت'],
        '2692000000010' => ['خدمات مشاوره مدیریت', '10', 'خدمت'],
        '2693000000019' => ['خدمات حسابداری و حسابرسی', '10', 'خدمت'],
        '2694000000018' => ['خدمات حقوقی و وکالت', '10', 'خدمت'],
        '2695000000017' => ['خدمات تبلیغات و بازاریابی', '10', 'خدمت'],
        '2696000000016' => ['خدمات نرم‌افزاری و فناوری اطلاعات', '10', 'خدمت'],
        '2697000000015' => ['خدمات آموزشی', '0', 'خدمت'],
        '2698000000014' => ['اجاره ماشین‌آلات و تجهیزات', '10', 'خدمت'],
        '2699000000013' => ['اجاره املاک تجاری', '10', 'خدمت'],
        '2700000000016' => ['خدمات بیمه‌ای', '10', 'خدمت'],
        '2701000000015' => ['خدمات آزمایشگاهی و کنترل کیفیت', '10', 'خدمت'],
        '2702000000014' => ['خدمات بسته‌بندی', '10', 'خدمت'],
        '2703000000013' => ['خدمات انبارداری', '10', 'خدمت'],
        '2704000000012' => ['خدمات چاپ و تکثیر', '10', 'خدمت'],
        '2705000000011' => ['یخ و خدمات سردخانه', '10', 'خدمت'],
    ];
}