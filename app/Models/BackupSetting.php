<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class BackupSetting extends Model {
    protected $guarded = [];
    protected $casts = ['auto_enabled'=>'boolean','daily_enabled'=>'boolean','weekly_enabled'=>'boolean',
        'monthly_enabled'=>'boolean','yearly_enabled'=>'boolean','channels'=>'array',
        'delete_after_download'=>'boolean'];
    public static function get(): self {
        return static::first() ?? static::create(['channels' => ['telegram']]);
    }
}
