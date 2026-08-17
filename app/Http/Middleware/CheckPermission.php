<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * میدل‌ور کنترل مجوز — استفاده: ->middleware('perm:letters.approve')
 */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        if (!$user || !$user->hasPermission($permission)) {
            abort(403, 'شما مجوز دسترسی به این بخش را ندارید. (نیازمند: ' . $permission . ')');
        }
        return $next($request);
    }
}
