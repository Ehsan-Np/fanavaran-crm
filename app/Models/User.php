<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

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
        foreach ($this->allRoles() as $role) {
            if ($role->can($permission)) return true;
        }
        return false;
    }

    /** آیا کاربر نقش مشخصی دارد؟ */
    public function hasRole(string $key): bool
    {
        return $this->allRoles()->contains('key', $key);
    }

    public function newOtp(): string
    {
        $code = (string)random_int(100000, 999999);
        $this->update(['otp_code' => $code, 'otp_expires_at' => now()->addMinutes(5), 'otp_attempts' => 0]);
        return $code;
    }
}
