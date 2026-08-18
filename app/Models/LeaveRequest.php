<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model {
    protected $guarded = [];
    protected $casts = ['from_date' => 'date', 'to_date' => 'date', 'reviewed_at' => 'datetime'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    /** گردش تایید این درخواست (برای چاپ فرم و نمایش تاریخچه) */
    public function approvals() { return $this->hasMany(RequestApproval::class, 'approvable_id')->where('approvable_type', 'leave_request')->orderBy('step_order'); }

    /** انواع مرخصی قانونی + مبنای قانونی هر یک */
    public const TYPES = [
        'daily' => 'استحقاقی روزانه',
        'hourly' => 'استحقاقی ساعتی',
        'sick' => 'استعلاجی (ماده ۷۴ — غرامت با تامین اجتماعی)',
        'marriage' => 'ازدواج دائم — ۳ روز با مزد (ماده ۷۳)',
        'bereavement' => 'فوت همسر/پدر/مادر/فرزند — ۳ روز با مزد (ماده ۷۳)',
        'maternity' => 'زایمان (تامین اجتماعی)',
        'paternity' => 'تولد فرزند — پدر (ق. حمایت از خانواده و جوانی جمعیت)',
        'unpaid' => 'بدون حقوق (ماده ۷۲ — با توافق کتبی)',
    ];

    public static function typeLabel(?string $t): string {
        return self::TYPES[$t] ?? (string) $t;
    }
}
