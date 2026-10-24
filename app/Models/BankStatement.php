<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** صورتحساب بانکی درون‌ریزی‌شده (فایل بانک رفاه و...) */
class BankStatement extends Model
{
    protected $guarded = [];

    public function transactions() { return $this->hasMany(BankTransaction::class, 'statement_id'); }
    public function importer() { return $this->belongsTo(User::class, 'imported_by'); }
    /** (v5.31) تنخواه متصل — وقتی صورتحساب توسط تنخواه‌دار درون‌ریزی شده */
    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }

    public function matchedOwnerName(): ?string
    {
        if (!$this->matched_owner_type || !$this->matched_owner_id) return null;
        $acc = new BankAccount(['owner_type' => $this->matched_owner_type, 'owner_id' => $this->matched_owner_id]);
        return $acc->ownerName();
    }
}
