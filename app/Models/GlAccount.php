<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** حساب دفتر کل (کدینگ حسابداری) */
class GlAccount extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public function lines() { return $this->hasMany(GlLine::class, 'account_id'); }
    public function typeLabel(): string { return \App\Services\GlService::TYPES[$this->type] ?? $this->type; }
}
