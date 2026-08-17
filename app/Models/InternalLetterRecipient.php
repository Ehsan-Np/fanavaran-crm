<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** گیرنده / رونوشت / ارجاع نامه داخلی */
class InternalLetterRecipient extends Model
{
    protected $guarded = [];
    protected $casts = ['read_at' => 'datetime', 'archived_at' => 'datetime'];

    public function letter()    { return $this->belongsTo(InternalLetter::class, 'letter_id'); }
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function referrer()  { return $this->belongsTo(Personnel::class, 'referred_by'); }

    public function kindLabel(): string
    {
        return ['to' => 'گیرنده', 'cc' => 'رونوشت', 'ref' => 'ارجاع'][$this->kind] ?? $this->kind;
    }
}
