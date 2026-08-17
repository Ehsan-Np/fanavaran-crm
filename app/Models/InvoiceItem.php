<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ردیف فاکتور فروش */
class InvoiceItem extends Model
{
    protected $guarded = [];

    public function invoice() { return $this->belongsTo(Invoice::class); }

    public function unitLabel(): string
    {
        return MoadianInvoiceItem::UNITS[$this->mu] ?? $this->mu;
    }

    /** محاسبه رقم‌به‌رقم ردیف */
    public function computeAmounts(): void
    {
        $this->prdis = round((float) $this->qty * (float) $this->fee, 2);
        $this->dis   = min((float) $this->dis, (float) $this->prdis);
        $this->adis  = round($this->prdis - $this->dis, 2);
        $this->vam   = round($this->adis * (float) $this->vra / 100, 2);
        $this->total = round($this->adis + $this->vam, 2);
    }
}
