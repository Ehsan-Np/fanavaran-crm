<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'check_out_next_day' => 'boolean'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    /** (v5.14) بازه‌های چندگانه ورود/خروج روز (مرخصی ساعتی وسط شیفت) */
    public function sessions() { return $this->hasMany(AttendanceSession::class, 'attendance_record_id')->orderBy('seq'); }

    public static function dayTypeLabel(?string $t): string {
        return [
            'work' => 'کارکرد', 'absence' => 'غیبت', 'daily_leave' => 'مرخصی روزانه',
            'hourly_leave' => 'مرخصی ساعتی', 'mission' => 'ماموریت', 'holiday' => 'تعطیل',
            'rest' => 'استراحت شیفت', 'sick_leave' => 'استعلاجی',
            // ماده ۷۳ ق.کار + ق. جوانی جمعیت: مرخصی ازدواج/فوت بستگان درجه۱/تولد فرزند —
            // «۳ روز با مزد» و جدا از سهمیه استحقاقی سالانه
            'paid_legal_leave' => 'مرخصی قانونی با مزد (ازدواج/فوت/تولد فرزند — م۷۳)',
            'unpaid_leave' => 'مرخصی بدون حقوق (ماده ۷۲)',
        ][$t] ?? ($t ?? '-');
    }
}
