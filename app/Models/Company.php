<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** دفتر/شرکت (چنددفتری v5.13) — null = شرکت اصلی */
class Company extends Model {
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    /** شرکت فعال جلسه کاربر (null = اصلی) */
    public static function currentId(): ?int {
        $id = session('active_company_id');
        return $id ? (int) $id : null;
    }
}
