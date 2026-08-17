<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class BotRegistration extends Model {
    protected $guarded = [];
    protected $casts = ['invited_at' => 'datetime', 'registered_at' => 'datetime'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
