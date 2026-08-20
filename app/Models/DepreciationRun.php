<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** اجرای استهلاک ماهانه — با سند حسابداری خودکار */
class DepreciationRun extends Model {
    protected $guarded = [];
    public function glEntry() { return $this->belongsTo(GlEntry::class); }
}
