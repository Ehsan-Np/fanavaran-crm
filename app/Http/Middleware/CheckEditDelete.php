<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * (v5.12) کنترل ریز «ویرایش» و «حذف» هر ماژول بر اساس نقش —
 * استفاده: ->middleware('act:invoices,edit') یا ->middleware('act:invoices,delete')
 *
 * منطق: پیش‌فرض مجاز؛ اگر نقشِ کاربر منع صریح '!module.edit' یا
 * '!module.delete' داشته باشد ← 403. مدیر از «کاربران و نقش‌ها ← نقش‌ها»
 * می‌تواند برای هر نقش، ویرایش/حذف هر بخش را جداگانه خاموش/روشن کند.
 */
class CheckEditDelete
{
    public function handle(Request $request, Closure $next, string $module, string $action)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $allowed = $action === 'delete' ? $user->canDelete($module) : $user->canEdit($module);
        abort_unless($allowed, 403,
            $action === 'delete'
                ? 'حذف در این بخش برای نقش شما غیرفعال شده است.'
                : 'ویرایش در این بخش برای نقش شما غیرفعال شده است.');

        return $next($request);
    }
}
