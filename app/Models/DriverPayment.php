<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** واریزی راننده (کرایه حمل) — مشابه واریزی صیاد */
class DriverPayment extends Model
{
    protected $guarded = [];

    public function driver() { return $this->belongsTo(Driver::class); }
}
