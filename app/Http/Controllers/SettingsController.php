<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Services\Branding;
use Illuminate\Http\Request;

/**
 * پنل تنظیمات و شخصی‌سازی جامع سامانه
 *  - هویت شرکت (نام، شعار، نوع)
 *  - لوگوها (علامت / کامل / چاپ / فاوآیکن) با آپلود اختصاصی
 *  - رنگ‌بندی کامل رابط کاربری
 *  - اطلاعات تماس برای چاپ‌ها
 *  - تنظیمات سیستمی (نمایش، صفحه‌بندی، امضای پیامک)
 */
class SettingsController extends Controller
{
    public function index()
    {
        $adv = [];
        foreach (self::ADVANCED_DEFAULTS as $k => [$def, $label]) {
            $adv[$k] = ['value' => self::adv($k), 'label' => $label, 'default' => $def];
        }
        return view('settings.index', [
            'brand' => Branding::all(),
            'adv' => $adv,
            'defaults' => Branding::DEFAULTS,
            'isCustom' => [
                'logo_icon' => Branding::isCustom('logo_icon'),
                'logo_full' => Branding::isCustom('logo_full'),
                'logo_print' => Branding::isCustom('logo_print'),
                'favicon' => Branding::isCustom('favicon'),
            ],
        ]);
    }

    /** ذخیره هویت و متن‌ها */
    public function saveIdentity(Request $r)
    {
        $r->validate([
            'company_name' => 'required|string|max:120',
            'company_type' => 'nullable|string|max:60',
            'company_slogan' => 'nullable|string|max:150',
            'system_title' => 'nullable|string|max:120',
            'company_address_factory' => 'nullable|string|max:200',
            'company_address_office' => 'nullable|string|max:200',
            'company_phone' => 'nullable|string|max:40',
            'company_website' => 'nullable|string|max:190',
            'sms_footer' => 'nullable|string|max:80',
        ]);
        foreach (['company_name', 'company_type', 'company_slogan', 'system_title',
                  'company_address_factory', 'company_address_office', 'company_phone',
                  'company_website', 'sms_footer'] as $k) {
            Branding::set($k, (string) $r->input($k, ''));
        }
        // همگام‌سازی وب‌سایت با کلید قدیمی (پیامک نمایشگاه)
        if ($r->filled('company_website')) AppSetting::set('company_website', $r->company_website);

        return back()->with('ok', 'هویت شرکت ذخیره شد.');
    }

    /** آپلود لوگوها */
    public function saveLogos(Request $r)
    {
        $r->validate([
            'logo_icon' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'logo_full' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'logo_print' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'favicon' => 'nullable|image|mimes:png,ico,jpg,jpeg|max:1024',
        ]);

        $saved = [];
        foreach (['logo_icon' => 512, 'logo_full' => 1400, 'logo_print' => 512, 'favicon' => 64] as $field => $maxW) {
            if (!$r->hasFile($field)) continue;
            $file = $r->file($field);
            $dir = storage_path('app/public/branding');
            if (!is_dir($dir)) mkdir($dir, 0775, true);

            $name = $field . '-' . time() . '.png';
            $this->resizeToPng($file->getRealPath(), $dir . '/' . $name, $maxW);
            Branding::set($field, 'branding/' . $name);
            $saved[] = $field;
        }

        return back()->with('ok', $saved
            ? 'لوگوهای جدید ذخیره شد: ' . implode('، ', $saved) . ' ✓ (اگر فاوآیکن دیده نشد، کش مرورگر را پاک کنید)'
            : 'فایلی انتخاب نشده بود.');
    }

    /** بازگشت به لوگوی پیش‌فرض */
    public function resetLogo(Request $r)
    {
        $r->validate(['which' => 'required|in:logo_icon,logo_full,logo_print,favicon']);
        Branding::set($r->which, ''); // خالی = پیش‌فرض
        return back()->with('ok', 'به لوگوی پیش‌فرض شرکت بازگشت.');
    }

