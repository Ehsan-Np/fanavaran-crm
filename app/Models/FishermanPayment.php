<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class FishermanPayment extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function fisherman() { return $this->belongsTo(Fisherman::class); }
    public function sms() { return $this->belongsTo(IncomingSms::class, 'incoming_sms_id'); }
    public static function sourceLabel(?string $s): string {
        return ['manual' => 'ثبت دستی', 'sms_auto' => 'خودکار از پیامک', 'sms_paste' => 'چسباندن متن پیامک'][$s] ?? ($s ?? '-');
    }
}
