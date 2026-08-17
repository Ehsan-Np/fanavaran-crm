<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PersonnelDependent extends Model {
    protected $guarded = [];
    protected $casts = [
        'birth_date' => 'date',
        'is_student' => 'boolean',
        'is_disabled' => 'boolean',
        'last_reminder_at' => 'datetime',
    ];
    public function personnel() { return $this->belongsTo(Personnel::class); }

    /** سن به سال تمام (بر اساس امروز) — null اگر تولد ثبت نشده */
    public function getAgeYearsAttribute(): ?int {
        return $this->birth_date ? (int) $this->birth_date->diffInYears(now()) : null;
    }
}
