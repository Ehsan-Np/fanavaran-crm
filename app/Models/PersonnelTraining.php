<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** دوره آموزشی/گواهینامه پرسنل — با یادآور انقضا */
class PersonnelTraining extends Model
{
    protected $guarded = [];
    public function personnel() { return $this->belongsTo(Personnel::class); }

    /** گواهینامه‌های منقضی یا نزدیک انقضا */
    public static function expiringSoon(int $withinDays = 30)
    {
        $limit = \Morilog\Jalali\Jalalian::fromCarbon(now()->addDays($withinDays))->format('Y/m/d');
        return static::with('personnel')->whereNotNull('expire_jdate')
            ->where('expire_jdate', '<=', $limit)->orderBy('expire_jdate')->get();
    }
}
