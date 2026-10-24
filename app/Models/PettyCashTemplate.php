<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 📋 (v5.46) الگوی هزینه تکرارشونده تنخواه — «بنزین هفتگی وانت»
 * یک کلیک ثبت هزینه با عنوان/دسته/مبلغ/مخاطب از پیش تنظیم‌شده.
 */
class PettyCashTemplate extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }
    public function contact() { return $this->belongsTo(PettyCashContact::class, 'contact_id'); }
}
