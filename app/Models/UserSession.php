<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 🖥 (v5.57) آینه سبک نشست‌های فعال کاربران
 *
 * درایور نشست سامانه file است (سازگار هاست اشتراکی)؛ فایل‌های نشست «فهرست‌پذیر»
 * نیستند (محتوایشان user_id سرراست ندارد). این جدول با میدل‌ور TrackActiveSession
 * پر می‌شود: هر نشستِ لاگین‌شده یک ردیف (sid + کاربر + IP + مرورگر + آخرین فعالیت).
 * «قطع تکی» یعنی حذف فایل نشست از سرور → آن دستگاه در اولین درخواست بعدی به لاگین می‌رود.
 */
class UserSession extends Model
{
    protected $guarded = [];
    protected $casts = ['login_at' => 'datetime', 'last_seen' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    /** برچسب خوانا از User-Agent — مرورگر + سیستم‌عامل (بدون کتابخانه خارجی) */
    public function getDeviceLabelAttribute(): string
    {
        $ua = (string) $this->agent;
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            str_contains($ua, 'curl') => 'curl',
            default => 'مرورگر ناشناخته',
        };
        $os = match (true) {
            str_contains($ua, 'Windows') => 'ویندوز',
            str_contains($ua, 'Android') => 'اندروید',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'مک',
            str_contains($ua, 'Linux') => 'لینوکس',
            default => '',
        };
        return trim($browser . ($os ? ' — ' . $os : ''));
    }
}
