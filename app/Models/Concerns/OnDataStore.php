<?php

namespace App\Models\Concerns;

use App\Services\DataStore;

/**
 * (v5.13) اتصال پویای مدل به دیتابیس حوزه‌اش —
 * هر مدل با این trait، ثابت DATASTORE_SCOPE را تعریف می‌کند
 * (chat | gps | cthreads | notifications) و در زمان اجرا به دیتابیسی
 * که مدیر در «تنظیمات ← دیتابیس‌ها» انتخاب کرده وصل می‌شود.
 * اگر نگاشتی نباشد یا اتصال خراب باشد، امن به دیتابیس اصلی برمی‌گردد.
 */
trait OnDataStore
{
    public function getConnectionName()
    {
        try {
            return DataStore::connectionFor(static::DATASTORE_SCOPE) ?? parent::getConnectionName();
        } catch (\Throwable) {
            return parent::getConnectionName();
        }
    }
}
