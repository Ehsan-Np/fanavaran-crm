<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * درون‌ریزی «گزارش حضور کارکنان» با فرمت رسمی شرکت فن آوران دریا
 * (فایل نمونه: 01 - File Hozor va ghiab)
 *
 * ساختار فایل:
 *  سطر ۱-۲: عنوان شرکت و گزارش
 *  سطر ۳:  نام پرسنل + «ماه X» + «سال Y»
 *  سطر ۵:  «شماره ملی : XXXXXXXXXX»
 *  سطر ۷-۸: سرستون‌ها (تاریخ/روز هفته/علت تعطیلی/ورود/خروج/کارکرد عادی/شب‌کاری/ماموریت/مساعده/توضیحات)
 *  سطر ۹ به بعد: یک سطر برای هر روز ماه (ستون ۰ = روز ۱..۳۱)
 */
class CompanyAttendanceImport
{
    public const MONTHS = [
        'فروردین' => 1, 'اردیبهشت' => 2, 'خرداد' => 3, 'تیر' => 4, 'مرداد' => 5, 'شهریور' => 6,
        'مهر' => 7, 'آبان' => 8, 'آذر' => 9, 'دی' => 10, 'بهمن' => 11, 'اسفند' => 12,
    ];

    /**
     * @return array{saved:int, personnel:?Personnel, jyear:int, jmonth:int, errors:string[]}
     */
    public static function import(string $path, ?int $forcePersonnelId = null): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        $errors = [];
        $n = fn ($v) => AttendanceImportService::normalizeDigits(trim((string) $v));

        /* ---------- هدر: شناسایی پرسنل + ماه/سال ---------- */
        $headText = '';
        foreach (array_slice($rows, 0, 7) as $row) $headText .= ' ' . implode(' ', array_map(fn ($c) => (string) $c, $row));
        $headText = $n($headText);

        // کد ملی
        $personnel = null;
        if ($forcePersonnelId) {
            $personnel = Personnel::find($forcePersonnelId);
        } elseif (preg_match('/شماره ملی\s*:?\s*(\d{10})/u', $headText, $m)) {
            $personnel = Personnel::where('national_code', $m[1])->first();
        }
        if (!$personnel && preg_match('/(\d{10})/', $headText, $m2)) {
            $personnel = Personnel::where('national_code', $m2[1])->first();
        }
        if (!$personnel) {
            return ['saved' => 0, 'personnel' => null, 'jyear' => 0, 'jmonth' => 0,
                    'errors' => ['پرسنل شناسایی نشد — «شماره ملی» در هدر فایل پیدا نشد یا در سیستم ثبت نیست.']];
        }

        // ماه و سال
        $jmonth = 0; $jyear = 0;
        foreach (self::MONTHS as $name => $num) {
            if (mb_strpos($headText, 'ماه ' . $name) !== false || mb_strpos($headText, $name) !== false) { $jmonth = $num; break; }
        }
        if (preg_match('/سال\s*:?\s*(1[34]\d{2})/u', $headText, $ym)) $jyear = (int) $ym[1];
        elseif (preg_match('/\b(1[34]\d{2})\b/', $headText, $ym2)) $jyear = (int) $ym2[1];

        if (!$jmonth || !$jyear) {
            return ['saved' => 0, 'personnel' => $personnel, 'jyear' => $jyear, 'jmonth' => $jmonth,
                    'errors' => ['ماه یا سال شمسی در هدر فایل («ماه تیر»، «سال ۱۴۰۵») پیدا نشد.']];
        }

        $daysInMonth = (new Jalalian($jyear, $jmonth, 1))->getMonthDays();
        $saved = 0;

        /* ---------- سطرهای روز ---------- */
        foreach ($rows as $i => $row) {
            $dayRaw = $n($row[0] ?? '');
            if (!preg_match('/^\d{1,2}$/', $dayRaw)) continue;
            $day = (int) $dayRaw;
            if ($day < 1 || $day > $daysInMonth) continue;

            $holidayReason = trim((string) ($row[2] ?? ''));   // علت تعطیلی
            $checkInRaw = $n($row[3] ?? '');
            $checkOutRaw = $n($row[4] ?? '');
            $normalHours = (float) str_replace(',', '.', $n($row[6] ?? '0'));  // کارکرد عادی
            $nightHours = (float) str_replace(',', '.', $n($row[7] ?? '0'));   // شب‌کاری
            $note = trim((string) ($row[12] ?? ''));

            $jdate = sprintf('%d/%02d/%02d', $jyear, $jmonth, $day);
            $gdate = (new Jalalian($jyear, $jmonth, $day))->toCarbon()->toDateString();

            // نوع روز
            $lowIn = mb_strtolower($checkInRaw);
            if ($checkInRaw === 'تعطیل' || mb_strpos($checkInRaw, 'تعطیل') !== false) {
                $dayType = 'rest';
                $checkIn = $checkOut = null;
            } elseif (mb_strpos($checkInRaw, 'مرخصی') !== false || mb_strpos($holidayReason, 'مرخصی') !== false) {
                $dayType = 'daily_leave';
                $checkIn = $checkOut = null;
            } elseif (mb_strpos($checkInRaw, 'غیبت') !== false || mb_strpos($holidayReason, 'غیبت') !== false) {
                $dayType = 'absence';
                $checkIn = $checkOut = null;
            } elseif ($checkInRaw === '' && $checkOutRaw === '' && $normalHours == 0 && $nightHours == 0) {
                continue; // روز خالی — رکورد نمی‌سازیم
            } else {
                $dayType = 'work';
                $checkIn = self::toTime($checkInRaw);
                $checkOut = self::toTime($checkOutRaw);
            }

            $crossesMidnight = $checkIn && $checkOut && $checkOut < $checkIn;

            try {
                AttendanceRecord::updateOrCreate(
                    ['personnel_id' => $personnel->id, 'date' => $gdate],
                    [
                        'jdate' => $jdate,
                        'day_type' => $dayType,
                        'check_in' => $checkIn, 'check_out' => $checkOut,
                        'check_out_next_day' => $crossesMidnight,
                        'worked_minutes' => (int) round(($normalHours + $nightHours) * 60),
                        'night_minutes' => (int) round($nightHours * 60),
                        'note' => mb_substr(($holidayReason ? "[$holidayReason] " : '') . $note, 0, 490) ?: null,
                        'source' => 'company-excel',
                    ]
                );
                $saved++;
            } catch (\Throwable $e) {
                $errors[] = "روز $day: " . $e->getMessage();
            }
        }

        return ['saved' => $saved, 'personnel' => $personnel, 'jyear' => $jyear, 'jmonth' => $jmonth, 'errors' => $errors];
    }

    private static function toTime(string $v): ?string
    {
        if ($v === '') return null;
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $v, $m)) return sprintf('%02d:%02d', $m[1], $m[2]);
        if (preg_match('/^(\d{1,2})$/', $v, $m)) return sprintf('%02d:00', $m[1]);
        return null;
    }
}
