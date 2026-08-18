<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * رهگیری بازدید نامه‌ها — هر بازدیدکننده یک ردیف:
 * تعداد دفعات + اولین و آخرین بازدید (میلادی و شمسی خوانا)
 */
class LetterView extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['first_viewed_at' => 'datetime', 'last_viewed_at' => 'datetime'];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    /** ثبت/بروزرسانی بازدید — در هر بار مشاهده نامه صدا زده می‌شود */
    public static function record(Model $letter, int $personnelId): void
    {
        $now = now();
        $jdt = Jalalian::fromCarbon($now)->format('Y/m/d H:i');
        $row = static::where('viewable_type', get_class($letter))
            ->where('viewable_id', $letter->id)
            ->where('personnel_id', $personnelId)->first();
        if ($row) {
            $row->update(['views_count' => $row->views_count + 1, 'last_viewed_at' => $now, 'last_viewed_jdt' => $jdt]);
        } else {
            static::create([
                'viewable_type' => get_class($letter), 'viewable_id' => $letter->id,
                'personnel_id' => $personnelId, 'views_count' => 1,
                'first_viewed_at' => $now, 'last_viewed_at' => $now,
                'first_viewed_jdt' => $jdt, 'last_viewed_jdt' => $jdt,
            ]);
        }
    }

    /** فهرست بازدیدکنندگان یک نامه (مرتب بر اساس اولین بازدید) */
    public static function of(Model $letter)
    {
        return static::with('personnel')
            ->where('viewable_type', get_class($letter))
            ->where('viewable_id', $letter->id)
            ->orderBy('first_viewed_at')->get();
    }
}
