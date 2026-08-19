<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ChatMessageRevision extends Model {
    use \App\Models\Concerns\OnDataStore;
    public const DATASTORE_SCOPE = 'chat';

    protected $guarded = [];
    protected $casts = ['edited_at' => 'datetime'];
    public function message() { return $this->belongsTo(ChatMessage::class, 'message_id'); }
}
