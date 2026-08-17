<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * مشتری (خریدار محصولات)
 */
class Customer extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    public function shipments()
    {
        return $this->hasMany(ShipmentReport::class);
    }
}
