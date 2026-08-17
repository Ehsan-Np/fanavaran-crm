<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PettyCashExpense extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'reviewed_at' => 'datetime'];
    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }
    public function machine() { return $this->belongsTo(Machine::class); }
    public function reviewer() { return $this->belongsTo(Personnel::class, 'reviewed_by'); }
    public static function statusLabel(?string $s): string {
        return ['pending'=>'در انتظار بررسی حسابداری','approved'=>'✓ تایید شد','rejected'=>'رد شد'][$s] ?? ($s ?? '-');
    }
    public static function categories(): array {
        return ['قطعات و لوازم فنی','ملزومات مصرفی','حمل و نقل','سوخت','پذیرایی و غذا','تعمیرات','اداری','متفرقه'];
    }
}
