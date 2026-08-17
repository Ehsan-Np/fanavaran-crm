<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ChatMessageRevision extends Model {
    protected $guarded = [];
    protected $casts = ['edited_at' => 'datetime'];
    public function message() { return $this->belongsTo(ChatMessage::class, 'message_id'); }
}
