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

    /** 👤 (v5.50) پروفایل جامع کاربر: هویت + پرونده + ربات‌ها + فعالیت‌های اخیر + امنیت */
    public function showProfile()
    {
        $user = Auth::user();
        $person = $user->personnel;

        // فعالیت‌های اخیر کاربر (۳۰ اقدام آخر از Audit)
        $activities = \App\Models\AuditLog::where('user_id', $user->id)->orderByDesc('id')->limit(30)->get();

        // آمار فعالیت: تعداد اقدام به تفکیک نوع
        $activityStats = \App\Models\AuditLog::where('user_id', $user->id)
            ->selectRaw('action, COUNT(*) n')->groupBy('action')->pluck('n', 'action');

        // وضعیت عضویت ربات‌های سه‌گانه + لینک فعال‌سازی برای کانال‌های غیرفعال
        $botChannels = [];
        if ($person) {
            $regs = \App\Models\BotRegistration::where('personnel_id', $person->id)->get()->keyBy('channel');
            foreach (['bale' => 'بله', 'telegram' => 'تلگرام', 'rubika' => 'روبیکا'] as $ch => $label) {
                $reg = $regs[$ch] ?? null;
                $botChannels[$ch] = [
                    'label' => $label,
                    'registered' => $reg && $reg->status === 'registered' && $reg->chat_id,
                    'link' => \App\Services\BotActivationService::activationLink($person, $ch),
                ];
            }
        }

        return view('auth.profile', [
            'user' => $user,
            'person' => $person,
            'activities' => $activities,
            'activityStats' => $activityStats,
            'botChannels' => $botChannels,
            'unreadAlerts' => \App\Services\AlertCenter::unreadCount($user->id),
            'myAlerts' => \App\Models\UserAlert::where('user_id', $user->id)->orderByDesc('id')->limit(5)->get(),
            /* 📅 (v5.55) لینک iCal شخصی شیفت‌ها — توکن اگر نبود همین لحظه ساخته می‌شود */
            'icalUrl' => $person ? route('ical.shifts', \App\Services\ShiftIcal::tokenFor($person)) : null,
        ]);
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
    /** ✏ (v5.48) ویرایش «کامل» مشخصات کاربر: نام/موبایل/ایمیل/پرونده پرسنلی
     * + همگام‌سازی اختیاری شماره موبایل با پرونده پرسنلی (تا OTP و پیامک‌ها به شماره جدید بروند) */
    public function editUser(Request $r, User $user)
    {
        $data = $r->validate([
            'name' => 'required|string|max:150',
            'mobile' => 'required|string|max:15|unique:users,mobile,' . $user->id,
            'email' => 'nullable|email|max:150|unique:users,email,' . $user->id,
            'personnel_id' => 'nullable|exists:personnel,id',
        ], [], ['name' => 'نام', 'mobile' => 'موبایل', 'email' => 'ایمیل', 'personnel_id' => 'پرونده پرسنلی']);
        $data['mobile'] = \App\Services\ContactExcelService::normalizePhone($data['mobile']) ?: $data['mobile'];
        if (empty($data['email'])) unset($data['email']); // ایمیل خالی = بدون تغییر

        $original = $user->getOriginal();
        $user->fill($data)->save();

        // 🔄 همگام‌سازی شماره با پرونده پرسنلی (انتخابی) — پیامک/OTP از phone پرونده خوانده می‌شود
        if ($r->boolean('sync_personnel_phone') && $user->personnel_id) {
            $p = Personnel::find($user->personnel_id);
            if ($p && $p->phone !== $data['mobile']) {
                $pOrig = $p->getOriginal();
                $p->update(['phone' => $data['mobile']]);
                \App\Services\AuditLogger::updated($p, $pOrig);
            }
        }
        \App\Services\AuditLogger::updated($user, $original);
        return back()->with('ok', "مشخصات کاربر «{$user->name}» ویرایش شد."
            . ($r->boolean('sync_personnel_phone') && $user->personnel_id ? ' شماره پرونده پرسنلی هم همگام شد.' : ''));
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
        /* (v5.48) پیامک تایید + لینک‌های فعال‌سازی ربات بله/روبیکا/تلگرام —
         * دقیقاً مطابق گردش خواسته‌شده: تایید مدیر ← فعال شدن دسترسی ← پیامک فعال‌سازی ربات‌ها */
        if ($data['approval_status'] === 'approved' && !$wasApproved && $user->personnel) {
            $botLines = \App\Services\BotActivationService::activationLinesFor($user->personnel);
            \App\Services\NotificationService::send([\App\Services\NotificationService::smsChannel()],
                "همکار گرامی {$user->name}\nحساب کاربری شما در سامانه CRM فن آوران دریا تایید شد ✓\nآدرس ورود: " . url('/login')
                . "\nبا شماره موبایل و رمز خود وارد شوید."
                . ($botLines ? "\n\n🤖 فعال‌سازی ربات اطلاع‌رسانی (روی لینک بزنید و Start کنید):\n" . $botLines : ''),
                \App\Services\NotificationService::recipientFromPersonnel($user->personnel));
            // 🔔 (v5.49) اعلان داخلی خوش‌آمد — اولین چیزی که کاربر تازه‌تایید‌شده بعد از ورود می‌بیند
            \App\Services\AlertCenter::push($user->id, '🎉 حساب شما تایید شد',
                'به سامانه CRM فن آوران دریا خوش آمدید. برای دریافت پیام‌های رباتی، لینک فعال‌سازی پیامک‌شده را Start کنید.',
                null, 'success');
        }
        return back()->with('ok', 'حساب «' . $user->name . '» به‌روزرسانی شد.'
            . ($data['approval_status'] === 'approved' && !$wasApproved ? ' پیامک تایید + لینک‌های فعال‌سازی ربات برای کاربر ارسال شد.' : ''));
    }

    private function normalizeMobile(string $m): string
    {
        $m = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($m));
        $m = preg_replace('/\D/', '', $m);
        if (str_starts_with($m, '98')) $m = '0' . substr($m, 2);
        if (!str_starts_with($m, '0')) $m = '0' . $m;
        return $m;
    }

    /* ═══════════════════════════════════════════════════════════════
     * 📝 (v5.48) ثبت‌نام پرسنل با تعیین رمز + تایید مدیر + فعال‌سازی ربات‌ها
     * ═══════════════════════════════════════════════════════════════ */

    /** فرم ثبت‌نام: فقط شماره‌هایی که در پرونده پرسنلی هستند ولی هنوز کاربر تاییدشده ندارند */
    public function showRegister()
    {
        if (Auth::check()) return redirect()->route('dashboard');
        return view('auth.register');
    }

    /** ثبت‌نام پرسنل: شماره باید در پرونده پرسنلی باشد + تعیین رمز توسط خود پرسنل
     * → حساب با وضعیت «در انتظار تایید مدیر» ساخته می‌شود + اطلاع به مدیران */
    public function register(Request $r)
    {
        $r->validate([
            'mobile' => 'required|string|min:10|max:15',
            'national_code' => 'required|string|min:8|max:12',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور یکسان نیست.',
        ], ['mobile' => 'شماره موبایل', 'national_code' => 'کد ملی', 'password' => 'رمز عبور']);

        // قفل تلاش: ۵ ثبت‌نام در ۱۰ دقیقه به ازای IP (ضد سوءاستفاده)
        $key = 'register:' . $r->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['mobile' => 'تلاش بیش از حد — چند دقیقه بعد دوباره امتحان کنید.'])->withInput();
        }
        \Illuminate\Support\Facades\RateLimiter::hit($key, 600);

        $mobile = $this->normalizeMobile($r->mobile);
        $national = preg_replace('/\D/', '', str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], $r->national_code));

        /* احراز دوعاملی هویت پرسنل: شماره موبایل + کد ملی هر دو باید با پرونده پرسنلی بخواند
         * (جلوی ثبت‌نام غریبه با شماره تصادفی را می‌گیرد) */
        $personnel = Personnel::where('phone', $mobile)->where('status', 'active')->first();
        if (!$personnel || preg_replace('/\D/', '', (string) $personnel->national_code) !== $national) {
            return back()->withErrors(['mobile' => 'شماره موبایل و کد ملی با هیچ پرونده پرسنلی فعالی مطابقت ندارد — با واحد اداری تماس بگیرید.'])->withInput();
        }

        $existing = User::where('mobile', $mobile)->first();
        if ($existing && $existing->approval_status === 'approved') {
            return back()->withErrors(['mobile' => 'برای این شماره قبلاً حساب تاییدشده وجود دارد — از صفحه ورود وارد شوید.'])->withInput();
        }
        if ($existing && $existing->approval_status === 'blocked') {
            return back()->withErrors(['mobile' => 'حساب این شماره مسدود شده است — با مدیر سامانه تماس بگیرید.'])->withInput();
        }

        $user = User::updateOrCreate(
            ['mobile' => $mobile],
            [
                'name' => $personnel->full_name,
                'email' => 'u' . $personnel->id . '@fanavaran-darya.local',
                'password' => $r->password, // cast hashed مدل
                'password_enabled' => true,  // ⭐ رمز توسط خود پرسنل تعیین شد
                'otp_enabled' => true,
                'personnel_id' => $personnel->id,
                'approval_status' => 'pending', // ⭐ تا تایید مدیر، ورود ممکن نیست
                'registered_via' => 'self',
                'role_id' => \App\Services\RoleDefaults::roleForPersonnel($personnel)?->id,
            ]
        );
        \App\Services\AuditLogger::created($user);

        // 🔔 اطلاع فوری به مدیران: درخواست ثبت‌نام جدید در انتظار تایید
        try {
            \App\Services\ManagementNotifier::notify('درخواست ثبت‌نام جدید',
                "پرسنل «{$personnel->full_name}» (کد {$personnel->code} — {$mobile}) در سامانه ثبت‌نام کرد و در انتظار تایید است.\nتایید: " . url('/auth/users'));
        } catch (\Throwable) {}

        return redirect()->route('login')->with('ok',
            "✅ ثبت‌نام شما انجام شد، {$personnel->full_name} عزیز. حساب شما پس از «تایید مدیر سامانه» فعال می‌شود و پیامک اطلاع‌رسانی (به‌همراه لینک‌های فعال‌سازی ربات) دریافت خواهید کرد.");
    }
}
