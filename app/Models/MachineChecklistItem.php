<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** (v5.22) آیتم چک‌لیست هفتگی دستگاه — فرم خام چاپی برای پرسنل فنی */
class MachineChecklistItem extends Model {
    protected $guarded = [];
    public function machine() { return $this->belongsTo(Machine::class); }
}
