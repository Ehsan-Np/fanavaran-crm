<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PettyCashFund extends Model {
    protected $guarded = [];
    protected $casts = ['last_alert_at' => 'datetime']; // (v5.46) ضد اسپم هشدار
    public function holder() { return $this->belongsTo(Personnel::class, 'holder_id'); }
    public function charges() { return $this->hasMany(PettyCashCharge::class, 'fund_id')->orderByDesc('date'); }
    public function expenses() { return $this->hasMany(PettyCashExpense::class, 'fund_id')->orderByDesc('date'); }
    /** (v5.38) بازبین پیش‌فرض تنخواه — هزینه‌های جدید خودکار به او ارجاع می‌شوند (مثلاً مدیر/مدیرعامل) */
    public function defaultReviewer() { return $this->belongsTo(Personnel::class, 'default_reviewer_id'); }

    /** بازمحاسبه مانده: شارژها − هزینه‌های تاییدشده و در انتظار (رد شده‌ها حساب نمی‌شوند) */
    public function recalcBalance(): void {
        $charges = (float)$this->charges()->sum('amount');
        $spent = (float)$this->expenses()->where('review_status', '!=', 'rejected')->sum('amount');
        $this->update(['balance' => $charges - $spent]);
    }
}
