<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 🔒 (v5.46) دوره بسته‌شده تنخواه (تسویه ماهانه/فصلی/سالانه)
 * رکوردهای عضو دوره (period_id) قفل می‌شوند: ویرایش/حذف ممنوع تا بازگشایی دوره.
 * closing_balance = مانده انتقالی به دوره بعد.
 */
class PettyCashPeriod extends Model
{
    protected $guarded = [];
    protected $casts = ['closed_at' => 'datetime'];

    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }
    public function closedBy() { return $this->belongsTo(User::class, 'closed_by'); }
    public function expenses() { return $this->hasMany(PettyCashExpense::class, 'period_id'); }
    public function charges() { return $this->hasMany(PettyCashCharge::class, 'period_id'); }
}
