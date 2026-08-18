<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** امضای الکترونیک نامه داخلی — نام کامل + تاریخ/ساعت + هش ضدجعل */
class InternalLetterSignature extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['signed_at' => 'datetime'];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    public function letter()
    {
        return $this->belongsTo(InternalLetter::class, 'letter_id');
    }
}