    /** ذخیره رنگ‌بندی */
    public function saveColors(Request $r)
    {
        $r->validate([
            'color_primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_primary_dark' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_bg' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        foreach (['color_primary', 'color_primary_dark', 'color_accent', 'color_bg'] as $k) {
            Branding::set($k, $r->input($k));
        }
        return back()->with('ok', 'رنگ‌بندی سامانه ذخیره شد.');
    }

    /** بازگشت رنگ‌ها به پیش‌فرض */
    public function resetColors()
    {
        foreach (['color_primary', 'color_primary_dark', 'color_accent', 'color_bg'] as $k) {
            Branding::set($k, '');
        }
        return back()->with('ok', 'رنگ‌بندی به حالت پیش‌فرض بازگشت.');
    }

    /** تنظیمات سیستمی */
    public function saveSystem(Request $r)
    {
        $r->validate(['pagination_per_page' => 'required|integer|min:10|max:200']);
        Branding::set('sidebar_show_logo', $r->boolean('sidebar_show_logo') ? '1' : '0');
        Branding::set('login_show_logo', $r->boolean('login_show_logo') ? '1' : '0');
        Branding::set('print_show_logo', $r->boolean('print_show_logo') ? '1' : '0');
        Branding::set('date_show_gregorian', $r->boolean('date_show_gregorian') ? '1' : '0');
        Branding::set('pagination_per_page', (string) $r->pagination_per_page);
        return back()->with('ok', 'تنظیمات سیستمی ذخیره شد.');
    }

    /* ═══════════ تنظیمات پیشرفته (v5.7) — امنیت، سیاست‌ها و کنترل ماژول‌ها ═══════════ */

    /** پیش‌فرض‌های تنظیمات پیشرفته: [کلید => [پیش‌فرض، برچسب]] */
    public const ADVANCED_DEFAULTS = [
        // امنیت ورود و نشست
        'sec_max_login_attempts'   => ['10', 'حداکثر تلاش ناموفق ورود قبل از قفل حساب'],
        'sec_lockout_minutes'      => ['30', 'مدت قفل حساب پس از تلاش‌های ناموفق (دقیقه)'],
        'sec_session_minutes'      => ['720', 'سقف مطلق نشست از لحظه ورود (دقیقه — پیش‌فرض ۱۲ ساعت؛ حتی کاربر فعال پس از آن باید دوباره وارد شود)'],
        'sec_idle_minutes'         => ['60', 'مهلت بیکاری نشست (دقیقه) — بدون هیچ اقدامی پس از این مدت، خروج خودکار؛ هر بازکردن صفحه تمدیدش می‌کند (۰ = غیرفعال)'], // ⏱ (v5.53)
        // 🏭 (v5.54) گاردهای صنعتی حضورغیاب
        'att_rest_hours'           => ['11', 'استراحت اجباری پس از شیفت شب — ماده ۵۳ ق.کار (ساعت؛ ۰ = غیرفعال): ورود جدید قبل از پایان استراحت مسدود می‌شود'],
        'kpi_bonus_enabled'        => ['0', 'ضریب KPI روی پاداش تولید: امتیاز آخرین ارزیابی عملکرد سال (از ۱۰۰) به‌صورت ضریب روی «پاداش تولید» فیش اثر می‌گذارد'], // 📊 (v5.54)
        'att_grace_minutes'        => ['10', 'ارفاق تاخیر ورود سراسری (دقیقه) — تاخیر تا این حد کسرکار ندارد ولی در کاردکس ثبت می‌شود؛ برای هر واحد جداگانه هم قابل تنظیم است'],
        'digest_enabled'           => ['0', 'خلاصه صبحگاهی مدیرعامل: هر روز ساعت ۷ صبح، وضعیت نقدینگی/چک/درخواست‌ها/حضور/تولید به گیرندگان اطلاع‌رسانی مدیریت ارسال می‌شود (نیازمند کران schedule:run)'], // ☀️ (v5.55)
        'payslip_bot_auto'         => ['0', 'ارسال خودکار فیش حقوقی به ربات پیام‌رسان هر پرسنل بلافاصله پس از «نهایی‌سازی گروهی» ماه (فقط پرسنلی که ربات را فعال کرده‌اند)'], // 🤖 (v5.55)
        'dash_cache_minutes'       => ['5', 'کش آمار داشبوردها (دقیقه) — آمار سنگین داشبورد و داشبورد مدیرعامل این مدت کش می‌شود تا صفحه‌ها روی هاست اشتراکی سریع بمانند (۰ = بدون کش)'], // ⚡ (v5.55)
        'sec_min_password_len'     => ['8', 'حداقل طول رمز عبور کاربران'],
        'sec_otp_valid_minutes'    => ['10', 'مدت اعتبار کدهای پیامکی — ورود، تایید امضا، تایید هویت و سیاست‌نامه (دقیقه — حداقل ۱۰)'],
        'sec_force_logout_inactive'=> ['0', 'خروج خودکار کاربران غیرفعال‌شده'],
        'sec_hsts'                 => ['0', 'هدر HSTS روی اتصال HTTPS — فقط با گواهی SSL معتبرِ «پایدار» روشن کنید! اگر روشن باشد و SSL از کار بیفتد، مرورگر کاربران تا ۶ ماه سایت را فقط با HTTPS می‌خواهد و سایت باز نمی‌شود (در حالت خاموش، پین قبلی مرورگرها هم خودکار پاک می‌شود)'], // (v5.49 — پیش‌فرض خاموش از v5.58)
        // سیاست فایل و آپلود
        'file_max_upload_mb'       => ['10', 'حداکثر حجم آپلود پیوست‌ها (مگابایت)'],
        'file_chat_max_mb'         => ['8', 'حداکثر حجم فایل چت (مگابایت)'],
        // نگهداری داده
        'retention_gps_months'     => ['6', 'نگهداری ترددهای GPS (ماه — حریم خصوصی)'],
        'retention_notif_months'   => ['12', 'نگهداری گزارش ارسال پیام‌ها (ماه)'],
        'retention_audit_months'   => ['24', 'نگهداری تاریخچه تغییرات Audit (ماه)'],
        // کنترل ماژول‌ها (روشن/خاموش سراسری)
        'module_chat'              => ['1', 'ماژول گفتگوی آنلاین (چت)'],
        'module_tasks'             => ['1', 'ماژول مدیریت تسک‌ها'],
        'module_gps'               => ['1', 'ماژول حضور GPS'],
        'module_messengers'        => ['1', 'صفحه پیام‌رسان‌ها و بانک پروکسی'],
        'module_recruitment'       => ['1', 'ماژول استخدام و رزومه‌ها'],
        // اعلان و مانیتورینگ
        'alert_failed_logins'      => ['1', 'اعلان به مدیران هنگام قفل شدن حساب کاربر'],
        'alert_new_device'         => ['0', 'اعلان ورود از IP جدید به خود کاربر (پیامک)'],
        'dashboard_show_legal'     => ['1', 'نمایش هشدارهای انطباق قانونی در داشبورد'],
        'backup_auto_days'         => ['7', 'یادآوری پشتیبان‌گیری هر چند روز (۰ = خاموش)'],
    ];

    /** (v5.22) مدت اعتبار کدهای پیامکی (OTP) — قابل تنظیم، هرگز کمتر از ۱۰ دقیقه */
    public static function otpMinutes(): int
    {
        return max(10, (int) self::adv('sec_otp_valid_minutes'));
    }

    /** خواندن یک تنظیم پیشرفته با fallback به پیش‌فرض */
    public static function adv(string $key): string
    {
        $v = (string) AppSetting::get($key, '');
        return $v !== '' ? $v : (self::ADVANCED_DEFAULTS[$key][0] ?? '');
    }

    /** ذخیره تنظیمات پیشرفته */
    public function saveAdvanced(Request $r)
    {
        $r->validate([
            'sec_max_login_attempts' => 'required|integer|min:3|max:30',
            'sec_lockout_minutes'    => 'required|integer|min:5|max:1440',
            'sec_session_minutes'    => 'required|integer|min:30|max:10080',
            'sec_idle_minutes'       => 'required|integer|min:0|max:1440', // ⏱ ۰=خاموش تا حداکثر ۲۴ ساعت
            'att_rest_hours'         => 'required|integer|min:0|max:24',   // 🏭 م۵۳
            'att_grace_minutes'      => 'required|integer|min:0|max:120',  // 🏭 ارفاق
            'dash_cache_minutes'     => 'nullable|integer|min:0|max:120',  // ⚡ کش داشبورد (v5.55 — nullable تا فرم‌های قدیمی نشکنند)
            'sec_min_password_len'   => 'required|integer|min:6|max:32',
            'sec_otp_valid_minutes'  => 'required|integer|min:10|max:120',
            'file_max_upload_mb'     => 'required|integer|min:1|max:100',
            'file_chat_max_mb'       => 'required|integer|min:1|max:50',
            'retention_gps_months'   => 'required|integer|min:1|max:60',
            'retention_notif_months' => 'required|integer|min:1|max:60',
            'retention_audit_months' => 'required|integer|min:6|max:120',
            'backup_auto_days'       => 'required|integer|min:0|max:90',
        ]);

        foreach (array_keys(self::ADVANCED_DEFAULTS) as $key) {
            // چک‌باکس‌ها boolean، بقیه مقدار مستقیم
            $isBool = in_array($key, ['sec_force_logout_inactive', 'sec_hsts', 'kpi_bonus_enabled', 'digest_enabled', 'payslip_bot_auto', 'module_chat', 'module_tasks', 'module_gps',
                'module_messengers', 'module_recruitment', 'alert_failed_logins', 'alert_new_device', 'dashboard_show_legal']);
            AppSetting::set($key, $isBool ? ($r->boolean($key) ? '1' : '0') : (string) $r->input($key));
        }
        \App\Services\AuditLogger::created(new \App\Models\AppSetting(['key' => '__advanced_settings', 'value' => 'saved']));
        return back()->with('ok', 'تنظیمات پیشرفته (امنیت، سیاست‌ها و ماژول‌ها) ذخیره شد.');
    }

    /** 🏭 (v5.54) ارفاق تاخیر به تفکیک واحد سازمانی (اداری شیراز ≠ تولید جاسک) */
    public function saveDepartmentGrace(Request $r)
    {
        $r->validate(['grace' => 'required|array', 'grace.*' => 'nullable|integer|min:0|max:120']);
        $n = 0;
        foreach ((array) $r->grace as $deptId => $minutes) {
            $dept = \App\Models\Department::find($deptId);
            if ($dept) { $dept->update(['grace_in_minutes' => (int) $minutes]); $n++; }
        }
        return back()->with('ok', "ارفاق تاخیر {$n} واحد ذخیره شد — ۰ یعنی استفاده از پیش‌فرض سراسری.");
    }

    /** 🔍 (v5.39) تنظیمات سرویس استعلام بانکی زحل (zohal.io) — توکن API + حالت شبیه‌سازی */
    public function saveZohal(Request $r)
    {
        $r->validate([
            'zohal_api_token' => 'nullable|string|max:300',
            'zohal_timeout' => 'nullable|integer|min:5|max:60',
        ], [], ['zohal_api_token' => 'توکن API زحل']);

        AppSetting::set('zohal_api_token', trim((string) $r->zohal_api_token));
        AppSetting::set('zohal_timeout', (string) ($r->zohal_timeout ?: 20));
        AppSetting::set('zohal_mock', $r->boolean('zohal_mock') ? '1' : '0');
        \App\Services\AuditLogger::created(new \App\Models\AppSetting(['key' => '__zohal_settings', 'value' => 'saved']));
        return back()->with('ok', 'تنظیمات استعلام زحل ذخیره شد' . ($r->boolean('zohal_mock') ? ' — حالت شبیه‌سازی فعال است (بدون هزینه، برای تست).' : '.'));
    }

    /* ---------------- helpers ---------------- */

    /** تبدیل/کوچک‌سازی تصویر به PNG با حفظ شفافیت */
    private function resizeToPng(string $src, string $dst, int $maxW): void
    {
        $info = getimagesize($src);
        $img = match ($info['mime'] ?? '') {
            'image/png' => imagecreatefrompng($src),
            'image/jpeg' => imagecreatefromjpeg($src),
            'image/webp' => imagecreatefromwebp($src),
            default => imagecreatefromstring(file_get_contents($src)),
        };
        $w = imagesx($img); $h = imagesy($img);
        $scale = min(1, $maxW / $w);
        $nw = max(1, (int) round($w * $scale)); $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagepng($out, $dst, 8);
        imagedestroy($img);
        imagedestroy($out);
    }
}
