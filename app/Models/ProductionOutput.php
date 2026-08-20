<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** خروجی بچ: پودر/روغن — با ورود خودکار به انبار */
class ProductionOutput extends Model {
    protected $guarded = [];
    public function batch() { return $this->belongsTo(ProductionBatch::class, 'batch_id'); }
    public function warehouseItem() { return $this->belongsTo(WarehouseItem::class); }
    public function productLabel(): string { return ProductionBatch::PRODUCTS[$this->product] ?? $this->product; }
}
