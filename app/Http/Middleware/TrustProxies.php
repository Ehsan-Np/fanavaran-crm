<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * هاست‌های اشتراکی ایرانی معمولاً پشت CDN/پروکسی (ابرآروان، کلادفلر و...)
     * هستند؛ بدون اعتماد به X-Forwarded-Proto، لاراول HTTPS را تشخیص نمی‌دهد،
     * لینک‌ها http ساخته می‌شوند و کوکی نشست/ورود دچار مشکل می‌شود.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = '*';

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
