<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WarehouseCategory extends Model {
    protected $guarded = [];
    public function items() { return $this->hasMany(WarehouseItem::class, 'category_id'); }
}
