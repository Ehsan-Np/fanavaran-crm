<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** قلم کالای پرونده تجاری — با اتصال به بانک شناسه ۱۳ رقمی */
class NtswOrderItem extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public function order() { return $this->belongsTo(NtswOrder::class, 'order_id'); }
}
