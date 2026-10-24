<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 💳 (v5.39) شماره کارت/شبا/حساب متعلق به یک مخاطب دفترچه تنخواه
 * + نتیجه استعلام نام صاحب از سرویس زحل (owner_name / inquiry_status)
 * شماره‌های استخراج‌شده از صورتحساب که هنوز مخاطب ندارند contact_id = null دارند
 * («شماره‌های بدون نام» تا وقتی استعلام/تخصیص شوند).
 */
class PettyCashContactNumber extends Model
{
    protected $guarded = [];
    protected $casts = ['inquired_at' => 'datetime'];

    public const TYPES = ['card' => '💳 شماره کارت', 'iban' => '🏦 شماره شبا', 'account' => '📒 شماره حساب'];
    public const STATUSES = ['none' => 'استعلام‌نشده', 'pending' => 'در حال استعلام', 'ok' => '✓ استعلام‌شده', 'failed' => '✗ ناموفق'];

    public function contact() { return $this->belongsTo(PettyCashContact::class, 'contact_id'); }
    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }

    public function typeLabel(): string { return self::TYPES[$this->number_type] ?? $this->number_type; }
    public function statusLabel(): string { return self::STATUSES[$this->inquiry_status] ?? $this->inquiry_status; }

    /** نمایش شماره با قالب‌بندی خوانا (کارت ۴تایی / شبا با فاصله) */
    public function pretty(): string
    {
        if ($this->number_type === 'card') return trim(chunk_split($this->number, 4, ' '));
        if ($this->number_type === 'iban') return 'IR ' . trim(chunk_split(substr($this->number, 2), 4, ' '));
        return $this->number;
    }
}
