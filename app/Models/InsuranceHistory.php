<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * یک سطر از سوابق بیمه تامین اجتماعی (سال × کارگاه × نوع سابقه)
 * دقیقاً مطابق ساختار «گزارش کلیه سوابق» سامانه تامین اجتماعی
 */
class InsuranceHistory extends Model
{
    protected $guarded = [];
    protected $casts = ['counted' => 'boolean'];

    public const MONTHS = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
        7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    /** آرایه کارکرد ۱۲ ماه */
    public function monthDays(): array
    {
        $out = [];
        for ($m = 1; $m <= 12; $m++) $out[$m] = (int) $this->{'m' . $m};
        return $out;
    }

    /** بازمحاسبه جمع روزهای سال */
    public function recalcTotal(): void
    {
        $this->total_days = array_sum($this->monthDays());
        $this->save();
    }

    /** آیا نوع سابقه به‌طور پیش‌فرض در سنوات کارگاه لحاظ می‌شود؟
     *  سربازی/جبهه سابقه بیمه است اما «سابقه کار نزد این کارفرما» نیست. */
    /**
     * تعیین خودکار «لحاظ در سنوات» — دقت بالا با تطبیق دومرحله‌ای:
     *  ۱) سربازی/جبهه: هرگز در سنوات این شرکت لحاظ نمی‌شود.
     *  ۲) «شماره کارگاه» (در صورت ثبت در تنظیمات): مطمئن‌ترین ملاک —
     *     مقایسه عددی (صفرهای ابتدایی بی‌اثر). چند کد با کاما قابل ثبت است
     *     (مثلاً کارگاه بندرجاسک + دفتر شیراز).
     *  ۳) اگر کد تطبیق نکرد یا کدی در سطر نبود → تطبیق «نام کارگاه»
     *     (نرمال‌سازی ی/ک/آ و حذف فاصله‌ها).
     *  ۴) اگر «نام» مغایرت داشت ولی «کد کارگاه» سطر با کد ثبت‌شده شرکت
     *     یکی بود → کد ملاک است و سطر لحاظ می‌شود (درخواست صریح کارفرما:
     *     در مغایرت نام، شماره کارگاه مبنای درون‌ریزی است).
     */
    public static function defaultCounted(string $recordType, ?string $workshopName, string $companyWorkshopName, ?string $workshopCode = null, string $companyWorkshopCodes = ''): bool
    {
        if (mb_strpos($recordType, 'سرباز') !== false || mb_strpos($recordType, 'جبهه') !== false) return false;

        // ۲) تطبیق شماره کارگاه — اولویت اول و قاطع
        $rowCode = ltrim(preg_replace('/\D/', '', (string) $workshopCode), '0');
        if ($companyWorkshopCodes !== '' && $rowCode !== '') {
            foreach (explode(',', $companyWorkshopCodes) as $code) {
                $code = ltrim(preg_replace('/\D/', '', trim($code)), '0');
                if ($code !== '' && $code === $rowCode) return true;   // کد یکی است → قطعاً کارگاه شرکت
            }
            // کد سطر موجود بود ولی با هیچ‌کدام یکی نبود:
            // اگر نام هم تطبیق نکند → لحاظ نمی‌شود؛ اگر نام تطبیق کند (شعبه/املای متفاوت کد) → لحاظ می‌شود
        }

        // ۳) تطبیق نام کارگاه
        if ($companyWorkshopName !== '' && $workshopName !== null && $workshopName !== '') {
            return mb_strpos(self::normalize($workshopName), self::normalize($companyWorkshopName)) !== false
                || mb_strpos(self::normalize($companyWorkshopName), self::normalize($workshopName)) !== false;
        }

        // بدون نام و کد قابل‌تطبیق: اگر کد شرکت ثبت شده و کد سطر مغایر بود → لحاظ نشود
        if ($companyWorkshopCodes !== '' && $rowCode !== '') return false;
        return true;
    }

    public static function normalize(?string $s): string
    {
        $s = str_replace(['ي', 'ك', 'آ'], ['ی', 'ک', 'ا'], (string) $s);
        return preg_replace('/\s+/u', '', $s);
    }
}
