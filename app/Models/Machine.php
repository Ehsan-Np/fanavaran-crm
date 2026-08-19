<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Machine extends Model {
    protected $guarded = [];
    public function groups() { return $this->hasMany(MachineAttributeGroup::class)->orderBy('sort'); }
    public function repairs() { return $this->hasMany(MachineRepair::class)->orderByDesc('date'); }
    public function stockTransactions() { return $this->hasMany(StockTransaction::class); }
    public function services() { return $this->hasMany(MachineService::class)->orderBy('next_due'); }
    public static function statusLabel(?string $s): string {
        return ['active' => 'فعال', 'repairing' => 'در حال تعمیر', 'inactive' => 'غیرفعال'][$s] ?? ($s ?? '-');
    }
}
