<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** امضای مطمئن (RSA-SHA256) — ماده ۱۰ ق.تجارت الکترونیکی */
class SecureSignature extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['revoked' => 'boolean', 'created_at' => 'datetime'];
    public function user() { return $this->belongsTo(User::class); }
    public function signable() { return $this->morphTo(); }
}
