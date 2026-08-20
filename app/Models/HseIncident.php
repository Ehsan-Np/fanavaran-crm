<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

/** 🦺 حادثه/شبه‌حادثه HSE — گزارش م۶۵ تامین اجتماعی (مهلت ۳ روز) */
class HseIncident extends Model
{
    protected $guarded = [];
    public const KINDS = ['injury' => 'حادثه جرحی', 'near_miss' => 'شبه‌حادثه', 'property' => 'خسارت اموال', 'fire' => 'حریق'];
    public const SEVERITIES = ['minor' => 'جزئی', 'moderate' => 'متوسط', 'severe' => 'شدید', 'fatal' => 'فوتی'];

    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function reporter() { return $this->belongsTo(Personnel::class, 'reported_by'); }

    public static function nextNo(): string
    {
        $prefix = 'HSE-' . Jalalian::now()->getYear() . '-';
        $last = static::where('incident_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        return $prefix . str_pad($last ? ((int) substr($last->incident_no, strlen($prefix))) + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    public function kindLabel(): string { return self::KINDS[$this->kind] ?? $this->kind; }
    public function severityLabel(): string { return self::SEVERITIES[$this->severity] ?? $this->severity; }

    /** حوادث جرحی گزارش‌نشده به تامین اجتماعی (هشدار مهلت ۳ روزه م۶۵) */
    public static function pendingTaReport()
    {
        return static::where('kind', 'injury')->where('reported_ta', false)->where('status', 'open')->get();
    }
}
