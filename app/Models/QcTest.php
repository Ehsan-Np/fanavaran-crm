<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * آزمایش کنترل کیفیت بچ — (v5.22) آنالیز کامل پودر ماهی طبق منابع معتبر
 * (IFFO، FAO Technical Paper 540، استاندارد BIS IS 4307 و رویه آزمایشگاهی رایج):
 *
 * ① تقریبی (Proximate): پروتئین خام (کلدال) | رطوبت | چربی خام | خاکستر |
 *    خاکستر نامحلول در اسید (شن) | فیبر خام | نمک (NaCl)
 * ② تازگی: TVN (ازت فرار کل — mg N/100g؛ مطلوب پودر < 150) | هیستامین (ppm؛ < 800) |
 *    ازت آمونیاکی (BIS: حداکثر 0.5٪)
 * ③ کیفیت روغن/چربی: FFA (اسید چرب آزاد) | عدد پراکسید (meq/kg) | آنتی‌اکسیدان (ppm)
 * ④ ارزش تغذیه‌ای: هضم‌پذیری پپسین (٪؛ مطلوب > 87.5 روش Torry)
 * ⑤ میکروبی: سالمونلا (در 25g باید منفی باشد) | انتروباکتریاسه (cfu/g)
 *
 * درجه‌بندی خودکار: A (پروتئین ≥۶۵ و TVN ≤۱۰۰) | B (پروتئین ≥۶۰ و TVN ≤۱۲۰) | C (بقیه)
 */
class QcTest extends Model {
    protected $guarded = [];
    public function batch() { return $this->belongsTo(ProductionBatch::class, 'batch_id'); }
    public function tester() { return $this->belongsTo(Personnel::class, 'tested_by'); }

    /** فیلدهای کامل آنالیز — [نام فیلد => [برچسب، واحد، محدوده مطلوب/مرجع]] */
    public const ANALYSIS_FIELDS = [
        // ── تقریبی (Proximate)
        'protein_pct'       => ['پروتئین خام (کلدال)', '٪', 'درجه یک ≥ ۶۵ — عامل اصلی قیمت (IFFO)'],
        'moisture_pct'      => ['رطوبت', '٪', 'حداکثر ۱۰ (BIS IS 4307) — بالاتر: خطر کپک'],
        'fat_pct'           => ['چربی خام', '٪', 'مطلوب ۸ تا ۱۱ — حداکثر ۱۰ (BIS)'],
        'ash_pct'           => ['خاکستر کل', '٪', 'مطلوب < ۱۲ — بالاتر: استخوان زیاد'],
        'sand_pct'          => ['خاکستر نامحلول در اسید (شن)', '٪', 'حداکثر ۳ (BIS)'],
        'fiber_pct'         => ['فیبر خام', '٪', 'معمولاً < ۱'],
        'salt_pct'          => ['نمک (NaCl)', '٪', 'حداکثر ۴ (BIS)'],
        // ── تازگی
        'tvn'               => ['TVN — ازت فرار کل', 'mg N/100g', 'پودر < ۱۵۰ (Dong & Hardy/FAO) — درجه A ≤ ۱۰۰'],
        'histamine_ppm'     => ['هیستامین', 'ppm (µg/g)', '< ۸۰۰ (FAO) — پودر Prime معمولاً < ۵۰۰'],
        'ammonia_pct'       => ['ازت آمونیاکی', '٪', 'حداکثر ۰.۵ (BIS)'],
        // ── کیفیت روغن/چربی
        'ffa_pct'           => ['اسید چرب آزاد (FFA)', '٪', 'مطلوب < ۱۰ روی چربی'],
        'peroxide_meq'      => ['عدد پراکسید', 'meq/kg', 'مطلوب < ۱۰ — شاخص اکسیداسیون'],
        'antioxidant_ppm'   => ['آنتی‌اکسیدان (اتوکسی‌کوئین)', 'ppm', 'معمول ۱۵۰ تا ۷۰۰ — الزام حمل دریایی IMO'],
        // ── ارزش تغذیه‌ای
        'digestibility_pct' => ['هضم‌پذیری پپسین', '٪', 'مطلوب > ۸۷.۵ (روش Torry)'],
    ];

    /** فیلدهای میکروبی (متنی) */
    public const MICRO_FIELDS = [
        'salmonella'     => ['سالمونلا (در ۲۵ گرم)', 'negative = منفی (الزامی) | positive = مثبت'],
        'enterobacteria' => ['انتروباکتریاسه', 'cfu/g — مطلوب < 300'],
    ];

    /** درجه خودکار بر اساس استاندارد رایج پودر ماهی */
    public static function autoGrade(?float $protein, ?float $tvn): ?string
    {
        if ($protein === null) return null;
        if ($protein >= 65 && ($tvn === null || $tvn <= 100)) return 'A';
        if ($protein >= 60 && ($tvn === null || $tvn <= 120)) return 'B';
        return 'C';
    }
}
