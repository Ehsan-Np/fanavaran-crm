<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * حساب‌های بانکی متعدد هر شخص — پرسنل/صیاد/راننده/مشتری/تامین‌کننده/شرکت
 * هر شخص می‌تواند چندین حساب از چندین بانک داشته باشد.
 */
class BankAccount extends Model
{
    protected $guarded = [];

    public const OWNER_TYPES = [
        'personnel' => '👤 پرسنل',
        'fisherman' => '🎣 صیاد',
        'driver'    => '🚛 راننده',
        'customer'  => '🛒 مشتری',
        'supplier'  => '📦 تامین‌کننده',
        'company'   => '🏢 شرکت',
    ];

    /** مالک حساب (بر اساس owner_type) */
    public function owner()
    {
        return match ($this->owner_type) {
            'personnel' => Personnel::find($this->owner_id),
            'fisherman' => Fisherman::find($this->owner_id),
            'driver'    => Driver::find($this->owner_id),
            'customer'  => Customer::find($this->owner_id),
            'supplier'  => Supplier::find($this->owner_id),
            'company'   => Company::find($this->owner_id),
            default     => null,
        };
    }

    public function ownerName(): string
    {
        $o = $this->owner();
        return $o->full_name ?? $o->name ?? '—';
    }

    public function ownerTypeLabel(): string
    {
        return self::OWNER_TYPES[$this->owner_type] ?? $this->owner_type;
    }
}
