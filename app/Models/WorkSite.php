<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WorkSite extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function checkins() { return $this->hasMany(GpsCheckin::class); }
}
