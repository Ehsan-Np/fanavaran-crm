<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** (v5.22) اسناد فنی دستگاه: نقشه طراحی/ساخت، کاتالوگ، دفترچه، گواهی */
class MachineDocument extends Model {
    protected $guarded = [];
    public const KINDS = [
        'drawing' => '📐 نقشه طراحی/ساخت',
        'catalog' => '📗 کاتالوگ',
        'manual'  => '📘 دفترچه راهنما',
        'cert'    => '📜 گواهی/استاندارد',
        'other'   => '📎 سایر مدارک فنی',
    ];
    public function machine() { return $this->belongsTo(Machine::class); }
    public function kindLabel(): string { return self::KINDS[$this->kind] ?? $this->kind; }
}
