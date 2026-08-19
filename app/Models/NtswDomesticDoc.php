<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * سند تجارت داخلی NTSW — فاکتور الکترونیکی فروش / انتقال مالکیت /
 * انتقال مکان (حمل) / تایید فاکتور خرید — مطابق زیرسامانه تجارت داخلی ntsw.ir
 */
class NtswDomesticDoc extends Model
{
    use \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];

    public const KINDS = [
        'sale_invoice'       => 'فاکتور الکترونیکی فروش',
        'ownership_transfer' => 'انتقال مالکیت (فروش به تاجر)',
        'location_transfer'  => 'انتقال مکان / حمل',
        'purchase_confirm'   => 'تایید فاکتور خرید (اسناد ورودی)',
    ];

    public const STATUSES = [
        'draft'      => 'پیش‌نویس',
        'registered' => 'ثبت‌شده در سامانه تجارت داخلی',
        'confirmed'  => 'تاییدشده توسط طرف مقابل',
        'rejected'   => 'ردشده',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** شماره سند بعدی: TD-1405-0001 */
    public static function nextDocNo(): string
    {
        $prefix = 'TD-' . Jalalian::now()->getYear() . '-';
        $last = static::withoutGlobalScope('company')->where('doc_no', 'like', $prefix . '%')->orderByDesc('id')->value('doc_no');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
