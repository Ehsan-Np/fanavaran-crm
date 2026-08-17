<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Letterhead extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function letters() { return $this->hasMany(Letter::class); }

    /** ابعاد کاغذ به میلی‌متر */
    public function paperDims(): array {
        return $this->paper_size === 'A5' ? ['w' => 148, 'h' => 210] : ['w' => 210, 'h' => 297];
    }
}
