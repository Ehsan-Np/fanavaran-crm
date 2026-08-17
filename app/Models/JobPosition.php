<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * موقعیت شغلی + اسکیمای فرم‌ساز
 *
 * form_schema: آرایه‌ای از فیلدها:
 * [
 *   { key, label, type, required, options?, placeholder?, section? }
 * ]
 * type: text | textarea | number | select | radio | checkbox | date_jalali | file | mobile | national_code | rating
 */
class JobPosition extends Model
{
    protected $guarded = [];
    protected $casts = ['form_schema' => 'array', 'active' => 'boolean', 'is_public' => 'boolean'];

    public function applications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public const FIELD_TYPES = [
        'text' => 'متن کوتاه',
        'textarea' => 'متن بلند',
        'number' => 'عدد',
        'select' => 'لیست کشویی',
        'radio' => 'انتخاب یکی',
        'checkbox' => 'چند انتخابی',
        'date_jalali' => 'تاریخ شمسی',
        'mobile' => 'شماره موبایل',
        'national_code' => 'کد ملی',
        'file' => 'فایل (مدرک/رزومه)',
        'rating' => 'امتیاز ۱ تا ۵',
    ];
}
