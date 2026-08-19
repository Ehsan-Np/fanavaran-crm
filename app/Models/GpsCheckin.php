<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class GpsCheckin extends Model {
    use \App\Models\Concerns\OnDataStore;
    public const DATASTORE_SCOPE = 'gps';

    protected $guarded = [];
    protected $casts = ['date' => 'date', 'inside_fence' => 'boolean'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function site() { return $this->belongsTo(WorkSite::class, 'work_site_id'); }
}
