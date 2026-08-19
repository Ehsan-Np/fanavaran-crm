<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * صورتجلسه حمل — ۳ نسخه (حسابداری / کارخانه / خریدار) + QR و لینک عمومی ضدجعل
 */
class ShipmentReport extends Model
{
    use \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];
    protected $casts = ['ship_date' => 'date'];

    public const COPIES = [
        'accounting' => 'نسخه حسابداری',
        'factory' => 'نسخه کارخانه',
        'buyer' => 'نسخه خریدار (تحویل‌گیرنده بار)',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getShipDateJalaliAttribute(): ?string
    {
        return $this->ship_date ? Jalalian::fromCarbon($this->ship_date)->format('Y/m/d') : null;
    }

    /** هش ضدجعل بر پایه کلید برنامه */
    public function computeHash(): string
    {
        $payload = implode('|', [
            $this->number, $this->customer_id, $this->ship_date?->toDateString(),
            $this->product_name, $this->weight_kg, $this->total_price, config('app.key'),
        ]);
        return hash('sha256', $payload);
    }

    /** شماره سریال بعدی: SH-1405-0001 */
    public static function nextNumber(): string
    {
        $year = Jalalian::now()->getYear();
        $prefix = "SH-$year-";
        $last = static::withoutGlobalScope('company')->where('number', 'like', $prefix . '%')->orderByDesc('id')->value('number');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
