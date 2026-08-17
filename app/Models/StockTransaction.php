<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function item() { return $this->belongsTo(WarehouseItem::class, 'item_id'); }
    public function takenBy() { return $this->belongsTo(Personnel::class, 'taken_by'); }
    public function machine() { return $this->belongsTo(Machine::class); }
    public function repair() { return $this->belongsTo(MachineRepair::class, 'repair_id'); }
    public static function typeLabel(?string $t): string {
        return ['in' => 'ورود به انبار', 'out' => 'مصرف / خروج', 'adjust' => 'اصلاح موجودی'][$t] ?? ($t ?? '-');
    }
    public static function fateLabel(?string $f): string {
        return ['returned'=>'تحویل انبار (داغی)','scrapped'=>'اسقاط شد','kept'=>'نگهداری در محل','none'=>'ندارد'][$f] ?? '—';
    }
}
