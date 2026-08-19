<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * مشتری (خریدار محصولات)
 */
class Customer extends Model
{
    use \App\Models\Concerns\OnMainStore;

    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    public function shipments()
    {
        return $this->hasMany(ShipmentReport::class);
    }
}
