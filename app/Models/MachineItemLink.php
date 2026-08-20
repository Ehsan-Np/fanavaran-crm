<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** (v5.22) اتصال قلم انبار به دستگاه — قطعات مشترک بین چند دستگاه شفاف می‌شود */
class MachineItemLink extends Model {
    protected $guarded = [];
    public function machine() { return $this->belongsTo(Machine::class); }
    public function item() { return $this->belongsTo(WarehouseItem::class, 'warehouse_item_id'); }
}
