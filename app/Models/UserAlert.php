<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 🔔 اعلان داخل‌سامانه‌ای (v5.49) — مکمل پیامک/ربات
 * هر رویداد مهم (درخواست جدید، تایید هزینه، سررسید چک، تایید ثبت‌نام و …)
 * علاوه بر کانال‌های بیرونی، یک اعلان داخلی هم برای گیرنده می‌سازد
 * تا حتی بدون پنل پیامک فعال، کاربر داخل سامانه باخبر شود.
 */
class UserAlert extends Model
{
    protected $guarded = [];
    protected $casts = ['read_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** آیکن پیش‌فرض بر اساس نوع */
    public function icon(): string
    {
        return match ($this->kind) {
            'success' => '✅',
            'warning' => '⚠️',
            'danger'  => '🔴',
            default   => 'ℹ️',
        };
    }
}
