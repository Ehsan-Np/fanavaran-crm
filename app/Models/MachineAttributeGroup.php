<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MachineAttributeGroup extends Model {
    protected $guarded = [];
    public function machine() { return $this->belongsTo(Machine::class); }
    public function attributes_() { return $this->hasMany(MachineAttribute::class, 'group_id')->orderBy('sort'); }
}
