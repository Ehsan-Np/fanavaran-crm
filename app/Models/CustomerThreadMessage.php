<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** پیام گفتگوی مشتری — staff یا customer */
class CustomerThreadMessage extends Model {
    use \App\Models\Concerns\OnDataStore;
    public const DATASTORE_SCOPE = 'cthreads';

    protected $guarded = [];
    protected $casts = ['read_at' => 'datetime'];
    public function thread() { return $this->belongsTo(CustomerThread::class, 'thread_id'); }
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
