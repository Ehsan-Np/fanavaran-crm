<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  ویزارد نصب CRM فن آوران دریا — نصب وردپرسی در ۳ گام (< ۵ دقیقه)
 * ═══════════════════════════════════════════════════════════════
 *  گام ۱: بررسی خودکار پیش‌نیازهای سرور
 *  گام ۲: انتخاب «نصب از اول» یا «بروزرسانی» + دیتابیس + مشخصات مدیر
 *  گام ۳: نصب/بروزرسانی خودکار و ورود
 *
 *  حالت‌ها:
 *   - نصب از اول (fresh): تمام جداول دیتابیس پاک و از نو ساخته می‌شود (با هشدار صریح).
 *   - بروزرسانی (upgrade): داده‌های موجود حفظ و فقط جداول/ستون‌های جدید اضافه می‌شود.
 *   - اگر سامانه قبلاً نصب شده باشد (installed.lock موجود)، حالت «بروزرسانی نسخه»
 *     بدون نیاز به فرم دیتابیس با همان .env قبلی اجرا می‌شود.
 *
 *  این فایل مستقل از Laravel اجرا می‌شود تا پیش از ساخت .env هم کار کند.
 */

/* (v5.30) گارد نسخه PHP — با سینتکس PHP 5 تا روی هر هاستی «پارس» شود.
 * بدون این گارد، روی هاست‌های با PHP قدیمی (پیش‌فرض بسیاری از cPanel ها 7.4 است)
 * صفحه سفید یا 500 بدون هیچ توضیحی نمایش داده می‌شد و نصب ناممکن به نظر می‌رسید. */
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    header('Content-Type: text/html; charset=utf-8', true, 503);
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>نسخه PHP هاست قدیمی است</title></head>'
       . '<body style="font-family:Tahoma,Arial;background:#f4f6fb;padding:40px;text-align:center">'
       . '<div style="max-width:640px;margin:0 auto;background:#fff;border:1px solid #dbe3ef;border-radius:12px;padding:28px 32px;text-align:right;line-height:2.2">'
       . '<h2 style="color:#b91c1c;margin-top:0">⚠ نسخه PHP این دامنه قدیمی است</h2>'
       . '<p>نسخه فعلی PHP روی این دامنه/ساب‌دامنه: <b style="direction:ltr">' . PHP_VERSION . '</b> — سامانه به <b>PHP 8.1 یا بالاتر</b> نیاز دارد (پیشنهاد: 8.2).</p>'
       . '<p><b>راه حل:</b> در کنترل‌پنل هاست، بخش «Select PHP Version» (cPanel) یا «PHP Version Selector» (DirectAdmin) نسخه PHP همین دامنه/ساب‌دامنه را روی 8.2 بگذارید و این صفحه را دوباره باز کنید.</p>'
       . '</div></body></html>';
    exit;
}

error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
session_start();

$BASE = dirname(__DIR__);
$LOCK = $BASE . '/storage/installed.lock';

/* 🧹 (v5.59) پاک‌سازی کش‌های bootstrap نسخه قبلی — قبل از هر بوت لاراول در این ویزارد.
 * اکسترکت ZIP روی نسخه قبلی (cPanel = ادغام) کش‌های config/services/packages قدیمی را
 * باقی می‌گذارد → بوت (migrate/upgrade) با Fatal error 500 می‌شکست. */
require $BASE . '/bootstrap/clear-stale-cache.php';

/* 🩺 (v5.48) ساخت پوشه‌های حیاتی «پیش از» بوت لاراول و config:cache —
 * پوشه‌های خالی در آپلود ZIP/FTP جا می‌مانند و realpath کش‌شده false می‌شد (صفحه سفید بعد از ورود) */
foreach (array('/storage/framework/cache/data', '/storage/framework/sessions', '/storage/framework/views',
               '/storage/logs', '/storage/app/mpdf-tmp', '/bootstrap/cache') as $d) {
    if (!is_dir($BASE . $d)) { @mkdir($BASE . $d, 0755, true); }
}

$step = (int)($_GET['step'] ?? 1);
$mode = $_GET['mode'] ?? '';
$errors = [];

/* نسخه پکیج — از version.txt ریشه (منبع: config/version.php هنگام ساخت ZIP) */
function packageVersion(string $base): string
{
    $f = $base . '/version.txt';
    if (is_file($f)) { $v = trim((string)file_get_contents($f)); if ($v !== '') return $v; }
    return '—';
}
$fa = function ($n) { return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string)$n); };


/* ---------------- تشخیص خودکار و دقیق آدرس محل نصب ---------------- */
function detectBaseUrl(): string
{
    // پروتکل: HTTPS مستقیم یا پشت reverse-proxy (X-Forwarded-Proto)
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
          || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $https ? 'https' : 'http';

    // هاست (شامل پورت در صورت غیراستاندارد)
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';

    // مسیر زیرپوشه: مسیر اسکریپت منهای /install.php و منهای /public
    // مثال‌ها:
    //   /install.php                    → ""          (ریشه دامنه، DocumentRoot=public)
    //   /crm/install.php                → /crm        (زیرپوشه با .htaccess ریشه)
    //   /crm/public/install.php         → /crm        (دسترسی مستقیم به public)
    //   /public/install.php             → ""          (ریشه با public در URL)
    $script = $_SERVER['SCRIPT_NAME'] ?? '/install.php';
    $path = preg_replace('#/install\.php$#', '', $script);
    $path = preg_replace('#/public$#', '', $path);
    $path = rtrim($path, '/');

    return $scheme . '://' . $host . $path;
}

