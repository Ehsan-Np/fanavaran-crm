<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** عملیات ارزی پرونده — تخصیص / خرید / حواله */
class NtswCurrencyOp extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public const KINDS = ['allocation' => 'تخصیص ارز', 'purchase' => 'خرید/تامین ارز', 'transfer' => 'حواله ارزی'];
    public const STATUSES = ['pending' => 'در جریان', 'done' => 'انجام شد', 'failed' => 'ناموفق'];
    public function order() { return $this->belongsTo(NtswOrder::class, 'order_id'); }
    public function kindLabel(): string { return self::KINDS[$this->kind] ?? $this->kind; }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
