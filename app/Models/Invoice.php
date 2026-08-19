<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

/**
 * فاکتور فروش —
 *  kind=normal  فاکتور معمولی (سند داخلی؛ ارزش افزوده اختیاری)
 *  kind=official فاکتور رسمی (اقلام کامل قانونی + قابل ارسال به سامانه مودیان)
 */
class Invoice extends Model
{
    use \App\Models\Concerns\BelongsToCompany;

    protected $guarded = [];
    protected $casts = ['date' => 'date'];

    public function items()    { return $this->hasMany(InvoiceItem::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function creator()  { return $this->belongsTo(Personnel::class, 'created_by'); }

    /** شناسه ارسال پایدار مودیان این فاکتور (در صورت وجود) */
    public function dispatch()
    {
        return $this->morphOne(MoadianDispatch::class, 'source');
    }

    public function kindLabel(): string
    {
        return $this->kind === 'official' ? 'رسمی' : 'معمولی';
    }

    public function statusLabel(): string
    {
        return ['issued' => 'صادرشده', 'paid' => 'تسویه‌شده', 'void' => 'باطل‌شده'][$this->status] ?? $this->status;
    }

    public function setmLabel(): string
    {
        return [1 => 'نقد', 2 => 'نسیه', 3 => 'نقد/نسیه'][$this->setm] ?? (string) $this->setm;
    }

    /** شماره بعدی: رسمی R-1405-0001 | معمولی F-1405-0001 (سریال جدا) */
    public static function nextNumber(string $kind): string
    {
        $prefix = ($kind === 'official' ? 'R' : 'F') . '-' . Jalalian::now()->getYear() . '-';
        $last = static::withoutGlobalScope('company')->where('invoice_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        $n = $last ? ((int) substr($last->invoice_no, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    /**
     * توکن عمومی یکتا و انحصاری هر فاکتور (لینک بارکد QR) —
     * تضمین صددرصدی عدم تکرار: تا وقتی توکن تولیدشده در دیتابیس موجود باشد، دوباره تولید می‌شود.
     */
    public static function newToken(): string
    {
        do {
            $token = Str::random(48);
        } while (static::withoutGlobalScope('company')->where('public_token', $token)->exists());
        return $token;
    }

    /** تضمین وجود توکن یکتا برای فاکتورهای قدیمی که توکن ندارند */
    public function ensureToken(): string
    {
        if (!$this->public_token) {
            $this->public_token = static::newToken();
            $this->saveQuietly();
        }
        return $this->public_token;
    }

    /** بازمحاسبه جمع‌ها از ردیف‌ها (رقم‌به‌رقم) */
    public function recalcTotals(): void
    {
        $this->total_sum            = (float) $this->items()->sum('prdis');
        $this->total_discount       = (float) $this->items()->sum('dis');
        $this->total_after_discount = (float) $this->items()->sum('adis');
        $this->total_vat            = (float) $this->items()->sum('vam');
        $this->grand_total          = round($this->total_after_discount + $this->total_vat + (float) $this->shipping_cost, 2);
        $this->save();
    }

    /** مانده قابل پرداخت */
    public function balanceDue(): float
    {
        return max(0, (float) $this->grand_total - (float) $this->prepaid);
    }
}
