<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * نامه داخلی سازمانی (کارتابل) — درخواست/گزارش/هماهنگی بین پرسنل و مدیریت
 */
class InternalLetter extends Model
{
    protected $guarded = [];

    public function sender()     { return $this->belongsTo(Personnel::class, 'from_personnel_id'); }
    public function parent()     { return $this->belongsTo(self::class, 'parent_id'); }
    public function replies()    { return $this->hasMany(self::class, 'parent_id')->orderBy('id'); }
    public function recipients() { return $this->hasMany(InternalLetterRecipient::class, 'letter_id'); }

    /** گیرندگان اصلی (to) */
    public function toRecipients() { return $this->recipients()->where('kind', 'to'); }

    /** شماره اندیکاتور بعدی: د-1405-0001 */
    public static function nextIndicator(): string
    {
        $jy = Jalalian::now()->getYear();
        $prefix = 'د-' . $jy . '-';
        $last = static::where('indicator_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        $n = $last ? ((int) substr($last->indicator_no, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public function categoryLabel(): string
    {
        return ['request' => 'درخواست', 'report' => 'گزارش', 'coordination' => 'هماهنگی', 'other' => 'سایر'][$this->category] ?? $this->category;
    }

    public function priorityLabel(): string
    {
        return ['normal' => 'عادی', 'urgent' => 'فوری', 'instant' => 'آنی'][$this->priority] ?? $this->priority;
    }
}
