<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** سند حسابداری (دفتر روزنامه) */
class GlEntry extends Model {
    protected $guarded = [];
    public function lines() { return $this->hasMany(GlLine::class, 'entry_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function totalDebit(): int { return (int) $this->lines->sum('debit'); }
}
