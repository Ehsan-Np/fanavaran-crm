<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * وضعیت عضویت ربات‌های اطلاع‌رسانی برای همه انواع مخاطبین
 */
class BotStatus extends Model
{
    protected $guarded = [];
    protected $casts = [
        'invited_at' => 'datetime',
        'activated_at' => 'datetime',
        'stopped_at' => 'datetime',
        'stop_notified_at' => 'datetime',
    ];

    public const CHANNELS = ['bale' => 'بله', 'telegram' => 'تلگرام', 'rubika' => 'روبیکا'];

    public const SUBJECT_TYPES = [
        'personnel' => 'پرسنل',
        'fisherman' => 'صیاد',
        'driver' => 'راننده',
        'partner_company' => 'شرکت همکار',
        'expo_visitor' => 'مراجع نمایشگاه',
        'customer' => 'مشتری',
        'supplier' => 'تامین‌کننده',
    ];

    public const STATUSES = ['invited' => 'دعوت‌شده', 'active' => 'فعال', 'stopped' => 'متوقف‌شده'];

    /** مدل مربوط به subject */
    public function subject()
    {
        $map = [
            'personnel' => Personnel::class,
            'fisherman' => Fisherman::class,
            'driver' => Driver::class,
            'partner_company' => PartnerCompany::class,
            'expo_visitor' => ExpoVisitor::class,
            'customer' => Customer::class,
            'supplier' => Supplier::class,
        ];
        $cls = $map[$this->subject_type] ?? null;
        return $cls ? $cls::find($this->subject_id) : null;
    }

    /** نام و تلفن subject برای نمایش/پیامک */
    public function subjectInfo(): array
    {
        $s = $this->subject();
        if (!$s) return ['name' => '(حذف‌شده)', 'phone' => null];
        $name = $s->full_name ?? $s->name ?? '—';
        $phone = $s->phone ?? $s->mobile ?? null;
        return ['name' => $name, 'phone' => $phone];
    }

    public function getChannelLabelAttribute(): string
    {
        return self::CHANNELS[$this->channel] ?? $this->channel;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getSubjectTypeLabelAttribute(): string
    {
        return self::SUBJECT_TYPES[$this->subject_type] ?? $this->subject_type;
    }
}
