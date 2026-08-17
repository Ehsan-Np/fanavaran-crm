<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * رزومه / درخواست همکاری
 */
class JobApplication extends Model
{
    protected $guarded = [];
    protected $casts = ['answers' => 'array', 'invited_at' => 'datetime'];
    protected $attributes = ['status' => 'new', 'source' => 'panel'];

    public const STATUSES = [
        'new' => 'جدید',
        'reviewed' => 'بررسی‌شده',
        'shortlisted' => 'منتخب',
        'invited' => 'دعوت‌شده',
        'hired' => 'استخدام‌شده',
        'rejected' => 'رد شده',
    ];

    public function position()
    {
        return $this->belongsTo(JobPosition::class, 'job_position_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
