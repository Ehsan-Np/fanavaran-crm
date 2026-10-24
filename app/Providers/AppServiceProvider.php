<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /* 🛡 سازگاری MySQL/MariaDB قدیمی (utf8mb4 با سقف ایندکس ۷۶۷ بایت) —
         * طول پیش‌فرض string در ایندکس‌ها: 191 کاراکتر × 4 بایت = 764 بایت
         * جلوگیری از خطای 1071 «Specified key was too long» روی هاست‌های اشتراکی قدیمی */
        \Illuminate\Support\Facades\Schema::defaultStringLength(191);

        /* 🕵️ (v5.49) شکار N+1 — ابزار توسعه، «انتخابی» (STRICT_N1=1 در .env):
         * وقتی روشن است هر lazy-load (کوئری داخل حلقه بلید) Exception می‌شود تا با with() اصلاح شود.
         * عمداً پیش‌فرض خاموش است: سامانه در جاهای کم‌رفت‌وآمد lazy-load عمدی و بی‌ضرر دارد؛
         * روی production همیشه خاموش می‌ماند. */
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(
            !app()->isProduction() && (bool) env('STRICT_N1', false)
        );

        /* 🛡 (v5.29) سپر سراسری NULL→پیش‌فرض ستون — رفع ریشه‌ای خطای 500 در ثبت رکورد جدید:
         * فیلد خالی فرم (که میدل‌ور ConvertEmptyStringsToNull آن را NULL می‌کند)
         * روی ستون‌های NOT NULL DEFAULT به‌طور خودکار مقدار پیش‌فرض جدول می‌گیرد
         * (عدد خالی = 0 و ...) — در همه مدل‌ها و هر دو دیتابیس SQLite/MySQL */
        \App\Services\SchemaDefaults::register();

        /* ⚡ اعمال «مدت اعتبار نشست» از تنظیمات پیشرفته (v5.7) —
         * بدون نیاز به ویرایش .env؛ خطاناپذیر پیش از نصب/مایگریشن */
        try {
            if (!app()->runningInConsole()) {
                $mins = (int) \App\Http\Controllers\SettingsController::adv('sec_session_minutes');
                if ($mins >= 30) config(['session.lifetime' => $mins]);
            }
        } catch (\Throwable) {}

        // قالب فارسی صفحه‌بندی (قبلی/بعدی) در کل سامانه
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.default');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.simple-default');

        /* ═══ لینک‌سازی مستقل از محل نصب (هر دامنه/زیردامنه/زیرپوشه‌ای) ═══
         *
         * همه اجزای آدرس از «درخواست جاری» گرفته می‌شوند، نه از APP_URL:
         *  - پروتکل و دامنه: از خود درخواست → با www، بدون www، آی‌پی، دامنه پارک‌شده،
         *    زیردامنه یا هر آدرس دیگری که به همین پوشه اشاره کند کار می‌کند.
         *  - مسیر پایه (زیرپوشه): از getBaseUrl() خود درخواست (محاسبه از SCRIPT_NAME) →
         *    حتی اگر APP_URL قدیمی/اشتباه باشد یا سایت به پوشه دیگری منتقل شود،
         *    لینک‌ها همیشه صحیح ساخته می‌شوند.
         *  - فقط اگر مسیر درخواست قابل تشخیص نبود، به مسیرِ APP_URL برمی‌گردیم.
         *
         * نتیجه: ورود و همه لینک‌های داخلی روی هر آدرسی درست کار می‌کنند.
         */
        if (!app()->runningInConsole()) {
            $req = request();
            $basePath = rtrim($req->getBaseUrl(), '/');           // مثل «/crm» یا «/apps/erp/v2» یا ""
            if ($basePath === '' || $basePath === '/') {
                /* فقط وقتی SCRIPT_NAME قابل اتکا نبود، مسیرِ APP_URL را به‌عنوان fallback
                 * امتحان می‌کنیم — و (اصلاح v5.58) فقط اگر آن مسیر واقعاً «پیشوند URL جاری»
                 * باشد. وگرنه (مثلاً سایت به docroot منتقل شده ولی APP_URL هنوز /crm قدیمی
                 * را دارد) همه لینک‌ها به زیرپوشه‌ای ناموجود اشاره می‌کردند و پس از ورود
                 * «صفحه بارگذاری نمی‌شد». درخواست جاری همیشه معتبرترین منبع است. */
                $appUrl = rtrim((string) config('app.url'), '/');
                $candidate = rtrim((string) ($appUrl ? parse_url($appUrl, PHP_URL_PATH) : ''), '/');
                if ($candidate === '/' ) $candidate = '';
                $reqPath = (string) (parse_url($req->getRequestUri(), PHP_URL_PATH) ?: '/');
                $basePath = ($candidate !== '' && ($reqPath === $candidate || str_starts_with($reqPath, $candidate . '/')))
                    ? $candidate
                    : '';
            }
            \Illuminate\Support\Facades\URL::forceRootUrl(
                $req->getSchemeAndHttpHost() . $basePath
            );
        } else {
            // CLI (کرون/آرتیزان): مبنا همان APP_URL — برای لینک داخل پیامک‌های زمان‌بندی‌شده
            $appUrl = rtrim((string) config('app.url'), '/');
            if ($appUrl) \Illuminate\Support\Facades\URL::forceRootUrl($appUrl);
        }
    }
}
