<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** 🎯 سرنخ فروش — قیف: جدید → تماس → مذاکره → پیش‌فاکتور → برد/باخت */
class Lead extends Model
{
    protected $guarded = [];
    public const STATUSES = ['new' => 'جدید', 'contacted' => 'تماس گرفته‌شده', 'negotiation' => 'در مذاکره', 'proforma' => 'پیش‌فاکتور', 'won' => 'برد 🎉', 'lost' => 'باخت'];

    public function activities() { return $this->hasMany(LeadActivity::class)->orderByDesc('id'); }
    public function assignee() { return $this->belongsTo(Personnel::class, 'assigned_to'); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function proformas() { return $this->hasMany(Proforma::class); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }

    /** سرنخ‌های سررسید پیگیری (امروز یا گذشته) */
    public static function dueFollowups()
    {
        $today = \Morilog\Jalali\Jalalian::now()->format('Y/m/d');
        return static::whereNotIn('status', ['won', 'lost'])
            ->whereNotNull('next_followup_jdate')->where('next_followup_jdate', '<=', $today)
            ->orderBy('next_followup_jdate')->get();
    }
}
