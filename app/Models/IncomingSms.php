<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class IncomingSms extends Model {
    protected $table = 'incoming_sms';
    protected $guarded = [];
    protected $casts = ['received_at' => 'datetime'];
    public function source() { return $this->belongsTo(SmsMonitorSource::class, 'source_id'); }
    public function matchedFisherman() { return $this->belongsTo(Fisherman::class, 'matched_fisherman_id'); }
    public static function statusLabel(?string $s): string {
        return ['parsed' => 'پردازش شد', 'matched' => 'صیاد تطبیق یافت', 'registered' => '✓ واریزی ثبت شد',
                'ignored' => 'نادیده گرفته شد', 'failed' => 'پردازش ناموفق', 'pending_review' => 'در انتظار بررسی'][$s] ?? ($s ?? '-');
    }
}
