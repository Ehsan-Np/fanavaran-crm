<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** قسط کسرشده از فیش حقوقی */
class DebtInstallment extends Model
{
    protected $guarded = [];

    public function debt()
    {
        return $this->belongsTo(PersonnelDebt::class, 'personnel_debt_id');
    }

    public function payslip()
    {
        return $this->belongsTo(Payslip::class);
    }
}
