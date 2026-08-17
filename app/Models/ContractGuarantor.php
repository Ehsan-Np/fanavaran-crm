<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** ضامن قرارداد + مشخصات تضمین (چک/سفته/ملکی) */
class ContractGuarantor extends Model {
    protected $guarded = [];

    public const GUARANTEE_TYPES = [
        'cheque' => 'چک بانکی',
        'promissory' => 'سفته',
        'property' => 'وثیقه ملکی',
        'salary_cert' => 'گواهی کسر از حقوق',
        'other' => 'سایر',
    ];

    public function contract() { return $this->belongsTo(Contract::class); }

    public function getGuaranteeTypeLabelAttribute(): string {
        return self::GUARANTEE_TYPES[$this->guarantee_type] ?? (string) $this->guarantee_type;
    }
}
