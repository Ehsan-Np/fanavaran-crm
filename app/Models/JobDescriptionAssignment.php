<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * تخصیص شرح وظایف به پرسنل + وضعیت ابلاغ و تاییدیه رویت
 * ack_token: لینک اختصاصی رویت — بدون نیاز به ورود، شخص سند را می‌بیند و رویت را تایید می‌کند.
 */
class JobDescriptionAssignment extends Model
{
    protected $guarded = [];

    public function jobDescription() { return $this->belongsTo(JobDescription::class); }
    public function personnel() { return $this->belongsTo(Personnel::class); }

    public static function newToken(): string
    {
        do { $t = Str::random(48); } while (static::where('ack_token', $t)->exists());
        return $t;
    }

    /** آیا آخرین نسخه به این شخص ابلاغ شده؟ */
    public function isNotifiedLatest(): bool
    {
        return (int) $this->notified_version >= (int) $this->jobDescription->version;
    }

    /** آیا آخرین نسخه را رویت/تایید کرده؟ */
    public function isAckedLatest(): bool
    {
        return (int) $this->acked_version >= (int) $this->jobDescription->version;
    }
}
