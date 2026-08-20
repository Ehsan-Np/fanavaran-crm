<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** تاریخچه نسخه‌های سند شرح وظایف — متن کامل هر نسخه برای استناد */
class JobDescriptionRevision extends Model
{
    protected $guarded = [];

    public function jobDescription() { return $this->belongsTo(JobDescription::class); }
    public function changer() { return $this->belongsTo(Personnel::class, 'changed_by'); }

    public function data(): array
    {
        return json_decode((string) $this->snapshot, true) ?: [];
    }
}
