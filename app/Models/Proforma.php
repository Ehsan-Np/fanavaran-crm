<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

/** پیش‌فاکتور — قابل تبدیل یک‌کلیکی به فاکتور */
class Proforma extends Model
{
    protected $guarded = [];
    public const STATUSES = ['draft' => 'پیش‌نویس', 'sent' => 'ارسال‌شده', 'accepted' => 'پذیرفته‌شده', 'expired' => 'منقضی', 'converted' => 'تبدیل به فاکتور ✓'];

    public function items() { return $this->hasMany(ProformaItem::class); }
    public function lead() { return $this->belongsTo(Lead::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }

    public static function nextNo(): string
    {
        $prefix = 'PF-' . Jalalian::now()->getYear() . '-';
        $last = static::where('pf_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        return $prefix . str_pad($last ? ((int) substr($last->pf_no, strlen($prefix))) + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    public static function newToken(): string
    {
        do { $t = Str::random(48); } while (static::where('public_token', $t)->exists());
        return $t;
    }

    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function recalc(): void { $this->update(['total' => (float) $this->items()->sum('total')]); }
}
