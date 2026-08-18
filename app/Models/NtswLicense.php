<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** مجوز سازمان همجوار برای پرونده تجاری (بهداشت/دامپزشکی/استاندارد/...) */
class NtswLicense extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public const STATUSES = ['pending' => 'در انتظار صدور', 'issued' => 'صادر شد', 'rejected' => 'رد شد', 'expired' => 'منقضی'];
    public function order() { return $this->belongsTo(NtswOrder::class, 'order_id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
