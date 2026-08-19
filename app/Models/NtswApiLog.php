<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** لاگ تماس‌های کارگزاری NTSW */
class NtswApiLog extends Model {
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['ok' => 'boolean', 'created_at' => 'datetime'];
}
