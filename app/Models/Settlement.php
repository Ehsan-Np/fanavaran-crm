<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * فیش تسویه حساب پایان قرارداد — مطابق «نمونه فرم تسویه حساب» شرکت
 */
class Settlement extends Model
{
    protected $guarded = [];
    protected $casts = ['claims' => 'array', 'deductions' => 'array'];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    /** شماره تصفیه بعدی: ت/1404/001 */
    public static function nextNumber(): string
    {
        $year = Jalalian::now()->getYear();
        $prefix = "ت/$year/";
        $last = static::where('number', 'like', $prefix . '%')->orderByDesc('id')->value('number');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * متن پیش‌فرض اقرارنامه — بازنویسی منطبق با ماده ۸ قانون کار و رویه دیوان عدالت اداری:
     * اقرار فقط نسبت به «دریافت اقلام مندرج در همین صورتحساب» است؛
     * سلب حق پیگیری مطالبات آینده (که به‌هرحال نافذ نیست) حذف شد و به جای آن
     * شفافیت کامل اقلام + تایید رویت ریز محاسبات، ارزش دفاعی واقعی ایجاد می‌کند.
     */
    public static function defaultStatement(string $workerName, string $employerName): string
    {
        return "اینجانب {$workerName} اقرار می‌نمایم ریز کامل محاسبات مندرج در این صورتحساب تسویه (شامل مطالبات، کسورات و مبنای محاسبه هر قلم) را رویت و بررسی نموده و کلیه مبالغ مندرج در آن را از کارفرمای خود ({$employerName}) به‌صورت کامل دریافت نموده‌ام. "
            . "تا تاریخ تنظیم این صورتحساب، بابت اقلام مذکور در آن، مطالبه دیگری از کارفرما ندارم و چنانچه بابت همین اقلام پرداخت‌شده ادعایی مطرح نمایم، این رسید به‌عنوان دلیل پرداخت قابل استناد است. "
            . "این تسویه‌حساب صرفاً ناظر به اقلام مندرج در آن بوده و نافی حقوق قانونی غیرقابل اسقاط طرفین (از جمله حقوق موضوع قوانین کار و تامین اجتماعی) نیست.";
    }
}
