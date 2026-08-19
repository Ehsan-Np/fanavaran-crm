<?php

namespace App\Models\Concerns;

/**
 * (v5.13) تثبیت مدل روی دیتابیس اصلی —
 * وقتی مدلی از دیتابیس جانبی (چت/GPS) به این مدل رابطه دارد، Eloquent
 * اتصال والد را ارث می‌دهد؛ این trait تضمین می‌کند مدل‌های مرجع
 * (پرسنل/کاربر/مشتری/سایت کاری) همیشه از دیتابیس اصلی خوانده شوند.
 */
trait OnMainStore
{
    public function getConnectionName()
    {
        return config('database.default');
    }
}
