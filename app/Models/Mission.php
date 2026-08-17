<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Mission extends Model {
    protected $guarded = [];
    protected $casts = ['start_date'=>'date','end_date'=>'date','accepted_at'=>'datetime',
        'report_at'=>'datetime','closed_at'=>'datetime','accommodation_provided'=>'boolean'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function assigner() { return $this->belongsTo(Personnel::class, 'assigned_by'); }
    public function closer() { return $this->belongsTo(Personnel::class, 'closed_by'); }
    public function extensions() { return $this->hasMany(MissionExtension::class)->orderByDesc('id'); }
    public function logs() { return $this->hasMany(MissionLog::class)->orderByDesc('id'); }
    public function expenses() { return $this->hasMany(MissionExpense::class)->orderByDesc('date'); }

    public function totalExpenses(): float {
        return (float)$this->expenses()->where('review_status', '!=', 'rejected')->sum('amount');
    }
    public function durationDays(): int {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }
    public static function statusLabel(?string $s): string {
        return ['pending'=>'در انتظار پذیرش مامور','accepted'=>'پذیرفته شد','declined'=>'رد شد توسط مامور',
                'in_progress'=>'در حال انجام','report_submitted'=>'گزارش ثبت شد — در انتظار تایید',
                'completed'=>'✓ خاتمه یافت','cancelled'=>'لغو شد'][$s] ?? ($s ?? '-');
    }
    public static function categories(): array {
        return ['بنزین و سوخت','خودرو (کرایه/سرویس)','تعمیرات خودرو','اجاره خانه / اقامتگاه','هتل',
                'هزینه‌های اداری','غذا و پذیرایی','بلیط (اتوبوس/قطار/هواپیما)','عوارض و پارکینگ','حمل بار','متفرقه'];
    }
}
