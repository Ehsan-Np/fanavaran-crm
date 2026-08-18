<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

/**
 * گواهی اشتغال به کار — ماده ۱۸۷ قانون کار:
 * کارفرما مکلف است بنا به درخواست کارگر، گواهی انجام کار صادر کند.
 * کاربردها: ضمانت وام، معرفی به بانک، سفارت، اجاره، بیمه و...
 */
class EmploymentCertificate extends Model
{
    protected $guarded = [];
    protected $casts = ['approved_at' => 'datetime', 'include_salary' => 'boolean', 'include_insurance' => 'boolean'];

    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function approver()  { return $this->belongsTo(Personnel::class, 'approved_by'); }

    public const PURPOSES = [
        'bank_loan' => 'دریافت وام بانکی (گواهی کسر از حقوق)',
        'guarantee' => 'ضمانت وام شخص ثالث',
        'bank_intro' => 'معرفی به بانک (افتتاح حساب/تسهیلات)',
        'embassy' => 'ارائه به سفارت (ویزا)',
        'rental' => 'اجاره ملک',
        'insurance' => 'ارائه به بیمه',
        'court' => 'ارائه به مراجع قضایی/اداری',
        'other' => 'سایر',
    ];

    public function purposeLabel(): string
    {
        return self::PURPOSES[$this->purpose] ?? $this->purpose;
    }

    public function statusLabel(): string
    {
        return ['pending' => 'در انتظار تایید', 'approved' => 'تاییدشده', 'rejected' => 'ردشده', 'issued' => 'صادرشده'][$this->status] ?? $this->status;
    }

    public static function nextNumber(): string
    {
        $prefix = 'گ-' . Jalalian::now()->getYear() . '-';
        $last = static::where('cert_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        // مهم: پیشوند حرف فارسی دارد — طول باید «بایتی» (strlen) باشد چون substr بایتی می‌بُرد؛
        // ترکیب mb_strlen + substr شماره تکراری تولید می‌کرد (باگ رفع‌شده v5.3)
        $n = $last ? ((int) substr($last->cert_no, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public static function newToken(): string
    {
        return Str::random(48);
    }
}
