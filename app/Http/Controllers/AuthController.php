<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * احراز هویت دوگانه: رمز عبور یا کد پیامکی OTP
 *
 * - هر کاربر می‌تواند هر دو روش یا فقط یکی را فعال داشته باشد (password_enabled / otp_enabled)
 * - رمز عبور هنگام نصب (برای مدیر)، توسط مدیر در پنل کاربران، یا توسط خود کاربر تعیین می‌شود
 * - فقط شماره‌های ثبت‌شده در پرونده پرسنلی امکان ورود دارند
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) return redirect()->route('dashboard');
        return view('auth.login');
    }

    /* ---------------- ورود با رمز عبور ---------------- */

    public function loginPassword(Request $r)
    {
        $r->validate(['mobile' => 'required|string', 'password' => 'required|string']);
        $mobile = $this->normalizeMobile($r->mobile);

        // قفل تلاش ناموفق (تدابیر امنیتی — ماده ۱ ق.جرایم رایانه‌ای): ۵ تلاش در ۵ دقیقه به ازای شماره+IP
        $throttleKey = 'login:' . $mobile . '|' . $r->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            return back()->withErrors(['mobile' => "تلاش‌های ناموفق بیش از حد — {$seconds} ثانیه دیگر دوباره امتحان کنید."])->withInput();
        }

        $user = User::where('mobile', $mobile)->first();
        if (!$user || !$user->is_active) {
            \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 300);
            return back()->withErrors(['mobile' => 'کاربری با این شماره یافت نشد یا غیرفعال است.'])->withInput();
        }
        if ($user->approval_status !== 'approved') {
            return back()->withErrors(['mobile' => $user->approval_status === 'blocked'
                ? 'حساب شما مسدود شده است.'
                : 'حساب شما هنوز توسط مدیر سامانه تایید نشده است. لطفاً منتظر تایید بمانید.'])->withInput();
        }
        if (!$user->password_enabled) {
            return back()->withErrors(['password' => 'ورود با رمز عبور برای شما فعال نیست — از «ورود با کد پیامکی» استفاده کنید.'])->withInput();
        }
        // قفل دائم پس از ۱۰ تلاش ناموفق پیاپی (باز شدن: ۳۰ دقیقه یا توسط ادمین)
        if ($user->locked_until && now()->lessThan($user->locked_until)) {
            return back()->withErrors(['mobile' => 'حساب به دلیل تلاش‌های ناموفق مکرر تا '
                . \Morilog\Jalali\Jalalian::fromDateTime($user->locked_until)->format('H:i') . ' قفل است.'])->withInput();
        }
        if (!Hash::check($r->password, $user->password)) {
            \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 300);
            // آستانه قفل و مدت آن از «تنظیمات ← امنیت» قابل تغییر است (v5.7)
            $maxAttempts = (int) \App\Http\Controllers\SettingsController::adv('sec_max_login_attempts');
            $lockMinutes = (int) \App\Http\Controllers\SettingsController::adv('sec_lockout_minutes');
            $fails = (int) $user->failed_logins + 1;
            $justLocked = $fails >= $maxAttempts && !$user->locked_until;
            $user->forceFill(['failed_logins' => $fails,
                'locked_until' => $fails >= $maxAttempts ? now()->addMinutes($lockMinutes) : $user->locked_until])->saveQuietly();
            \Log::warning("ورود ناموفق: {$mobile} از IP {$r->ip()} (تلاش {$fails})");
            // اعلان به مدیران هنگام قفل شدن حساب (در صورت فعال بودن در تنظیمات)
            if ($justLocked && \App\Http\Controllers\SettingsController::adv('alert_failed_logins') === '1') {
                try {
                    \App\Services\ManagementNotifier::notify('قفل امنیتی حساب',
                        "حساب {$user->name} ({$mobile}) پس از {$fails} تلاش ناموفق از IP {$r->ip()} به مدت {$lockMinutes} دقیقه قفل شد.");
                } catch (\Throwable) {}
            }
            return back()->withErrors(['password' => 'رمز عبور اشتباه است.'])->withInput();
        }
        \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
        // ثبت ورود موفق (تدابیر امنیتی ماده ۱ ق.جرایم رایانه‌ای — لاگ ورودها)
        $user->forceFill(['failed_logins' => 0, 'locked_until' => null,
            'last_login_at' => now(), 'last_login_ip' => $r->ip()])->saveQuietly();

        // 🔐 ورود دومرحله‌ای (v5.21): اگر TOTP فعال است، گام دوم — کد اپ Authenticator
        if ($user->totp_enabled && $user->totp_secret) {
            session(['2fa_user_id' => $user->id]);
            return redirect()->route('security.challenge');
        }

        Auth::login($user, $r->boolean('remember', true));
        $r->session()->regenerate();
        session(['session_epoch' => (int) ($user->session_epoch ?? 1)]);
        if ($user->personnel_id) session(['chat_as' => $user->personnel_id]);
        return redirect()->route('dashboard')->with('ok', 'خوش آمدید، ' . $user->name);
    }

    /* ---------------- ورود با OTP ---------------- */

    public function sendOtp(Request $r)
    {
        $r->validate(['mobile' => 'required|string|min:10|max:15']);
        $mobile = $this->normalizeMobile($r->mobile);

        $personnel = Personnel::where('phone', $mobile)->where('status', 'active')->first();
        if (!$personnel) {
            return back()->withErrors(['mobile' => 'این شماره در پرونده پرسنلی ثبت نشده است. با مدیر سیستم تماس بگیرید.']);
        }

        $user = User::firstOrCreate(
            ['mobile' => $mobile],
            [
                'name' => $personnel->full_name,
                'email' => 'u' . $personnel->id . '@fanavaran-darya.local',
                'password' => Str::random(32),
                'personnel_id' => $personnel->id,
                // (v5.28) نقش پیش‌فرض خودکار بر اساس عنوان شغلی/واحد (هرگز admin/ceo خودکار داده نمی‌شود)
                'role_id' => \App\Services\RoleDefaults::roleForPersonnel($personnel)?->id,
            ]
        );
        if (!$user->is_active) return back()->withErrors(['mobile' => 'حساب کاربری شما غیرفعال شده است.']);
        if ($user->approval_status !== 'approved') {
            return back()->withErrors(['mobile' => $user->approval_status === 'blocked'
                ? 'حساب شما مسدود شده است.'
                : 'حساب شما در انتظار تایید مدیر سامانه است. پس از تایید، پیامک اطلاع‌رسانی دریافت می‌کنید.']);
        }
        if (!$user->otp_enabled) return back()->withErrors(['mobile' => 'ورود با کد پیامکی برای شما غیرفعال است — با رمز عبور وارد شوید.']);
        if (!$user->personnel_id) $user->update(['personnel_id' => $personnel->id]);

        $code = $user->newOtp();
        NotificationService::send(['kavenegar'],
            "کد ورود به سامانه CRM فن آوران دریا: {$code}\nاعتبار: ۵ دقیقه",
            NotificationService::recipientFromPersonnel($personnel));

        session(['otp_mobile' => $mobile]);
        $demo = config('app.debug') ? " [حالت دمو — کد: {$code}]" : '';
        return redirect()->route('login.verify')->with('ok', "کد ۶ رقمی به {$mobile} پیامک شد.{$demo}");
    }

    public function showVerify()
    {
        if (!session('otp_mobile')) return redirect()->route('login');
        return view('auth.verify', ['mobile' => session('otp_mobile')]);
    }

    public function verifyOtp(Request $r)
    {
        $r->validate(['otp' => 'required|digits:6']);
        $mobile = session('otp_mobile');
        if (!$mobile) return redirect()->route('login');

        $user = User::where('mobile', $mobile)->first();
        if (!$user) return redirect()->route('login')->withErrors(['mobile' => 'کاربر یافت نشد.']);
        if ($user->otp_attempts >= 5) return back()->withErrors(['otp' => 'تعداد تلاش بیش از حد — دوباره درخواست کد بدهید.']);
        if (!$user->otp_code || now()->gt($user->otp_expires_at)) return back()->withErrors(['otp' => 'کد منقضی شده — دوباره درخواست کد بدهید.']);

        $user->increment('otp_attempts');
        if ($r->otp !== $user->otp_code) return back()->withErrors(['otp' => 'کد وارد شده صحیح نیست.']);

        $user->update(['otp_code' => null, 'mobile_verified_at' => $user->mobile_verified_at ?? now()]);
        Auth::login($user, true);
        $r->session()->regenerate();
        session()->forget('otp_mobile');
        if ($user->personnel_id) session(['chat_as' => $user->personnel_id]);
        return redirect()->route('dashboard')->with('ok', 'خوش آمدید، ' . $user->name);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }

    /* ---------------- تغییر رمز توسط خود کاربر ---------------- */

    public function showProfile()
    {
        return view('auth.profile', ['user' => Auth::user()]);
    }

    public function updatePassword(Request $r)
    {
        $r->validate([
            'password' => 'required|string|min:' . \App\Http\Controllers\SettingsController::adv('sec_min_password_len') . '|confirmed',
        ], [], ['password' => 'رمز عبور']);
        $user = Auth::user();
        $user->update(['password' => $r->password, 'password_enabled' => true]);
        return back()->with('ok', 'رمز عبور شما تغییر کرد و ورود با رمز فعال شد.');
    }

    /* ---------------- مدیریت کاربران (مدیر CRM) ---------------- */

    /** (v5.12) ویرایش کامل مشخصات کاربر: نام، موبایل، اتصال پرونده پرسنلی */
    public function editUser(Request $r, User $user)
    {
        $data = $r->validate([
            'name' => 'required|string|max:150',
            'mobile' => 'required|string|max:15|unique:users,mobile,' . $user->id,
            'personnel_id' => 'nullable|exists:personnel,id',
        ], [], ['name' => 'نام', 'mobile' => 'موبایل', 'personnel_id' => 'پرونده پرسنلی']);
        $data['mobile'] = \App\Services\ContactExcelService::normalizePhone($data['mobile']) ?: $data['mobile'];
        $original = $user->getOriginal();
        $user->fill($data)->save();
        \App\Services\AuditLogger::updated($user, $original);
        return back()->with('ok', "مشخصات کاربر «{$user->name}» ویرایش شد.");
    }

    /** (v5.12) حذف کامل کاربر — با محافظ‌های امنیتی */
    public function deleteUser(Request $r, User $user)
    {
        // محافظ ۱: کاربر نمی‌تواند خودش را حذف کند
        abort_if($user->id === $r->user()->id, 422, 'نمی‌توانید حساب خودتان را حذف کنید.');
        // محافظ ۲: آخرین مدیر سامانه حذف نشود
        $isAdmin = $user->allRoles()->contains(fn ($role) => in_array('*', $role->permissions ?? []));
        if ($isAdmin) {
            $otherAdmins = User::where('id', '!=', $user->id)->where('is_active', 1)->get()
                ->filter(fn ($u) => $u->allRoles()->contains(fn ($role) => in_array('*', $role->permissions ?? [])))->count();
            abort_if($otherAdmins === 0, 422, 'این آخرین مدیر فعال سامانه است و قابل حذف نیست.');
        }
        \App\Services\AuditLogger::deleted($user);
        $name = $user->name;
        $user->roles()->detach();
        $user->delete(); // پرونده پرسنلی متصل دست‌نخورده می‌ماند (nullOnDelete در FK ها)
        return back()->with('ok', "کاربر «{$name}» حذف شد — پرونده پرسنلی و سوابق کاری او حفظ شده است.");
    }

    public function users()
    {
        return view('auth.users', [
            'users' => User::with(['roleRef', 'personnel', 'roles'])->orderBy('name')->get(),
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function updateUser(Request $r, User $user)
    {
        $r->validate(['role_id' => 'required|exists:roles,id']);
        $wasApproved = $user->approval_status === 'approved';
        $data = [
            'role_id' => $r->role_id,
            'is_active' => $r->boolean('is_active'),
            'password_enabled' => $r->boolean('password_enabled'),
            'otp_enabled' => $r->boolean('otp_enabled'),
            'approval_status' => $r->input('approval_status', $user->approval_status),
        ];
        if ($data['approval_status'] === 'approved' && !$wasApproved) {
            $data['approved_by'] = $r->user()?->id;
            $data['approved_at'] = now();
        }
        // حداقل یک روش ورود باید فعال بماند
        if (!$data['password_enabled'] && !$data['otp_enabled']) {
            $data['otp_enabled'] = true;
        }
        // تعیین رمز جدید توسط مدیر (اختیاری)
        if ($r->filled('new_password')) {
            if (mb_strlen($r->new_password) < 8) {
                return back()->with('err', 'رمز عبور باید حداقل ۸ کاراکتر باشد.');
            }
            $data['password'] = $r->new_password;
            $data['password_enabled'] = true;
        }
        $user->update($data);
        // نقش‌های اضافی (چند نقشه) — نقش اصلی جدا می‌ماند
        $user->roles()->sync($r->input('extra_roles', []));
        // پیامک خبر تایید به کاربر
        if ($data['approval_status'] === 'approved' && !$wasApproved && $user->personnel) {
            \App\Services\NotificationService::send(['kavenegar'],
                "همکار گرامی {$user->name}\nحساب کاربری شما در سامانه CRM فن آوران دریا تایید شد ✓\nآدرس ورود: " . url('/login') . "\nبا شماره موبایل خود وارد شوید.",
                \App\Services\NotificationService::recipientFromPersonnel($user->personnel));
        }
        return back()->with('ok', 'حساب «' . $user->name . '» به‌روزرسانی شد.');
    }

    private function normalizeMobile(string $m): string
    {
        $m = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($m));
        $m = preg_replace('/\D/', '', $m);
        if (str_starts_with($m, '98')) $m = '0' . substr($m, 2);
        if (!str_starts_with($m, '0')) $m = '0' . $m;
        return $m;
    }
}
