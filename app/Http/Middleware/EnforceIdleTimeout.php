<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * ⏱ (v5.53) مهلت بیکاری نشست (Idle Timeout) با تمدید لغزان — استاندارد OWASP
 *
 * رفتار دقیق (مطابق درخواست کارفرما):
 *  ▸ هر «درخواست واقعی» کاربر (باز کردن صفحه، ثبت فرم) مهلت را از نو تمدید می‌کند.
 *  ▸ اگر کاربر به اندازه «sec_idle_minutes» هیچ اقدامی نکند (مثلاً ۶۰ دقیقه روی
 *    یک صفحه بماند)، نشست سرور «باطل» می‌شود و ورود دوباره لازم است.
 *  ▸ مقدار از «تنظیمات ← پیشرفته» توسط مدیر قابل تغییر است (۰ = غیرفعال).
 *
 * نکته حرفه‌ای — درخواست‌های «غیرفعال» (Passive):
 *  polling های پس‌زمینه (شمارنده زنگوله هر ۹۰ ثانیه، چک پیام چت هر ۴ ثانیه)
 *  اقدام کاربر نیستند؛ اگر تمدید کنند نشستِ رهاشده «هرگز» منقضی نمی‌شود و
 *  کل قابلیت بی‌اثر می‌شود. این مسیرها مهلت را تمدید نمی‌کنند ولی انقضا
 *  رویشان اعمال می‌شود (پاسخ 401 → جاوااسکریپت کاربر را به لاگین می‌برد).
 *
 * لایه مکمل: «سقف مطلق نشست» (sec_session_minutes — پیش‌فرض ۱۲ ساعت) که حتی
 * کاربرِ دائم‌فعال را هم پس از آن مدت به لاگین مجدد وا می‌دارد. ترکیب این دو
 * تایمر = الگوی توصیه‌شده OWASP Session Management.
 */
class EnforceIdleTimeout
{
    /** مسیرهای polling پس‌زمینه — تمدیدکننده نیستند (الگوی fnmatch) */
    private const PASSIVE_PATTERNS = [
        'alerts/count',        // شمارنده زنگوله (هر ۹۰ ثانیه)
        'chat/*/last-id',      // چک پیام جدید چت (هر ۴ ثانیه)
    ];

    public function handle(Request $request, Closure $next)
    {
        // فقط برای کاربر لاگین‌شده — مسیرهای عمومی/مهمان کاری به این میدل‌ور ندارند
        if (!auth()->check()) {
            return $next($request);
        }

        $idleMinutes = 60;
        try {
            $idleMinutes = (int) \App\Http\Controllers\SettingsController::adv('sec_idle_minutes');
        } catch (\Throwable) {
            // پیش از نصب/مایگریشن — پیش‌فرض امن ۶۰ دقیقه
        }
        if ($idleMinutes <= 0) {
            return $next($request); // ۰ = قابلیت خاموش (به انتخاب مدیر)
        }

        $now = now()->getTimestamp();
        $last = (int) $request->session()->get('idle_last_ts', 0);

        /* ── انقضا: آخرین فعالیت قدیمی‌تر از مهلت → خروج کامل و امن ── */
        if ($last > 0 && ($now - $last) > $idleMinutes * 60) {
            auth()->logout();
            $request->session()->invalidate();       // نابودی سرورسایدِ نشست (نه فقط کوکی)
            $request->session()->regenerateToken();  // توکن CSRF نو — ضد جعل پس از خروج

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['expired' => true, 'message' => 'نشست شما به دلیل عدم فعالیت منقضی شد.'], 401);
            }
            return redirect()->route('login')
                ->withErrors(['mobile' => "⏱ نشست شما پس از {$idleMinutes} دقیقه بی‌فعالیتی، برای امنیت به پایان رسید — دوباره وارد شوید."]);
        }

        /* ── تمدید لغزان: فقط درخواست‌های واقعی (نه polling پس‌زمینه) ── */
        $isPassive = false;
        foreach (self::PASSIVE_PATTERNS as $pattern) {
            if ($request->is($pattern)) { $isPassive = true; break; }
        }
        if (!$isPassive || $last === 0) {
            $request->session()->put('idle_last_ts', $now);
        }

        return $next($request);
    }
}
