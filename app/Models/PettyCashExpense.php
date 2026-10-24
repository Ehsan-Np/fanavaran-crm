<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PettyCashExpense extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'reviewed_at' => 'datetime', 'is_grouped' => 'boolean'];
    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }
    public function machine() { return $this->belongsTo(Machine::class); }
    public function reviewer() { return $this->belongsTo(Personnel::class, 'reviewed_by'); }
    /** (v5.38) بازبین تعیین‌شده فعلی (ارجاع‌شده) — جدا از reviewed_by که تصمیم نهایی را گرفته */
    public function assignedReviewer() { return $this->belongsTo(Personnel::class, 'reviewer_id'); }
    /** (v5.31) ریز اقلام هزینه سرجمع — لیست جداگانه قابل چاپ و ضمیمه */
    public function items() { return $this->hasMany(PettyCashExpenseItem::class, 'expense_id')->orderBy('sort')->orderBy('jdate'); }
    /** (v5.38) تراکنش‌های بانکی متصل به این هزینه سرجمع */
    public function txns() { return $this->hasMany(BankTransaction::class, 'expense_id'); }
    /** (v5.46) دوره بسته‌شده (قفل) + سند حسابداری صادرشده */
    public function period() { return $this->belongsTo(PettyCashPeriod::class, 'period_id'); }
    public function glEntry() { return $this->belongsTo(GlEntry::class, 'gl_entry_id'); }
    /** آیا در دوره بسته قفل است؟ */
    public function isLocked(): bool { return !empty($this->period_id); }
    public static function statusLabel(?string $s): string {
        return ['pending'=>'در انتظار بررسی حسابداری','approved'=>'✓ تایید شد','rejected'=>'رد شد'][$s] ?? ($s ?? '-');
    }
    public static function categories(): array {
        return ['قطعات و لوازم فنی','ملزومات مصرفی','حمل و نقل','سوخت','پذیرایی و غذا','تعمیرات','اداری','متفرقه'];
    }
}
