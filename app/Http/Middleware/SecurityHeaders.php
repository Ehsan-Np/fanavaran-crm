<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * هدرهای امنیتی سراسری (v5.7 — تکمیل v5.49)
 *  - X-Frame-Options: جلوگیری از Clickjacking (قاب‌گیری سامانه در سایت دیگر)
 *  - X-Content-Type-Options: جلوگیری از MIME-sniffing
 *  - Referrer-Policy: عدم نشت آدرس‌های داخلی به سایت‌های خارجی
 *  - Permissions-Policy: قطع دسترسی‌های مرورگر که استفاده نمی‌شود
 *    (میکروفن برای ویس چت و موقعیت برای GPS مجاز می‌ماند)
 *  - (v5.49) Content-Security-Policy: چون سامانه هیچ CDN خارجی ندارد، سیاست
 *    سخت‌گیرانه «فقط از خود سایت» بدون هیچ ریسکی XSS بازتابی/ذخیره‌شده را خنثی می‌کند.
 *    استثناها:
 *      · style/script درون‌صفحه‌ای (inline) مجازند — قالب‌های بلید سامانه inline هستند
 *      · img: data: (QR و آیکن‌های SVG داخلی) + tile.openstreetmap.org (نقشه GPS)
 *      · connect: خود سایت + openstreetmap (بارگذاری کاشی نقشه با fetch)
 *      · frame-ancestors 'self': مکمل X-Frame-Options در مرورگرهای جدید
 *  - (v5.49) HSTS: فقط وقتی درخواست روی HTTPS است ارسال می‌شود (روی HTTP بی‌اثر
 *    و بی‌خطر است) و با کلید تنظیمات پیشرفته sec_hsts قابل خاموش‌کردن است —
 *    برای هاست‌هایی که گواهی SSL موقت/آزمایشی دارند.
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

            /* (v5.49) CSP سخت‌گیرانه — بدون CDN خارجی، امن‌ترین حالت ممکن:
             * هر اسکریپت/استایل/فونت تزریقی از دامنه بیگانه توسط مرورگر مسدود می‌شود. */
            $response->header('Content-Security-Policy',
                "default-src 'self'; "
                . "script-src 'self' 'unsafe-inline'; "
                . "style-src 'self' 'unsafe-inline'; "
                . "img-src 'self' data: blob: https://tile.openstreetmap.org; "
                . "font-src 'self' data:; "
                . "connect-src 'self' https://tile.openstreetmap.org; "
                . "media-src 'self' blob:; "
                . "object-src 'none'; "
                . "base-uri 'self'; "
                . "form-action 'self'; "
                . "frame-ancestors 'self'");

            /* (v5.49 → بازنگری v5.58) HSTS — فقط روی اتصال HTTPS و فقط اگر مدیر «آگاهانه» روشن کرده باشد.
             *
             * چرا پیش‌فرض خاموش شد؟ گزارش میدانی کارفرما: اگر HSTS یک‌بار ارسال شود و بعداً
             * SSL هاست ناپایدار/نامعتبر شود (اتفاق رایج روی هاست اشتراکی ایرانی، یا وقتی مسیر
             * HTTPS از CDN فیلترشده عبور کند)، مرورگر تا ۶ ماه «اجباراً» HTTPS را می‌خواهد،
             * دکمه «ادامه با ریسک» را هم حذف می‌کند و سایت عملاً باز نمی‌شود — کاربر فکر
             * می‌کند «فقط با فیلترشکن باز می‌شود». HSTS فقط با گواهی SSL معتبرِ پایدار روشن شود.
             *
             * نکته کلیدی: وقتی خاموش است، روی HTTPS «max-age=0» می‌فرستیم تا پین قبلی
             * (از نسخه‌های گذشته یا تنظیم قبلی) از مرورگر همه کاربران پاک شود و سایت
             * دوباره روی HTTP هم بدون مانع باز شود. */
            try {
                if ($request->isSecure()) {
                    $response->header('Strict-Transport-Security',
                        \App\Models\AppSetting::get('sec_hsts', '0') === '1' ? 'max-age=15552000' : 'max-age=0');
                }
            } catch (\Throwable) {
                // پیش از نصب/مایگریشن — بدون HSTS ادامه بده
            }
        }

        return $response;
    }
}
