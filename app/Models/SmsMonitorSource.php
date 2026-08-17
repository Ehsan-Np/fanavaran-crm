<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SmsMonitorSource extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean', 'auto_match' => 'boolean', 'auto_register' => 'boolean'];
    public function messages() { return $this->hasMany(IncomingSms::class, 'source_id'); }
    public static function newToken(): string { return Str::random(48); }
}