/* ---------------- تشخیص خودکار پورت دیتابیس ---------------- */
function detectDbPort(): array
{
    // پورت‌های رایج MySQL/MariaDB روی هاست‌های ایرانی
    $candidates = [3306, 3307, 3308, 33060];
    foreach (['127.0.0.1', 'localhost'] as $host) {
        foreach ($candidates as $port) {
            $fp = @fsockopen($host, $port, $errno, $errstr, 0.4);
            if ($fp) { fclose($fp); return [$port, "پورت $port روی $host شناسایی شد ✓"]; }
        }
    }
    return [3306, 'پورت فعالی شناسایی نشد — پیش‌فرض 3306 قرار گرفت'];
}

/* ---------------- اجرای بروزرسانی روی نصب موجود (installed.lock) ---------------- */
if (file_exists($LOCK) && file_exists($BASE . '/.env')) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'upgrade-existing') {
        try {
            require $BASE . '/vendor/autoload.php';
            $app = require $BASE . '/bootstrap/app.php';
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $kernel->call('config:clear');
            $kernel->call('migrate', ['--force' => true]);   // فقط مایگریشن‌های جدید — داده‌ها حفظ می‌شوند
            $kernel->call('db:seed', ['--class' => 'Database\\Seeders\\EssentialSeeder', '--force' => true]); // firstOrCreate — بدون بازنویسی
            $kernel->call('view:clear');
            try { $kernel->call('storage:link'); } catch (Throwable $e) {}
            // ⚡ شتاب v5.7: پیش‌کامپایل کانفیگ و ویوها (سریع‌ترین بارگذاری روی هاست)
            try { $kernel->call('config:cache'); } catch (Throwable $e) {}
            try { $kernel->call('view:cache'); } catch (Throwable $e) {}

            // به‌روزرسانی نسخه در فایل قفل
            $lockData = json_decode((string)@file_get_contents($LOCK), true) ?: [];
            $lockData['upgraded_at'] = date('c');
            $lockData['version'] = packageVersion($BASE);
            file_put_contents($LOCK, json_encode($lockData, JSON_UNESCAPED_UNICODE));

            $_SESSION['upgrade_done'] = true;
            header('Location: install.php?mode=upgraded');
            exit;
        } catch (Throwable $e) {
            $errors[] = 'خطا در بروزرسانی: ' . $e->getMessage();
        }
    }

    /* 🆕 (v5.59) نصب تازه روی بقایای نصب قبلی — بدون نیاز به حذف دستی فایل از هاست.
     * کاربر cPanel معمولاً نمی‌داند installed.lock کجاست؛ این دکمه با تایید صریح،
     * قفل نصب و کش‌های bootstrap را پاک می‌کند و ویزارد از گام ۱ شروع می‌شود.
     * (پاک‌سازی دیتابیس همچنان فقط در خود ویزارد با install_mode=fresh + تیک تایید) */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'fresh-reset') {
        if (!isset($_POST['confirm_reset']) || $_POST['confirm_reset'] !== '1') {
            $errors[] = 'برای شروع نصب تازه، تیک تایید را بزنید.';
        } else {
            @unlink($LOCK);
            foreach (array('config.php', 'services.php', 'packages.php', 'routes-v7.php', 'events.php') as $f) {
                @unlink($BASE . '/bootstrap/cache/' . $f);
            }
            $_SESSION = array();
            header('Location: install.php');
            exit;
        }
    }

    if ($mode === 'upgraded' && isset($_SESSION['upgrade_done'])) {
        $screen = 'upgraded';
    } else {
        $screen = 'locked'; // پیشنهاد بروزرسانی نسخه
    }
} else {
    $screen = 'wizard';
}

/* ---------------- گام ۱: بررسی پیش‌نیازها ---------------- */
function checkRequirements(string $base): array {
    $checks = [];
    $checks[] = ['نسخه PHP >= 8.1', version_compare(PHP_VERSION, '8.1.0', '>='), 'نسخه فعلی: ' . PHP_VERSION];
    foreach (['mbstring', 'xml', 'curl', 'zip', 'gd', 'ctype', 'json', 'openssl', 'fileinfo'] as $ext) {
        $checks[] = ["اکستنشن $ext", extension_loaded($ext), extension_loaded($ext) ? 'فعال' : 'در هاست فعال کنید'];
    }
    $checks[] = ['درایور PDO MySQL یا SQLite', extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'),
                 implode('، ', array_filter([extension_loaded('pdo_mysql') ? 'MySQL' : null, extension_loaded('pdo_sqlite') ? 'SQLite' : null])) ?: 'هیچ‌کدام فعال نیست'];
    $checks[] = ['پوشه vendor (کتابخانه‌ها)', is_dir($base . '/vendor') && file_exists($base . '/vendor/autoload.php'), 'همراه پکیج ZIP ارائه شده'];
    foreach (['storage', 'storage/framework', 'storage/logs', 'bootstrap/cache', 'database'] as $dir) {
        $writable = is_dir($base . '/' . $dir) && is_writable($base . '/' . $dir);
        $checks[] = ["قابل نوشتن بودن $dir", $writable, $writable ? 'OK' : "chmod -R 775 $dir"];
    }
    return $checks;
}

/* ---------------- پاک‌سازی کامل دیتابیس (نصب از اول) ---------------- */
function wipeDatabase(PDO $pdo, string $driver): int
{
    $dropped = 0;
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $t) { $pdo->exec("DROP TABLE IF EXISTS `$t`"); $dropped++; }
        $views = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($views as $v) { $pdo->exec("DROP VIEW IF EXISTS `$v`"); }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    } else { // sqlite
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $t) { $pdo->exec("DROP TABLE IF EXISTS \"$t\""); $dropped++; }
    }
    return $dropped;
}

/* ---------------- شمارش جداول موجود (برای تشخیص دیتابیس غیرخالی) ---------------- */
function countExistingTables(PDO $pdo, string $driver): int
{
    if ($driver === 'mysql') return count($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    return count($pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN));
}

