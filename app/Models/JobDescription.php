<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 📋 سند شرح وظایف — برای هر مسئولیت/سِمت کارخانه
 * نسخه‌بندی: هر بروزرسانی، version+1 و snapshot کامل در revisions ثبت می‌شود.
 */
class JobDescription extends Model
{
    protected $guarded = [];

    public function items() { return $this->hasMany(JobDescriptionItem::class)->orderBy('sort')->orderBy('id'); }
    public function assignments() { return $this->hasMany(JobDescriptionAssignment::class); }
    public function revisions() { return $this->hasMany(JobDescriptionRevision::class)->orderByDesc('version'); }
    public function creator() { return $this->belongsTo(Personnel::class, 'created_by'); }

    /** snapshot کامل سند برای ثبت در تاریخچه نسخه */
    public function snapshot(): string
    {
        return json_encode([
            'title'   => $this->title,
            'summary' => $this->summary,
            'items'   => $this->items->map(fn ($i) => ['body' => $i->body, 'category' => $i->category])->all(),
        ], JSON_UNESCAPED_UNICODE);
    }

    /** تعداد افرادی که آخرین نسخه به آن‌ها ابلاغ نشده */
    public function pendingNotifyCount(): int
    {
        return $this->assignments()->where('notified_version', '<', $this->version)->count();
    }

    /** تعداد افرادی که آخرین نسخه را هنوز رویت/تایید نکرده‌اند */
    public function pendingAckCount(): int
    {
        return $this->assignments()->where('acked_version', '<', $this->version)->count();
    }
}
