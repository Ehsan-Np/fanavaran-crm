<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Config;

/**
 * ═══════════════════════════════════════════════════════════════
 *  DataStore — زیرساخت چند-دیتابیسی (v5.13)
 * ═══════════════════════════════════════════════════════════════
 *  امکان تعریف «۱ تا بی‌نهایت» دیتابیس جانبی و نگاشت هر «حوزه داده»
 *  (چت، GPS، گفتگوی مشتریان، لاگ اعلان‌ها) به یکی از آن‌ها.
 *
 *  معماری:
 *   - تعریف دیتابیس‌ها در جدول app_settings با کلید datastore_connections
 *     (JSON: [{key,label,driver,host,port,database,username,password}...])
 *   - نگاشت حوزه‌ها: datastore_map (JSON: {chat: "conn_key", gps: "..."}).
 *   - هر مدل عضو ترait OnDataStore، اتصال خود را در زمان اجرا از این
 *     سرویس می‌گیرد؛ «default» یعنی همان دیتابیس اصلی (رفتار قبلی).
 *   - مهاجرت خودکار: با انتخاب دیتابیس برای یک حوزه، جدول‌های آن حوزه
 *     در مقصد ساخته می‌شوند (کپی اسکیما) و در صورت انتخاب کاربر،
 *     داده‌های موجود منتقل می‌شوند.
 *
 *  حوزه‌های پشتیبانی‌شده و جدول‌هایشان در SCOPES تعریف شده‌اند.
 */
class DataStore
{
    /** حوزه‌های قابل انتقال و جدول‌های هر حوزه */
    public const SCOPES = [
        'chat' => [
            'label' => 'گفتگوی داخلی (چت پرسنل)',
            'tables' => ['chat_rooms', 'chat_room_members', 'chat_messages', 'chat_message_revisions'],
        ],
        'gps' => [
            'label' => 'ترددهای GPS',
            'tables' => ['gps_checkins'],
        ],
        'cthreads' => [
            'label' => 'صندوق گفتگوی مشتریان',
            'tables' => ['customer_threads', 'customer_thread_messages'],
        ],
        'notifications' => [
            'label' => 'گزارش ارسال پیام‌ها (لاگ اعلان)',
            'tables' => ['notification_logs'],
        ],
    ];

    private static ?array $connections = null;
    private static ?array $map = null;
    private static array $registered = [];

    /** فهرست دیتابیس‌های تعریف‌شده کاربر */
    public static function connections(): array
    {
        if (self::$connections === null) {
            $raw = (string) AppSetting::get('datastore_connections', '');
            self::$connections = $raw ? (json_decode($raw, true) ?: []) : [];
        }
        return self::$connections;
    }

    /** نگاشت حوزه → کلید اتصال (default = دیتابیس اصلی) */
    public static function map(): array
    {
        if (self::$map === null) {
            $raw = (string) AppSetting::get('datastore_map', '');
            self::$map = $raw ? (json_decode($raw, true) ?: []) : [];
        }
        return self::$map;
    }

    /** نام اتصال Laravel برای یک حوزه — 'default' یعنی اتصال اصلی */
    public static function connectionFor(string $scope): ?string
    {
        $key = self::map()[$scope] ?? 'default';
        if ($key === 'default' || $key === '' || $key === null) return null; // اتصال پیش‌فرض
        $conn = collect(self::connections())->firstWhere('key', $key);
        if (!$conn) return null; // اتصال حذف‌شده → بازگشت امن به اصلی
        self::register($conn);
        return 'datastore_' . $key;
    }

    /** ثبت پویا در config: datastore_{key} */
    public static function register(array $conn): string
    {
        $name = 'datastore_' . $conn['key'];
        if (isset(self::$registered[$name])) return $name;

        if (($conn['driver'] ?? 'sqlite') === 'sqlite') {
            // sqlite جانبی داخل storage/app/datastores/
            $path = $conn['database'] ?? '';
            if ($path === '' || $path === null) $path = 'datastores/' . $conn['key'] . '.sqlite';
            if (!str_starts_with($path, '/')) $path = storage_path('app/' . ltrim($path, '/'));
            if (!is_dir(dirname($path))) @mkdir(dirname($path), 0775, true);
            if (!file_exists($path)) @touch($path);
            // FK غیرفعال: جدول‌های والد (پرسنل/سایت‌ها) در دیتابیس اصلی می‌مانند
            Config::set("database.connections.$name", [
                'driver' => 'sqlite', 'database' => $path,
                'prefix' => '', 'foreign_key_constraints' => false,
            ]);
        } else {
            Config::set("database.connections.$name", [
                'driver' => 'mysql',
                'host' => $conn['host'] ?? '127.0.0.1',
                'port' => (string) ($conn['port'] ?? '3306'),
                'database' => $conn['database'] ?? '',
                'username' => $conn['username'] ?? '',
                'password' => $conn['password'] ?? '',
                'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '', 'strict' => true, 'engine' => null,
            ]);
        }
        self::$registered[$name] = true;
        return $name;
    }

