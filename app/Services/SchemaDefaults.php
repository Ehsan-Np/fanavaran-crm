<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * ═══════════════════════════════════════════════════════════════
 *  🛡 سپر سراسری «NULL → پیش‌فرض ستون» (v5.29)
 * ═══════════════════════════════════════════════════════════════
 *  ریشه خطای 500 در ثبت رکوردهای جدید:
 *  میدل‌ور ConvertEmptyStringsToNull لاراول، فیلدهای خالی فرم را NULL می‌کند؛
 *  اما بسیاری از ستون‌های عددی/متنی جدول‌ها NOT NULL DEFAULT هستند
 *  (مثل personnel.seniority_daily یا warehouse_items.min_stock).
 *  نتیجه: SQLSTATE[23000] Integrity constraint violation → صفحه 500.
 *
 *  این سرویس یک listener سراسری روی رویداد saving همه مدل‌ها ثبت می‌کند:
 *  هر مقدار NULL که ستونش در دیتابیس NOT NULL و دارای DEFAULT باشد،
 *  به‌طور خودکار به همان مقدار پیش‌فرض جدول تبدیل می‌شود
 *  (خالی گذاشتن فیلد عددی = صفر؛ دقیقاً رفتار مورد انتظار کاربر).
 *
 *  - ساختار ستون‌های هر جدول فقط یک بار در هر درخواست خوانده و کش می‌شود.
 *  - پیش‌فرض‌های عبارتی (CURRENT_TIMESTAMP و ...) هنگام درج حذف می‌شوند
 *    تا خود دیتابیس مقداردهی کند؛ هنگام ویرایش مقدار قبلی حفظ می‌شود.
 *  - پشتیبانی SQLite (PRAGMA) و MySQL/MariaDB (information_schema).
 */
class SchemaDefaults
{
    /** نشانگر «پیش‌فرض عبارتی» — قابل جایگزینی مستقیم نیست */
    public const EXPR = "\0__EXPR__";

    /** کش درون‌درخواستی: connection.table => [column => default] */
    private static array $cache = [];

    /** ثبت listener سراسری — از AppServiceProvider::boot صدا زده می‌شود */
    public static function register(): void
    {
        Event::listen('eloquent.saving: *', function (string $event, array $payload) {
            $model = $payload[0] ?? null;
            if (!$model instanceof \Illuminate\Database\Eloquent\Model) return;
            self::apply($model);
            // هیچ مقداری برنگردان — false ذخیره را لغو می‌کند
        });
    }

    /** اعمال پیش‌فرض‌ها روی مقادیر NULL مدل (پیش از INSERT/UPDATE) */
    public static function apply(\Illuminate\Database\Eloquent\Model $model): void
    {
        try {
            $defaults = self::notNullDefaults($model->getTable(), $model->getConnectionName());
        } catch (\Throwable) {
            return; // جدول ناموجود / اتصال آماده نیست — بی‌اثر
        }
        if (!$defaults) return;

        $attrs = $model->getAttributes();
        foreach ($attrs as $col => $val) {
            if ($val !== null || !array_key_exists($col, $defaults)) continue;
            $def = $defaults[$col];
            if ($def === self::EXPR) {
                if (!$model->exists) {
                    unset($model[$col]);          // درج: دیتابیس خودش مقدار عبارتی را می‌گذارد
                } else {
                    $model->setAttribute($col, $model->getOriginal($col)); // ویرایش: مقدار قبلی
                }
            } else {
                $model->setAttribute($col, $def); // مقدار پیش‌فرض جدول (0، 'active' و ...)
            }
        }
    }

    /**
     * ستون‌های NOT NULL دارای DEFAULT یک جدول
     * @return array<string, string> column => parsed default (یا self::EXPR)
     */
    public static function notNullDefaults(string $table, ?string $connection = null): array
    {
        $connName = $connection ?: (string) config('database.default');
        $key = $connName . '.' . $table;
        if (array_key_exists($key, self::$cache)) return self::$cache[$key];

        $out = [];
        $conn = DB::connection($connection);
        $driver = $conn->getDriverName();

        if ($driver === 'sqlite') {
            foreach ($conn->select('PRAGMA table_info(' . str_replace(['`', '"', "'"], '', $table) . ')') as $c) {
                if ((int) $c->notnull === 1 && $c->dflt_value !== null && strtolower((string) $c->name) !== 'id') {
                    $out[$c->name] = self::parseDefault((string) $c->dflt_value);
                }
            }
        } else { // mysql / mariadb
            $rows = $conn->select(
                "SELECT COLUMN_NAME c, COLUMN_DEFAULT d FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND IS_NULLABLE = 'NO'
                   AND COLUMN_DEFAULT IS NOT NULL AND COLUMN_NAME <> 'id'",
                [$conn->getDatabaseName(), $table]
            );
            foreach ($rows as $c) {
                $out[$c->c] = self::parseDefault((string) $c->d);
            }
        }
        return self::$cache[$key] = $out;
    }

    /** تبدیل مقدار DEFAULT خام دیتابیس به مقدار قابل درج */
    private static function parseDefault(string $raw): string
    {
        $t = trim($raw);
        $upper = strtoupper($t);
        if ($upper === 'NULL') return self::EXPR;
        if ($upper === 'CURRENT_TIMESTAMP' || str_contains($t, '(')) return self::EXPR; // عبارت‌ها
        // رشته کوت‌شده: 'active' یا "active" (MariaDB 10.2.7+ کوت می‌کند؛ MySQL 5.7 نمی‌کند)
        if (strlen($t) >= 2 && (($t[0] === "'" && str_ends_with($t, "'")) || ($t[0] === '"' && str_ends_with($t, '"')))) {
            return str_replace(["''", '\\\''], "'", substr($t, 1, -1));
        }
        return $t; // عدد یا رشته بدون کوت
    }

    /** پاکسازی کش (برای تست‌ها) */
    public static function flush(): void
    {
        self::$cache = [];
    }
}
