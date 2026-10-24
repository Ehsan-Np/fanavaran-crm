<?php

namespace App\Http\Controllers;

use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * 🔐 امنیت حساب — ورود دومرحله‌ای TOTP + خروج از همه دستگاه‌ها (session epoch)
 */
class SecurityController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        $secret = null;
        $qr = null;
        if (!$u->totp_enabled) {
            // کلید موقت در نشست تا فعال‌سازی
            $secret = session('totp_setup_secret');
            if (!$secret) {
                $secret = TotpService::generateSecret();
                session(['totp_setup_secret' => $secret]);
            }
            $options = new \chillerlan\QRCode\QROptions(['outputBase64' => true, 'scale' => 5, 'quietzoneSize' => 1]);
            $qr = (new \chillerlan\QRCode\QRCode($options))->render(TotpService::uri($secret, $u->mobile));
        }

        /* 🖥 (v5.57) نشست‌های فعال «خود» کاربر — قطع تکی هر دستگاه */
        $mySessions = collect();
        try {
            $mySessions = \App\Models\UserSession::where('user_id', $u->id)->orderByDesc('last_seen')->limit(20)->get();
        } catch (\Throwable) {
        }

        return view('security.index', ['user' => $u, 'secret' => $secret, 'qr' => $qr,
            'mySessions' => $mySessions, 'currentSid' => session()->getId()]);
    }

    /** فعال‌سازی 2FA: تایید اولین کد از اپ Authenticator */
    public function enable(Request $r)
    {
        $r->validate(['code' => 'required|string'], [], ['code' => 'کد تایید']);
        $secret = session('totp_setup_secret');
        if (!$secret) return back()->with('err', 'کلید راه‌اندازی منقضی شد — صفحه را دوباره باز کنید.');
        if (!TotpService::verify($secret, $r->code)) {
            return back()->with('err', 'کد نادرست است — ساعت گوشی را «خودکار» کنید و دوباره امتحان کنید.');
        }
        auth()->user()->update(['totp_secret' => encrypt($secret), 'totp_enabled' => true]);
        session()->forget('totp_setup_secret');
        return back()->with('ok', '✓ ورود دومرحله‌ای فعال شد — از این پس هنگام ورود، کد اپ Authenticator خواسته می‌شود.');
    }

    /** غیرفعال‌سازی (با رمز عبور) */
    public function disable(Request $r)
    {
        $r->validate(['password' => 'required']);
        if (!Hash::check($r->password, auth()->user()->password)) {
            return back()->with('err', 'رمز عبور نادرست است.');
        }
        auth()->user()->update(['totp_secret' => null, 'totp_enabled' => false]);
        return back()->with('ok', 'ورود دومرحله‌ای غیرفعال شد.');
    }

    /** خروج از همه دستگاه‌ها: epoch++ → همه نشست‌های قدیمی نامعتبر */
    public function logoutAll(Request $r)
    {
        $u = auth()->user();
        $u->update(['session_epoch' => (int) $u->session_epoch + 1]);
        session(['session_epoch' => (int) $u->session_epoch]); // نشست جاری معتبر بماند
        return back()->with('ok', '✓ همه نشست‌های دیگر (سایر مرورگرها/دستگاه‌ها) خارج شدند.');
    }

    /* ── گام دوم ورود (فرم کد پس از رمز صحیح) ── */

    public function challenge()
    {
        abort_unless(session('2fa_user_id'), 404);
        return view('security.challenge');
    }

    public function verifyChallenge(Request $r)
    {
        $r->validate(['code' => 'required|string']);
        $userId = session('2fa_user_id');
        abort_unless($userId, 404);
        $user = \App\Models\User::findOrFail($userId);

        if (!TotpService::verify(decrypt($user->totp_secret), $r->code)) {
            return back()->with('err', 'کد نادرست است.');
        }

        session()->forget('2fa_user_id');
        auth()->login($user);
        session(['session_epoch' => (int) $user->session_epoch]);
        return redirect()->intended('/');
    }
}
