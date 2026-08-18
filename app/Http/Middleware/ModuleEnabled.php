<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SettingsController;
use Closure;
use Illuminate\Http\Request;

/**
 * کنترل روشن/خاموش ماژول‌ها از «تنظیمات ← پیشرفته» (v5.7)
 * استفاده: ->middleware('module:chat')
 * مدیر سامانه (*) همیشه دسترسی دارد تا بتواند ماژول را دوباره روشن کند.
 */
class ModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module)
    {
        if (SettingsController::adv('module_' . $module) !== '1'
            && !$request->user()?->hasPermission('*')) {
            abort(403, 'این ماژول توسط مدیر سامانه غیرفعال شده است.');
        }
        return $next($request);
    }
}
