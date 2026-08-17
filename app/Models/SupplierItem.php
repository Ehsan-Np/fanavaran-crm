<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * قلم قابل تهیه از تامین‌کننده
 */
class SupplierItem extends Model
{
    protected $guarded = [];
    protected $casts = ['last_purchase_date' => 'date'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function getLastPurchaseJalaliAttribute(): ?string
    {
        return $this->last_purchase_date ? Jalalian::fromCarbon($this->last_purchase_date)->format('Y/m/d') : null;
    }
}
