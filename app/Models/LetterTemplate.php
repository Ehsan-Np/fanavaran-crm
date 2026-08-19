<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * قالب‌های آماده نامه (داخلی/رسمی) — درخواست مرخصی، گزارش روزانه، ...
 */
class LetterTemplate extends Model
{
    protected $guarded = [];

    /** قالب‌های فعال یک حوزه */
    public static function activeFor(string $scope)
    {
        return static::where('scope', $scope)->where('active', true)->orderBy('title')->get();
    }
}
