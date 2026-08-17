<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Note extends Model {
    protected $guarded = [];
    protected $casts = ['is_pinned' => 'boolean', 'is_archived' => 'boolean'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public static function colors(): array {
        return ['yellow'=>'#fff3cd','blue'=>'#d6e4f7','green'=>'#d1f0dd','pink'=>'#fde2e8','purple'=>'#e9d5ff'];
    }
}
