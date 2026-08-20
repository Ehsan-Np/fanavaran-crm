<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * (v5.25) بانک «انواع مزایای مزدی» — گزینه‌های بخش «سایر سطوح مزدی»
 *
 * به‌جای الگوهای ثابت در کد (PRESETS نسخه ۵.۲۳)، هر گزینه یک رکورد قابل
 * مدیریت است: مدیر حقوق می‌تواند نوع جدید بسازد، عنوان/ماهیت مالیاتی/بیمه/
 * مبلغ پیشنهادی را ویرایش کند، غیرفعال کند (بدون از بین رفتن سابقه) و
 * در صورت تمایل، ویرایش را به‌صورت گروهی به ردیف‌های متصلِ پرسنل منتقل کند.
 *
 * ⚖ ماهیت مالیاتی (nature) طبق همان مبانی TaxEngine:
 *  welfare = رفاهی/انگیزشی به تبع شاغل → معاف (آرای هیات عمومی دیوان عدالت اداری)
 *  job     = مربوط به شغل → مشمول مالیات م۸۳ ق.م.م
 */
class AllowanceType extends Model
{
    protected $guarded = [];
    protected $casts = ['insurable' => 'boolean', 'active' => 'boolean'];

    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    /** ردیف‌های پرسنلی متصل به این نوع */
    public function allowances() { return $this->hasMany(PersonnelAllowance::class, 'allowance_type_id'); }

    public function natureLabel(): string
    {
        return PersonnelAllowance::NATURES[$this->nature] ?? $this->nature;
    }

    /** انواع فعال برای فهرست انتخاب (مرتب) */
    public static function options()
    {
        return static::where('active', true)->orderBy('sort')->orderBy('id')->get();
    }

    /** کاشت اولیه از الگوهای نسخه ۵.۲۳ — فقط اگر جدول خالی باشد (idempotent) */
    public static function seedDefaults(): void
    {
        if (static::count() > 0) return;
        foreach (PersonnelAllowance::PRESETS as $i => [$title, $nature, $insurable]) {
            static::firstOrCreate(['title' => $title], [
                'nature' => $nature, 'insurable' => $insurable,
                'default_amount' => 0, 'active' => true, 'sort' => $i + 1,
            ]);
        }
    }
}
