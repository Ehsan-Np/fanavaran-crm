<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * پرونده ثبت سفارش / صادرات — ماژول سامانه جامع تجارت (ntsw.ir)
 * گردش کار کامل: پیش‌نویس ← ثبت در NTSW ← اخذ مجوزها ← تایید ثبت سفارش ←
 * تخصیص/تامین ارز ← عملیات گمرکی ← ترخیص ← مختومه
 */
class NtswOrder extends Model
{
    use \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];

    /** مراحل گردش کار به ترتیب (برای نوار پیشرفت) */
    public const FLOW = [
        'draft'     => 'پیش‌نویس (تکمیل مدارک)',
        'submitted' => 'ثبت‌شده در سامانه جامع تجارت',
        'licensing' => 'در انتظار مجوزهای سازمان‌های همجوار',
        'approved'  => 'ثبت سفارش تاییدشده (دارای شماره ۸ رقمی)',
        'currency'  => 'در فرآیند تخصیص و تامین ارز',
        'customs'   => 'در فرآیند اظهار و عملیات گمرکی',
        'cleared'   => 'ترخیص‌شده از گمرک',
        'closed'    => 'مختومه (رفع تعهد ارزی انجام شد)',
    ];

    public const KINDS = ['import' => 'واردات (ثبت سفارش)', 'export' => 'صادرات'];

    public const CURRENCY_SOURCES = [
        'nima'           => 'حواله نیمایی (تالار دوم)',
        'bank'           => 'ارز بانکی',
        'personal'       => 'ارز اشخاص (بدون انتقال ارز)',
        'export_revenue' => 'ارز حاصل از صادرات خود',
    ];

    public function items()      { return $this->hasMany(NtswOrderItem::class, 'order_id'); }
    public function licenses()   { return $this->hasMany(NtswLicense::class, 'order_id'); }
    public function currencyOps(){ return $this->hasMany(NtswCurrencyOp::class, 'order_id'); }
    public function customsOps() { return $this->hasMany(NtswCustomsOp::class, 'order_id'); }
    public function creator()    { return $this->belongsTo(User::class, 'created_by'); }

    /** شماره پرونده بعدی: NT-1405-0001 */
    public static function nextFileNo(): string
    {
        $prefix = 'NT-' . Jalalian::now()->getYear() . '-';
        $last = static::withoutGlobalScope('company')->where('file_no', 'like', $prefix . '%')->orderByDesc('id')->value('file_no');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return self::FLOW[$this->status] ?? ($this->status === 'canceled' ? 'ابطال‌شده' : $this->status);
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    /** درصد پیشرفت گردش کار (برای نوار پیشرفت) */
    public function progressPercent(): int
    {
        if ($this->status === 'canceled') return 0;
        $keys = array_keys(self::FLOW);
        $i = array_search($this->status, $keys, true);
        return $i === false ? 0 : (int) round(($i + 1) / count($keys) * 100);
    }

    /** روزهای مانده تا انقضای ثبت سفارش (null = نامشخص) */
    public function daysToExpire(): ?int
    {
        if (!$this->expire_jdate) return null;
        try {
            $parts = array_map('intval', explode('/', str_replace('-', '/', $this->expire_jdate)));
            $g = (new Jalalian($parts[0], $parts[1], $parts[2]))->toCarbon();
            return (int) now()->startOfDay()->diffInDays($g, false);
        } catch (\Throwable) {
            return null;
        }
    }
}
