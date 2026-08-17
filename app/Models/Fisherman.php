<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Fisherman extends Model {
    protected $table = 'fishermen';
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function records() { return $this->hasMany(WeighbridgeRecord::class); }
}
