<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use \App\Models\Concerns\OnMainStore;

    use HasFactory, Notifiable, \Laravel\Sanctum\HasApiTokens;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token', 'otp_code'];

    /** سازگار با Laravel 10 و PHP 8.1+ (پراپرتی $casts به جای متد casts) */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'mobile_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function roleRef() { return $this->belongsTo(Role::class, 'role_id'); }
    public function personnel() { return $this->belongsTo(Personnel::class); }

    /** چند نقش برای هر کاربر (نقش اصلی role_id + نقش‌های اضافی pivot) */
    public function roles() { return $this->belongsToMany(Role::class, 'role_user'); }

    /** همه نقش‌های موثر کاربر: نقش اصلی + نقش‌های اضافی */
    public function allRoles()
    {
        $roles = $this->roles;
        if ($this->roleRef && !$roles->contains('id', $this->roleRef->id)) {
            $roles = $roles->push($this->roleRef);
        }
        return $roles;
    }

    /** بررسی مجوز از طریق «همه» نقش‌های کاربر */
    public function hasPermission(string $permission): bool
    {
        // (v5.12) منع صریح ('!perm') در هر یک از نقش‌ها بر اجازه‌ها مقدم است
        foreach ($this->allRoles() as $role) {
            if (in_array('!' . $permission, $role->permissions ?? [])) return false;
        }
        foreach ($this->allRoles() as $role) {
            if ($role->can($permission)) return true;
        }
        return false;
    }

    /* ═══ (v5.12) کنترل ریز ویرایش/حذف هر ماژول ═══
     * قرارداد نامگذاری: {module}.edit و {module}.delete
     * - اگر منع صریح '!{module}.edit' در نقشی باشد ← ممنوع (حتی برای *)
     * - در غیر این صورت اگر مجوز پایه ماژول را دارد ← مجاز
     * این یعنی رفتار پیش‌فرض «مجاز» است و مدیر می‌تواند از پنل نقش‌ها
     * برای هر نقش، ویرایش/حذف هر بخش را جداگانه خاموش کند. */

    public function canEdit(string $module): bool
    {
        foreach ($this->allRoles() as $role) {
            if (in_array('!' . $module . '.edit', $role->permissions ?? [])) return false;
        }
        return true;
    }

    public function canDelete(string $module): bool
    {
        foreach ($this->allRoles() as $role) {
            if (in_array('!' . $module . '.delete', $role->permissions ?? [])) return false;
        }
        return true;
    }

    /** آیا کاربر نقش مشخصی دارد؟ */
    public function hasRole(string $key): bool
    {
        return $this->allRoles()->contains('key', $key);
    }

    public function newOtp(): string
    {
        $code = (string)random_int(100000, 999999);
        // (v5.22) مدت اعتبار کدهای پیامکی از «تنظیمات پیشرفته» — حداقل ۱۰ دقیقه
        $this->update(['otp_code' => $code, 'otp_expires_at' => now()->addMinutes(\App\Http\Controllers\SettingsController::otpMinutes()), 'otp_attempts' => 0]);
        return $code;
    }
}
