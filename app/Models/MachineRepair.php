<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MachineRepair extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function machine() { return $this->belongsTo(Machine::class); }
    public function technician() { return $this->belongsTo(Personnel::class, 'technician_id'); }
    public function stockTransactions() { return $this->hasMany(StockTransaction::class, 'repair_id'); }
    public static function ratingLabel(?string $r): string {
        return ['excellent'=>'عالی','good'=>'خوب','average'=>'متوسط','poor'=>'ضعیف'][$r] ?? '—';
    }
}
