<?php

namespace App\Models\Concerns;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

/**
 * (v5.13) اسکوپ چنددفتری —
 * فهرست‌ها فقط اسناد «دفتر فعال» را نشان می‌دهند و اسناد جدید خودکار
 * با company_id دفتر فعال ثبت می‌شوند. دفتر اصلی = company_id تهی.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $q) {
            $id = Company::currentId();
            $id === null
                ? $q->whereNull($q->getModel()->getTable() . '.company_id')
                : $q->where($q->getModel()->getTable() . '.company_id', $id);
        });

        static::creating(function ($model) {
            if (empty($model->company_id)) $model->company_id = Company::currentId();
        });
    }
}
