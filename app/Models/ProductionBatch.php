<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

/**
 * 🏭 بچ تولید (Lot) — قلب کارخانه:
 * شارژ ماهی از باسکول → مراحل فرآیند → خروجی پودر/روغن → QC → بهای تمام‌شده → ردیابی QR
 */
class ProductionBatch extends Model
{
    protected $guarded = [];

    public const STAGES = ['charge' => 'شارژ ماهی', 'cook' => 'پخت', 'press' => 'پرس', 'dry' => 'خشک‌کن', 'mill' => 'آسیاب', 'pack' => 'بسته‌بندی'];
    public const PRODUCTS = ['fishmeal' => 'پودر ماهی', 'fishoil' => 'روغن ماهی', 'other' => 'سایر'];

    public function loads() { return $this->hasMany(ProductionBatchLoad::class, 'batch_id'); }
    public function stages() { return $this->hasMany(ProductionStage::class, 'batch_id')->orderBy('id'); }
    public function outputs() { return $this->hasMany(ProductionOutput::class, 'batch_id'); }
    public function qcTests() { return $this->hasMany(QcTest::class, 'batch_id')->orderByDesc('id'); }
    public function creator() { return $this->belongsTo(Personnel::class, 'created_by'); }

    /** شماره بچ بعدی: LOT-1405-0001 */
    public static function nextNo(): string
    {
        $prefix = 'LOT-' . Jalalian::now()->getYear() . '-';
        $last = static::where('batch_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        $n = $last ? ((int) substr($last->batch_no, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public static function newToken(): string
    {
        do { $t = Str::random(48); } while (static::where('lot_token', $t)->exists());
        return $t;
    }

    /** جمع خروجی پودر (kg) */
    public function mealKg(): float { return (float) $this->outputs->where('product', 'fishmeal')->sum('quantity_kg'); }
    /** جمع خروجی روغن (kg) */
    public function oilKg(): float { return (float) $this->outputs->where('product', 'fishoil')->sum('quantity_kg'); }

    /** راندمان تبدیل پودر ٪ (Yield) — شاخص کلیدی کارخانه */
    public function mealYield(): ?float
    {
        return (float) $this->fish_input_kg > 0 ? round($this->mealKg() / (float) $this->fish_input_kg * 100, 2) : null;
    }

    public function oilYield(): ?float
    {
        return (float) $this->fish_input_kg > 0 ? round($this->oilKg() / (float) $this->fish_input_kg * 100, 2) : null;
    }

    /** جمع بهای تمام‌شده بچ */
    public function totalCost(): float
    {
        return (float) $this->fish_cost + (float) $this->labor_cost + (float) $this->energy_cost
             + (float) $this->depreciation_cost + (float) $this->overhead_cost;
    }

    /** بهای تمام‌شده هر کیلو پودر (روغن به‌عنوان محصول جانبی با ارزش بازار کسر می‌شود — روش NRV ساده) */
    public function costPerMealKg(?float $oilPricePerKg = null): ?float
    {
        $meal = $this->mealKg();
        if ($meal <= 0) return null;
        $oilCredit = $oilPricePerKg !== null ? $this->oilKg() * $oilPricePerKg : 0;
        return round(max(0, $this->totalCost() - $oilCredit) / $meal);
    }

    /** آخرین آزمایش QC */
    public function latestQc() { return $this->qcTests->first(); }

    public function statusLabel(): string { return $this->status === 'open' ? 'در جریان' : 'بسته‌شده'; }
}
