<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * شرکت همکار (مشتری / تامین‌کننده / حمل‌ونقل / ...)
 */
class PartnerCompany extends Model
{
    protected $guarded = [];

    protected $casts = ['active' => 'boolean'];

    public const RELATION_TYPES = [
        'customer' => 'مشتری',
        'supplier' => 'تامین‌کننده',
        'transport' => 'حمل‌ونقل',
        'contractor' => 'پیمانکار',
        'other' => 'سایر',
    ];

    public function getRelationLabelAttribute(): string
    {
        return self::RELATION_TYPES[$this->relation_type] ?? ($this->relation_type ?: '—');
    }
}
