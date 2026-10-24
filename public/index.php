<?php

/*
|--------------------------------------------------------------------------
| (v5.30) گارد نسخه PHP — با سینتکس سازگار با PHP قدیمی
|--------------------------------------------------------------------------
| رایج‌ترین علت «لود نشدن سایت پس از انتقال به هاست»: نسخه PHP دامنه/ساب‌دامنه
| روی 7.x تنظیم است. بدون این گارد، توابع PHP 8 پایین‌تر باعث صفحه سفید یا
| خطای 500 بدون هیچ توضیحی می‌شوند. این بلوک فقط از سینتکس PHP 5 استفاده
| می‌کند تا روی هر نسخه‌ای «پارس» شود و پیام راهنمای روشن فارسی نمایش دهد.
*/
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    header('Content-Type: text/html; charset=utf-8', true, 503);
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>نسخه PHP هاست قدیمی است</title></head>'
       . '<body style="font-family:Tahoma,Arial;background:#f4f6fb;padding:40px;text-align:center">'
       . '<div style="max-width:640px;margin:0 auto;background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:28px 32px;text-align:right;line-height:2.2">'
       . '<h2 style="color:#b91c1c;margin-top:0">⚠ نسخه PHP این دامنه قدیمی است</h2>'
       . '<p>نسخه فعلی PHP روی این دامنه/ساب‌دامنه: <b style="direction:ltr">' . PHP_VERSION . '</b></p>'
       . '<p>سامانه CRM فن آوران دریا به <b>PHP 8.1 یا بالاتر</b> نیاز دارد (پیشنهاد: 8.2).</p>'
       . '<p><b>راه حل:</b> وارد کنترل‌پنل هاست شوید:</p>'
       . '<ul><li><b>cPanel:</b> بخش «Select PHP Version» یا «MultiPHP Manager» → برای همین دامنه/ساب‌دامنه نسخه 8.2 را انتخاب کنید.</li>'
       . '<li><b>DirectAdmin:</b> بخش «PHP Version Selector» → نسخه 8.2.</li></ul>'
       . '<p>سپس همین صفحه را دوباره باز کنید — ویزارد نصب به‌طور خودکار ادامه می‌یابد.</p>'
       . '</div></body></html>';
    exit;
}

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| 🧹 (v5.59) پاک‌سازی کش‌های bootstrap نسخه قبلی — قبل از بوت
|--------------------------------------------------------------------------
| اکسترکت ZIP نسخه جدید روی پوشه نسخه قبلی (رفتار cPanel = ادغام) کش‌های
| config/services/packages قدیمی را باقی می‌گذارد و بوت لاراول با Fatal error
| (500 خام، قبل از هر error-handler) می‌شکند — هم در ورود هم در ویزارد.
| این فایل با مقایسه version.txt و مهر ذخیره‌شده، کش‌های کهنه را حذف می‌کند.
*/
require __DIR__ . '/../bootstrap/clear-stale-cache.php';

/*
|--------------------------------------------------------------------------
| نصب در زیرپوشه (مثل domain.ir/crm) — تشخیص صحیح مسیر پایه
|--------------------------------------------------------------------------
| با rewrite ریشه (.htaccess → public/)، PHP مقدار SCRIPT_NAME را
| «/crm/public/index.php» می‌بیند در حالی که URL کاربر «/crm/login» است.
| در این حالت Symfony نمی‌تواند basePath را تشخیص دهد و همه مسیرها 404
| می‌شوند (از جمله صفحه ورود!). راه‌حل: حذف «/public» از SCRIPT_NAME تا
| مسیر پایه به‌درستی «/crm» محاسبه شود — و «/crm» بدون اسلش هم مثل
| «/crm/» به صفحه اصلی برود.
*/
if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI'])) {
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $appBase = preg_replace('#/public$#', '', $scriptDir); // «/crm/public» → «/crm»
    // مسیر درخواست را decode می‌کنیم تا با SCRIPT_NAME (که decode‌شده است)
    // قابل مقایسه باشد — لازم برای زیرپوشه‌های فارسی/یونیکد یا دارای فاصله.
    $reqPathRaw = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $reqPath = rawurldecode($reqPathRaw);

    // فقط وقتی در زیرپوشه هستیم و درخواست از مسیر «بدون /public» آمده
    if ($appBase !== $scriptDir && strpos(rtrim($reqPath, '/') . '/', $scriptDir . '/') !== 0) {
        // SCRIPT_NAME را با مسیر واقعیِ دیده‌شده توسط کاربر هماهنگ کن
        $_SERVER['SCRIPT_NAME'] = $appBase . '/index.php';
        $_SERVER['PHP_SELF'] = $appBase . '/index.php';
    }

    // آدرس پوشه بدون اسلش انتهایی (مثل /crm) → صفحه اصلی برنامه
    if ($appBase !== '' && rtrim($reqPath, '/') === $appBase) {
        $qs = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
        // نسخه خامِ (encode‌شده) همان مسیر را نگه می‌داریم تا با SCRIPT_NAME سازگار بماند
        $_SERVER['REQUEST_URI'] = rtrim($reqPathRaw, '/') . '/' . ($qs ? '?' . $qs : '');
    }
}

