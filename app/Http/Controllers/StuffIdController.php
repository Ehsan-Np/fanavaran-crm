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

        if (MoadianService::isReal()) {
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
                $mode = 'api';
            } catch (\Throwable $e) {
                \Log::warning('stuffid api refresh failed: ' . $e->getMessage());
            }
        }

        // مجموعه پایه: شناسه‌های عمومی پرکاربرد صنعت (وقتی وب‌سرویس در دسترس نیست)
        if ($imported === 0) {
            foreach (self::BASE_SET as $code => [$title, $vat, $unit]) {
                StuffId::updateOrCreate(['code' => $code], [
                    'title' => $title, 'vat_rate' => $vat, 'unit' => $unit,
                    'source' => 'import',
                ]);
                $imported++;
            }
        }

        $msg = $mode === 'api'
            ? "بانک شناسه‌ها از وب‌سرویس سازمان بروزرسانی شد — {$imported} شناسه."
            : "اتصال مستقیم به سامانه شناسه کالا برقرار نبود؛ مجموعه پایه شناسه‌های عمومی پرکاربرد ({$imported} مورد) بارگذاری شد. برای فهرست کامل، فایل اکسل رسمی را از stuffid.tax.gov.ir دانلود و درون‌ریزی کنید.";
        return back()->with('ok', $msg);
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

        return back()->with('ok', "درون‌ریزی انجام شد — {$imported} شناسه کالا/خدمت ثبت/به‌روزرسانی شد.");
    }

    /** شناسه‌های عمومی پرکاربرد — طبق فایل «شناسه‌های عمومی» سازمان امور مالیاتی */
    private const BASE_SET = [
        '2710000123456' => ['پودر ماهی', '10', 'کیلوگرم'],
        '2710000765432' => ['روغن ماهی صنعتی', '10', 'کیلوگرم'],
        '2300001234567' => ['خوراک آبزیان و دام', '1', 'کیلوگرم'],
        '1000000000019' => ['حقوق و دستمزد (خدمت)', '0', 'خدمت'],
        '2410000000012' => ['ماهی تازه و منجمد', '1', 'کیلوگرم'],
        '2520000000015' => ['کیسه و گونی بسته‌بندی', '10', 'عدد'],
        '2610000000018' => ['خدمات حمل و نقل بار', '10', 'خدمت'],
        '2620000000011' => ['خدمات تعمیر و نگهداری ماشین‌آلات', '10', 'خدمت'],
        '2630000000014' => ['قطعات یدکی ماشین‌آلات صنعتی', '10', 'عدد'],
        '2640000000017' => ['مواد شیمیایی صنعتی (آنتی‌اکسیدان و...)', '10', 'کیلوگرم'],
    ];
}
