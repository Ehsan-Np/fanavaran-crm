<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * نرخ بازه‌ای — بی‌نهایت بازه قیمتی برای خرید ماهی (صیاد) و کرایه حمل (راننده)
 * scope_id = null یعنی نرخ «گروهی» (همه صیادان/رانندگان)؛ نرخ شخصی بر گروهی مقدم است.
 *
 * الگوریتم resolve (نرخ یک تاریخ مشخص):
 *  ۱) بازه شخصی شامل تاریخ → مقدم
 *  ۲) بازه گروهی شامل تاریخ
 *  ۳) نرخ پیش‌فرض شخص (default_price_per_kg / default_freight_per_kg)
 */
class PricePeriod extends Model
{
    protected $guarded = [];

    /** نرخ حاکم بر یک تاریخ شمسی برای یک شخص؛ null یعنی هیچ بازه‌ای پیدا نشد */
    public static function resolve(string $scopeType, ?int $scopeId, string $jdate): ?float
    {
        $j = sprintf('%04d/%02d/%02d', ...array_map('intval', explode('/', str_replace('-', '/', $jdate)) + [0, 1, 1]));

        // ۱) بازه شخصی
        if ($scopeId) {
            $p = static::where('scope_type', $scopeType)->where('scope_id', $scopeId)
                ->where('from_jdate', '<=', $j)->where('to_jdate', '>=', $j)
                ->orderByDesc('id')->first();
            if ($p) return (float) $p->price_per_kg;
        }
        // ۲) بازه گروهی
        $g = static::where('scope_type', $scopeType)->whereNull('scope_id')
            ->where('from_jdate', '<=', $j)->where('to_jdate', '>=', $j)
            ->orderByDesc('id')->first();
        return $g ? (float) $g->price_per_kg : null;
    }

    public function scopeName(): string
    {
        if (!$this->scope_id) return '🌐 گروهی (همه)';
        $o = $this->scope_type === 'fisherman' ? Fisherman::find($this->scope_id) : Driver::find($this->scope_id);
        return $o->name ?? '—';
    }
}