/* ---------------- گام ۲→۳: پردازش نصب ---------------- */
if ($screen === 'wizard' && $_SERVER['REQUEST_METHOD'] === 'POST' && $step === 3) {
    $installMode = $_POST['install_mode'] ?? 'fresh'; // fresh | upgrade
    $dbType = $_POST['db_type'] ?? 'sqlite';
    $appUrl = rtrim(trim($_POST['app_url'] ?? ''), '/');
    $company = trim($_POST['company'] ?? 'شرکت فن آوران دریا');
    $adminName = trim($_POST['admin_name'] ?? '');
    $adminMobile = preg_replace('/\D/', '', str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], $_POST['admin_mobile'] ?? ''));
    if (strpos($adminMobile, '98') === 0) $adminMobile = '0' . substr($adminMobile, 2);
    if ($adminMobile && strpos($adminMobile, '0') !== 0) $adminMobile = '0' . $adminMobile;
    $adminCode = trim($_POST['admin_code'] ?? '1');
    $adminNational = preg_replace('/\D/', '', $_POST['admin_national'] ?? '');
    $adminPassword = $_POST['admin_password'] ?? '';

    // در حالت بروزرسانی، مشخصات مدیر اختیاری است (حساب‌های موجود حفظ می‌شوند)
    $needAdmin = ($installMode === 'fresh');
    if ($needAdmin) {
        if (!$adminName) $errors[] = 'نام مدیر الزامی است.';
        if (strlen($adminMobile) !== 11) $errors[] = 'شماره موبایل مدیر باید ۱۱ رقم باشد (مثال: 09171234567).';
        if (strlen($adminNational) !== 10) $errors[] = 'کد ملی مدیر باید ۱۰ رقم باشد.';
        if (strlen($adminPassword) < 8) $errors[] = 'رمز عبور مدیر باید حداقل ۸ کاراکتر باشد.';
        if ($adminPassword !== ($_POST['admin_password2'] ?? '')) $errors[] = 'تکرار رمز عبور مطابقت ندارد.';
    }
    // تایید صریح پاک شدن داده‌ها در نصب از اول
    if ($installMode === 'fresh' && empty($_POST['confirm_wipe'])) {
        $errors[] = 'برای «نصب از اول» باید تیک تایید پاک شدن کامل اطلاعات دیتابیس را بزنید.';
    }
    if (!$appUrl) $appUrl = detectBaseUrl();

    /* تست اتصال دیتابیس */
    $dbConfig = []; $pdo = null; $existingTables = 0;
    if (empty($errors)) {
        try {
            if ($dbType === 'mysql') {
                $h = trim($_POST['db_host'] ?? 'localhost');
                $p = trim($_POST['db_port'] ?? '3306');
                $n = trim($_POST['db_name'] ?? '');
                $u = trim($_POST['db_user'] ?? '');
                $pw = $_POST['db_pass'] ?? '';
                if (!$n || !$u) throw new Exception('نام دیتابیس و نام کاربری الزامی است.');
                $pdo = new PDO("mysql:host=$h;port=$p;dbname=$n;charset=utf8mb4", $u, $pw, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
                $dbConfig = ['DB_CONNECTION' => 'mysql', 'DB_HOST' => $h, 'DB_PORT' => $p, 'DB_DATABASE' => $n, 'DB_USERNAME' => $u, 'DB_PASSWORD' => $pw];
                $existingTables = countExistingTables($pdo, 'mysql');
            } else {
                $sqliteFile = $BASE . '/database/database.sqlite';
                if ($installMode === 'fresh' && file_exists($sqliteFile)) {
                    // نصب از اول: فایل SQLite قبلی به‌کل کنار گذاشته می‌شود
                    @rename($sqliteFile, $sqliteFile . '.old-' . date('Ymd-His'));
                }
                if (!file_exists($sqliteFile)) touch($sqliteFile);
                $pdo = new PDO('sqlite:' . $sqliteFile);
                $dbConfig = ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $sqliteFile];
                $existingTables = countExistingTables($pdo, 'sqlite');
            }

            // نصب از اول روی MySQL غیرخالی → پاک‌سازی کامل جداول
            if ($installMode === 'fresh' && $dbType === 'mysql' && $existingTables > 0) {
                wipeDatabase($pdo, 'mysql');
            }
            // بروزرسانی روی دیتابیس خالی معنا ندارد → هشدار و ادامه مثل نصب تازه (بدون پاک‌سازی)
            if ($installMode === 'upgrade' && $existingTables === 0) {
                $errors[] = 'دیتابیس انتخابی خالی است — چیزی برای بروزرسانی وجود ندارد. حالت «نصب از اول» را انتخاب کنید یا اطلاعات دیتابیس قبلی را وارد نمایید.';
            }
        } catch (Throwable $e) {
            $errors[] = 'خطای اتصال دیتابیس: ' . $e->getMessage();
        }
    }

    /* ساخت .env و اجرای نصب/بروزرسانی */
    if (empty($errors)) {
        try {
            // 1) ساخت .env (در بروزرسانی: کلید APP_KEY قبلی در صورت وجود حفظ می‌شود تا هش‌ها و لینک‌ها معتبر بمانند)
            $key = 'base64:' . base64_encode(random_bytes(32));
            if ($installMode === 'upgrade' && file_exists($BASE . '/.env')) {
                $oldEnv = (string)file_get_contents($BASE . '/.env');
                if (preg_match('/^APP_KEY=(.+)$/m', $oldEnv, $m) && trim($m[1])) $key = trim($m[1]);
            }
            /* (v5.34) کوت امن مقادیر .env — رفع ریشه‌ای خطای 1045 پس از اتصال موفق ویزارد:
             * پسوردهای هاست‌های cPanel اغلب #، $، \ یا کوتیشن دارند؛ بدون کوت، پارسر env
             * همه‌چیز بعد از # را «کامنت» می‌خواند → پسورد بریده → Access denied در migrate.
             * قاعده phpdotenv: داخل "..." فقط \ و " باید escape شوند (راستی‌آزمایی‌شده). */
            $envQuote = function ($v): string {
                return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string)$v) . '"';
            };
            $env = [
                'APP_NAME=' . $envQuote($company),
                'APP_ENV=production', 'APP_KEY=' . $key, 'APP_DEBUG=false',
                // آدرس همیشه داخل کوتیشن — زیرپوشه‌های دارای فاصله/کاراکتر فارسی هم مشکلی ایجاد نکنند
                'APP_URL=' . $envQuote($appUrl), 'APP_LOCALE=fa', 'APP_FALLBACK_LOCALE=fa', 'APP_FAKER_LOCALE=fa_IR',
                'APP_MAINTENANCE_DRIVER=file', 'BCRYPT_ROUNDS=12',
                'LOG_CHANNEL=daily', 'LOG_LEVEL=error',
                'SESSION_DRIVER=file', 'SESSION_LIFETIME=480',
                'QUEUE_CONNECTION=sync', 'CACHE_STORE=file', 'FILESYSTEM_DISK=local',
            ];
            foreach ($dbConfig as $k => $v) {
                // همه مقادیر دیتابیس (خصوصاً DB_PASSWORD با #/$/\/کوتیشن) همیشه کوت امن می‌شوند
                $env[] = $k . '=' . $envQuote($v);
            }
            file_put_contents($BASE . '/.env', implode("\n", $env) . "\n");

            // 2) بوت لاراول و اجرای مایگریشن + سیدر + لینک استوریج
            require $BASE . '/vendor/autoload.php';
            $app = require $BASE . '/bootstrap/app.php';
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

            $kernel->call('config:clear');
            $kernel->call('migrate', ['--force' => true]);
            $kernel->call('db:seed', ['--class' => 'Database\\Seeders\\EssentialSeeder', '--force' => true]);

            // محتوای کامل دمو (در صورت انتخاب کاربر): ۲۷ پرسنل + ۲۴ دستگاه + باسکول +
            // حضورغیاب + گردش‌های تایید + حساب‌های دمو + چت + GPS + بازرگانی + انبار + تعطیلات
            $withDemo = !empty($_POST['with_demo']) && $installMode === 'fresh';
            if ($withDemo) {
                @set_time_limit(300);
                $kernel->call('db:seed', ['--class' => 'Database\\Seeders\\DemoDataSeeder', '--force' => true]);
            }

            try { $kernel->call('storage:link'); } catch (Throwable $e) { /* روی برخی هاست‌ها symlink بسته است */ }

            // ⚡ شتاب v5.7: پیش‌کامپایل کانفیگ و ویوها — بارگذاری اول هر صفحه چند برابر سریع‌تر
            try { $kernel->call('config:cache'); } catch (Throwable $e) {}
            try { $kernel->call('view:cache'); } catch (Throwable $e) {}

            // 3) ساخت پرونده پرسنلی مدیر + کاربر ادمین (فقط نصب از اول؛ در بروزرسانی حساب‌های قبلی حفظ می‌شوند)
            if ($installMode === 'fresh') {
                $parts = preg_split('/\s+/', $adminName, 2);
                // اگر پرسنل با این کد ملی از محتوای دمو موجود است، پرونده و عنوان شغلی او دست نمی‌خورد
                $personnel = \App\Models\Personnel::where('national_code', $adminNational)->first();
                if (!$personnel) {
                    $dept = \App\Models\Department::firstOrCreate(['name' => 'مدیریت']);
                    $title = \App\Models\JobTitle::firstOrCreate(['name' => 'مدیرعامل'], ['department_id' => $dept->id]);
                    $personnel = \App\Models\Personnel::create([
                        'national_code' => $adminNational,
                        'code' => $adminCode, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? '',
                        'phone' => $adminMobile, 'gender' => 'male', 'marital_status' => 'single',
                        'department_id' => $dept->id, 'job_title_id' => $title->id, 'status' => 'active',
                    ]);
                }
                \App\Models\User::updateOrCreate(
                    ['mobile' => $adminMobile],
                    [
                        'name' => $adminName,
                        'email' => 'admin@' . parse_url($appUrl, PHP_URL_HOST),
                        'password' => \Illuminate\Support\Facades\Hash::make($adminPassword),
                        'password_enabled' => true,
                        'otp_enabled' => true,
                        'personnel_id' => $personnel->id,
                        'role_id' => ($adminRole = \App\Models\Role::where('key', 'admin')->first()) ? $adminRole->id : null,
                        'mobile_verified_at' => now(), 'is_active' => true,
                        'approval_status' => 'approved', 'approved_at' => now(),
                    ]
                );
            }

            // 4) قفل نصب
            file_put_contents($LOCK, json_encode([
                'installed_at' => date('c'), 'version' => packageVersion($BASE), 'mode' => $installMode,
                'db' => $dbConfig['DB_CONNECTION'], 'admin' => $adminMobile ?: '(حفظ‌شده از قبل)',
            ], JSON_UNESCAPED_UNICODE));

            $_SESSION['install_done'] = ['mobile' => $adminMobile, 'url' => $appUrl, 'mode' => $installMode, 'demo' => $withDemo ?? false];
            header('Location: install.php?step=4');
            exit;
        } catch (Throwable $e) {
            @unlink($BASE . '/.env');
            $errors[] = 'خطا در نصب: ' . $e->getMessage();
            $step = 2;
        }
    } else {
        $step = 2;
    }
}

