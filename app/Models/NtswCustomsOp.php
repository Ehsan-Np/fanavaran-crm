<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** عملیات گمرکی پرونده — اظهار (کوتاژ) تا ترخیص */
class NtswCustomsOp extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public const STATUSES = ['declared' => 'اظهار شد', 'assessed' => 'ارزیابی/کارشناسی', 'paid' => 'حقوق ورودی پرداخت شد', 'cleared' => 'ترخیص شد'];
    public function order() { return $this->belongsTo(NtswOrder::class, 'order_id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