// ─── ویزارد نصب وردپرسی ───
// تا وقتی نصب کامل نشده (نبود .env یا فایل قفل نصب)، پیش از بوت لاراول
// همه درخواست‌ها به install.php هدایت می‌شوند تا خطای 500 رخ ندهد.
if (!file_exists(__DIR__.'/../storage/installed.lock') || !file_exists(__DIR__.'/../.env')) {
    if (strpos(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', 'install.php') === false) {
        header('Location: install.php');
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Check If The Application Is Under Maintenance
|--------------------------------------------------------------------------
|
| If the application is in maintenance / demo mode via the "down" command
| we will load this file so that any pre-rendered content can be shown
| instead of starting the framework, which could cause an exception.
|
*/

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| this application. We just need to utilize it! We'll simply require it
| into the script here so we don't need to manually load our classes.
|
*/

/* 🩺 (v5.48) ضد «صفحه سفید» روی هاست — سینتکس سازگار PHP 5:
 * ۱) پوشه‌های cache/session لاراول اگر در آپلود ZIP جا مانده باشند، ساخته می‌شوند
 *    (رایج‌ترین علت صفحه سفید «بعد از لاگین»: file_put_contents روی sessions/ ناموجود یا غیرقابل‌نوشتن).
 * ۲) اگر storage قابل نوشتن نباشد، به‌جای صفحه سفید پیام فارسی روشن با راهنمای CHMOD نمایش می‌دهیم.
 * ۳) شهود خطاهای مهلک: هر Fatal که به خروجی خالی ختم شود، پیام قابل فهم می‌دهد. */
$__storageBase = __DIR__ . '/../storage';
$__needDirs = array(
    $__storageBase . '/framework/cache/data',
    $__storageBase . '/framework/sessions',
    $__storageBase . '/framework/views',
    $__storageBase . '/logs',
    $__storageBase . '/app/mpdf-tmp',
    __DIR__ . '/../bootstrap/cache',
);
foreach ($__needDirs as $__d) {
    if (!is_dir($__d)) { @mkdir($__d, 0755, true); }
}
if (!is_writable($__storageBase . '/framework/sessions') || !is_writable(__DIR__ . '/../bootstrap/cache')) {
    header('Content-Type: text/html; charset=utf-8', true, 503);
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>مشکل مجوز پوشه‌ها</title></head>'
       . '<body style="font-family:Tahoma,Arial;background:#f4f6fb;padding:40px;text-align:center">'
       . '<div style="max-width:640px;margin:0 auto;background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:28px 32px;text-align:right;line-height:2.2">'
       . '<h2 style="color:#b91c1c;margin-top:0">⚠ پوشه‌های سامانه قابل نوشتن نیستند</h2>'
       . '<p>این پیام به‌جای «صفحه سفید» نمایش داده می‌شود تا مشکل روشن باشد.</p>'
       . '<p><b>راه حل:</b> در File Manager هاست، مجوز (Permission) پوشه‌های زیر را روی <b>755</b> (و در صورت نیاز 775) بگذارید:</p>'
       . '<ul style="direction:ltr;text-align:left"><li>storage/ (و همه زیرپوشه‌ها — گزینه Recurse into subdirectories)</li><li>bootstrap/cache/</li></ul>'
       . '<p>سپس صفحه را رفرش کنید.</p></div></body></html>';
    exit;
}
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
        if (!headers_sent()) { header('Content-Type: text/html; charset=utf-8', true, 500); }
        // پیام کوتاه فارسی به‌جای صفحه کاملاً سفید (متن کامل خطا در storage/logs)
        echo '<div style="font-family:Tahoma;direction:rtl;text-align:right;background:#fff3f3;border:1px solid #fca5a5;'
           . 'border-radius:10px;padding:18px 22px;margin:30px auto;max-width:620px;line-height:2">'
           . '<b style="color:#b91c1c">⚠ خطای مهلک در اجرای سامانه (به‌جای صفحه سفید)</b><br>'
           . 'فایل: <code style="direction:ltr;display:inline-block">' . htmlspecialchars(basename($err['file'])) . ':' . (int) $err['line'] . '</code><br>'
           . 'رایج‌ترین علت‌ها: نسخه PHP دامنه (باید 8.1+)، اکستنشن غیرفعال (mbstring/xml/gd)، یا حافظه کم (memory_limit).<br>'
           . 'جزئیات فنی در <code>storage/logs/laravel.log</code> ثبت شده است.</div>';
    }
});

require __DIR__.'/../vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Run The Application
|--------------------------------------------------------------------------
|
| Once we have the application, we can handle the incoming request using
| the application's HTTP kernel. Then, we will send the response back
| to this client's browser, allowing them to enjoy our application.
|
*/

$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
