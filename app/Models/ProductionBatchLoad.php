<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** سهم یک قبض باسکول در بچ تولید */
class ProductionBatchLoad extends Model {
    protected $guarded = [];
    public function batch() { return $this->belongsTo(ProductionBatch::class, 'batch_id'); }
    public function record() { return $this->belongsTo(WeighbridgeRecord::class, 'weighbridge_record_id'); }
}
