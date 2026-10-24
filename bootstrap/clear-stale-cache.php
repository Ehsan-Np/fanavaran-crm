<?php
/**
 * 🧹 (v5.59) اعتبارسنجی و پاک‌سازی کش‌های bootstrap کهنه — «قبل از» بوت لاراول
 *
 * ریشه مشکل گزارش‌شده کارفرما (بازتولیدشده روی Apache):
 * اکسترکت ZIP نسخه جدید در cPanel روی پوشه نسخه قبلی = «ادغام» نه جایگزینی؛
 * فایل‌های bootstrap/cache/{packages,services,config}.php نسخه قدیمی باقی می‌مانند.
 * اگر Provider کش‌شده‌ای در vendor جدید حذف/جابجا شده باشد، بوت لاراول با
 * Fatal error (قبل از رسیدن به هر error-handler) می‌شکند → «500 خام» هم در
 * صفحه ورود و هم در ویزارد بروزرسانی.
 *
 * چرا «اعتبارسنجی محتوایی» و نه مهر زمانی/نسخه‌ای؟ (درس آزمون Apache)
 *  - mtime قابل اتکا نیست: اکسترکت cPanel/unzip زمان فایل‌ها را جابجا می‌کند.
 *  - مهر نسخه کافی نیست: اگر کش خراب «بعد از» ثبت مهر پدید آید (اکسترکت دوباره
 *    همان نسخه روی خرابی، یا کش نیمه‌نوشته)، مهرِ همگام جلوی پاک‌سازی را می‌گرفت.
 *  روش قطعی: خودِ محتوای کش را با autoloader «همین فایل‌های مستقر» بسنجیم —
 *  هر Provider کش‌شده‌ای که class_exists نباشد یعنی کش متعلق به این نسخه نیست.
 *
 * هزینه در حالت سالم: include دو آرایه کوچک + چند class_exists (کلاس‌هایی که
 * چند میلی‌ثانیه بعد به‌هرحال لود می‌شدند) — عملاً صفر.
 *
 * ⚠ قانون v5.30: این فایل باید با PHP 5 هم Parse شود (بدون ?->، fn، match و …)
 * تا روی هاستی با PHP قدیمی، گارد نسخهٔ index.php پیام فارسی بدهد نه Parse error.
 */

$csc_base = dirname(__DIR__); // ریشه پروژه (این فایل داخل bootstrap/ است)
$csc_cacheDir = $csc_base . '/bootstrap/cache';
$csc_autoload = $csc_base . '/vendor/autoload.php';

/* بدون vendor کاری نمی‌توان کرد (ویزارد نصب خودش پیام کمبود vendor را می‌دهد) */
if (@is_file($csc_autoload)) {

    /* فهرست Providerهای کش‌شده را جمع کن — بدون بوت لاراول */
    $csc_providers = array();

    $csc_pkg = $csc_cacheDir . '/packages.php';
    if (@is_file($csc_pkg)) {
        $csc_arr = @include $csc_pkg;
        if (is_array($csc_arr)) {
            foreach ($csc_arr as $csc_pkgName => $csc_meta) {
                if (is_array($csc_meta) && isset($csc_meta['providers']) && is_array($csc_meta['providers'])) {
                    foreach ($csc_meta['providers'] as $csc_p) {
                        $csc_providers[] = $csc_p;
                    }
                }
            }
        } else {
            $csc_providers[] = '__CORRUPT__'; // کش ناخوانا = قطعاً کهنه/خراب
        }
    }

    $csc_srv = $csc_cacheDir . '/services.php';
    if (@is_file($csc_srv)) {
        $csc_arr = @include $csc_srv;
        if (is_array($csc_arr) && isset($csc_arr['providers']) && is_array($csc_arr['providers'])) {
            foreach ($csc_arr['providers'] as $csc_p) {
                $csc_providers[] = $csc_p;
            }
        } elseif (!is_array($csc_arr)) {
            $csc_providers[] = '__CORRUPT__';
        }
    }

    if (count($csc_providers) > 0) {
        /* autoloader فایل‌های «مستقر فعلی» — مرجع سنجش */
        require_once $csc_autoload;

        $csc_stale = false;
        foreach ($csc_providers as $csc_p) {
            if ($csc_p === '__CORRUPT__' || !is_string($csc_p) || !class_exists($csc_p, true)) {
                $csc_stale = true;
                break;
            }
        }

        if ($csc_stale) {
            /* کش متعلق به نسخه قبلی است → همه کش‌های bootstrap پاک شوند
             * (config.php هم، چون هم‌نسل همین کش‌هاست) + OPcache همان فایل‌ها */
            $csc_files = array('packages.php', 'services.php', 'config.php', 'routes-v7.php', 'events.php');
            for ($csc_i = 0; $csc_i < count($csc_files); $csc_i++) {
                $csc_p = $csc_cacheDir . '/' . $csc_files[$csc_i];
                if (@is_file($csc_p)) {
                    @unlink($csc_p);
                    if (function_exists('opcache_invalidate')) {
                        @opcache_invalidate($csc_p, true);
                    }
                }
            }
            /* کامپایل‌شده‌های Blade قدیمی هم پاک شوند — هم‌نسل کش‌های بالا */
            $csc_views = @glob($csc_base . '/storage/framework/views/*.php');
            if (is_array($csc_views)) {
                for ($csc_i = 0; $csc_i < count($csc_views); $csc_i++) {
                    @unlink($csc_views[$csc_i]);
                }
            }
        }
    }
}

unset($csc_base, $csc_cacheDir, $csc_autoload, $csc_providers, $csc_pkg, $csc_srv,
      $csc_arr, $csc_meta, $csc_pkgName, $csc_p, $csc_stale, $csc_files, $csc_views, $csc_i);
