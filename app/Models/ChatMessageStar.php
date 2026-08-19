<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * پین/ستاره پیام چت —
 * star: نشان شخصی هر کاربر | pin: سنجاق گروهی (نمایش بالای گفتگو برای همه)
 * توجه: عمداً روی دیتابیس اصلی است (بدون FK به پیام‌ها) تا با «دیتابیس جانبی چت» هم سازگار بماند.
 */
class ChatMessageStar extends Model
{
    protected $guarded = [];

    /** شناسه پیام‌های ستاره‌دار من در یک مجموعه پیام */
    public static function myStars(int $personnelId, $messageIds)
    {
        return static::where('personnel_id', $personnelId)->where('kind', 'star')
            ->whereIn('message_id', $messageIds)->pluck('message_id');
    }

    /** شناسه پیام‌های سنجاق‌شده گروه در یک مجموعه پیام */
    public static function pinnedIn($messageIds)
    {
        return static::where('kind', 'pin')->whereIn('message_id', $messageIds)->pluck('message_id')->unique();
    }
}
