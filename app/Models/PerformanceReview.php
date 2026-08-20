<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** ارزیابی عملکرد دوره‌ای — معیارها از بندهای شرح وظایف + معیارهای عمومی */
class PerformanceReview extends Model
{
    protected $guarded = [];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function jobDescription() { return $this->belongsTo(JobDescription::class); }
    public function reviewer() { return $this->belongsTo(Personnel::class, 'reviewer_id'); }
    public function items() { return $this->hasMany(PerformanceReviewItem::class, 'review_id'); }

    /** میانگین وزنی نمرات (۰ تا ۵) */
    public function recalcScore(): void
    {
        $items = $this->items;
        $wsum = (float) $items->sum('weight');
        $this->total_score = $wsum > 0 ? round($items->sum(fn ($i) => $i->score * $i->weight) / $wsum, 2) : 0;
        $this->save();
    }
}
