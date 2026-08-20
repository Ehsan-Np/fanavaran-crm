<?php

namespace App\Services;

use App\Models\Holiday;
use Illuminate\Support\Facades\Http;
use Morilog\Jalali\Jalalian;

/**
 * سرویس تعطیلات رسمی — دریافت خودکار از time.ir + ورود دستی/اکسل
 */
class HolidayService
{
    /**
     * دریافت تعطیلات یک ماه شمسی از time.ir
     * خروجی: تعداد روزهای تعطیل ذخیره‌شده
     */
    public static function fetchFromTimeIr(int $jYear, int $jMonth): array
    {
        $saved = 0; $errors = [];
        try {
            // API عمومی تقویم time.ir
            $response = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; CRM/1.0)',
                    'x-api-key'  => 'ZAVdqwuySASubBRECRHKmuz1FTGWGpB9', // کلید عمومی وب‌سایت
                ])
                ->get('https://api.time.ir/v1/event/fa/events/calendar', [
                    'year' => $jYear, 'month' => $jMonth, 'base1' => 0, 'base2' => 1, 'base3' => 2,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $events = $data['data']['event_list'] ?? [];
                foreach ($events as $ev) {
                    $isHoliday = $ev['is_holiday'] ?? false;
                    if (!$isHoliday) continue;
                    $d = (int)($ev['jalali_day'] ?? 0);
                    if ($d < 1) continue;
                    $jal = new Jalalian($jYear, $jMonth, $d);
                    Holiday::updateOrCreate(
                        ['date' => $jal->toCarbon()->toDateString()],
                        [
                            'jdate'  => $jal->format('Y/m/d'),
                            'title'  => $ev['title'] ?? 'تعطیل رسمی',
                            'source' => 'time.ir',
                        ]
                    );
                    $saved++;
                }
            } else {
                $errors[] = 'پاسخ نامعتبر از time.ir (کد ' . $response->status() . ')';
            }
        } catch (\Throwable $e) {
            $errors[] = 'خطا در اتصال به time.ir: ' . $e->getMessage();
        }

        // جمعه‌های ماه را هم به عنوان تعطیل هفتگی علامت می‌زنیم (منبع: سیستم)
        $daysInMonth = (new Jalalian($jYear, $jMonth, 1))->getMonthDays();
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $jal = new Jalalian($jYear, $jMonth, $d);
            $c = $jal->toCarbon();
            if (\App\Services\WorkCalendar::isRestDay($c)) { // (v5.24) تعطیل هفتگی قابل تنظیم
                // جمعه در جدول تعطیلات ثبت نمی‌شود؛ جداگانه در موتور حقوق محاسبه می‌شود
                continue;
            }
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    /**
     * ورود تعطیلات از فایل اکسل/CSV — ستون‌ها: تاریخ شمسی (Y/m/d)، عنوان
     */
    public static function importFromRows(array $rows): array
    {
        $saved = 0; $errors = [];
        foreach ($rows as $i => $row) {
            $jdate = trim((string)($row[0] ?? ''));
            $title = trim((string)($row[1] ?? 'تعطیل رسمی'));
            if (!$jdate || !preg_match('#^\d{4}/\d{1,2}/\d{1,2}$#', $jdate)) {
                if ($jdate !== '') $errors[] = "سطر " . ($i + 1) . ": تاریخ نامعتبر ($jdate)";
                continue;
            }
            try {
                [$y, $m, $d] = array_map('intval', explode('/', $jdate));
                $jal = new Jalalian($y, $m, $d);
                Holiday::updateOrCreate(
                    ['date' => $jal->toCarbon()->toDateString()],
                    ['jdate' => $jal->format('Y/m/d'), 'title' => $title, 'source' => 'excel']
                );
                $saved++;
            } catch (\Throwable $e) {
                $errors[] = "سطر " . ($i + 1) . ": " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'errors' => $errors];
    }
}
