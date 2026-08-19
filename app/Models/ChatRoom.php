<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ChatRoom extends Model {
    use \App\Models\Concerns\OnDataStore;
    public const DATASTORE_SCOPE = 'chat';

    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];
    public function members() { return $this->hasMany(ChatRoomMember::class, 'room_id'); }
    public function messages() { return $this->hasMany(ChatMessage::class, 'room_id'); }
    public function creator() { return $this->belongsTo(Personnel::class, 'created_by'); }

    /** نام نمایشی اتاق برای یک عضو (در چت خصوصی: نام طرف مقابل) */
    public function displayName(?int $viewerPersonnelId = null): string {
        if ($this->type === 'group') return $this->name ?? 'گروه';
        $other = $this->members->firstWhere('personnel_id', '!=', $viewerPersonnelId);
        return $other?->personnel?->full_name ?? 'گفتگوی خصوصی';
    }

    /** یافتن یا ساخت چت خصوصی بین دو نفر */
    public static function privateBetween(int $a, int $b): self {
        $room = static::where('type', 'private')
            ->whereHas('members', fn($q) => $q->where('personnel_id', $a))
            ->whereHas('members', fn($q) => $q->where('personnel_id', $b))
            ->first();
        if ($room) return $room;
        $room = static::create(['type' => 'private', 'created_by' => $a]);
        $room->members()->create(['personnel_id' => $a, 'role' => 'member']);
        $room->members()->create(['personnel_id' => $b, 'role' => 'member']);
        return $room;
    }
}
