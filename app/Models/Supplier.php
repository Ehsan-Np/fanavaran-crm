<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * تامین‌کننده — فروشگاه / شخص / شرکت (بخش خرید و تامین)
 */
class Supplier extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    public const KINDS = ['store' => 'فروشگاه', 'person' => 'شخص', 'company' => 'شرکت'];

    public function items()
    {
        return $this->hasMany(SupplierItem::class);
    }

    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    /** لینک‌های نقشه موجود */
    public function mapLinks(): array
    {
        $out = [];
        if ($this->neshan_link) $out['نشان'] = $this->neshan_link;
        if ($this->balad_link) $out['بلد'] = $this->balad_link;
        if ($this->google_link) $out['گوگل'] = $this->google_link;
        return $out;
    }
}
