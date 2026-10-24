<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** 📢 (v5.56) رسید خواندن/تایید ابلاغیه — read_at = مشاهده، confirmed_at = تایید صریح «خواندم و مطلع شدم» */
class AnnouncementRead extends Model
{
    protected $guarded = [];
    protected $casts = ['read_at' => 'datetime', 'confirmed_at' => 'datetime'];

    public function announcement() { return $this->belongsTo(Announcement::class); }
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
