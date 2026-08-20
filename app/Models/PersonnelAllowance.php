<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * (v5.23) «سایر سطوح مزدی» — مزایای اختصاصی حقوق هر پرسنل
 *
 * هر پرسنل می‌تواند بی‌نهایت ردیف مزایای ماهانه با شرایط متفاوت داشته باشد
 * (حق سرپرستی، فوق‌العاده سختی کار، ایاب و ذهاب، حق تلفن، مهدکودک و...).
 *
 * ⚖ ماهیت مالیاتی هر ردیف (nature) طبق مواد ۸۲ و ۸۳ ق.م.م و آرای هیات عمومی
 * دیوان عدالت اداری تعیین می‌شود:
 *
 *  ▸ welfare = مزایای رفاهی/انگیزشی «به تبع شاغل» → معاف از مالیات حقوق
 *    مستندات: دادنامه ۶۰۱ (۱۳۸۹/۱۲/۹) + اصلاحی ۷۳ (۱۳۹۸/۱/۲۷) + ۱۹۵۶-۱۹۵۷
 *    (۱۳۹۹/۱۲/۱۹) + ۱۴۰۱۰۹۹۷۰۹۰۵۸۱۱۱۸۵ (۱۴۰۱/۶/۲۹) + ۱۴۰۳۳۱۳۹۰۰۰۱۰۶۵۴۱۱
 *    (۱۴۰۳/۵/۹) + ۱۴۰۴۳۱۳۹۰۰۰۰۷۰۸۱۸۹ (۱۴۰۴/۳/۲۰) + ۱۴۰۵۳۱۳۹۰۰۰۰۸۷۶۵۴۶
 *    (۱۴۰۵/۴/۹) و بخشنامه ۲۰۰/۱۴۰۳/۳۹ سازمان امور مالیاتی (۱۴۰۳/۹/۲۰)
 *
 *  ▸ job = مزایای «مربوط به شغل» (فوق‌العاده‌های در قبال کار) → مشمول مالیات م۸۳
 *
 * بیمه (insurable) مستقل از مالیات است: مزایای «نقدی مستمر» طبق م۳۰ ق.ت.ا
 * مشمول کسر حق بیمه‌اند حتی اگر از مالیات معاف باشند (مثل حق مسکن و بن).
 */
class PersonnelAllowance extends Model
{
    protected $guarded = [];
    protected $casts = ['insurable' => 'boolean', 'active' => 'boolean'];

    public const NATURES = [
        'welfare' => '🟢 رفاهی/انگیزشی — معاف از مالیات (آرای دیوان عدالت اداری)',
        'job'     => '🔵 مربوط به شغل — مشمول مالیات (ماده ۸۳ ق.م.م)',
    ];

    /** الگوهای رایج برای انتخاب سریع — [عنوان، ماهیت، مشمول بیمه] */
    public const PRESETS = [
        ['ایاب و ذهاب', 'welfare', false],
        ['کمک‌هزینه مهدکودک', 'welfare', false],
        ['کمک‌هزینه تلفن همراه', 'welfare', false],
        ['کمک‌هزینه ورزش', 'welfare', false],
        ['یارانه غذا (نقدی)', 'welfare', true],
        ['پاداش افزایش تولید (ماهانه)', 'welfare', true],
        ['حق سرپرستی', 'job', true],
        ['فوق‌العاده سختی کار', 'job', true],
        ['فوق‌العاده مسئولیت', 'job', true],
        ['حق فنی', 'job', true],
    ];

    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function natureLabel(): string { return self::NATURES[$this->nature] ?? $this->nature; }

    /** آیا این ردیف در ماه شمسی داده‌شده فعال و معتبر است؟ */
    public function activeInMonth(int $jYear, int $jMonth): bool
    {
        if (!$this->active) return false;
        $ym = sprintf('%04d/%02d', $jYear, $jMonth);
        if ($this->from_jdate && substr($this->from_jdate, 0, 7) > $ym) return false;
        if ($this->to_jdate && substr($this->to_jdate, 0, 7) < $ym) return false;
        return true;
    }

    /** ردیف‌های معتبر یک پرسنل در یک ماه مشخص */
    public static function forMonth(int $personnelId, int $jYear, int $jMonth)
    {
        return static::where('personnel_id', $personnelId)->where('active', true)->get()
            ->filter(fn ($a) => $a->activeInMonth($jYear, $jMonth))->values();
    }
}
