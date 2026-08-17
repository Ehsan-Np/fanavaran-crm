<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Product extends Model {
    protected $guarded = [];
    public function records() { return $this->hasMany(WeighbridgeRecord::class); }
    public static function typeLabel(?string $t): string {
        return ['raw_fish' => 'ماهی ورودی', 'output' => 'محصول خروجی'][$t] ?? ($t ?? '-');
    }
}
