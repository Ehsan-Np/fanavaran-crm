<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 👥 (v5.39) مخاطب دفترچه حساب تنخواه — دو نوع:
 *   payer    = واریزکننده به حساب من (حقوق/شارژ تنخواه/مساعده/قرض/...)
 *   receiver = دریافت‌کننده پول از من (کارت‌به‌کارت/انتقال به دیگران)
 *   both     = هر دو
 * هر مخاطب می‌تواند چند شماره کارت/شبا/حساب داشته باشد (PettyCashContactNumber).
 */
class PettyCashContact extends Model
{
    protected $guarded = [];

    public const KINDS = [
        'payer'    => '📥 واریزکننده به حساب من',
        'receiver' => '📤 دریافت‌کننده پول از من',
        'both'     => '🔁 هر دو',
    ];

    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }
    public function numbers() { return $this->hasMany(PettyCashContactNumber::class, 'contact_id'); }
    public function txns() { return $this->hasMany(BankTransaction::class, 'contact_id'); }

    public function kindLabel(): string { return self::KINDS[$this->kind] ?? $this->kind; }
}
