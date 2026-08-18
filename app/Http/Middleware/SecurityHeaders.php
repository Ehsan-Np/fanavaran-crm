<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * هدرهای امنیتی سراسری (v5.7)
 *  - X-Frame-Options: جلوگیری از Clickjacking (قاب‌گیری سامانه در سایت دیگر)
 *  - X-Content-Type-Options: جلوگیری از MIME-sniffing
 *  - Referrer-Policy: عدم نشت آدرس‌های داخلی به سایت‌های خارجی
 *  - Permissions-Policy: قطع دسترسی‌های مرورگر که استفاده نمی‌شود
 *    (میکروفن برای ویس چت و موقعیت برای GPS مجاز می‌ماند)
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (method_exists($response, 'header')) {
            $response->header('X-Frame-Options', 'SAMEORIGIN');
            $response->header('X-Content-Type-Options', 'nosniff');
            $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->header('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=(self), payment=()');
        }

        return $response;
    }
}
