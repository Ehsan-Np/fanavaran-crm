<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/**
 * سرویس دوره‌ای برنامه‌ریزی‌شده دستگاه (PM — Preventive Maintenance)
 * مثال: تعویض روغن هر ۹۰ روز، سرویس فیلتر هر ۳۰ روز
 */
class MachineService extends Model
{
    protected $guarded = [];
    protected $casts = ['last_done' => 'date', 'next_due' => 'date', 'active' => 'boolean'];

    public function machine() { return $this->belongsTo(Machine::class); }
    /** (v5.22) نفر فنی مسئول اطلاع‌رسانی خودکار */
    public function notifyPersonnel() { return $this->belongsTo(Personnel::class, 'notify_personnel_id'); }

    /** همگام‌سازی تاریخ‌ها از ورودی شمسی؛ اگر خالی بود مبنا = امروز */
    public function syncDates(?string $lastDoneJdate): void
    {
        $last = self::jToC($lastDoneJdate) ?? now();
        $this->last_done = $last->toDateString();
        $this->last_done_jdate = Jalalian::fromCarbon($last)->format('Y/m/d');
        $next = $last->copy()->addDays((int) $this->interval_days);
        $this->next_due = $next->toDateString();
        $this->next_due_jdate = Jalalian::fromCarbon($next)->format('Y/m/d');
    }

    /** ثبت انجام سرویس: امروز انجام شد، سررسید بعدی محاسبه می‌شود */
    public function markDone(): void
    {
        $this->syncDates(Jalalian::now()->format('Y/m/d'));
        $this->save();
    }

    /** چند روز تا سررسید؟ (منفی = گذشته) */
    public function daysToDue(): ?int
    {
        return $this->next_due ? (int) now()->startOfDay()->diffInDays($this->next_due, false) : null;
    }

    /** سرویس‌های سررسیدشده یا نزدیک (برای هشدار داشبورد/فهرست دستگاه‌ها) */
    public static function dueSoon(int $withinDays = 7)
    {
        return static::with('machine')->where('active', true)
            ->whereNotNull('next_due')
            ->where('next_due', '<=', now()->addDays($withinDays)->toDateString())
            ->orderBy('next_due')->get();
    }

    private static function jToC(?string $j)
    {
        if (!$j) return null;
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }
}
