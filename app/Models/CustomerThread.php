<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** گفتگوی مشتری — صندوق پشتیبانی با لینک عمومی توکن‌دار */
class CustomerThread extends Model {
    use \App\Models\Concerns\OnDataStore;
    public const DATASTORE_SCOPE = 'cthreads';

    protected $guarded = [];
    protected $casts = ['last_message_at' => 'datetime'];
    public function customer() { return $this->belongsTo(Customer::class); }
    public function assignee() { return $this->belongsTo(Personnel::class, 'assigned_to'); }
    public function messages() { return $this->hasMany(CustomerThreadMessage::class, 'thread_id')->orderBy('id'); }
    public function partyName(): string {
        return $this->customer->name ?? $this->guest_name ?? 'مهمان';
    }
}
