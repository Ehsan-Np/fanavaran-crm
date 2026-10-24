<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 📅 (v5.49) قاعده مشترک تاریخ شمسی — فرمت 1405/07/01 (یا با خط تیره)
 * ارقام فارسی پذیرفته می‌شوند؛ محدوده منطقی سال ۱۳۰۰ تا ۱۵۰۰ + اعتبار روز/ماه واقعی
 * (۳۱ فروردین‌ها، ۳۰ مهرها، اسفند ۲۹/۳۰ کبیسه) با خود کتابخانه Jalalian چک می‌شود.
 * استفاده: 'jdate' => ['required', new \App\Rules\JalaliDate]
 */
class JalaliDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = str_replace(
            ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹', '-'],
            ['0','1','2','3','4','5','6','7','8','9', '/'],
            trim((string) $value)
        );
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $v, $m)) {
            $fail('تاریخ شمسی معتبر نیست — فرمت درست: 1405/07/01');
            return;
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($y < 1300 || $y > 1500) {
            $fail('سال تاریخ شمسی خارج از محدوده منطقی (۱۳۰۰ تا ۱۵۰۰) است.');
            return;
        }
        try {
            new \Morilog\Jalali\Jalalian($y, $mo, $d); // روز/ماه نامعتبر Exception می‌دهد
        } catch (\Throwable) {
            $fail('تاریخ شمسی وجود ندارد — روز یا ماه نامعتبر است.');
        }
    }
}
