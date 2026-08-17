<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class TodoItem extends Model {
    protected $guarded = [];
    protected $casts = ['is_done' => 'boolean'];
    public function todo() { return $this->belongsTo(Todo::class); }
}
