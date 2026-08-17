<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Role extends Model {
    protected $guarded = [];
    protected $casts = ['permissions' => 'array'];
    public function users() { return $this->hasMany(User::class); }

    /** بررسی مجوز با پشتیبانی از wildcard: payroll.* شامل payroll.view است */
    public function can(string $permission): bool {
        $perms = $this->permissions ?? [];
        if (in_array('*', $perms) || in_array($permission, $perms)) return true;
        foreach ($perms as $p) {
            if (str_ends_with($p, '.*') && str_starts_with($permission, substr($p, 0, -1))) return true;
        }
        return false;
    }
}
