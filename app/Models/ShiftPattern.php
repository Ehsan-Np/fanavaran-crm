<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ShiftPattern extends Model {
    protected $guarded = [];
    protected $casts = ['config' => 'array', 'active' => 'boolean'];
    public function assignments() { return $this->hasMany(ShiftAssignment::class); }

    public static function typeLabel(string $type): string {
        return [
            'fixed'         => 'ثابت (اداری)',
            'cycle_12_24'   => '۱۲ ساعت کار / ۲۴ ساعت استراحت',
            'cycle_48_48'   => '۴۸ ساعت کار / ۴۸ ساعت استراحت',
            'offshore_20_10'=> 'اقماری ۲۰ روز کار / ۱۰ روز مرخصی',
            'rotating_8h'   => 'گردشی ۸ ساعته (صبح/عصر/شب)',
            'custom'        => 'سفارشی',
        ][$type] ?? $type;
    }
}
