<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PettyCashCharge extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function fund() { return $this->belongsTo(PettyCashFund::class, 'fund_id'); }
    public function chargedBy() { return $this->belongsTo(Personnel::class, 'charged_by'); }
}
