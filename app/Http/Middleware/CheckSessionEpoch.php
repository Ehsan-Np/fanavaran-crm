<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 🔐 «خروج از همه دستگاه‌ها» — اگر epoch نشست با epoch کاربر نخواند،
 * نشست قدیمی است (کاربر از دستگاه دیگری همه را خارج کرده) → logout.
 */
class CheckSessionEpoch
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $userEpoch = (int) (Auth::user()->session_epoch ?? 1);
            $sessEpoch = (int) session('session_epoch', $userEpoch); // نشست‌های قدیمی‌تر از این قابلیت: معتبر فرض و همگام می‌شوند
            if (!session()->has('session_epoch')) {
                session(['session_epoch' => $userEpoch]);
            } elseif ($sessEpoch !== $userEpoch) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors(['mobile' => 'نشست شما توسط «خروج از همه دستگاه‌ها» بسته شد — دوباره وارد شوید.']);
            }
        }
        return $next($request);
    }
}
