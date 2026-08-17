<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * اگر سامانه هنوز نصب نشده باشد (فایل قفل نصب وجود ندارد)،
 * همه درخواست‌ها به ویزارد نصب هدایت می‌شوند — مشابه وردپرس.
 */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        if (!file_exists(storage_path('installed.lock'))) {
            // زیرپوشه‌سازگار: url() مسیر پایه (مثل /crm) را لحاظ می‌کند
            return redirect(url('install.php'));
        }
        return $next($request);
    }
}
