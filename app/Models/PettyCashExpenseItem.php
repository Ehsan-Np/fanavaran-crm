<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * (v5.31) ریز قلم هزینه سرجمع تنخواه
 * مثال: ۱۰ خرید بنزین در تاریخ‌های مختلف → یک هزینه سرجمع «بنزین» با ۱۰ قلم ریز.
 * هر قلم می‌تواند به گردش بانکی مبدا (txn_id) متصل باشد.
 */
class PettyCashExpenseItem extends Model
{
    protected $guarded = [];

    public function expense() { return $this->belongsTo(PettyCashExpense::class, 'expense_id'); }
    public function txn() { return $this->belongsTo(BankTransaction::class, 'txn_id'); }
}
