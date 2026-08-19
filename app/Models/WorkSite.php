<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WorkSite extends Model {
    use \App\Models\Concerns\OnMainStore;

    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function checkins() { return $this->hasMany(GpsCheckin::class); }
}
