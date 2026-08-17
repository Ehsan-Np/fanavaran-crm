<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MachineAttribute extends Model {
    protected $guarded = [];
    public function group() { return $this->belongsTo(MachineAttributeGroup::class, 'group_id'); }
}