    /** تست اتصال یک تعریف دیتابیس */
    public static function test(array $conn): array
    {
        try {
            $name = self::register($conn);
            \DB::connection($name)->select('SELECT 1');
            return ['ok' => true, 'msg' => 'اتصال برقرار شد.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'msg' => mb_substr($e->getMessage(), 0, 200)];
        }
    }

    /**
     * آماده‌سازی حوزه در دیتابیس مقصد: ساخت جدول‌های غایب (کپی اسکیما از اصلی)
     * + انتقال اختیاری داده‌های موجود.
     * @return array{created:int, migrated:int, errors:array}
     */
    public static function provisionScope(string $scope, string $connKey, bool $moveData = false): array
    {
        $tables = self::SCOPES[$scope]['tables'] ?? [];
        $conn = collect(self::connections())->firstWhere('key', $connKey);
        if (!$conn) return ['created' => 0, 'migrated' => 0, 'errors' => ['اتصال یافت نشد']];
        $target = self::register($conn);

        $created = 0; $migrated = 0; $errors = [];
        foreach ($tables as $table) {
            try {
                if (!\Schema::connection($target)->hasTable($table)) {
                    self::copyTableSchema($table, $target);
                    $created++;
                }
                if ($moveData && \Schema::hasTable($table)) {
                    $count = \DB::table($table)->count();
                    if ($count > 0 && \DB::connection($target)->table($table)->count() === 0) {
                        \DB::table($table)->orderBy('id')->chunk(500, function ($rows) use ($target, $table, &$migrated) {
                            $data = array_map(fn ($r) => (array) $r, $rows->all());
                            \DB::connection($target)->table($table)->insert($data);
                            $migrated += count($data);
                        });
                    }
                }
            } catch (\Throwable $e) {
                $errors[] = "$table: " . mb_substr($e->getMessage(), 0, 120);
            }
        }
        return ['created' => $created, 'migrated' => $migrated, 'errors' => $errors];
    }

    /** کپی ساختار جدول از دیتابیس اصلی به مقصد (مستقل از درایور) */
    private static function copyTableSchema(string $table, string $target): void
    {
        $default = config('database.default');
        $driver = config("database.connections.$default.driver");
        $targetDriver = config("database.connections.$target.driver");

        if ($driver === 'sqlite' && $targetDriver === 'sqlite') {
            $ddl = \DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
            if ($ddl && $ddl->sql) {
                // حذف قیدهای FK از DDL (هم inline هم constraint جدا) — والدها در دیتابیس اصلی هستند
                $sql = preg_replace('/,\s*foreign\s+key\s*\([^)]*\)\s*references\s*"[^"]+"\s*\([^)]*\)(\s+on\s+(delete|update)\s+\w+(\s+\w+)?)*/i', '', $ddl->sql);
                $sql = preg_replace('/\s+references\s+"[^"]+"\s*\("[^"]+"\)(\s+on\s+(delete|update)\s+\w+(\s+\w+)?)*/i', '', $sql);
                \DB::connection($target)->statement($sql);
                foreach (\DB::select("SELECT sql FROM sqlite_master WHERE type='index' AND tbl_name = ? AND sql IS NOT NULL", [$table]) as $idx) {
                    try { \DB::connection($target)->statement($idx->sql); } catch (\Throwable) {}
                }
                return;
            }
        }
        if ($driver === 'mysql' && $targetDriver === 'mysql') {
            $row = (array) \DB::selectOne("SHOW CREATE TABLE `$table`");
            $ddl = $row['Create Table'] ?? array_values($row)[1] ?? null;
            if ($ddl) { \DB::connection($target)->statement($ddl); return; }
        }
        // بین‌درایوری (sqlite→mysql یا برعکس): بازسازی ستون‌ها به‌صورت عمومی
        $columns = \Schema::getColumnListing($table);
        \Schema::connection($target)->create($table, function ($t) use ($table, $columns) {
            foreach ($columns as $col) {
                $type = \Schema::getColumnType($table, $col);
                match (true) {
                    $col === 'id' => $t->bigIncrements('id'),
                    in_array($type, ['integer', 'bigint']) => $t->bigInteger($col)->nullable(),
                    in_array($type, ['decimal', 'float', 'double']) => $t->decimal($col, 18, 4)->nullable(),
                    $type === 'boolean' => $t->boolean($col)->nullable(),
                    in_array($type, ['datetime', 'timestamp']) => $t->timestamp($col)->nullable(),
                    $type === 'date' => $t->date($col)->nullable(),
                    $type === 'text' => $t->text($col)->nullable(),
                    default => $t->string($col, 500)->nullable(),
                };
            }
        });
    }

    /** پاک‌سازی کش (پس از ذخیره تنظیمات) */
    public static function flush(): void
    {
        self::$connections = null;
        self::$map = null;
    }
}
