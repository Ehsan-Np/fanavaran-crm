<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** مرحله فرآیند تولید یک بچ */
class ProductionStage extends Model {
    protected $guarded = [];
    public function batch() { return $this->belongsTo(ProductionBatch::class, 'batch_id'); }
    public function machine() { return $this->belongsTo(Machine::class); }
    public function operator() { return $this->belongsTo(Personnel::class, 'operator_id'); }
    public function stageLabel(): string { return ProductionBatch::STAGES[$this->stage] ?? $this->stage; }
}
