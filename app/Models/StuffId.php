<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * بانک شناسه کالا/خدمت ۱۳ رقمی سازمان امور مالیاتی (stuffid.tax.gov.ir)
 * منابع: بروزرسانی از وب‌سرویس سازمان / درون‌ریزی اکسل / ثبت دستی
 */
class StuffId extends Model
{
    protected $guarded = [];

    public function sourceLabel(): string
    {
        return ['manual' => 'دستی', 'import' => 'درون‌ریزی اکسل', 'api' => 'وب‌سرویس سازمان'][$this->source] ?? $this->source;
    }
}
