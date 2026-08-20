<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class LeadActivity extends Model {
    protected $guarded = [];
    public const KINDS = ['call' => '📞 تماس', 'meeting' => '🤝 جلسه', 'message' => '💬 پیام', 'note' => '📝 یادداشت'];
    public function lead() { return $this->belongsTo(Lead::class); }
    public function author() { return $this->belongsTo(Personnel::class, 'by_personnel'); }
    public function kindLabel(): string { return self::KINDS[$this->kind] ?? $this->kind; }
}
