<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MissionExtension extends Model {
    protected $guarded = [];
    protected $casts = ['new_end_date'=>'date','decided_at'=>'datetime'];
    public function mission() { return $this->belongsTo(Mission::class); }
    public function decider() { return $this->belongsTo(Personnel::class, 'decided_by'); }
}
