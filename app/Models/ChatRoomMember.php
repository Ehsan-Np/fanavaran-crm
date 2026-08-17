<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ChatRoomMember extends Model {
    protected $guarded = [];
    protected $casts = ['last_read_at' => 'datetime'];
    public function room() { return $this->belongsTo(ChatRoom::class, 'room_id'); }
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
