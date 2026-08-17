<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * مراجعه‌کننده غرفه نمایشگاه
 */
class ExpoVisitor extends Model
{
    protected $guarded = [];

    protected $casts = [
        'visit_date' => 'date',
        'bale_joined' => 'boolean',
        'telegram_joined' => 'boolean',
        'rubika_joined' => 'boolean',
        'welcome_sms_at' => 'datetime',
        'bot_welcome_at' => 'datetime',
    ];

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getVisitDateJalaliAttribute(): ?string
    {
        return $this->visit_date ? Jalalian::fromCarbon($this->visit_date)->format('Y/m/d') : null;
    }

    /** کانال‌هایی که مراجع در آن‌ها عضو ربات شده است */
    public function joinedChannels(): array
    {
        $out = [];
        foreach (['bale', 'telegram', 'rubika'] as $ch) {
            if ($this->{$ch . '_joined'}) $out[] = $ch;
        }
        return $out;
    }
}
