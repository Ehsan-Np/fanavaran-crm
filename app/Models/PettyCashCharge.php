<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PettyCashCharge extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'matched_at' => 'datetime'];
    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }
    public function chargedBy() { return $this->belongsTo(Personnel::class, 'charged_by'); }
    /** (v5.41) تراکنش واریزی بانکی تطبیق‌خورده با این شارژ (مغایرت‌گیری) */
    public function txn() { return $this->belongsTo(BankTransaction::class, 'txn_id'); }
    /** (v5.46) دوره بسته‌شده (قفل) */
    public function period() { return $this->belongsTo(PettyCashPeriod::class, 'period_id'); }
    public function isLocked(): bool { return !empty($this->period_id); }
}
