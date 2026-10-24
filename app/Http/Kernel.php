<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EnsureSchemaCurrent::class,      // 🩹 خود-ترمیمی اسکیما پس از آپلود نسخه جدید (v5.58)
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\EnsureInstalled::class,
            \App\Http\Middleware\SecurityHeaders::class,          // هدرهای امنیتی سراسری (v5.7)
            \App\Http\Middleware\CheckSessionEpoch::class,        // 🔐 خروج از همه دستگاه‌ها (v5.21)
            \App\Http\Middleware\RequireLoginExceptPublic::class, // حفاظ سراسری احراز هویت
            \App\Http\Middleware\EnforceIdleTimeout::class,       // ⏱ مهلت بیکاری نشست با تمدید لغزان (v5.53)
            \App\Http\Middleware\TrackActiveSession::class,       // 🖥 آینه نشست‌های فعال برای «قطع تکی دستگاه» (v5.57)
            \App\Http\Middleware\RequirePrivacyAcceptance::class, // امضای سیاست‌نامه حریم خصوصی (دسترسی بالا)
            \App\Http\Middleware\LogDataExports::class,           // لاگ خروج داده (دانلودها)
        ],

        'api' => [
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class.':api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used instead of class names to conveniently assign middleware to routes and groups.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'perm' => \App\Http\Middleware\CheckPermission::class,
        'module' => \App\Http\Middleware\ModuleEnabled::class,
        'act' => \App\Http\Middleware\CheckEditDelete::class,
    ];
}
