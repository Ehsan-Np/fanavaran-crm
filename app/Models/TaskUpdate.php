<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class TaskUpdate extends Model {
    protected $guarded = [];
    public function task() { return $this->belongsTo(Task::class); }
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
