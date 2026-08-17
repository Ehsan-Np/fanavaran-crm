<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * ثبت لاگ «خروج داده» — هر دانلود فایل (اکسل پرسنل/مالی، بک‌آپ، لیست بیمه و...)
 * با نام کاربر، IP، مسیر و نام فایل در لاگ ثبت می‌شود.
 * (پاسخ به الزام «تدابیر حفاظت داده» — ردیابی نشت احتمالی اطلاعات پرسنلی)
 */
class LogDataExports
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($response instanceof BinaryFileResponse) {
            try {
                $user = $request->user();
                Log::channel('single')->info('DATA-EXPORT', [
                    'user' => $user ? ($user->name . ' (#' . $user->id . ')') : 'guest',
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                    'file' => basename((string) $response->getFile()?->getPathname()),
                ]);
            } catch (\Throwable) {
                // لاگ نباید دانلود را بشکند
            }
        }

        return $response;
    }
}
