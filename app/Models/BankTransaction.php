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
