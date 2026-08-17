<?php

namespace App\Services;

/**
 * ═══════════════════════════════════════════════════════════════
 *  سرویس واحد پول — ریال (مبنای همه محاسبات) + معادل تومان
 * ═══════════════════════════════════════════════════════════════
 *
 *  سیاست مالی سامانه (مصوب کارفرما):
 *   - «تمام محاسبات و ذخیره‌سازی» بر مبنای ریال است.
 *   - در «سرجمع‌ها و مبالغ خالص» (خالص فیش، مبلغ نهایی فاکتور، مانده تنخواه و...)
 *     معادل تومان به عدد و به حروف نیز نمایش داده می‌شود.
 *
 *  ۱ تومان = ۱۰ ریال — ریال‌های خرد (رقم آخر) در نمایش تومان به‌صورت
 *  اعشاری نمایش داده نمی‌شوند بلکه عدد تومان با یک رقم اعشار در صورت نیاز می‌آید.
 */
class Money
{
    /** جداکننده هزارگان ریال: 1,234,567 */
    public static function rial($amount): string
    {
        return number_format((float) $amount);
    }

    /** معادل تومان با جداکننده — در صورت وجود خرد ریالی، با یک رقم اعشار */
    public static function toman($rials): string
    {
        $t = (float) $rials / 10;
        // اگر مضرب کامل تومان است بدون اعشار؛ وگرنه یک رقم اعشار (مثلاً 1,234.5)
        return fmod($t, 1) == 0.0 ? number_format($t) : number_format($t, 1);
    }

    /** «۱۲٬۳۴۵٬۶۷۸ ریال (۱٬۲۳۴٬۵۶۷.۸ تومان)» */
    public static function both($rials): string
    {
        return self::rial($rials) . ' ریال (' . self::toman($rials) . ' تومان)';
    }

    /**
     * مبلغ به حروف بر حسب تومان — برای سرجمع نهایی اسناد:
     * ۲٬۰۰۰٬۰۰۰٬۰۰۰ ریال ⇦ «دویست میلیون تومان»
     * اگر خرد ریالی داشته باشد: «... تومان و پنج ریال»
     */
    public static function tomanWords($rials): string
    {
        $rials = (int) round((float) $rials);
        if ($rials === 0) return 'صفر تومان';
        $sign = $rials < 0 ? 'منفی ' : '';
        $rials = abs($rials);
        $toman = intdiv($rials, 10);
        $rem   = $rials % 10;
        $out = $toman > 0 ? NumberToWords::toWords($toman) . ' تومان' : '';
        if ($rem > 0) $out .= ($out ? ' و ' : '') . NumberToWords::toWords($rem) . ' ریال';
        return $sign . $out;
    }

    /** مبلغ به حروف بر حسب ریال (برای اسنادی که قانوناً ریالی نوشته می‌شوند) */
    public static function rialWords($rials): string
    {
        $rials = (int) round((float) $rials);
        if ($rials === 0) return 'صفر ریال';
        return ($rials < 0 ? 'منفی ' : '') . NumberToWords::toWords(abs($rials)) . ' ریال';
    }

    /**
     * بلوک HTML دو خطی برای سرجمع‌ها:
     *   ۱٬۶۵۰٬۰۰۰٬۰۰۰ ریال
     *   ۱۶۵٬۰۰۰٬۰۰۰ تومان (یکصد و شصت و پنج میلیون تومان)
     * @param bool $words نمایش «به حروف تومان» در خط دوم
     */
    public static function block($rials, bool $words = true): string
    {
        $html = '<span class="money-rial">' . e(self::rial($rials)) . ' ریال</span>';
        $line2 = e(self::toman($rials)) . ' تومان' . ($words ? ' (' . e(self::tomanWords($rials)) . ')' : '');
        $html .= '<br><small class="money-toman" style="color:#0f766e;font-size:0.85em">' . $line2 . '</small>';
        return $html;
    }

    /** نسخه کوتاه: فقط عدد تومان زیر عدد ریال (بدون حروف) — برای جدول‌ها */
    public static function stack($rials): string
    {
        return self::block($rials, false);
    }
}
