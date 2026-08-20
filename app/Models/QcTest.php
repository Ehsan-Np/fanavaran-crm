<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * آزمایش کنترل کیفیت بچ — پروتئین/رطوبت/چربی/TVN/نمک/FFA
 * درجه‌بندی خودکار: A (پروتئین ≥۶۵ و TVN ≤۱۰۰) | B (پروتئین ≥۶۰) | C (بقیه)
 */
class QcTest extends Model {
    protected $guarded = [];
    public function batch() { return $this->belongsTo(ProductionBatch::class, 'batch_id'); }
    public function tester() { return $this->belongsTo(Personnel::class, 'tested_by'); }

    /** درجه خودکار بر اساس استاندارد رایج پودر ماهی */
    public static function autoGrade(?float $protein, ?float $tvn): ?string
    {
        if ($protein === null) return null;
        if ($protein >= 65 && ($tvn === null || $tvn <= 100)) return 'A';
        if ($protein >= 60 && ($tvn === null || $tvn <= 120)) return 'B';
        return 'C';
    }
}
