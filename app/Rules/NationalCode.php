<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 🪪 (v5.49) قاعده مشترک کد ملی ایرانی — الگوریتم رسمی رقم کنترل (mod 11)
 * ارقام فارسی را می‌پذیرد؛ کدهای تکراری معروف (0000000000 و …) رد می‌شوند.
 * استفاده: 'national_code' => ['required', new \App\Rules\NationalCode]
 */
class NationalCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!self::isValid((string) $value)) {
            $fail('کد ملی معتبر نیست — رقم کنترل با الگوریتم رسمی ثبت احوال نمی‌خواند.');
        }
    }

    public static function isValid(string $code): bool
    {
        $v = str_replace(
            ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],
            ['0','1','2','3','4','5','6','7','8','9'],
            trim($code)
        );
        $v = preg_replace('/\D/', '', $v);
        if (strlen($v) !== 10) return false;
        if (preg_match('/^(\d)\1{9}$/', $v)) return false; // همه ارقام یکسان
        $sum = 0;
        for ($i = 0; $i < 9; $i++) $sum += (int) $v[$i] * (10 - $i);
        $rem = $sum % 11;
        $check = (int) $v[9];
        return ($rem < 2 && $check === $rem) || ($rem >= 2 && $check === 11 - $rem);
    }
}
