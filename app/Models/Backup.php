<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Backup extends Model {
    protected $guarded = [];
    protected $casts = ['contents' => 'array', 'sent_channels' => 'array',
        'sent_at' => 'datetime', 'downloaded_at' => 'datetime', 'deleted_at_ts' => 'datetime'];

    public static function newToken(): string { return Str::random(48); }

    public static function triggerLabel(?string $t): string {
        return ['manual'=>'دستی','daily'=>'روزانه','weekly'=>'هفتگی',
                'monthly'=>'ماهانه','yearly'=>'سالیانه'][$t] ?? ($t ?? '-');
    }
    public static function statusLabel(?string $s): string {
        return ['pending'=>'در صف','building'=>'در حال ساخت','completed'=>'آماده',
                'sent'=>'ارسال شده به ربات‌ها','downloaded'=>'دانلود شده',
                'deleted'=>'حذف شده','failed'=>'ناموفق'][$s] ?? ($s ?? '-');
    }
    public function humanSize(): string {
        $b = (float)$this->size_bytes;
        if ($b >= 1048576) return round($b/1048576, 1) . ' MB';
        if ($b >= 1024) return round($b/1024, 1) . ' KB';
        return $b . ' B';
    }
}
