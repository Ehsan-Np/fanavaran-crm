<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** آیتم چک‌لیست زیرکار یک تسک */
class TaskChecklistItem extends Model {
    protected $guarded = [];
    protected $casts = ['is_done' => 'boolean'];
    public function task() { return $this->belongsTo(Task::class); }
}
