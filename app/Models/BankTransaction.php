<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** گردش بانکی (یک ردیف صورتحساب) — قابل طبقه‌بندی، اتصال به طرف و صدور سند حسابداری */
class BankTransaction extends Model
{
    protected $guarded = [];

    public const LINK_TYPES = [
        'fisherman' => '🎣 صیاد',
        'driver'    => '🚛 راننده',
        'personnel' => '👤 پرسنل',
        'pettycash' => '💼 تنخواه‌دار',
        'purchase'  => '🛍 خرید کالا',
        'other'     => '📎 سایر',
    ];

    public function statement() { return $this->belongsTo(BankStatement::class, 'statement_id'); }
    public function topic() { return $this->belongsTo(BankTxnTopic::class, 'topic_id'); }
    public function glEntry() { return $this->belongsTo(GlEntry::class, 'gl_entry_id'); }
    /** (v5.31) هزینه سرجمع تنخواه که این گردش عضو آن است */
    public function expense() { return $this->belongsTo(PettyCashExpense::class, 'expense_id'); }
    /** (v5.39) مخاطب دفترچه تنخواه (واریزکننده به حساب من / دریافت‌کننده از من) */
    public function contact() { return $this->belongsTo(PettyCashContact::class, 'contact_id'); }

    /** (v5.39) برچسب دسته‌بندی دلیل واریز (حقوق/تنخواه/مساعده/قرض/...) */
    public function depositCategoryLabel(): ?string
    {
        return $this->deposit_category ? \App\Services\ZohalService::depositCategoryLabel($this->deposit_category) : null;
    }

    /** (v5.31) برچسب نوع تراکنش (پوز/اینترنتی/کارت‌به‌کارت/...) */
    public function kindLabel(): string
    {
        return \App\Services\BankTxnClassifier::label($this->txn_kind);
    }

    /** طرف متصل (صیاد/راننده/پرسنل/تنخواه‌دار) */
    public function linked()
    {
        return match ($this->link_type) {
            'fisherman' => Fisherman::find($this->link_id),
            'driver'    => Driver::find($this->link_id),
            'personnel' => Personnel::find($this->link_id),
            'pettycash' => PettyCashFund::find($this->link_id),
            default     => null,
        };
    }

    public function linkedName(): ?string
    {
        $l = $this->linked();
        return $l?->full_name ?? $l?->name ?? $l?->title ?? null;
    }

    public function linkTypeLabel(): ?string
    {
        return self::LINK_TYPES[$this->link_type] ?? $this->link_type;
    }

    public function statusLabel(): string
    {
        return ['pending' => 'بررسی‌نشده', 'linked' => 'متصل ✓', 'excluded' => 'غیرمرتبط'][$this->status] ?? $this->status;
    }
}
