<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** وضعیت گفتگوی مرحله‌ای ربات تنخواه (state machine) */
class BotSession extends Model {
    protected $guarded = [];
    protected $casts = ['data' => 'array'];
}
