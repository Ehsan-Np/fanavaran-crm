<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Signature extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
