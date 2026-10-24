<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 🗂 مدرک پرونده پرسنلی (v5.49) — آرشیو دیجیتال مدارک هر پرسنل
 * فایل‌ها خارج از دیسک عمومی نگهداری می‌شوند (storage/app/personnel-docs)
 * و دانلود فقط از مسیر کنترل‌شده با مجوز personnel.view ممکن است.
 */
class PersonnelDocument extends Model
{
    protected $guarded = [];

    public const DOC_TYPES = [
        'شناسنامه', 'کارت ملی', 'مدرک تحصیلی', 'گواهینامه', 'کارت پایان خدمت',
        'عکس پرسنلی', 'قرارداد', 'گواهی سلامت', 'سوءپیشینه', 'سایر',
    ];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        $b = (int) $this->size_bytes;
        if ($b >= 1048576) return round($b / 1048576, 1) . ' MB';
        if ($b >= 1024) return round($b / 1024) . ' KB';
        return $b . ' B';
    }
}
