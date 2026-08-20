<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * (v5.22) تاریخچه رویت درخواست‌ها — چه کسی، چه زمانی کدام درخواست
 * (مرخصی/مساعده/وام) را مشاهده کرد؛ برای شفافیت کامل فرایند بررسی.
 */
class RequestView extends Model {
    protected $guarded = [];
    public $timestamps = false;
    public function user() { return $this->belongsTo(User::class); }

    /** ثبت رویت (هر کاربر حداکثر یک‌بار در هر ۱۰ دقیقه برای هر درخواست — ضد اسپم) */
    public static function track(string $type, int $id): void
    {
        $uid = auth()->id();
        if (!$uid) return;
        $recent = static::where('viewable_type', $type)->where('viewable_id', $id)
            ->where('user_id', $uid)->where('viewed_at', '>=', now()->subMinutes(10))->exists();
        if ($recent) return;
        static::create([
            'viewable_type' => $type, 'viewable_id' => $id, 'user_id' => $uid,
            'jdt' => Jalalian::now()->format('Y/m/d H:i'), 'viewed_at' => now(),
        ]);
    }

    /** فهرست رویت‌های یک درخواست (جدیدترین اول) */
    public static function of(string $type, int $id)
    {
        return static::with('user.personnel')->where('viewable_type', $type)
            ->where('viewable_id', $id)->orderByDesc('viewed_at')->get();
    }
}
