<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** دارایی ثابت — استهلاک خط مستقیم (جدول م۱۴۹ ق.م.م) */
class FixedAsset extends Model
{
    protected $guarded = [];
    public function machine() { return $this->belongsTo(Machine::class); }

    /** استهلاک ماهانه = (بها − اسقاط) ÷ (عمر مفید×۱۲) — تا سقف ارزش استهلاک‌پذیر */
    public function monthlyDepreciation(): float
    {
        $base = max(0, (float) $this->cost - (float) $this->salvage);
        if ($this->useful_life_years <= 0) return 0;
        $monthly = $base / ($this->useful_life_years * 12);
        $remaining = $base - (float) $this->accumulated;
        return round(min($monthly, max(0, $remaining)));
    }

    public function bookValue(): float
    {
        return max((float) $this->salvage, (float) $this->cost - (float) $this->accumulated);
    }
}
