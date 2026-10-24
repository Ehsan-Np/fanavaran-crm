<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** 🔄 (v5.54) تعویض شیفت با تایید سرپرست — بدون اثر بر موتور حقوق */
class ShiftSwap extends Model
{
    protected $guarded = [];
    protected $casts = ['acted_at' => 'datetime', 'date' => 'date'];

    public function requester() { return $this->belongsTo(Personnel::class, 'requester_id'); }
    public function target() { return $this->belongsTo(Personnel::class, 'target_id'); }
    public function approver() { return $this->belongsTo(Personnel::class, 'approver_id'); }

    public function statusLabel(): string
    {
        return ['pending' => 'در انتظار تایید', 'approved' => 'تاییدشده', 'rejected' => 'ردشده'][$this->status] ?? $this->status;
    }
}
