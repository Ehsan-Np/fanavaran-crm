<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PayrollSetting extends Model {
    protected $guarded = [];
    protected $casts = ['tax_brackets' => 'array', 'welfare_tax_exempt' => 'boolean'];
    public static function forYear(int $year): ?self { return static::where('year', $year)->first(); }
}
