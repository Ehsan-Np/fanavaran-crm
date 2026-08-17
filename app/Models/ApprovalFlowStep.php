<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ApprovalFlowStep extends Model {
    protected $guarded = [];
    public function flow() { return $this->belongsTo(ApprovalFlow::class, 'flow_id'); }
    public function approver() { return $this->belongsTo(Personnel::class, 'approver_id'); }
}
