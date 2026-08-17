<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** کسر دستی فیش حقوقی (جریمه، بدهی، کسر غذا و ...) */
class PayslipDeduction extends Model
{
    protected $guarded = [];

    public function payslip()
    {
        return $this->belongsTo(Payslip::class);
    }
}