/* اجازه نمایش صفحه پایان پس از نصب موفق حتی با وجود قفل */
if ($screen === 'locked' && $step === 4 && isset($_SESSION['install_done'])) $screen = 'wizard';

$checks = ($screen === 'wizard' && $step === 1) ? checkRequirements($BASE) : [];
$allOk = ($screen === 'wizard' && $step === 1) ? !in_array(false, array_column($checks, 1)) : true;
$done = $_SESSION['install_done'] ?? null;
[$detectedPort, $portNote] = ($screen === 'wizard' && $step === 2) ? detectDbPort() : [3306, ''];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نصب CRM فن آوران دریا</title>
<style>
  :root { --navy:#1e3a5f; --accent:#c9a227; --border:#e2e8f0; --muted:#718096; --green:#276749; --red:#c53030; }
  * { margin:0; padding:0; box-sizing:border-box; font-family: Vazirmatn, Tahoma, sans-serif; }
  body { background: linear-gradient(135deg, #16283f, #1e3a5f 60%, #2c5282); min-height:100vh; padding:30px 15px; }
  .wrap { max-width:640px; margin:0 auto; }
  .head { background:var(--navy); color:#fff; border-radius:14px 14px 0 0; padding:26px; text-align:center; }
  .head h1 { font-size:20px; } .head p { font-size:12.5px; color:#a7bcd6; margin-top:6px; }
  .steps { display:flex; background:#162d4a; }
  .steps div { flex:1; text-align:center; padding:11px; font-size:12px; color:#7d93af; border-bottom:3px solid transparent; }
  .steps .on { color:#fff; border-bottom-color:var(--accent); font-weight:700; }
  .card { background:#fff; padding:26px; border-radius:0 0 14px 14px; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  h2 { font-size:16px; color:var(--navy); margin-bottom:16px; }
  table { width:100%; border-collapse:collapse; font-size:13px; }
  td, th { padding:9px 10px; border-bottom:1px solid var(--border); text-align:right; }
  .ok { color:var(--green); font-weight:700; } .bad { color:var(--red); font-weight:700; }
  label { display:block; font-size:12.5px; color:var(--muted); margin:12px 0 5px; font-weight:600; }
  input, select { width:100%; padding:11px 13px; border:1px solid var(--border); border-radius:8px; font-family:inherit; font-size:14px; }
  .btn { display:inline-block; margin-top:20px; padding:13px 34px; border:none; border-radius:8px; background:var(--accent); color:#1a202c; font-weight:800; font-size:15px; cursor:pointer; font-family:inherit; text-decoration:none; }
  .btn-gray { background:#edf2f7; color:var(--navy); }
  .btn-red { background:#fde8e8; color:var(--red); }
  .alert { padding:12px 15px; border-radius:8px; margin-bottom:14px; font-size:13px; line-height:1.9; }
  .a-err { background:#fde8e8; color:var(--red); } .a-ok { background:#e6f4ea; color:var(--green); }
  .a-warn { background:#fefce8; color:#854d0e; border:1px solid #fde68a; }
  .row { display:flex; gap:10px; } .row > div { flex:1; }
  .note { font-size:12px; color:var(--muted); line-height:1.9; margin-top:6px; }
  .final { text-align:center; padding:20px 0; }
  .final .icon { font-size:60px; }
  code { background:#f4f6f9; padding:2px 7px; border-radius:5px; direction:ltr; display:inline-block; font-size:12px; }
  .mode-box { display:flex; gap:10px; margin-top:8px; }
  .mode-box label { flex:1; margin:0; border:2px solid var(--border); border-radius:10px; padding:14px; cursor:pointer; font-weight:400; transition:.15s; }
  .mode-box label.sel { border-color:var(--accent); background:#fffbeb; }
  .mode-box .t { font-weight:800; font-size:14px; color:var(--navy); display:block; margin-bottom:5px; }
  .mode-box .d { font-size:11.5px; color:var(--muted); line-height:1.8; }
  .mode-box input { width:auto; display:none; }
  @media (max-width:640px) {
    body { padding:14px 8px; }
    .card { padding:18px 14px; }
    .row { flex-direction:column; gap:0; }
    .mode-box { flex-direction:column; }
    input, select { font-size:16px; padding:12px 13px; }
    .btn { width:100%; text-align:center; margin-top:12px; }
    .steps div { font-size:10.5px; padding:9px 4px; }
    table { font-size:11.5px; } td, th { padding:7px 6px; }
    .head img { max-width:190px !important; }
  }
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <?php if (file_exists(__DIR__ . '/assets/logo/logo-name-600.png')): ?>
    <img src="assets/logo/logo-name-600.png" alt="لوگو" style="max-width:250px;max-height:80px;object-fit:contain;margin-bottom:10px">
    <?php endif; ?>
    <h1>نصب سامانه CRM فن آوران دریا</h1>
    <p>نصب آسان در ۳ گام — کمتر از ۵ دقیقه</p>
  </div>

<?php if ($screen === 'locked'): ?>
  <div class="card" style="border-radius:0 0 14px 14px">
    <?php foreach ($errors as $e): ?><div class="alert a-err">✗ <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
    <h2>🔄 سامانه قبلاً نصب شده است — بروزرسانی نسخه</h2>
    <div class="alert a-ok">
      این سامانه روی این هاست نصب و فعال است. اگر فایل‌های نسخه جدید را روی هاست کپی کرده‌اید،
      با دکمه زیر <strong>بروزرسانی</strong> را اجرا کنید:
      جداول و امکانات جدید به دیتابیس اضافه می‌شود و <strong>تمام داده‌های فعلی شما دست‌نخورده باقی می‌ماند</strong>.
    </div>
    <form method="POST" action="install.php?mode=upgrade-existing" onsubmit="return confirm('بروزرسانی سامانه اجرا شود؟ (داده‌های شما حفظ می‌شود)')">
      <button class="btn">🔄 اجرای بروزرسانی (حفظ داده‌ها)</button>
      <a class="btn btn-gray" href="<?= htmlspecialchars(detectBaseUrl()) ?>/">انصراف — ورود به سامانه</a>
    </form>
    <hr style="margin:18px 0;border:none;border-top:1px dashed #cbd5e1">
    <h2 style="font-size:15px">🆕 نصب تازه از صفر (روی بقایای نصب قبلی)</h2>
    <div class="alert a-warn" style="background:#fdf3e3;border:1px solid #e9c46a">
      اگر می‌خواهید سامانه را <strong>کاملاً از اول</strong> نصب کنید (مثلاً نصب قبلی خراب شده)، از دکمه زیر استفاده کنید.
      قفل نصب و کش‌های نسخه قبلی پاک می‌شود و ویزارد از گام ۱ شروع خواهد شد —
      پاک‌شدن دیتابیس فقط در خود ویزارد و با تیک تایید جداگانه انجام می‌گیرد.
    </div>
    <form method="POST" action="install.php?mode=fresh-reset" onsubmit="return confirm('نصب تازه شروع شود؟ (قفل نصب قبلی برداشته می‌شود)')">
      <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin-bottom:10px">
        <input type="checkbox" name="confirm_reset" value="1"> می‌دانم که می‌خواهم نصب را از ابتدا شروع کنم
      </label>
      <button class="btn btn-gray">🆕 شروع نصب تازه</button>
    </form>
    <div class="note" style="margin-top:14px">
      💡 نکته مهم cPanel: «Extract» کردن ZIP نسخه جدید روی پوشه قبلی، فایل‌ها را <strong>ادغام</strong> می‌کند نه جایگزین —
      این ویزارد کش‌های بجامانده نسخه قبلی را خودکار پاک می‌کند (v5.59)؛ برای تمیزترین نتیجه می‌توانید قبل از اکسترکت،
      پوشه‌های <code>vendor</code> و <code>bootstrap/cache</code> قدیمی را حذف کنید.
    </div>
  </div>

<?php elseif ($screen === 'upgraded'): ?>
  <div class="card" style="border-radius:0 0 14px 14px">
    <div class="final">
      <div class="icon">✅</div>
      <h2 style="margin:12px 0">بروزرسانی با موفقیت انجام شد!</h2>
      <div class="alert a-ok" style="text-align:right">
        جداول و امکانات نسخه جدید به سامانه اضافه شد و تمام داده‌های قبلی شما حفظ گردید.
        حساب‌های کاربری، پرسنل، گزارش‌ها و تنظیمات همگی سر جای خود هستند.
      </div>
      <a class="btn" href="<?= htmlspecialchars(detectBaseUrl()) ?>/login">ورود به سامانه ←</a>
    </div>
  </div>

<?php else: ?>
  <div class="steps">
    <div class="<?= $step === 1 ? 'on' : '' ?>">۱ — بررسی سرور</div>
    <div class="<?= $step === 2 || $step === 3 ? 'on' : '' ?>">۲ — نوع نصب، دیتابیس و مدیر</div>
    <div class="<?= $step === 4 ? 'on' : '' ?>">۳ — پایان نصب</div>
  </div>
  <div class="card">

  <?php foreach ($errors as $e): ?><div class="alert a-err">✗ <?= htmlspecialchars($e) ?></div><?php endforeach; ?>

  <?php if ($step === 1): ?>
    <h2>گام ۱ — بررسی پیش‌نیازهای سرور</h2>
    <table>
      <tr><th>مورد</th><th>وضعیت</th><th>توضیح</th></tr>
      <?php foreach ($checks as [$name, $ok, $info]): ?>
      <tr><td><?= $name ?></td><td class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?></td><td style="font-size:11.5px;color:var(--muted)"><?= htmlspecialchars($info) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <?php if ($allOk): ?>
      <div class="alert a-ok" style="margin-top:16px">✓ سرور شما تمام پیش‌نیازها را دارد.</div>
      <a class="btn" href="install.php?step=2">ادامه — نوع نصب و دیتابیس ←</a>
    <?php else: ?>
      <div class="alert a-err" style="margin-top:16px">موارد ✗ را برطرف کنید (معمولاً از بخش Select PHP Version در cPanel) و صفحه را رفرش کنید.</div>
      <a class="btn btn-gray" href="install.php?step=1">🔄 بررسی مجدد</a>
    <?php endif; ?>

  <?php elseif ($step === 2): ?>
    <h2>گام ۲ — نوع نصب، دیتابیس و حساب مدیر</h2>
    <form method="POST" action="install.php?step=3" id="installForm">

      <label>نوع نصب را انتخاب کنید *</label>
      <div class="mode-box">
        <label id="mFresh" class="<?= ($_POST['install_mode'] ?? 'fresh') === 'fresh' ? 'sel' : '' ?>">
          <input type="radio" name="install_mode" value="fresh" <?= ($_POST['install_mode'] ?? 'fresh') === 'fresh' ? 'checked' : '' ?> onchange="modeChanged()">
          <span class="t">🆕 نصب از اول (سایت خام)</span>
          <span class="d">نصب کامل و تازه. <strong style="color:var(--red)">تمام جداول و اطلاعات موجود در دیتابیس انتخابی به‌طور کامل پاک می‌شود</strong> و سامانه از صفر راه‌اندازی می‌گردد.</span>
        </label>
        <label id="mUpgrade" class="<?= ($_POST['install_mode'] ?? '') === 'upgrade' ? 'sel' : '' ?>">
          <input type="radio" name="install_mode" value="upgrade" <?= ($_POST['install_mode'] ?? '') === 'upgrade' ? 'checked' : '' ?> onchange="modeChanged()">
          <span class="t">🔄 بروزرسانی نسخه</span>
          <span class="d">نسخه جدید روی <strong>دیتابیس موجود</strong> نصب می‌شود. تمام داده‌ها، کاربران و تنظیمات فعلی <strong style="color:var(--green)">حفظ می‌شود</strong> و فقط جداول و امکانات جدید اضافه می‌گردد.</span>
        </label>
      </div>

      <div id="wipeWarn" class="alert a-warn" style="margin-top:12px;display:block">
        ⚠ <strong>هشدار مهم (فقط برای نصب از اول):</strong> با انتخاب «نصب از اول»، تمام جداول و اطلاعات موجود در دیتابیسی که در پایین وارد می‌کنید
        <strong>برای همیشه پاک می‌شود</strong> و قابل بازگشت نیست. اگر داده مهمی دارید ابتدا از دیتابیس بک‌آپ بگیرید.<br>
        <label id="wipeLabel" style="display:flex;align-items:center;gap:10px;margin-top:10px;font-weight:800;color:#854d0e;cursor:pointer;background:#fff7d6;border:2px dashed #d4a017;border-radius:8px;padding:12px">
          <input type="checkbox" name="confirm_wipe" value="1" style="width:22px;height:22px;flex-shrink:0;accent-color:#c53030" <?= !empty($_POST['confirm_wipe']) ? 'checked' : '' ?>>
          <span>✅ می‌دانم و تایید می‌کنم که تمام اطلاعات دیتابیس پاک شود. (تیک این گزینه برای «نصب از اول» الزامی است)</span>
        </label>
      </div>

      <label>نوع دیتابیس</label>
      <select name="db_type" id="dbType" onchange="document.getElementById('mysqlBox').style.display = this.value==='mysql' ? '' : 'none'">
        <option value="mysql" <?= ($_POST['db_type'] ?? 'mysql') === 'mysql' ? 'selected' : '' ?>>MySQL (پیشنهادی برای هاست)</option>
        <option value="sqlite" <?= ($_POST['db_type'] ?? '') === 'sqlite' ? 'selected' : '' ?>>SQLite (بدون نیاز به ساخت دیتابیس)</option>
      </select>

      <div id="mysqlBox">
        <div class="row">
          <div><label>هاست دیتابیس</label><input name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost') ?>" style="direction:ltr"></div>
          <div>
            <label>پورت (تشخیص خودکار)</label>
            <input name="db_port" value="<?= htmlspecialchars($_POST['db_port'] ?? (string)$detectedPort) ?>" style="direction:ltr">
            <div class="note" style="margin-top:3px">🔍 <?= htmlspecialchars($portNote) ?></div>
          </div>
        </div>
        <label>نام دیتابیس</label><input name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" style="direction:ltr" placeholder="username_crm">
        <div class="row">
          <div><label>نام کاربری</label><input name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" style="direction:ltr"></div>
          <div><label>رمز عبور</label><input name="db_pass" type="password" value="<?= htmlspecialchars($_POST['db_pass'] ?? '') ?>" style="direction:ltr"></div>
        </div>
        <div class="note">💡 دیتابیس را از cPanel ← MySQL Databases بسازید و کاربر را با ALL PRIVILEGES به آن متصل کنید.</div>
      </div>

      <div id="adminBox">
        <hr style="margin:20px 0;border:none;border-top:1px dashed var(--border)">
        <h2 id="adminTitle">مشخصات مدیر سامانه (مدیر CRM)</h2>
        <div id="adminUpgradeNote" class="note" style="display:none;margin-bottom:8px">
          🔄 در حالت بروزرسانی، حساب‌های کاربری موجود حفظ می‌شوند و نیازی به وارد کردن مشخصات مدیر نیست.
        </div>
        <div id="adminFields">
          <label>نام و نام خانوادگی *</label><input name="admin_name" value="<?= htmlspecialchars($_POST['admin_name'] ?? '') ?>">
          <div class="row">
            <div><label>شماره موبایل * (برای ورود OTP)</label><input name="admin_mobile" value="<?= htmlspecialchars($_POST['admin_mobile'] ?? '') ?>" style="direction:ltr;text-align:center" placeholder="09171234567"></div>
            <div><label>کد ملی *</label><input name="admin_national" value="<?= htmlspecialchars($_POST['admin_national'] ?? '') ?>" style="direction:ltr;text-align:center" maxlength="10"></div>
          </div>
          <div class="row">
            <div><label>کد پرسنلی</label><input name="admin_code" value="<?= htmlspecialchars($_POST['admin_code'] ?? '1') ?>"></div>
            <div><label>نام شرکت</label><input name="company" value="<?= htmlspecialchars($_POST['company'] ?? 'شرکت فن آوران دریا') ?>"></div>
          </div>
          <div class="row">
            <div><label>رمز عبور مدیر * (حداقل ۸ کاراکتر)</label><input name="admin_password" type="password" style="direction:ltr"></div>
            <div><label>تکرار رمز عبور *</label><input name="admin_password2" type="password" style="direction:ltr"></div>
          </div>
          <div class="note">💡 با تعیین رمز، بلافاصله بعد از نصب می‌توانید با «رمز عبور» وارد شوید — بدون نیاز به پنل پیامک. روش کد پیامکی هم بعد از ثبت کلید پیامک فعال می‌شود.</div>

          <div style="margin-top:16px;background:#eef7ff;border:2px dashed #2c5282;border-radius:10px;padding:14px">
            <label style="display:flex;align-items:flex-start;gap:10px;margin:0;font-weight:800;color:#1e3a5f;cursor:pointer">
              <input type="checkbox" name="with_demo" value="1" style="width:22px;height:22px;flex-shrink:0;margin-top:2px" <?= !empty($_POST['with_demo']) ? 'checked' : '' ?>>
              <span>🎁 نصب همراه با محتوای کامل دمو (پیشنهادی برای آشنایی با سامانه)</span>
            </label>
            <div class="note" style="margin-top:8px;margin-right:32px">
              شامل: ۲۷ پرسنل واقعی با شیفت‌های الف/ب/پ · ۲۴ دستگاه کارخانه با مشخصات فنی ·
              ۳۰ قبض باسکول و صیادان/رانندگان · حضور و غیاب نمونه · گردش‌های تایید مرخصی/مساعده/وام ·
              ۴ حساب کاربری دمو (رمز همه: <code>Demo@1234</code>) · گروه‌های چت · سایت‌های GPS جاسک و شیراز ·
              مشتری و صورتجلسه حمل نمونه · تامین‌کننده و انبار · تعطیلات رسمی سال
            </div>
          </div>
        </div>
      </div>

      <label>آدرس دقیق محل نصب (تشخیص خودکار — در صورت نیاز اصلاح کنید)</label>
      <input name="app_url" value="<?= htmlspecialchars($_POST['app_url'] ?? detectBaseUrl()) ?>" style="direction:ltr">
      <div class="note">🔍 دامنه، زیردامنه و زیرپوشه به‌طور خودکار شناسایی شد: <code><?= htmlspecialchars(detectBaseUrl()) ?></code><br>
      💡 اگر در زیرپوشه (مثلاً <code>localhost/crm</code>) نصب می‌کنید، فایل <code>.htaccess</code> ریشه پکیج به‌طور خودکار آدرس بدون <code>/public</code> را فعال می‌کند.</div>

      <button class="btn" id="submitBtn">🚀 نصب سامانه</button>
    </form>
    <script>
      function modeChanged() {
        var fresh = document.querySelector('input[name=install_mode][value=fresh]').checked;
        document.getElementById('mFresh').classList.toggle('sel', fresh);
        document.getElementById('mUpgrade').classList.toggle('sel', !fresh);
        var ww = document.getElementById('wipeWarn');
        ww.style.opacity = fresh ? '1' : '.35';
        ww.querySelector('input[name=confirm_wipe]').disabled = !fresh;
        document.getElementById('adminFields').style.display = fresh ? '' : 'none';
        document.getElementById('adminUpgradeNote').style.display = fresh ? 'none' : '';
        document.getElementById('submitBtn').textContent = fresh ? '🚀 نصب سامانه (پاک‌سازی دیتابیس)' : '🔄 بروزرسانی سامانه (حفظ داده‌ها)';
      }
      document.getElementById('mysqlBox').style.display = document.getElementById('dbType').value === 'mysql' ? '' : 'none';
      modeChanged();
      document.getElementById('installForm').addEventListener('submit', function (e) {
        var fresh = document.querySelector('input[name=install_mode][value=fresh]').checked;
        if (fresh && !confirm('⚠ هشدار نهایی:\nتمام اطلاعات موجود در دیتابیس انتخابی پاک خواهد شد!\nآیا مطمئن هستید؟')) e.preventDefault();
      });
    </script>

  <?php elseif ($step === 4 && $done): ?>
    <div class="final">
      <div class="icon">🎉</div>
      <h2 style="margin:12px 0"><?= ($done['mode'] ?? 'fresh') === 'upgrade' ? 'بروزرسانی با موفقیت انجام شد!' : 'نصب با موفقیت انجام شد!' ?></h2>
      <table style="text-align:right">
        <tr><td>آدرس سامانه</td><td><code><?= htmlspecialchars($done['url']) ?></code></td></tr>
        <?php if (($done['mode'] ?? 'fresh') === 'fresh'): ?>
        <tr><td>شماره ورود مدیر</td><td><code><?= htmlspecialchars($done['mobile']) ?></code></td></tr>
        <tr><td>روش ورود</td><td>رمز عبور تعیین‌شده ✓ یا کد پیامکی (پس از ثبت کلید پیامک)</td></tr>
        <?php if (!empty($done['demo'])): ?>
        <tr><td>محتوای دمو</td><td style="font-size:12px">
          ✓ نصب شد — حساب‌های دمو (رمز همه <code>Demo@1234</code>):<br>
          <code>09024561001</code> احسان نادری‌پناه (مدیر CRM + تنخواه‌دار)<br>
          <code>09125137318</code> آرش ابراهیم‌پور (مدیر تولید — تایید نهایی)<br>
          <code>09221785255</code> سمانه کشت‌کار (حسابداری)<br>
          <code>09372611634</code> یوسف دمی‌زاده (پرسنل)
        </td></tr>
        <?php endif; ?>
        <?php else: ?>
        <tr><td>حساب‌های کاربری</td><td>همه حساب‌ها و داده‌های قبلی حفظ شد ✓</td></tr>
        <?php endif; ?>
      </table>
      <div class="alert a-ok" style="margin-top:16px;text-align:right">
        ⚠ <strong>مهم:</strong> تا زمانی که کلید پیامک (کاوه‌نگار/ملی پیامک) را در «درگاه‌های ارسال» ثبت نکرده‌اید، سامانه در حالت دمو کد OTP را روی صفحه نمایش می‌دهد. برای فعال‌سازی این حالت موقتاً در فایل <code>.env</code> مقدار <code>APP_DEBUG=true</code> بگذارید و پس از ثبت کلید پیامک حتماً به <code>false</code> برگردانید.
      </div>
      <a class="btn" href="<?= htmlspecialchars(detectBaseUrl()) ?>/login">ورود به سامانه ←</a>
    </div>
  <?php else: ?>
    <div class="alert a-err">مرحله نامعتبر — <a href="install.php?step=1">شروع مجدد</a></div>
  <?php endif; ?>

  </div>
<?php endif; ?>
  <p style="text-align:center;color:#7d93af;font-size:11px;margin-top:14px">CRM فن آوران دریا — نسخه <?= $fa(packageVersion($BASE)) ?></p>
</div>
</body>
</html>
