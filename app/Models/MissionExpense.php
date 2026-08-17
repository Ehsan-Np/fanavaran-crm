<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MissionExpense extends Model {
    protected $guarded = [];
    protected $casts = ['date'=>'date'];
    public function mission() { return $this->belongsTo(Mission::class); }
    public function reviewer() { return $this->belongsTo(Personnel::class, 'reviewed_by'); }
}
