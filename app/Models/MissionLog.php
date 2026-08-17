<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MissionLog extends Model {
    protected $guarded = [];
    public function mission() { return $this->belongsTo(Mission::class); }
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
