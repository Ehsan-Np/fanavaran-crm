<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * نامه بانکی واریز حقوق — فرم رسمی ارائه به بانک (هر ماه یک نامه + بارکد اختصاصی)
 */
class BankPayrollLetter extends Model
{
    use \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];

    public function items()
    {
        return $this->hasMany(BankPayrollLetterItem::class, 'letter_id')->orderBy('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** شماره نامه بعدی: ب-1405-0001 */
    public static function nextNumber(): string
    {
        $jy = Jalalian::now()->getYear();
        $prefix = 'ب-' . $jy . '-';
        $last = static::withoutGlobalScope('company')->where('letter_no', 'like', $prefix . '%')->orderByDesc('id')->value('letter_no');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public function totalAmount(): int
    {
        return (int) $this->items->sum('amount');
    }

    public function paidCount(): int
    {
        return $this->items->where('paid', true)->count();
    }

    public function statusLabel(): string
    {
        return ['draft' => 'پیش‌نویس', 'sent' => 'ارائه‌شده به بانک', 'paid' => 'پرداخت کامل'][$this->status] ?? $this->status;
    }
}
