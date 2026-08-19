<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** آرتیکل سند حسابداری */
class GlLine extends Model {
    public $timestamps = false;
    protected $guarded = [];
    public function entry() { return $this->belongsTo(GlEntry::class, 'entry_id'); }
    public function account() { return $this->belongsTo(GlAccount::class, 'account_id'); }
}
