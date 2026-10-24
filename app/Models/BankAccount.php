<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * حساب‌های بانکی متعدد هر شخص — پرسنل/صیاد/راننده/مشتری/تامین‌کننده/شرکت
 * هر شخص می‌تواند چندین حساب از چندین بانک داشته باشد.
 */
class BankAccount extends Model
{
    protected $guarded = [];

    public const OWNER_TYPES = [
        'personnel' => '👤 پرسنل',
        'fisherman' => '🎣 صیاد',
        'driver'    => '🚛 راننده',
        'customer'  => '🛒 مشتری',
        'supplier'  => '📦 تامین‌کننده',
        'company'   => '🏢 شرکت',
        'pettycash' => '💼 تنخواه', // (v5.32) دفتر حساب‌های بانکی هر تنخواه
    ];

    /** بانک‌های رایج ایران — برای انتخاب سریع در فرم */
    public const BANKS = ['رفاه کارگران', 'ملی', 'ملت', 'صادرات', 'تجارت', 'سپه', 'کشاورزی', 'مسکن',
        'پارسیان', 'پاسارگاد', 'سامان', 'اقتصاد نوین', 'آینده', 'شهر', 'رسالت', 'مهر ایران', 'سینا', 'پست بانک'];

    /** 🏦 (v5.45) نرمال‌سازی نام بانک — نام‌های هم‌معنی به نام رسمی واحد تبدیل می‌شوند
     * («بانک رفاه» = «رفاه» = «رفاه کارگران» → همیشه «رفاه کارگران») */
    public const BANK_ALIASES = [
        'رفاه' => 'رفاه کارگران',
        'بانک رفاه' => 'رفاه کارگران',
        'بانک رفاه کارگران' => 'رفاه کارگران',
        'refah' => 'رفاه کارگران',
        'بانک ملی' => 'ملی', 'بانک ملی ایران' => 'ملی',
        'بانک ملت' => 'ملت', 'بانک صادرات' => 'صادرات', 'بانک صادرات ایران' => 'صادرات',
        'بانک تجارت' => 'تجارت', 'بانک سپه' => 'سپه', 'بانک کشاورزی' => 'کشاورزی',
        'بانک مسکن' => 'مسکن', 'بانک پارسیان' => 'پارسیان', 'بانک پاسارگاد' => 'پاسارگاد',
        'بانک سامان' => 'سامان', 'بانک اقتصاد نوین' => 'اقتصاد نوین', 'بانک آینده' => 'آینده',
        'بانک شهر' => 'شهر', 'بانک رسالت' => 'رسالت', 'قرض‌الحسنه رسالت' => 'رسالت',
        'بانک مهر ایران' => 'مهر ایران', 'قرض‌الحسنه مهر ایران' => 'مهر ایران', 'قرض الحسنه مهر ایران' => 'مهر ایران',
        'بانک سینا' => 'سینا', 'پست بانک ایران' => 'پست بانک',
    ];

    public static function normalizeBankName(?string $name): ?string
    {
        $n = trim((string) $name);
        if ($n === '') return $name;
        $key = str_replace(["\u{200C}", 'ي', 'ك'], [' ', 'ی', 'ک'], $n);
        $key = preg_replace('/\s+/u', ' ', $key);
        return self::BANK_ALIASES[$key] ?? self::BANK_ALIASES[mb_strtolower($key)] ?? $key;
    }

    /** مالک حساب (بر اساس owner_type) */
    public function owner()
    {
        return match ($this->owner_type) {
            'personnel' => Personnel::find($this->owner_id),
            'fisherman' => Fisherman::find($this->owner_id),
            'driver'    => Driver::find($this->owner_id),
            'customer'  => Customer::find($this->owner_id),
            'supplier'  => Supplier::find($this->owner_id),
            'company'   => Company::find($this->owner_id),
            'pettycash' => PettyCashFund::find($this->owner_id),
            default     => null,
        };
    }

    public function ownerName(): string
    {
        $o = $this->owner();
        return $o->full_name ?? $o->name ?? '—';
    }

    public function ownerTypeLabel(): string
    {
        return self::OWNER_TYPES[$this->owner_type] ?? $this->owner_type;
    }
}
