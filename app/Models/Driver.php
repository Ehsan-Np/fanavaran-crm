<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Driver extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function records() { return $this->hasMany(WeighbridgeRecord::class); }
}
