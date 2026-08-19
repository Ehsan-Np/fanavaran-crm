<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** بازه ورود/خروج داخل یک روز — پشتیبانی از چندین ورود/خروج (مرخصی ساعتی وسط شیفت) */
class AttendanceSession extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public const GAP_REASONS = ['hourly_leave' => 'مرخصی ساعتی', 'mission' => 'ماموریت ساعتی', 'break' => 'استراحت/غذا', 'other' => 'سایر'];
    public function record() { return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id'); }
    public function gapLabel(): string { return self::GAP_REASONS[$this->gap_reason] ?? ''; }
}
