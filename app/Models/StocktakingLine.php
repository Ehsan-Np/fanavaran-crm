<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** ردیف انبارگردانی: موجودی سیستمی + شمارش فیزیکی */
class StocktakingLine extends Model {
    protected $guarded = [];
    public function stocktaking() { return $this->belongsTo(Stocktaking::class); }
    public function item() { return $this->belongsTo(WarehouseItem::class, 'item_id'); }
    public function diff(): float { return $this->counted_qty === null ? 0 : (float)$this->counted_qty - (float)$this->system_qty; }
}
