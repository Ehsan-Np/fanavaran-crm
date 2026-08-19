<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** انبارگردانی — شمارش فیزیکی و اصلاح خودکار مغایرت‌ها */
class Stocktaking extends Model {
    protected $guarded = [];
    public function lines() { return $this->hasMany(StocktakingLine::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function creator() { return $this->belongsTo(Personnel::class, 'created_by'); }
}
