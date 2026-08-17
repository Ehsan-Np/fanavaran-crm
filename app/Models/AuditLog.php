<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** تاریخچه تغییرات رکوردها — چه کسی، از کجا، چه تغییری */
class AuditLog extends Model {
    protected $guarded = [];
    protected $casts = ['changes' => 'array'];

    public function getActionLabelAttribute(): string {
        return ['created' => 'ایجاد', 'updated' => 'ویرایش', 'deleted' => 'حذف'][$this->action] ?? $this->action;
    }

    public function getJdateAttribute(): string {
        return \Morilog\Jalali\Jalalian::fromDateTime($this->created_at)->format('Y/m/d H:i');
    }
}
