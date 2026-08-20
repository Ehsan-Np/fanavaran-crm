<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WarehouseItem extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function category() { return $this->belongsTo(WarehouseCategory::class, 'category_id'); }
    public function transactions() { return $this->hasMany(StockTransaction::class, 'item_id')->orderByDesc('date'); }
    /* (v5.22) دستگاه‌هایی که این قلم برایشان استفاده می‌شود (قطعه مشترک = بیش از یک لینک) */
    public function machineLinks() { return $this->hasMany(MachineItemLink::class); }

    public function recalcStock(): void {
        $in = $this->transactions()->where('type', 'in')->sum('quantity');
        $out = $this->transactions()->where('type', 'out')->sum('quantity');
        $adjust = $this->transactions()->where('type', 'adjust')->sum('quantity');
        $this->update(['stock' => $in - $out + $adjust]);
    }
}
