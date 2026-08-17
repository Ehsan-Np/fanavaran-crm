<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * شناسه ارسال پایدار مودیان —
 * هر سندِ قابل ارسال (فاکتور رسمی، فیش حقوقی، سند دستی مودیان) دقیقاً یک
 * ردیف اینجا دارد با dispatch_key (UUID) که «هرگز» تغییر نمی‌کند؛ حتی اگر
 * سند بارها ویرایش شود. کلید یکتای (source_type, source_id) در دیتابیس
 * ثبت دوباره را ناممکن می‌کند.
 *
 * content_hash = SHA-256 محتوای آخرین ارسال موفق؛ مقایسه آن با هش فعلی سند
 * مشخص می‌کند سند بعد از ارسال «ویرایش» شده و باید اصلاحیه برود.
 *
 * وضعیت‌ها:
 *   none      هنوز به سازمان نرفته
 *   sent      ارسال‌شده و بدون تغییر بعدی
 *   modified  بعد از ارسال ویرایش شده — نیازمند صدور اصلاحیه
 *   cancelled ابطال‌شده در سازمان
 */
class MoadianDispatch extends Model
{
    protected $table = 'moadian_dispatches';
    protected $guarded = [];
    protected $casts = ['last_sent_at' => 'datetime'];

    public function source()  { return $this->morphTo(); }
    public function moadian() { return $this->belongsTo(MoadianInvoice::class, 'moadian_invoice_id'); }

    /** یافتن/ساخت شناسه پایدار برای یک سند — تنها نقطه ورود (ضد تکرار) */
    public static function for(Model $source): self
    {
        return static::firstOrCreate(
            ['source_type' => get_class($source), 'source_id' => $source->getKey()],
            ['dispatch_key' => (string) Str::uuid(), 'status' => 'none']
        );
    }

    public function statusLabel(): string
    {
        return [
            'none'      => 'ارسال‌نشده',
            'sent'      => 'ارسال‌شده',
            'modified'  => 'ویرایش پس از ارسال (نیازمند اصلاحیه)',
            'cancelled' => 'ابطال‌شده',
        ][$this->status] ?? $this->status;
    }
}
