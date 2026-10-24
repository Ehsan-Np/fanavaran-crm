<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;

/**
 * 🖥 (v5.57) ردیابی نشست‌های فعال — آینه سبک نشست‌های file در جدول user_sessions
 *
 * هر درخواستِ لاگین‌شده، ردیف نشست جاری را upsert می‌کند تا صفحه «نشست‌های فعال»
 * بداند چه کسی، از چه IP و مرورگری، آخرین بار کی فعال بوده — و مدیر/خود کاربر
 * بتواند هر دستگاه را «تکی» قطع کند (حذف فایل نشست سرور).
 *
 * ملاحظات کارایی (هاست اشتراکی):
 *  ▸ ضد نویز دیتابیس: هر نشست حداکثر هر ۶۰ ثانیه یک UPDATE (مهر us_ts در خود session).
 *  ▸ هرس خودکار: ردیف‌های بی‌فعالیت بیش از ۲ روز، هنگام همان نوشتن دوره‌ای پاک می‌شوند.
 *  ▸ شکست جدول (پیش از مایگریشن) هرگز جریان اصلی را نمی‌شکند.
 */
class TrackActiveSession
{
    /** حداقل فاصله دو نوشتن برای یک نشست (ثانیه) */
    private const WRITE_INTERVAL = 60;

    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && $request->hasSession()) {
            try {
                $sess = $request->session();
                $now = now()->getTimestamp();
                $sid = $sess->getId();
                /* اگر شناسه نشست عوض شد (regenerate پس از لاگین) مهر قبلی بی‌اعتبار است */
                if ((int) $sess->get('us_ts', 0) + self::WRITE_INTERVAL < $now || $sess->get('us_sid') !== $sid) {
                    UserSession::updateOrCreate(['sid' => $sid], [
                        'user_id' => auth()->id(),
                        'ip' => (string) $request->ip(),
                        'agent' => mb_substr((string) $request->userAgent(), 0, 255),
                        'last_seen' => now(),
                        'login_at' => UserSession::where('sid', $sid)->value('login_at') ?? now(),
                    ]);
                    $sess->put('us_ts', $now);
                    $sess->put('us_sid', $sid);
                    /* هرس: نشست‌هایی که ۲ روز فعالیتی نداشته‌اند (فایل‌شان هم توسط GC لاراول پاک می‌شود) */
                    UserSession::where('last_seen', '<', now()->subDays(2))->delete();
                }
            } catch (\Throwable) {
                // پیش از نصب/مایگریشن — ردیابی نشست نباید صفحه را بشکند
            }
        }

        return $next($request);
    }
}
