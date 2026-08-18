<?php

namespace App\Services;

/**
 * ═══════════════════════════════════════════════════════════════
 *  سرویس واحد پول — فقط ریال (v5.9)
 * ═══════════════════════════════════════════════════════════════
 *
 *  سیاست مالی سامانه (مصوب کارفرما — بازنگری نسخه ۵.۹):
 *   - واحد پول همه‌جا «ریال» است؛ نمایش تومان به‌طور کامل حذف شد.
 *   - همه مبالغ ریالی به‌صورت خودکار «بدون رقم اعشار» گِرد و نمایش
 *     داده می‌شوند (round → عدد صحیح) — چه در جدول‌ها چه در اسناد چاپی.
 *   - مبلغ به حروف نیز بر حسب ریال است.
 */
class Money
{
    /** مبلغ ریالی با جداکننده هزارگان و بدون اعشار: 1,234,567 */
    public static function rial($amount): string
    {
        return number_format((int) round((float) $amount));
    }

    /** «۱۲٬۳۴۵٬۶۷۸ ریال» */
    public static function rialLabel($amount): string
    {
        return self::rial($amount) . ' ریال';
    }

    /** مبلغ به حروف بر حسب ریال: «دو میلیارد ریال» */
    public static function rialWords($rials): string
    {
        $rials = (int) round((float) $rials);
        if ($rials === 0) return 'صفر ریال';
        return ($rials < 0 ? 'منفی ' : '') . NumberToWords::toWords(abs($rials)) . ' ریال';
    }

    /**
     * بلوک HTML دو خطی برای سرجمع‌ها — تمام‌ریالی:
     *   ۱٬۶۵۰٬۰۰۰٬۰۰۰ ریال
     *   (یک میلیارد و ششصد و پنجاه میلیون ریال)
     * @param bool $words نمایش «به حروف ریال» در خط دوم
     */
    public static function block($rials, bool $words = true): string
    {
        $html = '<span class="money-rial">' . e(self::rial($rials)) . ' ریال</span>';
        if ($words) {
            $html .= '<br><small class="money-words" style="color:#0f766e;font-size:0.85em">('
                . e(self::rialWords($rials)) . ')</small>';
        }
        return $html;
    }

    /** نسخه کوتاه برای جدول‌ها: فقط عدد ریال با جداکننده (بدون حروف) */
    public static function stack($rials): string
    {
        return '<span class="money-rial">' . e(self::rial($rials)) . ' ریال</span>';
    }

    /**
     * فرمت هوشمند مقدار عددی/ارزی: ارقام اعشاری «خودکار» حذف می‌شوند —
     * اگر عدد صحیح باشد بدون اعشار، وگرنه حداکثر ۲ رقم بدون صفرهای انتهایی.
     * (برای مبالغ ارزی NTSW و هر عدد مالی غیرریالی)
     */
    public static function smart($amount): string
    {
        $f = (float) $amount;
        if (fmod($f, 1) == 0.0) return number_format($f);
        return rtrim(rtrim(number_format($f, 2), '0'), '.');
    }
}
