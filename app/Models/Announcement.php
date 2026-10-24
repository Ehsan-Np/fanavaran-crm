<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 📢 (v5.56) ابلاغیه رسمی با تایید خواندن (Read-Confirm)
 *
 * چرا؟ بخشنامه/آیین‌نامه انضباطی/دستورالعمل ایمنی فقط وقتی «ابلاغ‌شده» محسوب
 * می‌شود که کارگر از آن مطلع شده باشد (رویه هیئت‌های تشخیص اداره کار).
 * این مدل رسید دیجیتال «خواندم و مطلع شدم» هر پرسنل را با تاریخ و IP نگه می‌دارد.
 *
 * مخاطبان (audience):
 *  all        = همه پرسنل فعال
 *  department = یک واحد سازمانی (department_id)
 *  list       = فهرست انتخابی (personnel_ids به شکل ',5,8,12,' — سازگار LIKE در SQLite و MySQL)
 */
class Announcement extends Model
{
    protected $guarded = [];
    protected $casts = ['require_confirm' => 'boolean', 'active' => 'boolean'];

    public function reads() { return $this->hasMany(AnnouncementRead::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function department() { return $this->belongsTo(Department::class); }

    /** آیا این ابلاغیه خطاب به این پرسنل است؟ */
    public function targets(?Personnel $p): bool
    {
        if (!$p) return false;
        return match ($this->audience) {
            'all'        => true,
            'department' => (int) $p->department_id === (int) $this->department_id,
            'list'       => str_contains((string) $this->personnel_ids, ',' . $p->id . ','),
            default      => false,
        };
    }

    /** فهرست پرسنل فعال مخاطب این ابلاغیه — مرتب به کد پرسنلی */
    public function targetPersonnel()
    {
        $q = Personnel::where('status', 'active');
        if ($this->audience === 'department') $q->where('department_id', $this->department_id);
        if ($this->audience === 'list') {
            $ids = array_filter(array_map('intval', explode(',', (string) $this->personnel_ids)));
            $q->whereIn('id', $ids ?: [0]);
        }
        return $q->orderByRaw('CAST(code AS INTEGER) ASC')->get();
    }

    /** کوئری ابلاغیه‌های فعالِ خطاب به یک پرسنل (برای فهرست شخصی و بنر داشبورد) */
    public static function forPersonnel(Personnel $p)
    {
        return static::where('active', true)->where(function ($q) use ($p) {
            $q->where('audience', 'all')
              ->orWhere(fn ($w) => $w->where('audience', 'department')->where('department_id', $p->department_id))
              ->orWhere(fn ($w) => $w->where('audience', 'list')->where('personnel_ids', 'like', '%,' . $p->id . ',%'));
        });
    }

    /** تعداد ابلاغیه‌های نیازمند تایید که این پرسنل هنوز تایید نکرده — برای بنر سراسری */
    public static function pendingConfirmCount(?Personnel $p): int
    {
        if (!$p) return 0;
        try {
            $confirmed = AnnouncementRead::where('personnel_id', $p->id)->whereNotNull('confirmed_at')->pluck('announcement_id');
            return static::forPersonnel($p)->where('require_confirm', true)->whereNotIn('id', $confirmed)->count();
        } catch (\Throwable) {
            return 0; // پیش از مایگریشن/نصب — بنر هرگز صفحه را نمی‌شکند
        }
    }
}
