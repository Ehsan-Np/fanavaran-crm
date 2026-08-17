<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * دفتر بدهی پرسنل — وام و مساعده پرداخت‌شده با پیگیری مانده
 */
class PersonnelDebt extends Model
{
    protected $guarded = [];
    protected $casts = ['received_date' => 'date'];

    public const KINDS = ['loan' => 'وام', 'advance' => 'مساعده'];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    public function installments()
    {
        return $this->hasMany(DebtInstallment::class)->orderBy('id');
    }

    public function moneyRequest()
    {
        return $this->belongsTo(MoneyRequest::class);
    }

    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    /**
     * ثبت کسر قسط از فیش + به‌روزرسانی مانده + تسویه خودکار
     * amount = 0 یعنی «تعویق قسط این ماه» — رکورد شفاف‌سازی در دفتر ثبت می‌شود
     * ولی هیچ مبلغی از مانده کم نمی‌شود (در فیش هم با کسر صفر نمایش داده می‌شود).
     */
    public function deduct(int $amount, int $jyear, int $jmonth, ?int $payslipId = null, ?string $note = null): DebtInstallment
    {
        $amount = min(max($amount, 0), $this->remaining);
        $this->remaining -= $amount;
        if ($this->remaining <= 0) { $this->remaining = 0; $this->status = 'settled'; }
        $this->save();

        return $this->installments()->create([
            'payslip_id' => $payslipId,
            'jyear' => $jyear, 'jmonth' => $jmonth,
            'amount' => $amount, 'remaining_after' => $this->remaining,
            'note' => $note,
        ]);
    }
}
