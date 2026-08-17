<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ApprovalFlow extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean', 'auto_refer_finance' => 'boolean'];
    public function steps() { return $this->hasMany(ApprovalFlowStep::class, 'flow_id')->orderBy('step_order'); }
    public static function for(string $type): ?self { return static::where('request_type', $type)->where('active', 1)->first(); }
    public static function typeLabel(?string $t): string {
        return ['leave' => 'درخواست مرخصی', 'advance' => 'درخواست مساعده', 'loan' => 'درخواست وام'][$t] ?? ($t ?? '-');
    }
}
