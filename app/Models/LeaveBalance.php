<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** کارت مرخصی سالانه (مواد ۶۴/۶۶/۷۱ قانون کار) */
class LeaveBalance extends Model {
    protected $guarded = [];
    public function personnel() { return $this->belongsTo(Personnel::class); }

    public function getRemainingAttribute(): float {
        return round(max(0, (float)$this->entitled_days + (float)$this->carried_days
            - (float)$this->used_days - (float)$this->payout_days), 2);
    }
}
