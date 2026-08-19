<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** انبار مجزا — امکان تعریف چند انبار (مرکزی، قطعات، مواد اولیه...) */
class Warehouse extends Model {
    protected $guarded = [];
    public function items() { return $this->hasMany(WarehouseItem::class); }
}
