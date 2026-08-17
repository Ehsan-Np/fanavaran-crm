<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ویرایش دستی شیفت یک روز خاص — بر برنامه چرخشی اولویت دارد */
class ShiftOverride extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'crosses_midnight' => 'boolean'];

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }
}
