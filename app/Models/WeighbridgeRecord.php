<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WeighbridgeRecord extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function fisherman() { return $this->belongsTo(Fisherman::class); }
    public function driver() { return $this->belongsTo(Driver::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
