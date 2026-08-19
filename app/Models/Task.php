<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Task extends Model {
    protected $guarded = [];
    protected $casts = ['due_date' => 'date', 'completed_at' => 'datetime'];
    public function assignee() { return $this->belongsTo(Personnel::class, 'assigned_to'); }
    public function assigner() { return $this->belongsTo(Personnel::class, 'assigned_by'); }
    public function updates() { return $this->hasMany(TaskUpdate::class)->orderByDesc('id'); }
    public function checklist() { return $this->hasMany(TaskChecklistItem::class)->orderBy('sort'); }
    public function repeatLabel(): ?string {
        return ['daily' => 'روزانه', 'weekly' => 'هفتگی', 'monthly' => 'ماهانه'][$this->repeat_interval] ?? null;
    }

    public static function statusLabel(?string $s): string {
        return ['todo'=>'در انتظار شروع','in_progress'=>'در حال انجام','waiting'=>'منتظر پاسخ/پیگیری',
                'done'=>'انجام شد','canceled'=>'لغو شد'][$s] ?? ($s ?? '-');
    }
    public static function priorityLabel(?string $p): string {
        return ['low'=>'کم','normal'=>'عادی','high'=>'مهم','urgent'=>'فوری'][$p] ?? ($p ?? '-');
    }
}
