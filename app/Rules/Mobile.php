<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 📱 (v5.49) قاعده مشترک شماره موبایل ایرانی —
 * ارقام فارسی/عربی را می‌پذیرد و نرمال می‌کند؛ فرمت نهایی: 09xxxxxxxxx
 * استفاده: 'mobile' => ['required', new \App\Rules\Mobile]
 */
class Mobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = str_replace(
            ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'],
            ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'],
            trim((string) $value)
        );
        $v = preg_replace('/\D/', '', $v);
        if (str_starts_with($v, '98')) $v = '0' . substr($v, 2);
        if (!preg_match('/^09\d{9}$/', $v)) {
            $fail('شماره موبایل معتبر نیست — فرمت درست: 09xxxxxxxxx');
        }
    }

    /** نرمال‌سازی برای ذخیره (همان منطق اعتبارسنجی) */
    public static function normalize(string $value): string
    {
        $v = str_replace(
            ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'],
            ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'],
            trim($value)
        );
        $v = preg_replace('/\D/', '', $v);
        if (str_starts_with($v, '98')) $v = '0' . substr($v, 2);
        return $v;
    }
}
