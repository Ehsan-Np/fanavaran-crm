<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model {
    use \App\Models\Concerns\OnDataStore;
    public const DATASTORE_SCOPE = 'notifications';

    protected $table = 'notifications_log';
    protected $guarded = [];
    protected $casts = ['sent_at' => 'datetime', 'seen_at' => 'datetime'];
    public static function channelLabel(?string $c): string {
        return ['kavenegar'=>'پیامک (کاوه‌نگار)','mellipayamak'=>'پیامک (ملی پیامک)',
                'bale'=>'بله','telegram'=>'تلگرام','rubika'=>'روبیکا'][$c] ?? ($c ?? '-');
    }
    public static function statusLabel(?string $s): string {
        return ['pending'=>'در صف','sent'=>'ارسال شده','delivered'=>'تحویل شده','seen'=>'مشاهده شده',
                'failed'=>'ناموفق','simulated'=>'شبیه‌سازی (بدون کلید API)'][$s] ?? ($s ?? '-');
    }
}
