<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * سابقه بروزرسانی آنلاین سامانه
 */
class SystemUpdate extends Model
{
    protected $guarded = [];
    protected $casts = ['applied_at' => 'datetime'];

    public const STATUSES = [
        'downloading' => 'در حال دانلود',
        'downloaded' => 'دانلود شد — آماده اعمال',
        'applying' => 'در حال اعمال',
        'completed' => 'کامل شد',
        'failed' => 'ناموفق',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** افزودن سطر به گزارش */
    public function addLog(string $line): void
    {
        $this->log = ($this->log ? $this->log . "\n" : '') . '[' . now()->format('H:i:s') . '] ' . $line;
        $this->save();
    }

    public function filePath(): string
    {
        return storage_path('app/updates/' . $this->filename);
    }
}
