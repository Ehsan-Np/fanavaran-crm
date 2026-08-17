<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * ═══ الزام پذیرش سیاست‌نامه حریم خصوصی با امضای پیامکی ═══
 *
 * کاربران دارای «دسترسی بالا» (admin/ceo/finance/hr/pettycash — هرکس که به
 * داده‌های شخصی/مالی دیگران دسترسی دارد) پیش از اولین استفاده از سامانه باید:
 *   ۱) متن کامل سیاست‌نامه حریم خصوصی را مشاهده کنند،
 *   ۲) با کد یکبارمصرف پیامکی (OTP) آن را امضا و تایید کنند.
 *
 * مبانی: مواد ۵۸ و ۵۹ قانون تجارت الکترونیکی ۱۳۸۲ (حمایت از داده‌پیام‌های
 * شخصی)، ماده ۷ همان قانون (اعتبار امضای الکترونیکی)، اصل ۲۵ قانون اساسی،
 * ماده ۱۷ قانون جرایم رایانه‌ای (افشای داده‌های شخصی).
 */
class RequirePrivacyAcceptance
{
    /** نقش‌هایی که «دسترسی بالا» محسوب می‌شوند */
    public const HIGH_ACCESS_PERMS = [
        'personnel.view', 'payroll.view', 'finance.view', 'pettycash.manage',
        'pettycash.own', 'users.manage', 'system.manage', 'moadian.manage', 'invoices.manage',
    ];

    /** مسیرهای مجاز حین فرایند پذیرش */
    private const ALLOWED = [
        'privacy-acceptance', 'privacy-acceptance/*', 'logout', 'login', 'login/*',
        'sign/*', 'l/*', 's/*', 'f/*', 'jobs/*', 'storage/branding/*',
        'api/sms-webhook/*', 'api/petty-bot/*', 'up',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) return $next($request);

        foreach (self::ALLOWED as $pattern) {
            if ($request->is($pattern)) return $next($request);
        }

        if ($user->privacy_accepted_at) return $next($request);
        if (!self::isHighAccess($user)) return $next($request);

        return redirect()->route('privacy.acceptance');
    }

    public static function isHighAccess($user): bool
    {
        foreach (self::HIGH_ACCESS_PERMS as $perm) {
            if ($user->hasPermission($perm)) return true;
        }
        return false;
    }
}
