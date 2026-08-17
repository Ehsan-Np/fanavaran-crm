<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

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
    if ($appBase !== $scriptDir && !str_starts_with(rtrim($reqPath, '/') . '/', $scriptDir . '/')) {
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
    if (!str_contains($_SERVER['REQUEST_URI'] ?? '', 'install.php')) {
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
