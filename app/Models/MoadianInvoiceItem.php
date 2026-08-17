<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ردیف کالا/خدمت صورتحساب الکترونیکی */
class MoadianInvoiceItem extends Model
{
    protected $guarded = [];

    public function invoice() { return $this->belongsTo(MoadianInvoice::class, 'invoice_id'); }

    /** کدهای واحد سنجش پرکاربرد (سند واحدهای اندازه‌گیری سازمان) */
    public const UNITS = [
        '164'  => 'کیلوگرم',
        '1627' => 'عدد',
        '1628' => 'بسته',
        '1615' => 'کیسه',
        '1624' => 'کارتن',
        '1639' => 'بشکه',
        '1687' => 'فاقد بسته‌بندی',
        '165'  => 'متر',
        '169'  => 'تن',
        '1637' => 'لیتر',
        '1660' => 'ساعت',
        '1685' => 'خدمت',
    ];

    public function unitLabel(): string
    {
        return self::UNITS[$this->mu] ?? $this->mu;
    }

    /** محاسبه رقم‌به‌رقم ردیف از مقدار/فی/تخفیف/نرخ */
    public function computeAmounts(): void
    {
        $this->prdis  = round((float) $this->am * (float) $this->fee, 2);
        $this->dis    = min((float) $this->dis, (float) $this->prdis);
        $this->adis   = round($this->prdis - $this->dis, 2);
        $this->vam    = round($this->adis * (float) $this->vra / 100, 2);
        $this->tsstam = round($this->adis + $this->vam, 2);
    }
}
