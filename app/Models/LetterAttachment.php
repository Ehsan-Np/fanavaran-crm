<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * پیوست‌های چندگانه نامه — هم نامه داخلی (internal) هم نامه رسمی (official)
 */
class LetterAttachment extends Model
{
    protected $guarded = [];

    /** ذخیره چند فایل آپلودشده برای یک نامه */
    public static function storeMany(string $type, int $letterId, array $files): void
    {
        foreach ($files as $file) {
            if (!$file) continue;
            static::create([
                'letter_type'   => $type,
                'letter_id'     => $letterId,
                'path'          => $file->store('correspondence', 'public'),
                'original_name' => $file->getClientOriginalName(),
                'size_kb'       => (int) round($file->getSize() / 1024),
            ]);
        }
    }

    /** پیوست‌های یک نامه */
    public static function of(string $type, int $letterId)
    {
        return static::where('letter_type', $type)->where('letter_id', $letterId)->orderBy('id')->get();
    }
}
