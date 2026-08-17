<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Department extends Model {
    protected $guarded = [];
    public function personnel() { return $this->hasMany(Personnel::class); }
    public function jobTitles() { return $this->hasMany(JobTitle::class); }
}
