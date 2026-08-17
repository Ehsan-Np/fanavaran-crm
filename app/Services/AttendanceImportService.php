<?php

namespace App\Services;

use App\Models\Personnel;
use Carbon\Carbon;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * ایمپورت حضور و غیاب از فایل اکسل
 *
 * قالب استاندارد (فایل نمونه از سیستم قابل دانلود است):
 * کد پرسنلی | کد ملی | نام و نام خانوادگی | تاریخ شمسی | نوع روز | ساعت ورود | ساعت خروج | خروج روز بعد | مرخصی ساعتی (دقیقه) | توضیحات
 *
 * نوع روز: کارکرد | غیبت | مرخصی روزانه | مرخصی ساعتی | ماموریت | تعطیل | استراحت | استعلاجی
 */
class AttendanceImportService
{
    public const DAY_TYPES = [
        'کارکرد' => 'work', 'غیبت' => 'absence', 'مرخصی روزانه' => 'daily_leave',
        'مرخصی ساعتی' => 'hourly_leave', 'ماموریت' => 'mission', 'تعطیل' => 'holiday',
        'استراحت' => 'rest', 'استعلاجی' => 'sick_leave',
    ];

    public static function import(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        $saved = 0; $errors = [];
        foreach ($rows as $i => $row) {
            if ($i === 0) continue; // سطر عنوان
            $rowNum = $i + 1;

            $code = trim((string)($row[0] ?? ''));
            $nationalCode = self::normalizeDigits(trim((string)($row[1] ?? '')));
            $jdate = self::normalizeDigits(trim((string)($row[3] ?? '')));
            $dayTypeFa = trim((string)($row[4] ?? 'کارکرد'));
            $checkIn  = self::normalizeTime($row[5] ?? null);
            $checkOut = self::normalizeTime($row[6] ?? null);
            $nextDay  = in_array(trim((string)($row[7] ?? '')), ['بله', '1', 'yes', 'true']);
            $hourlyLeave = (int)($row[8] ?? 0);
            $note = trim((string)($row[9] ?? ''));

            if ($code === '' && $nationalCode === '') continue; // سطر خالی

            $p = Personnel::when($code, fn($q) => $q->where('code', $code))
                ->when(!$code && $nationalCode, fn($q) => $q->where('national_code', $nationalCode))
                ->first();
            if (!$p) { $errors[] = "سطر $rowNum: پرسنل با کد «{$code}» یافت نشد"; continue; }

            if (!preg_match('#^\d{4}/\d{1,2}/\d{1,2}$#', $jdate)) {
                $errors[] = "سطر $rowNum: تاریخ شمسی نامعتبر «{$jdate}»"; continue;
            }

            $dayType = self::DAY_TYPES[$dayTypeFa] ?? 'work';

            try {
                [$y, $m, $d] = array_map('intval', explode('/', $jdate));
                $date = (new Jalalian($y, $m, $d))->toCarbon();

                ShiftEngine::upsertAttendance($p, $date, [
                    'day_type' => $dayType,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'check_out_next_day' => $nextDay,
                    'hourly_leave_minutes' => $hourlyLeave,
                    'note' => $note ?: null,
                    'source' => 'import',
                ]);
                $saved++;
            } catch (\Throwable $e) {
                $errors[] = "سطر $rowNum: " . $e->getMessage();
            }
        }
        return ['saved' => $saved, 'errors' => $errors];
    }

    /** تبدیل ارقام فارسی/عربی به لاتین */
    public static function normalizeDigits(string $s): string
    {
        return str_replace(
            ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'],
            ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'],
            $s
        );
    }

    /** نرمال‌سازی ساعت: «7» → 07:00 ، «19:30» → 19:30 */
    public static function normalizeTime($v): ?string
    {
        if ($v === null || $v === '') return null;
        $v = self::normalizeDigits(trim((string)$v));
        if (is_numeric($v)) {
            // ممکن است اکسل زمان را به صورت کسری از روز بدهد
            if ($v > 0 && $v < 1) {
                $mins = (int)round($v * 1440);
                return sprintf('%02d:%02d', intdiv($mins, 60) % 24, $mins % 60);
            }
            return sprintf('%02d:00', (int)$v);
        }
        if (preg_match('/^(\d{1,2}):(\d{1,2})/', $v, $m)) {
            return sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
        }
        return null;
    }
}
