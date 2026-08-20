<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ProformaItem extends Model {
    protected $guarded = [];
    public function proforma() { return $this->belongsTo(Proforma::class); }
}
