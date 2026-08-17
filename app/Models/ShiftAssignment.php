<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ShiftAssignment extends Model {
    protected $guarded = [];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'anchor_date' => 'date'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function pattern() { return $this->belongsTo(ShiftPattern::class, 'shift_pattern_id'); }
}
