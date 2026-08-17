<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class JobTitle extends Model {
    protected $guarded = [];
    public function parent() { return $this->belongsTo(JobTitle::class, 'parent_id'); }
    public function children() { return $this->hasMany(JobTitle::class, 'parent_id'); }
    public function department() { return $this->belongsTo(Department::class); }
    public function personnel() { return $this->hasMany(Personnel::class); }
}
