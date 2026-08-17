<?php

namespace App\Services;

/**
 * تبدیل عدد به حروف فارسی — برای درج «مبلغ به حروف» در فیش حقوقی و اسناد مالی
 * (الزام عرفی اسناد پرداخت: جلوگیری از دستکاری/خطای خوانش ارقام)
 */
class NumberToWords
{
    private const ONES = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'];
    private const TEENS = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];
    private const TENS = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];
    private const HUNDREDS = ['', 'یکصد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'];
    private const SCALES = ['', ' هزار', ' میلیون', ' میلیارد', ' هزار میلیارد', ' تریلیارد'];

    public static function toWords(int $n): string
    {
        if ($n === 0) return 'صفر';
        if ($n < 0) return 'منفی ' . self::toWords(-$n);

        $parts = [];
        $scale = 0;
        while ($n > 0) {
            $chunk = $n % 1000;
            if ($chunk > 0) {
                $parts[] = self::threeDigits($chunk) . (self::SCALES[$scale] ?? '');
            }
            $n = intdiv($n, 1000);
            $scale++;
        }
        return implode(' و ', array_reverse($parts));
    }

    private static function threeDigits(int $n): string
    {
        $out = [];
        if ($n >= 100) {
            $out[] = self::HUNDREDS[intdiv($n, 100)];
            $n %= 100;
        }
        if ($n >= 10 && $n <= 19) {
            $out[] = self::TEENS[$n - 10];
        } else {
            if ($n >= 20) {
                $out[] = self::TENS[intdiv($n, 10)];
                $n %= 10;
            }
            if ($n > 0) $out[] = self::ONES[$n];
        }
        return implode(' و ', $out);
    }
}
