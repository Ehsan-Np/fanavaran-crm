<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ردیف نامه بانکی واریز حقوق — یک پرسنل + مبلغ + وضعیت پرداخت */
class BankPayrollLetterItem extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['paid' => 'boolean', 'paid_at' => 'datetime'];

    public function letter()
    {
        return $this->belongsTo(BankPayrollLetter::class, 'letter_id');
    }

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    public function payslip()
    {
        return $this->belongsTo(Payslip::class);
    }
}
