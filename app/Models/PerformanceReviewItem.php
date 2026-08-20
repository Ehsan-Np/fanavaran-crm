<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PerformanceReviewItem extends Model {
    protected $guarded = [];
    public function review() { return $this->belongsTo(PerformanceReview::class, 'review_id'); }
}
