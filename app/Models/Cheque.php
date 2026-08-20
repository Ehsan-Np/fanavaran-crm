<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * 🧾 چک دریافتی/پرداختی — ستون معاملات در تجارت ایران
 * گردش وضعیت: نزد صندوق → واگذار به بانک → وصول | برگشتی | خرج‌شده | عودت
 */
class Cheque extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'portfolio' => 'نزد صندوق', 'deposited' => 'واگذار به بانک', 'cleared' => 'وصول شده',
        'bounced' => 'برگشتی ⚠', 'spent' => 'خرج‌شده (واگذار به غیر)', 'returned' => 'عودت به صادرکننده',
    ];
    public const PARTY_TYPES = ['customer' => 'مشتری', 'supplier' => 'تامین‌کننده', 'fisherman' => 'صیاد', 'driver' => 'راننده', 'personnel' => 'پرسنل', 'other' => 'سایر'];

    public function events() { return $this->hasMany(ChequeEvent::class)->orderBy('id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function kindLabel(): string { return $this->kind === 'received' ? 'دریافتی' : 'پرداختی'; }
    public function partyTypeLabel(): ?string { return self::PARTY_TYPES[$this->party_type] ?? $this->party_type; }

    /** روزهای مانده تا سررسید (منفی = گذشته) */
    public function daysToDue(): ?int
    {
        return $this->due_date ? (int) now()->startOfDay()->diffInDays($this->due_date, false) : null;
    }

    /** چک‌های نزدیک سررسید یا سررسیدشده (برای هشدار داشبورد) */
    public static function dueSoon(int $withinDays = 7)
    {
        return static::whereIn('status', ['portfolio', 'deposited'])
            ->whereNotNull('due_date')
            ->where('due_date', '<=', now()->addDays($withinDays)->toDateString())
            ->orderBy('due_date')->get();
    }
}
