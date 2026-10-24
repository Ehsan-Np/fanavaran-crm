<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ═══ حفاظ سراسری احراز هویت (حفاظت داده‌های پرسنلی/مالی) ═══
 *
 * همه مسیرهای سامانه به‌جز صفحات عمومیِ مشخص، نیازمند ورود هستند.
 * پیش از این، برخی گروه‌های مسیر (پرسنل، حقوق، حضورغیاب و...) فاقد middleware
 * بودند و بدون لاگین قابل دسترسی بودند — با توجه به داده‌های حساس
 * (کد ملی، حقوق، پرونده پزشکی) این حفاظ به‌صورت سراسری بسته شد.
 *
 * مسیرهای عمومی مجاز (whitelist):
 *  - ورود/خروج و OTP
 *  - صفحه امضای پیامکی /sign/{token} (خودش با توکن و OTP محافظت می‌شود)
 *  - استعلام عمومی نامه/صورتجلسه با توکن /l/{token} و /s/{token}
 *  - فرم عمومی استخدام /jobs/{id}
 *  - فایل‌های برندینگ /storage/branding
 */
class RequireLoginExceptPublic
{
    /** الگوهای مسیر عمومی (بدون نیاز به ورود) */
    private const PUBLIC_PATTERNS = [
        'login', 'login/*', 'logout',
        'register',            // 📝 (v5.48) ثبت‌نام پرسنل (با احراز شماره + کد ملی و تایید مدیر)
        'sign/*',
        'l/*', 's/*',
        'f/*',                 // نمای عمومی فاکتور با توکن (ارسال لینک به مشتری)
        'c/*',                 // اصالت‌سنجی عمومی گواهی اشتغال با QR
        'b/*',                 // نسخه آنلاین نامه بانکی واریز حقوق (بارکد اختصاصی ماه)
        't/*',                 // گفتگوی عمومی مشتری با توکن (صندوق پشتیبانی)
        'v/*',                 // اصالت‌سنجی عمومی امضای مطمئن
        'jobs/*',
        'jd/*',                // رویت عمومی شرح وظایف با لینک اختصاصی + تاییدیه
        'lot/*',               // ردیابی عمومی بچ تولید با اسکن QR کیسه (v5.21)
        'frm/*',               // نسخه آنلاین فرم‌های چاپی (مرخصی/مساعده/وام) با بارکد اختصاصی (v5.22)
        'pf/*',                // صورتحساب آنلاین صیاد/راننده با بارکد اختصاصی (v5.22)
        'tv', 'tv/*',          // داشبورد TV سالن کارخانه (مانیتور بدون لاگین)
        'login/2fa',           // گام دوم ورود دومرحله‌ای
        'api/*',               // REST API — احراز خودش با Sanctum Bearer است
        'storage/branding/*',
        // (v5.30) پوشه‌های عمومی استوریج — جایگزین symlink روی هاست‌هایی که
        // ساخت symlink بسته است (همان فایل‌هایی که قبلاً هم از public/storage عمومی بودند:
        // سربرگ و امضا در نامه‌های عمومی l/* لازم‌اند؛ عکس کالای انبار و گواهی آموزشی)
        'storage/letterheads/*', 'storage/signatures/*', 'storage/warehouse/*', 'storage/trainings/*',
        'api/sms-webhook/*',   // وبهوک پیامک بانکی (توکن‌محور)
        'api/petty-bot/*',     // وبهوک ربات تنخواه (توکن‌محور + احراز chat_id)
        'up', // health check
        'ical/*',              // 📅 تقویم iCal شیفت با توکن شخصی — تقویم گوشی کوکی/لاگین ندارد (v5.55)
    ];

    public function handle(Request $request, Closure $next)
    {
        foreach (self::PUBLIC_PATTERNS as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'ابتدا وارد سامانه شوید.'], 401);
            }
            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
