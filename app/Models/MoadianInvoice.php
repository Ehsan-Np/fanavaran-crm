<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * صورتحساب الکترونیکی سامانه مودیان (قانون پایانه‌های فروشگاهی)
 *
 * چرخه: draft (پیش‌نویس، قابل ویرایش) → sent (ارسال به سازمان، دارای uid/reference)
 *        → confirmed (تایید سازمان) یا failed (خطا — قابل اصلاح و ارسال مجدد با retry)
 * موضوع (ins): 1 اصلی | 2 اصلاحی | 3 ابطالی | 4 برگشت از فروش
 */
class MoadianInvoice extends Model
{
    protected $guarded = [];
    protected $casts = [
        'indatim'  => 'datetime',
        'sent_at'  => 'datetime',
        'payments' => 'array',
        'simulated' => 'boolean',
    ];

    public function items()     { return $this->hasMany(MoadianInvoiceItem::class, 'invoice_id'); }
    public function customer()  { return $this->belongsTo(Customer::class); }
    public function creator()   { return $this->belongsTo(Personnel::class, 'created_by'); }
    public function reference() { return $this->belongsTo(self::class, 'reference_invoice_id'); }
    public function children()  { return $this->hasMany(self::class, 'reference_invoice_id'); }
    public function logs()      { return $this->hasMany(MoadianLog::class, 'invoice_id')->latest(); }

    /** آیا هنوز قابل ویرایش است؟ (فقط پیش‌نویس یا خطادار) */
    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'failed']);
    }

    public function insLabel(): string
    {
        return [1 => 'اصلی', 2 => 'اصلاحی', 3 => 'ابطالی', 4 => 'برگشت از فروش'][$this->ins] ?? (string) $this->ins;
    }

    public function inpLabel(): string
    {
        return [1 => 'فروش', 2 => 'ارز', 3 => 'طلا و جواهر', 4 => 'پیمانکاری', 5 => 'قبوض خدماتی', 6 => 'بلیت هواپیما', 7 => 'صادرات'][$this->inp] ?? (string) $this->inp;
    }

    public function statusLabel(): string
    {
        return ['draft' => 'پیش‌نویس', 'sent' => 'ارسال‌شده (در انتظار)', 'confirmed' => 'تایید سازمان', 'failed' => 'خطا'][$this->status] ?? $this->status;
    }

    public function setmLabel(): string
    {
        return [1 => 'نقد', 2 => 'نسیه', 3 => 'نقد/نسیه'][$this->setm] ?? (string) $this->setm;
    }

    /** بازمحاسبه جمع‌های سربرگ از ردیف‌ها (دقت رقم‌به‌رقم) */
    public function recalcTotals(): void
    {
        $this->tprdis = (float) $this->items()->sum('prdis');
        $this->tdis   = (float) $this->items()->sum('dis');
        $this->tadis  = (float) $this->items()->sum('adis');
        $this->tvam   = (float) $this->items()->sum('vam');
        $this->tbill  = (float) $this->items()->sum('tsstam');
        // تسویه: نقد=همه نقد، نسیه=همه نسیه
        if ((int) $this->setm === 1) { $this->cap = $this->tbill; $this->insp = 0; }
        elseif ((int) $this->setm === 2) { $this->cap = 0; $this->insp = $this->tbill; }
        $this->save();
    }
}
