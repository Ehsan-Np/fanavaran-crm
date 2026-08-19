<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Services\DataStore;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * مدیریت دیتابیس‌های جانبی (v5.13) —
 * تعریف ۱ تا بی‌نهایت دیتابیس (SQLite جانبی یا MySQL جدا) و نگاشت
 * حوزه‌های پرحجم (چت/GPS/گفتگوی مشتریان/لاگ اعلان) به آن‌ها،
 * با ساخت خودکار جدول‌ها در مقصد و انتقال اختیاری داده‌های موجود.
 */
class DataStoreController extends Controller
{
    public function index()
    {
        $connections = DataStore::connections();
        $map = DataStore::map();

        // وضعیت هر اتصال + شمار رکورد هر حوزه
        $status = [];
        foreach ($connections as $c) {
            $status[$c['key']] = DataStore::test($c);
        }
        $counts = [];
        foreach (DataStore::SCOPES as $scope => $def) {
            $n = 0;
            foreach ($def['tables'] as $tbl) {
                try {
                    $connName = DataStore::connectionFor($scope);
                    $n += $connName
                        ? \DB::connection($connName)->table($tbl)->count()
                        : \DB::table($tbl)->count();
                } catch (\Throwable) {}
            }
            $counts[$scope] = $n;
        }

        return view('settings.datastores', [
            'connections' => $connections,
            'map' => $map,
            'scopes' => DataStore::SCOPES,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    /** افزودن دیتابیس جدید */
    public function store(Request $r)
    {
        $d = $r->validate([
            'label' => 'required|string|max:100',
            'driver' => 'required|in:sqlite,mysql',
            'host' => 'nullable|string|max:150',
            'port' => 'nullable|integer|min:1|max:65535',
            'database' => 'nullable|string|max:200',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string|max:200',
        ], [], ['label' => 'نام نمایشی']);

        $connections = DataStore::connections();
        $key = Str::slug($d['label'], '_') ?: 'db';
        // یکتاسازی کلید
        $base = $key; $i = 1;
        while (collect($connections)->firstWhere('key', $key)) $key = $base . '_' . (++$i);

        $conn = ['key' => $key, 'label' => $d['label'], 'driver' => $d['driver'],
            'host' => $d['host'] ?? '', 'port' => $d['port'] ?? '', 'database' => $d['database'] ?? '',
            'username' => $d['username'] ?? '', 'password' => $d['password'] ?? ''];

        $test = DataStore::test($conn);
        if (!$test['ok']) return back()->with('err', 'اتصال برقرار نشد: ' . $test['msg'])->withInput();

        $connections[] = $conn;
        AppSetting::set('datastore_connections', json_encode($connections, JSON_UNESCAPED_UNICODE));
        DataStore::flush();
        return back()->with('ok', "دیتابیس «{$d['label']}» با موفقیت تعریف و تست شد.");
    }

    /** حذف تعریف دیتابیس (فقط اگر هیچ حوزه‌ای به آن نگاشت نیست) */
    public function destroy(string $key)
    {
        $map = DataStore::map();
        if (in_array($key, $map, true)) {
            return back()->with('err', 'ابتدا حوزه‌های نگاشت‌شده به این دیتابیس را به «دیتابیس اصلی» برگردانید.');
        }
        $connections = array_values(array_filter(DataStore::connections(), fn ($c) => $c['key'] !== $key));
        AppSetting::set('datastore_connections', json_encode($connections, JSON_UNESCAPED_UNICODE));
        DataStore::flush();
        return back()->with('ok', 'تعریف دیتابیس حذف شد (خود دیتابیس و داده‌هایش دست‌نخورده ماند).');
    }

    /** نگاشت یک حوزه به دیتابیس + آماده‌سازی (اسکیما و انتقال اختیاری) */
    public function assign(Request $r)
    {
        $d = $r->validate([
            'scope' => 'required|in:' . implode(',', array_keys(DataStore::SCOPES)),
            'connection' => 'required|string',
            'move_data' => 'nullable|boolean',
        ]);

        $map = DataStore::map();

        if ($d['connection'] === 'default') {
            $map[$d['scope']] = 'default';
            AppSetting::set('datastore_map', json_encode($map, JSON_UNESCAPED_UNICODE));
            DataStore::flush();
            return back()->with('ok', 'حوزه «' . DataStore::SCOPES[$d['scope']]['label'] . '» به دیتابیس اصلی برگشت.');
        }

        abort_unless(collect(DataStore::connections())->firstWhere('key', $d['connection']), 404, 'دیتابیس یافت نشد.');

        // آماده‌سازی: ساخت جدول‌ها + انتقال اختیاری
        $res = DataStore::provisionScope($d['scope'], $d['connection'], $r->boolean('move_data'));
        if ($res['errors']) {
            return back()->with('err', 'آماده‌سازی ناقص: ' . implode(' | ', $res['errors']));
        }

        $map[$d['scope']] = $d['connection'];
        AppSetting::set('datastore_map', json_encode($map, JSON_UNESCAPED_UNICODE));
        DataStore::flush();

        $msg = 'حوزه «' . DataStore::SCOPES[$d['scope']]['label'] . '» به دیتابیس جدید متصل شد';
        if ($res['created']) $msg .= " — {$res['created']} جدول ساخته شد";
        if ($res['migrated']) $msg .= " — {$res['migrated']} رکورد منتقل شد";
        return back()->with('ok', $msg . '.');
    }
}
