<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model {
    use \App\Models\Concerns\OnDataStore;
    public const DATASTORE_SCOPE = 'chat';

    protected $guarded = [];
    protected $casts = ['is_edited' => 'boolean', 'is_deleted' => 'boolean'];
    public function room() { return $this->belongsTo(ChatRoom::class, 'room_id'); }
    public function sender() { return $this->belongsTo(Personnel::class, 'sender_id'); }
    public function revisions() { return $this->hasMany(ChatMessageRevision::class, 'message_id')->orderBy('edited_at'); }
    public function replyTo() { return $this->belongsTo(ChatMessage::class, 'reply_to'); }

    /** ویرایش پیام با حفظ متن قبلی */
    public function editBody(string $newBody): void {
        $this->revisions()->create(['old_body' => $this->body, 'edited_at' => now()]);
        $this->update(['body' => $newBody, 'is_edited' => true]);
    }
}
